<?php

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

        $query = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->select(
                'transactions.*',
                'customers.name as customer_name',
                'customers.phone as customer_phone',
                'customers.customer_type',
                'branches.name as branch_name'
            );

        if ($status !== 'semua' && in_array($status, UpdateOrderStatusAction::ALLOWED_STATUSES, true)) {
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

        $orders = $query->orderBy('transactions.entry_date', 'desc')->paginate(20)->withQueryString();

        // Attach item summaries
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

        // Stage Statistics
        $counts = [
            'semua' => DB::table('transactions')->count(),
            'antrian' => DB::table('transactions')->where('status', 'antrian')->count(),
            'proses' => DB::table('transactions')->whereIn('status', ['cuci', 'kering', 'setrika'])->count(),
            'siap_ambil' => DB::table('transactions')->where('status', 'siap_ambil')->count(),
            'selesai' => DB::table('transactions')->where('status', 'selesai')->count(),
            'batal' => DB::table('transactions')->where('status', 'batal')->count(),
        ];

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'search' => $search,
                'payment_status' => $paymentStatus,
            ],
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

        $details = DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('transaction_details.transaction_id', $id)
            ->select('transaction_details.*', 'packages.name as package_name', 'units.name as unit_name')
            ->get();

        $configs = DB::table('configs')->pluck('value', 'key')->toArray();
        $receiptWaUrl = $receiptBuilder->buildWhatsAppUrl($trx, $details->toArray(), $configs);
        $readyWaUrl = $receiptBuilder->buildOrderReadyWhatsAppUrl($trx, $configs);

        return response()->json([
            'transaction' => $trx,
            'details' => $details,
            'receipt_wa_url' => $receiptWaUrl,
            'ready_wa_url' => $readyWaUrl,
        ]);
    }

    /**
     * Perbarui status pengerjaan transaksi laundry.
     */
    public function updateStatus(Request $request, int $id, UpdateOrderStatusAction $action)
    {
        $validated = $request->validate([
            'status' => 'required|string',
        ]);

        try {
            $result = $action->execute(
                $id,
                $validated['status'],
                auth()->id() ?? 1
            );

            if ($request->wantsJson()) {
                return response()->json($result);
            }

            return redirect()->back()->with([
                'success' => $result['message'],
                'ready_wa_url' => $result['ready_wa_url'],
            ]);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
