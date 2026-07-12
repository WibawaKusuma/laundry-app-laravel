<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $transaction->invoice_code }} - {{ config('app.name') }}</title>
    <style>
        @font-face {
            font-family: "Poppins";
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url("{{ Vite::asset('resources/fonts/poppins/Poppins-Regular.woff2') }}") format("woff2");
        }

        @font-face {
            font-family: "Poppins";
            font-style: normal;
            font-weight: 600;
            font-display: swap;
            src: url("{{ Vite::asset('resources/fonts/poppins/Poppins-SemiBold.woff2') }}") format("woff2");
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f8fafc;
            color: #0f172a;
            font-family: "Poppins", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 13px;
        }
        .page {
            width: 80mm;
            min-height: 100vh;
            margin: 0 auto;
            background: white;
            padding: 16px;
        }
        .center { text-align: center; }
        .muted { color: #64748b; }
        .title { font-size: 18px; font-weight: 800; margin: 0; }
        .subtitle { margin: 4px 0 0; line-height: 1.45; }
        .divider { border-top: 1px dashed #94a3b8; margin: 12px 0; }
        .row { display: flex; justify-content: space-between; gap: 12px; margin: 4px 0; }
        .row span:last-child { text-align: right; }
        .item { margin-bottom: 10px; }
        .item-name { font-weight: 700; }
        .total { font-size: 16px; font-weight: 800; }
        .actions { width: 80mm; margin: 12px auto; display: flex; gap: 8px; }
        .actions a, .actions button {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: white;
            color: #0f172a;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            padding: 10px;
            text-align: center;
            text-decoration: none;
        }
        @media print {
            body { background: white; }
            .page { width: 100%; min-height: auto; margin: 0; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="page">
        <header class="center">
            <h1 class="title">IS Laundry</h1>
            <p class="subtitle muted">Darmasaba<br>Nota Laundry</p>
        </header>

        <div class="divider"></div>

        <section>
            <div class="row"><span>Invoice</span><span>{{ $transaction->invoice_code }}</span></div>
            <div class="row"><span>Masuk</span><span>{{ $transaction->received_at->format('d/m/Y H:i') }}</span></div>
            <div class="row"><span>Deadline</span><span>{{ $transaction->deadline_at?->format('d/m/Y H:i') ?: '-' }}</span></div>
            <div class="row"><span>Pelanggan</span><span>{{ $transaction->customer?->name ?: 'Walk-in' }}</span></div>
            <div class="row"><span>Kasir</span><span>{{ $transaction->user?->name ?: '-' }}</span></div>
        </section>

        <div class="divider"></div>

        <section>
            @foreach ($transaction->items as $item)
                <div class="item">
                    <div class="item-name">{{ $item->package_name }}</div>
                    <div class="row muted">
                        <span>{{ number_format((float) $item->qty, 3, ',', '.') }} {{ $item->unit_code }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ($item->customer_notes)
                        <div class="muted">{{ $item->customer_notes }}</div>
                    @endif
                </div>
            @endforeach
        </section>

        <div class="divider"></div>

        <section>
            <div class="row"><span>Subtotal</span><span>Rp {{ number_format($transaction->billingSnapshot?->subtotal_normal ?? 0, 0, ',', '.') }}</span></div>
            <div class="row"><span>Diskon</span><span>Rp {{ number_format($transaction->billingSnapshot?->discount_total ?? 0, 0, ',', '.') }}</span></div>
            <div class="row total"><span>Total</span><span>Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</span></div>
            <div class="row"><span>Status bayar</span><span>{{ Str::headline($transaction->payment_status->value) }}</span></div>
        </section>

        @if ($transaction->appliedPromotions->isNotEmpty())
            <div class="divider"></div>
            <section>
                @foreach ($transaction->appliedPromotions as $promotion)
                    <div class="row muted">
                        <span>{{ $promotion->label }}</span>
                        <span>-Rp {{ number_format($promotion->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        <div class="divider"></div>

        <footer class="center muted">
            <p>Terima kasih.</p>
            <p>Simpan nota ini untuk pengambilan laundry.</p>
        </footer>
    </main>

    <div class="actions">
        <a href="{{ route('transactions.show', $transaction) }}">Kembali</a>
        <button type="button" onclick="window.print()">Print</button>
    </div>
</body>
</html>
