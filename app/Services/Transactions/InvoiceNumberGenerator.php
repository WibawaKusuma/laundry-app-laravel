<?php

namespace App\Services\Transactions;

use App\Models\Transaction;
use Illuminate\Support\Carbon;

class InvoiceNumberGenerator
{
    public function generate(Carbon $receivedAt): string
    {
        $prefix = 'INV-'.$receivedAt->format('Ymd').'-';

        $lastInvoice = Transaction::query()
            ->where('invoice_code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('invoice_code')
            ->value('invoice_code');

        $nextNumber = 1;

        if (is_string($lastInvoice)) {
            $lastNumber = (int) substr($lastInvoice, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
