<x-layouts.app title="Tambah Paket" subtitle="Buat paket laundry baru untuk transaksi">
    <form method="POST" action="{{ route('packages.store') }}">
        @include('packages._form')
    </form>
</x-layouts.app>
