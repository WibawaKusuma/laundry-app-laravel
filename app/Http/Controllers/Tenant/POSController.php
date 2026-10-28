<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\CancelTransactionAction;
use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Http\Controllers\Controller;
use App\Services\BenefitCalculatorService;
use App\Services\ReceiptBuilderService;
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
        $categories = DB::table('categories')->get();
        $packages = DB::table('packages')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('packages.is_active', true)
            ->select('packages.*', 'categories.name as category_name', 'units.name as unit_name')
            ->orderBy('packages.id')
            ->get();
        $customers = DB::table('customers')->where('is_active', true)->orderBy('name')->limit(30)->get();
        $paymentMethods = DB::table('payment_methods')->where('is_active', true)->get();

        return Inertia::render('POS/Index', [
            'categories' => $categories,
            'packages' => $packages,
            'customers' => $customers,
            'payment_methods' => $paymentMethods,
        ]);
    }

    public function calculate(Request $request, BenefitCalculatorService $calculator): JsonResponse
    {
        $items = $request->input('items', []);
        $customerId = $request->input('customer_id');
        $useReward = (bool) $request->input('use_reward', false);

        $customer = $customerId ? DB::table('customers')->where('id', $customerId)->first() : null;
        $result = $calculator->calculate($items, $customer, $useReward);

        return response()->json($result);
    }

    public function store(
        Request $request,
        CreateTransactionAction $action,
        ReceiptBuilderService $receiptBuilder
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'branch_id' => 'nullable|integer',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string',
            'customer_phone' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.package_id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.piece_count' => 'nullable|integer|min:0',
            'items.*.notes' => 'nullable|string',
            'use_reward' => 'nullable|boolean',
            'perfume_name' => 'nullable|string|max:50',
            'payment_method_id' => 'nullable|integer',
            'payment_status' => 'required|in:lunas,dp,belum_lunas',
            'amount_paid' => 'nullable|numeric|min:0',
            'estimated_days' => 'nullable|integer|min:1',
        ]);

        $cashierId = $request->user()?->id;
        $result = $action->execute($validated, $cashierId);

        $configs = DB::table('configs')->pluck('value', 'key')->toArray();
        $waUrl = $receiptBuilder->buildWhatsAppUrl($result['transaction'], $result['details'], $configs);
        $escpos58 = base64_encode($receiptBuilder->buildEscPosBinary($result['transaction'], $result['details'], $configs, 58));
        $escpos80 = base64_encode($receiptBuilder->buildEscPosBinary($result['transaction'], $result['details'], $configs, 80));

        if ($request->wantsJson()) {
            return response()->json([
                ...$result,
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

    public function printReceipt(int $id, ReceiptBuilderService $receiptBuilder): JsonResponse
    {
        $trx = DB::table('transactions')->where('id', $id)->first();
        if (!$trx) {
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        $details = DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('transaction_details.transaction_id', $id)
            ->where('transaction_details.is_cancelled', false)
            ->select('transaction_details.*', 'packages.name as package_name', 'units.name as unit_name')
            ->get()
            ->toArray();

        $customer = $trx->customer_id ? DB::table('customers')->where('id', $trx->customer_id)->first() : null;
        if ($customer) {
            $trx->customer_name = $customer->name;
            $trx->customer_phone = $customer->phone;
        }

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

    public function pay(Request $request, int $id, ProcessPaymentAction $action): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'payment_method_id' => 'required|integer',
            'amount_paid' => 'required|numeric|min:0',
        ]);

        $result = $action->execute(
            $id,
            $validated['payment_method_id'],
            $validated['amount_paid'],
            $request->user()?->id
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('success', "Pembayaran untuk transaksi #{$id} berhasil diproses!");
    }

    public function cancel(Request $request, int $id, CancelTransactionAction $action): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:3',
        ]);

        $result = $action->execute(
            $id,
            $validated['reason'],
            $request->user()?->id
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('success', $result['message']);
    }
}