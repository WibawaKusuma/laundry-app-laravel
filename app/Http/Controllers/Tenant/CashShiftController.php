<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CashShift;
use App\Services\BranchContextService;
use App\Services\CashShiftService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CashShiftController extends Controller
{
    public function __construct(
        protected CashShiftService $shiftService
    ) {}

    /**
     * Tampilan status shift kasir aktif & riwayat rekonsiliasi kas.
     */
    public function index(Request $request): Response
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $openShift = CashShift::with('user')
            ->forBranch($branchId)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $history = CashShift::with(['user', 'closedByUser'])
            ->forBranch($branchId)
            ->where('status', 'closed')
            ->orderBy('closed_at', 'desc')
            ->limit(15)
            ->get();

        $shiftStatus = $this->shiftService->getShiftBannerStatus($branchId);

        return Inertia::render('CashShifts/Index', [
            'open_shift' => $openShift,
            'live_stats' => $openShift ? $this->shiftService->calculateLiveStats($openShift, $branchId) : null,
            'history' => $history,
            'summary' => $this->shiftService->calculateSummary($branchId),
            'is_stale_shift' => $shiftStatus['is_stale_shift'],
            'stale_opened_date' => $shiftStatus['stale_opened_date'],
            'require_open_shift' => $shiftStatus['require_open_shift'],
        ]);
    }

    /**
     * Saklar ON/OFF wajib buka shift sebelum transaksi (1 kendali per perusahaan, khusus Owner).
     */
    public function toggleRequireOpen(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'require_open_shift' => 'required|boolean',
        ]);

        $enabled = (bool) $validated['require_open_shift'];
        $this->shiftService->setOpenShiftRequired($enabled);

        return back()->with(
            'success',
            $enabled
                ? 'Aturan Wajib Buka Shift diaktifkan untuk seluruh cabang.'
                : 'Aturan Wajib Buka Shift dinonaktifkan.'
        );
    }

    /**
     * Buka shift kasir baru dengan modal kas awal.
     */
    public function open(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'starting_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $branchId = BranchContextService::resolveBranchId($request->user());
        $userId = $request->user()?->id ?? (int) DB::table('users')->orderBy('id')->value('id');

        try {
            $this->shiftService->openShift($branchId, $userId, (float) $validated['starting_cash'], $validated['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Shift kasir berhasil dibuka dengan modal awal Rp ' . number_format((float) $validated['starting_cash'], 0, ',', '.'));
    }

    /**
     * Tutup shift kasir & rekap selisih kas fisik.
     */
    public function close(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $branchId = BranchContextService::resolveBranchId($request->user());
        $closedBy = $request->user()?->id ?? (int) DB::table('users')->orderBy('id')->value('id');

        try {
            $shift = $this->shiftService->closeShift($id, $branchId, $closedBy, (float) $validated['actual_cash'], $validated['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Shift kasir berhasil ditutup. Selisih kas: Rp ' . number_format((float) $shift->cash_difference, 0, ',', '.'));
    }
}
