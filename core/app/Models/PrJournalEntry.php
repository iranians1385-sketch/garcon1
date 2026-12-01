<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrJournalEntry extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'solved' => 'boolean',
        'needs_help' => 'boolean',
        'follow_up_at' => 'date',
        'photos' => 'array',
    ];

    public function prUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pr_user_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function typeLabel(): string
    {
        return config("assist.journal_types.{$this->type}", $this->type);
    }

    public function moodLabel(): ?string
    {
        return $this->mood ? config("assist.journal_moods.{$this->mood}", $this->mood) : null;
    }
}
