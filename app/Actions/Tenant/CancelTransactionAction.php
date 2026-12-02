<?php

namespace App\Actions\Tenant;

use DomainException;
use Illuminate\Support\Facades\DB;

class CancelTransactionAction
{
    public function execute(
        int $transactionId,
        string $reason,
        ?int $cancelledBy = null,
        ?int $branchId = null
    ): array {
        if (empty(trim($reason))) {
            throw new DomainException('Alasan pembatalan transaksi wajib diisi!');
        }

        return DB::transaction(function () use ($transactionId, $reason, $cancelledBy, $branchId) {
            $trx = DB::table('transactions')->where('id', $transactionId)->lockForUpdate()->first();
            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($branchId !== null && (int) $trx->branch_id !== $branchId) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan pada cabang aktif!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException("Transaksi #{$transactionId} sudah dibatalkan sebelumnya!");
            }

            $now = now();
            $cleanReason = trim($reason);

            // 1. Update Transaction status to 'batal'
            DB::table('transactions')->where('id', $transactionId)->update([
                'status' => 'batal',
                'cancel_reason' => $cleanReason,
                'cancelled_at' => $now,
                'cancelled_by' => $cancelledBy,
                'updated_at' => $now,
            ]);

            // 2. Mark details as cancelled
            DB::table('transaction_details')->where('transaction_id', $transactionId)->update([
                'is_cancelled' => true,
                'updated_at' => $now,
            ]);

            // 3. Void all payment ledger rows (preserves audit trail, excludes from Shift & Reports)
            DB::table('transaction_payments')
                ->where('transaction_id', $transactionId)
                ->where('is_void', false)
                ->update([
                    'is_void' => true,
                    'voided_at' => $now,
                    'void_reason' => "Transaksi dibatalkan: {$cleanReason}",
                    'updated_at' => $now,
                ]);

            // 4. Record audit status timeline
            DB::table('order_status_logs')->insert([
                'transaction_id' => $transactionId,
                'from_status' => $trx->status,
                'to_status' => 'batal',
                'rack_location' => $trx->rack_location,
                'notes' => "Dibatalkan: {$cleanReason}",
                'user_id' => $cancelledBy,
                'created_at' => $now,
            ]);

            $cancelledTrx = DB::table('transactions')->where('id', $transactionId)->first();
            return [
                'success' => true,
                'transaction' => $cancelledTrx,
                'message' => "Transaksi {$cancelledTrx->invoice_code} berhasil dibatalkan.",
            ];
        });
    }
}
