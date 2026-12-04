<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeContact extends Model
{
    use HasFactory;

    public const ROLES = ['owner', 'manager', 'staff', 'other'];

    protected $guarded = [];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'restaurant_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function roleLabel(): string
    {
        return [
            'owner' => 'مالک',
            'manager' => 'مدیر',
            'staff' => 'همکار مجموعه',
            'other' => 'سایر',
        ][$this->role] ?? 'سایر';
    }
}
