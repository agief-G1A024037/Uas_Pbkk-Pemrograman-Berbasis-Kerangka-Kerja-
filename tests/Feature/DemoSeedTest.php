<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\RestockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\InventoryTestCase;

class DemoSeedTest extends InventoryTestCase
{
    public function test_perintah_lokal_mengatur_kedua_kata_sandi_tanpa_mengubah_riwayat(): void
    {
        $this->seed();
        $before = StockMovement::orderBy('id')->get()->toArray();
        $command = $this->artisan('demo:passwords');
        foreach (DatabaseSeeder::ACCOUNTS as [, $email]) {
            $passwords[$email] = Str::random(24);
            $command->expectsQuestion("Kata sandi baru untuk {$email} (minimal 12 karakter, maksimal 72 bita)", $passwords[$email])
                ->expectsQuestion('Ulangi kata sandi', $passwords[$email]);
        }
        $command->assertSuccessful()->run();
        foreach ($passwords as $email => $password) {
            $this->assertTrue(Hash::check($password, User::where('email', $email)->sole()->password));
        }
        $this->assertSame($before, StockMovement::orderBy('id')->get()->toArray());
    }

    public function test_seed_demo_dapat_diulang_tanpa_mengganti_kata_sandi_dan_transaksi(): void
    {
        $this->seed();

        $owner = User::where('email', 'pemilik@warungpagi.test')->sole();
        $staff = User::where('email', 'staf@warungpagi.test')->sole();
        $this->assertSame('owner', $owner->role);
        $this->assertSame('staff', $staff->role);
        $this->assertGreaterThanOrEqual(4, Category::count());
        $this->assertGreaterThanOrEqual(12, Product::count());
        $this->assertTrue(StockMovement::where('created_at', '<', now()->subDays(7))->exists());
        $this->assertTrue(Product::whereColumn('stock', 'min_stock')->exists());
        $this->assertTrue(Product::where('stock', '>', 0)->whereColumn('stock', '<', 'min_stock')->exists());
        $this->assertTrue(Product::where('stock', 0)->exists());
        $this->assertTrue(Product::whereDoesntHave('movements', fn ($query) => $query->where('type', 'OUT'))->exists());

        $coffee = Product::where('name', 'Kopi Bubuk 200 g')->sole();
        $this->assertStock($coffee, 8, 'Aman', 0);
        $this->assertSame(10, app(RestockService::class)->forProduct($coffee)->keluar7);
        $this->record($coffee, 'OUT', 4, 'Perubahan sesudah seed', $staff);
        $owner->password = Str::random(32);
        $owner->save();
        $hash = $owner->password;
        $before = StockMovement::orderBy('id')->get()->toArray();
        $productCount = Product::count();

        $this->seed();

        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertSame($before, StockMovement::orderBy('id')->get()->toArray());
        $this->assertSame($productCount, Product::count());
        $this->assertStock($coffee, 4, 'Menipis', 7);
        foreach (Product::with('movements')->get() as $product) {
            $balance = 0;
            foreach ($product->movements->sortBy('id') as $row) {
                $this->assertSame($balance, $row->stock_before);
                $balance += $row->type === 'IN' ? $row->quantity : -$row->quantity;
                $this->assertSame($balance, $row->stock_after);
            }
            $this->assertSame($balance, $product->stock);
        }
    }
}
