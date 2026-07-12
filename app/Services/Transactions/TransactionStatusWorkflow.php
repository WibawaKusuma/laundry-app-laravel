<?php

namespace App\Services\Transactions;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Validation\ValidationException;

class TransactionStatusWorkflow
{
    /**
     * @return array<int, TransactionStatus>
     */
    public function nextStatuses(Transaction $transaction): array
    {
        return match ($transaction->status) {
            TransactionStatus::Baru => [TransactionStatus::Proses],
            TransactionStatus::Proses => [TransactionStatus::Selesai],
            TransactionStatus::Selesai => [TransactionStatus::Diambil],
            TransactionStatus::Diambil, TransactionStatus::Dibatalkan => [],
        };
    }

    public function advance(Transaction $transaction, TransactionStatus $targetStatus): Transaction
    {
        if (! in_array($targetStatus, $this->nextStatuses($transaction), true)) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan status transaksi tidak valid.',
            ]);
        }

        if ($targetStatus === TransactionStatus::Diambil && $transaction->payment_status !== PaymentStatus::SudahDibayar) {
            throw ValidationException::withMessages([
                'status' => 'Transaksi harus lunas sebelum ditandai diambil.',
            ]);
        }

        $attributes = [
            'status' => $targetStatus,
        ];

        if ($targetStatus === TransactionStatus::Selesai) {
            $attributes['completed_at'] = now();
        }

        if ($targetStatus === TransactionStatus::Diambil) {
            $attributes['picked_up_at'] = now();
        }

        $transaction->update($attributes);

        return $transaction->refresh();
    }

    public function cancel(Transaction $transaction, int $cancelledBy, string $reason): Transaction
    {
        if ($transaction->status === TransactionStatus::Dibatalkan) {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Transaksi sudah dibatalkan.',
            ]);
        }

        if ($transaction->status === TransactionStatus::Diambil) {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Transaksi yang sudah diambil tidak bisa dibatalkan.',
            ]);
        }

        $transaction->update([
            'status' => TransactionStatus::Dibatalkan,
            'cancelled_by' => $cancelledBy,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);

        return $transaction->refresh();
    }
}
