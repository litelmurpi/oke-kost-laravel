<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'code',
        'contract_id',
        'category',
        'title',
        'description',
        'photos',
        'status',
        'created_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'created_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TicketUpdate::class)->orderBy('id');
    }
}
