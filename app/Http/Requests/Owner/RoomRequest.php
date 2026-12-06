<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_number' => ['required', 'string', 'min:1', 'max:10', 'regex:/^[A-Za-z0-9-]+$/'],
            'floor' => ['required', 'integer', 'min:0', 'max:50'],
            'size' => ['nullable', 'string', 'max:20'],
            'rent' => ['required', 'integer', 'min:50000', 'max:50000000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:50'],
            'extra_fees' => ['nullable', 'array'],
            'extra_fees.*.name' => ['nullable', 'string', 'max:100'],
            'extra_fees.*.amount' => ['nullable', 'integer', 'min:1'],
            'meter_start' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'room_number.required' => 'Isi nomor kamar.',
            'room_number.regex' => 'Nomor kamar hanya boleh huruf, angka, dan tanda hubung.',
            'rent.required' => 'Isi tarif sewa.',
            'rent.min' => 'Tarif sewa minimal Rp50.000.',
        ];
    }
}
