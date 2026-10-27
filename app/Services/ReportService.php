<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Hasilkan laporan finansial omzet, pengeluaran, laba rugi, dan breakdown kategori.
     */
    public function getFinancialReport(int $branchId, string $startDate, string $endDate): array
    {
        $trxQuery = DB::table('transactions')
            ->where('branch_id', $branchId)
            ->where('status', '!=', 'batal')
            ->whereBetween('entry_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);

        $totalOrders = (int) (clone $trxQuery)->count();
        $totalOmset = (float) (clone $trxQuery)->sum('grand_total');
        $cashOmset = (float) (clone $trxQuery)->where('payment_method_id', 1)->where('payment_status', 'lunas')->sum('grand_total');
        $nonCashOmset = (float) (clone $trxQuery)->where('payment_method_id', '!=', 1)->where('payment_status', 'lunas')->sum('grand_total');
        $unpaidOmset = (float) (clone $trxQuery)->where('payment_status', '!=', 'lunas')->sum('grand_total');

        $totalExpenses = (float) DB::table('expenses')
            ->where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        $serviceBreakdown = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
            ->where('transactions.branch_id', $branchId)
            ->where('transactions.status', '!=', 'batal')
            ->whereBetween('transactions.entry_date', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->select(
                DB::raw("COALESCE(categories.name, 'Lainnya') as category_name"),
                DB::raw("SUM(transaction_details.subtotal) as total_revenue"),
                DB::raw("COUNT(transaction_details.id) as item_count")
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
