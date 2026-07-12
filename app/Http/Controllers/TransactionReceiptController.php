<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\View\View;

class TransactionReceiptController extends Controller
{
    public function __invoke(Transaction $transaction): View
    {
        $transaction->load([
            'customer',
            'user',
            'paymentMethod',
            'items',
            'billingSnapshot',
            'appliedPromotions',
        ]);

        return view('transactions.print.receipt', [
            'transaction' => $transaction,
        ]);
    }
}
