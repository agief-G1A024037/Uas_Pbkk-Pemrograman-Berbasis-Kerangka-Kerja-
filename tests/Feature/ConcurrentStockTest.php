<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentStockTest extends TestCase
{
    public function test_t12_dua_proses_php_bersaing_mengeluarkan_stok_yang_sama(): void
    {
        // Setiap proses perlu koneksi sendiri ke berkas yang sama; :memory: tidak bisa dibagikan.
        $path = tempnam(sys_get_temp_dir(), 'rs-');
        $this->assertNotFalse($path);
        $workers = [];

        try {
            config(['database.connections.sqlite.database' => $path, 'database.connections.sqlite.url' => null]);
            DB::purge('sqlite');
            DB::setDefaultConnection('sqlite');
            $this->assertSame($path, DB::connection()->getDatabaseName());
            $this->artisan('migrate')->assertExitCode(0);

            $user = User::forceCreate([
                'name' => 'Petugas Uji', 'email' => 'uji@paralel.test', 'role' => 'staff', 'password' => Str::random(32),
            ]);
            $product = Product::create([
                'name' => 'Beras', 'category_id' => Category::create(['name' => 'Pangan'])->id,
                'sku' => 'BRS', 'unit' => 'karung', 'min_stock' => 5,
            ]);
            app(StockService::class)->record($user, [
                'product_id' => $product->id, 'type' => 'IN', 'quantity' => 8, 'expected_stock' => 0,
                'request_id' => (string) Str::uuid(), 'note' => null,
            ]);

            foreach ([1, 2] as $id) {
                $worker = new Process([
                    PHP_BINARY, base_path('tests/Support/parallel-out.php'), $path, $id,
                ], base_path(), ['APP_ENV' => 'testing', 'DB_DATABASE' => $path, 'DB_CONNECTION' => 'sqlite', 'DB_URL' => '']);
                $worker->start();
                $workers[] = $worker;
            }
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput().$worker->getOutput());
                $results[] = trim($worker->getOutput());
            }
            $this->assertEqualsCanonicalizing(['tersimpan', 'konflik'], $results);
            $this->assertSame(3, $product->refresh()->stock);
            $this->assertDatabaseCount('stock_movements', 2);
            $this->assertDatabaseHas('stock_movements', ['type' => 'OUT', 'stock_before' => 8, 'stock_after' => 3]);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop();
            }
            DB::purge('sqlite');
            foreach ([$path, $path.'.1', $path.'.2'] as $temporary) {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }
    }
}
