<?php

namespace App\Actions\Tenant;

use App\Models\PaymentMethod;
use App\Services\CashShiftService;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProcessPaymentAction
{
    public function execute(
        int $transactionId,
        int $paymentMethodId,
        float $amountTendered,
        ?int $cashierId = null,
        ?int $branchId = null,
        ?string $idempotencyKey = null,
        bool $completeOrder = false
    ): array {
        $cleanKey = $idempotencyKey ? substr(trim($idempotencyKey), 0, 64) : null;

        return DB::transaction(function () use ($transactionId, $paymentMethodId, $amountTendered, $cashierId, $branchId, $cleanKey, $completeOrder) {
            if ($cleanKey !== null) {
                $existingPayment = DB::table('transaction_payments')
                    ->where('idempotency_key', $cleanKey)
                    ->where('transaction_id', $transactionId)
                    ->first();

                if ($existingPayment) {
                    $existingTrx = DB::table('transactions')->where('id', $transactionId)->first();
                    return [
                        'transaction' => $existingTrx,
                        'payment_status' => $existingTrx->payment_status,
                        'change' => (float) $existingPayment->change_due,
                        'order_completed' => $existingTrx->status === 'selesai',
                    ];
                }
            }

            $trx = DB::table('transactions')->where('id', $transactionId)->lockForUpdate()->first();
            if (!$trx) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan!");
            }

            if ($branchId !== null && (int) $trx->branch_id !== $branchId) {
                throw new DomainException("Transaksi #{$transactionId} tidak ditemukan pada cabang aktif!");
            }

            if ($trx->status === 'batal') {
                throw new DomainException("Transaksi #{$transactionId} sudah dibatalkan!");
            }

            if ($trx->payment_status === 'lunas') {
                throw new DomainException("Transaksi #{$transactionId} sudah berstatus LUNAS!");
            }

            $paymentMethod = DB::table('payment_methods')->where('id', $paymentMethodId)->first();
            if (!$paymentMethod) {
                throw new DomainException('Metode pembayaran tidak valid!');
            }

            $grandTotal = (float) $trx->grand_total;
            $previouslyPaid = (float) $trx->paid_amount;
            $remaining = (float) ($trx->remaining_balance > 0 ? $trx->remaining_balance : max(0, $grandTotal - $previouslyPaid));

            $isCashMethod = PaymentMethod::isCashMethod($paymentMethodId);
            if ($isCashMethod && $amountTendered < $remaining) {
                throw new DomainException('Uang pembayaran kurang! (Sisa tagihan yang harus dibayar: Rp ' . number_format($remaining, 0, ',', '.') . ')');
            }

            $change = max(0, $amountTendered - $remaining);
            $settledAmount = min($amountTendered, $remaining);
            if ($remaining > 0 && $settledAmount <= 0) {
                throw new DomainException('Nominal pembayaran harus lebih dari Rp 0!');
            }
            $newPaidAmount = $previouslyPaid + $settledAmount;
            $newRemaining = max(0, $grandTotal - $newPaidAmount);
            $newPaymentStatus = $newRemaining <= 0 ? 'lunas' : 'dp';
            $now = now();

            $effectiveCashierId = $cashierId ?? $trx->cashier_id;
            $branchId = (int) $trx->branch_id;

            app(CashShiftService::class)->ensureActiveShiftIfRequired($branchId);

            $shouldCompleteOrder = $completeOrder && $newPaymentStatus === 'lunas' && $trx->status !== 'selesai';

            $trxUpdate = [
                'payment_status' => $newPaymentStatus,
                'paid_amount' => $newPaidAmount,
                'remaining_balance' => $newRemaining,
                'change_amount' => $change,
                'payment_date' => $newPaymentStatus === 'lunas' ? $now : $trx->payment_date,
                'payment_method_id' => $paymentMethodId,
                'updated_at' => $now,
            ];

            if ($shouldCompleteOrder) {
                $trxUpdate['status'] = 'selesai';
                $trxUpdate['pickup_date'] = $now;
                if (empty($trx->completion_date)) {
                    $trxUpdate['completion_date'] = $now;
                }
            }

            DB::table('transactions')->where('id', $transactionId)->update($trxUpdate);

            $activeShift = DB::table('cash_shifts')
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$effectiveCashierId])
                ->first();

            // Tagihan Rp 0 (diskon penuh) cukup ditandai lunas, tanpa baris pembayaran.
            if ($settledAmount > 0) {
                DB::table('transaction_payments')->insert([
                    'transaction_id' => $transactionId,
                    'idempotency_key' => $cleanKey,
                    'branch_id' => $branchId,
                    'cash_shift_id' => $activeShift?->id,
                    'cashier_id' => $effectiveCashierId,
                    'payment_type' => $newPaymentStatus === 'lunas' ? ($previouslyPaid > 0 ? 'pelunasan' : 'lunas_awal') : 'dp',
                    'amount' => $settledAmount,
                    'tendered' => $amountTendered,
                    'change_due' => $change,
                    'payment_method_id' => $paymentMethodId,
                    'payment_method_name_snapshot' => $paymentMethod->name,
                    'notes' => $previouslyPaid > 0 ? 'Pelunasan sisa tagihan laundry' : 'Pembayaran laundry',
                    'is_void' => false,
                    'paid_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($shouldCompleteOrder) {
                DB::table('order_status_logs')->insert([
                    'transaction_id' => $transactionId,
                    'from_status' => $trx->status,
                    'to_status' => 'selesai',
                    'rack_location' => $trx->rack_location,
                    'notes' => 'Pelunasan sekaligus penyerahan cucian di kasir',
                    'user_id' => $effectiveCashierId,
                    'created_at' => $now,
                ]);
            }

            $updatedTrx = DB::table('transactions')->where('id', $transactionId)->first();
            return [
                'transaction' => $updatedTrx,
                'payment_status' => $newPaymentStatus,
                'change' => $change,
                'order_completed' => $shouldCompleteOrder,
            ];
        });
    }
}
