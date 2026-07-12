@csrf

<div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-lg font-semibold text-slate-950">Identitas Pelanggan</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Nama pelanggan</span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $customer->name) }}"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    required
                    maxlength="120"
                >
                @error('name')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Nomor HP</span>
                <input
                    type="text"
                    name="phone"
                    value="{{ old('phone', $customer->phone) }}"
                    placeholder="0812..."
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    maxlength="30"
                >
                @error('phone')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
                @error('normalized_phone')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Poin member</span>
                <input
                    type="number"
                    name="points_balance"
                    value="{{ old('points_balance', $customer->points_balance ?? 0) }}"
                    min="0"
                    max="1000000"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    required
                >
                @error('points_balance')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Alamat</span>
                <textarea
                    name="address"
                    rows="4"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                >{{ old('address', $customer->address) }}</textarea>
                @error('address')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Catatan</span>
                <textarea
                    name="notes"
                    rows="3"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                >{{ old('notes', $customer->notes) }}</textarea>
                @error('notes')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>
        </div>
    </section>

    <aside class="space-y-4">
        <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold text-slate-950">Status</h2>
            <label class="mt-4 flex items-center gap-3 rounded-lg bg-slate-50 p-3">
                <input type="hidden" name="is_active" value="0">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                    @checked(old('is_active', $customer->is_active ?? true))
                >
                <span class="text-sm font-medium text-slate-700">Pelanggan aktif</span>
            </label>
            @error('is_active')
                <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
            @enderror
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end lg:flex-col-reverse">
            <a href="{{ route('customers.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Simpan
            </button>
        </div>
    </aside>
</div>
