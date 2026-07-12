<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Messaging\TransactionWhatsappMessage;
use Illuminate\Http\RedirectResponse;

class TransactionWhatsappController extends Controller
{
    public function __invoke(Transaction $transaction, TransactionWhatsappMessage $message): RedirectResponse
    {
        $url = $message->urlFor($transaction);

        if ($url === null) {
            return redirect()
                ->route('transactions.show', $transaction)
                ->withErrors(['whatsapp' => 'Nomor WhatsApp pelanggan belum tersedia.']);
        }

        return redirect()->away($url);
    }
}
