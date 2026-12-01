<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WaiterCall extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RESOLVED = 'resolved';

    public const REASON_BILL = 'bill';
    public const REASON_HELP_ORDER = 'help_order';
    public const REASON_SUPPLIES = 'supplies';
    public const REASON_ISSUE = 'issue';
    public const REASON_OTHER = 'other';

    public $table = 'waiter_call';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'seen' => 'boolean',
        'created_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public static function reasonOptions(): array
    {
        return [
            self::REASON_BILL => [
                'label' => 'صورتحساب و پرداخت',
                'description' => 'می‌خواهم صورتحساب بگیرم یا پرداخت کنم',
                'icon' => 'fa-receipt',
            ],
            self::REASON_HELP_ORDER => [
                'label' => 'کمک در سفارش',
                'description' => 'سوال یا مشکل در ثبت یا پیگیری سفارش دارم',
                'icon' => 'fa-circle-question',
            ],
            self::REASON_SUPPLIES => [
                'label' => 'لوازم و سرویس',
                'description' => 'آب، دستمال، قاشق و چنگال یا سرویس میز',
                'icon' => 'fa-mug-hot',
            ],
            self::REASON_ISSUE => [
                'label' => 'گزارش مشکل',
                'description' => 'مشکلی در میز، غذا یا سرویس وجود دارد',
                'icon' => 'fa-triangle-exclamation',
            ],
            self::REASON_OTHER => [
                'label' => 'سایر موارد',
                'description' => 'درخواست دیگری دارم',
                'icon' => 'fa-ellipsis',
            ],
        ];
    }

    public static function reasonKeys(): array
    {
        return array_keys(self::reasonOptions());
    }

    public static function reasonLabel(?string $reason): string
    {
        return self::reasonOptions()[$reason]['label'] ?? 'فراخوان گارسون';
    }

    public static function reasonDescription(?string $reason): string
    {
        return self::reasonOptions()[$reason]['description'] ?? '';
    }

    public function restaurant()
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function seatingTable()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return ($this->status ?? self::STATUS_PENDING) === self::STATUS_PENDING;
    }
}
