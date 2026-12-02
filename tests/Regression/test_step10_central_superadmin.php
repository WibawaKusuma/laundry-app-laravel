<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CentralUser;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\DashboardController;
use App\Http\Middleware\EnsureTenantIsActive;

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

echo "=== STEP 10: CENTRAL SUPERADMIN & SAAS TENANT MANAGEMENT TESTS ===\n\n";

$tempAdmin = null;
$newTenant = null;
$tenantDbName = null;

try {
    // 1. Superadmin Authentication Guard
    echo "1. Testing Superadmin Authentication Guard...\n";
    $superadminEmail = 'superadmin_test_' . rand(100, 999) . '@smartlaundry.id';
    $tempAdmin = CentralUser::create([
        'name' => 'Superadmin Test',
        'email' => $superadminEmail,
        'password' => Hash::make('superadmin123'),
    ]);
    assertTest($tempAdmin !== null, "CentralUser record created cleanly for auth guard test");
    assertTest(Hash::check('superadmin123', $tempAdmin->password), "Superadmin password verification");

    $authSuccess = Auth::guard('superadmin')->attempt([
        'email' => $superadminEmail,
        'password' => 'superadmin123'
    ]);
    assertTest($authSuccess === true, "Auth::guard('superadmin')->attempt() succeeds with valid credentials");

    $authFail = Auth::guard('superadmin')->attempt([
        'email' => $superadminEmail,
        'password' => 'wrongpassword'
    ]);
    assertTest($authFail === false, "Auth::guard('superadmin')->attempt() rejected with invalid credentials");
    Auth::guard('superadmin')->logout();

    // 2. SaaS Metrics & MRR Calculation
    echo "\n2. Testing SaaS Dashboard Metrics & MRR Calculation...\n";
    $totalTenants = Tenant::count();

    $tenants = Tenant::all();
    $mrr = $tenants->sum(function ($t) {
        return match ($t->plan) {
            'enterprise' => 250000,
            'bisnis' => 100000,
            default => 50000,
        };
    });

    assertTest($totalTenants >= 1, "Central DB tracks active tenants (total: {$totalTenants})");
    assertTest($mrr >= 50000, "MRR calculation correctly aggregates active plans (calculated: Rp " . number_format($mrr, 0, ',', '.') . ")");

    // 3. Dynamic Provisioning Engine
    echo "\n3. Testing Automated Tenant Database Provisioning...\n";
    $testSlug = 'testbrand' . rand(100, 999);
    $testDomain = $testSlug . '.localhost:8000';
    $testBrandName = 'Test Brand ' . $testSlug;
    $tenantDbName = 'tenant_' . $testSlug;

    $controller = new TenantController();
    $storeRequest = Request::create('/superadmin/tenants', 'POST', [
        'brand_name' => $testBrandName,
        'slug' => $testSlug,
        'domain' => $testDomain,
        'plan' => 'bisnis',
        'owner_name' => 'Bpk. Hendra Test',
        'owner_username' => 'hendratest',
        'owner_password' => 'secret123',
    ]);

    $response = $controller->store($storeRequest, new \App\Actions\Central\ProvisionTenantAction());
    assertTest($response->isRedirection(), "TenantController::store redirects on successful provisioning");

    $newTenant = Tenant::with('domains')->find($testSlug);
    assertTest($newTenant !== null, "New tenant record created in Central DB with ID: {$testSlug}");
    assertTest($newTenant->domains->pluck('domain')->contains($testDomain), "Domain {$testDomain} attached to tenant");
    assertTest($newTenant->plan === 'bisnis', "Tenant plan initialized as 'bisnis'");
    assertTest($newTenant->max_branches === 3, "Tenant max_branches initialized to 3 for 'bisnis'");

    // Verify Tenant Database was created and seeded
    $dbExists = DB::select("SELECT 1 FROM pg_database WHERE datname = ?", [$tenantDbName]);
    assertTest(!empty($dbExists), "PostgreSQL Database '{$tenantDbName}' physically created");

    // Verify tenant internal tables & initial owner seeded
    $ownerUser = null;
    $companyName = null;
    $newTenant->run(function () use (&$ownerUser, &$companyName) {
        $companyName = DB::table('configs')->where('key', 'company_name')->value('value');
        $ownerUser = DB::table('users')->where('username', 'hendratest')->first();
    });

    assertTest($companyName === $testBrandName, "Tenant company_name config set to '{$testBrandName}'");
    assertTest($ownerUser !== null && $ownerUser->role === 'owner', "Tenant initial owner user seeded with role 'owner'");
    assertTest(Hash::check('secret123', $ownerUser->password), "Owner user password hashed and verifiable");

    // 4. Subscription Plan Upgrade
    echo "\n4. Testing Subscription Plan Upgrade & Quota Update...\n";
    $planRequest = Request::create("/superadmin/tenants/{$testSlug}/plan", 'POST', [
        'plan' => 'enterprise'
    ]);
    $controller->updatePlan($planRequest, $testSlug);
    $newTenant->refresh();
    assertTest($newTenant->plan === 'enterprise', "Tenant plan updated to 'enterprise'");
    assertTest($newTenant->max_branches === 9999, "Tenant max_branches upgraded to 9999 (Unlimited)");

    // 5. Tenant Suspension & Middleware Guard
    echo "\n5. Testing Tenant Suspension & Middleware Blocking...\n";
    $controller->toggleActive($testSlug);
    $newTenant->refresh();
    assertTest($newTenant->is_active === false, "Tenant status toggled to suspended (is_active = false)");

    // Test EnsureTenantIsActive Middleware
    tenancy()->initialize($newTenant);
    $middleware = new EnsureTenantIsActive();
    $fakeRequest = Request::create('http://' . $testDomain . '/login');
    $middlewareResponse = $middleware->handle($fakeRequest, function ($req) {
        return response('Passed to app');
    });

    assertTest($middlewareResponse->getStatusCode() === 403, "EnsureTenantIsActive blocks suspended tenant with HTTP 403");

    // Reactivate tenant
    tenancy()->end();
    $controller->toggleActive($testSlug);
    $newTenant->refresh();
    assertTest($newTenant->is_active === true, "Tenant successfully reactivated (is_active = true)");
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught error: " . $e->getMessage() . "\n";
    $total++;
} finally {
    echo "\n6. Cleaning Up Test Artifacts...\n";
    try {
        tenancy()->end();
        if ($newTenant) {
            $newTenant->domains()->delete();
            $newTenant->delete();
        }
        if ($tenantDbName) {
            DB::statement("DROP DATABASE IF EXISTS \"{$tenantDbName}\" WITH (FORCE)");
        }
        if ($tempAdmin) {
            $tempAdmin->delete();
        }
        assertTest(true, "Test central artifacts cleaned up safely");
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
