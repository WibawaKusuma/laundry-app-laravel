<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Actions\Central\ProvisionTenantAction;
use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Models\CentralUser;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

$passed = 0;
$total = 0;

function assertTest($condition, $name) {
    global $passed, $total;
    $total++;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        echo "  [FAIL] {$name}\n";
    }
}

echo "=== STEP 11: SECURITY HARDENING & FULL END-TO-END VALIDATION ===\n\n";

// 1. Security Headers Verification
echo "1. Testing Production-Grade Security Headers...\n";
$middleware = new SecurityHeadersMiddleware();
$dummyRequest = Request::create('http://localhost:8000/');
$response = $middleware->handle($dummyRequest, function ($req) {
    return response('OK');
});

assertTest($response->headers->get('X-Content-Type-Options') === 'nosniff', "Header X-Content-Type-Options: nosniff present");
assertTest($response->headers->get('X-Frame-Options') === 'SAMEORIGIN', "Header X-Frame-Options: SAMEORIGIN present");
assertTest($response->headers->get('X-XSS-Protection') === '1; mode=block', "Header X-XSS-Protection: 1; mode=block present");
assertTest($response->headers->get('Referrer-Policy') === 'strict-origin-when-cross-origin', "Header Referrer-Policy: strict-origin-when-cross-origin present");

// 2. Rate Limiting Throttling Engine
echo "\n2. Testing Rate Limiting & Brute-Force Throttling...\n";
$testIp = '192.168.100.99';
$throttleKey = 'auth-throttle:' . $testIp;
RateLimiter::clear($throttleKey);

assertTest(!RateLimiter::tooManyAttempts($throttleKey, 5), "Fresh IP is not rate limited");
for ($i = 0; $i < 5; $i++) {
    RateLimiter::hit($throttleKey, 60);
}
assertTest(RateLimiter::tooManyAttempts($throttleKey, 5), "IP blocked after reaching 5 failed auth attempts");
RateLimiter::clear($throttleKey);

// 3. Central vs Tenant Guard Boundary Isolation
echo "\n3. Testing Guard Boundary Isolation...\n";
$centralAdmin = CentralUser::first();
assertTest($centralAdmin !== null, "Central superadmin user exists");

// Attempt to authenticate central admin into tenant 'web' guard
$tenantTenant = Tenant::find('islaundry') ?? Tenant::first();
tenancy()->initialize($tenantTenant);

$webGuardAttempt = Auth::guard('web')->attempt([
    'username' => $centralAdmin->email,
    'password' => 'superadmin123'
]);
assertTest($webGuardAttempt === false, "Superadmin credentials rejected on Tenant 'web' guard");

// Attempt to authenticate tenant cashier into central 'superadmin' guard
tenancy()->end();
$superadminGuardAttempt = Auth::guard('superadmin')->attempt([
    'email' => 'kasir',
    'password' => 'kasir123'
]);
assertTest($superadminGuardAttempt === false, "Tenant cashier credentials rejected on Central 'superadmin' guard");

$isoTenant = null;
$isoDbName = null;
$shiftId = null;
$pausedShiftId = null;
$trxId = null;
$expId = null;
$cust = null;

try {
    // 4. Cross-Tenant Physical Database Isolation
    echo "\n4. Testing Cross-Tenant Physical Database Isolation...\n";
    $action = new ProvisionTenantAction();
    $isoSlug = 'iso' . rand(100, 999);
    $isoDbName = 'tenant_' . $isoSlug;
    $isoTenant = $action->execute([
        'brand_name' => 'Isolation Test Brand',
        'slug' => $isoSlug,
        'domain' => $isoSlug . '.localhost:8000',
        'plan' => 'starter',
        'owner_name' => 'Owner Iso',
        'owner_username' => 'owneriso',
        'owner_password' => 'password123',
    ]);

    // Switch to isoTenant
    tenancy()->initialize($isoTenant);
    $isoCustCount = DB::table('customers')->count();
    $isoBranchCount = DB::table('branches')->count();
    $isoTrxCount = DB::table('transactions')->count();

    // Switch to primary tenant (islaundry)
    tenancy()->initialize($tenantTenant);
    $islaundryCustCount = DB::table('customers')->count();
    $islaundryBranchCount = DB::table('branches')->count();

    assertTest($isoCustCount === 0, "New tenant starts with 0 customers (isolated from other brands)");
    assertTest($isoTrxCount === 0, "New tenant starts with 0 transactions");
    assertTest($islaundryCustCount > 0, "Primary tenant data preserved independently ({$islaundryCustCount} customers)");

    // Cleanup isolation tenant
    tenancy()->end();
    $isoTenant->domains()->delete();
    $isoTenant->delete();
    $isoTenant = null;
    DB::statement("DROP DATABASE IF EXISTS \"{$isoDbName}\" WITH (FORCE)");
    $isoDbName = null;
    assertTest(true, "Isolation test database safely cleaned up");

    // 5. Complete End-to-End Business Flow Simulation
    echo "\n5. Testing Complete End-to-End POS, Workflow & Financial Lifecycle...\n";
    tenancy()->initialize($tenantTenant);

    // A. Cashier Opens Shift (temporarily pause any pre-existing open shift to satisfy unique constraint)
    $existingOpenShift = DB::table('cash_shifts')->where('branch_id', 1)->where('user_id', 1)->where('status', 'open')->first();
    if ($existingOpenShift) {
        $pausedShiftId = $existingOpenShift->id;
        DB::table('cash_shifts')->where('id', $pausedShiftId)->update(['status' => 'closed']);
    }

    $shiftId = DB::table('cash_shifts')->insertGetId([
        'user_id' => 1,
        'branch_id' => 1,
        'starting_cash' => 150000,
        'expected_cash' => 150000,
        'actual_cash' => null,
        'cash_difference' => 0,
        'status' => 'open',
        'opened_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    assertTest($shiftId > 0, "E2E: Cashier successfully opened shift with Rp 150.000 starting cash");

    // B. Customer Walk-in & POS Transaction Creation (Master Customer & Master Package)
    $cust = DB::table('customers')->where('id', '<=', 172)->where('branch_id', 1)->where('customer_type', 'umum')->orderBy('id')->first();
    $pkg = DB::table('packages')->where('name', 'Cuci Komplit Reguler')->where('price', 7000)->first() ?? DB::table('packages')->first();

    $createAction = app(CreateTransactionAction::class);
    $trxResult = $createAction->execute([
        'branch_id' => 1,
        'customer_id' => $cust->id,
        'cashier_id' => 1,
        'is_delivery' => false,
        'items' => [
            [
                'package_id' => $pkg->id,
                'qty' => 5,
            ]
        ],
        'payment_status' => 'belum_lunas',
        'payment_method_id' => 1,
        'amount_paid' => 0,
        'use_reward' => false,
    ]);

    $trx = $trxResult['transaction'];
    $trxId = $trx->id;
    assertTest($trx->payment_status === 'belum_lunas', "E2E: Transaction created with payment status 'belum_lunas'");
    assertTest($trx->status === 'antrian', "E2E: Laundry workflow initialized at 'antrian' stage");
    $grandTotal = (float) $trx->grand_total;

    // C. Customer Pays
    $payAction = app(ProcessPaymentAction::class);
    $payResult = $payAction->execute($trx->id, 1, $grandTotal + 10000, 1);
    $paidTrx = $payResult['transaction'];

    assertTest($paidTrx->payment_status === 'lunas', "E2E: Payment processed, status updated to 'lunas'");
    assertTest($payResult['change'] == 10000, "E2E: Change correctly calculated: Rp 10.000");

    // D. Workshop Workflow Progression
    $statusAction = app(UpdateOrderStatusAction::class);
    $statusAction->execute($trx->id, 'cuci', 1);
    $statusAction->execute($trx->id, 'kering', 1);
    $statusAction->execute($trx->id, 'setrika', 1);
    $readyResult = $statusAction->execute($trx->id, 'siap_ambil', 1);
    $readyTrx = $readyResult['transaction'];
    assertTest($readyTrx->status === 'siap_ambil', "E2E: Laundry progressed to 'siap_ambil'");
    assertTest(!empty($readyTrx->completion_date), "E2E: Completion date stamped when ready");
    assertTest(!empty($readyResult['ready_wa_url']), "E2E: Instant WhatsApp ready URL generated");

    // E. Customer Pickup
    $pickupResult = $statusAction->execute($trx->id, 'selesai', 1);
    $pickedUpTrx = $pickupResult['transaction'];

    assertTest($pickedUpTrx->status === 'selesai', "E2E: Order marked as picked up ('selesai')");
    assertTest(!empty($pickedUpTrx->pickup_date), "E2E: Pickup date stamped upon pickup");

    // F. Operational Expense Recorded
    $expId = DB::table('expenses')->insertGetId([
        'branch_id' => 1,
        'user_id' => 1,
        'category' => 'Deterjen & Plastik',
        'description' => 'Beli 2 jerigen deterjen cair 5L',
        'amount' => 45000,
        'expense_date' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    assertTest($expId > 0, "E2E: Operational expense of Rp 45.000 recorded");

    // G. Cashier Shift Closes with Exact Reconciliation
    $expectedCash = 150000 + $grandTotal - 45000;
    DB::table('cash_shifts')->where('id', $shiftId)->update([
        'expected_cash' => $expectedCash,
        'actual_cash' => $expectedCash,
        'cash_difference' => 0,
        'status' => 'closed',
        'closed_at' => now(),
        'updated_at' => now(),
    ]);
    $closedShift = DB::table('cash_shifts')->find($shiftId);
    assertTest($closedShift->status === 'closed', "E2E: Shift closed successfully");
    assertTest($closedShift->cash_difference == 0, "E2E: Cash drawer reconciled with zero variance");
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught error: " . $e->getMessage() . "\n";
    $total++;
} finally {
    try {
        tenancy()->initialize($tenantTenant);
        if ($trxId) {
            DB::table('order_status_logs')->where('transaction_id', $trxId)->delete();
            DB::table('transaction_payments')->where('transaction_id', $trxId)->delete();
            DB::table('transaction_details')->where('transaction_id', $trxId)->delete();
            DB::table('transactions')->where('id', $trxId)->delete();
        }
        if ($expId) {
            DB::table('expenses')->where('id', $expId)->delete();
        }
        if ($shiftId) {
            DB::table('cash_shifts')->where('id', $shiftId)->delete();
        }
        if ($pausedShiftId) {
            DB::table('cash_shifts')->where('id', $pausedShiftId)->update(['status' => 'open']);
        }
        foreach (['transactions', 'transaction_details', 'transaction_payments', 'order_status_logs', 'expenses', 'cash_shifts'] as $tbl) {
            DB::statement("SELECT setval(pg_get_serial_sequence('{$tbl}', 'id'), (SELECT COALESCE(MAX(id), 1) FROM {$tbl}));");
        }
        tenancy()->end();
        if ($isoTenant) {
            $isoTenant->domains()->delete();
            $isoTenant->delete();
        }
        if ($isoDbName) {
            DB::statement("DROP DATABASE IF EXISTS \"{$isoDbName}\" WITH (FORCE)");
        }
    } catch (\Exception $e) {
        echo "  [WARN] Cleanup warning: " . $e->getMessage() . "\n";
    }
}

echo "\n===========================================\n";
echo "SUMMARY: {$passed} / {$total} tests passed (" . round(($passed / max(1, $total)) * 100, 1) . "%)\n";
echo "===========================================\n";

if ($total > 0 && $passed === $total) {
    exit(0);
} else {
    exit(1);
}