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
        float $amountTendered,
        ?int $cashierId = null
    ): array {
        return DB::transaction(function () use ($transactionId, $paymentMethodId, $amountTendered, $cashierId) {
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
            $previouslyPaid = (float) $trx->paid_amount;
            $remaining = (float) ($trx->remaining_balance > 0 ? $trx->remaining_balance : max(0, $grandTotal - $previouslyPaid));

            if ($paymentMethodId === 1 && $amountTendered < $remaining) {
                throw new DomainException("Uang pembayaran kurang! (Sisa tagihan yang harus dibayar: Rp " . number_format($remaining, 0, ',', '.') . ")");
            }

            $change = max(0, $amountTendered - $remaining);
            $settledAmount = min($amountTendered, $remaining);
            $newPaidAmount = $previouslyPaid + $settledAmount;
            $newRemaining = max(0, $grandTotal - $newPaidAmount);
            $newPaymentStatus = $newRemaining <= 0 ? 'lunas' : 'dp';
            $now = now();

            // 1. Update Transaction record
            DB::table('transactions')->where('id', $transactionId)->update([
                'payment_status' => $newPaymentStatus,
                'paid_amount' => $newPaidAmount,
                'remaining_balance' => $newRemaining,
                'change_amount' => $change,
                'payment_date' => $newPaymentStatus === 'lunas' ? $now : $trx->payment_date,
                'payment_method_id' => $paymentMethodId,
                'updated_at' => $now,
            ]);

            // 2. Resolve active cash shift for cashier
            $branchId = $trx->branch_id ?? 1;
            $activeShift = DB::table('cash_shifts')
                ->where('user_id', $cashierId)
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->first();

            // 3. Record in transaction_payments audit ledger
            DB::table('transaction_payments')->insert([
                'transaction_id' => $transactionId,
                'branch_id' => $branchId,
                'cash_shift_id' => $activeShift?->id,
                'cashier_id' => $cashierId ?? ($trx->cashier_id ?? 1),
                'payment_type' => $newPaymentStatus === 'lunas' ? ($previouslyPaid > 0 ? 'pelunasan' : 'lunas_awal') : 'dp',
                'amount' => $settledAmount,
                'tendered' => $amountTendered,
                'change_due' => $change,
                'payment_method_id' => $paymentMethodId,
                'notes' => $previouslyPaid > 0 ? 'Pelunasan sisa tagihan laundry' : 'Pembayaran laundry',
                'paid_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // 4. Award member points if order is already completed (selesai) & lunas
            if ($newPaymentStatus === 'lunas' && $trx->status === 'selesai' && $trx->customer_id && ($trx->customer_type ?? 'umum') !== 'mitra') {
                $alreadyEarned = DB::table('point_ledger')
                    ->where('transaction_id', $trx->id)
                    ->where('type', 'earn')
                    ->exists();

                if (!$alreadyEarned) {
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
            }

            $updatedTrx = DB::table('transactions')->where('id', $transactionId)->first();
            return [
                'transaction' => $updatedTrx,
                'payment_status' => $newPaymentStatus,
                'amount_paid' => $amountTendered,
                'change' => $change,
                'remaining' => $newRemaining,
                'remaining_balance' => $newRemaining,
            ];
        });
    }
}