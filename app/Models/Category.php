<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['name'];

    public static function normalizeName(string $name): string
    {
        return Str::title(Str::squish($name));
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: self::normalizeName(...));
    }

    public function products(): HasMany
    {
        // Arsip tetap terhubung dan mencegah penghapusan kategori.
        return $this->hasMany(Product::class)->withTrashed();
    }
}
