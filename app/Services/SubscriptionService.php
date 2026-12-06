<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\Room;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Collection;

class SubscriptionService
{
    public const BILLING_STATUS_LABELS = [
        'trial' => 'Masa coba',
        'paid' => 'Aktif',
        'overdue' => 'Lewat bayar',
    ];

    /**
     * @return array{rooms: int, occupied: int}
     */
    public function ownerRoomCounts(Owner $owner): array
    {
        if (is_array($owner->snapshot)) {
            return [
                'rooms' => (int) ($owner->snapshot['rooms'] ?? 0),
                'occupied' => (int) ($owner->snapshot['occupied'] ?? 0),
            ];
        }

        $counts = Room::whereHas('property', fn ($q) => $q->where('owner_id', $owner->id))
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied")
            ->first();

        return [
            'rooms' => (int) ($counts->total ?? 0),
            'occupied' => (int) ($counts->occupied ?? 0),
        ];
    }

    /**
     * @param  Collection<int, SubscriptionPlan>|null  $plans
     */
    public function planForRooms(int $rooms, ?Collection $plans = null): SubscriptionPlan
    {
        $sorted = ($plans ?? SubscriptionPlan::orderBy('min_rooms')->get())->sortBy('min_rooms')->values();

        return $sorted->first(fn (SubscriptionPlan $p) => $rooms <= $p->max_rooms) ?? $sorted->last();
    }

    /**
     * @param  Collection<int, SubscriptionPlan>|null  $plans
     * @return array{rooms: int, occupied: int, plan: SubscriptionPlan, estimate: ?int, atCapacity: bool}
     */
    public function ownerPlan(Owner $owner, ?Collection $plans = null): array
    {
        $plans = $plans ?? SubscriptionPlan::orderBy('min_rooms')->get();
        $counts = $this->ownerRoomCounts($owner);
        $plan = $this->planForRooms($counts['rooms'], $plans);
        $estimate = $plan->price_per_occupied_room === null
            ? null
            : (int) $plan->price_per_occupied_room * $counts['occupied'];
        $maxRooms = (int) $plans->max('max_rooms');

        return [
            'rooms' => $counts['rooms'],
            'occupied' => $counts['occupied'],
            'plan' => $plan,
            'estimate' => $estimate,
            'atCapacity' => $counts['rooms'] >= $maxRooms,
        ];
    }
}
