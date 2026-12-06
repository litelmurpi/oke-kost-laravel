<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/'],
            'email' => ['nullable', 'email:rfc', 'max:100'],
            'id_number' => ['nullable', 'regex:/^\d{16}$/'],
            'ktp_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'cycle_months' => ['required', 'integer', 'in:1,3,6'],
            'term_months' => ['required', 'integer', 'min:1', 'max:60'],
            'rent' => ['required', 'integer', 'min:50000', 'max:50000000'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama lengkap penghuni.',
            'phone.regex' => 'Nomor HP tidak valid (contoh: 0812 3456 7890).',
            'id_number.regex' => 'NIK harus 16 digit angka.',
            'ktp_photo.mimes' => 'Arsip KTP harus berupa JPG, PNG, atau PDF.',
            'ktp_photo.max' => 'Ukuran file KTP maksimal 2 MB.',
            'start_date.required' => 'Pilih tanggal masuk.',
            'rent.min' => 'Tarif minimal Rp50.000.',
        ];
    }
}
