<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize(\App\Models\Tenant::find('islaundry'));

use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Actions\Tenant\CancelTransactionAction;
use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;

$calc = new BenefitCalculatorService();
$ledger = new PointLedgerService();
$createAction = new CreateTransactionAction($calc, $ledger);
$payAction = new ProcessPaymentAction($calc, $ledger);
$cancelAction = new CancelTransactionAction($ledger);

$passed = 0;
$failed = 0;

function assertCondition($name, $condition) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$name}\n";
        $failed++;
    }
}

echo "=== 1. CREATE TRANSACTION ACTION TEST ===\n";

// Create test customer
$custId = DB::table('customers')->insertGetId([
    'name' => 'Wibawa Kusuma',
    'phone' => '085925577677',
    'customer_type' => 'umum',
    'member_points' => 0,
    'is_active' => true,
    'created_at' => now(),
    'updated_at' => now(),
]);

// 1.1 Create paid order with 7 kg Cuci Komplit Reguler (Package ID 1, Rp 7.000)
$payload = [
    'branch_id' => 1,
    'customer_id' => $custId,
    'items' => [
        ['package_id' => 1, 'qty' => 7, 'notes' => 'Baju putih dipisah'],
    ],
    'use_reward' => false,
    'payment_method_id' => 1, // Cash
    'payment_status' => 'lunas',
    'amount_paid' => 50000,
    'estimated_days' => 2,
];

$res = $createAction->execute($payload, 1);
$trx = $res['transaction'];

assertCondition("Invoice code starts with INV-", str_starts_with($trx->invoice_code, 'INV-'));
assertCondition("Subtotal normal is 49000", (int) $trx->subtotal_normal === 49000);
assertCondition("Promo Daily discount is 7000", (int) $trx->discount_total === 7000);
assertCondition("Grand total is 42000", (int) $trx->grand_total === 42000);
assertCondition("Payment status is lunas", $trx->payment_status === 'lunas');
assertCondition("Change amount is 8000", (int) $res['change'] === 8000);
assertCondition("Transaction details count is 1", count($res['details']) === 1);

echo "\n=== 2. PROCESS PAYMENT ACTION TEST ===\n";

// 2.1 Create unpaid order (Bayar Nanti)
$unpaidPayload = [
    'branch_id' => 1,
    'customer_id' => $custId,
    'items' => [
        ['package_id' => 9, 'qty' => 3, 'notes' => 'Cuci lipat'], // Rp 5.000 * 3 = Rp 15.000
    ],
    'payment_method_id' => 1,
    'payment_status' => 'belum_lunas',
    'amount_paid' => 0,
    'estimated_days' => 2,
];

$resUnpaid = $createAction->execute($unpaidPayload, 1);
$unpaidTrx = $resUnpaid['transaction'];
assertCondition("Unpaid order created with belum_lunas", $unpaidTrx->payment_status === 'belum_lunas');

// 2.2 Pay unpaid order
$payRes = $payAction->execute($unpaidTrx->id, 1, 20000, 1);
assertCondition("Payment processed: status becomes lunas", $payRes['transaction']->payment_status === 'lunas');
assertCondition("Payment processed: change is 5000", (int) $payRes['change'] === 5000);

echo "\n=== 3. CANCEL TRANSACTION ACTION TEST ===\n";

$cancelRes = $cancelAction->execute($unpaidTrx->id, 'Salah input nota oleh kasir', 1);
assertCondition("Cancel order: status is batal", $cancelRes['transaction']->status === 'batal');
assertCondition("Cancel order: reason recorded", $cancelRes['transaction']->cancel_reason === 'Salah input nota oleh kasir');

echo "\n=== 4. HTTP ROUTE DISPATCH TEST ===\n";
$admin = App\Models\User::where("username", "admin")->first();
Illuminate\Support\Facades\Auth::login($admin);

$httpKernel = $app->make('Illuminate\Contracts\Http\Kernel');

// 4.1 Test GET /pos
$reqPos = Illuminate\Http\Request::create('http://islaundry.localhost/pos', 'GET');
$respPos = $httpKernel->handle($reqPos);
assertCondition("GET /pos returns HTTP 200", $respPos->getStatusCode() === 200);

// 4.2 Test POST /pos/calculate
$reqCalc = Illuminate\Http\Request::create(
    'http://islaundry.localhost/pos/calculate',
    'POST',
    [],
    [],
    [],
    ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
    json_encode([
        'items' => [
            ['name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 7, 'unit_name' => 'kg'],
        ],
        'customer_id' => $custId,
        'use_reward' => false,
    ])
);
$respCalc = $httpKernel->handle($reqCalc);
assertCondition("POST /pos/calculate returns HTTP 200", $respCalc->getStatusCode() === 200);
$calcData = json_decode($respCalc->getContent(), true);
assertCondition("Live calculate returns grand total 42000", ($calcData['grand_total'] ?? 0) == 42000);

// Clean up test customer & transactions
DB::table('point_ledger')->where('customer_id', $custId)->delete();
DB::table('transaction_details')->whereIn('transaction_id', [$trx->id, $unpaidTrx->id])->delete();
DB::table('transactions')->whereIn('id', [$trx->id, $unpaidTrx->id])->delete();
DB::table('customers')->where('id', $custId)->delete();

echo "\n----------------------------------------\n";
echo "FINAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";
