<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize(\App\Models\Tenant::find('islaundry'));

use App\Actions\Tenant\CreateTransactionAction;
use App\Http\Requests\Tenant\StoreTransactionRequest;
use App\Models\User;
use App\Services\BenefitCalculatorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

$passed = 0;
$failed = 0;

function assertTest($label, $condition) {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

$createdTrxIds = [];
$origRequireShift = DB::table('configs')->where('key', 'require_open_shift')->value('value');
$pkgKomplit = DB::table('packages')->where('name', 'Cuci Komplit Reguler')->where('price', 7000)->first();
assertTest("Master package Cuci Komplit Reguler (Rp 7.000) exists", $pkgKomplit !== null);

try {
    DB::table('configs')->updateOrInsert(['key' => 'require_open_shift'], ['value' => '0', 'updated_at' => now()]);
    echo "=== AUDIT TEST 1: STORE TRANSACTION REQUEST VALIDATION ===\n";

    $requestRules = (new StoreTransactionRequest())->rules();

    $v1 = Validator::make(['items' => [], 'payment_status' => 'lunas'], $requestRules);
    assertTest("Fails when items is empty", $v1->fails());

    $v2 = Validator::make([
        'items' => [['package_id' => 999999, 'qty' => 2]],
        'payment_status' => 'lunas'
    ], $requestRules);
    assertTest("Fails when package_id does not exist", $v2->fails());

    $v3 = Validator::make([
        'items' => [['package_id' => $pkgKomplit->id, 'qty' => 1]],
        'payment_status' => 'kasbon'
    ], $requestRules);
    assertTest("Fails when payment_status is not lunas/dp/belum_lunas", $v3->fails());

    $v4 = Validator::make([
        'branch_id' => 1,
        'items' => [['package_id' => $pkgKomplit->id, 'qty' => 3]],
        'payment_status' => 'lunas',
        'amount_paid' => 21000,
        'estimated_days' => 2,
    ], $requestRules);
    assertTest("Passes with complete valid payload", !$v4->fails());

    echo "\n=== AUDIT TEST 2: BRANCH ISOLATION SECURITY GUARD ===\n";

    $calc = new BenefitCalculatorService();
    $action = new CreateTransactionAction($calc);

    $kasir = User::where('username', 'kasir')->first();
    $cust = DB::table('customers')->where('id', '<=', 172)->where('branch_id', 1)->where('customer_type', 'umum')->orderBy('id')->first();

    $spoofPayload = [
        'branch_id' => 3, // Attacker tries to inject Tabanan
        'customer_id' => $cust->id,
        'items' => [
            ['package_id' => $pkgKomplit->id, 'qty' => 2, 'piece_count' => 5],
        ],
        'payment_status' => 'lunas',
        'amount_paid' => 14000,
    ];

    $res = $action->execute($spoofPayload, $kasir);
    $trx = $res['transaction'];
    $createdTrxIds[] = $trx->id;

    assertTest("Cashier branch_id is strictly enforced to 1 (ignoring spoofed branch_id 3)", (int) $trx->branch_id === 1);

    echo "\n=== AUDIT TEST 3: CLEAN SNAPSHOTS IN TRANSACTIONS & DETAILS ===\n";

    $cleanPayload = [
        'branch_id' => 1,
        'customer_id' => $cust->id,
        'items' => [
            ['package_id' => $pkgKomplit->id, 'qty' => 7, 'piece_count' => 12, 'notes' => 'Harum'],
        ],
        'payment_status' => 'lunas',
        'amount_paid' => 49000,
        'perfume_name' => 'Lavender',
    ];

    $resClean = $action->execute($cleanPayload, $kasir);
    $trxClean = $resClean['transaction'];
    $createdTrxIds[] = $trxClean->id;
    $detailsClean = DB::table('transaction_details')->where('transaction_id', $trxClean->id)->first();

    assertTest("Header subtotal normal is 49.000", (int) $trxClean->subtotal_normal === 49000);
    assertTest("Header discount total is 0", (int) $trxClean->discount_total === 0);
    assertTest("Header grand total is 49.000", (int) $trxClean->grand_total === 49000);
    assertTest("Header customer_name_snapshot matches customer", $trxClean->customer_name_snapshot === $cust->name);

    assertTest("Detail qty is 7.00", (float) $detailsClean->qty === 7.00);
    assertTest("Detail package_name_snapshot is snapshotted", $detailsClean->package_name_snapshot === $pkgKomplit->name);
    assertTest("Detail unit_name_snapshot is snapshotted", !empty($detailsClean->unit_name_snapshot));
    assertTest("Detail discount_amount is snapshotted to 0", (int) $detailsClean->discount_amount === 0);
    assertTest("Detail piece_count is 12 pcs", (int) $detailsClean->piece_count === 12);
    assertTest("Detail customer_notes is Harum", $detailsClean->customer_notes === 'Harum');

    $paymentLog = DB::table('transaction_payments')->where('transaction_id', $trxClean->id)->first();
    assertTest("Payment ledger created with amount 49.000 and is_void=false", (int) $paymentLog->amount === 49000 && !$paymentLog->is_void);

    $statusLog = DB::table('order_status_logs')->where('transaction_id', $trxClean->id)->first();
    assertTest("Initial order status log created with antrian", $statusLog->to_status === 'antrian');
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

echo "\n============================================\n";
echo "FINAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================\n";

exit($failed > 0 || $passed === 0 ? 1 : 0);
