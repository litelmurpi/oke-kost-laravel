<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'min_rooms',
        'max_rooms',
        'price_per_occupied_room',
        'features',
    ];

    protected function casts(): array
    {
        return [
            'min_rooms' => 'integer',
            'max_rooms' => 'integer',
            'price_per_occupied_room' => 'integer',
            'features' => 'array',
        ];
    }

    public function owners(): HasMany
    {
        return $this->hasMany(Owner::class, 'plan_id');
    }
}
