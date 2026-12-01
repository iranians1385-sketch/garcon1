<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OpenAccountSettlement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'recorded_by' => 'integer',
        'restaurant_id' => 'integer',
        'customer_id' => 'integer',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(RestaurantCustomer::class, 'customer_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(OpenAccountAllocation::class, 'settlement_id');
    }
}
