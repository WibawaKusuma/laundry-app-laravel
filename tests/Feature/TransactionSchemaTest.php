<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\PromotionType;
use App\Enums\TransactionStatus;
use App\Models\BillingSnapshot;
use App\Models\Customer;
use App\Models\LaundryPackage;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_can_store_items_and_billing_snapshot(): void
    {
        $this->seed();

        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('is_daily_promo_eligible', true)->firstOrFail();
        $customer = Customer::query()->create([
            'name' => 'Customer Test',
            'normalized_name' => 'customer test',
            'is_active' => true,
        ]);

        $transaction = Transaction::query()->create([
            'invoice_code' => 'INV-TEST-000001',
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'status' => TransactionStatus::Baru,
            'payment_status' => PaymentStatus::BelumDibayar,
            'received_at' => now(),
        ]);

        TransactionItem::query()->create([
            'transaction_id' => $transaction->id,
            'laundry_package_id' => $package->id,
            'package_name' => $package->name,
            'service_category_name' => $package->category?->name,
            'service_type_name' => $package->serviceType?->name,
            'unit_name' => $package->unit?->name,
            'unit_code' => $package->unit?->code,
            'qty' => '2.500',
            'unit_price' => $package->price,
            'subtotal' => 15000,
        ]);

        BillingSnapshot::query()->create([
            'transaction_id' => $transaction->id,
            'subtotal_normal' => 15000,
            'discount_total' => 0,
            'grand_total' => 15000,
            'snapshotted_at' => now(),
        ]);

        $transaction->refresh();

        $this->assertSame(TransactionStatus::Baru, $transaction->status);
        $this->assertSame(PaymentStatus::BelumDibayar, $transaction->payment_status);
        $this->assertCount(1, $transaction->items);
        $this->assertSame(15000, $transaction->billingSnapshot->grand_total);
    }

    public function test_promotion_rules_are_seeded_with_expected_types(): void
    {
        $this->seed();

        $this->assertDatabaseHas('promotion_rules', [
            'type' => PromotionType::DailyLaundry->value,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('promotion_rules', [
            'type' => PromotionType::Shoes->value,
            'unit_code' => 'pasang',
        ]);
    }
}
