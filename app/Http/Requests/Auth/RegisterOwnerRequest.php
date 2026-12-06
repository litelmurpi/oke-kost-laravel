<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'min:3', 'max:60'],
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => ['required', 'email:rfc', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/'],
            'password' => ['required', 'string', 'min:8', 'regex:/[0-9]/', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'business_name.required' => 'Isi nama kos.',
            'business_name.min' => 'Nama kos minimal 3 huruf.',
            'name.required' => 'Isi nama lengkap.',
            'email.required' => 'Isi email.',
            'email.email' => 'Format email tidak valid.',
            'phone.regex' => 'Nomor HP tidak valid (contoh: 0812 3456 7890).',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Kata sandi harus menyertakan minimal satu angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }
}
