<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltySetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'enabled' => 'boolean',
        'birthday_enabled' => 'boolean',
        'referral_enabled' => 'boolean',
        'earn_amount' => 'integer',
        'earn_points' => 'integer',
        'redeem_points' => 'integer',
        'redeem_amount' => 'integer',
        'min_redeem_points' => 'integer',
        'max_redeem_percent' => 'integer',
        'birthday_bonus_points' => 'integer',
        'referral_bonus_points' => 'integer',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function priorityList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->discount_priority))));
    }
}
