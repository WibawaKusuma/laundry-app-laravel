<?php

namespace App\Actions\Tenant;

use App\Services\ReceiptBuilderService;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateOrderStatusAction
{
    public const ALLOWED_STATUSES = [
        'antrian',
        'cuci',
        'kering',
        'setrika',
        'siap_ambil',
        'selesai',
    ];

    public function __construct(
        protected ReceiptBuilderService $receiptBuilder
    ) {}

    public function execute(
        int $transactionId,
        string $newStatus,
        ?int $userId = null,
        ?string $rackLocation = null,
        ?string $notes = null,
        ?int $branchId = null
    ): array {
        $newStatus = strtolower(trim($newStatus));
        if ($newStatus === 'batal') {
            throw new DomainException('Pembatalan order harus dilakukan melalui menu Batalkan Transaksi agar pembayaran & audit tercatat.');
        }
        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            throw new DomainException("Status laundry '{$newStatus}' tidak valid!");
        }

        return DB::transaction(function () use ($transactionId, $newStatus, $userId, $rackLocation, $notes, $branchId) {
            $trx = DB::table('transactions')
                ->where('id', $transactionId)
                ->lockForUpdate()
                ->first();

            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($branchId !== null && (int) $trx->branch_id !== $branchId) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan pada cabang aktif!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException('Transaksi yang sudah dibatalkan tidak dapat diubah statusnya!');
            }

            if ($trx->status === 'selesai' && $newStatus !== 'selesai') {
                throw new DomainException('Transaksi yang sudah diambil pelanggan tidak dapat dikembalikan ke status pengerjaan!');
            }

            $now = now();
            $dataUpdate = [
                'status' => $newStatus,
                'updated_at' => $now,
            ];

            if ($rackLocation !== null) {
                $dataUpdate['rack_location'] = trim($rackLocation) ?: null;
            }

            if ($newStatus === 'selesai') {
                if ($trx->payment_status !== 'lunas') {
                    $unpaid = (float) ($trx->remaining_balance > 0 ? $trx->remaining_balance : $trx->grand_total);
                    throw new DomainException('Laundry belum lunas! Mohon selesaikan sisa tagihan Rp ' . number_format($unpaid, 0, ',', '.') . ' terlebih dahulu sebelum menyerahkan pakaian ke pelanggan.');
                }

                $dataUpdate['pickup_date'] = $now;
                if (empty($trx->completion_date)) {
                    $dataUpdate['completion_date'] = $now;
                }
            } elseif ($newStatus === 'siap_ambil') {
                if (empty($trx->completion_date)) {
                    $dataUpdate['completion_date'] = $now;
                }
                $dataUpdate['pickup_date'] = null;
            } elseif (in_array($newStatus, ['antrian', 'cuci', 'kering', 'setrika'], true)) {
                $dataUpdate['pickup_date'] = null;
            }

            DB::table('transactions')->where('id', $transactionId)->update($dataUpdate);

            DB::table('order_status_logs')->insert([
                'transaction_id' => $transactionId,
                'from_status' => $trx->status,
                'to_status' => $newStatus,
                'rack_location' => $dataUpdate['rack_location'] ?? $trx->rack_location,
                'notes' => $notes ? trim($notes) : null,
                'user_id' => $userId,
                'created_at' => $now,
            ]);

            $updatedTrx = DB::table('transactions')
                ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
                ->where('transactions.id', $transactionId)
                ->select(
                    'transactions.*',
                    DB::raw('COALESCE(transactions.customer_name_snapshot, customers.name) as customer_name'),
                    DB::raw('COALESCE(transactions.customer_phone_snapshot, customers.phone) as customer_phone')
                )
                ->first();

            $configs = DB::table('configs')->pluck('value', 'key')->toArray();
            $readyWaUrl = null;
            if ($newStatus === 'siap_ambil') {
                $readyWaUrl = $this->receiptBuilder->buildOrderReadyWhatsAppUrl($updatedTrx, $configs);
            }

            return [
                'transaction' => $updatedTrx,
                'status' => $newStatus,
                'ready_wa_url' => $readyWaUrl,
                'message' => "Status order {$updatedTrx->invoice_code} diperbarui menjadi " . strtoupper(str_replace('_', ' ', $newStatus)),
            ];
        });
    }
}
