<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionStatuses\AdvanceTransactionStatusRequest;
use App\Http\Requests\TransactionStatuses\CancelTransactionRequest;
use App\Models\Transaction;
use App\Services\Transactions\TransactionStatusWorkflow;
use Illuminate\Http\RedirectResponse;

class TransactionStatusController extends Controller
{
    public function update(
        AdvanceTransactionStatusRequest $request,
        Transaction $transaction,
        TransactionStatusWorkflow $workflow,
    ): RedirectResponse {
        $workflow->advance($transaction, $request->targetStatus());

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Status transaksi berhasil diperbarui.');
    }

    public function destroy(
        CancelTransactionRequest $request,
        Transaction $transaction,
        TransactionStatusWorkflow $workflow,
    ): RedirectResponse {
        $workflow->cancel(
            transaction: $transaction,
            cancelledBy: $request->user()->id,
            reason: (string) $request->validated('cancel_reason'),
        );

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Transaksi berhasil dibatalkan.');
    }
}
