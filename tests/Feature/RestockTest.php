<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\StockMovement;
use App\Services\RestockService;
use Illuminate\Support\Carbon;
use Tests\InventoryTestCase;

class RestockTest extends InventoryTestCase
{
    public function test_t08_alur_kopi_mengagregasi_pengeluaran_semua_petugas_dan_menghapus_peringatan(): void
    {
        $coffee = $this->product(18);
        $this->record($coffee, 'OUT', 10, 'Pengeluaran awal');
        $this->assertStock($coffee, 8, 'Aman', 0);

        $this->actingAs($this->staff);
        $this->submit($coffee, 'OUT', 4, 'Keluar empat');
        $this->assertStock($coffee, 4, 'Menipis', 7);
        $queue = app(RestockService::class)->queue();
        $item = $queue->sole();
        $this->assertTrue($item->is($coffee));
        $this->assertSame([14, 6, 11, 7], [$item->keluar7, $item->cadangan, $item->target, $item->saran]);
        $this->get(route('restock.index'))->assertOk()->assertSeeText($coffee->name)->assertSeeText('Catat barang masuk');
        $this->get(route('movements.create', ['product_id' => $coffee->id, 'type' => 'IN', 'quantity' => 7]))
            ->assertOk()->assertSee($coffee->name)->assertSee('value="7"', false);
        $this->assertSame(4, $coffee->refresh()->stock);

        $this->submit($coffee, 'IN', 7, 'Penerimaan tujuh');
        $this->assertStock($coffee, 11, 'Aman', 0);
        $this->get(route('restock.index'))->assertOk()->assertDontSee($coffee->name)
            ->assertSeeText('Semua produk aktif berada di atas batas minimum.');
        $this->get(route('movements.index'))->assertOk()->assertSeeText('Keluar empat')
            ->assertSeeText('Penerimaan tujuh')->assertDontSee('Pengeluaran awal');
        $this->assertDatabaseCount('stock_movements', 4);
    }

    public function test_t09_tanpa_barang_keluar_penerimaan_parsial_mempertahankan_peringatan(): void
    {
        $product = $this->product();
        $this->actingAs($this->owner);
        $this->assertStock($product, 0, 'Habis', 10);
        $this->get(route('restock.index'))->assertOk()->assertSeeText('Habis')->assertSeeText($product->name);
        $this->submit($product, 'IN', 3);
        $this->assertStock($product, 3, 'Menipis', 7);
        $item = app(RestockService::class)->queue()->sole();
        $this->assertSame([0, 10, 7], [$item->keluar7, $item->target, $item->saran]);
        $this->get(route('restock.index'))->assertOk()->assertSeeText('Menipis')->assertSeeText($product->name);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_t10_jendela_tujuh_hari_dan_filter_tanggal_memakai_tengah_malam_wib(): void
    {
        $now = Carbon::parse('2026-01-03 01:30:00', 'Asia/Jakarta');
        $cutoff = $now->copy()->subDays(6)->startOfDay();
        $this->travelTo($cutoff->copy()->subMinute()->utc());
        $product = $this->product(25);
        $this->travelTo($cutoff->copy()->subSecond()->utc());
        $this->record($product, 'OUT', 6, 'Satu detik sebelumnya');
        $this->travelTo($cutoff->copy()->utc());
        $this->record($product, 'OUT', 14, 'Tepat tengah malam');
        $this->record($product, 'IN', 1, 'Penerimaan pada hari yang sama');
        $this->travelTo($now->copy()->utc());
        $this->record($product, 'OUT', 2, 'Sampai saat ini', $this->staff);

        $item = app(RestockService::class)->queue()->sole();
        $this->assertSame([16, 7, 12, 8], [$item->keluar7, $item->cadangan, $item->target, $item->saran]);
        $this->assertSame(4, $product->stock);
        $this->actingAs($this->owner)->get(route('movements.index', [
            'start' => $cutoff->toDateString(), 'end' => $cutoff->toDateString(),
            'type' => 'OUT', 'product_id' => $product->id,
        ]))->assertOk()->assertSeeText('Tepat tengah malam')
            ->assertDontSee('Satu detik sebelumnya')->assertDontSee('Penerimaan pada hari yang sama')
            ->assertDontSee('Sampai saat ini');
        $this->assertDatabaseCount('stock_movements', 5);
    }

    public function test_t13_perubahan_minimum_sinkron_dengan_pencarian_filter_urutan_dan_angka_dasbor(): void
    {
        $this->actingAs($this->owner);
        $coffee = $this->product(6);
        $other = Category::create(['name' => 'Makanan']);
        $this->product(0, ['sku' => 'HABIS-A', 'name' => 'Teh Habis']);
        $b = $this->product(4, ['sku' => 'HABIS-B', 'name' => 'Teh Celup']);
        $this->record($b, 'OUT', 4);
        $this->product(1, ['sku' => 'RASIO-B', 'name' => 'Susu Murni']);
        $this->product(2, ['sku' => 'RASIO-A', 'name' => 'Mi Ayam', 'category_id' => $other->id, 'min_stock' => 10]);
        $c = $this->product(6, ['sku' => 'RASIO-C', 'name' => 'Jus Buah']);
        $this->record($c, 'OUT', 5);
        $this->product(20, ['sku' => 'AMAN', 'name' => 'Air Mineral']);
        $count = StockMovement::count();

        $this->assertCountsOnDashboard(2, 3, 2);
        $this->put(route('products.update', $coffee), $this->productData(['min_stock' => 6]))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertStock($coffee, 6, 'Menipis', 6);
        $this->assertCountsOnDashboard(1, 4, 2);
        $this->get(route('products.index', ['q' => 'kopi-200']))->assertOk()
            ->assertSeeText($coffee->name)->assertDontSeeText('Teh Habis');
        $this->get(route('products.index', ['category_id' => $this->category->id, 'status' => 'Menipis']))
            ->assertOk()->assertSeeText($coffee->name)->assertSeeText('Susu Murni')
            ->assertDontSeeText('Air Mineral')->assertDontSeeText('Mi Ayam')->assertDontSeeText('Teh Habis');

        // Habis dahulu, lalu rasio terkecil; pecahkan seri dengan keluar7 terbesar, kemudian SKU.
        $this->assertSame(['HABIS-B', 'HABIS-A', 'RASIO-C', 'RASIO-A', 'RASIO-B', 'KOPI-200'],
            app(RestockService::class)->queue()->pluck('sku')->all());
        $this->get(route('restock.index'))->assertOk()->assertSeeTextInOrder([
            'Teh Celup', 'Teh Habis', 'Jus Buah', 'Mi Ayam', 'Susu Murni', $coffee->name,
        ])->assertDontSeeText('Air Mineral');
        $this->assertDatabaseCount('stock_movements', $count);
    }

    private function assertCountsOnDashboard(int $safe, int $low, int $empty): void
    {
        $counts = $this->get(route('dashboard'))->assertOk()->viewData('counts');
        $this->assertSame($safe + $low + $empty, $counts['total']);
        $this->assertSame($safe, $counts['Aman']);
        $this->assertSame($low, $counts['Menipis']);
        $this->assertSame($empty, $counts['Habis']);
    }
}
