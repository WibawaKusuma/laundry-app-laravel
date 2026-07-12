<x-layouts.app title="Detail Transaksi" subtitle="{{ $transaction->invoice_code }}">
    <div class="grid gap-5 xl:grid-cols-[1fr_22rem]">
        <section class="space-y-5">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                    <div>
                        <p class="text-sm text-slate-500">Invoice</p>
                        <h2 class="mt-1 text-2xl font-semibold text-slate-950">{{ $transaction->invoice_code }}</h2>
                        <p class="mt-2 text-sm text-slate-500">{{ $transaction->customer?->name ?: 'Walk-in' }} / {{ $transaction->received_at->format('d M Y H:i') }}</p>
                        @if ($transaction->customer?->phone)
                            <p class="mt-1 text-sm text-slate-500">{{ $transaction->customer->phone }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ Str::headline($transaction->status->value) }}</span>
                        <span class="rounded-full {{ $transaction->payment_status === App\Enums\PaymentStatus::SudahDibayar ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} px-3 py-1 text-xs font-semibold">{{ Str::headline($transaction->payment_status->value) }}</span>
                        @if ($transaction->deadline_at && $transaction->deadline_at->isPast() && in_array($transaction->status->value, ['baru', 'proses', 'selesai'], true))
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Lewat Deadline</span>
                        @endif
                    </div>
                </div>

                <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs font-medium text-slate-500">Masuk</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $transaction->received_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs font-medium text-slate-500">Deadline</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $transaction->deadline_at?->format('d M Y H:i') ?: '-' }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs font-medium text-slate-500">Jumlah Item</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $transaction->items->count() }} item</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
                    <h2 class="font-semibold text-slate-950">Item Laundry</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($transaction->items as $item)
                        <div class="grid gap-3 px-4 py-4 sm:px-5 lg:grid-cols-[1fr_7rem_8rem_8rem] lg:items-center">
                            <div>
                                <p class="font-medium text-slate-950">{{ $item->package_name }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $item->service_category_name ?: '-' }} / {{ $item->service_type_name ?: '-' }}</p>
                                @if ($item->customer_notes)
                                    <p class="mt-2 text-sm text-slate-500">{{ $item->customer_notes }}</p>
                                @endif
                            </div>
                            <div class="text-sm text-slate-600">{{ number_format((float) $item->qty, 3, ',', '.') }} {{ $item->unit_code }}</div>
                            <div class="text-sm text-slate-600">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</div>
                            <div class="text-sm font-semibold text-slate-950">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="font-semibold text-slate-950">Promo Diterapkan</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($transaction->appliedPromotions as $promotion)
                        <div class="rounded-lg bg-slate-50 p-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-slate-950">{{ $promotion->label }}</p>
                                    <p class="mt-1 text-sm text-slate-500">Gratis {{ number_format((float) $promotion->free_qty, 3, ',', '.') }} {{ $promotion->unit_code }}</p>
                                </div>
                                <p class="shrink-0 text-sm font-semibold text-emerald-700">-Rp {{ number_format($promotion->discount_amount, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Tidak ada promo untuk transaksi ini.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <aside class="space-y-4">
            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="font-semibold text-slate-950">Status Operasional</h2>

                @if ($transaction->status === App\Enums\TransactionStatus::Dibatalkan)
                    <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800">
                        Dibatalkan pada {{ $transaction->cancelled_at?->format('d M Y H:i') ?: '-' }}.
                        @if ($transaction->cancel_reason)
                            <span class="mt-1 block">{{ $transaction->cancel_reason }}</span>
                        @endif
                    </div>
                @else
                    <div class="mt-4 space-y-2">
                        @forelse ($nextStatuses as $nextStatus)
                            <form method="POST" action="{{ route('transactions.status.update', $transaction) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $nextStatus->value }}">
                                <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                                    Ubah ke {{ Str::headline($nextStatus->value) }}
                                </button>
                            </form>
                        @empty
                            <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Tidak ada aksi status berikutnya.</p>
                        @endforelse
                    </div>

                    @error('status')
                        <span class="mt-2 block text-sm text-red-600">{{ $message }}</span>
                    @enderror

                    @if ($transaction->status !== App\Enums\TransactionStatus::Diambil)
                        <form method="POST" action="{{ route('transactions.status.destroy', $transaction) }}" class="mt-4 space-y-3" onsubmit="return confirm('Batalkan transaksi ini?')">
                            @csrf
                            @method('DELETE')
                            <label class="block">
                                <span class="text-sm font-medium text-slate-700">Alasan pembatalan</span>
                                <input
                                    type="text"
                                    name="cancel_reason"
                                    value="{{ old('cancel_reason') }}"
                                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100"
                                    maxlength="255"
                                >
                                @error('cancel_reason')
                                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                                @enderror
                            </label>
                            <button type="submit" class="w-full rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100">
                                Batalkan Transaksi
                            </button>
                        </form>
                    @endif
                @endif
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="font-semibold text-slate-950">Billing</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Subtotal</dt>
                        <dd class="font-semibold text-slate-950">Rp {{ number_format($transaction->billingSnapshot?->subtotal_normal ?? 0, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Diskon</dt>
                        <dd class="font-semibold text-emerald-700">Rp {{ number_format($transaction->billingSnapshot?->discount_total ?? 0, 0, ',', '.') }}</dd>
                    </div>
                    <div class="border-t border-slate-200 pt-3">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-700">Grand total</dt>
                            <dd class="text-xl font-semibold text-slate-950">Rp {{ number_format($transaction->billingSnapshot?->grand_total ?? 0, 0, ',', '.') }}</dd>
                        </div>
                    </div>
                </dl>
                <a href="{{ route('transactions.receipt', $transaction) }}" target="_blank" class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Cetak Nota
                </a>
                @if ($whatsappUrl)
                    <a href="{{ route('transactions.whatsapp', $transaction) }}" target="_blank" class="mt-2 inline-flex w-full items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Kirim WhatsApp
                    </a>
                @else
                    <div class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-500">
                        Nomor WhatsApp pelanggan belum tersedia.
                    </div>
                @endif
                @error('whatsapp')
                    <span class="mt-2 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="font-semibold text-slate-950">Pembayaran</h2>
                @if ($transaction->payment_status === App\Enums\PaymentStatus::SudahDibayar)
                    <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                        Lunas pada {{ $transaction->paid_at?->format('d M Y H:i') ?: '-' }} via {{ $transaction->paymentMethod?->name ?: '-' }}.
                    </div>
                    <form method="POST" action="{{ route('transactions.payment.destroy', $transaction) }}" class="mt-3" onsubmit="return confirm('Kembalikan transaksi ini ke belum dibayar?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">
                            Tandai Belum Dibayar
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('transactions.payment.store', $transaction) }}" class="mt-4 space-y-3">
                        @csrf
                        <label class="block">
                            <span class="text-sm font-medium text-slate-700">Metode bayar</span>
                            <select name="payment_method_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                                <option value="">Pilih metode</option>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method->id }}" @selected(old('payment_method_id', $transaction->payment_method_id) === $method->id)>{{ $method->name }}</option>
                                @endforeach
                            </select>
                            @error('payment_method_id')
                                <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                            Tandai Lunas
                        </button>
                    </form>
                @endif
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="font-semibold text-slate-950">Timeline</h2>
                <ol class="mt-4 space-y-3 text-sm">
                    @foreach ([
                        ['label' => 'Masuk', 'date' => $transaction->received_at],
                        ['label' => 'Selesai', 'date' => $transaction->completed_at],
                        ['label' => 'Dibayar', 'date' => $transaction->paid_at],
                        ['label' => 'Diambil', 'date' => $transaction->picked_up_at],
                        ['label' => 'Dibatalkan', 'date' => $transaction->cancelled_at],
                    ] as $event)
                        @if ($event['date'])
                            <li class="flex gap-3">
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-blue-700"></span>
                                <span>
                                    <span class="block font-medium text-slate-950">{{ $event['label'] }}</span>
                                    <span class="mt-0.5 block text-slate-500">{{ $event['date']->format('d M Y H:i') }}</span>
                                </span>
                            </li>
                        @endif
                    @endforeach
                </ol>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="font-semibold text-slate-950">Informasi</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-slate-500">Kasir</dt>
                        <dd class="mt-1 font-medium text-slate-950">{{ $transaction->user?->name ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Metode bayar</dt>
                        <dd class="mt-1 font-medium text-slate-950">{{ $transaction->paymentMethod?->name ?: 'Belum dipilih' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Deadline</dt>
                        <dd class="mt-1 font-medium text-slate-950">{{ $transaction->deadline_at?->format('d M Y H:i') ?: '-' }}</dd>
                    </div>
                    @if ($transaction->notes)
                        <div>
                            <dt class="text-slate-500">Catatan</dt>
                            <dd class="mt-1 leading-6 text-slate-700">{{ $transaction->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </aside>
    </div>
</x-layouts.app>
