<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Http\Requests\Payments\MarkTransactionPaidRequest;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class TransactionPaymentController extends Controller
{
    public function store(MarkTransactionPaidRequest $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->status === TransactionStatus::Dibatalkan) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'Transaksi yang dibatalkan tidak bisa dilunasi.',
            ]);
        }

        $transaction->update([
            'payment_method_id' => $request->integer('payment_method_id'),
            'payment_status' => PaymentStatus::SudahDibayar,
            'paid_at' => now(),
        ]);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Pembayaran transaksi berhasil ditandai lunas.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        if ($transaction->status === TransactionStatus::Diambil) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'Pembayaran transaksi yang sudah diambil tidak bisa dikembalikan.',
            ]);
        }

        $transaction->update([
            'payment_status' => PaymentStatus::BelumDibayar,
            'paid_at' => null,
        ]);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Pembayaran transaksi dikembalikan ke belum dibayar.');
    }
}
