<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Expense;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->query('date_to', now()->toDateString());
        $dateTimeFrom = $dateFrom.' 00:00:00';
        $dateTimeTo = $dateTo.' 23:59:59';

        $transactionQuery = Transaction::query()
            ->whereBetween('received_at', [$dateTimeFrom, $dateTimeTo]);

        $paidRevenue = Transaction::query()
            ->where('payment_status', PaymentStatus::SudahDibayar->value)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->whereBetween('paid_at', [$dateTimeFrom, $dateTimeTo])
            ->join('billing_snapshots', 'transactions.id', '=', 'billing_snapshots.transaction_id')
            ->sum('billing_snapshots.grand_total');

        $unpaidReceivable = Transaction::query()
            ->where('payment_status', PaymentStatus::BelumDibayar->value)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->whereBetween('received_at', [$dateTimeFrom, $dateTimeTo])
            ->join('billing_snapshots', 'transactions.id', '=', 'billing_snapshots.transaction_id')
            ->sum('billing_snapshots.grand_total');

        $expenses = Expense::query()
            ->whereDate('expense_date', '>=', $dateFrom)
            ->whereDate('expense_date', '<=', $dateTo)
            ->sum('amount');

        $statusBreakdown = collect(TransactionStatus::cases())
            ->map(fn (TransactionStatus $status): array => [
                'label' => str($status->value)->headline()->toString(),
                'count' => (clone $transactionQuery)->where('status', $status->value)->count(),
            ])
            ->all();

        return view('reports.index', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'summary' => [
                ['label' => 'Total transaksi', 'value' => number_format((clone $transactionQuery)->count(), 0, ',', '.')],
                ['label' => 'Omzet lunas', 'value' => 'Rp '.number_format($paidRevenue, 0, ',', '.')],
                ['label' => 'Piutang', 'value' => 'Rp '.number_format($unpaidReceivable, 0, ',', '.')],
                ['label' => 'Pengeluaran', 'value' => 'Rp '.number_format($expenses, 0, ',', '.')],
                ['label' => 'Net kas awal', 'value' => 'Rp '.number_format($paidRevenue - $expenses, 0, ',', '.')],
            ],
            'statusBreakdown' => $statusBreakdown,
            'latestTransactions' => (clone $transactionQuery)
                ->with(['customer', 'billingSnapshot'])
                ->latest('received_at')
                ->limit(10)
                ->get(),
        ]);
    }
}
