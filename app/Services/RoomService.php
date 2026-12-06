<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Contract;
use App\Models\Fee;
use App\Models\Property;
use App\Models\Room;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

class RoomService
{
    public const STATUS_LABELS = [
        'occupied' => 'Terisi',
        'vacant' => 'Kosong',
        'maintenance' => 'Perbaikan',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{name: string, amount: int}>  $extraFees
     */
    public function addRoom(Property $property, array $data, array $extraFees = []): Room
    {
        return DB::transaction(function () use ($property, $data, $extraFees) {
            $number = trim((string) $data['room_number']);
            if (Room::where('property_id', $property->id)->where('room_number', $number)->exists()) {
                throw new DomainException("Kamar {$number} sudah ada.");
            }

            $room = Room::create([
                'property_id' => $property->id,
                'room_number' => $number,
                'floor' => (int) ($data['floor'] ?? 1),
                'size' => isset($data['size']) && trim((string) $data['size']) !== '' ? trim((string) $data['size']) : null,
                'rent' => (int) $data['rent'],
                'facilities' => array_values($data['facilities'] ?? []),
                'status' => 'vacant',
                'maintenance_note' => null,
                'maintenance_since' => null,
                'meter_start' => (float) ($data['meter_start'] ?? 0),
            ]);

            $this->syncExtraFees($room, $extraFees);

            return $room->load('extraFees');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{name: string, amount: int}>  $extraFees
     */
    public function updateRoom(Room $room, array $data, array $extraFees = []): Room
    {
        return DB::transaction(function () use ($room, $data, $extraFees) {
            $number = trim((string) $data['room_number']);
            $duplicate = Room::where('property_id', $room->property_id)
                ->where('room_number', $number)
                ->where('id', '!=', $room->id)
                ->exists();
            if ($duplicate) {
                throw new DomainException("Kamar {$number} sudah ada.");
            }

            $room->update([
                'room_number' => $number,
                'floor' => (int) ($data['floor'] ?? $room->floor),
                'size' => isset($data['size']) && trim((string) $data['size']) !== '' ? trim((string) $data['size']) : null,
                'rent' => (int) $data['rent'],
                'facilities' => array_values($data['facilities'] ?? []),
                'meter_start' => (float) ($data['meter_start'] ?? $room->meter_start),
            ]);

            $this->syncExtraFees($room, $extraFees);

            return $room->load('extraFees');
        });
    }

    /**
     * @param  array<int, array{name: string, amount: int}>  $extraFees
     */
    private function syncExtraFees(Room $room, array $extraFees): void
    {
        Fee::where('room_id', $room->id)->delete();
        foreach ($extraFees as $fee) {
            $name = trim((string) ($fee['name'] ?? ''));
            $amount = (int) ($fee['amount'] ?? 0);
            if ($name !== '' && $amount > 0) {
                Fee::create([
                    'property_id' => $room->property_id,
                    'room_id' => $room->id,
                    'name' => $name,
                    'amount' => $amount,
                ]);
            }
        }
    }

    public function deleteRoom(Room $room): void
    {
        DB::transaction(function () use ($room) {
            if ($room->activeContract()->exists() || $room->status === 'occupied') {
                throw new DomainException('Kamar masih terisi. Lakukan check-out dulu.');
            }
            if (Contract::where('room_id', $room->id)->exists()) {
                throw new DomainException('Kamar ini punya riwayat hunian. Tandai sebagai perbaikan bila tidak disewakan.');
            }
            $room->delete();
        });
    }

    public function setMaintenance(Room $room, ?string $note): Room
    {
        return DB::transaction(function () use ($room, $note) {
            $room = Room::where('id', $room->id)->lockForUpdate()->firstOrFail();
            if ($note !== null && ($room->status === 'occupied' || $room->activeContract()->exists())) {
                throw new DomainException('Kamar terisi tidak bisa ditandai perbaikan.');
            }

            if ($note === null) {
                $room->update([
                    'status' => 'vacant',
                    'maintenance_note' => null,
                    'maintenance_since' => null,
                ]);
            } else {
                $room->update([
                    'status' => 'maintenance',
                    'maintenance_note' => trim($note) ?: 'Perbaikan',
                    'maintenance_since' => Clock::todayString(),
                ]);
            }

            return $room;
        });
    }
}
