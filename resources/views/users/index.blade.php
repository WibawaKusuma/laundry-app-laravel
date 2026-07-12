<x-layouts.app title="Karyawan" subtitle="Kelola akun dan role akses sistem">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Daftar Karyawan</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Akun karyawan dipakai untuk login, audit, transaksi, dan pencatatan operasional.</p>
            </div>
            <a href="{{ route('users.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                Tambah Karyawan
            </a>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="mt-5 grid gap-3 md:grid-cols-[1fr_12rem_12rem_auto]">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau username" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
            <select name="role" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                <option value="all" @selected($role === 'all')>Semua role</option>
                @foreach ($roles as $case)
                    <option value="{{ $case->value }}" @selected($role === $case->value)>{{ Str::headline($case->value) }}</option>
                @endforeach
            </select>
            <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                <option value="all" @selected($status === 'all')>Semua</option>
            </select>
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Filter</button>
        </form>
    </section>

    <section class="mt-5 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="hidden lg:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Username</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Role</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $staff)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-950">{{ $staff->name }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $staff->email ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $staff->username }}</td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900">{{ Str::headline($staff->role) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $staff->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $staff->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('users.edit', $staff) }}" class="text-sm font-semibold text-amber-700 hover:text-amber-900">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada karyawan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-3 p-4 lg:hidden">
            @forelse ($users as $staff)
                <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-slate-950">{{ $staff->name }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $staff->username }} / {{ Str::headline($staff->role) }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $staff->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $staff->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <a href="{{ route('users.edit', $staff) }}" class="mt-3 flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">Edit</a>
                </article>
            @empty
                <div class="rounded-lg bg-slate-100 p-8 text-center text-sm text-slate-500">Belum ada karyawan yang cocok.</div>
            @endforelse
        </div>

        <div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>
    </section>
</x-layouts.app>
