<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize('islaundry');

use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Models\User;
use App\Services\BenefitCalculatorService;
use App\Services\ReceiptBuilderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
$receipt = new ReceiptBuilderService();
$createAction = new CreateTransactionAction($calc);
$payAction = new ProcessPaymentAction();
$updateAction = new UpdateOrderStatusAction($receipt);

$customer = DB::table('customers')->where('id', '<=', 172)->where('branch_id', 1)->where('phone', 'LIKE', '08%')->orderBy('id')->first();
$expectedWaDigits = '62' . substr(preg_replace('/\D/', '', $customer->phone), 1);

$branch = DB::table('branches')->first();
$cuciKomplitPkg = DB::table('packages')->where('name', 'LIKE', '%Cuci Komplit%')->first();
$createdTrxIds = [];
$origRequireShift = DB::table('configs')->where('key', 'require_open_shift')->value('value');

try {
    DB::table('configs')->updateOrInsert(['key' => 'require_open_shift'], ['value' => '0', 'updated_at' => now()]);
    assertTest("Master customer from SQL dump exists", $customer !== null, $passed, $failed);
    assertTest("Master Cuci Komplit package exists", $cuciKomplitPkg !== null, $passed, $failed);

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
    $createdTrxIds[] = $trxId;

    assertTest("Initial order status is 'antrian'", $created['transaction']->status === 'antrian', $passed, $failed);

    $resCuci = $updateAction->execute($trxId, 'cuci');
    assertTest("Progresses to 'cuci'", $resCuci['status'] === 'cuci', $passed, $failed);

    $resKering = $updateAction->execute($trxId, 'kering');
    assertTest("Progresses to 'kering'", $resKering['status'] === 'kering', $passed, $failed);

    $resSetrika = $updateAction->execute($trxId, 'setrika');
    assertTest("Progresses to 'setrika'", $resSetrika['status'] === 'setrika', $passed, $failed);

    $resSiap = $updateAction->execute($trxId, 'siap_ambil');
    assertTest("Progresses to 'siap_ambil'", $resSiap['status'] === 'siap_ambil', $passed, $failed);
    assertTest("Completion date is stamped on 'siap_ambil'", !empty($resSiap['transaction']->completion_date), $passed, $failed);
    assertTest("Ready WhatsApp notification URL is generated", !empty($resSiap['ready_wa_url']) && str_contains($resSiap['ready_wa_url'], "wa.me/{$expectedWaDigits}"), $passed, $failed);

    $unpaidBlocked = false;
    try {
        $updateAction->execute($trxId, 'selesai');
    } catch (DomainException $e) {
        $unpaidBlocked = str_contains($e->getMessage(), 'belum lunas');
    }
    assertTest("Pickup ('selesai') is strictly blocked for unpaid orders", $unpaidBlocked, $passed, $failed);

    // Pay the order (this used to crash on removed isPointEarningItem when status=selesai, now clean!)
    $payAction->execute($trxId, 1, (float)$created['transaction']->grand_total);
    $paidTrx = DB::table('transactions')->where('id', $trxId)->first();
    assertTest("Payment is now 'lunas'", $paidTrx->payment_status === 'lunas', $passed, $failed);

    $resSelesai = $updateAction->execute($trxId, 'selesai');
    assertTest("Pickup ('selesai') succeeds after order is paid", $resSelesai['status'] === 'selesai', $passed, $failed);
    assertTest("Pickup date is stamped on 'selesai'", !empty($resSelesai['transaction']->pickup_date), $passed, $failed);

    // Test atomic 2-stage direct pickup + payment (antrian -> pay with completeOrder=true -> selesai in 1 DB transaction)
    $atomicCreated = $createAction->execute($orderData);
    $atomicId = $atomicCreated['transaction']->id;
    $createdTrxIds[] = $atomicId;
    $atomicPay = $payAction->execute($atomicId, 1, (float) $atomicCreated['transaction']->grand_total, 1, null, null, true);
    assertTest("Atomic 2-stage pay+pickup transitions 'antrian' directly to 'selesai'", $atomicPay['order_completed'] === true && $atomicPay['transaction']->status === 'selesai' && !empty($atomicPay['transaction']->pickup_date), $passed, $failed);

    $rewindBlocked = false;
    try {
        $updateAction->execute($trxId, 'cuci');
    } catch (DomainException $e) {
        $rewindBlocked = true;
    }
    assertTest("Cannot rewind 'selesai' order back to working stages", $rewindBlocked, $passed, $failed);

    echo "\n=== 2. ORDER CONTROLLER HTTP ENDPOINTS & BRANCH ISOLATION ===\n";
    $admin = User::where('username', 'admin')->first();
    Auth::login($admin);

    $httpKernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

    $reqIndex = Request::create('http://islaundry.localhost:8000/orders', 'GET');
    $resIndex = $httpKernel->handle($reqIndex);
    assertTest("GET /orders returns HTTP 200", $resIndex->getStatusCode() === 200, $passed, $failed);

    $reqShow = Request::create("http://islaundry.localhost:8000/orders/{$trxId}", 'GET');
    $reqShow->headers->set('Accept', 'application/json');
    $resShow = $httpKernel->handle($reqShow);
    $showData = json_decode($resShow->getContent(), true);
    assertTest("GET /orders/{id} returns HTTP 200 JSON", $resShow->getStatusCode() === 200 && isset($showData['transaction']), $passed, $failed);
    assertTest("GET /orders/{id} contains ready_wa_url", !empty($showData['ready_wa_url']), $passed, $failed);

    // Verify Tabanan user CANNOT view Darmasaba order
    $kasirTabanan = User::make(['id' => 9998, 'username' => 'tabanan_test', 'role' => 'kasir', 'branch_id' => 3, 'is_active' => true]);
    Auth::setUser($kasirTabanan);
    $reqShowOtherBranch = Request::create("http://islaundry.localhost:8000/orders/{$trxId}", 'GET');
    $reqShowOtherBranch->headers->set('Accept', 'application/json');
    $reqShowOtherBranch->setUserResolver(fn() => $kasirTabanan);
    $resShowOther = (new App\Http\Controllers\Tenant\OrderController())->show($reqShowOtherBranch, $trxId, $receipt);
    assertTest("Branch 3 kasir receives 404 when trying to inspect Branch 1 order", $resShowOther->getStatusCode() === 404, $passed, $failed);

    // Restore admin for status log test
    Auth::login($admin);
    DB::table('transactions')->where('id', $trxId)->update(['status' => 'antrian', 'pickup_date' => null]);

    $session = app('session.store');
    $session->start();
    $reqStatus = Request::create("http://islaundry.localhost:8000/orders/{$trxId}/status", 'POST', [
        'status' => 'cuci',
        'rack_location' => 'Rak B-02',
    ], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $session->token()]);
    $reqStatus->setLaravelSession($session);
    $resStatus = $httpKernel->handle($reqStatus);
    $statusJson = json_decode($resStatus->getContent(), true);
    assertTest("POST /orders/{id}/status returns HTTP 200", $resStatus->getStatusCode() === 200, $passed, $failed);
    assertTest("Status updated via HTTP to 'cuci'", ($statusJson['status'] ?? '') === 'cuci', $passed, $failed);
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught error: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    if ($origRequireShift !== null) {
        DB::table('configs')->updateOrInsert(['key' => 'require_open_shift'], ['value' => $origRequireShift, 'updated_at' => now()]);
    } else {
        DB::table('configs')->where('key', 'require_open_shift')->delete();
    }
    if (!empty($createdTrxIds)) {
        DB::table('order_status_logs')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transaction_payments')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transaction_details')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transactions')->whereIn('id', $createdTrxIds)->delete();
    }
    foreach (['transactions', 'transaction_details', 'transaction_payments', 'order_status_logs'] as $tbl) {
        DB::statement("SELECT setval(pg_get_serial_sequence('{$tbl}', 'id'), (SELECT COALESCE(MAX(id), 1) FROM {$tbl}));");
    }
}

echo "\n----------------------------------------\n";
echo "STEP 7 BACKEND TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";

exit($failed > 0 || $passed === 0 ? 1 : 0);
