<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:80'],
            'store_address' => ['nullable', 'string', 'max:200'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'tax_rate' => ['required', 'numeric', 'between:0,100'],
            'max_distance_m' => ['required', 'integer', 'between:1,10000'],
            'store_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'store_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'receipt_footer' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'store_name.required' => 'Nama toko wajib diisi.',
            'tax_rate.required' => 'PPN wajib diisi.',
            'tax_rate.between' => 'PPN harus antara 0 sampai 100 persen.',
            'max_distance_m.required' => 'Jarak maksimal order wajib diisi.',
            'max_distance_m.between' => 'Jarak maksimal order harus antara 1 sampai 10.000 meter.',
            'store_lat.between' => 'Latitude toko tidak valid.',
            'store_lng.between' => 'Longitude toko tidak valid.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasLat = $this->filled('store_lat');
                $hasLng = $this->filled('store_lng');

                if ($hasLat !== $hasLng) {
                    $validator->errors()->add(
                        $hasLat ? 'store_lng' : 'store_lat',
                        'Latitude dan longitude harus diisi berpasangan agar pembatasan jarak aktif.'
                    );
                }
            },
        ];
    }
}
