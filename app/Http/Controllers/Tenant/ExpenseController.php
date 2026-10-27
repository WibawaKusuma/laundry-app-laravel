<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ExpenseRequest;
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
        $month = (string) $request->query('month', date('Y-m'));
        $category = $request->query('category');
        $search = $request->query('q');

        $query = Expense::with('user')->where('branch_id', $branchId)->where('expense_date', 'LIKE', "{$month}%");

        if ($category && in_array($category, self::CATEGORIES, true)) {
            $query->where('category', $category);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'ILIKE', "%{$search}%")->orWhere('notes', 'ILIKE', "%{$search}%");
            });
        }

        return Inertia::render('Expenses/Index', [
            'expenses' => $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'categories' => self::CATEGORIES,
            'summary' => $this->calculateSummary($branchId, $month),
            'filters' => ['month' => $month, 'category' => $category, 'q' => $search],
        ]);
    }

    /**
     * Catat pengeluaran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);
        $rules = (new ExpenseRequest())->rules();
        $messages = (new ExpenseRequest())->messages();
        $validated = $request instanceof ExpenseRequest ? $request->validated() : $request->validate($rules, $messages);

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

    /**
     * Kalkulasi metrik ringkasan pengeluaran operasional.
     */
    private function calculateSummary(int $branchId, string $month): array
    {
        $todayStr = date('Y-m-d');
        $monthQuery = Expense::where('branch_id', $branchId)->where('expense_date', 'LIKE', "{$month}%");
        $totalMonth = (float) (clone $monthQuery)->sum('amount');
        $countMonth = (int) (clone $monthQuery)->count();
        $totalToday = (float) Expense::where('branch_id', $branchId)->where('expense_date', $todayStr)->sum('amount');
        $avgMonth = $countMonth > 0 ? round($totalMonth / $countMonth) : 0;

        return [
            'total_month' => $totalMonth,
            'total_today' => $totalToday,
            'count_month' => $countMonth,
            'avg_month' => $avgMonth,
            'current_month' => $month,
        ];
    }
}