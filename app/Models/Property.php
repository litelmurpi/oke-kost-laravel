<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'owner_id',
        'code',
        'name',
        'address',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'late_fee_enabled',
        'late_fee_per_day',
        'late_fee_grace_days',
        'late_fee_max_days',
        'deposit_enabled',
        'deposit_months',
        'reminder_days',
        'electricity_metered',
        'electricity_rate_per_kwh',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'late_fee_enabled' => 'boolean',
            'late_fee_per_day' => 'integer',
            'late_fee_grace_days' => 'integer',
            'late_fee_max_days' => 'integer',
            'deposit_enabled' => 'boolean',
            'deposit_months' => 'integer',
            'reminder_days' => 'integer',
            'electricity_metered' => 'boolean',
            'electricity_rate_per_kwh' => 'integer',
            'created_at' => 'immutable_date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class)->whereNull('room_id');
    }

    public function allFees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }
}
