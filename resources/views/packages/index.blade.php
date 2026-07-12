<x-layouts.app title="Paket Laundry" subtitle="Kelola layanan, harga, durasi, dan eligibility promo">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Daftar Paket</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Paket menjadi sumber snapshot harga dan durasi saat transaksi dibuat.</p>
            </div>
            <a href="{{ route('packages.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Tambah Paket
            </a>
        </div>

        <form method="GET" action="{{ route('packages.index') }}" class="mt-5 grid gap-3 md:grid-cols-[1fr_12rem_12rem_auto]">
            <label class="block">
                <span class="sr-only">Cari paket</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama paket"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                >
            </label>
            <label class="block">
                <span class="sr-only">Kategori</span>
                <select name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="sr-only">Status paket</span>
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
        <div class="hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm xl:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Paket</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Kategori</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Harga</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Durasi</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Promo</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($packages as $package)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-950">{{ $package->name }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $package->serviceType?->name ?: '-' }} per {{ $package->unit?->name ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $package->category?->name ?: '-' }}</td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900">Rp {{ number_format($package->price, 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ number_format($package->duration_minutes / 60, 1, ',', '.') }} jam</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if ($package->is_reward_eligible)
                                        <span class="rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">Reward</span>
                                    @endif
                                    @if ($package->is_daily_promo_eligible)
                                        <span class="rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">Daily</span>
                                    @endif
                                    @if ($package->is_shoes_promo_eligible)
                                        <span class="rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">Sepatu</span>
                                    @endif
                                    @unless ($package->is_reward_eligible || $package->is_daily_promo_eligible || $package->is_shoes_promo_eligible)
                                        <span class="text-sm text-slate-400">-</span>
                                    @endunless
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('packages.edit', $package) }}" class="text-sm font-semibold text-amber-700 hover:text-amber-900">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada paket yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="grid gap-3 xl:hidden">
            @forelse ($packages as $package)
                <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold text-slate-950">{{ $package->name }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $package->category?->name ?: '-' }} / {{ $package->serviceType?->name ?: '-' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $package->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $package->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs text-slate-500">Harga</p>
                            <p class="mt-1 font-semibold">Rp {{ number_format($package->price, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs text-slate-500">Durasi</p>
                            <p class="mt-1 font-semibold">{{ number_format($package->duration_minutes / 60, 1, ',', '.') }} jam</p>
                        </div>
                    </div>
                    <a href="{{ route('packages.edit', $package) }}" class="mt-3 flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">
                        Edit
                    </a>
                </article>
            @empty
                <div class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                    Belum ada paket yang cocok.
                </div>
            @endforelse
        </div>

        <div class="mt-5">
            {{ $packages->links() }}
        </div>
    </section>
</x-layouts.app>
