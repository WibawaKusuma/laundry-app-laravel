<x-layouts.app title="Promo" subtitle="Kelola aturan promo yang dipakai promo engine">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-lg font-semibold text-slate-950">Aturan Promo</h2>
        <p class="mt-1 text-sm leading-6 text-slate-500">Promo dievaluasi berdasarkan prioritas. Promo eksklusif seperti reward/opening akan mengalahkan promo lain sesuai aturan engine.</p>
    </section>

    <section class="mt-5 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="hidden lg:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Promo</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Tipe</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Prioritas</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Aturan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rules as $rule)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-950">{{ $rule->name }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $rule->label }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ Str::headline($rule->type->value) }}</td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900">{{ $rule->priority }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">Min {{ $rule->min_qty }} / Gratis {{ $rule->free_qty }} {{ $rule->unit_code }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $rule->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('promotions.edit', $rule) }}" class="text-sm font-semibold text-amber-700 hover:text-amber-900">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 p-4 lg:hidden">
            @foreach ($rules as $rule)
                <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-slate-950">{{ $rule->name }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ Str::headline($rule->type->value) }} / prioritas {{ $rule->priority }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $rule->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <a href="{{ route('promotions.edit', $rule) }}" class="mt-3 flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-100">Edit</a>
                </article>
            @endforeach
        </div>

        <div class="border-t border-slate-200 px-4 py-3">{{ $rules->links() }}</div>
    </section>
</x-layouts.app>
