<x-layouts.app title="Edit Paket" subtitle="Perbarui harga, durasi, dan aturan eligibility promo">
    <form method="POST" action="{{ route('packages.update', $package) }}">
        @method('PUT')
        @include('packages._form')
    </form>

    <section class="mt-5 rounded-lg border border-red-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="font-semibold text-red-900">Hapus Paket</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Paket akan soft delete. Transaksi lama tetap memakai snapshot paket saat transaksi dibuat.</p>
            </div>
            <form method="POST" action="{{ route('packages.destroy', $package) }}" onsubmit="return confirm('Hapus paket ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100 md:w-auto">
                    Hapus
                </button>
            </form>
        </div>
    </section>
</x-layouts.app>
