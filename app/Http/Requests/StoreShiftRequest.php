<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'employee_name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'in:Owner,Kasir,Barista,Kitchen'],
            'note' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_name.required' => 'Nama karyawan wajib diisi.',
            'role.required' => 'Posisi karyawan wajib dipilih.',
            'role.in' => 'Posisi karyawan tidak valid.',
        ];
    }
}
