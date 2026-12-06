<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Owner extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'plan_id',
        'business_name',
        'billing_status',
        'trial_ends_at',
        'is_active',
        'joined_at',
        'snapshot',
        'ticket_seq',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'immutable_date',
            'joined_at' => 'immutable_date',
            'is_active' => 'boolean',
            'snapshot' => 'array',
            'ticket_seq' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }
}
