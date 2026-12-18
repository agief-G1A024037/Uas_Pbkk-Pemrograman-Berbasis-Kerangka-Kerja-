<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Str;
use Tests\InventoryTestCase;

class AccessTest extends InventoryTestCase
{
    public function test_t01_hanya_kredensial_valid_membuka_sesi_dan_logout_menutupnya(): void
    {
        $product = $this->product(9, ['name' => 'Nama Internal Warung']);
        $this->get('/')->assertOk()->assertSeeText('Tahu kapan stok perlu diisi.')->assertDontSee($product->name);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('movements.store'), $this->payload($product, 'OUT', 4))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $this->owner->email, 'password' => Str::random(24)])
            ->assertSessionHasErrors();
        $this->assertGuest();

        foreach ([$this->owner, $this->staff] as $user) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => $this->password, 'role' => 'owner'])
                ->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->assertSame($user->isOwner(), auth()->user()->isOwner());
            $this->get(route('dashboard'))->assertOk()->assertSeeText($user->name);
            $this->post(route('logout'))->assertRedirect();
            $this->assertGuest();
            $this->get(route('products.index'))->assertRedirect(route('login'));
        }

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 9]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('users', ['id' => $this->staff->id, 'role' => 'staff']);
    }

    public function test_login_membatasi_percobaan_dan_tidak_mengungkap_keberadaan_akun(): void
    {
        $this->freezeTime();
        $url = route('login.store');
        $invalid = ['email' => 'tidak-terdaftar@inventaris.test', 'password' => Str::random(32)];
        $this->post($url, $invalid)->assertSessionHasErrors('password');
        $message = session('errors')->first('password');
        $invalid['email'] = $this->staff->email;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post($url, $invalid)->assertSessionHasErrors(['password' => $message])
                ->assertSessionMissing('_old_input.password');
        }

        $credentials = ['email' => strtoupper($this->staff->email), 'password' => $this->password];
        $this->post($url, $credentials)->assertSessionHasErrors('password');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('password'));
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post($url, $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->staff);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_t02_staf_tidak_bisa_memanggil_endpoint_khusus_pemilik(): void
    {
        $product = $this->product();
        $archive = $this->product(0, ['sku' => 'ARS-1']);
        $archive->delete();

        $this->actingAs($this->staff);
        $this->get(route('categories.index'))->assertForbidden();
        $this->post(route('categories.store'), ['name' => 'Baru'])->assertForbidden();
        $this->put(route('categories.update', $this->category), ['name' => 'Lain'])->assertForbidden();
        $this->delete(route('categories.destroy', $this->category))->assertForbidden();
        $this->get(route('products.create'))->assertForbidden();
        $this->get(route('products.edit', $product))->assertForbidden();
        $this->get(route('products.archive'))->assertForbidden();
        $this->post(route('products.store'), $this->productData(['sku' => 'BARU']))->assertForbidden();
        $this->put(route('products.update', $product), $this->productData(['min_stock' => 50]))->assertForbidden();
        $this->delete(route('products.destroy', $product))->assertForbidden();
        $this->patch(route('products.restore', $archive))->assertForbidden();
        $this->assertContains($this->get(route('products.show', $archive))->status(), [403, 404]);

        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseHas('categories', ['id' => $this->category->id, 'name' => 'Minuman']);
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'min_stock' => 5, 'deleted_at' => null]);
        $this->assertSoftDeleted($archive);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_t03_detail_filter_dan_paginasi_riwayat_tidak_membocorkan_mutasi_petugas_lain(): void
    {
        $product = $this->product();
        $hidden = $this->record($product, 'IN', 10, 'Rahasia khusus pemilik');
        $mine = $this->record($product, 'OUT', 2, 'Catatan milik staf', $this->staff);
        $this->actingAs($this->staff);

        foreach ([route('dashboard'), route('products.show', $product), route('movements.show', $mine)] as $url) {
            $this->get($url)->assertOk()->assertDontSee($hidden->note)->assertDontSee($this->owner->name)
                ->assertDontSee($this->owner->email)->assertDontSee(route('movements.show', $hidden));
        }

        foreach ([[], ['product_id' => $product->id, 'user_id' => $this->owner->id], ['type' => 'IN']] as $filter) {
            $history = $this->get(route('movements.index', $filter))->assertOk()
                ->assertDontSee($hidden->note)->assertDontSee($this->owner->name)
                ->assertDontSee(route('movements.show', $hidden));
            $onlyHidden = isset($filter['type']);
            $this->assertSame($onlyHidden ? 0 : 1, $history->viewData('movements')->total());
            if (! $onlyHidden) {
                $history->assertSeeText($mine->note);
            }
        }

        $url = route('movements.show', $hidden);
        foreach ([$this->get($url), $this->getJson($url)] as $response) {
            $this->assertContains($response->status(), [403, 404]);
            $response->assertDontSee($hidden->note)->assertDontSee($this->owner->name);
        }

        $this->actingAs($this->owner);
        $this->get($url)->assertOk()->assertSeeText($hidden->note);
        $this->get(route('movements.index'))->assertOk()->assertSeeText($hidden->note)->assertSeeText($mine->note);
        $this->assertSame(2, StockMovement::count());
        $this->assertSame(8, Product::findOrFail($product->id)->stock);
    }
}
