<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyInsightPackage extends Model
{
    protected $fillable = [
        'restaurant_id',
        'report_date',
        'schema_version',
        'payload',
        'data_quality',
    ];

    protected $casts = [
        'report_date' => 'date',
        'payload' => 'array',
        'data_quality' => 'array',
        'schema_version' => 'integer',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }
}
