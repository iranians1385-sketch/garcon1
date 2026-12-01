<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantTable extends Model
{
    use HasFactory;

    public const STATUS_FREE = 'free';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_BLOCKED = 'blocked';
    public const STATUS_ALWAYS_FREE = 'always_free';

    public const MODE_EXCLUSIVE = 'exclusive';
    public const MODE_SHARED = 'shared';
    public const MODE_ALWAYS_FREE = 'always_free';

    public const OCCUPANCY_MODES = [
        self::MODE_EXCLUSIVE,
        self::MODE_SHARED,
        self::MODE_ALWAYS_FREE,
    ];

    public const MANUAL_STATUSES = [
        self::STATUS_FREE,
        self::STATUS_OCCUPIED,
        self::STATUS_RESERVED,
        self::STATUS_BLOCKED,
    ];

    protected $guarded = [];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
        'tracks_occupancy' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function resolveOccupancyMode(): string
    {
        $mode = (string) ($this->occupancy_mode ?: '');
        if (in_array($mode, self::OCCUPANCY_MODES, true)) {
            return $mode;
        }

        return $this->tracks_occupancy === false
            ? self::MODE_ALWAYS_FREE
            : self::MODE_EXCLUSIVE;
    }

    public function tracksOccupancy(): bool
    {
        return $this->resolveOccupancyMode() !== self::MODE_ALWAYS_FREE;
    }

    public function isSharedOccupancy(): bool
    {
        return $this->resolveOccupancyMode() === self::MODE_SHARED;
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(SeatingZone::class, 'zone_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_id');
    }

    public function waiterCalls(): HasMany
    {
        return $this->hasMany(WaiterCall::class, 'table_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForRestaurant($query, int $restaurantId)
    {
        return $query->where('restaurant_id', $restaurantId);
    }

    /**
     * Legacy integer table_number / table_no when code is numeric.
     */
    public function legacyNumber(): ?int
    {
        if (ctype_digit((string) $this->code)) {
            return (int) $this->code;
        }

        return null;
    }

    public function displayLabel(): string
    {
        return (string) $this->code;
    }

    public function publicMenuUrl(): string
    {
        $slug = $this->restaurant?->slug;
        if (!$slug) {
            $slug = Post::query()->where('id', $this->restaurant_id)->value('slug');
        }

        $base = route('publicView', $slug);
        $qr = urlencode(quick_xor_encrypt($slug, 'quick-qr'));

        return $base . '?qr-id=' . $qr . '&table_id=' . $this->id . '&table=' . urlencode($this->code);
    }
}
