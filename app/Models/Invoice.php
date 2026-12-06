<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'code',
        'contract_id',
        'period_index',
        'period_start',
        'period_end',
        'issue_date',
        'due_date',
        'status',
        'paid_at',
        'paid_via',
        'late_fee_final',
        'late_fee_waived',
    ];

    protected function casts(): array
    {
        return [
            'period_index' => 'integer',
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
            'issue_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'paid_at' => 'immutable_date',
            'late_fee_final' => 'integer',
            'late_fee_waived' => 'boolean',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }
}
