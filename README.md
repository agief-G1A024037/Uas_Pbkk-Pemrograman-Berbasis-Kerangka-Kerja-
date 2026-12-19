# RuangStok

**UAS PBKK — Pemrograman Berbasis Kerangka Kerja**

[Unduh presentasi RuangStok dengan catatan pembicara](docs/RuangStok-UAS-PBKK.pptx)

Aplikasi inventaris satu lokasi untuk toko fiktif **Warung Pagi**. Catat barang masuk dan keluar, lihat produk yang mencapai batas minimum, lalu konfirmasikan penerimaan sesuai jumlah yang benar-benar datang. Seluruh data awal sintetis.

## Mulai di Windows PowerShell

Jalankan dari akar proyek. Gunakan PHP dengan ekstensi PDO SQLite, mbstring, OpenSSL, XML, fileinfo dan zip, Composer 2, Node.js beserta npm, serta browser modern dengan JavaScript aktif. Versi yang diuji: PHP 8.2.12, SQLite 3.39.2 melalui PDO, Composer 2.10.2, Laravel 12.77.0, Node.js 24.14.1, npm 11.11.0, Vite 6.4.6 dan PHPUnit 11.5.58.

Instalasi pertama dari salinan bersih:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
php artisan migrate --seed
php artisan demo:passwords
npm.cmd ci
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Untuk penggunaan berikutnya cukup jalankan kembali perintah server. Tidak perlu membuat kunci, melakukan seed, atau mengubah kata sandi lagi. Untuk mengembangkan CSS/JS, jalankan `npm.cmd run dev` di terminal kedua. Build dan dev juga menyiapkan sprite ikon lokal. Tidak diperlukan layanan basis data atau API eksternal.

### Akun lokal

| Email | Variabel kata sandi saat seed pertama | Akses |
|---|---|---|
| `pemilik@warungpagi.test` | `DEMO_OWNER_PASSWORD` | Kelola kategori, produk, minimum, arsip, pemulihan dan seluruh riwayat. |
| `staf@warungpagi.test` | `DEMO_STAFF_PASSWORD` | Lihat produk aktif, ringkasan toko dan saran, tetapi hanya riwayat sendiri. |

Keduanya dapat mencatat mutasi. Tidak ada pendaftaran atau pemilih peran. Masukkan email, pilih **Lanjutkan**, isi kata sandi, lalu **Masuk**.

Jika akun dibuat dari konfigurasi lokal, buka `.env` (bukan `.env.example`). Salin hanya nilai setelah tanda `=` pada baris yang sesuai di atas, tanpa nama variabel, tanda kutip, atau spasi tambahan. Jika kata sandi sudah diganti lewat terminal, gunakan kata sandi baru. Mengedit `.env` atau menjalankan seed lagi tidak mengubah akun yang sudah ada.

- `php artisan demo:passwords` meminta kata sandi masing-masing akun secara tersembunyi, dua kali (minimal 12 karakter, maksimal 72 bita). Gunakan terminal interaktif lokal.
- Alternatif: isi `DEMO_OWNER_PASSWORD` dan `DEMO_STAFF_PASSWORD` di `.env` **sebelum** seed pertama. Jika kosong, seeder membuat kata sandi acak; tentukan sendiri lewat perintah di atas. Perintah itu memperbarui hash di basis data, bukan isi `.env`.
- `php artisan db:seed` tidak menimpa kata sandi atau mengulang transaksi yang sudah ada. Contoh inventaris ditambahkan hanya bila belum ada produk, termasuk arsip. Basis data persisten ada di `database/database.sqlite`; jangan gunakan `migrate:fresh` pada data yang ingin dipertahankan. Jangan unggah basis data, log atau `.env`.

## Demo isi ulang

Lakukan pada data awal saat pengeluaran contoh masih dalam tujuh hari kalender WIB:

1. **Produk** → cari `KOP-001` (Kopi Bubuk 200 g). Stok 8 bungkus, minimum 5, keluar tujuh hari 10.
2. Pilih **Keluar** dan isi jumlah 4. Pratinjau menunjukkan stok akhir 4 bungkus dengan status **Menipis**. Pilih **Periksa mutasi**, lalu **Simpan mutasi**. Total keluar menjadi 14, cadangan 6, target 11, saran 7.
3. Di **Isi ulang**, pilih **Catat barang masuk** pada kopi. Produk dan jumlah terisi, tetapi stok belum berubah. Periksa penerimaan 7 bungkus, lalu konfirmasi. Stok menjadi 11 dan produk keluar dari antrean. Jika hanya menerima sebagian, ubah jumlah sebelum menyimpan.
4. Lihat **Riwayat** dan filter berdasarkan produk, jenis atau tanggal WIB. Coba masuk sebagai staf untuk memeriksa perbedaan akses.

## Struktur dan aturan

Laravel menyatukan sesi, CSRF, pembatasan login, validasi, Gate dan migrasi dalam satu aplikasi MVC. [Rute publik](routes/web.php) dan [rute inventaris](routes/inventory.php) memanggil [controller](app/Http/Controllers/) dengan [validasi permintaan](app/Http/Requests/). [Model Eloquent](app/Models/) mengatur relasi dan cakupan riwayat; [komponen Blade](resources/views/components/) merender antarmuka. Waktu disimpan sebagai UTC, ditampilkan dan disaring dalam Asia/Jakarta.

Mengganti angka stok langsung lebih singkat, tetapi menghilangkan keterangan siapa yang mengubahnya dan berapa yang keluar. Karena itu setiap produk dimulai dari nol. [StockService](app/Services/StockService.php) memeriksa UUID, produk aktif, ketersediaan dan saldo pratinjau melalui pembaruan bersyarat. Saldo dan mutasi disimpan dalam satu transaksi SQLite. Konflik memerlukan konfirmasi ulang; kegagalan pencatatan membatalkan perubahan saldo. Mengubah minimum tidak membuat mutasi.

[RestockService](app/Services/RestockService.php) mengagregasi OUT seluruh toko sejak pukul 00.00 WIB enam hari lalu sampai sekarang. Habis didahulukan, lalu rasio stok/minimum terkecil, jumlah keluar terbesar dan SKU menaik. Untuk stok ≤ minimum, target = minimum + nilai terbesar antara minimum dan pembulatan ke atas dari (3 × keluar / 7). Saran = target − stok; untuk produk Aman, saran selalu 0. Cadangan tiga hari adalah asumsi operasional, bukan ramalan permintaan.

Diagram: [hak akses](diagram/01-kebutuhan-dan-akses.mmd), [alur mutasi](diagram/02-alur-stok.mmd), [ERD](diagram/03-erd.mmd). Ikon Lucide disertai lisensinya dalam sprite hasil build. [Gambar kemasan dan prompt](resources/images/README.md) dibuat khusus dengan ImageGen.

## Pemeriksaan teknis

```powershell
php artisan test
php vendor/bin/pint --test
composer validate --no-check-publish
npm.cmd test
npm.cmd run build
```

[Tes JavaScript](tests/js/movement-preview.test.js) memeriksa status akhir, batas stok dan jumlah yang tidak valid. Perintah `npm.cmd test` memakai modul bawaan Node.js dan tidak membutuhkan server Laravel.

[Pengujian integrasi](tests/Feature/) mencakup T01–T13, termasuk batas waktu WIB, pembatasan percobaan masuk, akses langsung, integritas mutasi, kegagalan INSERT, paginasi dan seed berulang. PHPUnit menggunakan SQLite dalam memori. Uji konkurensi memakai berkas sementara terpisah dan dua proses PHP yang membaca saldo sama sebelum menulis. Jangan memakai cache konfigurasi ketika menjalankan tes. Bila pernah dibuat, jalankan `php artisan config:clear` dahulu. Evaluasi pada Bab 5 laporan UAS menggunakan simulasi AI dengan data sintetis tanpa peserta manusia.

Hasil verifikasi lokal mencakup **18 tes Laravel dengan 519 asersi dan 8 tes JavaScript, semuanya lulus**. Di Chrome, halaman publik, login gagal, kedua dasbor, produk, pratinjau dan konfirmasi mutasi, antrean serta riwayat diperiksa pada 1440 × 900, 820 × 1180 dan 390 × 844. Alur kopi 8 → 4 → 11 dijalankan di basis data uji terpisah supaya data awal aplikasi tetap bisa didemokan.
