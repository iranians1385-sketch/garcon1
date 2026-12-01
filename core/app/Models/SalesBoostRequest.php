<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesBoostRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPE_SMS = 'sms_campaign';
    public const TYPE_CONTENT = 'content_production';

    protected $fillable = [
        'user_id',
        'post_id',
        'status',
        'solution_type',
        'goal',
        'message_body',
        'include_link',
        'message_link',
        'link_surcharge',
        'preferred_send_at',
        'notes',
        'filters',
        'audience_count',
        'unit_price',
        'total_price',
        'base_pool_size',
        'admin_note',
        'ip',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'post_id' => 'integer',
        'filters' => 'array',
        'include_link' => 'boolean',
        'audience_count' => 'integer',
        'unit_price' => 'integer',
        'link_surcharge' => 'integer',
        'total_price' => 'integer',
        'base_pool_size' => 'integer',
        'preferred_send_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_CONTACTED,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
        ];
    }

    public static function solutionLabel(?string $type): string
    {
        return $type === self::TYPE_CONTENT ? 'تولید محتوا' : 'کمپین پیامکی';
    }
}
