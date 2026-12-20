<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Models\Promo;
use App\Models\User;
use App\Services\BenefitCalculatorService;
use App\Services\PromoConflictService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$passed = 0;
$failed = 0;

function assertStep13(string $label, bool $condition, int &$passed, int &$failed): void
{
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "=== STEP 13: PROMO EVENT (MULTI-BRANCH, MULTI-CATEGORY, SNAPSHOT BILLING) ===\n";

tenancy()->initialize('islaundry');

$createdPromoIds = [];
$createdTrxIds = [];
$origRequireShift = DB::table('configs')->where('key', 'require_open_shift')->value('value');
DB::table('configs')->updateOrInsert(['key' => 'require_open_shift'], ['value' => '0', 'updated_at' => now()]);

try {
    $owner = User::where('role', 'owner')->first();
    Auth::login($owner);

    $branches = DB::table('branches')->where('is_active', true)->orderBy('id')->get();
    $branch1Id = (int) $branches[0]->id;
    $branchOtherId = $branches->count() > 1 ? (int) $branches[1]->id : 9999;

    $packages = DB::table('packages')->where('is_active', true)->orderBy('id')->get();
    $pkgA = $packages[0];
    $catAId = (int) $pkgA->category_id;
    $pkgOther = $packages->first(fn ($p) => (int) $p->category_id !== $catAId);

    // Clear any pre-existing active promos in test window
    $calc = new BenefitCalculatorService();
    $conflict = new PromoConflictService();

    // 1. Create % Promo for Branch 1 & Category A only
    $promoPct = Promo::create([
        'name' => 'Promo Natal Test',
        'discount_type' => 'percentage',
        'discount_value' => 20,
        'max_discount_amount' => 10000,
        'min_order_amount' => 0,
        'apply_to_all_branches' => false,
        'apply_to_all_categories' => false,
        'start_at' => now()->subDay(),
        'end_at' => now()->addDays(2),
        'is_active' => true,
        'created_by' => $owner->id,
    ]);
    $createdPromoIds[] = $promoPct->id;
    $promoPct->branches()->sync([$branch1Id]);
    $promoPct->categories()->sync([$catAId]);

    $items = [
        ['package_id' => $pkgA->id, 'category_id' => $catAId, 'price' => 30000, 'qty' => 1],
    ];
    if ($pkgOther) {
        $items[] = ['package_id' => $pkgOther->id, 'category_id' => (int) $pkgOther->category_id, 'price' => 25000, 'qty' => 1];
    }

    $resB1 = $calc->calculate($items, null, false, null, $branch1Id);
    assertStep13('Percentage promo (20% of 30.000 = 6.000) applies only to eligible category', (float) $resB1['discount_total'] === 6000.0 && str_contains((string) $resB1['promo_label'], '20%'), $passed, $failed);

    if ($pkgOther) {
        assertStep13('Non-eligible category item allocation is 0', (float) $resB1['item_allocations'][1] === 0.0 && (float) $resB1['item_allocations'][0] === 6000.0, $passed, $failed);
    }

    // 2. Branch isolation: Branch 2 should NOT get Branch 1's promo
    $resB2 = $calc->calculate($items, null, false, null, $branchOtherId);
    assertStep13('Promo inactive for non-selected branch', (float) $resB2['discount_total'] === 0.0 && $resB2['promo_id'] === null, $passed, $failed);

    // 3. Conflict detection: overlapping active promo on same branch rejected
    $overlap = $conflict->findOverlappingPromo(now(), now()->addDay(), false, [$branch1Id]);
    assertStep13('ConflictService detects overlapping active promo on same branch', $overlap !== null && (int) $overlap->id === $promoPct->id, $passed, $failed);

    // 4. Cap max_discount_amount (20% of 100.000 = 20.000 -> capped at 10.000)
    $resCap = $calc->calculate([['package_id' => $pkgA->id, 'category_id' => $catAId, 'price' => 100000, 'qty' => 1]], null, false, null, $branch1Id);
    assertStep13('Percentage promo respects max_discount_amount cap (10.000)', (float) $resCap['discount_total'] === 10000.0, $passed, $failed);

    // 5. Snapshot Billing: Create unpaid order during active promo, expire promo, then pay!
    $createAction = app(CreateTransactionAction::class);
    $trxRes = $createAction->execute([
        'branch_id' => $branch1Id,
        'customer_name' => 'Pelanggan Promo Tgl 2',
        'customer_phone' => '081234567899',
        'items' => [['package_id' => $pkgA->id, 'qty' => 1, 'piece_count' => 1]],
        'payment_status' => 'belum_lunas',
        'amount_paid' => 0,
        'idempotency_key' => 'promo-snap-' . uniqid(),
    ], $owner);

    $trx = $trxRes['transaction'];
    $createdTrxIds[] = $trx->id;
    $expectedDiscount = round((float) $pkgA->price * 0.20, 2);
    if ($expectedDiscount > 10000) $expectedDiscount = 10000.0;
    $expectedGrand = max(0.0, round((float) $pkgA->price - $expectedDiscount, 2));

    assertStep13('Order created during promo locks discount & promo_name_snapshot', (float) $trx->discount_total === $expectedDiscount && (float) $trx->grand_total === $expectedGrand && str_contains((string) $trx->promo_name_snapshot, 'Promo Natal Test'), $passed, $failed);

    // Expire the promo (simulate Day 4)
    $promoPct->update(['end_at' => now()->subHour()]);

    // New customer on Day 4 gets NO promo
    $resExpired = $calc->calculate([['package_id' => $pkgA->id, 'category_id' => $catAId, 'price' => (float) $pkgA->price, 'qty' => 1]], null, false, null, $branch1Id);
    assertStep13('Expired promo gives 0 discount to new order', (float) $resExpired['discount_total'] === 0.0, $passed, $failed);

    // Day 2 customer pays on Day 4 -> still pays discounted grand_total!
    $payMethodId = (int) DB::table('payment_methods')->where('is_active', true)->value('id');
    $payAction = app(ProcessPaymentAction::class);
    $payRes = $payAction->execute($trx->id, $payMethodId, $expectedGrand, $owner->id, $branch1Id, 'pay-snap-' . uniqid());
    assertStep13('Settlement after promo expires still honors Day 2 discounted grand_total', $payRes['transaction']->payment_status === 'lunas' && (float) $payRes['transaction']->grand_total === $expectedGrand, $passed, $failed);

    // 6. Fixed Rupiah Promo
    $promoFixed = Promo::create([
        'name' => 'Potongan 5rb',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_order_amount' => 0,
        'apply_to_all_branches' => true,
        'apply_to_all_categories' => true,
        'start_at' => now()->subDay(),
        'end_at' => now()->addDay(),
        'is_active' => true,
        'created_by' => $owner->id,
    ]);
    $createdPromoIds[] = $promoFixed->id;
    $resFixed = $calc->calculate([['package_id' => $pkgA->id, 'category_id' => $catAId, 'price' => 20000, 'qty' => 1]], null, false, null, $branch1Id);
    assertStep13('Fixed Rupiah promo (Rp 5.000) computes exact discount & label', (float) $resFixed['discount_total'] === 5000.0 && str_contains((string) $resFixed['promo_label'], 'Rp 5.000'), $passed, $failed);
} catch (\Throwable $e) {
    echo "  [FAIL] Uncaught: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    if (!empty($createdTrxIds)) {
        DB::table('transaction_payments')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transaction_details')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('order_status_logs')->whereIn('transaction_id', $createdTrxIds)->delete();
        DB::table('transactions')->whereIn('id', $createdTrxIds)->delete();
    }
    if (!empty($createdPromoIds)) {
        DB::table('promo_branches')->whereIn('promo_id', $createdPromoIds)->delete();
        DB::table('promo_categories')->whereIn('promo_id', $createdPromoIds)->delete();
        DB::table('promos')->whereIn('id', $createdPromoIds)->delete();
    }
    if ($origRequireShift !== null) {
        DB::table('configs')->updateOrInsert(['key' => 'require_open_shift'], ['value' => $origRequireShift, 'updated_at' => now()]);
    } else {
        DB::table('configs')->where('key', 'require_open_shift')->delete();
    }
}

echo "\nSUMMARY: {$passed} / " . ($passed + $failed) . " tests passed (" . ($failed === 0 ? '100%' : 'FAILED') . ")\n";
exit($failed > 0 ? 1 : 0);
