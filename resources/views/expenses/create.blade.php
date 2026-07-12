<x-layouts.app title="Tambah Pengeluaran" subtitle="Catat biaya operasional laundry">
    <form method="POST" action="{{ route('expenses.store') }}">
        @include('expenses._form')
    </form>
</x-layouts.app>
