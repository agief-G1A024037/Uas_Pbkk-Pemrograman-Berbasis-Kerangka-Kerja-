<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class MovementRequest extends FormRequest
{
    public function rules(): array
    {
        // Status aktif diperiksa lagi di UPDATE bersyarat dalam StockService.
        return [
            'product_id' => ['bail', 'required', 'integer', 'min:1'],
            'request_id' => ['required', 'uuid'],
            'type' => ['required', 'in:IN,OUT'],
            'quantity' => ['bail', 'required', 'integer', 'min:1', 'max:'.Product::MAX_STOCK],
            'expected_stock' => ['bail', 'required', 'integer', 'min:0', 'max:'.Product::MAX_STOCK],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'request_id.uuid' => 'Kode transaksi tidak valid. Buka formulir baru.',
            'type.in' => 'Pilih jenis mutasi masuk atau keluar.',
            'quantity.integer' => 'Jumlah harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah harus sedikitnya satu.',
        ];
    }
}
