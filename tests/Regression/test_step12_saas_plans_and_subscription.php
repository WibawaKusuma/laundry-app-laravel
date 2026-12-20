<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Middleware\CheckSubscriptionActive;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\PointLedgerService;
use App\Support\PlanRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$passed = 0;
$failed = 0;

function assertStep12(string $label, bool $condition, int &$passed, int &$failed): void
{
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "=== STEP 12: DYNAMIC PLANS, SUBSCRIPTION LOCK, POINTS LEDGER & AUDIT ===\n";

$tenant = Tenant::findOrFail('islaundry');
$origExpires = $tenant->subscription_expires_at;
$origPlan = $tenant->plan;

try {
    // 1. Dynamic Plan Registry
    PlanRegistry::clearCache();
    $starter = PlanRegistry::forCode('starter');
    $bisnis = PlanRegistry::forCode('bisnis');
    $enterprise = PlanRegistry::forCode('enterprise');
    assertStep12('Central plans table seeds starter/bisnis/enterprise', Plan::count() >= 3, $passed, $failed);
    assertStep12('Starter plan max_users = 3, max_branches = 1', $starter['max_users'] === 3 && $starter['max_branches'] === 1, $passed, $failed);
    assertStep12('Bisnis plan includes reports & expenses', in_array('reports', $bisnis['allowed_modules'], true) && in_array('expenses', $bisnis['allowed_modules'], true), $passed, $failed);
    assertStep12('Enterprise plan allows points feature', in_array('points', $enterprise['allowed_features'], true), $passed, $failed);

    // 2. Subscription Status (Expiring Soon <= 14 days & Expired Lock)
    $tenant->subscription_expires_at = now()->addDays(10);
    $tenant->save();
    $soon = PlanRegistry::subscriptionStatus($tenant->fresh());
    assertStep12('Subscription <= 14 days flagged as expiring_soon', $soon['is_expiring_soon'] === true && $soon['is_expired'] === false, $passed, $failed);

    $tenant->subscription_expires_at = now()->subDays(2);
    $tenant->save();
    tenancy()->end();
    tenancy()->initialize($tenant->fresh());
    $expired = PlanRegistry::subscriptionStatus();
    assertStep12('Past subscription_expires_at flagged as expired', $expired['is_expired'] === true, $passed, $failed);

    $owner = User::where('role', 'owner')->first();
    Auth::login($owner);
    $mw = new CheckSubscriptionActive();
    $posReq = Request::create('http://islaundry.localhost:8000/pos/calculate', 'POST');
    $posReq->headers->set('Accept', 'application/json');
    $posReq->setUserResolver(fn () => $owner);
    $posRes = $mw->handle($posReq, fn () => response('OK', 200));
    assertStep12('Expired subscription blocks POS JSON with HTTP 403', $posRes->getStatusCode() === 403, $passed, $failed);

    // Restore active subscription
    $tenant->subscription_expires_at = now()->addMonth();
    $tenant->save();
    tenancy()->end();
    tenancy()->initialize($tenant->fresh());
    $activeRes = $mw->handle($posReq, fn () => response('OK', 200));
    assertStep12('Active subscription allows POS request (HTTP 200)', $activeRes->getStatusCode() === 200, $passed, $failed);

    // 3. PointLedgerService double-entry invariant
    $customer = DB::table('customers')->first();
    $branchId = (int) $customer->branch_id;
    $origPts = (int) ($customer->poin_member ?? 0);
    $ledger = new PointLedgerService();
    $afterEarn = $ledger->earn($branchId, (int) $customer->id, null, 25, $owner->id, 'Test earn step 12');
    $afterRedeem = $ledger->redeem($branchId, (int) $customer->id, null, 10, $owner->id, 'Test redeem step 12');
    $dbPts = (int) DB::table('customers')->where('id', $customer->id)->value('poin_member');
    assertStep12('PointLedgerService earn(+25) & redeem(-10) syncs customers.poin_member', $afterEarn === ($origPts + 25) && $afterRedeem === ($origPts + 15) && $dbPts === ($origPts + 15), $passed, $failed);

    // Cleanup test point logs & restore customer points
    DB::table('poin_member_log')->where('customer_id', $customer->id)->whereIn('description', ['Test earn step 12', 'Test redeem step 12'])->delete();
    DB::table('customers')->where('id', $customer->id)->update(['poin_member' => $origPts]);

    // 4. ActivityLogger writes to activity_logs
    ActivityLogger::log('test.step12', 'Verifikasi audit log step 12', 'System', null, $branchId, $owner->id);
    $logRow = DB::table('activity_logs')->where('action', 'test.step12')->first();
    assertStep12('ActivityLogger inserts audit row', $logRow !== null, $passed, $failed);
    if ($logRow) {
        DB::table('activity_logs')->where('id', $logRow->id)->delete();
    }
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    $tenant->subscription_expires_at = $origExpires && now()->lt($origExpires) ? $origExpires : now()->addMonth();
    $tenant->plan = $origPlan;
    $tenant->save();
    PlanRegistry::clearCache();
}

echo "\nSUMMARY: {$passed} / " . ($passed + $failed) . " tests passed (" . ($failed === 0 ? '100%' : 'FAILED') . ")\n";
exit($failed > 0 ? 1 : 0);
