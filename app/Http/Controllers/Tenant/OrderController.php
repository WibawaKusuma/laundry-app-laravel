<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\UpdateOrderStatusRequest;
use App\Services\BranchContextService;
use App\Services\OrderQueryService;
use App\Services\ReceiptBuilderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    protected OrderQueryService $queryService;

    public function __construct(?OrderQueryService $queryService = null)
    {
        $this->queryService = $queryService ?? app(OrderQueryService::class);
    }

    public function index(Request $request): Response
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $filters = [
            'status' => $request->query('status', 'semua'),
            'search' => trim((string) $request->query('search', '')),
            'payment_status' => $request->query('payment_status'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'per_page' => (int) $request->query('per_page', 60),
        ];

        return Inertia::render('Orders/Index', [
            'orders' => $this->queryService->paginateForBranch($branchId, $filters),
            'counts' => $this->queryService->getStageCounts($branchId),
            'filters' => array_diff_key($filters, ['per_page' => true]),
        ]);
    }

    public function show(Request $request, int $id, ReceiptBuilderService $receiptBuilder)
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $payload = $this->queryService->getDetailPayload($branchId, $id, $receiptBuilder);

        return $payload
            ? response()->json($payload)
            : response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id, UpdateOrderStatusAction $action)
    {
        $validated = $request->validated();
        $branchId = BranchContextService::resolveBranchId($request->user());
        if (!DB::table('transactions')->where('id', $id)->where('branch_id', $branchId)->exists()) {
            $msg = 'Transaksi tidak ditemukan pada cabang aktif!';
            return $request->wantsJson() ? response()->json(['message' => $msg], 404) : back()->with('error', $msg);
        }

        try {
            $result = $action->execute($id, $validated['status'], $request->user()?->id, $validated['rack_location'] ?? null, $validated['notes'] ?? null, $branchId);
            return $request->wantsJson()
                ? response()->json($result)
                : redirect()->back()->with(['success' => $result['message'], 'ready_wa_url' => $result['ready_wa_url']]);
        } catch (DomainException $e) {
            return $request->wantsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->back()->with('error', $e->getMessage());
        }
    }
}
