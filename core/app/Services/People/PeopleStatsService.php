<?php

namespace App\Services\People;

use App\Models\AssistGrant;
use App\Models\CommunityPost;
use App\Models\PrJournalEntry;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Personal impact stats, gentle suggestions and meaningful milestones.
 *
 * Recognition rewards quality (problems solved, culture built, appreciation
 * received) — never raw visit counts.
 */
class PeopleStatsService
{
    public function __construct(private CafeHealthService $health)
    {
    }

    public function statsFor(User $user): array
    {
        $cafesSupported = AssistGrant::query()->active()->where('pr_user_id', $user->id)->count();
        $relationships = PrJournalEntry::query()->where('pr_user_id', $user->id)
            ->distinct('restaurant_id')->count('restaurant_id');
        $problemsSolved = PrJournalEntry::query()->where('pr_user_id', $user->id)->where('solved', true)->count();
        $positiveFeedback = CommunityPost::query()->where('shoutout_user_id', $user->id)->count()
            + CommunityPost::query()->whereHas('reactions', fn ($q) => $q->where('user_id', '!=', $user->id))
                ->where('author_id', $user->id)->count();

        return [
            'cafesSupported' => $cafesSupported,
            'relationshipsBuilt' => $relationships,
            'problemsSolved' => $problemsSolved,
            'positiveFeedback' => $positiveFeedback,
        ];
    }

    /**
     * Gentle "today's ideas" — suggestions, never mandatory tasks.
     */
    public function suggestionsFor(User $user, int $limit = 3): Collection
    {
        $grants = AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->with('restaurant:id,title,main_image,address,created_at')
            ->orderBy('last_interaction_at')
            ->get();

        $suggestions = collect();

        foreach ($grants as $grant) {
            $health = $this->health->forGrant($grant);
            $title = $grant->restaurant?->title ?? 'این مجموعه';

            $text = match ($health['key']) {
                'new' => "«{$title}» تازه به ما پیوسته. یه آشنایی گرم و شنیدن قصه‌شون شروع قشنگیه.",
                'needs_attention' => "«{$title}» مدتیه منتظر یه توجه کوچیکه. شاید بد نباشه یه سر بهشون بزنی و حالشون رو بپرسی.",
                'growing' => "رابطه‌ت با «{$title}» داره گرم‌تر می‌شه. یه قابلیت تازه رو بهشون نشون بده و تجربه‌شون رو بشنو.",
                'inactive' => "از «{$title}» مدتیه خبری نیست. یه پیام دوستانه می‌تونه دوباره رابطه رو زنده کنه.",
                default => "«{$title}» چند روزه از گارسون استفاده می‌کنه. شاید بد نباشه تجربه‌شون رو از نزدیک بشنوی.",
            };

            $suggestions->push([
                'restaurant_id' => $grant->restaurant_id,
                'restaurant_title' => $title,
                'health' => $health,
                'text' => $text,
            ]);

            if ($suggestions->count() >= $limit) {
                break;
            }
        }

        return $suggestions;
    }

    public function upcomingFollowUps(User $user, int $limit = 5): Collection
    {
        return PrJournalEntry::query()
            ->where('pr_user_id', $user->id)
            ->whereNotNull('follow_up_at')
            ->whereDate('follow_up_at', '>=', now()->subDays(7)->toDateString())
            ->with('restaurant:id,title')
            ->orderBy('follow_up_at')
            ->limit($limit)
            ->get();
    }

    public function littleWins(User $user, int $limit = 5): Collection
    {
        return PrJournalEntry::query()
            ->where('pr_user_id', $user->id)
            ->where('solved', true)
            ->with('restaurant:id,title')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Meaningful badges based on quality of contribution.
     */
    public function badgesFor(User $user): array
    {
        $stats = $this->statsFor($user);
        $trainings = PrJournalEntry::query()->where('pr_user_id', $user->id)
            ->whereIn('type', ['training', 'product_introduction'])->count();
        $shoutoutsReceived = CommunityPost::query()->where('shoutout_user_id', $user->id)->count();
        $discoveries = CommunityPost::query()->where('author_id', $user->id)
            ->whereIn('type', ['discovery', 'feedback'])->count();

        $badges = [
            [
                'key' => 'coffee_friend', 'icon' => '🤝', 'title' => 'رفیق مجموعه',
                'description' => 'اولین رابطه معنادار با یه مجموعه ساخته شد.',
                'earned' => $stats['relationshipsBuilt'] >= 1,
            ],
            [
                'key' => 'problem_solver', 'icon' => '💚', 'title' => 'حل‌کننده مسئله',
                'description' => 'مشکل یه مجموعه حل شد و کارشون راحت‌تر شد.',
                'earned' => $stats['problemsSolved'] >= 1,
            ],
            [
                'key' => 'culture_builder', 'icon' => '🌱', 'title' => 'فرهنگ‌ساز',
                'description' => 'به تیم یه مجموعه کمک شد تا با گارسون رفیق‌تر بشن.',
                'earned' => $trainings >= 3,
            ],
            [
                'key' => 'community_hero', 'icon' => '⭐', 'title' => 'قهرمان جامعه',
                'description' => 'هم‌تیمی‌ها ازت قدردانی کردن و حضورت دیده شد.',
                'earned' => $shoutoutsReceived >= 3,
            ],
            [
                'key' => 'product_friend', 'icon' => '🧭', 'title' => 'دوست محصول',
                'description' => 'بازخورد و کشف‌هات به بهتر شدن گارسون کمک کرده.',
                'earned' => $discoveries >= 3,
            ],
        ];

        $earned = collect($badges)->where('earned', true)->count();
        $level = match (true) {
            $earned >= 5 => 'همراه افسانه‌ای',
            $earned >= 3 => 'همراه باتجربه',
            $earned >= 1 => 'همراه در حال رشد',
            default => 'همراه تازه‌کار',
        };

        return ['badges' => $badges, 'earnedCount' => $earned, 'level' => $level];
    }
}
