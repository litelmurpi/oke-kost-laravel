<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\RoomRequest;
use App\Models\Property;
use App\Models\Room;
use App\Services\BillingService;
use App\Services\ContractSchedule;
use App\Services\ReportService;
use App\Services\RoomService;
use App\Support\Clock;
use App\Support\OwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    public const FACILITIES = ['Kamar mandi dalam', 'Kamar mandi luar', 'AC', 'Kipas angin', 'Kasur', 'Lemari', 'Meja belajar', 'Jendela luar', 'Water heater', 'TV'];

    public function index(Request $request, ReportService $reports, ContractSchedule $schedule): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $properties = $owner->properties()->orderBy('id')->get();
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return view('owner.no-property');
        }

        $today = Clock::today();
        $filter = (string) $request->query('status', 'all');
        $q = strtolower(trim((string) $request->query('q', '')));

        $allRooms = $property->rooms()
            ->with(['activeContract.tenant', 'activeContract.invoices.payments'])
            ->get()
            ->sortBy('room_number', SORT_NATURAL)
            ->values();

        $counts = [
            'all' => $allRooms->count(),
            'occupied' => $allRooms->where('status', 'occupied')->count(),
            'vacant' => $allRooms->where('status', 'vacant')->count(),
            'maintenance' => $allRooms->where('status', 'maintenance')->count(),
        ];

        $items = $allRooms->map(function (Room $room) use ($reports, $schedule, $today) {
            $contract = $room->activeContract;
            $flag = $reports->roomFlag($room, $today);

            return [
                'room' => $room,
                'contract' => $contract,
                'tenant' => $contract?->tenant,
                'end' => $contract ? $schedule->contractEnd($contract) : null,
                'flag' => $flag['flag'],
                'lateDays' => $flag['lateDays'] ?? null,
            ];
        })->filter(function (array $item) use ($filter, $q) {
            if ($filter !== 'all' && $item['room']->status !== $filter) {
                return false;
            }
            if ($q !== '') {
                $numMatch = str_contains(strtolower($item['room']->room_number), $q);
                $tenMatch = $item['tenant'] && str_contains(strtolower($item['tenant']->name), $q);

                return $numMatch || $tenMatch;
            }

            return true;
        })->values();

        $floors = $items->groupBy(fn (array $x) => $x['room']->floor)->sortKeys();

        return view('owner.rooms.index', compact(
            'properties', 'property', 'today', 'filter', 'q', 'counts', 'items', 'floors'
        ));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $owner = $request->user()->owner;
        $property = OwnerContext::activeProperty($request, $owner);
        if (! $property) {
            return redirect()->route('owner.properties.create');
        }

        $existing = $property->rooms()->get();
        $lastNum = $existing->map(fn (Room $r) => is_numeric($r->room_number) ? (int) $r->room_number : 0)->max() ?? 0;

        return view('owner.rooms.form', [
            'property' => $property,
            'room' => null,
            'suggestedNumber' => str_pad((string) ($lastNum + 1), 2, '0', STR_PAD_LEFT),
            'suggestedRent' => $existing->last()?->rent,
            'facilitiesList' => self::FACILITIES,
        ]);
    }

    public function store(RoomRequest $request, RoomService $service): RedirectResponse
    {
        $owner = $request->user()->owner;
        $property = OwnerContext::activeProperty($request, $owner);
        abort_unless($property instanceof Property, 404);
        Gate::authorize('view', $property);

        $data = $request->validated();
        $room = $service->addRoom($property, $data, $data['extra_fees'] ?? []);

        return redirect()->route('owner.rooms.show', $room)->with('success', "Kamar {$room->room_number} ditambahkan");
    }

    public function show(Room $room, BillingService $billing, ContractSchedule $schedule): View
    {
        Gate::authorize('view', $room);
        $room->load(['property.fees', 'extraFees']);
        $property = $room->property;
        $today = Clock::today();

        $contract = $room->activeContract()->with(['tenant', 'extensions', 'invoices.items', 'invoices.payments'])->first();
        if ($contract && $contract->end_requested_at && ! $contract->end_request_seen) {
            $contract->update(['end_request_seen' => true]);
        }

        $recentInvoices = $contract
            ? $contract->invoices->where('status', '!=', 'void')->sortByDesc('due_date')->take(4)->values()
            : collect();

        $history = $room->contracts()->where('status', 'ended')->with(['tenant', 'checkout'])->orderByDesc('start_date')->get();
        $canDelete = $room->status !== 'occupied' && ! $room->contracts()->exists();

        return view('owner.rooms.show', compact(
            'room', 'property', 'today', 'contract', 'recentInvoices', 'history', 'canDelete', 'billing', 'schedule'
        ));
    }

    public function edit(Room $room): View
    {
        Gate::authorize('view', $room);
        $room->load(['property', 'extraFees']);

        return view('owner.rooms.form', [
            'property' => $room->property,
            'room' => $room,
            'suggestedNumber' => $room->room_number,
            'suggestedRent' => $room->rent,
            'facilitiesList' => self::FACILITIES,
        ]);
    }

    public function update(RoomRequest $request, Room $room, RoomService $service): RedirectResponse
    {
        Gate::authorize('update', $room);
        $data = $request->validated();
        $service->updateRoom($room, $data, $data['extra_fees'] ?? []);

        return redirect()->route('owner.rooms.show', $room)->with('success', "Kamar {$room->room_number} disimpan");
    }

    public function destroy(Room $room, RoomService $service): RedirectResponse
    {
        Gate::authorize('delete', $room);
        $num = $room->room_number;
        $service->deleteRoom($room);

        return redirect()->route('owner.rooms.index')->with('success', "Kamar {$num} dihapus");
    }

    public function maintenance(Request $request, Room $room, RoomService $service): RedirectResponse
    {
        Gate::authorize('update', $room);
        $clear = $request->boolean('clear');
        if ($clear) {
            $service->setMaintenance($room, null);

            return back()->with('success', "Kamar {$room->room_number} siap disewakan");
        }

        $data = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ], ['note.required' => 'Tuliskan catatan perbaikan.']);

        $service->setMaintenance($room, $data['note']);

        return back()->with('success', "Kamar {$room->room_number} ditandai perbaikan");
    }
}
