<?php

namespace App\Models;

use Spatie\Permission\Models\Role;

class BusinessRole extends Role
{
    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function scopeForBusinessOwner($query, int $ownerId)
    {
        return $query->where(function ($query) use ($ownerId) {
            $query->whereNull('business_owner_id')
                ->orWhere('business_owner_id', $ownerId);
        });
    }

    public function isEditableBy(User $owner): bool
    {
        return !$this->is_system && (int) $this->business_owner_id === (int) $owner->id;
    }

    public function displayName(): string
    {
        return config("business_permissions.system_roles.{$this->name}.label", $this->name);
    }
}
