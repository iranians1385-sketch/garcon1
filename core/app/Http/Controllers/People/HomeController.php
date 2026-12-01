<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\PrJournalEntry;
use App\Services\People\PeoplePresenter;
use App\Services\People\PeopleStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __construct(
        private PeopleStatsService $stats,
        private PeoplePresenter $presenter
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $recentActivity = PrJournalEntry::query()
            ->where('pr_user_id', $user->id)
            ->with(['restaurant:id,title', 'prUser:id,name,image'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (PrJournalEntry $entry) => $this->presenter->journalEntry($entry));

        $myCafes = AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->with(['restaurant', 'prUser:id,name'])
            ->orderByDesc('last_interaction_at')
            ->limit(4)
            ->get()
            ->map(fn (AssistGrant $grant) => $this->presenter->cafeCard($grant));

        $journey = $this->stats->badgesFor($user);

        return Inertia::render('People/Home', [
            'stats' => $this->stats->statsFor($user),
            'suggestions' => $this->stats->suggestionsFor($user),
            'followUps' => $this->stats->upcomingFollowUps($user)
                ->map(fn (PrJournalEntry $entry) => $this->presenter->journalEntry($entry)),
            'littleWins' => $this->stats->littleWins($user)
                ->map(fn (PrJournalEntry $entry) => $this->presenter->journalEntry($entry)),
            'recentActivity' => $recentActivity,
            'myCafes' => $myCafes,
            'level' => $journey['level'],
            'recentBadges' => collect($journey['badges'])->where('earned', true)->values(),
        ]);
    }
}
