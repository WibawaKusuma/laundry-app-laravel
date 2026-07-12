<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\LaundryPackage;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_operational_financial_and_recent_information(): void
    {
        $this->seed();

        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $paymentMethod = PaymentMethod::query()->where('code', 'tunai')->firstOrFail();
        $expenseCategory = ExpenseCategory::query()->where('slug', 'operasional')->firstOrFail();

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

        $this->actingAs($user)->post(route('transactions.payment.store', $transaction), [
            'payment_method_id' => $paymentMethod->id,
        ]);

        Expense::query()->create([
            'expense_category_id' => $expenseCategory->id,
            'user_id' => $user->id,
            'expense_date' => now()->toDateString(),
            'description' => 'Detergen dashboard',
            'amount' => 10000,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kontrol harian IS Laundry')
            ->assertSee('Keuangan')
            ->assertSee('Pelanggan')
            ->assertSee('Master Data')
            ->assertSee('Promo')
            ->assertSee($transaction->invoice_code)
            ->assertSee('Rp 36.000')
            ->assertSee('Detergen dashboard')
            ->assertSee('Rp 10.000');
    }
}
