<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Http\Controllers\Controller;
use App\Services\BranchContextService;
use App\Services\ReceiptBuilderService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Tampilan Pelacakan Order & Workflow Kanban / List (terisolasi per cabang aktif).
     */
    public function index(Request $request): Response
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $status = $request->query('status', 'semua');
        $search = trim((string) $request->query('search', ''));
        $paymentStatus = $request->query('payment_status');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $perPage = (int) $request->query('per_page', 60);

        $orders = $this->buildOrderQuery($branchId, $status, $search, $paymentStatus, $startDate, $endDate)
            ->orderByDesc('transactions.entry_date')
            ->paginate($perPage)
            ->withQueryString();

        $this->attachDetails($orders);

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'counts' => $this->getStageCounts($branchId),
            'filters' => [
                'status' => $status,
                'search' => $search,
                'payment_status' => $paymentStatus,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    /**
     * Detail transaksi lengkap beserta jejak pembayaran & operator.
     */
    public function show(Request $request, int $id, ReceiptBuilderService $receiptBuilder)
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $trx = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->where('transactions.id', $id)
            ->where('transactions.branch_id', $branchId)
            ->select(
                'transactions.*',
                DB::raw('COALESCE(transactions.customer_name_snapshot, customers.name) as customer_name'),
                DB::raw('COALESCE(transactions.customer_phone_snapshot, customers.phone) as customer_phone'),
                'branches.name as branch_name'
            )
            ->first();

        if (!$trx) {
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        $details = $this->getTransactionDetails($id);
        $configs = DB::table('configs')->pluck('value', 'key')->toArray();

        return response()->json([
            'transaction' => $trx,
            'order' => $trx,
            'details' => $details,
            'items' => $details,
            'payments' => $this->getTransactionPayments($id),
            'status_logs' => $this->getStatusLogs($id),
            'receipt_wa_url' => $receiptBuilder->buildWhatsAppUrl($trx, $details->toArray(), $configs),
            'ready_wa_url' => $receiptBuilder->buildOrderReadyWhatsAppUrl($trx, $configs),
        ]);
    }

    /**
     * Perbarui status pengerjaan transaksi laundry.
     */
    public function updateStatus(Request $request, int $id, UpdateOrderStatusAction $action)
    {
        $validated = $request->validate([
            'status' => 'required|string',
            'rack_location' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:255',
        ]);

        $branchId = BranchContextService::resolveBranchId($request->user());
        $trxExists = DB::table('transactions')->where('id', $id)->where('branch_id', $branchId)->exists();
        if (!$trxExists) {
            $msg = 'Transaksi tidak ditemukan pada cabang aktif!';
            return $request->wantsJson() ? response()->json(['message' => $msg], 404) : back()->with('error', $msg);
        }

        try {
            $result = $action->execute($id, $validated['status'], $request->user()?->id, $validated['rack_location'] ?? null, $validated['notes'] ?? null, $branchId);
            if ($request->wantsJson()) return response()->json($result);
            return redirect()->back()->with(['success' => $result['message'], 'ready_wa_url' => $result['ready_wa_url']]);
        } catch (DomainException $e) {
            if ($request->wantsJson()) return response()->json(['message' => $e->getMessage()], 422);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function buildOrderQuery(int $branchId, string $status, string $search, ?string $paymentStatus, ?string $startDate = null, ?string $endDate = null)
    {
        $query = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->where('transactions.branch_id', $branchId)
            ->select(
                'transactions.*',
                DB::raw('COALESCE(transactions.customer_name_snapshot, customers.name) as customer_name'),
                DB::raw('COALESCE(transactions.customer_phone_snapshot, customers.phone) as customer_phone'),
                'customers.customer_type',
                'branches.name as branch_name'
            );

        if ($status === 'proses') {
            $query->whereIn('transactions.status', ['antrian', 'cuci', 'kering', 'setrika']);
        } elseif ($status !== 'semua' && in_array($status, ['batal', ...UpdateOrderStatusAction::ALLOWED_STATUSES], true)) {
            $query->where('transactions.status', $status);
        }
        $paymentAliasMap = ['paid' => 'lunas', 'partial' => 'dp', 'unpaid' => 'belum_lunas'];
        $normalizedPayment = $paymentAliasMap[$paymentStatus] ?? $paymentStatus;
        if ($normalizedPayment && in_array($normalizedPayment, ['lunas', 'dp', 'belum_lunas'], true)) {
            $query->where('transactions.payment_status', $normalizedPayment);
        }
        if ($startDate) {
            try {
                $query->where('transactions.entry_date', '>=', Carbon::parse($startDate)->startOfDay());
            } catch (\Throwable) {}
        }
        if ($endDate) {
            try {
                $query->where('transactions.entry_date', '<', Carbon::parse($endDate)->addDay()->startOfDay());
            } catch (\Throwable) {}
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transactions.invoice_code', 'ILIKE', "%{$search}%")
                  ->orWhere('customers.name', 'ILIKE', "%{$search}%")
                  ->orWhere('transactions.customer_name_snapshot', 'ILIKE', "%{$search}%")
                  ->orWhere('transactions.customer_phone_snapshot', 'LIKE', "%{$search}%")
                  ->orWhere('customers.phone', 'LIKE', "%{$search}%");
            });
        }

        return $query;
    }

    private function attachDetails($orders): void
    {
        $orderIds = collect($orders->items())->pluck('id')->toArray();
        if (empty($orderIds)) return;

        $details = DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->whereIn('transaction_details.transaction_id', $orderIds)
            ->where('transaction_details.is_cancelled', false)
            ->select(
                'transaction_details.*',
                DB::raw('COALESCE(transaction_details.package_name_snapshot, packages.name) as package_name'),
                DB::raw('COALESCE(transaction_details.unit_name_snapshot, units.name) as unit_name')
            )
            ->get()
            ->groupBy('transaction_id');

        $orders->through(function ($o) use ($details) {
            $o->items = $details->get($o->id, collect())->values();
            return $o;
        });
    }

    private function getTransactionDetails(int $trxId)
    {
        return DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('transaction_details.transaction_id', $trxId)
            ->select(
                'transaction_details.*',
                DB::raw('COALESCE(transaction_details.package_name_snapshot, packages.name) as package_name'),
                DB::raw('COALESCE(transaction_details.unit_name_snapshot, units.name) as unit_name')
            )
            ->get();
    }

    private function getTransactionPayments(int $trxId)
    {
        return DB::table('transaction_payments')
            ->leftJoin('users', 'transaction_payments.cashier_id', '=', 'users.id')
            ->leftJoin('payment_methods', 'transaction_payments.payment_method_id', '=', 'payment_methods.id')
            ->where('transaction_payments.transaction_id', $trxId)
            ->select('transaction_payments.*', 'users.name as cashier_name', 'payment_methods.name as payment_method_name')
            ->orderBy('transaction_payments.paid_at', 'asc')
            ->get();
    }

    private function getStatusLogs(int $trxId)
    {
        return DB::table('order_status_logs')
            ->leftJoin('users', 'order_status_logs.user_id', '=', 'users.id')
            ->where('order_status_logs.transaction_id', $trxId)
            ->select('order_status_logs.*', 'users.name as operator_name')
            ->orderBy('order_status_logs.created_at', 'asc')
            ->get();
    }

    private function getStageCounts(int $branchId): array
    {
        return [
            'semua' => DB::table('transactions')->where('branch_id', $branchId)->where('status', '!=', 'batal')->count(),
            'proses' => DB::table('transactions')->where('branch_id', $branchId)->whereIn('status', ['antrian', 'cuci', 'kering', 'setrika'])->count(),
            'siap_ambil' => DB::table('transactions')->where('branch_id', $branchId)->where('status', 'siap_ambil')->count(),
            'selesai' => DB::table('transactions')->where('branch_id', $branchId)->where('status', 'selesai')->count(),
            'batal' => DB::table('transactions')->where('branch_id', $branchId)->where('status', 'batal')->count(),
        ];
    }
}
