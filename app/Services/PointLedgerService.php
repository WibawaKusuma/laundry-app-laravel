<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

class PointLedgerService
{
    /**
     * Mutasi ganda tambah poin member (SUM(delta) == customers.poin_member).
     */
    public function earn(int $branchId, int $customerId, ?int $transactionId, int $points, ?int $userId, string $description): int
    {
        if ($points <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($branchId, $customerId, $transactionId, $points, $userId, $description) {
            $customer = DB::table('customers')->where('id', $customerId)->lockForUpdate()->first();
            if (!$customer) {
                throw new DomainException('Pelanggan tidak ditemukan.');
            }

            $newBalance = (int) ($customer->poin_member ?? 0) + $points;
            DB::table('customers')->where('id', $customerId)->update(['poin_member' => $newBalance, 'updated_at' => now()]);

            DB::table('poin_member_log')->insert([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'transaction_id' => $transactionId,
                'user_id' => $userId,
                'delta' => $points,
                'balance_after' => $newBalance,
                'type' => 'earn',
                'description' => $description,
                'created_at' => now(),
            ]);

            return $newBalance;
        });
    }

    /**
     * Mutasi ganda tukar/potong poin member.
     */
    public function redeem(int $branchId, int $customerId, ?int $transactionId, int $points, ?int $userId, string $description): int
    {
        if ($points <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($branchId, $customerId, $transactionId, $points, $userId, $description) {
            $customer = DB::table('customers')->where('id', $customerId)->lockForUpdate()->first();
            if (!$customer) {
                throw new DomainException('Pelanggan tidak ditemukan.');
            }

            $current = (int) ($customer->poin_member ?? 0);
            if ($current < $points) {
                throw new DomainException('Saldo poin pelanggan tidak mencukupi.');
            }

            $newBalance = $current - $points;
            DB::table('customers')->where('id', $customerId)->update(['poin_member' => $newBalance, 'updated_at' => now()]);

            DB::table('poin_member_log')->insert([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'transaction_id' => $transactionId,
                'user_id' => $userId,
                'delta' => -$points,
                'balance_after' => $newBalance,
                'type' => 'redeem',
                'description' => $description,
                'created_at' => now(),
            ]);

            return $newBalance;
        });
    }
}
