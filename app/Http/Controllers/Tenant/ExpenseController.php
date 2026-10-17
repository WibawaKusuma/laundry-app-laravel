<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public const CATEGORIES = [
        'Operasional',
        'Deterjen & Plastik',
        'Pewangi & Kimia',
        'Listrik & Air',
        'Gaji & Bonus',
        'Perawatan Mesin',
        'Lain-lain',
    ];

    /**
     * Tampilan daftar pengeluaran operasional cabang.
     */
    public function index(Request $request): Response
    {
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);
        $month = $request->query('month', date('Y-m'));
        $category = $request->query('category');

        $query = Expense::with('user')
            ->where('branch_id', $branchId)
            ->where('expense_date', 'LIKE', "{$month}%");

        if ($category && in_array($category, self::CATEGORIES, true)) {
            $query->where('category', $category);
        }

        $expenses = $query->orderBy('expense_date', 'desc')->orderBy('id', 'desc')->paginate(20)->withQueryString();

        $todayStr = date('Y-m-d');
        $totalMonth = (float) Expense::where('branch_id', $branchId)->where('expense_date', 'LIKE', "{$month}%")->sum('amount');
        $totalToday = (float) Expense::where('branch_id', $branchId)->where('expense_date', $todayStr)->sum('amount');

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'categories' => self::CATEGORIES,
            'summary' => [
                'total_month' => $totalMonth,
                'total_today' => $totalToday,
                'current_month' => $month,
            ],
            'filters' => [
                'month' => $month,
                'category' => $category,
            ],
        ]);
    }

    /**
     * Catat pengeluaran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);

        $validated = $request->validate([
            'expense_date' => 'required|date',
            'category' => 'required|string',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        Expense::create([
            'branch_id' => $branchId,
            'user_id' => $request->user()?->id ?? 1,
            'expense_date' => $validated['expense_date'],
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'amount' => $validated['amount'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    /**
     * Hapus data pengeluaran.
     */
    public function destroy(int $id): RedirectResponse
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();

        return back()->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}