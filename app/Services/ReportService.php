<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PaymentMethod;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Hasilkan laporan finansial omzet, arus kas aktual (dari transaction_payments), pengeluaran, & laba/rugi.
     */
    public function getFinancialReport(int $branchId, string $startDate, string $endDate): array
    {
        $startDt = "{$startDate} 00:00:00";
        $endDt = "{$endDate} 23:59:59";

        // 1. Basis Tagihan / Akrual (Order Masuk)
        $trxQuery = DB::table('transactions')
            ->where('branch_id', $branchId)
            ->where('status', '!=', 'batal')
            ->whereBetween('entry_date', [$startDt, $endDt]);

        $totalOrders = (int) (clone $trxQuery)->count();
        $totalOmset = (float) (clone $trxQuery)->sum('grand_total');
        $unpaidOmset = (float) (clone $trxQuery)
            ->where('payment_status', '!=', 'lunas')
            ->sum('remaining_balance');

        // 2. Basis Arus Kas Nyata (Single Source of Truth: transaction_payments, exclude void)
        $cashMethodIds = PaymentMethod::cashMethodIds();

        $paymentsQuery = DB::table('transaction_payments')
            ->where('branch_id', $branchId)
            ->where('is_void', false)
            ->whereBetween('paid_at', [$startDt, $endDt]);

        $cashOmset = (float) (clone $paymentsQuery)
            ->whereIn('payment_method_id', $cashMethodIds)
            ->sum('amount');

        $nonCashOmset = (float) (clone $paymentsQuery)
            ->whereNotIn('payment_method_id', $cashMethodIds)
            ->sum('amount');

        // 3. Pengeluaran Operasional
        $totalExpenses = (float) DB::table('expenses')
            ->where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        // 4. Breakdown Pendapatan Per Kategori (exclude item/order batal)
        $serviceBreakdown = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->where('transactions.branch_id', $branchId)
            ->where('transactions.status', '!=', 'batal')
            ->where('transaction_details.is_cancelled', false)
            ->whereBetween('transactions.entry_date', [$startDt, $endDt])
            ->select(
                DB::raw("COALESCE(categories.name, 'Lainnya') as category_name"),
                DB::raw('SUM(transaction_details.subtotal - transaction_details.discount_amount) as total_revenue'),
                DB::raw('COUNT(transaction_details.id) as item_count')
            )
            ->groupBy('categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        return [
            'metrics' => [
                'total_orders' => $totalOrders,
                'total_omset' => $totalOmset,
                'cash_omset' => $cashOmset,
                'non_cash_omset' => $nonCashOmset,
                'unpaid_omset' => $unpaidOmset,
                'total_expenses' => $totalExpenses,
                'net_profit' => $totalOmset - $totalExpenses,
            ],
            'service_breakdown' => $serviceBreakdown,
        ];
    }
}
