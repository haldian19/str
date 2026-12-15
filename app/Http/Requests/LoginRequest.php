<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'in:owner,kasir'],
            'pin' => ['required', 'string', 'digits_between:4,6'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Pilih peran masuk terlebih dahulu.',
            'role.in' => 'Peran harus Owner atau Kasir.',
            'pin.required' => 'PIN wajib diisi.',
            'pin.digits_between' => 'PIN harus berupa 4 sampai 6 digit angka.',
        ];
    }
}
