<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderAlertFallback extends Model
{
    protected $guarded = [];

    protected $casts = [
        'due_at' => 'datetime',
        'sent_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];
}
