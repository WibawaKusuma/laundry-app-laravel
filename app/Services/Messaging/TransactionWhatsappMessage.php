<?php

namespace App\Services\Messaging;

use App\Models\Transaction;
use Illuminate\Support\Str;

class TransactionWhatsappMessage
{
    public function urlFor(Transaction $transaction): ?string
    {
        $transaction->loadMissing(['customer', 'billingSnapshot']);
        $phone = $transaction->customer?->normalized_phone;

        if (! is_string($phone) || $phone === '') {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($this->messageFor($transaction));
    }

    public function messageFor(Transaction $transaction): string
    {
        $transaction->loadMissing(['customer', 'billingSnapshot']);

        $lines = [
            'Halo '.$transaction->customer?->name.',',
            '',
            'Informasi laundry Anda:',
            'Invoice: '.$transaction->invoice_code,
            'Status: '.Str::headline($transaction->status->value),
            'Total: Rp '.number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.'),
            'Pembayaran: '.Str::headline($transaction->payment_status->value),
        ];

        if ($transaction->deadline_at !== null) {
            $lines[] = 'Estimasi selesai: '.$transaction->deadline_at->format('d/m/Y H:i');
        }

        $lines[] = '';
        $lines[] = 'Terima kasih, IS Laundry.';

        return implode("\n", $lines);
    }
}
