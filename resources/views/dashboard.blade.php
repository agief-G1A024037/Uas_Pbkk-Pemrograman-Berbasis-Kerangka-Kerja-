<x-workspace title="Warung Pagi">
    <x-slot:caption>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</x-slot:caption>
    <x-slot:actions>
        <x-ui.button primary icon="plus" :href="route('movements.create')">Catat mutasi</x-ui.button>
    </x-slot:actions>

    <section class="ws-stats" aria-label="Ringkasan stok">
        @foreach (['total' => 'boxes', 'Aman' => 'circle-check', 'Menipis' => 'triangle-alert', 'Habis' => 'package-open'] as $key => $icon)
            <a class="ws-stat" href="{{ route('products.index', $key === 'total' ? [] : ['status' => $key]) }}">
                <span><x-icon :name="$icon" />{{ $key === 'total' ? 'Total produk aktif' : $key }}</span>
                <span class="ws-stat-number">{{ number_format($counts[$key], 0, ',', '.') }}<x-icon name="chevron-right" /></span>
            </a>
        @endforeach
    </section>

    <div class="ws-dash">
        <x-ui.panel title="Prioritas isi ulang" :href="route('restock.index')">
            @if ($queue->isNotEmpty())
                <x-ui.table :columns="['Produk', 'Status', 'Stok / Min.', 'Saran']" label="Produk prioritas">
                    @foreach ($queue as $item)
                        <tr>
                            <td>
                                <a class="ws-title-link" href="{{ route('products.show', $item) }}">{{ $item->name }}</a>
                                <span class="ws-meta">{{ $item->sku }}</span>
                            </td>
                            <td data-label="Status"><x-ui.status :status="$item->status" /></td>
                            <td data-label="Stok / Min.">{{ $item->stock }} / {{ $item->min_stock }}</td>
                            <td data-label="Saran">{{ $item->saran }} {{ $item->unit }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @elseif (!$counts['total'])
                <x-ui.no-products />
            @else
                <x-ui.empty icon="circle-check">Semua produk aktif berada di atas batas minimum.</x-ui.empty>
            @endif
        </x-ui.panel>

        <x-ui.panel :title="auth()->user()->isOwner() ? 'Aktivitas terakhir' : 'Aktivitas saya'" :href="route('movements.index')">
            <div class="ws-activity">
                @forelse ($movements as $entry)
                    <a href="{{ route('movements.show', $entry) }}">
                        <x-icon :name="$entry->type === 'IN' ? 'arrow-down-left' : 'arrow-up-right'" />
                        <span>
                            {{ $entry->product->name }}
                            <span class="ws-meta">{{ $entry->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i') }} WIB · {{ $entry->user->name }}</span>
                        </span>
                        <span class="ws-amount">{{ $entry->type === 'IN' ? '+' : '−' }}{{ $entry->quantity }}<span class="ws-meta">{{ $entry->type === 'IN' ? 'Masuk' : 'Keluar' }}</span></span>
                    </a>
                @empty
                    <x-ui.empty icon="history">Belum ada mutasi yang tercatat.</x-ui.empty>
                @endforelse
            </div>
        </x-ui.panel>
    </div>
</x-workspace>
