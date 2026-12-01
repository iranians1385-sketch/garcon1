<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = [];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'unit_price' => 'float',
        'quantity' => 'integer',
    ];

    /**
     * Relationships
     */
    public function menu()
    {
        return $this->belongsTo(Menu::class, 'item_id');
    }

    public function variant()
    {
        return $this->belongsTo(MenuVariant::class, 'variation');
    }

    public function itemExtras()
    {
        return $this->hasMany(OrderItemExtra::class)->with('extra');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * True when checkout/staff stored a full per-unit snapshot (variant + extras).
     */
    public function hasStoredUnitPrice(): bool
    {
        return $this->unit_price !== null && $this->unit_price !== '';
    }

    /**
     * Per-unit price including selected variants and extras.
     */
    public function resolveUnitPrice(): float
    {
        if ($this->hasStoredUnitPrice()) {
            return (float) $this->unit_price;
        }

        return $this->resolveLegacyUnitPrice();
    }

    /**
     * Line total for this item (unit × quantity). Stored unit_price already
     * includes extras — do not add live extras again.
     */
    public function resolveLineTotal(): float
    {
        return $this->resolveUnitPrice() * max(1, (int) $this->quantity);
    }

    /**
     * Rebuild unit price for rows created before unit_price was snapshotted.
     */
    protected function resolveLegacyUnitPrice(): float
    {
        $this->loadMissing(['menu.variantOptions', 'menu.variants', 'variant', 'itemExtras.extra']);

        if (!$this->menu) {
            return 0.0;
        }

        $variantUnit = $this->menu->resolveVariantUnitPrice($this->variant);

        // Additive multi-group selections store variation=0; recover from title + option_prices.
        if (!$this->variant) {
            $fromTitle = $this->menu->resolveAdditiveUnitPriceFromTitle($this->variant_title ?? null);
            if ($fromTitle !== null) {
                $variantUnit = $fromTitle;
            }
        }

        $extrasTotal = 0.0;
        foreach ($this->itemExtras as $itemExtra) {
            if ($itemExtra->extra) {
                $extrasTotal += (float) $itemExtra->extra->price;
            }
        }

        return $variantUnit + $extrasTotal;
    }
}
