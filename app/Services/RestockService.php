<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RestockService
{
    /** @return Collection<int, Product> */
    public function queue(?int $limit = null): Collection
    {
        return Product::query()
            ->with('category')
            ->leftJoinSub($this->outgoing(), 'weekly', 'weekly.product_id', '=', 'products.id')
            ->select('products.*')
            ->selectRaw('COALESCE(weekly.keluar7, 0) AS keluar7')
            ->whereColumn('stock', '<=', 'min_stock')
            // Rasio 0 hanya untuk Habis. 1.0 menghindari pembagian bulat SQLite.
            ->orderByRaw('1.0 * stock / min_stock')
            ->orderByDesc('keluar7')
            ->orderBy('sku')
            ->when($limit, fn (Builder $query) => $query->limit($limit))
            ->get()
            ->map(fn (Product $product) => $this->calculate($product));
    }

    public function forProduct(Product $product): Product
    {
        $result = clone $product;
        $result->keluar7 = (int) $this->outgoing()->where('product_id', $product->getKey())->value('keluar7');

        return $this->calculate($result);
    }

    private function outgoing(): Builder
    {
        // Tujuh tanggal kalender WIB, bukan 168 jam bergulir. Basis data memakai UTC.
        $now = now('Asia/Jakarta')->toImmutable();

        return StockMovement::query()
            ->select('product_id')
            ->selectRaw('SUM(quantity) AS keluar7')
            ->where('type', 'OUT')
            ->whereBetween('created_at', [$now->subDays(6)->startOfDay()->utc(), $now->utc()])
            ->groupBy('product_id');
    }

    private function calculate(Product $product): Product
    {
        $product->cadangan = (int) ceil(3 * $product->keluar7 / 7);
        $product->target = $product->min_stock + max($product->min_stock, $product->cadangan);
        $product->saran = $product->status === 'Aman' ? 0 : $product->target - $product->stock;
        $product->syncOriginalAttributes(['keluar7', 'cadangan', 'target', 'saran']);

        return $product;
    }
}
