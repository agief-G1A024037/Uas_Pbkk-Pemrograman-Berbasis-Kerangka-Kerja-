@php
    $selection = $products->firstWhere('id', old('product_id', request('product_id')));
    $outgoing = old('type', request('type')) === 'OUT';
    $memo = old('note');
@endphp
<x-workspace title="Catat mutasi" :back="$selection ? route('products.show', $selection) : route('dashboard')"
             :back-label="$selection ? 'Detail produk' : 'Dasbor'">
    @if ($products->isEmpty())
        <x-ui.panel><x-ui.no-products /></x-ui.panel>
    @else
        <form method="post" action="{{ route('movements.store') }}" class="ws-movement"
              data-confirm="Konfirmasi mutasi" data-action="Simpan mutasi" id="mutasi">
            @csrf
            <input type="hidden" name="request_id" value="{{ (string) Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="product_id" value="{{ $selection?->id }}">
            <input type="hidden" name="expected_stock" value="{{ $selection?->stock }}">
            <div class="ws-panel ws-editor">
                <x-ui.field label="Produk" name="product_id">
                    <div class="ws-search ws-selector">
                        <x-icon name="search" />
                        <input type="search" id="product_id" role="combobox" aria-autocomplete="list" aria-controls="pilihan-produk"
                               aria-expanded="false" autocomplete="off" placeholder="Cari nama atau SKU"
                               @error('product_id') aria-invalid="true" aria-describedby="product_id-error" @enderror
                               value="{{ $selection ? $selection->name.' · '.$selection->sku : '' }}" required>
                        <div class="ws-options" hidden>
                            <ul id="pilihan-produk" role="listbox" aria-label="Produk aktif">
                                @foreach ($products as $product)
                                    <li role="option" id="pilihan-{{ $product->id }}" data-id="{{ $product->id }}"
                                        data-name="{{ $product->name }}" data-sku="{{ $product->sku }}" data-stock="{{ $product->stock }}"
                                        data-unit="{{ $product->unit }}" data-min="{{ $product->min_stock }}">
                                        <span>{{ $product->name }}<span class="ws-meta">{{ $product->sku }}</span></span>
                                        <span>{{ $product->stock }} {{ $product->unit }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <p role="status" hidden>Tidak ada produk yang sesuai.</p>
                        </div>
                    </div>
                </x-ui.field>

                <fieldset class="ws-switch">
                    <legend>Jenis mutasi</legend>
                    <label>
                        <input type="radio" name="type" value="IN" @checked(!$outgoing)>
                        <span><x-icon name="arrow-down-left" />Masuk</span>
                    </label>
                    <label>
                        <input type="radio" name="type" value="OUT" @checked($outgoing)>
                        <span><x-icon name="arrow-up-right" />Keluar</span>
                    </label>
                </fieldset>

                <x-ui.field label="Jumlah" name="quantity">
                    <div class="ws-quantity">
                        <input type="number" id="quantity" name="quantity" min="1" step="1" max="{{ App\Models\Product::MAX_STOCK }}"
                               inputmode="numeric" placeholder="0" required
                               value="{{ is_scalar(old('quantity', request('quantity'))) ? old('quantity', request('quantity')) : '' }}"
                               aria-describedby="quantity-info @error('quantity') quantity-error @enderror">
                        <span data-unit-label>{{ $selection?->unit }}</span>
                    </div>
                    <span class="ws-meta" id="quantity-info">Isi sesuai jumlah barang yang benar-benar diterima atau dikeluarkan.</span>
                </x-ui.field>

                <x-ui.field label="Catatan (opsional)" name="note">
                    <textarea id="note" name="note" maxlength="500" rows="3" placeholder="Contoh: pengiriman pagi"
                              @error('note') aria-invalid="true" aria-describedby="note-error" @enderror>{{ is_string($memo) ? $memo : '' }}</textarea>
                </x-ui.field>
            </div>
            <aside class="ws-panel ws-padded ws-preview">
                <h2>Pratinjau stok</h2>
                <div aria-live="polite" aria-atomic="true">
                    <p class="ws-sub" data-placeholder>Pilih produk untuk melihat perubahan stok.</p>
                    <div data-preview hidden>
                        <p data-product></p>
                        <dl class="ws-details">
                            <div><dt>Batas minimum</dt><dd data-minimum></dd></div>
                            <div><dt>Stok saat ini</dt><dd data-before></dd></div>
                            <div><dt data-type></dt><dd data-amount></dd></div>
                            <div class="ws-balance"><dt>Stok akhir</dt><dd data-after></dd></div>
                            <div><dt>Status akhir</dt><dd data-status></dd></div>
                        </dl>
                        <p class="ws-error" data-warning hidden><x-icon name="circle-alert" /><span></span></p>
                    </div>
                </div>
                <x-ui.button primary>Periksa mutasi</x-ui.button>
            </aside>
        </form>
    @endif
</x-workspace>
