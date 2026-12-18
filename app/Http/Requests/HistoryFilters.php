<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HistoryFilters extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'in:IN,OUT'],
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('start'), 'after_or_equal:start')],
        ];
    }

    public function messages(): array
    {
        return ['end.after_or_equal' => 'Tanggal akhir tidak boleh mendahului tanggal awal.'];
    }
}
