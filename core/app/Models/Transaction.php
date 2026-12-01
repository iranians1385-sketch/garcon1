<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use HasFactory;

    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCEL = 'cancel';

    public const STATUS_PENDING = 'pending';

    public const STATUS_REFUNDED = 'refunded';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    public $table = 'transaction';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */

    protected $fillable = [
        'product_name',
        'product_id',
        'user_id',
        'unique_code',
        'post_id',
        'status',
        'transaction_type',
        'amount',
        'base_amount',
        'currency_code',
        'payment_id',
        'transaction_gatway',
        'transaction_method',
        'transaction_description',
        'transaction_ip',
        'totalAmount',
        'order_ids',
        'product_main',
        'frequency',
        'billing',
        'taxes_ids',
        'details',
        'coupon',
        'featured',
        'urgent',
        'highlight',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'coupon' => 'object',
        'billing' => 'object',
        'details' => 'object',
    ];

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the post that owns the transaction.
     */
    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (!empty($transaction->unique_code)) {
                return;
            }

            do {
                $candidate = Str::upper(Str::random(10));
            } while (self::where('unique_code', $candidate)->exists());

            $transaction->unique_code = $candidate;
        });
    }

    public function orders()
    {
        return Order::whereIn('id', json_decode($this->order_ids, true))->get();
    }
}
