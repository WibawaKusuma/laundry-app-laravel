<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

class PointLedgerService
{
    /**
     * Tambah poin member dari transaksi yang selesai (+1 poin).
     */
    public function earnPointForOrder(
        int|object $customer,
        int|object $transaction,
        int $points = 1,
        ?int $userId = null
    ): void {
        $customerId = is_object($customer) ? $customer->id : $customer;
        $transactionId = is_object($transaction) ? $transaction->id : $transaction;

        DB::transaction(function () use ($customerId, $transactionId, $points, $userId) {
            $cust = DB::table('customers')->where('id', $customerId)->lockForUpdate()->first();
            if (!$cust) {
                throw new DomainException("Pelanggan dengan ID {$customerId} tidak ditemukan!");
            }

            $type = $cust->customer_type ?? $cust->type ?? 'umum';
            if ($type === 'mitra') {
                return; // Mitra tidak mendapatkan poin
            }

            $currentBalance = (int) ($cust->member_points ?? 0);
            $newBalance = $currentBalance + $points;

            DB::table('point_ledger')->insert([
                'customer_id' => $customerId,
                'transaction_id' => $transactionId,
                'type' => 'earn',
                'delta' => $points,
                'balance_after' => $newBalance,
                'description' => "Poin reward dari nota #{$transactionId}",
                'created_by' => $userId,
                'created_at' => now(),
            ]);

            DB::table('customers')->where('id', $customerId)->update([
                'member_points' => $newBalance,
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Potong poin untuk klaim Reward Member (misal: -8 poin).
     */
    public function redeemPointsForReward(
        int|object $customer,
        int|object $transaction,
        int $pointsToRedeem = 8,
        ?int $userId = null
    ): void {
        $customerId = is_object($customer) ? $customer->id : $customer;
        $transactionId = is_object($transaction) ? $transaction->id : $transaction;

        DB::transaction(function () use ($customerId, $transactionId, $pointsToRedeem, $userId) {
            $cust = DB::table('customers')->where('id', $customerId)->lockForUpdate()->first();
            if (!$cust) {
                throw new DomainException("Pelanggan dengan ID {$customerId} tidak ditemukan!");
            }

            $currentBalance = (int) ($cust->member_points ?? 0);
            if ($currentBalance < $pointsToRedeem) {
                throw new DomainException("Poin pelanggan tidak mencukupi untuk klaim reward! (Tersedia: {$currentBalance}, Butuh: {$pointsToRedeem})");
            }

            $newBalance = $currentBalance - $pointsToRedeem;

            DB::table('point_ledger')->insert([
                'customer_id' => $customerId,
                'transaction_id' => $transactionId,
                'type' => 'redeem',
                'delta' => -$pointsToRedeem,
                'balance_after' => $newBalance,
                'description' => "Klaim Reward Member pada nota #{$transactionId}",
                'created_by' => $userId,
                'created_at' => now(),
            ]);

            DB::table('customers')->where('id', $customerId)->update([
                'member_points' => $newBalance,
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Membatalkan transaksi dan mengembalikan seluruh mutasi poin pada nota terkait.
     */
    public function revertTransactionPoints(
        int|object $transaction,
        string $reason = 'Pembatalan Transaksi',
        ?int $userId = null
    ): void {
        $transactionId = is_object($transaction) ? $transaction->id : $transaction;

        DB::transaction(function () use ($transactionId, $reason, $userId) {
            $entries = DB::table('point_ledger')
                ->where('transaction_id', $transactionId)
                ->whereIn('type', ['earn', 'redeem'])
                ->get();

            if ($entries->isEmpty()) {
                return;
            }

            foreach ($entries as $entry) {
                $customerId = $entry->customer_id;
                $cust = DB::table('customers')->where('id', $customerId)->lockForUpdate()->first();
                if (!$cust) continue;

                $currentBalance = (int) ($cust->member_points ?? 0);
                $revertDelta = -($entry->delta);
                $newBalance = max(0, $currentBalance + $revertDelta);

                DB::table('point_ledger')->insert([
                    'customer_id' => $customerId,
                    'transaction_id' => $transactionId,
                    'type' => 'revert',
                    'delta' => $revertDelta,
                    'balance_after' => $newBalance,
                    'description' => "Rollback mutasi poin: {$reason} (Ref Ledger #{$entry->id})",
                    'created_by' => $userId,
                    'created_at' => now(),
                ]);

                DB::table('customers')->where('id', $customerId)->update([
                    'member_points' => $newBalance,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    /**
     * Audit saldo poin pelanggan terhadap buku besar (SUM(delta) == member_points).
     */
    public function auditCustomerBalance(int $customerId): array
    {
        $cust = DB::table('customers')->where('id', $customerId)->first();
        if (!$cust) {
            return ['is_consistent' => false, 'ledger_sum' => 0, 'customer_balance' => 0];
        }

        $ledgerSum = (int) DB::table('point_ledger')->where('customer_id', $customerId)->sum('delta');
        $customerBalance = (int) ($cust->member_points ?? 0);

        return [
            'is_consistent' => ($ledgerSum === $customerBalance),
            'ledger_sum' => $ledgerSum,
            'customer_balance' => $customerBalance,
        ];
    }

    /**
     * Rekonsiliasi saldo buku besar agar SUM(delta) sinkron dengan saldo pelanggan.
     */
    public function reconcileCustomerBalance(int $customerId, ?int $userId = null): void
    {
        $audit = $this->auditCustomerBalance($customerId);
        if ($audit['is_consistent']) {
            return;
        }

        DB::transaction(function () use ($customerId, $audit, $userId) {
            // Delta penyesuaian yang dibutuhkan agar ledger_sum == customer_balance
            $adjustmentDelta = $audit['customer_balance'] - $audit['ledger_sum'];

            DB::table('point_ledger')->insert([
                'customer_id' => $customerId,
                'transaction_id' => null,
                'type' => 'adjustment',
                'delta' => $adjustmentDelta,
                'balance_after' => $audit['customer_balance'],
                'description' => 'Rekonsiliasi otomatis penyesuaian saldo buku besar',
                'created_by' => $userId,
                'created_at' => now(),
            ]);
        });
    }
}