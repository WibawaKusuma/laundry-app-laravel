<?php

namespace App\Actions\Tenant;

use DomainException;
use Illuminate\Support\Facades\DB;

class CancelTransactionAction
{
    public function execute(
        int $transactionId,
        string $reason,
        ?int $cancelledBy = null,
        ?int $branchId = null
    ): array {
        if (empty(trim($reason))) {
            throw new DomainException('Alasan pembatalan transaksi wajib diisi!');
        }

        return DB::transaction(function () use ($transactionId, $reason, $cancelledBy, $branchId) {
            $trx = DB::table('transactions')->where('id', $transactionId)->lockForUpdate()->first();
            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($branchId !== null && (int) $trx->branch_id !== $branchId) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan pada cabang aktif!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException("Transaksi #{$transactionId} sudah dibatalkan sebelumnya!");
            }

            $now = now();
            $cleanReason = trim($reason);

            // 1. Update Transaction status to 'batal'
            DB::table('transactions')->where('id', $transactionId)->update([
                'status' => 'batal',
                'cancel_reason' => $cleanReason,
                'cancelled_at' => $now,
                'cancelled_by' => $cancelledBy,
                'updated_at' => $now,
            ]);

            // 2. Mark details as cancelled
            DB::table('transaction_details')->where('transaction_id', $transactionId)->update([
                'is_cancelled' => true,
                'updated_at' => $now,
            ]);

            // 3. Void open-shift payments OR record refund entries for already-closed shifts
            $payments = DB::table('transaction_payments')
                ->leftJoin('cash_shifts', 'transaction_payments.cash_shift_id', '=', 'cash_shifts.id')
                ->where('transaction_payments.transaction_id', $transactionId)
                ->where('transaction_payments.is_void', false)
                ->where('transaction_payments.payment_type', '!=', 'refund')
                ->select('transaction_payments.*', 'cash_shifts.status as shift_status')
                ->get();

            $activeShift = null;
            if ($payments->contains(fn ($p) => $p->shift_status === 'closed')) {
                $activeShift = DB::table('cash_shifts')
                    ->where('branch_id', (int) $trx->branch_id)
                    ->where('status', 'open')
                    ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$cancelledBy ?? $trx->cashier_id])
                    ->first();
            }

            foreach ($payments as $payment) {
                if ($payment->shift_status === 'closed') {
                    // Preserve closed shift audit; record an explicit refund entry on active shift
                    DB::table('transaction_payments')->insert([
                        'transaction_id' => $transactionId,
                        'branch_id' => (int) $trx->branch_id,
                        'cash_shift_id' => $activeShift?->id,
                        'cashier_id' => $cancelledBy ?? $trx->cashier_id,
                        'payment_type' => 'refund',
                        'amount' => $payment->amount,
                        'tendered' => $payment->amount,
                        'change_due' => 0,
                        'payment_method_id' => $payment->payment_method_id,
                        'payment_method_name_snapshot' => $payment->payment_method_name_snapshot,
                        'notes' => "Refund pembatalan {$trx->invoice_code}: {$cleanReason}",
                        'is_void' => false,
                        'paid_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('transaction_payments')
                        ->where('id', $payment->id)
                        ->update([
                            'is_void' => true,
                            'voided_at' => $now,
                            'voided_by' => $cancelledBy,
                            'void_reason' => "Transaksi dibatalkan: {$cleanReason}",
                            'updated_at' => $now,
                        ]);
                }
            }

            // 4. Record audit status timeline
            DB::table('order_status_logs')->insert([
                'transaction_id' => $transactionId,
                'from_status' => $trx->status,
                'to_status' => 'batal',
                'rack_location' => $trx->rack_location,
                'notes' => "Dibatalkan: {$cleanReason}",
                'user_id' => $cancelledBy,
                'created_at' => $now,
            ]);

            $cancelledTrx = DB::table('transactions')->where('id', $transactionId)->first();
            return [
                'success' => true,
                'transaction' => $cancelledTrx,
                'message' => "Transaksi {$cancelledTrx->invoice_code} berhasil dibatalkan.",
            ];
        });
    }
}
