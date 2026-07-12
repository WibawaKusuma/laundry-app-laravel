<x-layouts.app title="Edit Karyawan" subtitle="Perbarui akun dan role karyawan">
    @error('user')
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('users.update', $staff) }}">
        @method('PUT')
        @include('users._form')
    </form>

    <section class="mt-5 rounded-lg border border-red-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="font-semibold text-red-900">Hapus Karyawan</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Akun yang sedang login tidak bisa menghapus dirinya sendiri.</p>
            </div>
            <form method="POST" action="{{ route('users.destroy', $staff) }}" onsubmit="return confirm('Hapus karyawan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100 md:w-auto">Hapus</button>
            </form>
        </div>
    </section>
</x-layouts.app>
