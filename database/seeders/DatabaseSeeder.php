<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DatabaseSeeder extends Seeder
{
    public const ACCOUNTS = [
        'owner' => ['Dini Pratiwi', 'pemilik@warungpagi.test'],
        'staff' => ['Bayu Saputra', 'staf@warungpagi.test'],
    ];

    // SKU, nama, kategori, satuan, minimum, penerimaan, pengeluaran, jam sejak keluar.
    private const PRODUCTS = [
        ['KOP-001', 'Kopi Bubuk 200 g', 'Minuman', 'bungkus', 5, 18, 10, 8],
        ['MIE-001', 'Mi Goreng 85 g', 'Makanan Instan', 'bungkus', 12, 36, 36, 2],
        ['GUL-001', 'Gula Pasir 1 kg', 'Sembako', 'bungkus', 6, 15, 12, 4],
        ['TEH-001', 'Teh Celup 25 Kantong', 'Minuman', 'kotak', 5, 10, 5, 6],
        ['MIN-001', 'Minyak Goreng 1 L', 'Sembako', 'pouch', 8, 24, 22, 5],
        ['BRS-001', 'Beras Pandan Wangi 5 kg', 'Sembako', 'karung', 4, 12, 3, 11],
        ['SUS-001', 'Susu UHT 250 ml', 'Minuman', 'kotak', 10, 20, 20, 14],
        ['TPT-001', 'Tepung Terigu 1 kg', 'Sembako', 'bungkus', 4, 14, 5, 210],
        ['KCP-001', 'Kecap Manis 275 ml', 'Bumbu Dapur', 'botol', 3, 7, 0, 0],
        ['GRM-001', 'Garam Halus 250 g', 'Bumbu Dapur', 'bungkus', 5, 3, 0, 0],
        ['SBL-001', 'Saus Sambal 340 ml', 'Bumbu Dapur', 'botol', 4, 18, 10, 18],
        ['MIE-002', 'Mi Kuah Soto 75 g', 'Makanan Instan', 'bungkus', 10, 45, 16, 20],
        ['BIS-001', 'Biskuit Kelapa 150 g', 'Camilan', 'bungkus', 6, 24, 6, 26],
        ['KRG-001', 'Keripik Singkong 100 g', 'Camilan', 'bungkus', 6, 12, 9, 27],
        ['AIR-001', 'Air Mineral 600 ml', 'Minuman', 'botol', 12, 48, 14, 32],
    ];

    public function run(StockService $stocks): void
    {
        DB::transaction(function () use ($stocks) {
            foreach (self::ACCOUNTS as $role => [$name, $email]) {
                $users[$role] = User::where('email', $email)->first()
                    ?? $this->createAccount($role, $name, $email);
            }

            // Jangan menambah ulang produk yang telah diubah SKU, diarsipkan,
            // atau membuat contoh baru di tengah inventaris yang sudah dipakai.
            if (Product::withTrashed()->exists()) {
                return;
            }

            $now = now()->toImmutable();
            foreach (self::PRODUCTS as $index => [$sku, $name, $category, $unit, $minimum, $in, $out, $hours]) {
                $product = Product::create([
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'sku' => $sku,
                    'name' => $name,
                    'unit' => $unit,
                    'min_stock' => $minimum,
                ]);

                $received = $now->subHours(max(36 + $index, $hours + 12));
                Carbon::withTestNow($received, fn () => $stocks->record($users['owner'], [
                    'product_id' => $product->id, 'request_id' => (string) Str::uuid(),
                    'type' => 'IN', 'quantity' => $in, 'expected_stock' => 0,
                    'note' => 'Penerimaan awal',
                ]));
                if ($out > 0) {
                    $actor = $index % 3 === 0 ? $users['owner'] : $users['staff'];
                    Carbon::withTestNow($now->subHours($hours), fn () => $stocks->record($actor, [
                        'product_id' => $product->id, 'request_id' => (string) Str::uuid(),
                        'type' => 'OUT', 'quantity' => $out, 'expected_stock' => $in,
                        'note' => 'Penjualan toko',
                    ]));
                }
            }
        });
        $this->command?->info('Akun Warung Pagi tersedia. Atur ulang kata sandi lokal dengan php artisan demo:passwords.');
    }

    private function createAccount(string $role, string $name, string $email): User
    {
        $key = 'DEMO_'.strtoupper($role).'_PASSWORD';
        $password = env($key) ?: Str::random(40);
        if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException("{$key} harus berisi minimal 12 karakter dan maksimal 72 bita.");
        }

        return User::forceCreate(compact('name', 'email', 'role', 'password'));
    }
}
