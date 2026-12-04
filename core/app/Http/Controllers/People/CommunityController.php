<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\CommunityPost;
use App\Models\CommunityPostReaction;
use App\Models\User;
use App\Services\People\PeoplePresenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CommunityController extends Controller
{
    public function __construct(private PeoplePresenter $presenter)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $posts = CommunityPost::query()
            ->with(['author:id,name,image', 'restaurant:id,title', 'shoutoutUser:id,name', 'reactions'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (CommunityPost $post) => $this->presenter->communityPost($post, $user));

        $teammates = User::query()
            ->where('user_type', 'community_partner')
            ->where('id', '!=', $user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'image'])
            ->map(fn (User $teammate) => $this->presenter->userSummary($teammate));

        $cafes = AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->with('restaurant:id,title')
            ->get()
            ->map(fn (AssistGrant $grant) => [
                'id' => $grant->restaurant_id,
                'title' => $grant->restaurant?->title,
            ]);

        return Inertia::render('People/Community/Index', [
            'posts' => $posts,
            'teammates' => $teammates,
            'cafes' => $cafes,
            'communityTypes' => config('assist.community_types'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePostData($request);

        CommunityPost::create([
            'author_id' => $request->user()->id,
            'restaurant_id' => $data['restaurant_id'] ?? null,
            'shoutout_user_id' => $data['type'] === 'shoutout' ? $data['shoutout_user_id'] : null,
            'type' => $data['type'],
            'body' => $data['body'],
        ]);

        return back()->with('success', 'با جامعه به اشتراک گذاشته شد. ❤️');
    }

    public function update(Request $request, CommunityPost $post)
    {
        abort_unless((int) $post->author_id === (int) $request->user()->id, 404);

        $data = $this->validatePostData($request);
        $post->update([
            'restaurant_id' => $data['restaurant_id'] ?? null,
            'shoutout_user_id' => $data['type'] === 'shoutout' ? $data['shoutout_user_id'] : null,
            'type' => $data['type'],
            'body' => $data['body'],
        ]);

        return back()->with('success', 'نوشته‌ات به‌روز شد.');
    }

    private function validatePostData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(config('assist.community_types')))],
            'body' => ['required', 'string', 'max:2000'],
            'restaurant_id' => ['nullable', 'integer', 'exists:posts,id'],
            'shoutout_user_id' => ['nullable', 'integer', 'exists:user,id'],
        ]);

        if ($data['type'] === 'shoutout') {
            $request->validate([
                'shoutout_user_id' => ['required', 'integer', 'exists:user,id'],
            ]);
            $target = User::findOrFail($data['shoutout_user_id']);
            abort_unless($target->isCommunityPartner(), 422, 'قدردانی فقط برای همراهان جامعه است.');
        }

        return $data;
    }

    public function react(Request $request, CommunityPost $post)
    {
        $existing = CommunityPostReaction::query()
            ->where('post_id', $post->id)
            ->where('user_id', $request->user()->id)
            ->where('reaction', 'heart')
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            CommunityPostReaction::create([
                'post_id' => $post->id,
                'user_id' => $request->user()->id,
                'reaction' => 'heart',
            ]);
        }

        return back();
    }
}
