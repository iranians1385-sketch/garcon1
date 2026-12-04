<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\Post;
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
        $data = $this->validateEntryData($request);

        $restaurant = Post::findOrFail($data['restaurant_id']);
        $grant = $this->permissions->activeGrantFor($request->user(), $restaurant);
        abort_unless($grant !== null, 403, 'فقط برای مجموعه‌هایی که همراهشونی می‌تونی خاطره ثبت کنی.');

        $photos = $this->storePhotos($request);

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

        return back()->with('success', 'این لحظه قشنگ تو دفتر همراهی‌ات ثبت شد. ✨');
    }

    public function update(Request $request, PrJournalEntry $entry)
    {
        abort_unless((int) $entry->pr_user_id === (int) $request->user()->id, 404);

        $data = $this->validateEntryData($request);
        $restaurant = Post::findOrFail($data['restaurant_id']);
        $grant = $this->permissions->activeGrantFor($request->user(), $restaurant);
        abort_unless($grant !== null, 403, 'فقط برای مجموعه‌هایی که همراهشونی می‌تونی خاطره ثبت کنی.');

        $existingPhotos = $entry->photos ?? [];
        $uploadedFiles = $request->file('photos', []);
        if (count($existingPhotos) + count($uploadedFiles) > 4) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'photos' => 'در مجموع حداکثر چهار عکس می‌توانی برای هر خاطره نگه داری.',
            ]);
        }

        $existingPhotos = array_merge($existingPhotos, $this->storePhotos($request));

        DB::transaction(function () use ($request, $data, $grant, $existingPhotos, $entry) {
            $entry->update([
                'restaurant_id' => $data['restaurant_id'],
                'type' => $data['type'],
                'mood' => $data['mood'] ?? null,
                'happened' => $data['happened'],
                'learned' => $data['learned'] ?? null,
                'solved' => (bool) ($data['solved'] ?? false),
                'solved_text' => $data['solved_text'] ?? null,
                'needs_help' => (bool) ($data['needs_help'] ?? false),
                'follow_up_at' => $data['follow_up_at'] ?? null,
                'photos' => $existingPhotos,
            ]);

            $this->access->touchInteraction($grant);
        });

        return back()->with('success', 'تغییرات خاطره ذخیره شد.');
    }

    private function validateEntryData(Request $request): array
    {
        return $request->validate([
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
    }

    public function storeAssistObservation(Request $request, Post $restaurant)
    {
        $data = $request->validate([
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

        $grant = $request->attributes->get('assist_grant');
        $session = $request->attributes->get('assist_session');
        $photos = $this->storePhotos($request);

        $entry = DB::transaction(function () use ($request, $data, $grant, $session, $restaurant, $photos) {
            $entry = PrJournalEntry::create([
                'pr_user_id' => $request->user()->id,
                'restaurant_id' => $restaurant->id,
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

            $this->access->audit(
                $request,
                $session,
                $grant,
                'assist.observation.created',
                'assist.cafe.profile.view',
                ['type' => $entry->type, 'needs_help' => $entry->needs_help],
                PrJournalEntry::class,
                $entry->id
            );
            $this->access->touchInteraction($grant);

            return $entry;
        });

        return back()->with('success', 'مشاهده یا مورد پیگیری در دفتر همراهی ثبت شد.');
    }

    private function storePhotos(Request $request): array
    {
        $photos = [];
        foreach ($request->file('photos', []) as $photo) {
            $photos[] = function_exists('image_upload')
                ? image_upload($photo, 'storage/people/journal/', 'max:1600')
                : $photo->store('people/journal', 'public');
        }

        return $photos;
    }
}
