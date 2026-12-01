<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignRedemption extends Model
{
    protected $guarded = [];

    protected $casts = [
        'discount_amount' => 'integer',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(RestaurantCampaign::class, 'campaign_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(RestaurantCustomer::class, 'customer_id');
    }
}
