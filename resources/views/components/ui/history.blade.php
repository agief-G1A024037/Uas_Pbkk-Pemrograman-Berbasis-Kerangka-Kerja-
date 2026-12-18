@props(['movements', 'showProduct' => true])
@if ($movements->isNotEmpty())
    @php($columns = ['Waktu (WIB)', ...($showProduct ? ['Produk'] : []), 'Mutasi', 'Stok awal / akhir', 'Pencatat', 'Catatan'])
    <x-ui.table label="Riwayat mutasi" :columns="$columns" class="ws-history">
        @foreach ($movements as $entry)
            <tr>
                <td>
                    <a class="ws-history-link" href="{{ route('movements.show', $entry) }}" aria-label="Detail mutasi {{ $entry->product->name }}, {{ $entry->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB">
                        <span>{{ $entry->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}
                            <span class="ws-meta">{{ $entry->created_at->timezone('Asia/Jakarta')->format('H.i.s') }} WIB</span>
                        </span>
                        <x-icon name="chevron-right" />
                    </a>
                </td>
                @if ($showProduct)
                    <td data-label="Produk">
                        <div>{{ $entry->product->name }}<span class="ws-meta">{{ $entry->product->sku }}</span></div>
                    </td>
                @endif
                <td data-label="Mutasi">
                    <div>
                        <span class="ws-direction"><x-icon :name="$entry->type === 'IN' ? 'arrow-down-left' : 'arrow-up-right'" />{{ $entry->type === 'IN' ? 'Masuk' : 'Keluar' }}</span>
                        <span class="ws-meta">{{ $entry->quantity }} {{ $entry->product->unit }}</span>
                    </div>
                </td>
                <td data-label="Stok awal / akhir">{{ $entry->stock_before }} / {{ $entry->stock_after }}</td>
                <td data-label="Pencatat">{{ $entry->user->name }}</td>
                <td data-label="Catatan" class="ws-memo">{{ $entry->note ?? '—' }}</td>
            </tr>
        @endforeach
    </x-ui.table>
@elseif ($showProduct && request()->anyFilled(['start', 'end', 'type', 'product_id', 'page']))
    <x-ui.empty icon="search">Tidak ada mutasi yang sesuai. <a href="{{ route('movements.index') }}">Hapus filter</a></x-ui.empty>
@else
    <x-ui.empty icon="history">Belum ada mutasi yang tercatat.</x-ui.empty>
@endif
<x-ui.pagination :items="$movements" />
