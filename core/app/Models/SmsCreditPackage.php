<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsCreditPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'interval',
        'price',
        'sms_count',
        'badge',
        'description',
        'position',
        'status',
    ];

    protected $casts = [
        'price' => 'integer',
        'sms_count' => 'integer',
        'position' => 'integer',
        'status' => 'boolean',
    ];

    public function chargeRequests(): HasMany
    {
        return $this->hasMany(SmsChargeRequest::class, 'package_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function isMonthly(): bool
    {
        return $this->interval === 'monthly';
    }

    public function isAnnual(): bool
    {
        return $this->interval === 'annual';
    }
}
