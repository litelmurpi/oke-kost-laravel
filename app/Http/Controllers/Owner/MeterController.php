<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\MeterReadingRequest;
use App\Models\MeterReading;
use App\Models\Room;
use App\Services\MeterService;
use App\Support\Clock;
use App\Support\Format;
use App\Support\OwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MeterController extends Controller
{
    public function index(Request $request, MeterService $meter): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return redirect()->route('owner.home');
        }

        $today = Clock::today();
        if (! $property->electricity_metered) {
            return view('owner.meter', [
                'property' => $property,
                'today' => $today,
                'prog' => null,
                'room' => null,
            ]);
        }

        $prog = $meter->meterProgress($property, $today);
        $requestedRoomId = $request->query('kamar');
        $room = $requestedRoomId
            ? $prog['rooms']->firstWhere('id', (int) $requestedRoomId)
            : ($prog['rooms']->first(fn (Room $r) => ! $prog['doneIds']->contains($r->id)) ?? $prog['rooms']->first());

        $existing = null;
        $prev = 0.0;
        $lastReading = null;
        $nextRoom = null;

        if ($room) {
            $contract = $room->activeContract;
            $existing = MeterReading::where('contract_id', $contract->id)
                ->where('period', $prog['period'])
                ->first();
            $prev = $meter->previousMeter($room, $prog['period']);
            $lastReading = MeterReading::whereHas('contract', fn ($q) => $q->where('room_id', $room->id))
                ->where('period', '<', $prog['period'])
                ->orderByDesc('period')
                ->first();

            $idx = $prog['rooms']->search(fn (Room $r) => $r->id === $room->id);
            $nextRoom = $prog['rooms']->slice($idx + 1)->first(fn (Room $r) => ! $prog['doneIds']->contains($r->id))
                ?? $prog['rooms']->first(fn (Room $r, int $i) => $i !== $idx && ! $prog['doneIds']->contains($r->id));
        }

        return view('owner.meter', compact('property', 'today', 'prog', 'room', 'existing', 'prev', 'lastReading', 'nextRoom'));
    }

    public function store(MeterReadingRequest $request, MeterService $meter): RedirectResponse
    {
        $room = Room::with('property')->findOrFail((int) $request->validated('room_id'));
        Gate::authorize('update', $room);

        $property = $room->property;
        $today = Clock::today();
        $res = $meter->recordReading($room, (float) $request->validated('current_reading'), $today->format('Y-m'), $today);

        $kwh = $res['reading']->current_reading - $res['reading']->previous_reading;
        $cost = (int) round($kwh * $property->electricity_rate_per_kwh);
        $msg = $res['attachedTo']
            ? "Kamar {$room->room_number}: ".Format::rupiah($cost).' masuk tagihan '.Format::monthName($res['attachedTo']->period_start)
            : "Kamar {$room->room_number} tercatat · masuk tagihan berikutnya";

        $prog = $meter->meterProgress($property, $today);
        $nextRoom = $prog['rooms']->first(fn (Room $r) => $r->id !== $room->id && ! $prog['doneIds']->contains($r->id));

        if ($nextRoom) {
            return redirect()->route('owner.meter.index', ['kamar' => $nextRoom->id])->with('success', $msg);
        }

        return redirect()->route('owner.bills.index')->with('success', $msg);
    }
}
