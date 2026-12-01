<?php

namespace App\Services\People;

use App\Models\AssistGrant;
use App\Models\Post;
use App\Models\User;

/**
 * Central authorization brain for Garcon Assist.
 *
 * Every Assist decision flows through here:
 *   PR identity -> active grant -> permission registry -> tenant boundary.
 *
 * Forbidden permissions are denied unconditionally, even if a grant row
 * contains them (defence against bad data or future template mistakes).
 */
class AssistPermissions
{
    public function allowedPermissions(): array
    {
        return array_keys(config('assist.allowed', []));
    }

    public function restrictedPermissions(): array
    {
        return array_keys(config('assist.restricted', []));
    }

    public function isForbidden(string $permission): bool
    {
        foreach (array_keys(config('assist.forbidden', [])) as $pattern) {
            if ($pattern === $permission) {
                return true;
            }
            if (str_ends_with($pattern, '.*') && str_starts_with($permission, substr($pattern, 0, -1))) {
                return true;
            }
        }

        return false;
    }

    public function isGrantable(string $permission): bool
    {
        if ($this->isForbidden($permission)) {
            return false;
        }

        return in_array($permission, $this->allowedPermissions(), true)
            || in_array($permission, $this->restrictedPermissions(), true);
    }

    /**
     * Effective permissions for a grant: template ∪ explicit grants,
     * intersected with the grantable registry, forbidden always removed.
     */
    public function effectivePermissions(AssistGrant $grant): array
    {
        $template = config("assist.templates.{$grant->permission_template}.permissions", []);
        $explicit = is_array($grant->permissions) ? $grant->permissions : [];

        $effective = array_values(array_unique(array_filter(
            array_merge($template, $explicit),
            fn ($permission) => is_string($permission) && $this->isGrantable($permission)
        )));

        sort($effective);

        return $effective;
    }

    public function grantHas(AssistGrant $grant, string $permission): bool
    {
        if (!$grant->isActive() || $this->isForbidden($permission)) {
            return false;
        }

        return in_array($permission, $this->effectivePermissions($grant), true);
    }

    public function activeGrantFor(User $user, Post $restaurant): ?AssistGrant
    {
        if (!$user->isCommunityPartner()) {
            return null;
        }

        return AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->where('restaurant_id', $restaurant->id)
            ->first();
    }

    public function can(User $user, Post $restaurant, string $permission): bool
    {
        $grant = $this->activeGrantFor($user, $restaurant);

        return $grant !== null && $this->grantHas($grant, $permission);
    }

    /**
     * Tenant boundary check for any entity that belongs to a café.
     */
    public function assertTenant(object $entity, Post $restaurant): void
    {
        $restaurantId = $entity->restaurant_id ?? $entity->post_id ?? null;

        abort_unless(
            $restaurantId !== null && (int) $restaurantId === (int) $restaurant->id,
            404
        );
    }
}
