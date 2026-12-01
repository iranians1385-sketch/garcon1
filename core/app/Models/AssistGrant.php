<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssistGrant extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';

    protected $guarded = [];

    protected $casts = [
        'permissions' => 'array',
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
        'last_interaction_at' => 'datetime',
    ];

    public function prUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pr_user_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AssistSession::class, 'grant_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AssistAuditLog::class, 'grant_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->revoked_at === null;
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)->whereNull('revoked_at');
    }

    public function revoke(User $by): void
    {
        $this->forceFill([
            'status' => self::STATUS_REVOKED,
            'revoked_by' => $by->id,
            'revoked_at' => now(),
        ])->save();

        $this->sessions()
            ->whereNull('ended_at')
            ->update(['ended_at' => now()]);
    }
}
