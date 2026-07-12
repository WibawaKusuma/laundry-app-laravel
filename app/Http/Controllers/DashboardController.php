<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\LaundryPackage;
use App\Models\PaymentMethod;
use App\Models\PromotionRule;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Transaction;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $activeStatuses = [
            TransactionStatus::Baru->value,
            TransactionStatus::Proses->value,
            TransactionStatus::Selesai->value,
        ];

        $activeTransactionQuery = Transaction::query()
            ->whereIn('status', $activeStatuses);

        $unpaidQuery = Transaction::query()
            ->where('payment_status', PaymentStatus::BelumDibayar->value)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value);

        $paidMonthQuery = Transaction::query()
            ->where('payment_status', PaymentStatus::SudahDibayar->value)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->whereBetween('paid_at', [$monthStart, $monthEnd]);

        $paidTodayQuery = Transaction::query()
            ->where('payment_status', PaymentStatus::SudahDibayar->value)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->whereBetween('paid_at', [$todayStart, $todayEnd]);

        $expensesThisMonth = (int) Expense::query()
            ->whereBetween('expense_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');

        $expensesToday = (int) Expense::query()
            ->whereDate('expense_date', now()->toDateString())
            ->sum('amount');

        $paidRevenueThisMonth = $this->sumGrandTotal($paidMonthQuery);
        $paidRevenueToday = $this->sumGrandTotal($paidTodayQuery);
        $unpaidTotal = $this->sumGrandTotal($unpaidQuery);
        $discountThisMonth = (int) Transaction::query()
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->whereBetween('received_at', [$monthStart, $monthEnd])
            ->join('billing_snapshots', 'transactions.id', '=', 'billing_snapshots.transaction_id')
            ->sum('billing_snapshots.discount_total');

        return view('dashboard', [
            'dateLabels' => [
                'today' => now()->translatedFormat('d M Y'),
                'month' => now()->translatedFormat('F Y'),
            ],
            'heroStats' => [
                [
                    'label' => 'Order aktif',
                    'value' => number_format((clone $activeTransactionQuery)->count(), 0, ',', '.'),
                    'note' => 'Baru, proses, dan selesai.',
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Omzet lunas hari ini',
                    'value' => 'Rp '.number_format($paidRevenueToday, 0, ',', '.'),
                    'note' => 'Berdasarkan tanggal bayar.',
                    'tone' => 'emerald',
                ],
                [
                    'label' => 'Belum dibayar',
                    'value' => 'Rp '.number_format($unpaidTotal, 0, ',', '.'),
                    'note' => number_format((clone $unpaidQuery)->count(), 0, ',', '.').' transaksi piutang.',
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Lewat deadline',
                    'value' => number_format((clone $activeTransactionQuery)
                        ->whereNotNull('deadline_at')
                        ->where('deadline_at', '<', now())
                        ->count(), 0, ',', '.'),
                    'note' => 'Order aktif yang perlu diprioritaskan.',
                    'tone' => 'rose',
                ],
            ],
            'statusStats' => [
                [
                    'label' => 'Baru',
                    'value' => Transaction::query()->where('status', TransactionStatus::Baru->value)->count(),
                    'href' => route('transactions.index', ['status' => TransactionStatus::Baru->value]),
                ],
                [
                    'label' => 'Proses',
                    'value' => Transaction::query()->where('status', TransactionStatus::Proses->value)->count(),
                    'href' => route('transactions.index', ['status' => TransactionStatus::Proses->value]),
                ],
                [
                    'label' => 'Selesai',
                    'value' => Transaction::query()->where('status', TransactionStatus::Selesai->value)->count(),
                    'href' => route('transactions.index', ['status' => TransactionStatus::Selesai->value]),
                ],
                [
                    'label' => 'Diambil',
                    'value' => Transaction::query()->where('status', TransactionStatus::Diambil->value)->count(),
                    'href' => route('transactions.index', ['status' => TransactionStatus::Diambil->value]),
                ],
            ],
            'financeStats' => [
                ['label' => 'Omzet lunas bulan ini', 'value' => 'Rp '.number_format($paidRevenueThisMonth, 0, ',', '.')],
                ['label' => 'Pengeluaran hari ini', 'value' => 'Rp '.number_format($expensesToday, 0, ',', '.')],
                ['label' => 'Pengeluaran bulan ini', 'value' => 'Rp '.number_format($expensesThisMonth, 0, ',', '.')],
                ['label' => 'Net kas bulan ini', 'value' => 'Rp '.number_format($paidRevenueThisMonth - $expensesThisMonth, 0, ',', '.')],
                ['label' => 'Diskon bulan ini', 'value' => 'Rp '.number_format($discountThisMonth, 0, ',', '.')],
            ],
            'customerStats' => [
                ['label' => 'Total pelanggan', 'value' => Customer::query()->count()],
                ['label' => 'Pelanggan aktif', 'value' => Customer::query()->where('is_active', true)->count()],
                ['label' => 'Pelanggan nonaktif', 'value' => Customer::query()->where('is_active', false)->count()],
                ['label' => 'Nomor HP kosong/invalid', 'value' => Customer::query()->whereNull('normalized_phone')->count()],
                ['label' => 'Total poin member', 'value' => Customer::query()->sum('points_balance')],
            ],
            'masterStats' => [
                ['label' => 'Kategori layanan', 'value' => ServiceCategory::query()->count()],
                ['label' => 'Tipe layanan', 'value' => ServiceType::query()->count()],
                ['label' => 'Satuan', 'value' => Unit::query()->count()],
                ['label' => 'Paket aktif', 'value' => LaundryPackage::query()->where('is_active', true)->count()],
                ['label' => 'Paket nonaktif', 'value' => LaundryPackage::query()->where('is_active', false)->count()],
                ['label' => 'Metode bayar aktif', 'value' => PaymentMethod::query()->where('is_active', true)->count()],
                ['label' => 'Kategori pengeluaran', 'value' => ExpenseCategory::query()->where('is_active', true)->count()],
            ],
            'promoStats' => [
                ['label' => 'Aturan promo aktif', 'value' => PromotionRule::query()->where('is_active', true)->count()],
                ['label' => 'Aturan promo nonaktif', 'value' => PromotionRule::query()->where('is_active', false)->count()],
                ['label' => 'Paket reward', 'value' => LaundryPackage::query()->where('is_reward_eligible', true)->count()],
                ['label' => 'Paket daily', 'value' => LaundryPackage::query()->where('is_daily_promo_eligible', true)->count()],
                ['label' => 'Paket sepatu', 'value' => LaundryPackage::query()->where('is_shoes_promo_eligible', true)->count()],
            ],
            'attentionTransactions' => Transaction::query()
                ->with(['customer', 'billingSnapshot'])
                ->whereIn('status', $activeStatuses)
                ->where(function (Builder $query): void {
                    $query
                        ->where('payment_status', PaymentStatus::BelumDibayar->value)
                        ->orWhere('deadline_at', '<', now())
                        ->orWhere('status', TransactionStatus::Selesai->value);
                })
                ->orderByRaw('CASE WHEN deadline_at IS NOT NULL AND deadline_at < ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                    now(),
                    TransactionStatus::Selesai->value,
                ])
                ->oldest('deadline_at')
                ->limit(8)
                ->get(),
            'latestTransactions' => Transaction::query()
                ->with(['customer', 'billingSnapshot'])
                ->latest('received_at')
                ->limit(8)
                ->get(),
            'latestExpenses' => Expense::query()
                ->with('category')
                ->latest('expense_date')
                ->latest('id')
                ->limit(6)
                ->get(),
            'activePromotions' => PromotionRule::query()
                ->where('is_active', true)
                ->orderBy('priority')
                ->orderBy('name')
                ->get(),
            'quickLinks' => [
                ['label' => 'Transaksi Baru', 'href' => route('transactions.create'), 'tone' => 'blue'],
                ['label' => 'Tambah Pelanggan', 'href' => route('customers.create'), 'tone' => 'blue'],
                ['label' => 'Tambah Pengeluaran', 'href' => route('expenses.create'), 'tone' => 'blue'],
                ['label' => 'Lihat Laporan', 'href' => route('reports.index'), 'tone' => 'neutral'],
                ['label' => 'Aturan Promo', 'href' => auth()->user()->isAdmin() ? route('promotions.index') : null, 'tone' => 'neutral'],
            ],
        ]);
    }

    private function sumGrandTotal(Builder $query): int
    {
        return (int) (clone $query)
            ->join('billing_snapshots', 'transactions.id', '=', 'billing_snapshots.transaction_id')
            ->sum('billing_snapshots.grand_total');
    }
}
