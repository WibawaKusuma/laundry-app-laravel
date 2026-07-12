<x-layouts.app title="Tambah Pelanggan" subtitle="Input pelanggan baru untuk transaksi laundry">
    <form method="POST" action="{{ route('customers.store') }}">
        @include('customers._form')
    </form>
</x-layouts.app>
