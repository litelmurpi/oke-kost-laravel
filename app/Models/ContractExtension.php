<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractExtension extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'contract_id',
        'extended_at',
        'months',
    ];

    protected function casts(): array
    {
        return [
            'extended_at' => 'immutable_date',
            'months' => 'integer',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
