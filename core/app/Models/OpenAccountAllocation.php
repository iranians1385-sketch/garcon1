<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpenAccountAllocation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'settlement_id' => 'integer',
        'charge_id' => 'integer',
    ];

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(OpenAccountSettlement::class, 'settlement_id');
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(OpenAccountCharge::class, 'charge_id');
    }
}
