<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'qty' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'qty.required' => 'Jumlah stok yang ditambahkan wajib diisi.',
            'qty.min' => 'Jumlah stok harus lebih dari 0.',
            'qty.max' => 'Jumlah stok terlalu besar.',
        ];
    }
}
