<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'station' => ['required', 'in:Bar,Kitchen'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=60,min_height=60,max_width=6000,max_height=6000'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori menu wajib dipilih.',
            'category_id.exists' => 'Kategori menu tidak ditemukan.',
            'name.required' => 'Nama menu wajib diisi.',
            'price.required' => 'Harga menu wajib diisi.',
            'price.min' => 'Harga menu tidak boleh negatif.',
            'stock.required' => 'Stok porsi wajib diisi.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
            'station.in' => 'Stasiun harus Bar atau Kitchen.',
            'image.image' => 'Gambar menu harus berupa file gambar.',
            'image.mimes' => 'Gambar menu harus berformat JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar menu maksimal 2 MB.',
        ];
    }
}