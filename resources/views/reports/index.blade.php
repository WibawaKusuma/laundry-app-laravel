<x-layouts.app title="Laporan" subtitle="Ringkasan transaksi dan keuangan berdasarkan periode">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Laporan Periode</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Ringkasan awal untuk memantau omzet, piutang, dan pengeluaran.</p>
            </div>
            <form method="GET" action="{{ route('reports.index') }}" class="grid gap-3 sm:grid-cols-[10rem_10rem_auto]">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Tampilkan</button>
            </form>
        </div>
    </section>

    <section class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($summary as $item)
            <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-slate-500">{{ $item['label'] }}</p>
                <p class="mt-3 text-2xl font-semibold text-slate-950">{{ $item['value'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-5 grid gap-4 xl:grid-cols-[20rem_1fr]">
        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-950">Status transaksi</h3>
            <div class="mt-4 space-y-3">
                @foreach ($statusBreakdown as $status)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-sm text-slate-600">{{ $status['label'] }}</span>
                        <span class="text-sm font-semibold text-slate-950">{{ $status['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-950">Transaksi terbaru dalam periode</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($latestTransactions as $transaction)
                    <a href="{{ route('transactions.show', $transaction) }}" class="grid gap-2 px-5 py-4 transition hover:bg-slate-50 md:grid-cols-[1fr_12rem_10rem] md:items-center">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $transaction->invoice_code }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $transaction->customer?->name ?: 'Walk-in' }} / {{ $transaction->received_at->format('d M Y H:i') }}</p>
                        </div>
                        <p class="text-sm text-slate-600">{{ Str::headline($transaction->status->value) }}</p>
                        <p class="text-sm font-semibold text-slate-950">Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</p>
                    </a>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-500">Belum ada transaksi pada periode ini.</p>
                @endforelse
            </div>
        </article>
    </section>
</x-layouts.app>
