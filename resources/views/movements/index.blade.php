<x-workspace title="Riwayat mutasi">
    <x-slot:caption>{{ $movements->total() }} mutasi · {{ auth()->user()->isOwner() ? 'Semua petugas' : 'Catatan saya' }}</x-slot:caption>
    <x-slot:actions>
        <x-ui.button primary icon="plus" :href="route('movements.create')">Catat mutasi</x-ui.button>
    </x-slot:actions>

    <form class="ws-filters" method="get" action="{{ route('movements.index') }}">
        <x-ui.input type="date" name="start" label="Dari (WIB)" :value="request('start')" />
        <x-ui.input type="date" name="end" label="Sampai (WIB)" :value="request('end')" />
        <x-ui.field label="Jenis" name="type">
            <select name="type" id="type">
                <option value="">Semua jenis</option>
                <option value="IN" @selected(request('type') === 'IN')>Masuk</option>
                <option value="OUT" @selected(request('type') === 'OUT')>Keluar</option>
            </select>
        </x-ui.field>
        <x-ui.field label="Produk" name="product_id" class="ws-grow">
            <select name="product_id" id="product_id">
                <option value="">Semua produk</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>
                        {{ $product->name }} · {{ $product->sku }}{{ $product->trashed() ? ' (arsip)' : '' }}
                    </option>
                @endforeach
            </select>
        </x-ui.field>
        <div class="ws-actions">
            <x-ui.button>Terapkan</x-ui.button>
            @if (request()->anyFilled(['start', 'end', 'type', 'product_id']))
                <a class="ws-reset" href="{{ route('movements.index') }}">Atur ulang</a>
            @endif
        </div>
    </form>

    <x-ui.panel><x-ui.history :movements="$movements" /></x-ui.panel>
</x-workspace>
