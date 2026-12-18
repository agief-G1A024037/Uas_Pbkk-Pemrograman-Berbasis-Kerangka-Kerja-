@props(['product'])
<form action="{{ route('products.restore', $product) }}" method="post"
      data-confirm="Pulihkan produk?" data-message="{{ $product->name }} akan kembali ke daftar produk aktif dengan stok nol." data-action="Pulihkan">
    @csrf
    @method('PATCH')
    <x-ui.button icon="archive-restore">Pulihkan</x-ui.button>
</form>
