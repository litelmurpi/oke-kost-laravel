<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Checkout extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'contract_id',
        'checkout_date',
        'refund',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'checkout_date' => 'immutable_date',
            'refund' => 'integer',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(CheckoutDeduction::class);
    }
}
