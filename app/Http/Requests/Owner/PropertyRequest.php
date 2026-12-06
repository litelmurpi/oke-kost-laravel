<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'late_fee_enabled' => $this->boolean('late_fee_enabled'),
            'deposit_enabled' => $this->boolean('deposit_enabled'),
            'electricity_metered' => $this->boolean('electricity_metered'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:60'],
            'address' => ['required', 'string', 'min:5', 'max:200'],
            'bank_name' => ['required', 'string', 'max:30'],
            'bank_account_number' => ['required', 'string', 'regex:/^[0-9 ]{6,24}$/'],
            'bank_account_holder' => ['required', 'string', 'min:3', 'max:100'],
            'late_fee_enabled' => ['boolean'],
            'late_fee_per_day' => ['required_if:late_fee_enabled,true', 'nullable', 'integer', 'min:1000', 'max:10000000'],
            'late_fee_grace_days' => ['nullable', 'integer', 'min:0', 'max:14'],
            'deposit_enabled' => ['boolean'],
            'deposit_months' => ['nullable', 'integer', 'in:1,2'],
            'reminder_days' => ['required', 'integer', 'in:3,7,14'],
            'electricity_metered' => ['boolean'],
            'electricity_rate_per_kwh' => ['required_if:electricity_metered,true', 'nullable', 'integer', 'min:100', 'max:10000'],
            'fees' => ['nullable', 'array'],
            'fees.*.name' => ['required_with:fees.*.amount', 'nullable', 'string', 'max:100'],
            'fees.*.amount' => ['required_with:fees.*.name', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama kos.',
            'name.min' => 'Nama kos minimal 3 huruf.',
            'address.required' => 'Isi alamat lengkap.',
            'bank_account_number.regex' => 'Nomor rekening hanya angka (6–20 digit).',
            'bank_account_holder.required' => 'Isi nama pemilik rekening.',
            'late_fee_per_day.min' => 'Denda minimal Rp1.000.',
            'electricity_rate_per_kwh.min' => 'Tarif per kWh tidak wajar.',
        ];
    }
}
