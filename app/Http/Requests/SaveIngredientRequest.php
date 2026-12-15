<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:20'],
            'stock' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'cost_per_unit' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama bahan baku wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
            'stock.required' => 'Stok wajib diisi.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
            'cost_per_unit.required' => 'Harga per satuan wajib diisi.',
            'cost_per_unit.min' => 'Harga per satuan tidak boleh negatif.',
        ];
    }
}
