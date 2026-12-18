<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Tests\InventoryTestCase;

class CatalogTest extends InventoryTestCase
{
    public function test_t04_kategori_unik_setelah_normalisasi_dan_relasi_tetap_terjaga(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('categories.store'), ['name' => '  Bahan    Pokok  '])
            ->assertSessionHasNoErrors()->assertRedirect();
        $new = Category::where('name', 'Bahan Pokok')->firstOrFail();
        $this->get(route('categories.index'))->assertOk()->assertSeeText($new->name);
        $this->post(route('categories.store'), ['name' => ' BAhan  poKok '])->assertSessionHasErrors('name');
        $this->put(route('categories.update', $new), ['name' => 'minuman'])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('categories', 2);

        $this->put(route('categories.update', $new), ['name' => 'Sembako'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $new->id, 'name' => 'Sembako']);
        $this->delete(route('categories.destroy', $new))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $new->id]);

        $product = $this->product();
        $this->delete(route('categories.destroy', $this->category))->assertSessionHasErrors();
        $product->delete();
        $this->delete(route('categories.destroy', $this->category))->assertSessionHasErrors();
        $this->assertDatabaseHas('categories', ['id' => $this->category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $this->category->id]);
    }

    public function test_t05_sku_dan_saldo_terlindungi_arsip_dapat_dipulihkan_tanpa_kehilangan_riwayat(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('products.create'))->assertOk();
        $this->post(route('products.store'), $this->productData(['sku' => ' kopi-200 ']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $product = Product::where('sku', 'KOPI-200')->firstOrFail();
        $this->assertSame(0, $product->stock);
        $this->get(route('products.show', $product))->assertOk()->assertSeeText($product->name);
        $this->post(route('products.store'), $this->productData(['sku' => 'kopi-200']))->assertSessionHasErrors('sku');
        $this->post(route('products.store'), $this->productData(['sku' => 'LAIN', 'min_stock' => 0]))
            ->assertSessionHasErrors('min_stock');

        $this->put(route('products.update', $product), $this->productData(['stock' => 999]))->assertRedirect();
        $this->assertSame(0, $product->refresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->get(route('products.edit', $product))->assertOk();
        $this->put(route('products.update', $product), $this->productData(['name' => 'Kopi Arabika']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Kopi Arabika', $product->refresh()->name);

        $in = $this->record($product, 'IN', 3, 'Pasokan pertama');
        $this->delete(route('products.destroy', $product))->assertSessionHasErrors();
        $this->assertNotSoftDeleted($product);
        $this->put(route('products.update', $product), $this->productData(['unit' => 'dus']))->assertRedirect();
        $this->assertSame('bungkus', $product->refresh()->unit);

        $this->record($product, 'OUT', 3);
        $this->delete(route('products.destroy', $product))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSoftDeleted($product);
        $this->get(route('products.index'))->assertOk()->assertDontSee($product->sku);
        $this->get(route('products.archive'))->assertOk()->assertSeeText($product->sku);
        $this->get(route('movements.show', $in))->assertOk()->assertSeeText($in->note);
        $this->post(route('products.store'), $this->productData())->assertSessionHasErrors('sku');
        $this->patch(route('products.restore', $product))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertNotSoftDeleted($product);
        $this->assertDatabaseCount('products', 1);
        $this->get(route('products.show', $product))->assertOk()->assertSeeText($product->sku);
        $this->assertSame(2, $product->movements()->count());
        $this->assertSame(0, $product->refresh()->stock);
    }
}
