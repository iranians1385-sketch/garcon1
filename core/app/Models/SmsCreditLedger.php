<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsCreditLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'restaurant_id',
        'delta',
        'balance_after',
        'segments',
        'chars',
        'reason',
        'meta',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'restaurant_id' => 'integer',
        'delta' => 'integer',
        'balance_after' => 'integer',
        'segments' => 'integer',
        'chars' => 'integer',
        'meta' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }
}
