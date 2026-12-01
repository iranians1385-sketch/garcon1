<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\CommunityPost;
use App\Services\People\PeoplePresenter;
use App\Services\People\PeopleStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class JourneyController extends Controller
{
    public function __construct(
        private PeopleStatsService $stats,
        private PeoplePresenter $presenter
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $journey = $this->stats->badgesFor($user);

        $recognition = CommunityPost::query()
            ->where('shoutout_user_id', $user->id)
            ->with(['author:id,name,image', 'restaurant:id,title', 'shoutoutUser:id,name', 'reactions'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (CommunityPost $post) => $this->presenter->communityPost($post, $user));

        return Inertia::render('People/Journey/Index', [
            'stats' => $this->stats->statsFor($user),
            'badges' => $journey['badges'],
            'earnedCount' => $journey['earnedCount'],
            'level' => $journey['level'],
            'recognition' => $recognition,
            'littleWins' => $this->stats->littleWins($user, 10)
                ->map(fn ($entry) => $this->presenter->journalEntry($entry)),
        ]);
    }
}
