<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyTier extends Model
{
    protected $guarded = [];

    protected $casts = [
        'min_spend' => 'integer',
        'min_points' => 'integer',
        'earn_multiplier' => 'float',
        'benefits' => 'array',
        'sort_order' => 'integer',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(RestaurantCustomer::class, 'tier_id');
    }
}
