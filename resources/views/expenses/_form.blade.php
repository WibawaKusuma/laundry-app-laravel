@csrf

<div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-lg font-semibold text-slate-950">Detail Pengeluaran</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Tanggal</span>
                <input type="date" name="expense_date" value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d') ?? now()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                @error('expense_date')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Kategori</span>
                <select name="expense_category_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    <option value="">Tanpa kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('expense_category_id', $expense->expense_category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('expense_category_id')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Deskripsi</span>
                <input type="text" name="description" value="{{ old('description', $expense->description) }}" maxlength="180" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                @error('description')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Nominal</span>
                <input type="number" name="amount" value="{{ old('amount', $expense->amount) }}" min="1" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                @error('amount')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Catatan</span>
                <textarea name="notes" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">{{ old('notes', $expense->notes) }}</textarea>
                @error('notes')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>
        </div>
    </section>

    <aside class="space-y-4">
        <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold text-slate-950">Catatan</h2>
            <p class="mt-3 text-sm leading-6 text-slate-500">Pengeluaran akan dihitung dalam laporan berdasarkan tanggal pengeluaran, bukan tanggal input.</p>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end lg:flex-col-reverse">
            <a href="{{ route('expenses.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Simpan
            </button>
        </div>
    </aside>
</div>
