<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

tenancy()->initialize('islaundry');

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

echo "=== 1. AUTHENTICATION & LOGIN TESTS ===\n";

// Fetch real users, or mock in-memory produksi user if absent
$owner = User::where('username', 'owner')->first();
$kasir = User::where('username', 'kasir')->first();
$produksi = User::where('username', 'produksi')->first() ?? User::make([
    'id' => 9999,
    'username' => 'produksi_test',
    'name' => 'Staff Produksi Test',
    'role' => 'produksi',
    'branch_id' => 1,
    'is_active' => true,
]);

$tenantModel = tenancy()->tenant;
$origPlan = $tenantModel->plan;
$origMaxBranches = $tenantModel->max_branches;

try {
    // 1. Password Auth Attempt
    $loginSuccess = Auth::attempt(['username' => 'owner', 'password' => 'owner123']);
    assertTest("Password login with correct credentials succeeds", $loginSuccess, $passed, $failed);
    Auth::logout();

    $loginWrong = Auth::attempt(['username' => 'owner', 'password' => 'wrongpass']);
    assertTest("Password login with incorrect password fails", !$loginWrong, $passed, $failed);

    // 2. PIN Auth Test
    $kasirWithPin = User::where('username', 'kasir')->where('pin', '1234')->first();
    assertTest("Kasir PIN verification succeeds", $kasirWithPin !== null, $passed, $failed);

    $kasirWrongPin = User::where('username', 'kasir')->where('pin', '9999')->first();
    assertTest("Kasir wrong PIN verification fails", $kasirWrongPin === null, $passed, $failed);


    echo "\n=== 2. ROLE-BASED ACCESS CONTROL (RBAC) TESTS ===\n";

    $middleware = new App\Http\Middleware\CheckTenantRole();
    $session = app('session.store');
    $session->start();

    // Kasir attempting to access branches (needs owner)
    Auth::login($kasir);
    $reqBranches = Request::create('http://islaundry.localhost:8000/branches', 'GET');
    $reqBranches->setLaravelSession($session);
    $reqBranches->setUserResolver(fn() => $kasir);
    $app->instance('request', $reqBranches);
    $resKasirBranches = $middleware->handle($reqBranches, fn($r) => response('OK'), 'owner');
    assertTest("Kasir is blocked from accessing /branches", $resKasirBranches->getStatusCode() === 302, $passed, $failed);

    // Produksi attempting to access POS (needs owner, admin_cabang, kasir)
    Auth::setUser($produksi);
    $reqPos = Request::create('http://islaundry.localhost:8000/pos', 'GET');
    $reqPos->setLaravelSession($session);
    $app->instance('request', $reqPos);
    $reqPos->setUserResolver(fn() => $produksi);
    $resProdPos = $middleware->handle($reqPos, fn($r) => response('OK'), 'owner,admin_cabang,kasir');
    assertTest("Produksi is blocked from accessing /pos", $resProdPos->getStatusCode() === 302, $passed, $failed);

    // Produksi accessing orders (needs owner, admin_cabang, kasir, produksi)
    $resProdOrders = $middleware->handle($reqPos, fn($r) => response('OK'), 'owner,admin_cabang,kasir,produksi');
    assertTest("Produksi is allowed to access /orders", $resProdOrders->getContent() === 'OK', $passed, $failed);

    // Owner accessing branches
    Auth::login($owner);
    $reqOwner = Request::create('http://islaundry.localhost:8000/branches', 'GET');
    $reqOwner->setLaravelSession($session);
    $reqOwner->setUserResolver(fn() => $owner);
    $app->instance('request', $reqOwner);
    $resOwnerBranches = $middleware->handle($reqOwner, fn($r) => response('OK'), 'owner');
    assertTest("Owner is allowed to access /branches", $resOwnerBranches->getContent() === 'OK', $passed, $failed);


    echo "\n=== 3. MULTI-BRANCH & SUBSCRIPTION PLAN GUARD TESTS ===\n";

    $branchController = new App\Http\Controllers\Tenant\BranchController();

    $activeBranchesCount = DB::table('branches')->where('is_active', true)->count();
    assertTest("At least 1 active branch exists", $activeBranchesCount >= 1, $passed, $failed);

    // Temporarily cap tenant quota at current active count -> adding extra branch MUST BE REJECTED
    $tenantModel->update(['plan' => 'starter', 'max_branches' => $activeBranchesCount]);

    $session->flush();
    $reqAddBranch = Request::create('http://islaundry.localhost:8000/branches', 'POST', [
        'name' => 'Cabang Dalung Starter Test',
        'phone' => '08123456789',
        'address' => 'Jln. Dalung Permai',
    ]);
    $reqAddBranch->setLaravelSession($session);
    $reqAddBranch->setUserResolver(fn() => $owner);
    $app->instance('request', $reqAddBranch);

    $resAdd = $branchController->store($reqAddBranch);
    $errorMsg = $session->get('error');
    assertTest("Quota guard blocks adding branch above max_branches", str_contains((string)$errorMsg, 'Batas cabang tercapai'), $passed, $failed);

    // Increase quota by +1 -> MUST SUCCEED!
    $tenantModel->update(['plan' => 'bisnis', 'max_branches' => $activeBranchesCount + 1]);

    $session->flush();
    $resAddBisnis = $branchController->store($reqAddBranch);
    $successMsg = $session->get('success');
    assertTest("Higher quota allows adding extra branch", str_contains((string)$successMsg, 'berhasil ditambahkan'), $passed, $failed);

    $dalungBranch = DB::table('branches')->where('name', 'Cabang Dalung Starter Test')->first();
    assertTest("Extra branch is created in tenant database", $dalungBranch !== null, $passed, $failed);

    // Test Branch Switching for Owner
    $reqSwitchOwner = Request::create('http://islaundry.localhost:8000/branches/switch', 'POST', [
        'branch_id' => $dalungBranch->id,
    ]);
    $reqSwitchOwner->setLaravelSession($session);
    $reqSwitchOwner->setUserResolver(fn() => $owner);
    $app->instance('request', $reqSwitchOwner);
    $branchController->switch($reqSwitchOwner);
    assertTest("Owner switches active branch to Dalung", $session->get('active_branch_id') === $dalungBranch->id, $passed, $failed);

    // Test Branch Switching for Kasir -> MUST BE REJECTED
    $session->flush();
    Auth::login($kasir);
    $reqSwitchKasir = Request::create('http://islaundry.localhost:8000/branches/switch', 'POST', [
        'branch_id' => $dalungBranch->id,
    ]);
    $reqSwitchKasir->setLaravelSession($session);
    $reqSwitchKasir->setUserResolver(fn() => $kasir);
    $app->instance('request', $reqSwitchKasir);
    $branchController->switch($reqSwitchKasir);
    assertTest("Kasir is rejected from switching branch", str_contains((string)$session->get('error'), 'Hanya Owner'), $passed, $failed);
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught error: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    tenancy()->initialize('islaundry');
    DB::table('branches')->where('name', 'Cabang Dalung Starter Test')->delete();
    DB::statement("SELECT setval(pg_get_serial_sequence('branches', 'id'), (SELECT COALESCE(MAX(id), 1) FROM branches));");
    $tenantModel->update(['plan' => $origPlan, 'max_branches' => $origMaxBranches]);
}

echo "\n----------------------------------------\n";
echo "STEP 8 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";

exit($failed > 0 || $passed === 0 ? 1 : 0);