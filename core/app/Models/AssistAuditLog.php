<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only audit trail for every Assist action.
 *
 * Rows are attributed to the real Community Partner account that performed
 * the action — Assist never impersonates a café owner. Updates and deletes
 * are blocked at the model layer so the trail cannot be quietly rewritten.
 */
class AssistAuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (AssistAuditLog $log) {
            $log->created_at = $log->created_at ?? now();
            $log->metadata = self::sanitizeMetadata($log->metadata ?? []);
        });

        static::updating(function () {
            throw new LogicException('Assist audit logs are immutable.');
        });

        static::deleting(function () {
            throw new LogicException('Assist audit logs are immutable.');
        });
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AssistSession::class, 'session_id');
    }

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

    /**
     * Strip anything that could carry credentials or sensitive payloads.
     */
    public static function sanitizeMetadata(array $metadata): array
    {
        $blocked = ['password', 'token', 'secret', 'api_key', 'card', 'iban', 'gateway', 'credential'];
        $clean = [];

        foreach ($metadata as $key => $value) {
            $lower = strtolower((string) $key);
            foreach ($blocked as $needle) {
                if (str_contains($lower, $needle)) {
                    continue 2;
                }
            }
            $clean[$key] = is_array($value) ? self::sanitizeMetadata($value) : $value;
        }

        return $clean;
    }
}
