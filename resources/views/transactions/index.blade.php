<x-layouts.app title="Transaksi" subtitle="Pantau order aktif dan riwayat transaksi laundry">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Daftar Transaksi</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Cari invoice atau pelanggan, lalu filter berdasarkan status operasional dan pembayaran.</p>
            </div>
            <a href="{{ route('transactions.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Transaksi Baru
            </a>
        </div>

        <form method="GET" action="{{ route('transactions.index') }}" class="mt-5 grid gap-3 lg:grid-cols-[1fr_12rem_12rem_auto]">
            <label class="block">
                <span class="sr-only">Cari transaksi</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari invoice atau pelanggan"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                >
            </label>
            <label class="block">
                <span class="sr-only">Status transaksi</span>
                <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="all" @selected($status === 'all')>Semua</option>
                    @foreach ($transactionStatuses as $case)
                        <option value="{{ $case->value }}" @selected($status === $case->value)>{{ Str::headline($case->value) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="sr-only">Status pembayaran</span>
                <select name="payment_status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    <option value="all" @selected($paymentStatus === 'all')>Semua bayar</option>
                    @foreach ($paymentStatuses as $case)
                        <option value="{{ $case->value }}" @selected($paymentStatus === $case->value)>{{ Str::headline($case->value) }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Filter
            </button>
        </form>
    </section>

    <section class="mt-5">
        <div class="hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm xl:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Invoice</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Pelanggan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Total</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Masuk</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $transaction)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-950">{{ $transaction->invoice_code }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                                    <span>{{ $transaction->items_count }} item</span>
                                    <span>/</span>
                                    <span>{{ $transaction->deadline_at?->format('d M Y H:i') ?: 'Tanpa deadline' }}</span>
                                    @if ($transaction->deadline_at && $transaction->deadline_at->isPast() && in_array($transaction->status->value, ['baru', 'proses', 'selesai'], true))
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Terlambat</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $transaction->customer?->name ?: 'Walk-in' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ Str::headline($transaction->status->value) }}</span>
                                    <span class="rounded-full {{ $transaction->payment_status === App\Enums\PaymentStatus::SudahDibayar ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} px-2.5 py-1 text-xs font-semibold">{{ Str::headline($transaction->payment_status->value) }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-950">Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $transaction->received_at->format('d M Y H:i') }}</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('transactions.show', $transaction) }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada transaksi yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="grid gap-3 xl:hidden">
            @forelse ($transactions as $transaction)
                <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold text-slate-950">{{ $transaction->invoice_code }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $transaction->customer?->name ?: 'Walk-in' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ Str::headline($transaction->status->value) }}</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span>{{ $transaction->received_at->format('d M Y H:i') }}</span>
                        <span>/</span>
                        <span>{{ $transaction->items_count }} item</span>
                        @if ($transaction->deadline_at && $transaction->deadline_at->isPast() && in_array($transaction->status->value, ['baru', 'proses', 'selesai'], true))
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">Terlambat</span>
                        @endif
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs text-slate-500">Total</p>
                            <p class="mt-1 font-semibold">Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs text-slate-500">Pembayaran</p>
                            <p class="mt-1 font-semibold">{{ Str::headline($transaction->payment_status->value) }}</p>
                        </div>
                    </div>
                    <a href="{{ route('transactions.show', $transaction) }}" class="mt-3 flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-blue-700">
                        Detail
                    </a>
                </article>
            @empty
                <div class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                    Belum ada transaksi yang cocok.
                </div>
            @endforelse
        </div>

        <div class="mt-5">
            {{ $transactions->links() }}
        </div>
    </section>
</x-layouts.app>
