@php($archived = $product->trashed())
<x-workspace :title="$product->name" :back="route($archived ? 'products.archive' : 'products.index')" :back-label="$archived ? 'Arsip produk' : 'Produk'">
    <x-slot:caption>{{ $product->sku }} · {{ $product->category->name }}</x-slot:caption>
    <x-slot:actions>
        @if ($archived)
            @can('manage-inventory')<x-ui.restore :product="$product" />@endcan
        @else
            @can('manage-inventory')
                <x-ui.button icon="pencil" :href="route('products.edit', $product)">Ubah produk</x-ui.button>
            @endcan
            <x-ui.button icon="arrow-up-right" :href="route('movements.create', ['product_id' => $product->id, 'type' => 'OUT'])">Keluar</x-ui.button>
            <x-ui.button primary icon="arrow-down-left" :href="route('movements.create', ['product_id' => $product->id, 'type' => 'IN'])">Masuk</x-ui.button>
        @endif
    </x-slot:actions>
    @if ($archived)
        <x-ui.panel class="ws-padded">
            <h2>Produk diarsipkan</h2>
            <p class="ws-sub">Stok 0 {{ $product->unit }} · Batas minimum {{ $product->min_stock }} {{ $product->unit }}. Pulihkan produk untuk mencatat mutasi baru.</p>
        </x-ui.panel>
    @else
        <x-ui.panel class="ws-padded">
            <div class="ws-section-head">
                <h2>Kondisi stok</h2>
                <x-ui.status :status="$product->status" />
            </div>
            <dl class="ws-metrics">
                <div><dt>Stok saat ini</dt><dd>{{ $product->stock }} {{ $product->unit }}</dd></div>
                <div><dt>Batas minimum</dt><dd>{{ $product->min_stock }}</dd></div>
                <div><dt>Keluar 7 hari</dt><dd>{{ $recommendation->keluar7 }}</dd></div>
                <div><dt>Target stok</dt><dd>{{ $recommendation->target }}</dd></div>
                <div><dt>Saran isi ulang</dt><dd>{{ $recommendation->saran }} {{ $product->unit }}</dd></div>
            </dl>
            <div class="ws-explain">
                @if ($recommendation->saran)
                    <div>
                        @if ($recommendation->keluar7)
                            <p>Cadangan tiga hari: {{ $recommendation->cadangan }} {{ $product->unit }}. Untuk mencapai target {{ $recommendation->target }} {{ $product->unit }}, tambahkan {{ $recommendation->saran }} {{ $product->unit }}.</p>
                        @else
                            <p>Belum ada barang keluar dalam tujuh hari. Saran memakai batas minimum dengan target dua kali batas tersebut.</p>
                        @endif
                    </div>
                    <x-ui.restock-action :item="$recommendation" />
                @else
                    <p>Stok di atas batas minimum. Belum perlu isi ulang.</p>
                @endif
            </div>
            <x-ui.formula />
        </x-ui.panel>
    @endif

    <x-ui.panel :title="auth()->user()->isOwner() ? 'Riwayat mutasi' : 'Riwayat mutasi saya'"
                :href="route('movements.index', ['product_id' => $product->id])" link-label="Filter riwayat">
        <x-ui.history :movements="$movements" :show-product="false" />
    </x-ui.panel>

    @can('manage-inventory')
        @unless ($archived)
            <form method="post" class="ws-archive" action="{{ route('products.destroy', $product) }}"
                  data-confirm="Arsipkan produk?" data-action="Arsipkan"
                  data-message="{{ $product->name }} tidak akan muncul dalam daftar produk aktif. Riwayat tetap tersimpan dan produk dapat dipulihkan.">
                @csrf
                @method('DELETE')
                <x-ui.button icon="archive" :disabled="$product->stock !== 0" aria-describedby="archive-note">Arsipkan produk</x-ui.button>
                <span id="archive-note" class="ws-meta">{{ $product->stock ? 'Produk hanya dapat diarsipkan jika stok nol.' : 'Riwayat tetap tersimpan saat produk diarsipkan.' }}</span>
            </form>
        @endunless
    @endcan
</x-workspace>
