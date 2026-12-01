<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OpenAccountCharge extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_SETTLED = 'settled';

    public const STATUS_VOIDED = 'voided';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'settled_amount' => 'integer',
        'recorded_by' => 'integer',
        'restaurant_id' => 'integer',
        'customer_id' => 'integer',
        'order_id' => 'integer',
        'voided_at' => 'datetime',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(RestaurantCustomer::class, 'customer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(OpenAccountAllocation::class, 'charge_id');
    }

    public function remainingAmount(): int
    {
        if ($this->status === self::STATUS_VOIDED) {
            return 0;
        }

        return max(0, (int) $this->amount - (int) $this->settled_amount);
    }

    public function refreshStatus(): void
    {
        if ($this->status === self::STATUS_VOIDED) {
            return;
        }

        $remaining = $this->remainingAmount();
        if ($remaining <= 0) {
            $this->status = self::STATUS_SETTLED;
        } elseif ((int) $this->settled_amount > 0) {
            $this->status = self::STATUS_PARTIAL;
        } else {
            $this->status = self::STATUS_OPEN;
        }
    }
}
