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
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

$calc = new BenefitCalculatorService();
$createAction = new CreateTransactionAction($calc);
$payAction = new ProcessPaymentAction();
$cancelAction = new CancelTransactionAction();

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

$cust = DB::table('customers')->where('id', '<=', 172)->where('branch_id', 1)->where('customer_type', 'umum')->orderBy('id')->first();
$pkgKomplit = DB::table('packages')->where('name', 'Cuci Komplit Reguler')->where('price', 7000)->first();
$pkgLipat = DB::table('packages')->where('name', 'Cuci Lipat Reguler')->where('price', 5000)->first();

assertCondition("Master customer from SQL dump exists in Darmasaba", $cust !== null);
assertCondition("Master package Cuci Komplit Reguler (Rp 7.000) exists", $pkgKomplit !== null);
assertCondition("Master package Cuci Lipat Reguler (Rp 5.000) exists", $pkgLipat !== null);

$createdTrxIds = [];
$origRequireShift = DB::table('configs')->where('key', 'require_open_shift')->value('value');

try {
    DB::table('configs')->updateOrInsert(['key' => 'require_open_shift'], ['value' => '0', 'updated_at' => now()]);
    // 1.1 Create paid order with 7 kg Cuci Komplit Reguler
    $payload = [
        'branch_id' => 1,
        'customer_id' => $cust->id,
        'items' => [
            ['package_id' => $pkgKomplit->id, 'qty' => 7, 'notes' => 'Baju putih dipisah'],
        ],
        'payment_method_id' => 1,
        'payment_status' => 'lunas',
        'amount_paid' => 50000,
        'estimated_days' => 2,
    ];

    $res = $createAction->execute($payload, 1);
    $trx = $res['transaction'];
    $createdTrxIds[] = $trx->id;

    assertCondition("Invoice code starts with INV-", str_starts_with($trx->invoice_code, 'INV-'));
    assertCondition("Customer name snapshot saved on transaction", $trx->customer_name_snapshot === $cust->name);
    assertCondition("Subtotal normal is 49000", (int) $trx->subtotal_normal === 49000);
    assertCondition("Clean calculation grants 0 discount", (int) $trx->discount_total === 0);
    assertCondition("Grand total is 49000", (int) $trx->grand_total === 49000);
    assertCondition("Payment status is lunas", $trx->payment_status === 'lunas');
    assertCondition("Change amount is 1000", (int) $res['change'] === 1000);
    assertCondition("Package snapshot saved on detail", $res['details'][0]->package_name_snapshot === $pkgKomplit->name);

    // 1.2 Cross-branch customer protection (Darmasaba customer cannot be attached to Tabanan branch 3)
    $crossBranchBlocked = false;
    try {
        $createAction->execute([
            'branch_id' => 3,
            'customer_id' => $cust->id,
            'items' => [['package_id' => $pkgKomplit->id, 'qty' => 2]],
            'payment_status' => 'belum_lunas',
        ], 1);
    } catch (\DomainException $e) {
        $crossBranchBlocked = true;
    }
    assertCondition("Darmasaba customer rejected when creating transaction for Branch 3 (Tabanan)", $crossBranchBlocked);

    // 1.3 ON DELETE RESTRICT enforcement on master customer & package
    $restrictBlocked = false;
    try {
        DB::table('customers')->where('id', $cust->id)->delete();
    } catch (QueryException $e) {
        $restrictBlocked = true;
    }
    assertCondition("ON DELETE RESTRICT prevents deleting customer with existing transactions", $restrictBlocked);

    echo "\n=== 2. PROCESS PAYMENT & CANCEL VOID ACTION TEST ===\n";

    // 2.1 Create DP order then pay off, then cancel to verify voiding
    $dpPayload = [
        'branch_id' => 1,
        'customer_id' => $cust->id,
        'items' => [
            ['package_id' => $pkgLipat->id, 'qty' => 3, 'notes' => 'Cuci lipat'], // 15.000
        ],
        'payment_method_id' => 1,
        'payment_status' => 'dp',
        'amount_paid' => 5000,
        'estimated_days' => 2,
    ];

    $resDp = $createAction->execute($dpPayload, 1);
    $dpTrx = $resDp['transaction'];
    $createdTrxIds[] = $dpTrx->id;
    assertCondition("DP order created with payment_status dp and remaining 10000", $dpTrx->payment_status === 'dp' && (int) $dpTrx->remaining_balance === 10000);

    // 2.2 Pay off remaining 10.000
    $payRes = $payAction->execute($dpTrx->id, 1, 15000, 1);
    assertCondition("Payment processed: status becomes lunas", $payRes['transaction']->payment_status === 'lunas');
    assertCondition("Payment processed: change is 5000", (int) $payRes['change'] === 5000);

    // 2.3 Cancel order -> payments MUST be marked is_void = true
    $cancelRes = $cancelAction->execute($dpTrx->id, 'Salah input nota oleh kasir', 1);
    $voidCount = DB::table('transaction_payments')->where('transaction_id', $dpTrx->id)->where('is_void', true)->count();
    assertCondition("Cancel order: status is batal", $cancelRes['transaction']->status === 'batal');
    assertCondition("Cancel order: all 2 payments marked is_void = true", $voidCount === 2);

    echo "\n=== 3. HTTP ROUTE DISPATCH TEST ===\n";
    $admin = App\Models\User::where('username', 'admin')->first();
    Illuminate\Support\Facades\Auth::login($admin);

    $httpKernel = $app->make('Illuminate\Contracts\Http\Kernel');
    $reqPos = Illuminate\Http\Request::create('http://islaundry.localhost/pos', 'GET');
    $respPos = $httpKernel->handle($reqPos);
    assertCondition("GET /pos returns HTTP 200", $respPos->getStatusCode() === 200);

    $session = app('session.store');
    $session->start();
    $reqCalc = Illuminate\Http\Request::create(
        'http://islaundry.localhost/pos/calculate',
        'POST',
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $session->token()],
        json_encode([
            'items' => [
                ['name' => $pkgKomplit->name, 'price' => (float) $pkgKomplit->price, 'qty' => 7, 'unit_name' => 'kg'],
            ],
            'customer_id' => $cust->id,
        ])
    );
    $reqCalc->setLaravelSession($session);
    $respCalc = $httpKernel->handle($reqCalc);
    assertCondition("POST /pos/calculate returns HTTP 200", $respCalc->getStatusCode() === 200);
    $calcData = json_decode($respCalc->getContent(), true);
    assertCondition("Live calculate returns grand total 49000", ($calcData['grand_total'] ?? 0) == 49000);
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught error: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    tenancy()->initialize(\App\Models\Tenant::find('islaundry'));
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
echo "FINAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";
exit($failed > 0 || $passed === 0 ? 1 : 0);
