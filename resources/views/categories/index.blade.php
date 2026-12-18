<x-workspace title="Kategori">
    <x-slot:caption>Jumlah produk mencakup produk aktif dan arsip.</x-slot:caption>
    <x-slot:actions>
        <x-ui.button primary type="button" icon="plus" data-category="" data-url="{{ route('categories.store') }}">Tambah kategori</x-ui.button>
    </x-slot:actions>
    <x-ui.panel>
        @if ($categories->isEmpty())
            <x-ui.empty icon="tags">Belum ada kategori. Pilih Tambah kategori untuk memulai.</x-ui.empty>
        @else
            <x-ui.table label="Daftar kategori" :columns="['Nama kategori', 'Jumlah produk', 'Tindakan']">
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td data-label="Jumlah produk">{{ $category->products_count }}</td>
                        <td>
                            <div class="ws-actions">
                                <x-ui.button icon="pencil" type="button" data-category="{{ $category->id }}" data-name="{{ $category->name }}"
                                            data-url="{{ route('categories.update', $category) }}" aria-label="Ubah {{ $category->name }}">Ubah</x-ui.button>
                                <form action="{{ route('categories.destroy', $category) }}" method="post" data-confirm="Hapus kategori?"
                                      data-message="Kategori {{ $category->name }} akan dihapus secara permanen." data-action="Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button icon="trash-2" :disabled="$category->products_count > 0"
                                        aria-label="Hapus {{ $category->name }}" :title="$category->products_count ? 'Masih terhubung dengan produk' : 'Hapus kategori'">Hapus</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.panel>
    <p class="ws-sub">Kategori hanya dapat dihapus jika tidak terhubung dengan produk apa pun.</p>
    <dialog class="ws-dialog" id="kategori" aria-labelledby="judul-kategori" @error('name') data-reopen @enderror>
        <form method="post" action="{{ route('categories.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="editing" value="{{ is_scalar(old('editing')) ? old('editing') : '' }}">
            <h2 id="judul-kategori">Tambah kategori</h2>
            <x-ui.input name="name" label="Nama kategori" required maxlength="80" autofocus placeholder="Contoh: Minuman" />
            <div class="ws-actions">
                <x-ui.button type="button" data-close>Batal</x-ui.button>
                <x-ui.button primary>Simpan kategori</x-ui.button>
            </div>
        </form>
    </dialog>
</x-workspace>
