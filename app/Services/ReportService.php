<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PaymentMethod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Hasilkan laporan finansial omzet (akrual), arus kas aktual (dari transaction_payments),
     * pengeluaran (non-void), breakdown metode bayar, dan konsolidasi cabang.
     */
    public function getFinancialReport(?int $branchId, string $startDate, string $endDate): array
    {
        $startDt = Carbon::parse($startDate)->startOfDay();
        $endExclusiveDt = Carbon::parse($endDate)->addDay()->startOfDay();

        // 1. Basis Tagihan / Akrual (Order Masuk)
        $trxQuery = DB::table('transactions')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', '!=', 'batal')
            ->where('entry_date', '>=', $startDt)
            ->where('entry_date', '<', $endExclusiveDt);

        $totalOrders = (int) (clone $trxQuery)->count();
        $totalOmset = (float) (clone $trxQuery)->sum('grand_total');
        $unpaidOmset = (float) (clone $trxQuery)
            ->where('payment_status', '!=', 'lunas')
            ->sum('remaining_balance');

        // 2. Basis Arus Kas Nyata (Single Source of Truth: transaction_payments, exclude void)
        $cashMethodIds = PaymentMethod::cashMethodIds();

        $paymentsBase = DB::table('transaction_payments')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('is_void', false)
            ->where('paid_at', '>=', $startDt)
            ->where('paid_at', '<', $endExclusiveDt);

        $cashInGross = (float) (clone $paymentsBase)
            ->where('payment_type', '!=', 'refund')
            ->whereIn('payment_method_id', $cashMethodIds)
            ->sum('amount');

        $nonCashInGross = (float) (clone $paymentsBase)
            ->where('payment_type', '!=', 'refund')
            ->whereNotIn('payment_method_id', $cashMethodIds)
            ->sum('amount');

        $cashRefund = (float) (clone $paymentsBase)
            ->where('payment_type', 'refund')
            ->whereIn('payment_method_id', $cashMethodIds)
            ->sum('amount');

        $nonCashRefund = (float) (clone $paymentsBase)
            ->where('payment_type', 'refund')
            ->whereNotIn('payment_method_id', $cashMethodIds)
            ->sum('amount');

        $cashOmset = $cashInGross - $cashRefund;
        $nonCashOmset = $nonCashInGross - $nonCashRefund;
        $refundTotal = $cashRefund + $nonCashRefund;
        $totalCashIn = $cashOmset + $nonCashOmset;

        // 3. Pengeluaran Operasional (exclude void)
        $totalExpenses = (float) DB::table('expenses')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('is_void', false)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        // 4. Breakdown Pendapatan Per Kategori (immutable via category_name_snapshot)
        $serviceBreakdown = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->when($branchId !== null, fn ($q) => $q->where('transactions.branch_id', $branchId))
            ->where('transactions.status', '!=', 'batal')
            ->where('transaction_details.is_cancelled', false)
            ->where('transactions.entry_date', '>=', $startDt)
            ->where('transactions.entry_date', '<', $endExclusiveDt)
            ->select(
                DB::raw("COALESCE(transaction_details.category_name_snapshot, categories.name, 'Lainnya') as category_name"),
                DB::raw('SUM(transaction_details.subtotal - transaction_details.discount_amount) as total_revenue'),
                DB::raw('COUNT(transaction_details.id) as item_count')
            )
            ->groupBy(DB::raw("COALESCE(transaction_details.category_name_snapshot, categories.name, 'Lainnya')"))
            ->orderByDesc('total_revenue')
            ->get();

        // 5. Breakdown Per Metode Pembayaran (Net of Refunds)
        $paymentMethodBreakdown = DB::table('transaction_payments as tp')
            ->leftJoin('payment_methods as pm', 'tp.payment_method_id', '=', 'pm.id')
            ->when($branchId !== null, fn ($q) => $q->where('tp.branch_id', $branchId))
            ->where('tp.is_void', false)
            ->where('tp.paid_at', '>=', $startDt)
            ->where('tp.paid_at', '<', $endExclusiveDt)
            ->select(
                DB::raw("COALESCE(tp.payment_method_name_snapshot, pm.name, 'Lainnya') as method_name"),
                DB::raw("SUM(CASE WHEN tp.payment_type = 'refund' THEN -tp.amount ELSE tp.amount END) as net_amount"),
                DB::raw("COUNT(tp.id) as payment_count")
            )
            ->groupBy(DB::raw("COALESCE(tp.payment_method_name_snapshot, pm.name, 'Lainnya')"))
            ->orderByDesc('net_amount')
            ->get();

        // 6. Konsolidasi Per Cabang (berguna untuk Owner lintas cabang)
        $branchBreakdown = DB::table('branches as b')
            ->leftJoin('transactions as t', function ($join) use ($startDt, $endExclusiveDt) {
                $join->on('b.id', '=', 't.branch_id')
                    ->where('t.status', '!=', 'batal')
                    ->where('t.entry_date', '>=', $startDt)
                    ->where('t.entry_date', '<', $endExclusiveDt);
            })
            ->when($branchId !== null, fn ($q) => $q->where('b.id', $branchId))
            ->where('b.is_active', true)
            ->select(
                'b.id as branch_id',
                'b.name as branch_name',
                DB::raw('COUNT(t.id) as total_orders'),
                DB::raw('COALESCE(SUM(t.grand_total), 0) as total_omset')
            )
            ->groupBy('b.id', 'b.name')
            ->orderByDesc('total_omset')
            ->get();

        // 7. Tren Pendapatan Harian (Omzet Tagihan vs Kas Masuk Riil)
        $dailyOmsetRows = DB::table('transactions')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', '!=', 'batal')
            ->where('entry_date', '>=', $startDt)
            ->where('entry_date', '<', $endExclusiveDt)
            ->select(
                DB::raw('DATE(entry_date) as day'),
                DB::raw('SUM(grand_total) as omset'),
                DB::raw('COUNT(*) as orders')
            )
            ->groupBy(DB::raw('DATE(entry_date)'))
            ->get()
            ->keyBy('day');

        $dailyCashRows = DB::table('transaction_payments')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('is_void', false)
            ->where('paid_at', '>=', $startDt)
            ->where('paid_at', '<', $endExclusiveDt)
            ->select(
                DB::raw('DATE(paid_at) as day'),
                DB::raw("SUM(CASE WHEN payment_type = 'refund' THEN -amount ELSE amount END) as cash_in")
            )
            ->groupBy(DB::raw('DATE(paid_at)'))
            ->get()
            ->keyBy('day');

        $dailyTrend = [];
        $cursor = $startDt->copy();
        $daysGuard = 0;
        while ($cursor->lt($endExclusiveDt) && $daysGuard < 90) {
            $dayKey = $cursor->toDateString();
            $omsetRow = $dailyOmsetRows->get($dayKey);
            $cashRow = $dailyCashRows->get($dayKey);

            $dailyTrend[] = [
                'date' => $dayKey,
                'label' => $cursor->translatedFormat('d M'),
                'omset' => (float) ($omsetRow->omset ?? 0),
                'cash_in' => (float) ($cashRow->cash_in ?? 0),
                'orders' => (int) ($omsetRow->orders ?? 0),
            ];
            $cursor->addDay();
            $daysGuard++;
        }

        return [
            'metrics' => [
                'total_orders' => $totalOrders,
                'total_omset' => $totalOmset,
                'cash_omset' => $cashOmset,
                'non_cash_omset' => $nonCashOmset,
                'total_cash_in' => $totalCashIn,
                'refund_total' => $refundTotal,
                'unpaid_omset' => $unpaidOmset,
                'total_expenses' => $totalExpenses,
                'net_profit' => $totalOmset - $totalExpenses,
                'net_profit_accrual' => $totalOmset - $totalExpenses,
                'net_cash_flow' => $totalCashIn - $totalExpenses,
            ],
            'service_breakdown' => $serviceBreakdown,
            'payment_method_breakdown' => $paymentMethodBreakdown,
            'branch_breakdown' => $branchBreakdown,
            'daily_trend' => $dailyTrend,
            'monthly_trend' => $this->getMonthlyTrend($branchId),
        ];
    }

    /**
     * Tren omzet order bersih vs pengeluaran selama 12 bulan terakhir.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getMonthlyTrend(?int $branchId): array
    {
        $now = Carbon::now(config('app.timezone'));
        $startMonth = $now->copy()->startOfMonth()->subMonths(11);
        $endExclusive = $now->copy()->endOfMonth()->addDay()->startOfDay();

        $omsetRows = DB::table('transactions')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', '!=', 'batal')
            ->where('entry_date', '>=', $startMonth)
            ->where('entry_date', '<', $endExclusive)
            ->select(
                DB::raw("TO_CHAR(entry_date, 'YYYY-MM') as ym"),
                DB::raw('SUM(grand_total) as omset'),
                DB::raw('COUNT(*) as orders')
            )
            ->groupBy(DB::raw("TO_CHAR(entry_date, 'YYYY-MM')"))
            ->get()
            ->keyBy('ym');

        $expenseRows = DB::table('expenses')
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->where('is_void', false)
            ->where('expense_date', '>=', $startMonth->toDateString())
            ->where('expense_date', '<=', $now->copy()->endOfMonth()->toDateString())
            ->select(
                DB::raw("TO_CHAR(expense_date, 'YYYY-MM') as ym"),
                DB::raw('SUM(amount) as expenses')
            )
            ->groupBy(DB::raw("TO_CHAR(expense_date, 'YYYY-MM')"))
            ->get()
            ->keyBy('ym');

        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $ym = $cursor->format('Y-m');
            $omset = (float) ($omsetRows->get($ym)->omset ?? 0);
            $expenses = (float) ($expenseRows->get($ym)->expenses ?? 0);

            $months[] = [
                'ym' => $ym,
                'label' => $cursor->translatedFormat('M y'),
                'omset' => $omset,
                'expenses' => $expenses,
                'net_profit' => $omset - $expenses,
                'orders' => (int) ($omsetRows->get($ym)->orders ?? 0),
            ];
        }

        return $months;
    }
}
