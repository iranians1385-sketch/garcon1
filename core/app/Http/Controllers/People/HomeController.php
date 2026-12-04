<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\PrJournalEntry;
use App\Services\People\PeoplePresenter;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use App\Services\People\PeopleStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __construct(
        private PeopleStatsService $stats,
        private PeoplePresenter $presenter,
        private AssistPermissions $permissions,
        private AssistAccessService $access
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
            ->map(function (AssistGrant $grant) use ($request, $user) {
                $card = $this->presenter->cafeCard($grant);
                $card['permissions'] = $this->permissions->effectivePermissions($grant);
                $card['session_active'] = $this->access->currentSession($request, $user, $grant->restaurant) !== null;

                return $card;
            });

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
