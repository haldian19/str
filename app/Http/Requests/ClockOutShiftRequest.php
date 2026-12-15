<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClockOutShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'shift_id.required' => 'Pilih shift yang akan dicatat jam keluarnya.',
            'shift_id.exists' => 'Data shift tidak ditemukan.',
            'clock_out.date_format' => 'Format jam keluar harus HH:MM.',
        ];
    }
}
