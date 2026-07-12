<x-layouts.app title="Edit Promo" subtitle="Perbarui aturan promo tanpa mengubah kode">
    <form method="POST" action="{{ route('promotions.update', $promotion) }}">
        @csrf
        @method('PUT')

        <div class="grid gap-5 lg:grid-cols-[1fr_22rem]">
            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="text-lg font-semibold text-slate-950">Detail Promo</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Tipe promo</span>
                        <select name="type" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $promotion->type->value) === $type->value)>{{ Str::headline($type->value) }}</option>
                            @endforeach
                        </select>
                        @error('type')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Prioritas</span>
                        <input type="number" name="priority" value="{{ old('priority', $promotion->priority) }}" min="0" max="1000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                        @error('priority')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="text-sm font-medium text-slate-700">Nama promo</span>
                        <input type="text" name="name" value="{{ old('name', $promotion->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                        @error('name')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="text-sm font-medium text-slate-700">Label nota</span>
                        <input type="text" name="label" value="{{ old('label', $promotion->label) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                        @error('label')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Minimal qty</span>
                        <input type="number" step="0.001" min="0" name="min_qty" value="{{ old('min_qty', $promotion->min_qty) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                        @error('min_qty')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Qty gratis</span>
                        <input type="number" step="0.001" min="0" name="free_qty" value="{{ old('free_qty', $promotion->free_qty) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                        @error('free_qty')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Kode satuan</span>
                        <input type="text" name="unit_code" value="{{ old('unit_code', $promotion->unit_code) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                        @error('unit_code')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Mulai</span>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $promotion->starts_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                        @error('starts_at')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="text-sm font-medium text-slate-700">Berakhir</span>
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $promotion->ends_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                        @error('ends_at')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="text-sm font-medium text-slate-700">Kondisi JSON</span>
                        <textarea name="conditions" rows="8" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-950 px-3 py-2.5 font-mono text-sm text-slate-50 outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">{{ old('conditions', $promotion->conditions ? json_encode($promotion->conditions, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                        @error('conditions')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            <aside class="space-y-4">
                <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="font-semibold text-slate-950">Status</h2>
                    <label class="mt-4 flex items-center gap-3 rounded-lg bg-slate-50 p-3">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600" @checked(old('is_active', $promotion->is_active))>
                        <span class="text-sm font-medium text-slate-700">Promo aktif</span>
                    </label>
                    @error('is_active')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    <p class="mt-4 rounded-lg bg-amber-50 p-3 text-xs leading-5 text-amber-800">Perubahan aturan hanya berlaku untuk transaksi baru. Transaksi lama tetap memakai billing snapshot saat dibuat.</p>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end lg:flex-col-reverse">
                    <a href="{{ route('promotions.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">Simpan</button>
                </div>
            </aside>
        </div>
    </form>
</x-layouts.app>
