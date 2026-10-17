<?php

namespace App\Actions\Tenant;

use App\Services\BenefitCalculatorService;
use App\Services\PointLedgerService;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProcessPaymentAction
{
    public function __construct(
        protected BenefitCalculatorService $calculator,
        protected PointLedgerService $pointLedger
    ) {}

    public function execute(
        int $transactionId,
        int $paymentMethodId,
        float $amountPaid,
        ?int $cashierId = null
    ): array {
        return DB::transaction(function () use ($transactionId, $paymentMethodId, $amountPaid, $cashierId) {
            $trx = DB::table('transactions')->where('id', $transactionId)->lockForUpdate()->first();
            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException("Transaksi #{$transactionId} sudah dibatalkan!");
            }

            if ($trx->payment_status === 'lunas') {
                throw new DomainException("Transaksi #{$transactionId} sudah berstatus LUNAS!");
            }

            $grandTotal = (float) $trx->grand_total;
            if ($paymentMethodId === 1 && $amountPaid < $grandTotal) {
                throw new DomainException("Uang pembayaran kurang! (Total: Rp " . number_format($grandTotal, 0, ',', '.') . ")");
            }

            $change = max(0, $amountPaid - $grandTotal);
            $now = now();

            DB::table('transactions')->where('id', $transactionId)->update([
                'payment_status' => 'lunas',
                'payment_date' => $now,
                'payment_method_id' => $paymentMethodId,
                'updated_at' => $now,
            ]);

            // If order is completed and customer is eligible, award member point
            if ($trx->status === 'selesai' && $trx->customer_id && ($trx->customer_type ?? 'umum') !== 'mitra') {
                $details = DB::table('transaction_details')
                    ->leftJoin('packages', 'transaction_details.package_id', '=', 'packages.id')
                    ->where('transaction_details.transaction_id', $transactionId)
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
                    $this->pointLedger->earnPointForOrder($trx->customer_id, $trx->id, 1, $cashierId);
                }
            }

            $updatedTrx = DB::table('transactions')->where('id', $transactionId)->first();
            return [
                'transaction' => $updatedTrx,
                'amount_paid' => $amountPaid,
                'change' => $change,
            ];
        });
    }
}