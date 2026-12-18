<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\RestockService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class InventoryTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $staff;

    protected Category $category;

    protected string $password;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName(), 'Hentikan tes: database bukan SQLite sementara.');
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->password = Str::random(32);
        $this->owner = $this->makeUser('owner', 'Pemilik Uji');
        $this->staff = $this->makeUser('staff', 'Staf Uji');
        $this->category = Category::create(['name' => 'Minuman']);
    }

    private function makeUser(string $role, string $name): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => $role.'@inventaris.test',
            'password' => Hash::make($this->password),
            'role' => $role,
        ]);
    }

    protected function productData(array $changes = []): array
    {
        return array_replace([
            'category_id' => $this->category->id,
            'sku' => 'KOPI-200',
            'name' => 'Kopi Bubuk 200 g',
            'unit' => 'bungkus',
            'min_stock' => 5,
        ], $changes);
    }

    protected function product(int $stock = 0, array $changes = []): Product
    {
        $product = Product::create($this->productData($changes))->refresh();
        if ($stock > 0) {
            $this->record($product, 'IN', $stock);
        }

        return $product;
    }

    protected function payload(Product $product, string $type, int $quantity, ?string $note = null): array
    {
        return [
            'product_id' => $product->id,
            'request_id' => (string) Str::uuid(),
            'type' => $type,
            'quantity' => $quantity,
            'expected_stock' => $product->stock,
            'note' => $note,
        ];
    }

    protected function record(Product $product, string $type, int $quantity, ?string $note = null, ?User $user = null): StockMovement
    {
        $movement = app(StockService::class)->record($user ?? $this->owner, $this->payload($product, $type, $quantity, $note));
        $product->refresh();

        return $movement;
    }

    protected function submit(Product $product, string $type, int $quantity, ?string $note = null): void
    {
        $data = $this->payload($product, $type, $quantity, $note);
        $this->post(route('movements.store'), $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('products.show', $product));

        $this->assertDatabaseHas('stock_movements', [
            'request_id' => $data['request_id'],
            'product_id' => $product->id,
            'user_id' => auth()->id(),
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $data['expected_stock'],
            'stock_after' => $data['expected_stock'] + ($type === 'IN' ? $quantity : -$quantity),
            'note' => $note,
        ]);
        $product->refresh();
    }

    protected function assertStock(Product $product, int $stock, string $status, int $suggestion): void
    {
        $result = app(RestockService::class)->forProduct($product->refresh());
        $this->assertSame($stock, $result->stock);
        $this->assertSame($status, $result->status);
        $this->assertSame($suggestion, $result->saran);
        $this->assertSame($stock, $product->movements()->where('type', 'IN')->sum('quantity')
            - $product->movements()->where('type', 'OUT')->sum('quantity'));
    }
}
