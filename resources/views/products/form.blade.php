@php
    $editing = $product->exists;
    $returnUrl = $editing ? route('products.show', $product) : route('products.index');
@endphp
<x-workspace :title="$editing ? 'Ubah produk' : 'Tambah produk'" :back="$returnUrl" :back-label="$editing ? 'Detail produk' : 'Produk'">
    @if ($categories->isEmpty())
        <x-ui.panel>
            <x-ui.empty icon="tags">
                Belum ada kategori. <a href="{{ route('categories.index') }}">Buat kategori</a> sebelum menambahkan produk.
            </x-ui.empty>
        </x-ui.panel>
    @else
        <form method="post" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" class="ws-editor ws-panel">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-ui.input name="name" label="Nama produk" :value="$product->name" required maxlength="120" placeholder="Contoh: Kopi Bubuk 200 g" />
            <div class="ws-pair">
                <x-ui.input name="sku" label="SKU" :value="$product->sku" required maxlength="40" placeholder="Contoh: KOP-200" autocapitalize="characters" />
                <x-ui.field label="Kategori" name="category_id">
                    <select name="category_id" id="category_id" required @error('category_id') aria-invalid="true" aria-describedby="category_id-error" @enderror>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </x-ui.field>
            </div>
            <div class="ws-pair">
                @if ($fixedUnit)
                    <x-ui.field label="Satuan" name="unit" hint="Satuan terkunci karena sudah ada mutasi.">
                        <input id="unit" name="unit" readonly value="{{ $product->unit }}" aria-describedby="unit-hint">
                    </x-ui.field>
                @else
                    <x-ui.input name="unit" label="Satuan" :value="$product->unit" required maxlength="32" placeholder="Contoh: bungkus" />
                @endif
                <x-ui.input name="min_stock" type="number" label="Batas minimum" :value="$product->min_stock" required min="1"
                            :max="App\Models\Product::MAX_MIN_STOCK" inputmode="numeric" hint="Peringatan muncul saat stok mencapai batas ini." />
            </div>
            <p class="ws-note">{{ $editing ? "Stok saat ini: {$product->stock} {$product->unit}. Perubahan stok dicatat lewat mutasi." : 'Stok awal selalu nol. Catat barang masuk setelah produk disimpan.' }}</p>
            <div class="ws-actions">
                <x-ui.button primary>{{ $editing ? 'Simpan perubahan' : 'Simpan produk' }}</x-ui.button>
                <x-ui.button :href="$returnUrl">Batal</x-ui.button>
            </div>
        </form>
    @endif
</x-workspace>
