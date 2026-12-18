@php($endpoint = route($archived ? 'products.archive' : 'products.index'))
<x-workspace :title="$archived ? 'Arsip produk' : 'Produk'" :back="$archived ? route('products.index') : null" back-label="Produk aktif">
    <x-slot:caption>{{ $products->total() }} produk {{ $archived ? 'dalam arsip' : 'aktif' }}</x-slot:caption>
    @unless ($archived)
        <x-slot:actions>
            @can('manage-inventory')
                <x-ui.button icon="archive" :href="route('products.archive')">Arsip</x-ui.button>
                <x-ui.button primary icon="plus" :href="route('products.create')">Tambah produk</x-ui.button>
            @else
                <x-ui.button primary icon="plus" :href="route('movements.create')">Catat mutasi</x-ui.button>
            @endcan
        </x-slot:actions>
    @endunless
    <form class="ws-filters" method="get" action="{{ $endpoint }}">
        <x-ui.field label="Cari produk" name="q" class="ws-grow">
            <div class="ws-search">
                <x-icon name="search" />
                <input type="search" name="q" id="q" maxlength="120" value="{{ request()->string('q') }}" placeholder="Nama atau SKU">
            </div>
        </x-ui.field>
        <x-ui.field label="Kategori" name="category_id">
            <select name="category_id" id="category_id">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </x-ui.field>
        @unless ($archived)
            <x-ui.field label="Status" name="status">
                <select name="status" id="status">
                    <option value="">Semua status</option>
                    @foreach (App\Models\Product::STATUSES as $status)
                        <option @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </x-ui.field>
        @endunless
        <div class="ws-actions">
            <x-ui.button>Terapkan</x-ui.button>
            @if (request()->anyFilled(['q', 'category_id', 'status']))
                <a class="ws-reset" href="{{ $endpoint }}">Atur ulang</a>
            @endif
        </div>
    </form>

    <x-ui.panel>
        @if ($products->isNotEmpty())
            <x-ui.table label="Daftar produk" :columns="['Produk / SKU', 'Kategori', 'Stok', 'Minimum', $archived ? 'Diarsipkan' : 'Status', 'Tindakan']">
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <a class="ws-title-link" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                            <span class="ws-meta">{{ $product->sku }}</span>
                        </td>
                        <td data-label="Kategori">{{ $product->category->name }}</td>
                        <td data-label="Stok">{{ $product->stock }} {{ $product->unit }}</td>
                        <td data-label="Minimum">{{ $product->min_stock }}</td>
                        @if ($archived)
                            <td data-label="Diarsipkan">{{ $product->deleted_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}</td>
                        @else
                            <td data-label="Status"><x-ui.status :status="$product->status" /></td>
                        @endif
                        <td>
                            <div class="ws-actions">
                                @if ($archived)
                                    <x-ui.restore :product="$product" />
                                @else
                                    <x-ui.button :href="route('products.show', $product)" aria-label="Lihat detail {{ $product->name }}">Detail</x-ui.button>
                                    @can('manage-inventory')
                                        <x-ui.button icon="pencil" :href="route('products.edit', $product)" aria-label="Ubah {{ $product->name }}" title="Ubah produk" />
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @elseif (request()->anyFilled(['q', 'category_id', 'status', 'page']))
            <x-ui.empty icon="search">Tidak ada produk yang sesuai. <a href="{{ $endpoint }}">Hapus filter</a></x-ui.empty>
        @elseif ($archived)
            <x-ui.empty icon="archive">Belum ada produk yang diarsipkan.</x-ui.empty>
        @else
            <x-ui.no-products />
        @endif
        <x-ui.pagination :items="$products" />
    </x-ui.panel>
</x-workspace>
