<x-layouts.app title="Tambah Karyawan" subtitle="Buat akun login baru">
    <form method="POST" action="{{ route('users.store') }}">
        @include('users._form')
    </form>
</x-layouts.app>
