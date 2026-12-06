<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Contract extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'room_id',
        'tenant_id',
        'start_date',
        'term_months',
        'cycle_months',
        'rent',
        'deposit',
        'status',
        'end_requested_at',
        'planned_end_date',
        'end_note',
        'end_request_seen',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'term_months' => 'integer',
            'cycle_months' => 'integer',
            'rent' => 'integer',
            'deposit' => 'integer',
            'end_requested_at' => 'immutable_datetime',
            'planned_end_date' => 'immutable_date',
            'end_request_seen' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function setCycleMonthsAttribute(int|string $value): void
    {
        $this->attributes['cycle_months'] = (string) $value;
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(ContractExtension::class)->orderBy('id');
    }

    public function checkout(): HasOne
    {
        return $this->hasOne(Checkout::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
