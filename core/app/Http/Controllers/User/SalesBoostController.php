<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Models\RestaurantCustomer;
use App\Models\SalesBoostRequest;
use App\Services\SalesBoostPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class SalesBoostController extends Controller
{
    public function __construct(private SalesBoostPricingService $pricing)
    {
    }

    public function index(Request $request)
    {
        return Inertia::render('User/SalesBoost/Index', [
            'requests' => SalesBoostRequest::query()
                ->where('user_id', $request->user()->id)
                ->with('restaurant:id,title')
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(fn (SalesBoostRequest $row) => $this->requestPayload($row)),
            'restaurants' => $this->restaurantPayloads($request),
            'pricing' => $this->pricing->settings(),
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('User/SalesBoost/Create', [
            'restaurants' => $this->restaurantPayloads($request),
            'pricing' => $this->pricing->settings(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->pricing->settings()['enabled'], 404);

        $data = $request->validate([
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'goal' => ['required', 'string', 'max:255'],
            'message_body' => ['required', 'string', 'max:1000'],
            'preferred_send_at' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'audience_count' => ['required', 'integer', 'min:1'],
            'filters' => ['nullable', 'array'],
            'filters.gender' => ['nullable', 'in:male,female'],
            'filters.venue' => ['nullable', 'in:cafe,restaurant'],
            'filters.grade' => ['nullable', 'in:high,low'],
            'filters.time' => ['nullable', 'in:day,night'],
            'filters.exclude_inactive' => ['nullable', 'boolean'],
            'include_link' => ['nullable', 'boolean'],
            'message_link' => ['nullable', 'required_if:include_link,true', 'url', 'max:500'],
        ]);

        $restaurant = Post::query()
            ->where('id', $data['post_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $localAudience = $this->localAudienceCount((int) $restaurant->id);
        $availableAudience = $this->pricing->settings()['global_pool_size'] + $localAudience;
        $includeLink = filter_var($data['include_link'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $quote = $this->pricing->calculate(
            (int) $data['audience_count'],
            (array) ($data['filters'] ?? []),
            $availableAudience,
            $includeLink
        );

        SalesBoostRequest::create([
            'user_id' => $request->user()->id,
            'post_id' => $restaurant->id,
            'status' => SalesBoostRequest::STATUS_PENDING,
            'solution_type' => SalesBoostRequest::TYPE_SMS,
            'goal' => $data['goal'],
            'message_body' => $data['message_body'],
            'include_link' => $includeLink,
            'message_link' => $includeLink ? ($data['message_link'] ?? null) : null,
            'link_surcharge' => (int) $quote['link_surcharge'],
            'preferred_send_at' => $data['preferred_send_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'filters' => $quote['filters'],
            'audience_count' => (int) $data['audience_count'],
            'unit_price' => $quote['unit_price'],
            'total_price' => $quote['total_price'],
            'base_pool_size' => $availableAudience,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('sales-boost.index')
            ->with('success', 'درخواست افزایش فروش ثبت شد. کارشناسان ما پس از بررسی با شما تماس می‌گیرند.');
    }

    public function storeContent(Request $request)
    {
        abort_unless($this->pricing->settings()['enabled'], 404);

        $data = $request->validate([
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'goal' => ['required', 'string', 'max:255'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $restaurant = Post::query()
            ->where('id', $data['post_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        SalesBoostRequest::create([
            'user_id' => $request->user()->id,
            'post_id' => $restaurant->id,
            'status' => SalesBoostRequest::STATUS_PENDING,
            'solution_type' => SalesBoostRequest::TYPE_CONTENT,
            'goal' => $data['goal'],
            'notes' => $data['notes'],
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('sales-boost.index')
            ->with('success', 'درخواست تولید محتوا ثبت شد. کارشناسان ما برای هماهنگی با شما تماس می‌گیرند.');
    }

    protected function restaurantPayloads(Request $request): array
    {
        $globalPool = $this->pricing->settings()['global_pool_size'];

        return Post::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(function (Post $restaurant) use ($globalPool) {
                $localAudience = $this->localAudienceCount((int) $restaurant->id);

                return [
                    'id' => (int) $restaurant->id,
                    'title' => $restaurant->title,
                    'local_audience' => $localAudience,
                    'available_audience' => $globalPool + $localAudience,
                ];
            })
            ->values()
            ->all();
    }

    protected function localAudienceCount(int $restaurantId): int
    {
        $phones = collect();

        if (Schema::hasTable('restaurant_customers')) {
            $phones = $phones->merge(
                RestaurantCustomer::query()
                    ->where('restaurant_id', $restaurantId)
                    ->whereNotNull('phone')
                    ->pluck('phone')
            );
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'phone_number')) {
            $phones = $phones->merge(
                Order::query()
                    ->where('restaurant_id', $restaurantId)
                    ->whereNotNull('phone_number')
                    ->pluck('phone_number')
            );
        }

        return $phones
            ->map(fn ($phone) => preg_replace('/\D+/', '', (string) $phone))
            ->filter()
            ->unique()
            ->count();
    }

    protected function requestPayload(SalesBoostRequest $row): array
    {
        return [
            'id' => (int) $row->id,
            'restaurant' => optional($row->restaurant)->title,
            'solution_type' => $row->solution_type ?: SalesBoostRequest::TYPE_SMS,
            'solution_label' => SalesBoostRequest::solutionLabel($row->solution_type),
            'goal' => $row->goal,
            'notes' => $row->notes,
            'audience_count' => (int) $row->audience_count,
            'unit_price' => (int) $row->unit_price,
            'total_price' => (int) $row->total_price,
            'status' => $row->status,
            'preferred_send_at' => optional($row->preferred_send_at)->format('Y-m-d H:i'),
            'created_at' => optional($row->created_at)->format('Y-m-d H:i'),
        ];
    }
}
