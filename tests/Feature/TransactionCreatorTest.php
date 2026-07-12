<?php

namespace Tests\Feature;

use App\Enums\BenefitType;
use App\Enums\PaymentStatus;
use App\Enums\PromotionType;
use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\LaundryPackage;
use App\Models\User;
use App\Services\Promotions\Data\PromotionEvaluationOptions;
use App\Services\Transactions\Data\CreateTransactionData;
use App\Services\Transactions\Data\CreateTransactionItemData;
use App\Services\Transactions\TransactionCreator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TransactionCreatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_transaction_with_snapshots_billing_and_applied_promotions(): void
    {
        $this->seed();

        $customer = Customer::query()->create([
            'name' => 'Pelanggan Baru',
            'normalized_name' => 'pelanggan baru',
            'is_active' => true,
        ]);
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $regular = $this->packageByLegacyId(6);
        $receivedAt = Carbon::parse('2026-07-12 10:15:00', config('app.timezone'));

        $transaction = app(TransactionCreator::class)->create(new CreateTransactionData(
            customerId: $customer->id,
            userId: $user->id,
            items: [
                new CreateTransactionItemData($regular->id, '7.000', 'Cek noda kerah'),
            ],
            receivedAt: $receivedAt,
            notes: 'Transaksi dari test',
        ));

        $this->assertSame('INV-20260712-0001', $transaction->invoice_code);
        $this->assertSame(TransactionStatus::Baru, $transaction->status);
        $this->assertSame(PaymentStatus::BelumDibayar, $transaction->payment_status);
        $this->assertTrue($transaction->deadline_at->equalTo($receivedAt->copy()->addMinutes(2880)));
        $this->assertCount(1, $transaction->items);

        $item = $transaction->items->first();
        $this->assertSame('Reguler', $item->package_name);
        $this->assertSame('kg', $item->unit_code);
        $this->assertSame(6000, $item->unit_price);
        $this->assertSame(42000, $item->subtotal);

        $this->assertSame(42000, $transaction->billingSnapshot->subtotal_normal);
        $this->assertSame(6000, $transaction->billingSnapshot->discount_total);
        $this->assertSame(36000, $transaction->billingSnapshot->grand_total);
        $this->assertSame(BenefitType::PromoDaily, $transaction->billingSnapshot->benefit_type);
        $this->assertCount(1, $transaction->appliedPromotions);
        $this->assertSame(PromotionType::DailyLaundry, $transaction->appliedPromotions->first()->type);
    }

    public function test_it_generates_sequential_invoice_numbers_for_the_same_day(): void
    {
        $this->seed();

        $customer = Customer::query()->create([
            'name' => 'Pelanggan Baru',
            'normalized_name' => 'pelanggan baru',
            'is_active' => true,
        ]);
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $regular = $this->packageByLegacyId(6);
        $receivedAt = Carbon::parse('2026-07-12 10:15:00', config('app.timezone'));
        $creator = app(TransactionCreator::class);

        $first = $creator->create(new CreateTransactionData(
            customerId: $customer->id,
            userId: $user->id,
            items: [new CreateTransactionItemData($regular->id, '1.000')],
            receivedAt: $receivedAt,
        ));
        $second = $creator->create(new CreateTransactionData(
            customerId: $customer->id,
            userId: $user->id,
            items: [new CreateTransactionItemData($regular->id, '1.000')],
            receivedAt: $receivedAt,
        ));

        $this->assertSame('INV-20260712-0001', $first->invoice_code);
        $this->assertSame('INV-20260712-0002', $second->invoice_code);
    }

    public function test_member_reward_can_be_applied_during_transaction_creation(): void
    {
        $this->seed();

        $customer = Customer::query()->create([
            'name' => 'Member Reward',
            'normalized_name' => 'member reward',
            'is_active' => true,
        ]);
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $regular = $this->packageByLegacyId(6);

        $transaction = app(TransactionCreator::class)->create(new CreateTransactionData(
            customerId: $customer->id,
            userId: $user->id,
            items: [new CreateTransactionItemData($regular->id, '14.000')],
            promotionOptions: new PromotionEvaluationOptions(redeemMemberReward: true),
        ));

        $this->assertSame(18000, $transaction->billingSnapshot->discount_total);
        $this->assertSame(BenefitType::RewardMember, $transaction->billingSnapshot->benefit_type);
        $this->assertCount(1, $transaction->appliedPromotions);
        $this->assertSame(PromotionType::RewardMember, $transaction->appliedPromotions->first()->type);
    }

    private function packageByLegacyId(int $legacyId): LaundryPackage
    {
        return LaundryPackage::query()
            ->with(['category', 'serviceType', 'unit'])
            ->where('legacy_id', $legacyId)
            ->firstOrFail();
    }
}
