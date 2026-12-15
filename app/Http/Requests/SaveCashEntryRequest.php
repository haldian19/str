<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveCashEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:capital,expense'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'note' => ['required', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis pencatatan wajib dipilih.',
            'type.in' => 'Jenis pencatatan tidak valid.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.min' => 'Nominal harus lebih dari 0.',
            'note.required' => 'Keterangan wajib diisi.',
            'note.max' => 'Keterangan maksimal 160 karakter.',
        ];
    }
}
