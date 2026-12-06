<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Contract;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Owner;
use App\Models\Property;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

class PropertyService
{
    public function defaultSettings(): array
    {
        return [
            'late_fee_enabled' => false,
            'late_fee_per_day' => 10000,
            'late_fee_grace_days' => 0,
            'late_fee_max_days' => 30,
            'deposit_enabled' => false,
            'deposit_months' => 1,
            'reminder_days' => 14,
            'electricity_metered' => false,
            'electricity_rate_per_kwh' => 1444,
        ];
    }

    private function generateCode(Owner $owner, string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9 ]/', '', $name) ?? '';
        $words = array_values(array_filter(preg_split('/\s+/', $clean) ?: []));
        if (count($words) > 1) {
            $base = strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
        } else {
            $base = strtoupper(substr($words[0] ?? 'KS', 0, 2));
        }
        if (strlen($base) < 2) {
            $base = substr($base.'K', 0, 2);
        }

        $code = $base;
        $n = 2;
        while (Property::where('owner_id', $owner->id)->where('code', $code)->exists()) {
            $code = $base.$n;
            $n++;
        }

        return $code;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{name: string, amount: int}>  $fees
     */
    public function addProperty(Owner $owner, array $data, array $fees = []): Property
    {
        return DB::transaction(function () use ($owner, $data, $fees) {
            $property = Property::create([
                'owner_id' => $owner->id,
                'code' => $this->generateCode($owner, (string) $data['name']),
                'name' => trim((string) $data['name']),
                'address' => trim((string) $data['address']),
                'bank_name' => trim((string) $data['bank_name']),
                'bank_account_number' => preg_replace('/\s+/', '', (string) $data['bank_account_number']),
                'bank_account_holder' => trim((string) $data['bank_account_holder']),
                'late_fee_enabled' => (bool) ($data['late_fee_enabled'] ?? false),
                'late_fee_per_day' => (int) ($data['late_fee_per_day'] ?? 10000),
                'late_fee_grace_days' => (int) ($data['late_fee_grace_days'] ?? 0),
                'late_fee_max_days' => (int) ($data['late_fee_max_days'] ?? 30),
                'deposit_enabled' => (bool) ($data['deposit_enabled'] ?? false),
                'deposit_months' => (int) ($data['deposit_months'] ?? 1),
                'reminder_days' => (int) ($data['reminder_days'] ?? 14),
                'electricity_metered' => (bool) ($data['electricity_metered'] ?? false),
                'electricity_rate_per_kwh' => (int) ($data['electricity_rate_per_kwh'] ?? 1444),
                'created_at' => Clock::todayString(),
            ]);

            $this->syncPropertyFees($property, $fees);

            return $property->load('fees');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{name: string, amount: int}>  $fees
     */
    public function updateProperty(Property $property, array $data, array $fees): Property
    {
        return DB::transaction(function () use ($property, $data, $fees) {
            $property->update([
                'name' => trim((string) $data['name']),
                'address' => trim((string) $data['address']),
                'bank_name' => trim((string) $data['bank_name']),
                'bank_account_number' => preg_replace('/\s+/', '', (string) $data['bank_account_number']),
                'bank_account_holder' => trim((string) $data['bank_account_holder']),
                'late_fee_enabled' => (bool) ($data['late_fee_enabled'] ?? false),
                'late_fee_per_day' => (int) ($data['late_fee_per_day'] ?? $property->late_fee_per_day),
                'late_fee_grace_days' => (int) ($data['late_fee_grace_days'] ?? $property->late_fee_grace_days),
                'deposit_enabled' => (bool) ($data['deposit_enabled'] ?? false),
                'deposit_months' => (int) ($data['deposit_months'] ?? $property->deposit_months),
                'reminder_days' => (int) ($data['reminder_days'] ?? $property->reminder_days),
                'electricity_metered' => (bool) ($data['electricity_metered'] ?? false),
                'electricity_rate_per_kwh' => (int) ($data['electricity_rate_per_kwh'] ?? $property->electricity_rate_per_kwh),
            ]);

            $this->syncPropertyFees($property, $fees);

            return $property->load('fees');
        });
    }

    /**
     * @param  array<int, array{name: string, amount: int}>  $fees
     */
    private function syncPropertyFees(Property $property, array $fees): void
    {
        Fee::where('property_id', $property->id)->whereNull('room_id')->delete();
        foreach ($fees as $fee) {
            $name = trim((string) ($fee['name'] ?? ''));
            $amount = (int) ($fee['amount'] ?? 0);
            if ($name !== '' && $amount > 0) {
                Fee::create([
                    'property_id' => $property->id,
                    'room_id' => null,
                    'name' => $name,
                    'amount' => $amount,
                ]);
            }
        }
    }

    public function deleteProperty(Property $property): void
    {
        DB::transaction(function () use ($property) {
            $hasActive = Contract::whereHas('room', fn ($q) => $q->where('property_id', $property->id))
                ->where('status', 'active')
                ->exists();
            if ($hasActive) {
                throw new DomainException('Masih ada kamar yang terisi. Check-out semua penghuni dulu.');
            }

            $hasInvoices = Invoice::whereHas('contract.room', fn ($q) => $q->where('property_id', $property->id))->exists();
            if ($hasInvoices) {
                throw new DomainException('Properti ini punya riwayat tagihan, jadi tidak bisa dihapus.');
            }

            $property->delete();
        });
    }
}
