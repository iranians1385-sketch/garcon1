<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityPost extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function shoutoutUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shoutout_user_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityPostReaction::class, 'post_id');
    }

    public function typeLabel(): string
    {
        return config("assist.community_types.{$this->type}", $this->type);
    }
}
