<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

tenancy()->initialize(\App\Models\Tenant::find('islaundry'));

use App\Models\Customer;
use App\Models\User;
use App\Services\BenefitCalculatorService;
use App\Services\BranchContextService;
use App\Services\ReceiptBuilderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$calc = new BenefitCalculatorService();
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

$garmentItem = ['name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 5, 'unit_name' => 'kg'];
$footwearItem = ['name' => 'Cuci Sepatu Standard', 'price' => 25000, 'qty' => 2, 'unit_name' => 'pasang'];

$mixedRes = $calc->calculate([$garmentItem, $footwearItem]);
assertCondition("Mixed garment and footwear calculation succeeds cleanly (35000 + 50000 = 85000)", $mixedRes['grand_total'] == 85000 && $mixedRes['discount_total'] == 0);

$mitraCustomer = (object) ['id' => 99, 'name' => 'Villa Cantik', 'customer_type' => 'mitra'];
$mitraRes = $calc->calculate([$garmentItem], $mitraCustomer);
assertCondition("Mitra customer gets 0 discount and 0 points", $mitraRes['discount_total'] == 0 && !$mitraRes['can_earn_points']);

$regularCustomer = (object) ['id' => 1, 'name' => 'Budi', 'customer_type' => 'umum'];
$daily7Kg = ['name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 7, 'unit_name' => 'kg'];
$resClean = $calc->calculate([$daily7Kg], $regularCustomer);
assertCondition("Clean calculation grants 0 discount and exact subtotal", $resClean['discount_total'] == 0 && $resClean['grand_total'] == 49000);

$cheapItem = ['id' => 1, 'name' => 'Cuci Komplit Reguler', 'price' => 7000, 'qty' => 4, 'unit_name' => 'kg'];
$expensiveItem = ['id' => 2, 'name' => 'Cuci Komplit Satu Hari', 'price' => 10000, 'qty' => 3, 'unit_name' => 'kg'];
$resMulti = $calc->calculate([$cheapItem, $expensiveItem], $regularCustomer);
assertCondition("Multiple items calculation equals exact sum of products", $resMulti['subtotal_normal'] == 58000 && $resMulti['grand_total'] == 58000 && $resMulti['discount_total'] == 0);
assertCondition("Benefit type is null in clean calculation", $resMulti['benefit_type'] === null && empty($resMulti['item_allocations']));

echo "\n=== 2. DATABASE INFRASTRUCTURE & BRANCH ISOLATION TESTS ===\n";

// Verify BelongsToBranch isolates customers for non-owner users
$kasirTabanan = User::make([
    'id' => 9998,
    'name' => 'Kasir Tabanan Sim',
    'username' => 'kasir_tabanan_sim',
    'role' => 'kasir',
    'branch_id' => 3,
    'is_active' => true,
]);
Auth::setUser($kasirTabanan);
$tabananCustomerCount = Customer::count();
assertCondition("BelongsToBranch isolates Tabanan kasir from Darmasaba customers (count: {$tabananCustomerCount})", $tabananCustomerCount === 0);
assertCondition("BranchContextService enforces user branch_id (3) even if requestedBranchId=1", BranchContextService::resolveBranchId($kasirTabanan, 1) === 3);
Auth::logout();

// Verify point_ledger and member_points are completely removed
assertCondition("point_ledger table has been dropped cleanly", !Illuminate\Support\Facades\Schema::hasTable('point_ledger'));
assertCondition("customers.member_points column has been dropped cleanly", !Illuminate\Support\Facades\Schema::hasColumn('customers', 'member_points'));

echo "\n=== 3. RECEIPT BUILDER TESTS ===\n";

$mockCust = DB::table('customers')->where('id', '<=', 172)->where('phone', 'LIKE', '08%')->orderBy('id')->first();
$mockName = $mockCust?->name ?? 'Jung po';
$mockPhone = $mockCust?->phone ?? '085792443445';
$expectedWaDigits = '62' . substr(preg_replace('/\D/', '', $mockPhone), 1);

$mockTrx = (object) [
    'invoice_code' => 'INV-20261017-0001',
    'customer_name' => $mockName,
    'customer_phone' => $mockPhone,
    'entry_date' => '2026-10-17 16:50:00',
    'deadline' => '2026-10-19 16:50:00',
    'subtotal_normal' => 49000,
    'discount_total' => 7000,
    'grand_total' => 42000,
    'benefit_description' => 'Diskon',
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
assertCondition("WhatsApp URL targets {$expectedWaDigits}", str_contains($waUrl, $expectedWaDigits));
assertCondition("WhatsApp text contains invoice code", str_contains($waUrl, 'INV-20261017-0001'));
assertCondition("WhatsApp text contains snapshot grand total 42.000", str_contains($waUrl, '42.000'));

$escpos = $receipt->buildEscPosBinary($mockTrx, $mockDetails, $configs);
assertCondition("ESC/POS buffer starts with initialize command", str_starts_with($escpos, "\x1b@"));
assertCondition("ESC/POS buffer contains cut paper command", str_contains($escpos, "\x1dV\x41\x10"));

echo "\n----------------------------------------\n";
echo "FINAL RESULTS: {$passed} PASSED, {$failed} FAILED\n";
exit($failed > 0 || $passed === 0 ? 1 : 0);
