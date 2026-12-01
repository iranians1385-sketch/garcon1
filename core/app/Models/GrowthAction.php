<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrowthAction extends Model
{
    public const STATUS_PROPOSED = 'proposed';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_EXECUTED = 'executed';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'restaurant_id',
        'insight_date',
        'item_id',
        'opportunity_id',
        'hypothesis',
        'channel',
        'status',
        'executed_at',
        'result_json',
        'created_by',
    ];

    protected $casts = [
        'insight_date' => 'date',
        'executed_at' => 'datetime',
        'result_json' => 'array',
        'item_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }
}
