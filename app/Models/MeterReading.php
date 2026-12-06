<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'contract_id',
        'invoice_id',
        'period',
        'reading_date',
        'previous_reading',
        'current_reading',
        'rate_per_kwh',
    ];

    protected function casts(): array
    {
        return [
            'reading_date' => 'immutable_date',
            'previous_reading' => 'float',
            'current_reading' => 'float',
            'rate_per_kwh' => 'integer',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
