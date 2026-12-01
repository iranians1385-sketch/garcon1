<?php

namespace App\Http\Controllers\User;

use App\Models\Order;
use App\Models\Post;
use App\Services\AI\GisooClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Thin backend for the waiter voice assistant.
 *
 * Speech recognition and command understanding run entirely on the device; this controller
 * only (1) hands the client a compact, permission-aware snapshot of the venue (menu lexicon,
 * tables, active orders, journeys, action URLs) and (2) records an audit trail. All mutations
 * go through the EXISTING order endpoints (createOrder / updateOrder / updateOrderStatus) so
 * pricing, payments, service fees, journeys and permissions stay in one place.
 */
class VoiceAssistantController extends GarconController
{
    public function context(Request $request, Post $restaurant): JsonResponse
    {
        $user = $request->user();
        $this->assertGarconAccess($user, $restaurant);

        $postOptions = post_options($restaurant->id);
        $paymentService = app(\App\Services\OrderCounterPaymentService::class);
        $orders = $this->activeOrdersForRestaurant($restaurant, $postOptions)
            ->map(function (Order $order) use ($restaurant, $postOptions, $paymentService) {
                $o = $this->formatOrderForFrontend($order, $restaurant, $postOptions);

                return [
                    'id' => $o['id'],
                    'type' => $o['type'],
                    'type_label' => $o['type_label'] ?? null,
                    'status' => $o['status'],
                    'status_label' => $o['status_label'] ?? $o['status'],
                    'payment_mode' => $o['payment_mode'] ?? null,
                    'is_paid' => (bool) ($o['is_paid'] ?? false),
                    'customer_name' => $o['customer_name'] ?? null,
                    'phone_number' => $o['phone_number'] ?? null,
                    'address' => $o['address'] ?? null,
                    'message' => $o['message'] ?? null,
                    'table_number' => $o['table_number'] ?? null,
                    'table_id' => $o['table_id'] ?? null,
                    'table_label' => $o['table_label'] ?? null,
                    'created_at' => $o['created_at'] ?? null,
                    'routes' => $o['routes'] ?? [],
                    // payment: exact amount updateOrderStatus expects the tenders to sum to (price + service fee)
                    'price' => (float) ($order->price ?? 0),
                    // updateOrderStatus validates tenders against the STORED price, while the list shows the
                    // recalculated item total; send the server's number and flag when the two disagree
                    'collectible' => $this->voiceStoredCollectible($order, $paymentService),
                    'stored_price' => (float) ($order->getRawOriginal('price') ?? 0),
                    'payment' => $paymentService->tenderPayload($order),
                    'items' => collect($o['items'] ?? [])->map(fn ($i) => [
                        'id' => $i['id'] ?? null,
                        'menu_id' => $i['menu']['id'] ?? null,
                        'name' => $i['menu']['name'] ?? '',
                        'quantity' => (int) ($i['quantity'] ?? 1),
                        'variant_title' => $i['variant_title'] ?? '',
                        'extras' => collect($i['extras'] ?? [])->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                        'unit_price' => (float) ($i['unit_price'] ?? 0),
                    ])->values()->all(),
                ];
            })->values()->all();

        $menu = collect($this->getRestaurantMenuItemsForOrderEdit($restaurant))
            ->map(fn ($m) => [
                'id' => $m['id'],
                'name' => $m['name'],
                'price' => $m['price'],
                'active' => (bool) ($m['active'] ?? true),
                'category' => $m['category_name'] ?? null,
                // Same shape the staff order panel (QuickOrderModal + useMenuVariants) consumes, so the
                // assistant resolves variants, add-ons and prices with exactly the panel's rules.
                'variant_pricing_mode' => $m['variant_pricing_mode'] ?? null,
                'variant_options' => $m['variant_options'] ?? [],
                'variants' => $m['variants'] ?? [],
                'extra_groups' => $m['extra_groups'] ?? [],
                'extras' => $m['extras'] ?? [],
            ])->values()->all();

        $placeholder = 987654321;

        return response()->json([
            'success' => true,
            'restaurant' => ['id' => $restaurant->id, 'title' => $restaurant->title],
            'menu' => $menu,
            'tables' => $this->getSeatingTablesForOrderPanel($restaurant),
            'waiter_calls' => $this->voiceWaiterCalls($restaurant, $postOptions),
            'orders' => $orders,
            'order_journeys' => $restaurant->getOrderJourneyConfig(),
            'ai' => [
                'gisoo' => (bool) config('services.gisoo.enabled', false),
                'model' => config('services.gisoo.model', 'DeepSeek-V4.1-Flash'),
            ],
            'can' => [
                'create' => $user->hasPermission(['orders.manage', 'orders.edit']),
                'edit' => $user->hasPermission(['orders.manage', 'orders.edit']),
                'status' => $user->hasPermission(['orders.manage', 'orders.status.manage']),
                'delete' => $user->hasPermission(['orders.manage', 'orders.delete']),
                'payment' => $user->hasPermission(['orders.manage', 'orders.status.manage']),
            ],
            'urls' => [
                'create' => route('venues.createOrder', $restaurant->id),
                'update' => str_replace((string) $placeholder, '__ID__', route('venues.updateOrder', $placeholder)),
                'status' => str_replace((string) $placeholder, '__ID__', route('venues.updateOrderStatus', ['order' => $placeholder, 'status' => '__STATUS__'])),
                'delete' => str_replace((string) $placeholder, '__ID__', route('venues.deleteOrder', $placeholder)),
                'log' => route('garcon.voice.log', $restaurant->id),
                'ai_validate' => route('garcon.voice.ai.validate', $restaurant->id),
                'sample' => route('garcon.voice.sample', $restaurant->id),
                'customers' => route('venues.orderCustomerSuggest', $restaurant->id),
                'customer_attach' => route('garcon.voice.customer', $restaurant->id),
                'resolve_call' => str_replace((string) $placeholder, '__ID__', route('venues.resolveWaiterCall', $placeholder)),
            ],
            'speech' => [
                'model_url' => config('services.voice_assistant.model_url') ?: asset('assets/voice/vosk-model-small-fa-0.42.vmodel'),
                'model_version' => config('services.voice_assistant.model_version', 'fa-small-0.42'),
                'shenava_url' => config('services.voice_assistant.shenava_url') ?: asset('assets/voice/shenava/koochik-ctc.vmodel'),
                'shenava_version' => config('services.voice_assistant.shenava_version', 'koochik-ctc-v1.0'),
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    public function validateTranscript(Request $request, Post $restaurant, GisooClient $gisoo): JsonResponse
    {
        $this->assertGarconAccess($request->user(), $restaurant);

        if (!config('services.gisoo.enabled', false)) {
            return response()->json(['success' => false, 'message' => __('اعتبارسنجی هوشمند فعال نیست.')], 503);
        }

        $data = $request->validate([
            'transcript' => ['required', 'string', 'max:500'],
            'stt_confidence' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'history' => ['nullable', 'array', 'max:6'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:300'],
        ]);

        $history = collect($data['history'] ?? [])
            ->map(fn ($turn) => [
                'role' => $turn['role'],
                'content' => mb_substr($turn['content'], 0, 300),
            ])
            ->values()
            ->all();

        try {
            $result = $gisoo->analyzeTranscript($data['transcript'], [
                'stt_confidence' => (float) ($data['stt_confidence'] ?? 1),
                'history' => $history,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Gisoo AI connection failed', ['restaurant_id' => $restaurant->id]);
            return response()->json(['success' => false, 'message' => __('اتصال به اعتبارسنجی هوشمند برقرار نشد.')], 503);
        } catch (RuntimeException $e) {
            Log::warning('Gisoo AI validation failed', [
                'restaurant_id' => $restaurant->id,
                'message' => $e->getMessage(),
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }

        return response()->json(['success' => true, 'result' => $result]);
    }

    protected function voiceStoredCollectible(Order $order, $paymentService): int
    {
        $stored = clone $order;
        $stored->price = $order->getRawOriginal('price');

        return (int) $paymentService->collectibleToman($stored);
    }

    /** Pending call-waiter requests of this venue (same source as the panel's calls list). */
    protected function voiceWaiterCalls(Post $restaurant, $postOptions): array
    {
        if (empty($postOptions->allow_call_waiter) || !method_exists($this, 'getPendingWaiterCallsForRestaurant')) {
            return [];
        }

        try {
            return collect($this->getPendingWaiterCallsForRestaurant($restaurant))
                ->map(fn ($call) => [
                    'id' => $call->id,
                    'table_no' => $call->table_no ?? null,
                    'created_at' => optional($call->created_at)->toIso8601String(),
                ])->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Link a voice-created order to the venue's loyalty club (find by phone or quick-create), the same
     * way checkout does. Never overwrites a known club name with an empty/placeholder order name.
     */
    public function attachCustomer(Request $request, Post $restaurant): JsonResponse
    {
        $this->assertGarconAccess($request->user(), $restaurant);
        $data = $request->validate(['order_id' => ['required', 'integer']]);

        $order = Order::where('id', $data['order_id'])->where('restaurant_id', $restaurant->id)->first();
        if (!$order || !normalize_iranian_mobile($order->phone_number)) {
            return response()->json(['success' => false, 'message' => 'no_phone'], 422);
        }
        $phone = normalize_iranian_mobile($order->phone_number);
        $existing = \App\Models\RestaurantCustomer::where('restaurant_id', $restaurant->id)->where('phone', $phone)->first();
        $knownName = $existing?->name;
        $orderName = trim((string) $order->customer_name);
        $placeholder = $orderName === '' || str_contains($orderName, 'بدون اطلاعات');

        try {
            if ($placeholder && $knownName) {
                $order->customer_name = $knownName; // keep the club name; also fixes the order's display name
            }
            $customer = app(\App\Services\Loyalty\CustomerService::class)->upsertFromOrder($order);
            if ($customer && $placeholder && !$knownName && str_contains((string) $customer->name, 'بدون اطلاعات')) {
                $customer->name = null;
                $customer->save();
            }
            if ($customer) {
                $order->customer_id = $customer->id;
                $order->save();
            }
        } catch (\Throwable $e) {
            Log::warning('voice attachCustomer failed', ['order_id' => $order->id, 'message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'failed'], 500);
        }

        return response()->json([
            'success' => (bool) $customer,
            'customer' => $customer ? ['id' => $customer->id, 'name' => $customer->name, 'created' => !$existing] : null,
        ]);
    }

    public function log(Request $request, Post $restaurant): JsonResponse
    {
        $this->assertGarconAccess($request->user(), $restaurant);

        $data = $request->validate([
            'utterance_id' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'transcript' => ['nullable', 'string', 'max:500'],
            'intent' => ['nullable', 'string', 'max:40'],
            // heard = every recognised utterance (before any action), the rest are outcomes
            'outcome' => ['required', 'string', 'in:heard,executed,cancelled,failed,undone,read'],
            'order_id' => ['nullable', 'integer'],
            'engine' => ['nullable', 'string', 'max:20'],
            'confidence' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'stt_confidence' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'unknown_words' => ['nullable', 'integer', 'min:0', 'max:100'],
            'detail' => ['nullable', 'string', 'max:1000'],
            'latency_ms' => ['nullable', 'integer', 'min:0', 'max:600000'],
            'startup_ms' => ['nullable', 'integer', 'min:0', 'max:600000'],
            // tuning data: every recognizer hypothesis (n-best) with source + confidence
            'alternatives' => ['nullable', 'array', 'max:8'],
            'alternatives.*' => ['nullable'],
            'alternatives.*.text' => ['nullable', 'string', 'max:300'],
            'alternatives.*.source' => ['nullable', 'string', 'max:20'],
            'alternatives.*.confidence' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'alternatives.*.chosen' => ['nullable', 'boolean'],
            'words' => ['nullable', 'array', 'max:60'],
            'words.*.w' => ['nullable', 'string', 'max:60'],
            'words.*.c' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'corrections' => ['nullable', 'array', 'max:6'],
            'corrections.*.from' => ['nullable', 'string', 'max:300'],
            'corrections.*.to' => ['nullable', 'string', 'max:300'],
            'corrections.*.how' => ['nullable', 'string', 'max:20'],
            'issues' => ['nullable', 'array', 'max:20'],
            'issues.*' => ['nullable', 'string', 'max:40'],
            'items' => ['nullable', 'array', 'max:20'],
            'slots' => ['nullable', 'array'],
            'table' => ['nullable', 'integer'],
            'audio' => ['nullable', 'array'],
            'sample' => ['nullable', 'string', 'max:80'],
        ]);

        // alternatives may arrive as plain strings (older clients)
        if (!empty($data['alternatives'])) {
            $data['alternatives'] = array_values(array_map(
                fn ($a) => is_array($a) ? array_intersect_key($a, array_flip(['text', 'source', 'confidence', 'chosen'])) : ['text' => mb_substr((string) $a, 0, 300)],
                $data['alternatives']
            ));
        }
        if (isset($data['slots'])) {
            $data['slots'] = json_decode(mb_substr(json_encode($data['slots'], JSON_UNESCAPED_UNICODE), 0, 2000), true) ?: null;
        }

        // Dedicated local log, one JSON object per line: storage/logs/voice-YYYY-MM-DD.log (server-side only,
        // never sent anywhere). Analyse with e.g. `php artisan voice:log-report` or any JSON-lines tool.
        try {
            file_put_contents(
                storage_path('logs/voice-' . now()->format('Y-m-d') . '.log'),
                json_encode(['at' => now()->toIso8601String(), 'restaurant_id' => $restaurant->id, 'user_id' => $request->user()->id] + $data, JSON_UNESCAPED_UNICODE) . "\n",
                FILE_APPEND | LOCK_EX
            );
        } catch (\Throwable $e) {
            // logging must never break the assistant
        }

        return response()->json(['success' => true]);
    }

    /**
     * Opt-in local audio sample of one utterance (16 kHz mono WAV) for replay/tuning.
     * Stored only on this server: storage/app/voice-samples/YYYY-MM-DD/<utterance>.wav (+ .json).
     */
    public function sample(Request $request, Post $restaurant): JsonResponse
    {
        $this->assertGarconAccess($request->user(), $restaurant);

        $data = $request->validate([
            'utterance_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'audio' => ['required', 'file', 'max:4096'],
            'transcript' => ['nullable', 'string', 'max:500'],
            'intent' => ['nullable', 'string', 'max:40'],
        ]);

        $file = $request->file('audio');
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 12);
        if (substr($head, 0, 4) !== 'RIFF' || substr($head, 8, 4) !== 'WAVE') {
            return response()->json(['success' => false, 'message' => 'not a wav file'], 422);
        }

        $dir = 'voice-samples/' . now()->format('Y-m-d');
        $name = $data['utterance_id'];
        Storage::disk('local')->putFileAs($dir, $file, $name . '.wav');
        Storage::disk('local')->put($dir . '/' . $name . '.json', json_encode([
            'at' => now()->toIso8601String(),
            'restaurant_id' => $restaurant->id,
            'user_id' => $request->user()->id,
            'transcript' => $data['transcript'] ?? null,
            'intent' => $data['intent'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return response()->json(['success' => true, 'path' => $dir . '/' . $name . '.wav']);
    }
}