<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Dashboard Laporan Keuangan, Omzet & Laba/Rugi Operasional.
     */
    public function index(Request $request): Response
    {
        $branchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);
        $startDate = $request->query('start_date', date('Y-m-01'));
        $endDate = $request->query('end_date', date('Y-m-d'));

        // 1. Core Financial Metrics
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

        $netProfit = $totalOmset - $totalExpenses;

        // 2. Service Category Breakdown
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
            ->orderBy('total_revenue', 'desc')
            ->get();

        return Inertia::render('Reports/Index', [
            'metrics' => [
                'total_orders' => $totalOrders,
                'total_omset' => $totalOmset,
                'cash_omset' => $cashOmset,
                'non_cash_omset' => $nonCashOmset,
                'unpaid_omset' => $unpaidOmset,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
            ],
            'service_breakdown' => $serviceBreakdown,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }
}