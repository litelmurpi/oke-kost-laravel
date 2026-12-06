<?php

namespace App\Support;

use App\Models\Owner;
use App\Models\Property;
use Illuminate\Http\Request;

class OwnerContext
{
    public static function activeProperty(Request $request, Owner $owner): ?Property
    {
        $properties = $owner->properties()->orderBy('id')->get();
        if ($properties->isEmpty()) {
            return null;
        }

        $selectedId = $request->hasSession() ? $request->session()->get('active_property_id') : null;
        if ($selectedId) {
            $found = $properties->firstWhere('id', (int) $selectedId);
            if ($found) {
                return $found;
            }
        }

        return $properties->first();
    }

    public static function setActiveProperty(Request $request, int $propertyId): void
    {
        if ($request->hasSession()) {
            $request->session()->put('active_property_id', $propertyId);
        }
    }
}
