<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id',
        'owner_id',
        'user_id',
        'amount',
        'description',
        'withdraw_transaction_id',
        'deposit_transaction_id',
    ];

    /**
     * رابطه با مجموعه
     */
    public function restaurant()
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    /**
     * رابطه با مالک مجموعه
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * رابطه با کارمند
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * رابطه با تراکنش برداشت
     */
    public function withdrawTransaction()
    {
        return $this->belongsTo(Transaction::class, 'withdraw_transaction_id');
    }

    /**
     * رابطه با تراکنش واریز
     */
    public function depositTransaction()
    {
        return $this->belongsTo(Transaction::class, 'deposit_transaction_id');
    }
}
