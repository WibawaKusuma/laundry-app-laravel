<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize(\App\Models\Tenant::find('islaundry'));

use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;
use App\Services\ReceiptBuilderService;

$calc = new BenefitCalculatorService();
$ledger = new PointLedgerService();
$receipt = new ReceiptBuilderService();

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

echo "=== 1. BENEFIT CALCULATOR TESTS ===\n";

// TEST 1: Footwear separation block
$garmentItem = ['name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 5, 'unit_name' => 'kg'];
$footwearItem = ['name' => 'Cuci Sepatu Standard', 'price' => 25000, 'qty' => 2, 'unit_name' => 'pasang'];

$blocked = false;
try {
    $calc->calculate([$garmentItem, $footwearItem]);
} catch (\DomainException $e) {
    $blocked = true;
}
assertCondition("Footwear and garment mixing is strictly blocked", $blocked);

// TEST 2: Mitra Isolation
$mitraCustomer = (object) ['id' => 99, 'name' => 'Villa Cantik', 'customer_type' => 'mitra', 'member_points' => 100];
$mitraRes = $calc->calculate([$garmentItem], $mitraCustomer);
assertCondition("Mitra customer gets 0 discount and 0 points", $mitraRes['discount_total'] == 0 && !$mitraRes['can_earn_points']);

// TEST 3: Promo Daily (7 Kg -> Gratis 1 Kg)
$regularCustomer = (object) ['id' => 1, 'name' => 'Budi', 'customer_type' => 'umum', 'member_points' => 0];
$daily7Kg = ['name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 7, 'unit_name' => 'kg'];
$resDaily = $calc->calculate([$daily7Kg], $regularCustomer);
assertCondition("Promo Daily 7 Kg grants Rp 7.000 discount", $resDaily['discount_total'] == 7000 && $resDaily['benefit_type'] === 'promo_daily');

// TEST 4: Allocation to Cheapest Item First
$cheapItem = ['id' => 1, 'name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 4, 'unit_name' => 'kg'];
$expensiveItem = ['id' => 2, 'name' => 'Cuci Komplit Satu Hari', 'price' => 10000, 'qty' => 3, 'unit_name' => 'kg'];
$resCheapest = $calc->calculate([$cheapItem, $expensiveItem], $regularCustomer);
assertCondition("Free kg allocated to cheaper Rp 7.000 item first", $resCheapest['discount_total'] == 7000);

// TEST 5: Reward Member Priority over Promo Daily
$memberCustomer = (object) ['id' => 2, 'name' => 'Agus Member', 'customer_type' => 'umum', 'member_points' => 8];
$resReward = $calc->calculate([$cheapItem, $expensiveItem], $memberCustomer, true);
assertCondition("Reward Member takes priority and grants 3 kg free", $resReward['benefit_type'] === 'reward_member' && $resReward['discount_total'] == 21000);

echo "\n=== 2. POINT LEDGER TESTS ===\n";

DB::table('point_ledger')->where('customer_id', 9999)->delete();
DB::table('transactions')->whereIn('id', [99991, 99992])->delete();
DB::table('customers')->where('id', 9999)->delete();

DB::table('customers')->insert([
    'id' => 9999,
    'name' => 'Test Unit Tester',
    'phone' => '081234567890',
    'customer_type' => 'umum',
    'member_points' => 10,
    'created_at' => now(),
    'updated_at' => now(),
]);

DB::table('transactions')->insert([
    'id' => 99991,
    'branch_id' => 1,
    'invoice_code' => 'TEST-001',
    'customer_id' => 9999,
    'customer_type' => 'umum',
    'entry_date' => now(),
    'deadline' => now()->addDays(2),
    'payment_status' => 'lunas',
    'status' => 'selesai',
    'subtotal_normal' => 21000,
    'discount_total' => 21000,
    'grand_total' => 0,
    'created_at' => now(),
    'updated_at' => now(),
]);

DB::table('transactions')->insert([
    'id' => 99992,
    'branch_id' => 1,
    'invoice_code' => 'TEST-002',
    'customer_id' => 9999,
    'customer_type' => 'umum',
    'entry_date' => now(),
    'deadline' => now()->addDays(2),
    'payment_status' => 'lunas',
    'status' => 'selesai',
    'subtotal_normal' => 49000,
    'discount_total' => 0,
    'grand_total' => 49000,
    'created_at' => now(),
    'updated_at' => now(),
]);

// Ledger entry 1: redeem 8 points
$ledger->redeemPointsForReward(9999, 99991, 8);
$custAfterRedeem = DB::table('customers')->where('id', 9999)->value('member_points');
assertCondition("Redeem 8 points decreases balance from 10 to 2", $custAfterRedeem == 2);

// Ledger entry 2: earn 1 point
$ledger->earnPointForOrder(9999, 99992, 1);
$custAfterEarn = DB::table('customers')->where('id', 9999)->value('member_points');
assertCondition("Earn 1 point increases balance from 2 to 3", $custAfterEarn == 3);

// Ledger entry 3: revert order 99992
$ledger->revertTransactionPoints(99992, 'Batal Order');
$custAfterRevert = DB::table('customers')->where('id', 9999)->value('member_points');
assertCondition("Revert order 99992 brings balance back to 2", $custAfterRevert == 2);

// Reconcile consistency test
$ledger->reconcileCustomerBalance(9999);
$audit = $ledger->auditCustomerBalance(9999);
assertCondition("Reconciliation ensures ledger_sum == member_points", $audit['is_consistent']);

// Clean up
DB::table('point_ledger')->where('customer_id', 9999)->delete();
DB::table('transactions')->whereIn('id', [99991, 99992])->delete();
DB::table('customers')->where('id', 9999)->delete();

echo "\n=== 3. RECEIPT BUILDER TESTS ===\n";

$mockTrx = (object) [
    'invoice_code' => 'INV-20261017-0001',
    'customer_name' => 'Wibawa Kusuma',
    'customer_phone' => '085925577677',
    'entry_date' => '2026-10-17 16:50:00',
    'deadline' => '2026-10-19 16:50:00',
    'subtotal_normal' => 49000,
    'discount_total' => 7000,
    'grand_total' => 42000,
    'benefit_description' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg',
    'payment_status' => 'lunas',
    'payment_method_name' => 'Tunai',
];

$mockDetails = [
    (object) [
        'package_name' => 'Cuci Komplit Reguler',
        'qty' => 7,
        'unit_name' => 'kg',
        'price' => 7000,
        'subtotal' => 49000,
        'customer_notes' => 'Baju putih dipisah',
    ]
];

$configs = [
    'company_name' => 'IS LAUNDRY',
    'company_tagline' => 'Bersih, Cepat, Rapi',
    'company_address' => 'Jln. Antasura Darmasaba, Badung',
    'company_phone' => '0859-2557-7677',
];

$waUrl = $receipt->buildWhatsAppUrl($mockTrx, $mockDetails, $configs);
assertCondition("WhatsApp URL targets 6285925577677", str_contains($waUrl, '6285925577677'));
assertCondition("WhatsApp text contains invoice code", str_contains($waUrl, 'INV-20261017-0001'));
assertCondition("WhatsApp text contains snapshot grand total 42.000", str_contains($waUrl, '42.000'));

$escpos = $receipt->buildEscPosBinary($mockTrx, $mockDetails, $configs);
assertCondition("ESC/POS buffer starts with initialize command", str_starts_with($escpos, "\x1b@"));
assertCondition("ESC/POS buffer contains cut paper command", str_contains($escpos, "\x1dV\x41\x10"));

echo "\n----------------------------------------\n";
echo "FINAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";