@csrf

<div class="grid gap-5 xl:grid-cols-[1fr_22rem]">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-lg font-semibold text-slate-950">Detail Paket</h2>
        <div class="mt-5 grid gap-4 md:grid-cols-3">
            <label class="block md:col-span-3">
                <span class="text-sm font-medium text-slate-700">Nama paket</span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $package->name) }}"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    required
                    maxlength="150"
                >
                @error('name')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Kategori</span>
                <select name="service_category_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('service_category_id', $package->service_category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('service_category_id')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Tipe layanan</span>
                <select name="service_type_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                    <option value="">Pilih tipe</option>
                    @foreach ($serviceTypes as $type)
                        <option value="{{ $type->id }}" @selected((int) old('service_type_id', $package->service_type_id) === $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
                @error('service_type_id')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Satuan</span>
                <select name="unit_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                    <option value="">Pilih satuan</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((int) old('unit_id', $package->unit_id) === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
                @error('unit_id')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Harga</span>
                <input
                    type="number"
                    name="price"
                    value="{{ old('price', $package->price) }}"
                    min="0"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    required
                >
                @error('price')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Durasi selesai (jam)</span>
                <input
                    type="number"
                    name="duration_hours"
                    value="{{ old('duration_hours', $package->duration_minutes ? rtrim(rtrim(number_format($package->duration_minutes / 60, 2, '.', ''), '0'), '.') : 0) }}"
                    min="0"
                    step="0.5"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    required
                >
                @error('duration_hours')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>
        </div>
    </section>

    <aside class="space-y-4">
        <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold text-slate-950">Status dan Promo</h2>
            <div class="mt-4 space-y-3">
                @foreach ([
                    'is_active' => 'Paket aktif',
                    'is_reward_eligible' => 'Eligible reward member',
                    'is_daily_promo_eligible' => 'Eligible promo daily',
                    'is_shoes_promo_eligible' => 'Eligible promo sepatu',
                ] as $field => $label)
                    <label class="flex items-center gap-3 rounded-lg bg-slate-50 p-3">
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input
                            type="checkbox"
                            name="{{ $field }}"
                            value="1"
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                            @checked(old($field, $package->{$field} ?? ($field === 'is_active')))
                        >
                        <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                    </label>
                    @error($field)
                        <span class="block text-sm text-red-600">{{ $message }}</span>
                    @enderror
                @endforeach
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end xl:flex-col-reverse">
            <a href="{{ route('packages.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Simpan
            </button>
        </div>
    </aside>
</div>
