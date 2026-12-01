<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantCampaign extends Model
{
    protected $guarded = [];

    protected $casts = [
        'rules' => 'array',
        'audience_rules' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'sms_sent_at' => 'datetime',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
    ];

    public const TYPE_PERCENT = 'percent_off';
    public const TYPE_FIXED = 'fixed_off';
    public const TYPE_BXGY = 'buy_x_get_y';
    public const TYPE_POINTS_MULTIPLIER = 'points_multiplier';
    public const TYPE_SMS = 'sms_blast';

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CampaignRedemption::class, 'campaign_id');
    }

    public function isActiveNow(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }
}
