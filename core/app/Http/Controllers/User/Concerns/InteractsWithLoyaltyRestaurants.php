<?php

namespace App\Http\Controllers\User\Concerns;

use App\Models\Post;
use Illuminate\Support\Collection;

trait InteractsWithLoyaltyRestaurants
{
    protected function accessibleRestaurants(): Collection
    {
        $user = request()->user();

        if ($user && $user->isCommunityPartner()) {
            $restaurant = request()->attributes->get('assist_restaurant');

            return $restaurant instanceof Post
                ? collect([$restaurant->only(['id', 'title', 'slug'])])
                : collect();
        }

        return Post::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereJsonContains('user_ids', $user->id);
        })->orderBy('title')->get(['id', 'title', 'slug']);
    }

    protected function findAccessibleRestaurant(int $restaurantId): ?Post
    {
        $user = request()->user();

        if ($user && $user->isCommunityPartner()) {
            $restaurant = request()->attributes->get('assist_restaurant');

            return $restaurant instanceof Post && (int) $restaurant->id === $restaurantId
                ? $restaurant
                : null;
        }

        return Post::where('id', $restaurantId)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereJsonContains('user_ids', $user->id);
            })
            ->first();
    }

    protected function resolveRestaurantId(?int $requestedId = null): ?int
    {
        $restaurants = $this->accessibleRestaurants();
        if ($restaurants->isEmpty()) {
            return null;
        }

        if (request()->user()?->isCommunityPartner()) {
            return (int) $restaurants->first()['id'];
        }

        if ($requestedId && $restaurants->contains('id', $requestedId)) {
            return $requestedId;
        }

        return (int) $restaurants->first()->id;
    }
}
