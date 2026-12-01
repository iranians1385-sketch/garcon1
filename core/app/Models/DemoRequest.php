<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemoRequest extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_DONE = 'done';
    public const STATUS_CLOSED = 'closed';

    public const SOURCE_LANDING = 'landing';
    public const SOURCE_LANDING_FOOTER = 'landing_footer';
    public const SOURCE_PLAN_LEAD = 'plan_lead';
    public const SOURCE_CONTACT = 'contact';

    protected $fillable = [
        'name',
        'phone',
        'subject',
        'message',
        'plan_id',
        'plan_name',
        'source',
        'status',
        'ip',
        'admin_note',
        'contacted_at',
        'done_at',
    ];

    protected $casts = [
        'plan_id' => 'integer',
        'contacted_at' => 'datetime',
        'done_at' => 'datetime',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_CONTACTED,
            self::STATUS_DONE,
            self::STATUS_CLOSED,
        ];
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            self::STATUS_CONTACTED => 'تماس گرفته شد',
            self::STATUS_DONE => 'پیگیری‌شده',
            self::STATUS_CLOSED => 'بسته شده',
            default => 'جدید',
        };
    }

    public static function statusBadge(?string $status): string
    {
        return match ($status) {
            self::STATUS_CONTACTED => '<span class="badge bg-label-info">تماس گرفته شد</span>',
            self::STATUS_DONE => '<span class="badge bg-label-success">پیگیری‌شده</span>',
            self::STATUS_CLOSED => '<span class="badge bg-label-secondary">بسته شده</span>',
            default => '<span class="badge bg-label-warning">جدید</span>',
        };
    }

    public static function sourceLabel(?string $source): string
    {
        return match ($source) {
            self::SOURCE_CONTACT => 'صفحه ارتباط با ما',
            self::SOURCE_PLAN_LEAD => 'فرم پلن لندینگ',
            self::SOURCE_LANDING_FOOTER => 'فوتر لندینگ',
            self::SOURCE_LANDING => 'لندینگ',
            default => $source ?: 'نامشخص',
        };
    }

    public static function allowedSources(): array
    {
        return [
            self::SOURCE_LANDING,
            self::SOURCE_LANDING_FOOTER,
            self::SOURCE_PLAN_LEAD,
            self::SOURCE_CONTACT,
        ];
    }
}
