<x-workspace title="Antrean isi ulang">
    <x-slot:caption>{{ $queue->count() }} produk perlu diisi ulang</x-slot:caption>
    <x-slot:actions>
        <x-ui.button primary icon="plus" :href="route('movements.create')">Catat mutasi</x-ui.button>
    </x-slot:actions>

    @if ($queue->isNotEmpty())
        <x-ui.formula />
        <x-ui.panel>
            <x-ui.table label="Urutan prioritas isi ulang" class="ws-queue" :columns="['Produk', 'Status', 'Stok / Min.', 'Keluar 7 hari', 'Target', 'Saran', 'Penerimaan']">
                @foreach ($queue as $item)
                    <tr>
                        <td>
                            <a class="ws-title-link" href="{{ route('products.show', $item) }}">{{ $item->name }}</a>
                            <span class="ws-meta">{{ $item->sku }}</span>
                        </td>
                        <td data-label="Status"><x-ui.status :status="$item->status" /></td>
                        <td data-label="Stok / Min.">{{ $item->stock }} / {{ $item->min_stock }}</td>
                        <td data-label="Keluar 7 hari">
                            <div>{{ $item->keluar7 }}
                                @if (!$item->keluar7)<span class="ws-meta">Saran berdasarkan batas minimum.</span>@endif
                            </div>
                        </td>
                        <td data-label="Target">{{ $item->target }}</td>
                        <td data-label="Saran">{{ $item->saran }} {{ $item->unit }}</td>
                        <td><x-ui.restock-action :item="$item" /></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.panel>
    @elseif (!$hasProducts)
        <x-ui.panel><x-ui.no-products /></x-ui.panel>
    @else
        <x-ui.panel><x-ui.empty icon="circle-check">Semua produk aktif berada di atas batas minimum.</x-ui.empty></x-ui.panel>
    @endif
</x-workspace>
