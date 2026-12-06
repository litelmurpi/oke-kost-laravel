<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'property_id',
        'room_number',
        'floor',
        'size',
        'rent',
        'facilities',
        'status',
        'maintenance_note',
        'maintenance_since',
        'meter_start',
    ];

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'rent' => 'integer',
            'facilities' => 'array',
            'maintenance_since' => 'immutable_date',
            'meter_start' => 'float',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function extraFees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(Contract::class)->where('status', 'active');
    }
}
