<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.cost' => ['required', 'integer', 'min:0', 'max:100000000'],
            'items.*.stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tidak ada data menu yang dikirim.',
            'items.*.cost.min' => 'HPP tidak boleh negatif.',
            'items.*.stock.min' => 'Stok tidak boleh negatif.',
        ];
    }
}
