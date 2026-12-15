<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'menu_id' => ['required', 'integer', 'exists:menus,id'],
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'qty' => ['required', 'numeric', 'min:0.01', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'menu_id.required' => 'Pilih menu untuk takaran resep.',
            'menu_id.exists' => 'Menu tidak ditemukan.',
            'ingredient_id.required' => 'Pilih bahan baku.',
            'ingredient_id.exists' => 'Bahan baku tidak ditemukan.',
            'qty.required' => 'Takaran resep wajib diisi.',
            'qty.min' => 'Takaran resep harus lebih dari 0.',
        ];
    }
}
