<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesRepEarning extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sales_rep_id',
        'business_owner_id',
        'post_id',
        'order_id',
        'platform_fee_toman',
        'commission_rate',
        'commission_toman',
        'source',
        'reference_transaction_id',
        'created_at',
    ];

    protected $casts = [
        'commission_rate' => 'float',
        'created_at' => 'datetime',
    ];

    public function salesRep(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_rep_id');
    }

    public function businessOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'business_owner_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
