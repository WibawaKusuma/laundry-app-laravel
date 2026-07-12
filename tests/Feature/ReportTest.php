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

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_report_index(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Laporan Periode');
    }

    public function test_report_displays_period_summary(): void
    {
        $this->seed();
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $paymentMethod = PaymentMethod::query()->where('code', 'tunai')->firstOrFail();
        $category = ExpenseCategory::query()->where('slug', 'operasional')->firstOrFail();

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
            'expense_category_id' => $category->id,
            'user_id' => $user->id,
            'expense_date' => now()->toDateString(),
            'description' => 'Detergen',
            'amount' => 10000,
        ]);

        $this->actingAs($user)
            ->get(route('reports.index', [
                'date_from' => now()->startOfMonth()->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Rp 36.000')
            ->assertSee('Rp 10.000')
            ->assertSee($transaction->invoice_code);
    }
}
