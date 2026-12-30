<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\CancelTransactionAction;
use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CancelTransactionRequest;
use App\Http\Requests\Tenant\PayTransactionRequest;
use App\Http\Requests\Tenant\StoreTransactionRequest;
use App\Services\BenefitCalculatorService;
use App\Services\BranchContextService;
use App\Services\CashShiftService;
use App\Services\ReceiptBuilderService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class POSController extends Controller
{
    public function index(Request $request): Response
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $categories = DB::table('categories')->orderBy('id')->get();
        $serviceTypes = DB::table('service_types')->orderBy('id')->get();
        $packages = DB::table('packages')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->leftJoin('service_types', 'packages.service_type_id', '=', 'service_types.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('packages.is_active', true)
            ->select(
                'packages.*',
                'categories.name as category_name',
                'service_types.name as service_type_name',
                'units.name as unit_name'
            )
            ->orderBy('packages.id')
            ->get();

        // Pelanggan terkunci per cabang aktif (dibatasi 100 untuk performa awal; sisanya via searchCustomers)
        $customers = DB::table('customers')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(100)
            ->get();
        $paymentMethods = DB::table('payment_methods')->where('is_active', true)->get();
        $shiftStatus = app(CashShiftService::class)->getShiftBannerStatus($branchId);
        $duplicateFromId = (int) $request->query('duplicate_from', 0);

        return Inertia::render('POS/Index', [
            'categories' => $categories,
            'service_types' => $serviceTypes,
            'packages' => $packages,
            'customers' => $customers,
            'payment_methods' => $paymentMethods,
            'duplicate_order' => $duplicateFromId > 0 ? $this->loadDuplicateOrder($branchId, $duplicateFromId) : null,
            'has_open_shift' => $shiftStatus['has_open_shift'],
            'is_stale_shift' => $shiftStatus['is_stale_shift'],
            'stale_opened_date' => $shiftStatus['stale_opened_date'],
            'require_open_shift' => $shiftStatus['require_open_shift'],
        ]);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $q = trim((string) $request->input('q', ''));
        $query = DB::table('customers')
            ->where('branch_id', $branchId)
            ->where('is_active', true);

        if (!empty($q)) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ILIKE', "%{$q}%")
                    ->orWhere('phone', 'LIKE', "%{$q}%");
            });
        }

        return response()->json($query->orderBy('name')->limit(50)->get());
    }

    public function calculate(Request $request, BenefitCalculatorService $calculator): JsonResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $rawItems = $request->input('items', []);
        $customerId = $request->input('customer_id');

        $pkgIds = collect($rawItems)->pluck('package_id')->filter()->unique()->values()->all();
        $packages = !empty($pkgIds)
            ? DB::table('packages')->whereIn('id', $pkgIds)->get()->keyBy('id')
            : collect();

        $hydratedItems = array_map(function ($item) use ($packages) {
            $pkgId = (int) ($item['package_id'] ?? 0);
            $pkg = $packages->get($pkgId);
            return [
                'package_id' => $pkgId,
                'category_id' => $pkg ? (int) $pkg->category_id : (int) ($item['category_id'] ?? 0),
                'service_type_id' => $pkg ? (int) ($pkg->service_type_id ?? 0) : (int) ($item['service_type_id'] ?? 0),
                'price' => $pkg ? (float) $pkg->price : (float) ($item['price'] ?? 0),
                'qty' => (float) ($item['qty'] ?? 0),
            ];
        }, is_array($rawItems) ? $rawItems : []);

        $customer = $customerId
            ? DB::table('customers')->where('id', $customerId)->where('branch_id', $branchId)->first()
            : null;
        $result = $calculator->calculate($hydratedItems, $customer, false, null, $branchId);

        return response()->json($result);
    }

    public function store(
        StoreTransactionRequest $request,
        CreateTransactionAction $action,
        ReceiptBuilderService $receiptBuilder
    ): JsonResponse|RedirectResponse {
        $result = $action->execute($request->validated(), $request->user());

        $configs = DB::table('configs')->pluck('value', 'key')->toArray();
        $waUrl = $receiptBuilder->buildWhatsAppUrl($result['transaction'], $result['details'], $configs);
        $escpos58 = base64_encode($receiptBuilder->buildEscPosBinary($result['transaction'], $result['details'], $configs, 58));
        $escpos80 = base64_encode($receiptBuilder->buildEscPosBinary($result['transaction'], $result['details'], $configs, 80));

        if ($request->wantsJson()) {
            return response()->json([
                ...$result,
                'configs' => $configs,
                'whatsapp_url' => $waUrl,
                'escpos_58' => $escpos58,
                'escpos_80' => $escpos80,
            ]);
        }

        return redirect()->route('pos.index')->with([
            'success' => "Transaksi {$result['transaction']->invoice_code} berhasil dibuat!",
            'last_transaction' => $result['transaction'],
            'whatsapp_url' => $waUrl,
        ]);
    }

    public function printReceipt(Request $request, int $id, ReceiptBuilderService $receiptBuilder): JsonResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $trx = DB::table('transactions')->where('id', $id)->where('branch_id', $branchId)->first();
        if (!$trx) {
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        $details = DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('transaction_details.transaction_id', $id)
            ->where('transaction_details.is_cancelled', false)
            ->select(
                'transaction_details.*',
                DB::raw('COALESCE(transaction_details.package_name_snapshot, packages.name) as package_name'),
                DB::raw('COALESCE(transaction_details.unit_name_snapshot, units.name) as unit_name')
            )
            ->get()
            ->toArray();

        $customer = $trx->customer_id ? DB::table('customers')->where('id', $trx->customer_id)->first() : null;
        $trx->customer_name = $trx->customer_name_snapshot ?? $customer?->name ?? 'Pelanggan Umum';
        $trx->customer_phone = $trx->customer_phone_snapshot ?? $customer?->phone;

        $configs = DB::table('configs')->pluck('value', 'key')->toArray();
        return response()->json([
            'transaction' => $trx,
            'details' => $details,
            'customer' => $customer,
            'whatsapp_url' => $receiptBuilder->buildWhatsAppUrl($trx, $details, $configs),
            'escpos_58' => base64_encode($receiptBuilder->buildEscPosBinary($trx, $details, $configs, 58)),
            'escpos_80' => base64_encode($receiptBuilder->buildEscPosBinary($trx, $details, $configs, 80)),
        ]);
    }

    public function pay(PayTransactionRequest $request, int $id, ProcessPaymentAction $action): JsonResponse|RedirectResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        if (!DB::table('transactions')->where('id', $id)->where('branch_id', $branchId)->exists()) {
            return $request->wantsJson()
                ? response()->json(['message' => 'Transaksi tidak ditemukan pada cabang ini'], 404)
                : back()->with('error', 'Transaksi tidak ditemukan pada cabang ini.');
        }

        $validated = $request->validated();

        try {
            $result = $action->execute(
                $id,
                $validated['payment_method_id'],
                $validated['amount_paid'],
                $request->user()?->id,
                $branchId,
                $validated['idempotency_key'] ?? null,
                (bool) ($validated['complete_order'] ?? false)
            );
            return $request->wantsJson()
                ? response()->json($result)
                : back()->with('success', "Pembayaran untuk transaksi #{$id} berhasil diproses!");
        } catch (DomainException $e) {
            return $request->wantsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }
    }

    public function cancel(CancelTransactionRequest $request, int $id, CancelTransactionAction $action): JsonResponse|RedirectResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        if (!DB::table('transactions')->where('id', $id)->where('branch_id', $branchId)->exists()) {
            return $request->wantsJson()
                ? response()->json(['message' => 'Transaksi tidak ditemukan pada cabang ini'], 404)
                : back()->with('error', 'Transaksi tidak ditemukan pada cabang ini.');
        }

        $validated = $request->validated();

        try {
            $result = $action->execute($id, $validated['reason'], $request->user()?->id, $branchId, $request->user()?->role);
            return $request->wantsJson()
                ? response()->json($result)
                : back()->with('success', $result['message']);
        } catch (DomainException $e) {
            return $request->wantsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }
    }

    private function loadDuplicateOrder(int $branchId, int $trxId): ?array
    {
        $trx = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->where('transactions.id', $trxId)
            ->where('transactions.branch_id', $branchId)
            ->select('transactions.id', 'transactions.invoice_code', 'transactions.customer_id', 'transactions.customer_type', 'transactions.perfume_name', 'customers.name as customer_name', 'customers.phone as customer_phone')
            ->first();

        if (!$trx) {
            return null;
        }

        $items = DB::table('transaction_details')
            ->join('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->where('transaction_details.transaction_id', $trxId)
            ->where('packages.is_active', true)
            ->select('transaction_details.qty', 'transaction_details.piece_count', 'transaction_details.customer_notes', 'packages.id', 'packages.name', 'packages.price', 'packages.category_id', 'packages.service_type_id', 'packages.duration_hours', 'units.name as unit_name', 'categories.name as category_name')
            ->get();

        return [
            'invoice_code' => $trx->invoice_code,
            'perfume_name' => $trx->perfume_name,
            'customer' => $trx->customer_id ? ['id' => $trx->customer_id, 'name' => $trx->customer_name, 'phone' => $trx->customer_phone, 'customer_type' => $trx->customer_type] : null,
            'items' => $items,
        ];
    }
}
