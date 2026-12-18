<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CashShift;
use App\Models\PaymentMethod;
use App\Support\TenantFeature;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class CashShiftService
{
    public function isOpenShiftRequired(): bool
    {
        return DB::table('configs')->where('key', 'require_open_shift')->value('value') === '1';
    }

    public function setOpenShiftRequired(bool $required): void
    {
        DB::table('configs')->updateOrInsert(
            ['key' => 'require_open_shift'],
            ['value' => $required ? '1' : '0', 'updated_at' => now()]
        );
        TenantFeature::clearCache();
    }

    /**
     * Validasi wajib buka shift (jika diaktifkan oleh Owner perusahaan).
     */
    public function ensureActiveShiftIfRequired(int $branchId): void
    {
        if (!$this->isOpenShiftRequired()) {
            return;
        }

        $status = $this->getShiftBannerStatus($branchId);
        if (!$status['has_open_shift']) {
            throw new DomainException('Shift kasir belum dibuka! Harap buka shift terlebih dahulu di menu Shift Kasir.');
        }

        if ($status['is_stale_shift']) {
            throw new DomainException("Shift tanggal {$status['stale_opened_date']} belum ditutup! Harap tutup shift kemarin dan buka shift hari ini terlebih dahulu.");
        }
    }

    /**
     * Cek status shift aktif pada cabang beserta deteksi shift menggantung dari hari sebelumnya.
     */
    public function getShiftBannerStatus(int $branchId): array
    {
        $requireOpenShift = $this->isOpenShiftRequired();
        $openShift = DB::table('cash_shifts')
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->orderByDesc('opened_at')
            ->first();

        if (!$openShift) {
            return [
                'has_open_shift' => false,
                'is_stale_shift' => false,
                'stale_opened_date' => null,
                'require_open_shift' => $requireOpenShift,
            ];
        }

        $openedAt = Carbon::parse($openShift->opened_at)->timezone(config('app.timezone'));
        $isStale = $openedAt->lt(Carbon::today(config('app.timezone')));

        return [
            'has_open_shift' => true,
            'is_stale_shift' => $isStale,
            'stale_opened_date' => $isStale ? $openedAt->translatedFormat('d M Y') : null,
            'require_open_shift' => $requireOpenShift,
        ];
    }
    /**
     * Hitung statistik arus kas masuk & keluar secara akurat dari ledger transaction_payments & expenses.
     */
    public function calculateLiveStats(CashShift $openShift, int $branchId): array
    {
        $cashMethodIds = PaymentMethod::cashMethodIds();

        // Single Source of Truth: Arus kas tunai nyata yang diterima dalam shift ini (exclude void & refund)
        $cashIn = (float) DB::table('transaction_payments')
            ->where('branch_id', $branchId)
            ->where('is_void', false)
            ->where('payment_type', '!=', 'refund')
            ->whereIn('payment_method_id', $cashMethodIds)
            ->where(function ($q) use ($openShift) {
                $q->where('cash_shift_id', $openShift->id)
                    ->orWhere(function ($sub) use ($openShift) {
                        $sub->whereNull('cash_shift_id')
                            ->where('paid_at', '>=', $openShift->opened_at);
                    });
            })
            ->sum('amount');

        // Pengeluaran kas tunai laci dalam shift ini (exclude void & non-tunai)
        $expenseCashOut = (float) DB::table('expenses')
            ->where('branch_id', $branchId)
            ->where('is_void', false)
            ->where(function ($q) use ($cashMethodIds) {
                $q->whereNull('payment_method_id')
                    ->orWhereIn('payment_method_id', $cashMethodIds);
            })
            ->where(function ($q) use ($openShift) {
                $q->where('cash_shift_id', $openShift->id)
                    ->orWhere(function ($sub) use ($openShift) {
                        $sub->whereNull('cash_shift_id')
                            ->where('created_at', '>=', $openShift->opened_at);
                    });
            })
            ->sum('amount');

        // Refund tunai atas pembatalan order dari shift sebelumnya
        $refundCashOut = (float) DB::table('transaction_payments')
            ->where('branch_id', $branchId)
            ->where('is_void', false)
            ->where('payment_type', 'refund')
            ->whereIn('payment_method_id', $cashMethodIds)
            ->where('cash_shift_id', $openShift->id)
            ->sum('amount');

        $cashOut = $expenseCashOut + $refundCashOut;

        $startingCash = (float) $openShift->starting_cash;

        return [
            'starting_cash' => $startingCash,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'expected_cash' => $startingCash + $cashIn - $cashOut,
        ];
    }

    /**
     * Ringkasan KPI histori shift kasir pada cabang aktif menggunakan agregasi SQL.
     */
    public function calculateSummary(int $branchId): array
    {
        $stats = DB::table('cash_shifts')
            ->where('branch_id', $branchId)
            ->where('status', 'closed')
            ->selectRaw('
                COUNT(*) as total_closed,
                COALESCE(SUM(CASE WHEN cash_difference = 0 THEN 1 ELSE 0 END), 0) as perfect_count,
                COALESCE(AVG(starting_cash), 0) as avg_starting,
                COALESCE(SUM(cash_difference), 0) as net_difference
            ')
            ->first();

        return [
            'total_closed' => (int) ($stats->total_closed ?? 0),
            'perfect_count' => (int) ($stats->perfect_count ?? 0),
            'avg_starting' => (float) ($stats->avg_starting ?? 0),
            'net_difference' => (float) ($stats->net_difference ?? 0),
        ];
    }

    /**
     * Buka shift kasir baru secara atomik dengan pengecekan shift aktif.
     */
    public function openShift(int $branchId, int $userId, float $startingCash, ?string $notes = null): CashShift
    {
        return DB::transaction(function () use ($branchId, $userId, $startingCash, $notes) {
            if (CashShift::forBranch($branchId)->where('status', 'open')->lockForUpdate()->exists()) {
                throw new DomainException('Masih ada shift kasir yang aktif pada cabang ini.');
            }

            return CashShift::create([
                'branch_id' => $branchId,
                'user_id' => $userId,
                'opened_at' => now(),
                'starting_cash' => $startingCash,
                'expected_cash' => $startingCash,
                'status' => 'open',
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Tutup shift kasir secara atomik & hitung selisih kas fisik.
     */
    public function closeShift(int $shiftId, int $branchId, int $closedByUserId, float $actualCash, ?string $notes = null): CashShift
    {
        return DB::transaction(function () use ($shiftId, $branchId, $closedByUserId, $actualCash, $notes) {
            $shift = CashShift::forBranch($branchId)->lockForUpdate()->findOrFail($shiftId);
            if ($shift->status !== 'open') {
                throw new DomainException('Shift ini sudah ditutup sebelumnya.');
            }

            $live = $this->calculateLiveStats($shift, $shift->branch_id);
            $diff = $actualCash - $live['expected_cash'];

            $shift->update([
                'closed_at' => now(),
                'closed_by' => $closedByUserId,
                'total_cash_in' => $live['cash_in'],
                'total_cash_out' => $live['cash_out'],
                'expected_cash' => $live['expected_cash'],
                'actual_cash' => $actualCash,
                'cash_difference' => $diff,
                'status' => 'closed',
                'notes' => $notes ?? $shift->notes,
            ]);

            return $shift;
        });
    }
}
