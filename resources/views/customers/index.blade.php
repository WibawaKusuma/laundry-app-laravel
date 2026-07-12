<x-layouts.app title="Pelanggan" subtitle="Kelola data pelanggan dan poin member">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Daftar Pelanggan</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Cari berdasarkan nama atau nomor HP. Data nonaktif tetap disimpan untuk riwayat transaksi.</p>
            </div>
            <a href="{{ route('customers.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Tambah Pelanggan
            </a>
        </div>

        <form method="GET" action="{{ route('customers.index') }}" class="mt-5 grid gap-3 md:grid-cols-[1fr_12rem_auto]">
            <label class="block">
                <span class="sr-only">Cari pelanggan</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama atau nomor HP"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                >
            </label>
            <label class="block">
                <span class="sr-only">Status pelanggan</span>
                <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    <option value="all" @selected($status === 'all')>Semua</option>
                </select>
            </label>
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Filter
            </button>
        </form>
    </section>

    <section class="mt-5">
        <div class="hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm lg:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Nomor HP</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Poin</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-950">{{ $customer->name }}</p>
                                <p class="mt-1 max-w-md truncate text-sm text-slate-500">{{ $customer->address ?: 'Alamat belum diisi' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $customer->phone ?: '-' }}</td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900">{{ number_format($customer->points_balance, 0, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $customer->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('customers.edit', $customer) }}" class="text-sm font-semibold text-amber-700 hover:text-amber-900">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pelanggan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-3 lg:hidden">
            @forelse ($customers as $customer)
                <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold text-slate-950">{{ $customer->name }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $customer->phone ?: 'Nomor HP belum diisi' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $customer->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs text-slate-500">Poin</p>
                            <p class="mt-1 font-semibold">{{ number_format($customer->points_balance, 0, ',', '.') }}</p>
                        </div>
                        <a href="{{ route('customers.edit', $customer) }}" class="flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 font-semibold text-amber-800 transition hover:bg-amber-100">
                            Edit
                        </a>
                    </div>
                </article>
            @empty
                <div class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                    Belum ada pelanggan yang cocok.
                </div>
            @endforelse
        </div>

        <div class="mt-5">
            {{ $customers->links() }}
        </div>
    </section>
</x-layouts.app>
