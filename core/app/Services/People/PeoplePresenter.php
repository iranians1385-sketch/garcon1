<?php

namespace App\Services\People;

use App\Models\AssistGrant;
use App\Models\CommunityPost;
use App\Models\Post;
use App\Models\PrJournalEntry;
use App\Models\User;

/**
 * Shapes Eloquent models into the friendly payloads the People UI consumes.
 * Customer personal data is never included here.
 */
class PeoplePresenter
{
    public function __construct(private CafeHealthService $health)
    {
    }

    public function cafeCard(AssistGrant $grant): array
    {
        $restaurant = $grant->restaurant;

        return [
            'grant_id' => $grant->id,
            'id' => $restaurant?->id,
            'title' => $restaurant?->title,
            'sub_title' => $restaurant?->sub_title,
            'address' => $restaurant?->address,
            'phone' => $restaurant?->phone,
            'cover_url' => $this->restaurantImageUrl($restaurant?->cover_image, 'cover'),
            'logo_url' => $this->restaurantImageUrl($restaurant?->main_image, 'logo'),
            'relationship_status' => $grant->relationship_status,
            'relationship_label' => config("assist.relationship_statuses.{$grant->relationship_status}", $grant->relationship_status),
            'health' => $this->health->forGrant($grant),
            'last_interaction_at' => $grant->last_interaction_at?->toIso8601String(),
            'partnership_started_at' => $grant->granted_at?->toIso8601String() ?? $restaurant?->created_at?->toIso8601String(),
            'pr_name' => $grant->prUser?->name,
            'notes' => $grant->notes,
        ];
    }

    public function assistCafeCard(AssistGrant $grant): array
    {
        $card = $this->cafeCard($grant);

        return array_intersect_key($card, array_flip([
            'grant_id',
            'id',
            'title',
            'sub_title',
            'address',
            'cover_url',
            'logo_url',
            'relationship_status',
            'relationship_label',
            'health',
            'last_interaction_at',
            'partnership_started_at',
        ]));
    }

    public function journalEntry(PrJournalEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'restaurant_id' => $entry->restaurant_id,
            'restaurant_title' => $entry->restaurant?->title,
            'type' => $entry->type,
            'type_label' => $entry->typeLabel(),
            'mood' => $entry->mood,
            'mood_label' => $entry->moodLabel(),
            'happened' => $entry->happened,
            'learned' => $entry->learned,
            'solved' => (bool) $entry->solved,
            'solved_text' => $entry->solved_text,
            'needs_help' => (bool) $entry->needs_help,
            'follow_up_at' => $entry->follow_up_at?->toDateString(),
            'photos' => collect($entry->photos ?? [])->map(fn ($photo) => asset('storage/people/journal/'.$photo))->values(),
            'author_name' => $entry->prUser?->name,
            'created_at' => $entry->created_at?->toIso8601String(),
        ];
    }

    public function communityPost(CommunityPost $post, ?User $viewer = null): array
    {
        return [
            'id' => $post->id,
            'type' => $post->type,
            'type_label' => $post->typeLabel(),
            'body' => $post->body,
            'author_id' => $post->author_id,
            'author_name' => $post->author?->name,
            'author_avatar' => $this->avatarUrl($post->author),
            'restaurant_id' => $post->restaurant_id,
            'restaurant_title' => $post->restaurant?->title,
            'shoutout_user_id' => $post->shoutout_user_id,
            'shoutout_name' => $post->shoutoutUser?->name,
            'hearts' => $post->reactions->count(),
            'hearted_by_me' => $viewer ? $post->reactions->contains('user_id', $viewer->id) : false,
            'created_at' => $post->created_at?->toIso8601String(),
        ];
    }

    public function userSummary(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar_url' => $this->avatarUrl($user),
        ];
    }

    public function avatarUrl(?User $user): ?string
    {
        if (!$user || empty($user->image) || $user->image === 'default_user.png') {
            return null;
        }

        return asset('storage/profile/'.$user->image);
    }

    private function restaurantImageUrl(?string $image, string $kind): ?string
    {
        if (empty($image) || $image === 'default.png') {
            return null;
        }

        return asset("storage/restaurant/{$kind}/".$image);
    }
}
