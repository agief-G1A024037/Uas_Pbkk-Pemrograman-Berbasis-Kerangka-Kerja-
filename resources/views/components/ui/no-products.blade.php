<x-ui.empty>
    <p>Belum ada produk aktif.</p>
    @can('manage-inventory')
        <a href="{{ route('products.create') }}">Tambahkan produk</a> untuk mulai mencatat stok.
    @else
        Minta pemilik menambahkan produk terlebih dahulu.
    @endcan
</x-ui.empty>
