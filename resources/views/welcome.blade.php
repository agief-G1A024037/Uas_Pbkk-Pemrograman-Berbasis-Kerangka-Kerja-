<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#000000">
    <title>RuangStok — Inventaris dan pengingat isi ulang</title>
    <meta name="description" content="Catat barang masuk dan keluar, pantau batas stok, dan tentukan prioritas isi ulang toko Anda.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing">
    <header class="landing-nav page-width">
        <a class="brand-link" href="{{ route('home') }}" aria-label="Beranda RuangStok"><x-brand /></a>
        <nav aria-label="Navigasi utama">
            <a href="#bantuan">Bantuan</a>
            <a href="#masuk" class="public-btn compact">Masuk</a>
        </nav>
    </header>
    <main>
        <section class="hero" aria-labelledby="headline">
            <div class="hero-content">
                <h1 id="headline">Tahu kapan stok perlu diisi.</h1>
                <p>Catat barang masuk dan keluar, lalu lihat produk yang perlu dibeli.</p>
                @include('auth.login')
            </div>
        </section>

        <div class="page-width public-content">
            <section aria-labelledby="contoh" class="examples">
                <div class="example-heading">
                    <h2 id="contoh">Contoh prioritas isi ulang</h2>
                    <div class="slider-controls">
                        <button type="button" aria-label="Contoh sebelumnya" aria-controls="prioritas" data-slide="-1" disabled>
                            <x-icon name="chevron-left" size="24" />
                        </button>
                        <button type="button" aria-label="Contoh selanjutnya" aria-controls="prioritas" data-slide="1">
                            <x-icon name="chevron-right" size="24" />
                        </button>
                    </div>
                </div>
                <ol id="prioritas" aria-label="Contoh produk fiktif menurut prioritas" tabindex="0">
                    @foreach (['Beras pulen', 'Kopi bubuk', 'Minyak goreng', 'Teh melati', 'Mi goreng', 'Gula pasir', 'Biskuit', 'Susu'] as $name)
                        <li>
                            <div class="packshot" role="img" aria-label="{{ $name }}"></div>
                            <span aria-hidden="true">{{ $loop->iteration }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section aria-labelledby="fitur">
                <h2 id="fitur">Fitur RuangStok</h2>
                <div class="benefits">
                    @foreach ([
                        ['arrow-left-right', 'Catat pergerakan', 'Periksa stok sebelum dan sesudah barang masuk atau keluar, lalu simpan mutasinya.'],
                        ['package-open', 'Pantau batas stok', 'Lihat produk yang habis atau menipis begitu stok mencapai batas minimum.'],
                        ['calculator', 'Hitung isi ulang', 'Tentukan jumlah yang perlu dibeli dari batas minimum dan barang keluar tujuh hari terakhir.'],
                        ['history', 'Telusuri riwayat', 'Cari catatan barang masuk dan keluar berdasarkan tanggal, produk, atau jenis mutasi.'],
                    ] as [$icon, $title, $description])
                        <article>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                            <x-icon :name="$icon" size="44" />
                        </article>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="bantuan" class="faq">
                <h2 id="bantuan">Pertanyaan yang sering diajukan</h2>
                @foreach ([
                    'Kapan peringatan stok muncul?' => 'Produk berstatus Menipis jika stoknya sama dengan atau di bawah batas minimum. Saat stok mencapai nol, statusnya menjadi Habis dan produk masuk ke urutan teratas. Peringatan hilang saat stok sudah di atas batas minimum.',
                    'Bagaimana saran isi ulang dihitung?' => 'RuangStok menjumlahkan barang keluar hari ini dan enam hari sebelumnya menurut WIB. Cadangan tiga hari dihitung dari jumlah itu dikali 3, dibagi 7, lalu dibulatkan ke atas. Target stok adalah batas minimum ditambah nilai yang lebih besar antara cadangan dan batas minimum. Saran isi ulang adalah selisih target dan stok saat ini. Jika belum ada barang keluar, targetnya dua kali batas minimum.',
                    'Apa perbedaan akses pemilik dan staf?' => 'Keduanya dapat melihat stok, memeriksa saran isi ulang, dan mencatat mutasi. Staf hanya dapat membaca riwayatnya sendiri. Pemilik dapat melihat semua riwayat, mengelola produk dan kategori, serta mengatur batas minimum.',
                    'Bagaimana cara mencatat barang yang diterima?' => 'Buka Isi ulang dan pilih Catat barang masuk. Sesuaikan jumlah dengan barang yang benar-benar diterima, periksa saldo baru, lalu konfirmasi. Jika barang baru diterima sebagian dan stok belum melewati batas minimum, produk tetap ada di antrean.',
                ] as $question => $answer)
                    <details name="bantuan">
                        <summary>{{ $question }}<x-icon name="plus" size="36" /></summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
                <div class="closing">
                    <a href="#masuk" class="public-btn">Masuk ke RuangStok <x-icon name="chevron-right" size="28" /></a>
                </div>
            </section>
        </div>
    </main>
    <footer class="landing-footer page-width">
        <nav aria-label="Tautan halaman">
            <a href="#masuk">Masuk</a>
            <a href="#contoh">Contoh</a>
            <a href="#fitur">Fitur</a>
            <a href="#bantuan">Bantuan</a>
        </nav>
        <p>© {{ now('Asia/Jakarta')->year }} RuangStok</p>
    </footer>
</body>
</html>
