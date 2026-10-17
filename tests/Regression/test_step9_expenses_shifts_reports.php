<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

tenancy()->initialize('islaundry');

use App\Models\User;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\CashShift;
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

echo "=== 1. OPERATIONAL EXPENSE LEDGER TESTS ===\n";

$branch = Branch::first();
$owner = User::where('username', 'owner')->first();
$kasir = User::where('username', 'kasir')->first();

Auth::login($kasir);
$expenseController = new App\Http\Controllers\Tenant\ExpenseController();

$session = app('session.store');
$session->start();

// 1. Create Expense
$reqExp = Request::create('http://islaundry.localhost:8000/expenses', 'POST', [
    'expense_date' => date('Y-m-d'),
    'category' => 'Deterjen & Plastik',
    'description' => 'Beli Sabun Cuci Cair 5 Liter',
    'amount' => 85000,
    'notes' => 'Nota toko Sumber Berkah',
]);
$reqExp->setLaravelSession($session);
$reqExp->setUserResolver(fn() => $kasir);
$app->instance('request', $reqExp);

$expenseController->store($reqExp);
$createdExp = Expense::where('description', 'Beli Sabun Cuci Cair 5 Liter')->latest()->first();

assertTest("Expense successfully created in database", $createdExp !== null, $passed, $failed);
assertTest("Expense amount is 85000", (float)$createdExp->amount === 85000.0, $passed, $failed);
assertTest("Expense category is Deterjen & Plastik", $createdExp->category === 'Deterjen & Plastik', $passed, $failed);

// 2. Delete Expense
$expId = $createdExp->id;
$expenseController->destroy($expId);
$deletedExp = Expense::find($expId);
assertTest("Expense successfully deleted", $deletedExp === null, $passed, $failed);


echo "\n=== 2. CASHIER SHIFTS & RECONCILIATION TESTS ===\n";

$shiftController = new App\Http\Controllers\Tenant\CashShiftController();

// Ensure no open shifts
CashShift::where('branch_id', $branch->id)->where('status', 'open')->delete();

// 1. Open Shift with Starting Cash Rp 100.000
$session->flush();
$reqOpenShift = Request::create('http://islaundry.localhost:8000/shifts/open', 'POST', [
    'starting_cash' => 100000,
    'notes' => 'Modal kembalian kasir pagi',
]);
$reqOpenShift->setLaravelSession($session);
$reqOpenShift->setUserResolver(fn() => $kasir);
$app->instance('request', $reqOpenShift);

$shiftController->open($reqOpenShift);
$openShift = CashShift::where('branch_id', $branch->id)->where('status', 'open')->first();

assertTest("Cash shift is opened with status 'open'", $openShift !== null, $passed, $failed);
assertTest("Starting cash is 100.000", (float)$openShift->starting_cash === 100000.0, $passed, $failed);

// 2. Prevent opening a second shift while one is active
$session->flush();
$shiftController->open($reqOpenShift);
assertTest("Duplicate open shift is blocked", str_contains((string)$session->get('error'), 'Masih ada shift kasir yang aktif'), $passed, $failed);

// 3. Close Shift with Physical Cash Count
// Let's create an expense of Rp 20.000 during this shift
$expShift = Expense::create([
    'branch_id' => $branch->id,
    'user_id' => $kasir->id,
    'expense_date' => date('Y-m-d'),
    'category' => 'Operasional',
    'description' => 'Beli lakban packing',
    'amount' => 20000,
    'created_at' => now(),
]);

// Expected cash = 100.000 - 20.000 = 80.000
// Suppose cashier has 80.000 in drawer -> diff should be 0
$session->flush();
$reqCloseShift = Request::create("http://islaundry.localhost:8000/shifts/{$openShift->id}/close", 'POST', [
    'actual_cash' => 80000,
    'notes' => 'Tutup shift sore, uang pas.',
]);
$reqCloseShift->setLaravelSession($session);
$reqCloseShift->setUserResolver(fn() => $kasir);
$app->instance('request', $reqCloseShift);

$shiftController->close($reqCloseShift, $openShift->id);
$closedShift = CashShift::find($openShift->id);

assertTest("Shift is closed with status 'closed'", $closedShift->status === 'closed', $passed, $failed);
assertTest("Shift closed_at is stamped", $closedShift->closed_at !== null, $passed, $failed);
assertTest("Cash difference is 0 (exact balance)", (float)$closedShift->cash_difference === 0.0, $passed, $failed);

// Clean up test expense
$expShift->delete();
$closedShift->delete();


echo "\n=== 3. FINANCIAL REPORTING TESTS ===\n";

Auth::login($owner);
$reportController = new App\Http\Controllers\Tenant\ReportController();

$reqReport = Request::create('http://islaundry.localhost:8000/reports', 'GET', [
    'start_date' => date('Y-m-01'),
    'end_date' => date('Y-m-d'),
]);
$reqReport->setUserResolver(fn() => $owner);
$app->instance('request', $reqReport);

$reportRes = $reportController->index($reqReport);
assertTest("GET /reports returns Inertia response", $reportRes instanceof Inertia\Response, $passed, $failed);

$reportProps = $reportRes->toResponse($reqReport)->original->getData()['page']['props'];
assertTest("Report contains total_omset metric", isset($reportProps['metrics']['total_omset']), $passed, $failed);
assertTest("Report contains total_expenses metric", isset($reportProps['metrics']['total_expenses']), $passed, $failed);
assertTest("Report contains net_profit metric", isset($reportProps['metrics']['net_profit']), $passed, $failed);
assertTest("Report contains service category breakdown", is_array($reportProps['service_breakdown']) || is_object($reportProps['service_breakdown']), $passed, $failed);

echo "\n----------------------------------------\n";
echo "STEP 9 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";

exit($failed > 0 ? 1 : 0);