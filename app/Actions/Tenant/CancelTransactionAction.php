<?php

namespace App\Actions\Tenant;

use App\Services\PointLedgerService;
use DomainException;
use Illuminate\Support\Facades\DB;

class CancelTransactionAction
{
    public function __construct(
        protected PointLedgerService $pointLedger
    ) {}

    public function execute(
        int $transactionId,
        string $reason,
        ?int $cancelledBy = null
    ): array {
        if (empty(trim($reason))) {
            throw new DomainException('Alasan pembatalan transaksi wajib diisi!');
        }

        return DB::transaction(function () use ($transactionId, $reason, $cancelledBy) {
            $trx = DB::table('transactions')->where('id', $transactionId)->lockForUpdate()->first();
            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException("Transaksi #{$transactionId} sudah dibatalkan sebelumnya!");
            }

            $now = now();

            // 1. Update Transaction status to 'batal'
            DB::table('transactions')->where('id', $transactionId)->update([
                'status' => 'batal',
                'cancel_reason' => trim($reason),
                'cancelled_at' => $now,
                'cancelled_by' => $cancelledBy,
                'updated_at' => $now,
            ]);

            // 2. Mark details as cancelled
            DB::table('transaction_details')->where('transaction_id', $transactionId)->update([
                'is_cancelled' => true,
                'updated_at' => $now,
            ]);

            // 3. Rollback any points redeemed or earned
            $this->pointLedger->revertTransactionPoints(
                $transactionId,
                $reason,
                $cancelledBy
            );

            $cancelledTrx = DB::table('transactions')->where('id', $transactionId)->first();
            return [
                'success' => true,
                'transaction' => $cancelledTrx,
                'message' => "Transaksi {$cancelledTrx->invoice_code} berhasil dibatalkan.",
            ];
        });
    }
}