<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssistSession extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function grant(): BelongsTo
    {
        return $this->belongsTo(AssistGrant::class, 'grant_id');
    }

    public function prUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pr_user_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AssistAuditLog::class, 'session_id');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture()
            && $this->grant !== null
            && $this->grant->isActive();
    }

    public function end(): void
    {
        if ($this->ended_at === null) {
            $this->forceFill(['ended_at' => now()])->save();
        }
    }
}
