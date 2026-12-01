<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestPhoneToken extends Model
{
    protected $fillable = [
        'phone',
        'token_hash',
        'user_agent_hash',
        'expires_at',
        'last_used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];
}
