<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CashShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CashShiftController extends Controller
{
    /**
     * Tampilan status shift kasir aktif & riwayat rekonsiliasi kas.
     */
    public function index(Request $request): Response
    {
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);

        $openShift = CashShift::with('user')
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->latest()
            ->first();

        $liveStats = null;
        if ($openShift) {
            $cashIn = (float) DB::table('transactions')
                ->where('branch_id', $branchId)
                ->where('payment_status', 'lunas')
                ->where('payment_method_id', 1)
                ->where('payment_date', '>=', $openShift->opened_at)
                ->sum('grand_total');

            $cashOut = (float) DB::table('expenses')
                ->where('branch_id', $branchId)
                ->where('created_at', '>=', $openShift->opened_at)
                ->sum('amount');

            $startingCash = (float) $openShift->starting_cash;
            $expectedCash = $startingCash + $cashIn - $cashOut;

            $liveStats = [
                'starting_cash' => $startingCash,
                'cash_in' => $cashIn,
                'cash_out' => $cashOut,
                'expected_cash' => $expectedCash,
            ];
        }

        $history = CashShift::with(['user', 'closedByUser'])
            ->where('branch_id', $branchId)
            ->where('status', 'closed')
            ->orderBy('closed_at', 'desc')
            ->limit(10)
            ->get();

        return Inertia::render('CashShifts/Index', [
            'open_shift' => $openShift,
            'live_stats' => $liveStats,
            'history' => $history,
        ]);
    }

    /**
     * Buka shift kasir baru dengan modal kas awal.
     */
    public function open(Request $request): RedirectResponse
    {
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);

        $exists = CashShift::where('branch_id', $branchId)->where('status', 'open')->exists();
        if ($exists) {
            return back()->with('error', 'Masih ada shift kasir yang aktif pada cabang ini.');
        }

        $validated = $request->validate([
            'starting_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        CashShift::create([
            'branch_id' => $branchId,
            'user_id' => $request->user()?->id ?? 1,
            'opened_at' => now(),
            'starting_cash' => $validated['starting_cash'],
            'expected_cash' => $validated['starting_cash'],
            'status' => 'open',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Shift kasir berhasil dibuka dengan modal kas Rp ' . number_format((float) $validated['starting_cash'], 0, ',', '.'));
    }

    /**
     * Tutup shift kasir & rekap selisih kas fisik.
     */
    public function close(Request $request, int $id): RedirectResponse
    {
        $shift = CashShift::findOrFail($id);
        if ($shift->status !== 'open') {
            return back()->with('error', 'Shift ini sudah ditutup sebelumnya.');
        }

        $validated = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $cashIn = (float) DB::table('transactions')
            ->where('branch_id', $shift->branch_id)
            ->where('payment_status', 'lunas')
            ->where('payment_method_id', 1)
            ->where('payment_date', '>=', $shift->opened_at)
            ->sum('grand_total');

        $cashOut = (float) DB::table('expenses')
            ->where('branch_id', $shift->branch_id)
            ->where('created_at', '>=', $shift->opened_at)
            ->sum('amount');

        $expectedCash = ((float) $shift->starting_cash) + $cashIn - $cashOut;
        $actualCash = (float) $validated['actual_cash'];
        $diff = $actualCash - $expectedCash;

        $shift->update([
            'closed_at' => now(),
            'closed_by' => $request->user()?->id ?? 1,
            'expected_cash' => $expectedCash,
            'actual_cash' => $actualCash,
            'cash_difference' => $diff,
            'status' => 'closed',
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        return back()->with('success', 'Shift kasir berhasil ditutup. Selisih kas: Rp ' . number_format($diff, 0, ',', '.'));
    }
}