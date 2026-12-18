<?php

namespace Tests\Feature;

use Tests\InventoryTestCase;

class PaginationTest extends InventoryTestCase
{
    public function test_filter_tetap_terpasang_dan_riwayat_dengan_waktu_sama_diurutkan_menurut_id(): void
    {
        $this->freezeTime();
        $this->actingAs($this->staff);
        $coffee = $this->product(30);
        for ($id = 1; $id <= 12; $id++) {
            $this->product(0, ['name' => 'Teh Celup', 'sku' => sprintf('TEH-%02d', $id)]);
            $this->record($coffee, 'OUT', 1, sprintf('Keluar %02d', $id), $this->staff);
        }
        $this->record($coffee, 'OUT', 1, 'Rahasia pemilik');

        $filters = ['q' => 'teh', 'category_id' => $this->category->id, 'status' => 'Habis'];
        $products = $this->get(route('products.index', $filters))->assertOk()->viewData('products');
        $this->assertSame(12, $products->total());
        $this->assertNotNull($products->nextPageUrl());
        $this->get($products->nextPageUrl())->assertOk()->assertSeeText('TEH-11')
            ->assertSeeText('TEH-12')->assertDontSeeText('TEH-01')->assertDontSeeText($coffee->sku);

        $today = now('Asia/Jakarta')->toDateString();
        $filters = ['product_id' => $coffee->id, 'type' => 'OUT', 'start' => $today, 'end' => $today];
        $history = $this->get(route('movements.index', $filters))->assertOk()
            ->assertSeeTextInOrder(['Keluar 12', 'Keluar 11'])->assertDontSee('Rahasia pemilik')
            ->viewData('movements');
        $this->assertSame(12, $history->total());
        $this->assertNotNull($history->nextPageUrl());
        parse_str(parse_url($history->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertEquals($filters + ['page' => 2], $query);
        $this->get($history->nextPageUrl())->assertOk()->assertSeeTextInOrder(['Keluar 02', 'Keluar 01'])
            ->assertDontSee('Keluar 12')->assertDontSee('Rahasia pemilik');
        $this->assertDatabaseCount('stock_movements', 14);
        $this->assertSame(17, $coffee->refresh()->stock);
    }
}
