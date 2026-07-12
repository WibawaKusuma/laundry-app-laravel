<div class="rounded-lg border border-slate-200 bg-slate-50 p-3" data-transaction-item>
    <div class="grid gap-3 lg:grid-cols-[1fr_8rem_auto]">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Paket</span>
            <select name="items[{{ $index }}][laundry_package_id]" data-package-select class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                <option value="">Pilih paket</option>
                @foreach ($packages as $package)
                    <option value="{{ $package->id }}" @selected((int) ($item['laundry_package_id'] ?? 0) === $package->id)>
                        {{ $package->name }} - Rp {{ number_format($package->price, 0, ',', '.') }}/{{ $package->unit?->name ?: 'unit' }}
                    </option>
                @endforeach
            </select>
            @error("items.$index.laundry_package_id")
                <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
            @enderror
        </label>

        <label class="block">
            <span class="text-sm font-medium text-slate-700">Qty</span>
            <input
                type="number"
                name="items[{{ $index }}][qty]"
                value="{{ $item['qty'] ?? '1' }}"
                min="0.001"
                step="0.001"
                data-qty-input
                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
            @error("items.$index.qty")
                <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
            @enderror
        </label>

        <div class="flex items-end">
            <button type="button" data-remove-transaction-item class="w-full rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100 lg:w-auto">
                Hapus
            </button>
        </div>
    </div>

    <div class="mt-3 grid gap-3 lg:grid-cols-[1fr_10rem]">
        <label class="block">
            <span class="text-sm font-medium text-slate-700">Catatan item</span>
            <input
                type="text"
                name="items[{{ $index }}][customer_notes]"
                value="{{ $item['customer_notes'] ?? '' }}"
                maxlength="500"
                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
            @error("items.$index.customer_notes")
                <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
            @enderror
        </label>
        <div class="rounded-lg bg-white p-3 text-sm">
            <p class="text-xs text-slate-500">Subtotal</p>
            <p class="mt-1 font-semibold text-slate-950" data-item-subtotal>Rp 0</p>
        </div>
    </div>
</div>
