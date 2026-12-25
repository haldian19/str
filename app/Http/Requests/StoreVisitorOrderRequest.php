<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreVisitorOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:40'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-()\s]+$/'],
            'customer_address' => ['nullable', 'string', 'max:200'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=60,min_height=60,max_width=6000,max_height=6000'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Nama wajib diisi.',
            'customer_name.max' => 'Nama maksimal 40 karakter.',
            'customer_phone.required' => 'Nomor HP wajib diisi.',
            'customer_phone.regex' => 'Format nomor HP tidak valid.',
            'customer_phone.max' => 'Nomor HP maksimal 20 karakter.',
            'customer_address.max' => 'Alamat maksimal 200 karakter.',
            'items.required' => 'Pilih minimal satu menu.',
            'items.min' => 'Pilih minimal satu menu.',
            'items.*.menu_id.required' => 'Menu tidak valid.',
            'items.*.menu_id.exists' => 'Salah satu menu tidak ditemukan.',
            'items.*.qty.required' => 'Jumlah item wajib diisi.',
            'items.*.qty.min' => 'Jumlah item minimal 1.',
            'items.*.qty.max' => 'Jumlah item maksimal 50.',
            'proof.required' => 'Bukti pembayaran wajib diunggah.',
            'proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
            'proof.dimensions' => 'Ukuran gambar bukti pembayaran tidak valid.',
            'lat.between' => 'Latitude tidak valid.',
            'lng.between' => 'Longitude tidak valid.',
            'accuracy.numeric' => 'Akurasi lokasi tidak valid.',
            'accuracy.max' => 'Akurasi lokasi tidak valid.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $digits = preg_replace('/\D+/', '', (string) $this->input('customer_phone')) ?? '';
                if (strlen($digits) < 8) {
                    $validator->errors()->add('customer_phone', 'Nomor HP minimal 8 digit.');
                }

                $hasLat = $this->filled('lat');
                $hasLng = $this->filled('lng');
                if ($hasLat !== $hasLng) {
                    $validator->errors()->add(
                        $hasLat ? 'lng' : 'lat',
                        'Latitude dan longitude harus diisi berpasangan.'
                    );
                }
            },
        ];
    }
}
