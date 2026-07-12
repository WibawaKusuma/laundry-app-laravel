<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_expense_index(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Pengeluaran');
    }

    public function test_expense_can_be_created(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $category = ExpenseCategory::query()->where('slug', 'operasional')->firstOrFail();

        $response = $this->actingAs($user)->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'expense_date' => '2026-07-12',
            'description' => '  Beli   Detergen  ',
            'amount' => '25000',
            'notes' => 'Pembelian pagi',
        ]);

        $expense = Expense::query()->firstOrFail();

        $response->assertRedirect(route('expenses.edit', $expense));
        $this->assertSame($category->id, $expense->expense_category_id);
        $this->assertSame($user->id, $expense->user_id);
        $this->assertSame('Beli Detergen', $expense->description);
        $this->assertSame(25000, $expense->amount);
        $this->assertSame('2026-07-12', $expense->expense_date->toDateString());
    }

    public function test_expense_can_be_updated(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $category = ExpenseCategory::query()->where('slug', 'utilitas')->firstOrFail();
        $expense = Expense::query()->create([
            'user_id' => $user->id,
            'expense_date' => '2026-07-12',
            'description' => 'Listrik',
            'amount' => 100000,
        ]);

        $this->actingAs($user)
            ->put(route('expenses.update', $expense), [
                'expense_category_id' => $category->id,
                'expense_date' => '2026-07-13',
                'description' => 'Token Listrik',
                'amount' => 150000,
            ])
            ->assertRedirect(route('expenses.edit', $expense));

        $expense->refresh();

        $this->assertSame($category->id, $expense->expense_category_id);
        $this->assertSame('Token Listrik', $expense->description);
        $this->assertSame(150000, $expense->amount);
        $this->assertSame('2026-07-13', $expense->expense_date->toDateString());
    }

    public function test_expense_delete_uses_soft_delete(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $expense = Expense::query()->create([
            'user_id' => $user->id,
            'expense_date' => '2026-07-12',
            'description' => 'Hapus pengeluaran',
            'amount' => 50000,
        ]);

        $this->actingAs($user)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertSoftDeleted($expense);
    }
}
