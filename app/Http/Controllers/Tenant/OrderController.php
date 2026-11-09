<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Http\Controllers\Controller;
use App\Services\ReceiptBuilderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Tampilan Pelacakan Order & Workflow Kanban / List.
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'semua');
        $search = trim((string) $request->query('search', ''));
        $paymentStatus = $request->query('payment_status');

        $perPage = (int) $request->query('per_page', 60);

        $orders = $this->buildOrderQuery($status, $search, $paymentStatus)
            ->orderByDesc('transactions.entry_date')
            ->paginate($perPage)
            ->withQueryString();

        $this->attachDetails($orders);

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'counts' => $this->getStageCounts(),
            'filters' => ['status' => $status, 'search' => $search, 'payment_status' => $paymentStatus],
        ]);
    }

    /**
     * Detail transaksi lengkap.
     */
    public function show(int $id, ReceiptBuilderService $receiptBuilder)
    {
        $trx = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->where('transactions.id', $id)
            ->select('transactions.*', 'customers.name as customer_name', 'customers.phone as customer_phone', 'branches.name as branch_name')
            ->first();

        if (!$trx) {
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        $details = $this->getTransactionDetails($id);
        $configs = DB::table('configs')->pluck('value', 'key')->toArray();

        $payments = DB::table('transaction_payments')
            ->leftJoin('users', 'transaction_payments.cashier_id', '=', 'users.id')
            ->leftJoin('payment_methods', 'transaction_payments.payment_method_id', '=', 'payment_methods.id')
            ->where('transaction_payments.transaction_id', $id)
            ->select('transaction_payments.*', 'users.name as cashier_name', 'payment_methods.name as payment_method_name')
            ->orderBy('transaction_payments.paid_at', 'asc')
            ->get();

        $statusLogs = DB::table('order_status_logs')
            ->leftJoin('users', 'order_status_logs.user_id', '=', 'users.id')
            ->where('order_status_logs.transaction_id', $id)
            ->select('order_status_logs.*', 'users.name as operator_name')
            ->orderBy('order_status_logs.created_at', 'asc')
            ->get();

        return response()->json([
            'transaction' => $trx,
            'order' => $trx,
            'details' => $details,
            'items' => $details,
            'payments' => $payments,
            'status_logs' => $statusLogs,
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

        try {
            $result = $action->execute(
                $id,
                $validated['status'],
                auth()->id() ?? 1,
                $validated['rack_location'] ?? null,
                $validated['notes'] ?? null
            );
            if ($request->wantsJson()) return response()->json($result);

            return redirect()->back()->with(['success' => $result['message'], 'ready_wa_url' => $result['ready_wa_url']]);
        } catch (DomainException $e) {
            if ($request->wantsJson()) return response()->json(['message' => $e->getMessage()], 422);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Bangun query daftar order transaksi.
     */
    private function buildOrderQuery(string $status, string $search, ?string $paymentStatus)
    {
        $query = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->select('transactions.*', 'customers.name as customer_name', 'customers.phone as customer_phone', 'customers.customer_type', 'branches.name as branch_name');

        if ($status === 'proses') {
            $query->whereIn('transactions.status', ['antrian', 'cuci', 'kering', 'setrika']);
        } elseif ($status !== 'semua' && in_array($status, UpdateOrderStatusAction::ALLOWED_STATUSES, true)) {
            $query->where('transactions.status', $status);
        }
        if ($paymentStatus && in_array($paymentStatus, ['lunas', 'belum_lunas'], true)) {
            $query->where('transactions.payment_status', $paymentStatus);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transactions.invoice_code', 'ILIKE', "%{$search}%")
                  ->orWhere('customers.name', 'ILIKE', "%{$search}%")
                  ->orWhere('customers.phone', 'LIKE', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * Lampirkan ringkasan item ke koleksi order paginated.
     */
    private function attachDetails($orders): void
    {
        $orderIds = collect($orders->items())->pluck('id')->toArray();
        $details = DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->whereIn('transaction_details.transaction_id', $orderIds)
            ->where('transaction_details.is_cancelled', false)
            ->select('transaction_details.*', 'packages.name as package_name', 'units.name as unit_name')
            ->get()
            ->groupBy('transaction_id');

        $orders->through(function ($o) use ($details) {
            $o->items = $details->get($o->id, collect())->values();
            return $o;
        });
    }

    /**
     * Ambil detail item satu transaksi.
     */
    private function getTransactionDetails(int $trxId)
    {
        return DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('transaction_details.transaction_id', $trxId)
            ->select('transaction_details.*', 'packages.name as package_name', 'units.name as unit_name')
            ->get();
    }

    /**
     * Hitung ringkasan jumlah transaksi per tahapan.
     */
    private function getStageCounts(): array
    {
        return [
            'semua' => DB::table('transactions')->where('status', '!=', 'batal')->count(),
            'proses' => DB::table('transactions')->whereIn('status', ['antrian', 'cuci', 'kering', 'setrika'])->count(),
            'siap_ambil' => DB::table('transactions')->where('status', 'siap_ambil')->count(),
            'selesai' => DB::table('transactions')->where('status', 'selesai')->count(),
            'batal' => DB::table('transactions')->where('status', 'batal')->count(),
        ];
    }
}
