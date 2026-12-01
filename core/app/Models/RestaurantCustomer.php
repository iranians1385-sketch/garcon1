<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantCustomer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'birthday' => 'date',
        'referral_rewarded_at' => 'datetime',
        'birthday_rewarded_at' => 'datetime',
        'last_order_at' => 'datetime',
        'points_balance' => 'integer',
        'lifetime_spend' => 'integer',
        'lifetime_points' => 'integer',
        'lifetime_orders' => 'integer',
        'tier_locked' => 'boolean',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(LoyaltyTier::class, 'tier_id');
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_id');
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(LoyaltyPointLedger::class, 'customer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }
}
