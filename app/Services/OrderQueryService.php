<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Support\TenantFeature;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderQueryService
{
    public function paginateForBranch(int $branchId, array $filters): LengthAwarePaginator
    {
        $status = (string) ($filters['status'] ?? 'semua');
        $search = trim((string) ($filters['search'] ?? ''));
        $paymentStatus = $filters['payment_status'] ?? null;
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 60);

        $orders = $this->buildOrderQuery($branchId, $status, $search, $paymentStatus, $startDate, $endDate)
            ->orderByDesc('transactions.entry_date')
            ->paginate($perPage)
            ->withQueryString();

        $this->attachDetails($orders, $status === 'batal');

        return $orders;
    }

    public function getDetailPayload(int $branchId, int $id, ReceiptBuilderService $receiptBuilder): ?array
    {
        $trx = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->leftJoin('users as canceller', 'transactions.cancelled_by', '=', 'canceller.id')
            ->where('transactions.id', $id)
            ->where('transactions.branch_id', $branchId)
            ->select(
                'transactions.*',
                DB::raw('COALESCE(transactions.customer_name_snapshot, customers.name) as customer_name'),
                DB::raw('COALESCE(transactions.customer_phone_snapshot, customers.phone) as customer_phone'),
                'branches.name as branch_name',
                'canceller.name as cancelled_by_name'
            )
            ->first();

        if (!$trx) {
            return null;
        }

        $details = $this->getTransactionDetails($id);
        $configs = TenantFeature::configs();

        return [
            'transaction' => $trx,
            'order' => $trx,
            'details' => $details,
            'items' => $details,
            'payments' => $this->getTransactionPayments($id),
            'status_logs' => $this->getStatusLogs($id),
            'receipt_wa_url' => $receiptBuilder->buildWhatsAppUrl($trx, $details->toArray(), $configs),
            'ready_wa_url' => $receiptBuilder->buildOrderReadyWhatsAppUrl($trx, $configs),
        ];
    }

    public function getStageCounts(int $branchId): array
    {
        $row = DB::table('transactions')
            ->where('branch_id', $branchId)
            ->selectRaw("
                COUNT(*) FILTER (WHERE status != 'batal') as semua,
                COUNT(*) FILTER (WHERE status IN ('antrian', 'cuci', 'kering', 'setrika', 'siap_ambil')) as proses,
                COUNT(*) FILTER (WHERE status = 'selesai') as selesai,
                COUNT(*) FILTER (WHERE status = 'batal') as batal
            ")
            ->first();

        return [
            'semua' => (int) ($row->semua ?? 0),
            'proses' => (int) ($row->proses ?? 0),
            'selesai' => (int) ($row->selesai ?? 0),
            'batal' => (int) ($row->batal ?? 0),
        ];
    }

    private function buildOrderQuery(int $branchId, string $status, string $search, ?string $paymentStatus, ?string $startDate, ?string $endDate)
    {
        $query = DB::table('transactions')
            ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
            ->leftJoin('branches', 'transactions.branch_id', '=', 'branches.id')
            ->where('transactions.branch_id', $branchId)
            ->select(
                'transactions.*',
                DB::raw('COALESCE(transactions.customer_name_snapshot, customers.name) as customer_name'),
                DB::raw('COALESCE(transactions.customer_phone_snapshot, customers.phone) as customer_phone'),
                'customers.customer_type',
                'branches.name as branch_name'
            );

        if ($status === 'proses') {
            $query->whereIn('transactions.status', ['antrian', 'cuci', 'kering', 'setrika', 'siap_ambil']);
        } elseif ($status !== 'semua' && in_array($status, ['batal', ...UpdateOrderStatusAction::ALLOWED_STATUSES], true)) {
            $query->where('transactions.status', $status);
        }

        $paymentAliasMap = ['paid' => 'lunas', 'partial' => 'dp', 'unpaid' => 'belum_lunas'];
        $normalizedPayment = $paymentAliasMap[$paymentStatus] ?? $paymentStatus;
        if ($normalizedPayment && in_array($normalizedPayment, ['lunas', 'dp', 'belum_lunas'], true)) {
            $query->where('transactions.payment_status', $normalizedPayment);
        }

        if ($startDate) {
            try {
                $query->where('transactions.entry_date', '>=', Carbon::parse($startDate)->startOfDay());
            } catch (\Throwable) {}
        }

        if ($endDate) {
            try {
                $query->where('transactions.entry_date', '<', Carbon::parse($endDate)->addDay()->startOfDay());
            } catch (\Throwable) {}
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transactions.invoice_code', 'ILIKE', "%{$search}%")
                    ->orWhere('customers.name', 'ILIKE', "%{$search}%")
                    ->orWhere('transactions.customer_name_snapshot', 'ILIKE', "%{$search}%")
                    ->orWhere('transactions.customer_phone_snapshot', 'LIKE', "%{$search}%")
                    ->orWhere('customers.phone', 'LIKE', "%{$search}%");
            });
        }

        return $query;
    }

    private function attachDetails(LengthAwarePaginator $orders, bool $includeCancelled = false): void
    {
        $orderIds = collect($orders->items())->pluck('id')->toArray();
        if (empty($orderIds)) {
            return;
        }

        $query = DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->whereIn('transaction_details.transaction_id', $orderIds);

        if (!$includeCancelled) {
            $query->where('transaction_details.is_cancelled', false);
        }

        $details = $query
            ->select(
                'transaction_details.*',
                DB::raw('COALESCE(transaction_details.package_name_snapshot, packages.name) as package_name'),
                DB::raw('COALESCE(transaction_details.unit_name_snapshot, units.name) as unit_name')
            )
            ->get()
            ->groupBy('transaction_id');

        $orders->through(function ($o) use ($details) {
            $o->items = $details->get($o->id, collect())->values();
            return $o;
        });
    }

    private function getTransactionDetails(int $trxId)
    {
        return DB::table('transaction_details')
            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
            ->leftJoin('units', 'packages.unit_id', '=', 'units.id')
            ->where('transaction_details.transaction_id', $trxId)
            ->select(
                'transaction_details.*',
                DB::raw('COALESCE(transaction_details.package_name_snapshot, packages.name) as package_name'),
                DB::raw('COALESCE(transaction_details.unit_name_snapshot, units.name) as unit_name')
            )
            ->get();
    }

    private function getTransactionPayments(int $trxId)
    {
        return DB::table('transaction_payments')
            ->leftJoin('users', 'transaction_payments.cashier_id', '=', 'users.id')
            ->leftJoin('payment_methods', 'transaction_payments.payment_method_id', '=', 'payment_methods.id')
            ->where('transaction_payments.transaction_id', $trxId)
            ->select('transaction_payments.*', 'users.name as cashier_name', 'payment_methods.name as payment_method_name')
            ->orderBy('transaction_payments.paid_at', 'asc')
            ->get();
    }

    private function getStatusLogs(int $trxId)
    {
        return DB::table('order_status_logs')
            ->leftJoin('users', 'order_status_logs.user_id', '=', 'users.id')
            ->where('order_status_logs.transaction_id', $trxId)
            ->select('order_status_logs.*', 'users.name as operator_name')
            ->orderBy('order_status_logs.created_at', 'asc')
            ->get();
    }
}
