<x-layouts.app title="Dashboard" subtitle="Ringkasan operasional, keuangan, pelanggan, paket, dan promo">
    @php
        $toneClasses = [
            'blue' => 'border-blue-200 bg-blue-50 text-blue-900',
            'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'amber' => 'border-amber-200 bg-amber-50 text-amber-900',
            'rose' => 'border-rose-200 bg-rose-50 text-rose-900',
            'neutral' => 'border-slate-200 bg-white text-slate-900',
        ];

        $buttonClasses = [
            'blue' => 'border-blue-700 bg-blue-700 text-white hover:bg-blue-800',
            'neutral' => 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
        ];
    @endphp

    <section class="grid gap-4 xl:grid-cols-[1fr_18rem]">
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">{{ $dateLabels['today'] }}</p>
                    <h2 class="mt-3 text-2xl font-semibold tracking-normal text-slate-950 sm:text-3xl">Kontrol harian IS Laundry</h2>
                    <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-600">Pantau order aktif, pembayaran, deadline, promo, pelanggan, paket, dan pengeluaran dari satu layar.</p>
                </div>
                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-1">
                    @foreach ($quickLinks as $link)
                        @if ($link['href'])
                            <a href="{{ $link['href'] }}" class="inline-flex items-center justify-center rounded-lg border px-4 py-2.5 text-sm font-semibold transition {{ $buttonClasses[$link['tone']] }}">
                                {{ $link['label'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Login</p>
            <div class="mt-3 rounded-lg bg-slate-50 p-3">
                <p class="truncate text-sm font-semibold text-slate-950">{{ auth()->user()->name }}</p>
                <p class="mt-1 text-xs uppercase text-slate-500">{{ auth()->user()->role }}</p>
            </div>
            <p class="mt-3 text-xs leading-5 text-slate-500">Periode ringkasan: {{ $dateLabels['month'] }}</p>
        </div>
    </section>

    <section class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($heroStats as $stat)
            <article class="rounded-lg border p-5 shadow-sm {{ $toneClasses[$stat['tone']] }}">
                <p class="text-xs font-semibold uppercase opacity-75">{{ $stat['label'] }}</p>
                <p class="mt-3 text-3xl font-semibold">{{ $stat['value'] }}</p>
                <p class="mt-3 text-sm leading-6 opacity-80">{{ $stat['note'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-5 grid gap-4 xl:grid-cols-[1.25fr_0.75fr]">
        <article class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="font-semibold text-slate-950">Perlu Tindakan</h3>
                    <p class="mt-1 text-sm text-slate-500">Deadline, piutang, dan order siap diambil.</p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($attentionTransactions as $transaction)
                    <a href="{{ route('transactions.show', $transaction) }}" class="grid gap-3 px-5 py-4 transition hover:bg-slate-50 lg:grid-cols-[1fr_9rem_8rem] lg:items-center">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-950">{{ $transaction->invoice_code }}</p>
                            <p class="mt-1 truncate text-sm text-slate-500">{{ $transaction->customer?->name ?: 'Walk-in' }} / {{ $transaction->received_at->format('d M Y H:i') }}</p>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ Str::headline($transaction->status->value) }}</span>
                            @if ($transaction->payment_status === App\Enums\PaymentStatus::BelumDibayar)
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Belum Bayar</span>
                            @endif
                            @if ($transaction->deadline_at && $transaction->deadline_at->isPast() && in_array($transaction->status->value, ['baru', 'proses', 'selesai'], true))
                                <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Deadline</span>
                            @endif
                        </div>
                        <p class="text-sm font-semibold text-slate-950 lg:text-right">Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</p>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada order prioritas.</div>
                @endforelse
            </div>
        </article>

        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-semibold text-slate-950">Status Transaksi</h3>
                <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Buka</a>
            </div>
            <div class="mt-4 space-y-3">
                @foreach ($statusStats as $stat)
                    <a href="{{ $stat['href'] }}" class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 transition hover:bg-slate-100">
                        <span class="text-sm text-slate-600">{{ $stat['label'] }}</span>
                        <span class="text-sm font-semibold text-slate-950">{{ number_format($stat['value'], 0, ',', '.') }}</span>
                    </a>
                @endforeach
            </div>
        </article>
    </section>

    <section class="mt-5 grid gap-4 xl:grid-cols-[0.9fr_1.1fr]">
        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-semibold text-slate-950">Keuangan</h3>
                <a href="{{ route('reports.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Laporan</a>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($financeStats as $stat)
                    <div class="rounded-lg bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-lg font-semibold text-slate-950">{{ $stat['value'] }}</p>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-950">Transaksi Terbaru</h3>
                <a href="{{ route('transactions.index', ['status' => 'all']) }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Riwayat</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($latestTransactions as $transaction)
                    <a href="{{ route('transactions.show', $transaction) }}" class="grid gap-3 px-5 py-4 transition hover:bg-slate-50 md:grid-cols-[1fr_8rem_8rem] md:items-center">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-950">{{ $transaction->invoice_code }}</p>
                            <p class="mt-1 truncate text-sm text-slate-500">{{ $transaction->customer?->name ?: 'Walk-in' }}</p>
                        </div>
                        <span class="w-fit rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ Str::headline($transaction->status->value) }}</span>
                        <p class="text-sm font-semibold text-slate-950 md:text-right">Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</p>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada transaksi.</div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="mt-5 grid gap-4 xl:grid-cols-3">
        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-semibold text-slate-950">Pelanggan</h3>
                <a href="{{ route('customers.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Kelola</a>
            </div>
            <div class="mt-4 space-y-3">
                @foreach ($customerStats as $stat)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-sm text-slate-600">{{ $stat['label'] }}</span>
                        <span class="text-sm font-semibold text-slate-950">{{ number_format($stat['value'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-semibold text-slate-950">Master Data</h3>
                <a href="{{ route('packages.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Paket</a>
            </div>
            <div class="mt-4 space-y-3">
                @foreach ($masterStats as $stat)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-sm text-slate-600">{{ $stat['label'] }}</span>
                        <span class="text-sm font-semibold text-slate-950">{{ number_format($stat['value'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-semibold text-slate-950">Promo</h3>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('promotions.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Aturan</a>
                @endif
            </div>
            <div class="mt-4 space-y-3">
                @foreach ($promoStats as $stat)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-sm text-slate-600">{{ $stat['label'] }}</span>
                        <span class="text-sm font-semibold text-slate-950">{{ number_format($stat['value'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 space-y-2 border-t border-slate-200 pt-4">
                @forelse ($activePromotions as $promotion)
                    <div class="rounded-lg bg-blue-50 px-3 py-2">
                        <p class="text-sm font-semibold text-blue-900">{{ $promotion->name }}</p>
                        <p class="mt-1 text-xs text-blue-700">{{ $promotion->label }}</p>
                    </div>
                @empty
                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-500">Tidak ada promo aktif.</p>
                @endforelse
            </div>
        </article>
    </section>

    <section class="mt-5 grid gap-4 xl:grid-cols-[1fr_1fr]">
        <article class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-950">Pengeluaran Terbaru</h3>
                <a href="{{ route('expenses.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Keuangan</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($latestExpenses as $expense)
                    <a href="{{ route('expenses.edit', $expense) }}" class="grid gap-2 px-5 py-4 transition hover:bg-slate-50 sm:grid-cols-[1fr_8rem] sm:items-center">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-950">{{ $expense->description }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $expense->expense_date->format('d M Y') }} / {{ $expense->category?->name ?: '-' }}</p>
                        </div>
                        <p class="text-sm font-semibold text-slate-950 sm:text-right">Rp {{ number_format($expense->amount, 0, ',', '.') }}</p>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada pengeluaran.</div>
                @endforelse
            </div>
        </article>

        <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-950">Navigasi Cepat</h3>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($quickLinks as $link)
                    @if ($link['href'])
                        <a href="{{ $link['href'] }}" class="inline-flex items-center justify-center rounded-lg border px-4 py-2.5 text-sm font-semibold transition {{ $buttonClasses[$link['tone']] }}">
                            {{ $link['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        </article>
    </section>
</x-layouts.app>
