<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->sku)) {
            $this->merge(['sku' => Product::normalizeSku($this->sku)]);
        }
        foreach (['name', 'unit'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Str::squish($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'category_id' => ['bail', 'required', 'integer', 'exists:categories,id'],
            'sku' => ['bail', 'required', 'string', 'max:40', Rule::unique('products')->ignore($this->route('product'))],
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:32'],
            'min_stock' => ['required', 'integer', 'min:1', 'max:'.Product::MAX_MIN_STOCK],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'SKU sudah digunakan oleh produk aktif atau arsip.',
            'category_id.exists' => 'Pilih kategori yang tersedia.',
        ];
    }
}
