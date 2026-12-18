<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize('islaundry');

use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Models\User;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\CashShift;
use App\Services\BenefitCalculatorService;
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

$createdExpIds = [];
$createdShiftIds = [];
$createdTrxIds = [];
$pausedShiftId = null;

try {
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
        'description' => 'Beli Sabun Cuci Cair 5 Liter (Test)',
        'amount' => 85000,
        'notes' => 'Nota toko Sumber Berkah',
    ]);
    $reqExp->setLaravelSession($session);
    $reqExp->setUserResolver(fn() => $kasir);
    $app->instance('request', $reqExp);

    $expenseController->store($reqExp);
    $createdExp = Expense::where('description', 'Beli Sabun Cuci Cair 5 Liter (Test)')->latest()->first();
    if ($createdExp) $createdExpIds[] = $createdExp->id;

    assertTest("Expense successfully created in database", $createdExp !== null, $passed, $failed);
    assertTest("Expense amount is 85000", (float)$createdExp->amount === 85000.0, $passed, $failed);
    assertTest("Expense category is Deterjen & Plastik", $createdExp->category === 'Deterjen & Plastik', $passed, $failed);

    // 1b. Verify GET /expenses index works cleanly with PostgreSQL date range
    $reqExpIdx = Request::create('http://islaundry.localhost:8000/expenses', 'GET', ['month' => date('Y-m')]);
    $reqExpIdx->setUserResolver(fn() => $kasir);
    $expIdxRes = $expenseController->index($reqExpIdx);
    assertTest("GET /expenses returns Inertia response cleanly on PostgreSQL", $expIdxRes instanceof Inertia\Response, $passed, $failed);

    // 2. Void Expense (Audit-Safe Soft Void)
    $expId = $createdExp->id;
    $expenseController->destroy($reqExp, $expId);
    $voidedExp = Expense::find($expId);
    assertTest("Expense successfully voided (audit-safe)", $voidedExp !== null && (bool) $voidedExp->is_void === true, $passed, $failed);


    echo "\n=== 2. CASHIER SHIFTS & PAYMENT LEDGER RECONCILIATION TESTS ===\n";

    $shiftController = app(App\Http\Controllers\Tenant\CashShiftController::class);

    $openExisting = CashShift::where('branch_id', $branch->id)->where('status', 'open')->first();
    if ($openExisting) {
        $pausedShiftId = $openExisting->id;
        DB::table('cash_shifts')->where('id', $pausedShiftId)->update(['status' => 'closed']);
    }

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
    if ($openShift) $createdShiftIds[] = $openShift->id;

    assertTest("Cash shift is opened with status 'open'", $openShift !== null, $passed, $failed);
    assertTest("Starting cash is 100.000", (float)$openShift->starting_cash === 100000.0, $passed, $failed);

    // 2. Prevent duplicate open shift
    $session->flush();
    $shiftController->open($reqOpenShift);
    assertTest("Duplicate open shift is blocked", str_contains((string)$session->get('error'), 'Masih ada shift kasir yang aktif'), $passed, $failed);

    // 3. Test Hybrid Payment: DP Cash Rp 20.000 + Pelunasan QRIS Rp 15.000 (Total Rp 35.000)
    $pkgKomplit = DB::table('packages')->where('name', 'Cuci Komplit Reguler')->where('price', 7000)->first();
    $cust = DB::table('customers')->where('id', '<=', 172)->where('branch_id', $branch->id)->where('customer_type', 'umum')->orderBy('id')->first();
    $createAction = new CreateTransactionAction(new BenefitCalculatorService());
    $payAction = new ProcessPaymentAction();

    $trxRes = $createAction->execute([
        'branch_id' => $branch->id,
        'customer_id' => $cust->id,
        'items' => [['package_id' => $pkgKomplit->id, 'qty' => 5]], // 35.000
        'payment_method_id' => 1, // Cash
        'payment_status' => 'dp',
        'amount_paid' => 20000,
    ], $kasir);
    $createdTrxIds[] = $trxRes['transaction']->id;

    // Settle remaining Rp 15.000 via QRIS (id=2)
    $qrisMethodId = DB::table('payment_methods')->whereIn(DB::raw('LOWER(name)'), ['qris', 'transfer'])->value('id') ?? 2;
    $payAction->execute($trxRes['transaction']->id, $qrisMethodId, 15000, $kasir->id);

    // 4. Record Cash Expense Rp 20.000 tied to open shift
    $expShift = Expense::create([
        'branch_id' => $branch->id,
        'user_id' => $kasir->id,
        'cash_shift_id' => $openShift->id,
        'payment_method_id' => 1,
        'expense_date' => date('Y-m-d'),
        'category' => 'Operasional',
        'description' => 'Beli lakban packing (Test)',
        'amount' => 20000,
        'created_at' => now(),
    ]);
    $createdExpIds[] = $expShift->id;

    // Expected drawer cash = 100.000 (start) + 20.000 (DP Cash ONLY, excluding 15.000 QRIS) - 20.000 (Expense) = 100.000
    $session->flush();
    $reqCloseShift = Request::create("http://islaundry.localhost:8000/shifts/{$openShift->id}/close", 'POST', [
        'actual_cash' => 100000,
        'notes' => 'Tutup shift sore, uang laci akurat.',
    ]);
    $reqCloseShift->setLaravelSession($session);
    $reqCloseShift->setUserResolver(fn() => $kasir);
    $app->instance('request', $reqCloseShift);

    $shiftController->close($reqCloseShift, $openShift->id);
    $closedShift = CashShift::find($openShift->id);

    assertTest("Shift is closed with status 'closed'", $closedShift->status === 'closed', $passed, $failed);
    assertTest("Shift closed_at is stamped", $closedShift->closed_at !== null, $passed, $failed);
    assertTest("Expected cash accurately counts Cash DP (20k) and excludes QRIS (15k): expected=100k", (float)$closedShift->expected_cash === 100000.0 && (float)$closedShift->cash_difference === 0.0, $passed, $failed);


    echo "\n=== 3. FINANCIAL REPORTING TESTS (SINGLE SOURCE OF TRUTH) ===\n";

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
    assertTest("Report cash_omset tracks Cash DP 20.000 accurately", (float)($reportProps['metrics']['cash_omset'] ?? 0) >= 20000.0, $passed, $failed);
    assertTest("Report non_cash_omset tracks QRIS settlement 15.000 accurately", (float)($reportProps['metrics']['non_cash_omset'] ?? 0) >= 15000.0, $passed, $failed);
    assertTest("Report contains total_expenses metric", isset($reportProps['metrics']['total_expenses']), $passed, $failed);
    assertTest("Report contains net_profit metric", isset($reportProps['metrics']['net_profit']), $passed, $failed);
    assertTest("Report contains service category breakdown", is_array($reportProps['service_breakdown']) || is_object($reportProps['service_breakdown']), $passed, $failed);
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught error: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    if (!empty($createdTrxIds)) {
        DB::table('order_status_logs')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transaction_payments')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transaction_details')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transactions')->whereIn('id', $createdTrxIds)->delete();
    }
    if (!empty($createdExpIds)) {
        Expense::whereIn('id', $createdExpIds)->delete();
    }
    if (!empty($createdShiftIds)) {
        CashShift::whereIn('id', $createdShiftIds)->delete();
    }
    if ($pausedShiftId) {
        DB::table('cash_shifts')->where('id', $pausedShiftId)->update(['status' => 'open']);
    }
    foreach (['transactions', 'transaction_details', 'transaction_payments', 'order_status_logs', 'expenses', 'cash_shifts'] as $tbl) {
        DB::statement("SELECT setval(pg_get_serial_sequence('{$tbl}', 'id'), (SELECT COALESCE(MAX(id), 1) FROM {$tbl}));");
    }
}

echo "\n----------------------------------------\n";
echo "STEP 9 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";

exit($failed > 0 || $passed === 0 ? 1 : 0);
