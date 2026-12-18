<?php

namespace Tests\Feature;

use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\InventoryTestCase;

class MovementTest extends InventoryTestCase
{
    public function test_t06_batas_inklusif_dan_pengeluaran_seluruh_stok_diperbolehkan(): void
    {
        $product = $this->product(8);
        $this->actingAs($this->staff);
        $this->submit($product, 'OUT', 3);
        $this->assertStock($product, 5, 'Menipis', 5);
        $this->get(route('products.show', $product))->assertOk()->assertSeeText('Menipis');
        $this->submit($product, 'OUT', 5);
        $this->assertStock($product, 0, 'Habis', 10);
        $this->get(route('products.show', $product))->assertOk()->assertSeeText('Habis');
        $this->assertDatabaseCount('stock_movements', 3);
    }

    public function test_t07_input_tidak_sah_dan_produk_arsip_tidak_mengubah_saldo_atau_riwayat(): void
    {
        $product = $this->product(8);
        $archive = $this->product(0, ['sku' => 'ARSIP']);
        $archive->delete();
        $this->actingAs($this->staff);
        $invalid = [
            ['quantity' => 0],
            ['quantity' => -1],
            ['quantity' => 1.5],
            ['quantity' => 9],
            ['type' => 'IN', 'quantity' => 1_000_000_001],
            ['type' => 'IN', 'quantity' => 1_000_000_000],
            ['type' => 'SET'],
            ['note' => str_repeat('x', 501)],
            ['request_id' => 'bukan-uuid'],
            ['expected_stock' => -1],
            ['product_id' => $archive->id, 'type' => 'IN', 'expected_stock' => 0],
        ];
        foreach ($invalid as $overrides) {
            $payload = array_replace($this->payload($product, 'OUT', 1), $overrides);
            $this->post(route('movements.store'), $payload)->assertSessionHasErrors();
            $this->assertDatabaseMissing('stock_movements', ['request_id' => $payload['request_id']]);
            $this->assertSame(8, $product->refresh()->stock);
        }
        $this->assertSoftDeleted($archive);
        $this->assertSame(0, $archive->refresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_t11_permintaan_identik_idempoten_dan_kegagalan_insert_membatalkan_saldo(): void
    {
        $this->actingAs($this->staff);
        $product = $this->product(8);
        $payload = $this->payload($product, 'OUT', 3, 'Keluar satu kali');
        $url = route('movements.store');
        $this->post($url, $payload + ['user_id' => $this->owner->id, 'stock_after' => 1000])
            ->assertSessionHasNoErrors()->assertRedirect(route('products.show', $product));
        $this->post($url, $payload)->assertSessionHasNoErrors()->assertRedirect(route('products.show', $product));
        $this->post($url, array_replace($payload, ['quantity' => 2]))->assertSessionHasErrors('request_id');
        $this->actingAs($this->owner)->post($url, $payload)->assertSessionHasErrors('request_id');
        $this->assertDatabaseHas('stock_movements', [
            'request_id' => $payload['request_id'],
            'user_id' => $this->staff->id,
            'stock_before' => 8,
            'stock_after' => 5,
        ]);
        $this->assertSame(1, StockMovement::where('request_id', $payload['request_id'])->count());
        $this->assertSame(5, $product->refresh()->stock);

        // Gagalkan INSERT di SQLite setelah UPDATE saldo, bukan sebelum transaksi dimulai.
        DB::statement("CREATE TRIGGER fail_test BEFORE INSERT ON stock_movements
                       BEGIN SELECT RAISE(ABORT, 'simulasi gagal menyimpan mutasi'); END");
        try {
            app(StockService::class)->record($this->owner, $this->payload($product, 'IN', 7));
            $this->fail('Penyimpanan semestinya gagal.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('simulasi gagal menyimpan mutasi', $exception->getMessage());
        }
        $this->assertSame(5, $product->refresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_t12_pratinjau_lama_ditolak_dengan_saldo_baru_untuk_konfirmasi_ulang(): void
    {
        $product = $this->product(8);
        $stale = $this->payload($product, 'OUT', 5, 'Periksa lagi');
        $this->actingAs($this->owner);
        $this->submit($product, 'OUT', 6);
        $this->actingAs($this->staff)->from(route('movements.create'))
            ->post(route('movements.store'), $stale)
            ->assertRedirect(route('movements.create'))
            ->assertSessionHasErrors('expected_stock')
            ->assertSessionHasInput('note', 'Periksa lagi');
        $this->assertStringContainsString('2 bungkus', session('errors')->first('expected_stock'));
        $this->assertStringContainsString('konfirmasi ulang', session('errors')->first('expected_stock'));
        $this->assertSame(2, $product->refresh()->stock);
        $this->assertDatabaseMissing('stock_movements', ['request_id' => $stale['request_id']]);
        $this->assertDatabaseCount('stock_movements', 2);
    }
}
