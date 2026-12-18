<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    public const STATUSES = ['Aman', 'Menipis', 'Habis'];

    public const MAX_STOCK = 1_000_000_000;

    public const MAX_MIN_STOCK = 1_000_000;

    // Stok tidak boleh berasal dari formulir produk.
    protected $fillable = ['category_id', 'sku', 'name', 'unit', 'min_stock'];

    protected $attributes = ['stock' => 0];

    protected $casts = ['stock' => 'integer', 'min_stock' => 'integer'];

    public static function normalizeSku(string $sku): string
    {
        return Str::upper(trim($sku));
    }

    protected function sku(): Attribute
    {
        return Attribute::make(set: self::normalizeSku(...));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getStatusAttribute(): string
    {
        return match (true) {
            $this->stock === 0 => 'Habis',
            $this->stock <= $this->min_stock => 'Menipis',
            default => 'Aman',
        };
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'Habis' => $query->where('stock', 0),
            'Menipis' => $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'),
            'Aman' => $query->whereColumn('stock', '>', 'min_stock'),
        };
    }
}
