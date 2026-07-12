<?php

namespace Tests\Feature;

use App\Enums\BenefitType;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\LaundryPackage;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_transaction_index_and_create_page(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Daftar Transaksi');

        $this->actingAs($user)
            ->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('Keranjang Cucian');
    }

    public function test_transaction_can_be_created_from_http_form(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $customer = Customer::query()->create([
            'name' => 'Pelanggan Transaksi',
            'normalized_name' => 'pelanggan transaksi',
            'is_active' => true,
        ]);
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'customer_id' => $customer->id,
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '7',
                    'customer_notes' => 'Pisah warna putih',
                ],
            ],
            'notes' => 'Order dari test',
        ]);

        $transaction = Transaction::query()->with(['items', 'billingSnapshot', 'appliedPromotions'])->firstOrFail();

        $response->assertRedirect(route('transactions.show', $transaction));
        $this->assertSame('INV-'.now()->format('Ymd').'-0001', $transaction->invoice_code);
        $this->assertCount(1, $transaction->items);
        $this->assertSame('Pisah warna putih', $transaction->items->first()->customer_notes);
        $this->assertSame(42000, $transaction->billingSnapshot->subtotal_normal);
        $this->assertSame(6000, $transaction->billingSnapshot->discount_total);
        $this->assertSame(36000, $transaction->billingSnapshot->grand_total);
        $this->assertSame(BenefitType::PromoDaily, $transaction->billingSnapshot->benefit_type);
        $this->assertCount(1, $transaction->appliedPromotions);
    }

    public function test_transaction_requires_at_least_one_valid_item(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'items' => [],
            'redeem_member_reward' => '0',
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_transaction_show_displays_billing_snapshot(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee($transaction->invoice_code)
            ->assertSee('Grand total');
    }

    public function test_transaction_receipt_can_be_rendered(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '7',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('transactions.receipt', $transaction))
            ->assertOk()
            ->assertSee($transaction->invoice_code)
            ->assertSee('IS Laundry')
            ->assertSee('Promo Daily Minimal 7 Kg Gratis 1 Kg');
    }

    public function test_transaction_whatsapp_link_redirects_to_wa_me_when_customer_has_phone(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $customer = Customer::query()->create([
            'name' => 'Pelanggan WhatsApp',
            'normalized_name' => 'pelanggan whatsapp',
            'phone' => '081234567890',
            'normalized_phone' => '6281234567890',
            'is_active' => true,
        ]);
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'customer_id' => $customer->id,
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $response = $this->actingAs($user)->get(route('transactions.whatsapp', $transaction));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $response->headers->get('Location'));
    }

    public function test_transaction_whatsapp_link_requires_customer_phone(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('transactions.whatsapp', $transaction))
            ->assertRedirect(route('transactions.show', $transaction))
            ->assertSessionHasErrors('whatsapp');
    }

    public function test_transaction_can_be_marked_paid_and_unpaid(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $paymentMethod = PaymentMethod::query()->where('code', 'tunai')->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('transactions.payment.store', $transaction), [
                'payment_method_id' => $paymentMethod->id,
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(PaymentStatus::SudahDibayar, $transaction->payment_status);
        $this->assertSame($paymentMethod->id, $transaction->payment_method_id);
        $this->assertNotNull($transaction->paid_at);

        $this->actingAs($user)
            ->delete(route('transactions.payment.destroy', $transaction))
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(PaymentStatus::BelumDibayar, $transaction->payment_status);
        $this->assertNull($transaction->paid_at);
    }

    public function test_transaction_status_can_advance_through_operational_workflow(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $paymentMethod = PaymentMethod::query()->where('code', 'tunai')->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('transactions.status.update', $transaction), ['status' => TransactionStatus::Proses->value])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(TransactionStatus::Proses, $transaction->status);

        $this->actingAs($user)
            ->patch(route('transactions.status.update', $transaction), ['status' => TransactionStatus::Selesai->value])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(TransactionStatus::Selesai, $transaction->status);
        $this->assertNotNull($transaction->completed_at);

        $this->actingAs($user)
            ->patch(route('transactions.status.update', $transaction), ['status' => TransactionStatus::Diambil->value])
            ->assertSessionHasErrors('status');

        $this->actingAs($user)->post(route('transactions.payment.store', $transaction), [
            'payment_method_id' => $paymentMethod->id,
        ]);

        $this->actingAs($user)
            ->patch(route('transactions.status.update', $transaction), ['status' => TransactionStatus::Diambil->value])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(TransactionStatus::Diambil, $transaction->status);
        $this->assertNotNull($transaction->picked_up_at);
    }

    public function test_transaction_cannot_skip_status_steps(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('transactions.status.update', $transaction), ['status' => TransactionStatus::Selesai->value])
            ->assertSessionHasErrors('status');

        $transaction->refresh();
        $this->assertSame(TransactionStatus::Baru, $transaction->status);
    }

    public function test_transaction_can_be_cancelled_before_pickup(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)
            ->delete(route('transactions.status.destroy', $transaction), [
                'cancel_reason' => 'Customer salah input layanan',
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(TransactionStatus::Dibatalkan, $transaction->status);
        $this->assertSame($user->id, $transaction->cancelled_by);
        $this->assertNotNull($transaction->cancelled_at);
        $this->assertSame('Customer salah input layanan', $transaction->cancel_reason);
    }

    public function test_cancelled_transaction_cannot_be_paid(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $paymentMethod = PaymentMethod::query()->where('code', 'tunai')->firstOrFail();

        $this->actingAs($user)->post(route('transactions.store'), [
            'redeem_member_reward' => '0',
            'items' => [
                [
                    'laundry_package_id' => $package->id,
                    'qty' => '1',
                ],
            ],
        ]);

        $transaction = Transaction::query()->firstOrFail();

        $this->actingAs($user)->delete(route('transactions.status.destroy', $transaction), [
            'cancel_reason' => 'Customer batal order',
        ]);

        $this->actingAs($user)
            ->post(route('transactions.payment.store', $transaction), [
                'payment_method_id' => $paymentMethod->id,
            ])
            ->assertSessionHasErrors('payment_method_id');

        $transaction->refresh();
        $this->assertSame(PaymentStatus::BelumDibayar, $transaction->payment_status);
    }
}
