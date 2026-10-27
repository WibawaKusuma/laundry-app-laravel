<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

tenancy()->initialize('islaundry');

use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;
use App\Services\ReceiptBuilderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$passed = 0;
$failed = 0;

function assertTest(string $desc, bool $condition, &$passed, &$failed) {
    if ($condition) {
        echo "  [PASS] {$desc}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$desc}\n";
        $failed++;
    }
}

echo "=== 1. STATUS PROGRESSION ENGINE & BUSINESS RULES ===\n";

$calc = new BenefitCalculatorService();
$ledger = new PointLedgerService();
$receipt = new ReceiptBuilderService();
$updateAction = new UpdateOrderStatusAction($calc, $ledger, $receipt);
$createAction = new CreateTransactionAction($calc, $ledger);
$payAction = new ProcessPaymentAction($calc, $ledger);

// Setup customer
$customer = DB::table('customers')->where('name', 'Budi Status Test')->first();
if (!$customer) {
    $cid = DB::table('customers')->insertGetId([
        'name' => 'Budi Status Test',
        'phone' => '087766554433',
        'customer_type' => 'umum',
        'member_points' => 0,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $customer = DB::table('customers')->where('id', $cid)->first();
} else {
    DB::table('customers')->where('id', $customer->id)->update(['member_points' => 0]);
}

$branch = DB::table('branches')->first();
$cuciKomplitPkg = DB::table('packages')->where('name', 'LIKE', '%Cuci Komplit%')->first();

// Create an unpaid order
$orderData = [
    'customer_id' => $customer->id,
    'branch_id' => $branch->id,
    'payment_status' => 'belum_lunas',
    'items' => [
        ['package_id' => $cuciKomplitPkg->id, 'qty' => 5, 'notes' => 'Harum'],
    ],
];
$created = $createAction->execute($orderData);
$trxId = $created['transaction']->id;

// Test initial status is antrian
assertTest("Initial order status is 'antrian'", $created['transaction']->status === 'antrian', $passed, $failed);

// Progression to cuci
$resCuci = $updateAction->execute($trxId, 'cuci');
assertTest("Progresses to 'cuci'", $resCuci['status'] === 'cuci', $passed, $failed);

// Progression to kering
$resKering = $updateAction->execute($trxId, 'kering');
assertTest("Progresses to 'kering'", $resKering['status'] === 'kering', $passed, $failed);

// Progression to setrika
$resSetrika = $updateAction->execute($trxId, 'setrika');
assertTest("Progresses to 'setrika'", $resSetrika['status'] === 'setrika', $passed, $failed);

// Progression to siap_ambil
$resSiap = $updateAction->execute($trxId, 'siap_ambil');
assertTest("Progresses to 'siap_ambil'", $resSiap['status'] === 'siap_ambil', $passed, $failed);
assertTest("Completion date is stamped on 'siap_ambil'", !empty($resSiap['transaction']->completion_date), $passed, $failed);
assertTest("Ready WhatsApp notification URL is generated", !empty($resSiap['ready_wa_url']) && str_contains($resSiap['ready_wa_url'], 'wa.me/6287766554433'), $passed, $failed);

// Attempt to mark selesai (pickup) while STILL UNPAID -> MUST FAIL!
$unpaidBlocked = false;
try {
    $updateAction->execute($trxId, 'selesai');
} catch (DomainException $e) {
    $unpaidBlocked = str_contains($e->getMessage(), 'belum lunas');
}
assertTest("Pickup ('selesai') is strictly blocked for unpaid orders", $unpaidBlocked, $passed, $failed);

// Now pay the order
$payAction->execute($trxId, 1, (float)$created['transaction']->grand_total);
$paidTrx = DB::table('transactions')->where('id', $trxId)->first();
assertTest("Payment is now 'lunas'", $paidTrx->payment_status === 'lunas', $passed, $failed);

// Now mark selesai (pickup) -> MUST SUCCEED!
$resSelesai = $updateAction->execute($trxId, 'selesai');
assertTest("Pickup ('selesai') succeeds after order is paid", $resSelesai['status'] === 'selesai', $passed, $failed);
assertTest("Pickup date is stamped on 'selesai'", !empty($resSelesai['transaction']->pickup_date), $passed, $failed);

// Verify customer earned 1 member point
$custAfter = DB::table('customers')->where('id', $customer->id)->first();
assertTest("Customer earned 1 member point upon completion", (int)$custAfter->member_points === 1, $passed, $failed);

// Verify rewind prevention: cannot revert completed order back to cuci
$rewindBlocked = false;
try {
    $updateAction->execute($trxId, 'cuci');
} catch (DomainException $e) {
    $rewindBlocked = true;
}
assertTest("Cannot rewind 'selesai' order back to working stages", $rewindBlocked, $passed, $failed);


echo "\n=== 2. ORDER CONTROLLER HTTP ENDPOINTS ===\n";
$admin = App\Models\User::where("username", "admin")->first();
Illuminate\Support\Facades\Auth::login($admin);

$httpKernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// 1. GET /orders
$reqIndex = Request::create('http://islaundry.localhost:8000/orders', 'GET');
$resIndex = $httpKernel->handle($reqIndex);
assertTest("GET /orders returns HTTP 200", $resIndex->getStatusCode() === 200, $passed, $failed);

// 2. GET /orders/{id} JSON
$reqShow = Request::create("http://islaundry.localhost:8000/orders/{$trxId}", 'GET');
$reqShow->headers->set('Accept', 'application/json');
$resShow = $httpKernel->handle($reqShow);
assertTest("GET /orders/{id} returns HTTP 200 JSON", $resShow->getStatusCode() === 200, $passed, $failed);
$showData = json_decode($resShow->getContent(), true);
assertTest("GET /orders/{id} contains ready_wa_url", !empty($showData['ready_wa_url']), $passed, $failed);

// 3. POST /orders/{id}/status for another new order
$order2 = $createAction->execute([
    'customer_id' => $customer->id,
    'branch_id' => $branch->id,
    'payment_status' => 'lunas',
    'amount_paid' => 100000,
    'items' => [
        ['package_id' => $cuciKomplitPkg->id, 'qty' => 3],
    ],
]);
$trx2Id = $order2['transaction']->id;

$reqUpdate = Request::create("http://islaundry.localhost:8000/orders/{$trx2Id}/status", 'POST', ['status' => 'cuci']);
$reqUpdate->headers->set('Accept', 'application/json');
$resUpdate = $httpKernel->handle($reqUpdate);
assertTest("POST /orders/{id}/status returns HTTP 200", $resUpdate->getStatusCode() === 200, $passed, $failed);
$updateData = json_decode($resUpdate->getContent(), true);
assertTest("Status updated via HTTP to 'cuci'", ($updateData['status'] ?? '') === 'cuci', $passed, $failed);

// Clean up all test data to prevent database pollution
DB::table('order_status_logs')->whereIn('transaction_id', [$trxId, $trx2Id])->delete();
DB::table('point_ledger')->where('customer_id', $customer->id)->delete();
DB::table('transaction_details')->whereIn('transaction_id', [$trxId, $trx2Id])->delete();
DB::table('transactions')->whereIn('id', [$trxId, $trx2Id])->delete();
DB::table('customers')->where('id', $customer->id)->delete();
DB::statement("SELECT setval(pg_get_serial_sequence('customers', 'id'), (SELECT COALESCE(MAX(id), 1) FROM customers));");
DB::statement("SELECT setval(pg_get_serial_sequence('transactions', 'id'), (SELECT COALESCE(MAX(id), 1) FROM transactions));");
DB::statement("SELECT setval(pg_get_serial_sequence('transaction_details', 'id'), (SELECT COALESCE(MAX(id), 1) FROM transaction_details));");
DB::statement("SELECT setval(pg_get_serial_sequence('point_ledger', 'id'), (SELECT COALESCE(MAX(id), 1) FROM point_ledger));");

echo "\n----------------------------------------\n";
echo "STEP 7 BACKEND TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";

exit($failed > 0 ? 1 : 0);
