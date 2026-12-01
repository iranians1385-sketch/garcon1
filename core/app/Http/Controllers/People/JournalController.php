<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\PrJournalEntry;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use App\Services\People\PeoplePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class JournalController extends Controller
{
    public function __construct(
        private PeoplePresenter $presenter,
        private AssistPermissions $permissions,
        private AssistAccessService $access
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $entries = PrJournalEntry::query()
            ->where('pr_user_id', $user->id)
            ->with(['restaurant:id,title', 'prUser:id,name,image'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (PrJournalEntry $entry) => $this->presenter->journalEntry($entry));

        $cafes = AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->with('restaurant:id,title')
            ->get()
            ->map(fn (AssistGrant $grant) => [
                'id' => $grant->restaurant_id,
                'title' => $grant->restaurant?->title,
            ]);

        return Inertia::render('People/Journal/Index', [
            'entries' => $entries,
            'cafes' => $cafes,
            'journalTypes' => config('assist.journal_types'),
            'journalMoods' => config('assist.journal_moods'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer', 'exists:posts,id'],
            'type' => ['required', Rule::in(array_keys(config('assist.journal_types')))],
            'mood' => ['nullable', Rule::in(array_keys(config('assist.journal_moods')))],
            'happened' => ['required', 'string', 'max:3000'],
            'learned' => ['nullable', 'string', 'max:3000'],
            'solved' => ['nullable', 'boolean'],
            'solved_text' => ['nullable', 'string', 'max:1000'],
            'needs_help' => ['nullable', 'boolean'],
            'follow_up_at' => ['nullable', 'date'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $restaurant = \App\Models\Post::findOrFail($data['restaurant_id']);
        $grant = $this->permissions->activeGrantFor($request->user(), $restaurant);
        abort_unless($grant !== null, 403, 'فقط برای کافه‌هایی که همراهشونی می‌تونی خاطره ثبت کنی.');

        $photos = [];
        foreach ($request->file('photos', []) as $photo) {
            $photos[] = function_exists('image_upload')
                ? image_upload($photo, 'storage/people/journal/', 'max:1600')
                : $photo->store('people/journal', 'public');
        }

        DB::transaction(function () use ($request, $data, $grant, $photos) {
            PrJournalEntry::create([
                'pr_user_id' => $request->user()->id,
                'restaurant_id' => $data['restaurant_id'],
                'type' => $data['type'],
                'mood' => $data['mood'] ?? null,
                'happened' => $data['happened'],
                'learned' => $data['learned'] ?? null,
                'solved' => (bool) ($data['solved'] ?? false),
                'solved_text' => $data['solved_text'] ?? null,
                'needs_help' => (bool) ($data['needs_help'] ?? false),
                'follow_up_at' => $data['follow_up_at'] ?? null,
                'photos' => $photos,
            ]);

            $this->access->touchInteraction($grant);
        });

        return back()->with('success', 'این لحظه قشنگ تو دفتر قهوه‌ت ثبت شد. ☕');
    }
}
