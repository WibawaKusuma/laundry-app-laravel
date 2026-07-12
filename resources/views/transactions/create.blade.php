<x-layouts.app title="Transaksi Baru" subtitle="Input transaksi laundry">
    @php
        $customerPayload = $customers->mapWithKeys(fn ($customer) => [
            $customer->id => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'points' => $customer->points_balance,
            ],
        ]);

        $packagePayload = $packages->mapWithKeys(fn ($package) => [
            $package->id => [
                'id' => $package->id,
                'name' => $package->name,
                'price' => $package->price,
                'unit' => $package->unit?->name,
                'unitCode' => $package->unit?->code,
                'categoryId' => $package->service_category_id,
                'category' => $package->category?->name,
                'serviceTypeId' => $package->service_type_id,
                'serviceType' => $package->serviceType?->name,
            ],
        ]);

        $oldCart = collect(old('items', []))
            ->filter(fn ($item) => is_array($item) && filled($item['laundry_package_id'] ?? null))
            ->values()
            ->map(fn ($item) => [
                'packageId' => (int) ($item['laundry_package_id'] ?? 0),
                'qty' => (string) ($item['qty'] ?? '1'),
                'notes' => (string) ($item['customer_notes'] ?? ''),
            ]);
    @endphp

    <form
        method="POST"
        action="{{ route('transactions.store') }}"
        class="mx-auto grid max-w-7xl gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(22rem,0.65fr)]"
        data-transaction-cart-form
        data-customers='@json($customerPayload)'
        data-packages='@json($packagePayload)'
        data-initial-cart='@json($oldCart)'
    >
        @csrf

        <input type="hidden" name="redeem_member_reward" value="0">
        <div class="hidden" data-cart-hidden-inputs></div>

        <section class="space-y-5">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-start">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950">Pelanggan</h2>
                        <p class="mt-1 text-sm text-slate-500">Pilih pelanggan atau walk-in.</p>
                    </div>
                    <a href="{{ route('customers.create') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 text-sm font-semibold text-blue-800 transition hover:bg-blue-100">
                        Tambah Pelanggan
                    </a>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-800">Pelanggan</span>
                        <select name="customer_id" data-cart-customer class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Walk-in / tanpa pelanggan</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((int) old('customer_id') === $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' - '.$customer->phone : '' }}</option>
                            @endforeach
                        </select>
                        @error('customer_id')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900" data-cart-member-points>
                        Pilih pelanggan untuk melihat poin.
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950">Item Laundry</h2>
                        <p class="mt-1 text-sm text-slate-500">Pilih layanan, isi qty, lalu masukkan ke keranjang.</p>
                    </div>
                    <div class="hidden rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 sm:block">
                        <span data-cart-count>0</span> item
                    </div>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-12">
                    <label class="block xl:col-span-4">
                        <span class="text-sm font-semibold text-slate-800">Kategori</span>
                        <select data-cart-category class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block xl:col-span-4">
                        <span class="text-sm font-semibold text-slate-800">Tipe</span>
                        <select data-cart-service-type class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Semua tipe</option>
                            @foreach ($serviceTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block md:col-span-2 xl:col-span-4">
                        <span class="text-sm font-semibold text-slate-800">Paket</span>
                        <select data-cart-package class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            <option value="">Pilih paket</option>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}" data-category-id="{{ $package->service_category_id }}" data-service-type-id="{{ $package->service_type_id }}">
                                    {{ $package->name }} - Rp {{ number_format($package->price, 0, ',', '.') }}/{{ $package->unit?->name ?: 'unit' }}
                                </option>
                            @endforeach
                        </select>
                        @error('items.*.laundry_package_id')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="block xl:col-span-3">
                        <span class="text-sm font-semibold text-slate-800">Qty</span>
                        <input
                            type="number"
                            data-cart-qty
                            min="0.001"
                            step="0.001"
                            placeholder="1.5"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        >
                        @error('items.*.qty')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="block md:col-span-2 xl:col-span-6">
                        <span class="text-sm font-semibold text-slate-800">Catatan item</span>
                        <input
                            type="text"
                            data-cart-notes
                            maxlength="500"
                            placeholder="Contoh: 20 pcs, pisah warna putih"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        >
                        @error('items.*.customer_notes')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    <div class="flex items-end md:col-span-2 xl:col-span-3">
                        <button type="button" data-cart-add class="inline-flex h-12 w-full items-center justify-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 active:scale-[0.98]">
                            Tambah Item
                        </button>
                    </div>
                </div>

                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600 transition" data-cart-package-preview>
                    Pilih paket untuk melihat harga.
                </div>
            </div>

            @error('items')
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
            @enderror
        </section>

        <aside class="xl:sticky xl:top-20 xl:self-start">
            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-950">Keranjang Cucian</h2>
                            <p class="mt-1 text-sm text-slate-500"><span data-cart-count>0</span> item dipilih</p>
                        </div>
                        <p class="text-right text-lg font-semibold text-blue-900" data-cart-grand-total>Rp 0</p>
                    </div>
                </div>

                <div class="max-h-[calc(100vh-22rem)] min-h-32 space-y-3 overflow-y-auto p-4" data-cart-card-list>
                    <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">Keranjang masih kosong.</div>
                </div>

                <div class="space-y-4 border-t border-slate-200 bg-slate-50 p-4 sm:p-5">
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-800">Catatan transaksi</span>
                        <textarea
                            name="notes"
                            rows="3"
                            placeholder="Opsional"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-3">
                        <input
                            type="checkbox"
                            name="redeem_member_reward"
                            value="1"
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                            @checked(old('redeem_member_reward'))
                        >
                        <span class="text-sm font-semibold text-slate-700">Pakai reward 3 kg</span>
                    </label>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 active:scale-[0.99]"
                        data-loading-label="Menyimpan..."
                    >
                        Simpan Transaksi
                    </button>
                </div>
            </section>
        </aside>
    </form>
</x-layouts.app>
