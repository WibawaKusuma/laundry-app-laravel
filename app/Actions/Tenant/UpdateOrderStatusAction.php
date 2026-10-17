<?php

namespace App\Actions\Tenant;

use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;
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
        'batal',
    ];

    public function __construct(
        protected BenefitCalculatorService $calculator,
        protected PointLedgerService $pointLedger,
        protected ReceiptBuilderService $receiptBuilder
    ) {}

    public function execute(
        int $transactionId,
        string $newStatus,
        ?int $userId = null
    ): array {
        $newStatus = strtolower(trim($newStatus));
        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            throw new DomainException("Status laundry '{$newStatus}' tidak valid!");
        }

        return DB::transaction(function () use ($transactionId, $newStatus, $userId) {
            $trx = DB::table('transactions')
                ->where('id', $transactionId)
                ->lockForUpdate()
                ->first();

            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException("Transaksi yang sudah dibatalkan tidak dapat diubah statusnya!");
            }

            if ($trx->status === 'selesai' && $newStatus !== 'selesai') {
                throw new DomainException("Transaksi yang sudah diambil pelanggan tidak dapat dikembalikan ke status pengerjaan!");
            }

            $now = now();
            $dataUpdate = [
                'status' => $newStatus,
                'updated_at' => $now,
            ];

            // 1. Status Selesai (Diambil oleh Pelanggan)
            if ($newStatus === 'selesai') {
                if ($trx->payment_status !== 'lunas') {
                    throw new DomainException("Laundry belum lunas! Mohon selesaikan pembayaran tagihan Rp " . number_format((float) $trx->grand_total, 0, ',', '.') . " terlebih dahulu sebelum menyerahkan cucian.");
                }

                $dataUpdate['pickup_date'] = $now;
                if (empty($trx->completion_date)) {
                    $dataUpdate['completion_date'] = $now;
                }

                // Award member point if eligible and not already earned
                if ($trx->customer_id && ($trx->customer_type ?? 'umum') !== 'mitra') {
                    $alreadyEarned = DB::table('point_ledger')
                        ->where('transaction_id', $trx->id)
                        ->where('type', 'earn')
                        ->exists();

                    if (!$alreadyEarned) {
                        $details = DB::table('transaction_details')
                            ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
                            ->where('transaction_details.transaction_id', $trx->id)
                            ->where('transaction_details.is_cancelled', false)
                            ->select('packages.name')
                            ->get();

                        $canEarn = false;
                        foreach ($details as $d) {
                            if ($this->calculator->isPointEarningItem(['name' => $d->name])) {
                                $canEarn = true;
                                break;
                            }
                        }

                        if ($canEarn) {
                            $this->pointLedger->earnPointForOrder(
                                $trx->customer_id,
                                $trx->id,
                                1,
                                $userId
                            );
                        }
                    }
                }
            } elseif ($newStatus === 'siap_ambil') {
                // 2. Status Siap Ambil (Selesai dipacking, menunggu diambil)
                if (empty($trx->completion_date)) {
                    $dataUpdate['completion_date'] = $now;
                }
                $dataUpdate['pickup_date'] = null;
            } elseif (in_array($newStatus, ['antrian', 'cuci', 'kering', 'setrika'], true)) {
                // 3. Status Pengerjaan Aktif (Reset jika sebelumnya siap_ambil)
                $dataUpdate['completion_date'] = null;
                $dataUpdate['pickup_date'] = null;
            }

            DB::table('transactions')->where('id', $transactionId)->update($dataUpdate);

            // Fetch refreshed transaction with relations
            $updatedTrx = DB::table('transactions')
                ->leftJoin('customers', 'transactions.customer_id', '=', 'customers.id')
                ->where('transactions.id', $transactionId)
                ->select(
                    'transactions.*',
                    'customers.name as customer_name',
                    'customers.phone as customer_phone'
                )
                ->first();

            $configs = DB::table('configs')->pluck('value', 'key')->toArray();

            $readyWaUrl = null;
            if ($newStatus === 'siap_ambil') {
                $readyWaUrl = $this->receiptBuilder->buildOrderReadyWhatsAppUrl($updatedTrx, $configs);
            }

            return [
                'success' => true,
                'transaction' => $updatedTrx,
                'status' => $newStatus,
                'ready_wa_url' => $readyWaUrl,
                'message' => "Status transaksi {$updatedTrx->invoice_code} berhasil diperbarui menjadi " . strtoupper($newStatus),
            ];
        });
    }
}
