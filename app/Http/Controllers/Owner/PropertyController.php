<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PropertyRequest;
use App\Models\Property;
use App\Services\PropertyService;
use App\Support\OwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public const BANKS = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'BTN', 'Bank Jago', 'SeaBank', 'Lainnya'];

    public function index(Request $request): View
    {
        $owner = $request->user()->owner;
        $active = OwnerContext::activeProperty($request, $owner);
        $properties = $owner->properties()->with('rooms')->orderBy('id')->get();

        return view('owner.properties.index', compact('properties', 'active'));
    }

    public function create(Request $request, PropertyService $service): View
    {
        return view('owner.properties.form', [
            'property' => null,
            'defaults' => $service->defaultSettings(),
            'banks' => self::BANKS,
            'ownerName' => $request->user()->name,
        ]);
    }

    public function store(PropertyRequest $request, PropertyService $service): RedirectResponse
    {
        $owner = $request->user()->owner;
        $data = $request->validated();
        $property = $service->addProperty($owner, $data, $data['fees'] ?? []);
        OwnerContext::setActiveProperty($request, $property->id);

        return redirect()->route('owner.rooms.index')->with('success', 'Properti ditambahkan');
    }

    public function edit(Property $property): View
    {
        Gate::authorize('view', $property);
        $property->load('fees');

        return view('owner.properties.form', [
            'property' => $property,
            'defaults' => [],
            'banks' => self::BANKS,
            'ownerName' => $property->owner->user->name,
        ]);
    }

    public function update(PropertyRequest $request, Property $property, PropertyService $service): RedirectResponse
    {
        Gate::authorize('update', $property);
        $data = $request->validated();
        $service->updateProperty($property, $data, $data['fees'] ?? []);

        return redirect()->route('owner.properties.index')->with('success', 'Pengaturan disimpan');
    }

    public function destroy(Request $request, Property $property, PropertyService $service): RedirectResponse
    {
        Gate::authorize('delete', $property);
        $service->deleteProperty($property);
        $request->session()->forget('active_property_id');

        return redirect()->route('owner.properties.index')->with('success', 'Properti dihapus');
    }
}
