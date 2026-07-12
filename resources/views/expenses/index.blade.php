<x-layouts.app title="Keuangan" subtitle="Catat dan pantau pengeluaran operasional">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Pengeluaran</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Catatan biaya operasional untuk dasar laporan keuangan.</p>
            </div>
            <a href="{{ route('expenses.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Tambah Pengeluaran
            </a>
        </div>

        <form method="GET" action="{{ route('expenses.index') }}" class="mt-5 grid gap-3 lg:grid-cols-[1fr_12rem_10rem_10rem_auto]">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari deskripsi"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            >
            <select name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
            <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Filter
            </button>
        </form>
    </section>

    <section class="mt-5">
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="hidden lg:block">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Tanggal</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Deskripsi</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Kategori</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Nominal</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($expenses as $expense)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $expense->expense_date->format('d M Y') }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-950">{{ $expense->description }}</p>
                                    @if ($expense->notes)
                                        <p class="mt-1 max-w-md truncate text-sm text-slate-500">{{ $expense->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $expense->category?->name ?: '-' }}</td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-950">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('expenses.edit', $expense) }}" class="text-sm font-semibold text-amber-700 hover:text-amber-900">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pengeluaran yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="space-y-3 p-4 lg:hidden">
                @forelse ($expenses as $expense)
                    <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-slate-950">{{ $expense->description }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $expense->expense_date->format('d M Y') }} / {{ $expense->category?->name ?: '-' }}</p>
                            </div>
                            <p class="shrink-0 text-sm font-semibold text-slate-950">Rp {{ number_format($expense->amount, 0, ',', '.') }}</p>
                        </div>
                        <a href="{{ route('expenses.edit', $expense) }}" class="mt-3 flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">
                            Edit
                        </a>
                    </article>
                @empty
                    <div class="rounded-lg bg-slate-100 p-8 text-center text-sm text-slate-500">Belum ada pengeluaran yang cocok.</div>
                @endforelse
            </div>

            <div class="border-t border-slate-200 px-4 py-3">
                {{ $expenses->links() }}
            </div>
        </div>
    </section>
</x-layouts.app>
