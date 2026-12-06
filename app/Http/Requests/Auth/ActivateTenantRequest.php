<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ActivateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{8}$/'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'email' => ['required', 'email:rfc', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'regex:/[0-9]/', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Isi kode aktivasi.',
            'code.regex' => 'Kode terdiri dari 8 huruf/angka.',
            'phone.required' => 'Isi nomor HP yang didaftarkan pemilik.',
            'phone.min' => 'Nomor HP tidak valid.',
            'email.required' => 'Isi email untuk masuk.',
            'email.email' => 'Format email tidak valid.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Kata sandi harus menyertakan minimal satu angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
