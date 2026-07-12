<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expenses\StoreExpenseRequest;
use App\Http\Requests\Expenses\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $dateFrom = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->query('date_to', now()->toDateString());

        $baseQuery = Expense::query()
            ->with(['category', 'user'])
            ->when($search !== '', fn ($query) => $query->where('description', 'like', "%{$search}%"))
            ->when($categoryId !== null, fn ($query) => $query->where('expense_category_id', $categoryId))
            ->when($dateFrom, fn ($query) => $query->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('expense_date', '<=', $dateTo));

        return view('expenses.index', [
            'expenses' => $baseQuery
                ->latest('expense_date')
                ->latest('id')
                ->paginate(12)
                ->withQueryString(),
            'categories' => $this->categories(),
            'search' => $search,
            'categoryId' => $categoryId,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function create(): View
    {
        return view('expenses.create', [
            'expense' => new Expense([
                'expense_date' => now()->toDateString(),
                'amount' => 0,
            ]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $expense = Expense::query()->create([
            ...$request->expenseData(),
            'user_id' => $request->user()?->id,
        ]);

        return redirect()
            ->route('expenses.edit', $expense)
            ->with('status', 'Pengeluaran berhasil ditambahkan.');
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.edit', [
            'expense' => $expense,
            'categories' => $this->categories(),
        ]);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->expenseData());

        return redirect()
            ->route('expenses.edit', $expense)
            ->with('status', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('status', 'Pengeluaran berhasil dihapus.');
    }

    private function categories()
    {
        return ExpenseCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
