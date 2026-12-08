<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Services\BranchContextService;
use Carbon\Carbon;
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
        $branchId = BranchContextService::resolveBranchId($request->user());
        $month = (string) $request->query('month', date('Y-m'));
        $category = $request->query('category');
        $search = $request->query('q');

        [$startDate, $endDate] = $this->resolveMonthRange($month);

        $query = Expense::with(['user', 'paymentMethod'])
            ->forBranch($branchId)
            ->where('is_void', false)
            ->whereBetween('expense_date', [$startDate, $endDate]);

        $categories = $this->getActiveCategories();

        if ($category && in_array($category, $categories, true)) {
            $query->where('category', $category);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'ILIKE', "%{$search}%")->orWhere('notes', 'ILIKE', "%{$search}%");
            });
        }

        return Inertia::render('Expenses/Index', [
            'expenses' => $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'categories' => $categories,
            'payment_methods' => DB::table('payment_methods')->where('is_active', true)->get(),
            'summary' => $this->calculateSummary($branchId, $month),
            'filters' => ['month' => $month, 'category' => $category, 'q' => $search],
        ]);
    }

    /**
     * Catat pengeluaran baru dan ikat otomatis ke shift kasir terbuka jika ada.
     */
    public function store(Request $request): RedirectResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $validated = $request instanceof ExpenseRequest
            ? $request->validated()
            : $request->validate((new ExpenseRequest())->rules(), (new ExpenseRequest())->messages());

        $userId = $request->user()?->id ?? DB::table('users')->where('branch_id', $branchId)->orderBy('id')->value('id');
        $activeShift = DB::table('cash_shifts')
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$userId])
            ->first();

        $defaultMethodId = PaymentMethod::cashMethodIds()[0] ?? DB::table('payment_methods')->orderBy('id')->value('id');

        Expense::create([
            'branch_id' => $branchId,
            'user_id' => $userId,
            'cash_shift_id' => $activeShift?->id,
            'payment_method_id' => $validated['payment_method_id'] ?? $defaultMethodId,
            'expense_date' => $validated['expense_date'],
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'amount' => $validated['amount'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    /**
     * Void data pengeluaran (audit-safe, dilarang jika shift terkait sudah tutup).
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $expense = Expense::with('cashShift')->forBranch($branchId)->where('is_void', false)->findOrFail($id);

        if ($expense->cashShift && $expense->cashShift->status === 'closed') {
            return back()->with('error', 'Pengeluaran pada shift yang sudah ditutup tidak dapat dihapus.');
        }

        $expense->update([
            'is_void' => true,
            'voided_at' => now(),
            'voided_by' => $request->user()?->id,
            'void_reason' => trim((string) $request->input('reason', 'Dibatalkan oleh operator')),
        ]);

        return back()->with('success', 'Data pengeluaran berhasil dibatalkan (void).');
    }

    /**
     * Kalkulasi metrik ringkasan pengeluaran operasional (pure PostgreSQL date range).
     */
    private function calculateSummary(int $branchId, string $month): array
    {
        [$startDate, $endDate] = $this->resolveMonthRange($month);
        $todayStr = date('Y-m-d');

        $monthQuery = Expense::forBranch($branchId)->where('is_void', false)->whereBetween('expense_date', [$startDate, $endDate]);
        $totalMonth = (float) (clone $monthQuery)->sum('amount');
        $countMonth = (int) (clone $monthQuery)->count();
        $totalToday = (float) Expense::forBranch($branchId)->where('is_void', false)->where('expense_date', $todayStr)->sum('amount');
        $avgMonth = $countMonth > 0 ? round($totalMonth / $countMonth) : 0;

        return [
            'total_month' => $totalMonth,
            'total_today' => $totalToday,
            'count_month' => $countMonth,
            'avg_month' => $avgMonth,
            'current_month' => $month,
        ];
    }

    private function resolveMonthRange(string $month): array
    {
        try {
            $parsed = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable $e) {
            $parsed = Carbon::now()->startOfMonth();
        }

        return [$parsed->toDateString(), $parsed->copy()->endOfMonth()->toDateString()];
    }

    private function getActiveCategories(): array
    {
        $fromDb = ExpenseCategory::where('is_active', true)->orderBy('id')->pluck('name')->all();
        return !empty($fromDb) ? $fromDb : self::CATEGORIES;
    }
}
