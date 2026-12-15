<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStaffOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['nullable', 'string', 'max:40'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'payment_method' => ['required', 'in:Tunai,QRIS'],
            'cash_paid' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran harus Tunai atau QRIS.',
            'items.required' => 'Keranjang masih kosong.',
            'items.min' => 'Keranjang masih kosong.',
            'items.*.menu_id.exists' => 'Salah satu menu tidak ditemukan.',
            'items.*.qty.min' => 'Jumlah item minimal 1.',
            'cash_paid.integer' => 'Nominal tunai harus berupa angka.',
            'cash_paid.min' => 'Nominal tunai tidak boleh negatif.',
        ];
    }
}
