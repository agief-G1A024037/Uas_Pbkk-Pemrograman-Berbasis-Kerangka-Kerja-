<x-workspace title="Detail mutasi" :back="route('movements.index')" back-label="Riwayat mutasi">
    <x-slot:caption>{{ $movement->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y · H.i.s') }} WIB</x-slot:caption>
    <x-ui.panel class="ws-padded ws-reader">
        <div class="ws-section-head">
            <div>
                <h2>{{ $movement->product->name }}</h2>
                <span class="ws-meta">{{ $movement->product->sku }}{{ $movement->product->trashed() ? ' · Diarsipkan' : '' }}</span>
            </div>
            @if (!$movement->product->trashed() || auth()->user()->isOwner())
                <a class="ws-inline" href="{{ route('products.show', $movement->product) }}">Detail produk<x-icon name="chevron-right" /></a>
            @endif
        </div>
        <dl class="ws-metrics">
            <div><dt>Stok awal</dt><dd>{{ $movement->stock_before }} {{ $movement->product->unit }}</dd></div>
            <div><dt>{{ $movement->type === 'IN' ? 'Barang masuk' : 'Barang keluar' }}</dt><dd>{{ $movement->quantity }} {{ $movement->product->unit }}</dd></div>
            <div><dt>Stok akhir</dt><dd>{{ $movement->stock_after }} {{ $movement->product->unit }}</dd></div>
        </dl>
        <dl class="ws-details">
            <div><dt>Pencatat</dt><dd>{{ $movement->user->name }}</dd></div>
            <div><dt>Catatan</dt><dd class="ws-memo">{{ $movement->note ?? 'Tidak ada catatan.' }}</dd></div>
        </dl>
    </x-ui.panel>
</x-workspace>
