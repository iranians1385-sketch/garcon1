<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileAlertOutbox extends Model
{
    public $timestamps = false;

    protected $table = 'mobile_alert_outbox';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
