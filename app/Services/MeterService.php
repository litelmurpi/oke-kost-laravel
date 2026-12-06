<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Room;
use App\Support\Clock;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MeterService
{
    public function __construct(
        private readonly BillingService $billing,
    ) {}

    public function previousMeter(Room $room, string $period): float
    {
        $prev = MeterReading::whereHas('contract', fn ($q) => $q->where('room_id', $room->id))
            ->where('period', '<', $period)
            ->orderByDesc('period')
            ->first();

        return $prev ? (float) $prev->current_reading : (float) $room->meter_start;
    }

    /**
     * @return array{reading: MeterReading, attachedTo: ?Invoice}
     */
    public function recordReading(Room $room, float $current, ?string $period = null, ?CarbonImmutable $today = null): array
    {
        $today = $today ?? Clock::today();
        $period = $period ?? $today->format('Y-m');

        return DB::transaction(function () use ($room, $current, $period, $today) {
            $property = $room->property;
            if (! $property->electricity_metered) {
                throw new DomainException('Listrik di properti ini sudah termasuk sewa.');
            }

            $contract = Contract::where('room_id', $room->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();
            if (! $contract) {
                throw new DomainException("Kamar {$room->room_number} sedang kosong.");
            }

            $previous = $this->previousMeter($room, $period);
            if (! is_finite($current) || $current < $previous) {
                throw new DomainException('Angka tidak boleh lebih kecil dari catatan sebelumnya ('.Format::number($previous).').');
            }

            $existing = MeterReading::where('contract_id', $contract->id)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->invoice_id) {
                    $inv = $existing->invoice()->with('payments')->lockForUpdate()->firstOrFail();
                    $locked = $inv->status !== 'open' || $inv->payments->contains(fn ($p) => $p->status === 'pending');
                    if ($locked) {
                        throw new DomainException('Catatan ini sudah masuk tagihan yang dibayar, jadi tidak bisa diubah.');
                    }
                    $existing->update([
                        'current_reading' => $current,
                        'reading_date' => $today->toDateString(),
                    ]);
                    $line = $this->billing->electricityLine($existing);
                    $inv->items()->where('reading_id', $existing->id)->update([
                        'label' => $line['label'],
                        'hint' => $line['hint'],
                        'amount' => $line['amount'],
                    ]);

                    return ['reading' => $existing->fresh(), 'attachedTo' => $inv->fresh('items')];
                }

                $existing->update([
                    'current_reading' => $current,
                    'reading_date' => $today->toDateString(),
                ]);

                return ['reading' => $existing->fresh(), 'attachedTo' => null];
            }

            $reading = MeterReading::create([
                'contract_id' => $contract->id,
                'invoice_id' => null,
                'period' => $period,
                'reading_date' => $today->toDateString(),
                'previous_reading' => $previous,
                'current_reading' => $current,
                'rate_per_kwh' => $property->electricity_rate_per_kwh,
            ]);

            $inv = $this->billing->attachableInvoice($contract);
            if ($inv) {
                $inv->items()->create($this->billing->electricityLine($reading));
                $reading->update(['invoice_id' => $inv->id]);
                $inv->load('items');
            }

            return ['reading' => $reading->fresh(), 'attachedTo' => $inv];
        });
    }

    /**
     * @return array{period: string, rooms: Collection<int, Room>, doneIds: Collection<int, int>, done: int, total: int, remaining: int}
     */
    public function meterProgress(Property $property, ?CarbonImmutable $today = null): array
    {
        $today = $today ?? Clock::today();
        $period = $today->format('Y-m');

        $rooms = Room::where('property_id', $property->id)
            ->whereHas('activeContract')
            ->with(['activeContract.tenant'])
            ->get()
            ->sortBy('room_number', SORT_NATURAL)
            ->values();

        $doneIds = MeterReading::whereIn('contract_id', $rooms->pluck('activeContract.id')->filter())
            ->where('period', $period)
            ->with('contract')
            ->get()
            ->pluck('contract.room_id')
            ->unique()
            ->values();

        return [
            'period' => $period,
            'rooms' => $rooms,
            'doneIds' => $doneIds,
            'done' => $doneIds->count(),
            'total' => $rooms->count(),
            'remaining' => $rooms->count() - $doneIds->count(),
        ];
    }
}
