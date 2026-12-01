<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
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
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'last_voice_call_at' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class)->with(['menu.category', 'itemExtras', 'variant']);
    }

    public function payments()
    {
        return $this->hasMany(OrderPayment::class)->orderBy('id');
    }

    public function restaurant()
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function seatingTable()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function getJourneyType(): string
    {
        return $this->type ?: 'on-table';
    }

    /**
     * Resolve payment mode for journey step lookup (gateway | on_table).
     */
    public function resolvePaymentMode(): ?string
    {
        try {
            $txn = Transaction::where(function ($query) {
                $query->whereJsonContains('order_ids', (int) $this->id)
                    ->orWhereJsonContains('order_ids', (string) $this->id)
                    ->orWhere('product_main', $this->id)
                    ->orWhere('product_id', $this->id);
            })->latest('id')->first();

            if ($txn && !empty($txn->details->pay_via)) {
                $payVia = $txn->details->pay_via;
                if ($payVia === 'pay_online') {
                    return 'gateway';
                }
                if ($payVia === 'pay_on_counter') {
                    return 'on_table';
                }
            }
        } catch (\Throwable $e) {
            // fall through to defaults
        }

        if (in_array($this->type, ['on-table', 'takeaway'], true)) {
            return 'on_table';
        }

        return null;
    }

    public function isJourneyCompleted(): bool
    {
        if ($this->status === 'cancelled') {
            return true;
        }

        if (!$this->restaurant) {
            return $this->status === 'completed';
        }

        return $this->restaurant->getOrderJourneyFinalStep($this->getJourneyType(), $this->resolvePaymentMode()) === $this->status;
    }

    public function getJourneyStepLabel(): string
    {
        if (!$this->restaurant) {
            return $this->status;
        }

        return $this->restaurant->getOrderJourneyStepTitle($this->getJourneyType(), $this->status, $this->resolvePaymentMode());
    }

    /**
     * بروزرسانی موجودی پس از تکمیل سفارش
     */
    public function updateInventory()
    {
        if ($this->status === 'completed') {
            foreach ($this->items as $orderItem) {
                $menu = $orderItem->menu;
                if ($menu && $menu->track_inventory) {
                    // کاهش موجودی محصول
                    $menu->reduceInventory($orderItem->quantity);
                }
            }
            return true;
        }
        return false;
    }
}
