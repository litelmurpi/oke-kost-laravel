<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\CheckInRequest;
use App\Models\Contract;
use App\Models\Room;
use App\Services\BillingService;
use App\Services\ContractSchedule;
use App\Services\OccupancyService;
use App\Support\Clock;
use App\Support\Format;
use App\Support\MediaStorage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OccupancyController extends Controller
{
    public function checkInForm(Room $room, ContractSchedule $schedule): View|RedirectResponse
    {
        Gate::authorize('update', $room);
        $room->load(['property.fees', 'extraFees']);
        if ($room->status === 'occupied' || $room->activeContract()->exists()) {
            return redirect()->route('owner.rooms.show', $room)->with('error', "Kamar {$room->room_number} sudah terisi.");
        }

        $property = $room->property;
        $today = Clock::today();
        $defaultDeposit = $property->deposit_enabled ? $room->rent * $property->deposit_months : 0;

        return view('owner.rooms.check-in', compact('room', 'property', 'today', 'defaultDeposit', 'schedule'));
    }

    public function checkInStore(CheckInRequest $request, Room $room, OccupancyService $service): RedirectResponse
    {
        Gate::authorize('update', $room);
        $data = $request->validated();

        $ktpPath = null;
        if ($request->hasFile('ktp_photo')) {
            $ktpPath = MediaStorage::storePrivate($request->file('ktp_photo'), 'ktp');
        }

        $res = $service->checkIn(
            $room,
            [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'id_number' => $data['id_number'] ?? null,
                'id_photo_path' => $ktpPath,
                'emergency_contact' => $data['emergency_contact'] ?? null,
            ],
            [
                'start_date' => $data['start_date'],
                'cycle_months' => (int) $data['cycle_months'],
                'term_months' => (int) $data['term_months'],
                'rent' => (int) $data['rent'],
                'deposit' => (int) ($data['deposit'] ?? 0),
            ],
        );

        return redirect()->route('owner.rooms.show', $room)
            ->with('success', "Check-in berhasil · Kode aktivasi: {$res['tenant']->activation_code}");
    }

    public function extend(Request $request, Contract $contract, OccupancyService $service, ContractSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $contract->room);
        $data = $request->validate([
            'months' => ['required', 'integer', 'min:1', 'max:36'],
        ]);

        $updated = $service->extendContract($contract, (int) $data['months']);
        $newEnd = $schedule->contractEnd($updated);

        return back()->with('success', 'Sewa diperpanjang sampai '.Format::date($newEnd));
    }

    public function checkOutForm(Request $request, Room $room, OccupancyService $service, BillingService $billing, ContractSchedule $schedule): View|RedirectResponse
    {
        Gate::authorize('update', $room);
        $room->load('property');
        $contract = $room->activeContract()->with('tenant')->first();
        if (! $contract) {
            return redirect()->route('owner.rooms.show', $room);
        }

        $today = Clock::today();
        $defaultDate = $contract->planned_end_date && $contract->planned_end_date->lte($today)
            ? $contract->planned_end_date
            : $today;

        $selectedDate = $request->query('date')
            ? CarbonImmutable::parse((string) $request->query('date'), 'Asia/Jakarta')
            : $defaultDate;

        $preview = $service->checkoutPreview($contract, $selectedDate, [], $contract->deposit > 0, $today);

        return view('owner.rooms.check-out', [
            'room' => $room,
            'property' => $room->property,
            'contract' => $contract,
            'tenant' => $contract->tenant,
            'today' => $today,
            'date' => $selectedDate,
            'preview' => $preview,
            'contractEnd' => $schedule->contractEnd($contract),
            'billing' => $billing,
        ]);
    }

    public function checkOutStore(Request $request, Room $room, OccupancyService $service): RedirectResponse
    {
        Gate::authorize('update', $room);
        $contract = $room->activeContract()->firstOrFail();

        $data = $request->validate([
            'checkout_date' => ['required', 'date'],
            'settle_from_deposit' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
            'deductions' => ['nullable', 'array'],
            'deductions.*.label' => ['nullable', 'string', 'max:100'],
            'deductions.*.amount' => ['nullable', 'integer', 'min:1'],
        ]);

        $deductions = collect($data['deductions'] ?? [])
            ->filter(fn ($d) => ! empty(trim((string) ($d['label'] ?? ''))) && (int) ($d['amount'] ?? 0) > 0)
            ->map(fn ($d) => ['label' => trim((string) $d['label']), 'amount' => (int) $d['amount']])
            ->values()
            ->all();

        $date = CarbonImmutable::parse($data['checkout_date'], 'Asia/Jakarta');
        $ended = $service->checkout(
            $contract,
            $date,
            $deductions,
            $contract->deposit > 0 && $request->boolean('settle_from_deposit'),
            $data['note'] ?? null,
        );

        $msg = $contract->deposit > 0
            ? 'Check-out selesai · deposit kembali '.Format::rupiah($ended->checkout->refund)
            : 'Check-out selesai';

        return redirect()->route('owner.rooms.show', $room)->with('success', $msg);
    }
}
