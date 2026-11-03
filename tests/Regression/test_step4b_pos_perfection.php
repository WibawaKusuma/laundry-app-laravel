<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize(\App\Models\Tenant::find('islaundry'));

use App\Actions\Tenant\CreateTransactionAction;
use App\Http\Requests\Tenant\StoreTransactionRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

$passed = 0;
$failed = 0;

function assertTest(string $title, bool $condition) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$title}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$title}\n";
        $failed++;
    }
}

echo "=== AUDIT TEST 1: STORE TRANSACTION REQUEST VALIDATION ===\n";

$requestRules = (new StoreTransactionRequest())->rules();

// Test empty items
$v1 = Validator::make(['items' => []], $requestRules);
assertTest("Fails when items is empty", $v1->fails());

// Test invalid package id
$v2 = Validator::make([
    'items' => [['package_id' => 999999, 'qty' => 1]],
    'payment_status' => 'lunas'
], $requestRules);
assertTest("Fails when package_id does not exist", $v2->fails());

// Test invalid payment status
$v3 = Validator::make([
    'items' => [['package_id' => 6, 'qty' => 1]],
    'payment_status' => 'kasbon' // invalid enum
], $requestRules);
assertTest("Fails when payment_status is not lunas/dp/belum_lunas", $v3->fails());

// Test valid payload
$v4 = Validator::make([
    'branch_id' => 1,
    'items' => [['package_id' => 6, 'qty' => 3]],
    'payment_status' => 'lunas',
    'amount_paid' => 21000,
    'estimated_days' => 2,
], $requestRules);
assertTest("Passes with complete valid payload", !$v4->fails());

echo "\n=== AUDIT TEST 2: BRANCH ISOLATION SECURITY GUARD ===\n";

$calc = new BenefitCalculatorService();
$ledger = new PointLedgerService();
$action = new CreateTransactionAction($calc, $ledger);

// Kasir Darmasaba has branch_id = 1
$kasir = User::where('username', 'kasir')->first();

// Kasir tries to spoof branch_id = 3 in payload
$spoofPayload = [
    'branch_id' => 3, // Attacker tries to inject Tabanan
    'items' => [
        ['package_id' => 6, 'qty' => 2, 'piece_count' => 5],
    ],
    'payment_status' => 'lunas',
    'amount_paid' => 14000,
];

$res = $action->execute($spoofPayload, $kasir);
$trx = $res['transaction'];

assertTest("Cashier branch_id is strictly enforced to 1 (ignoring spoofed branch_id 3)", (int) $trx->branch_id === 1);

echo "\n=== AUDIT TEST 3: LINE-ITEM DISCOUNT ALLOCATION IN TRANSACTION DETAILS ===\n";

// Promo Daily: Minimal 7 Kg Cuci Komplit Reguler (Pkg 6 @ 7.000) Gratis 1 Kg
// Buy 7 Kg: Normal = 49.000, Discount = 7.000, Grand Total = 42.000
$promoPayload = [
    'branch_id' => 1,
    'items' => [
        ['package_id' => 6, 'qty' => 7, 'piece_count' => 12, 'notes' => 'Harum'],
    ],
    'payment_status' => 'lunas',
    'amount_paid' => 42000,
    'perfume_name' => 'Lavender',
];

$resPromo = $action->execute($promoPayload, $kasir);
$trxPromo = $resPromo['transaction'];
$detailsPromo = DB::table('transaction_details')->where('transaction_id', $trxPromo->id)->first();

assertTest("Header subtotal normal is 49.000", (int) $trxPromo->subtotal_normal === 49000);
assertTest("Header discount total is 7.000", (int) $trxPromo->discount_total === 7000);
assertTest("Header grand total is 42.000", (int) $trxPromo->grand_total === 42000);

assertTest("Detail qty_actual is 7.00", (float) $detailsPromo->qty_actual === 7.00);
assertTest("Detail qty_free is snapshotted to 1.00", (float) $detailsPromo->qty_free === 1.00);
assertTest("Detail qty_charged is snapshotted to 6.00", (float) $detailsPromo->qty_charged === 6.00);
assertTest("Detail discount_amount is snapshotted to 7.000", (int) $detailsPromo->discount_amount === 7000);
assertTest("Detail piece_count is 12 pcs", (int) $detailsPromo->piece_count === 12);
assertTest("Detail customer_notes is Harum", $detailsPromo->customer_notes === 'Harum');

// Verify payments ledger
$paymentLog = DB::table('transaction_payments')->where('transaction_id', $trxPromo->id)->first();
assertTest("Payment ledger created with amount 42.000", (int) $paymentLog->amount === 42000);

// Verify order status logs
$statusLog = DB::table('order_status_logs')->where('transaction_id', $trxPromo->id)->first();
assertTest("Initial order status log created with antrian", $statusLog->to_status === 'antrian');

echo "\n============================================\n";
echo "SUMMARY: Passed {$passed}, Failed {$failed}\n";
echo "============================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);

