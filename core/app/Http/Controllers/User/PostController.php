<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Mails\RestaurantOrder;
use App\Models\Allergy;
use App\Models\ImageMenu;
use App\Models\Language;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\MenuExtra;
use App\Models\MenuExtraGroup;
use App\Models\MenuVariant;
use App\Models\MenuVariantOption;
use App\Models\Order;
use App\Models\OrderAlertFallback;
use App\Models\OrderItem;
use App\Models\OrderItemExtra;
use App\Models\Post;
use App\Models\PostOption;
use App\Models\PostView;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserOption;
use App\Models\WaiterCall;
use App\Models\RestaurantTable;
use App\Services\AlertSoundCatalog;
use App\Services\FcmPushService;
use App\Services\MobileAlertRealtimeService;
use App\Services\GuestPhoneTrustService;
use App\Services\SmsService;
use App\Services\SmsCreditService;
use App\Services\OrderCounterPaymentService;
use App\Services\OrderOnlinePaymentService;
use App\Services\OrderPaymentCalculator;
use App\Services\Loyalty\CustomerService;
use App\Services\Loyalty\LoyaltyCheckoutService;
use App\Services\Loyalty\LoyaltyOrderHook;
use App\Services\Order\OrderSplitService;
use App\Services\OrderServiceFeeResolver;
use App\Services\SalesRepCommissionService;
use App\Services\Venue\VenueBusinessTypeService;
use App\Services\Venue\VenueSetupProgressService;
use Carbon\Carbon;
use Cviebrock\EloquentSluggable\Services\SlugService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Morilog\Jalali\Jalalian;
use Throwable;

class PostController extends Controller
{
    private const SERVICE_FEE_TRANSACTION_TYPE = 'restaurant_service_fee';
    private const DEFAULT_RESTAURANT_TEMPLATE = 'modern-theme';
    private const PRIVATE_TEMPLATE_OPTION = 'allowed_private_templates';
    private const PRIVATE_RESTAURANT_TEMPLATES = [
        'private-modern-theme',
        'gozar',
        'kaf',
        'dejavu',
        'kohan',
        'hame',
        'private-qahvechi',
    ];

    /**
     * Currently active theme namespace.
     *
     * @var string|null
     */
    protected $activeTheme;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    private function userCanAccessRestaurant(Post $restaurant, string|array $permissions, string|array $fallbackPermissions = []): bool
    {
        $user = request()->user();
        if (!$user) {
            return false;
        }

        $allowedPermissions = array_values(array_unique(array_merge(
            is_array($fallbackPermissions) ? $fallbackPermissions : [$fallbackPermissions],
            is_array($permissions) ? $permissions : [$permissions]
        )));
        $assignedUserIds = json_decode($restaurant->user_ids ?? '[]', true);
        $isAssigned = is_array($assignedUserIds)
            && in_array((int) $user->id, array_map('intval', $assignedUserIds), true);
        $ownsRestaurant = (int) $restaurant->user_id === (int) $user->id;

        return ($ownsRestaurant || $isAssigned) && $user->hasPermission($allowedPermissions);
    }

    private function userCanManageRestaurantMenu(Post $restaurant, string|array $permissions): bool
    {
        return $this->userCanAccessRestaurant($restaurant, $permissions, 'menu.manage');
    }

    private function restaurantOwnerPlanLimit(Post $restaurant, string $setting): mixed
    {
        return $restaurant->user?->plan()?->settings->{$setting} ?? '999';
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    private function venueBusinessTypeOptions(): array
    {
        $types = config('venue_business_types.types', []);
        $options = [];

        foreach ($types as $value => $meta) {
            $options[] = [
                'value' => $value,
                'label' => $meta['label'] ?? $value,
                'description' => match ($value) {
                    VenueBusinessTypeService::CAFE => 'مناسب کافه‌ها. دسته‌های منو ساده؛ همه سفارش‌ها در یک فاکتور.',
                    VenueBusinessTypeService::RESTAURANT => 'مناسب رستوران‌ها. دسته‌های منو ساده؛ همه سفارش‌ها در یک فاکتور.',
                    VenueBusinessTypeService::CAFE_RESTAURANT => 'کافه و رستوران در یک مجموعه. منوی ساده؛ همه سفارش‌ها در یک فاکتور.',
                    VenueBusinessTypeService::FOOD_COURT => 'چند پیشخوان جدا. سفارش هر پیشخوان به‌صورت جداگانه ثبت می‌شود.',
                    default => '',
                },
            ];
        }

        return $options;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = request()->user();

        $restaurants = Post::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereJsonContains('user_ids', $user->id);
        })->withCount('views')->latest()->get();

        $setupProgressService = app(VenueSetupProgressService::class);

        $mapped = $restaurants->map(function ($restaurant) use ($setupProgressService) {
            return [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
                'slug' => $restaurant->slug,
                'logo' => !empty($restaurant->main_image) && $restaurant->main_image !== 'default.png'
                    ? asset('storage/restaurant/logo/'.$restaurant->main_image)
                    : null,
                'created_at_human' => jdate($restaurant->created_at)->format('d, M Y h:i A'),
                'scans_count' => (int) $restaurant->views_count,
                'allow_seating_control' => !empty(post_options($restaurant->id)->allow_seating_control),
                'setup_progress' => $setupProgressService->forVenueCard($restaurant),
            ];
        })->values();

        $incomplete = $mapped
            ->filter(fn (array $item) => !($item['setup_progress']['is_complete'] ?? true))
            ->sortBy(fn (array $item) => $item['setup_progress']['percent'] ?? 0)
            ->values();

        $focusVenue = $incomplete->first();

        return Inertia::render('User/Restaurants', [
            'restaurants' => $mapped,
            'setup_focus' => $focusVenue ? [
                'id' => $focusVenue['id'],
                'title' => $focusVenue['title'],
                'logo' => $focusVenue['logo'],
                'percent' => $focusVenue['setup_progress']['percent'],
                'summary' => $focusVenue['setup_progress']['summary'],
                'next_step' => $focusVenue['setup_progress']['next_step'],
                'setup_href' => route('venues.setup', $focusVenue['id']),
                'incomplete_count' => $incomplete->count(),
            ] : null,
            'can_use_whatsapp' => is_plugin_enabled('quickorder'),
            'labels' => [
                'pageTitle' => 'مجموعه‌های شما',
                'pageSubtitle' => 'منو، QR و راه‌اندازی هر مجموعه را از اینجا مدیریت کنید.',
                'addRestaurant' => ___('Add Restaurant'),
                'emptyState' => ___('No restaurants available.'),
                'emptyAction' => ___('Add New'),
                'scans' => ___('Scans'),
                'created' => ___('Created'),
                'menus' => ___('Menus'),
                'qrCode' => ___('QR Code'),
                'publicView' => ___('Public View'),
                'edit' => ___('Edit'),
                'delete' => ___('Delete'),
                'whatsappOrdering' => ___('WhatsApp Ordering'),
                'orderWorkflow' => ___('Order Workflow'),
                'seating' => 'کنترل میز',
                'confirmDelete' => ___('Are you sure?'),
                'confirmDeleteTitle' => 'حذف مجموعه',
                'confirmDeleteMessage' => 'این مجموعه و دسترسی‌های مرتبط حذف می‌شود. این کار قابل بازگشت نیست.',
                'cancel' => ___('Cancel') ?: 'انصراف',
                'ready' => 'آماده',
                'setupInProgress' => 'در حال راه‌اندازی',
                'continueSetup' => 'ادامه راه‌اندازی',
                'nextStep' => 'گام بعدی',
                'viewGuide' => 'راهنمای کامل',
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $templates = $this->getPostTemplates(null, request()->user());
        return Inertia::render('User/RestaurantsCreate', [
            'templates' => array_values($templates),
            'defaults' => [
                'theme_color' => config('settings.theme_color') ?? '#22c55e',
                'venue_business_type' => config('venue_business_types.default_for_new_venues', 'cafe'),
                'logo_url' => asset('storage/restaurant/logo/default.png'),
                'cover_url' => asset('storage/restaurant/cover/default.png'),
            ],
            'businessTypes' => $this->venueBusinessTypeOptions(),
            'labels' => [
                'title' => ___('Add Restaurant'),
                'save' => ___('Save'),
            ],
            'wizardLabels' => [
                'pageTitle' => 'ساخت مجموعه جدید',
                'pageSubtitle' => 'مرحله‌به‌مرحله مجموعه خود را بسازید — کمتر از ۵ دقیقه.',
                'step1Title' => 'شناسه مجموعه',
                'step1Subtitle' => 'نام و نوع کسب‌وکار را مشخص کنید.',
                'step2Title' => 'اطلاعات تماس',
                'step2Subtitle' => 'راه‌های ارتباطی و آدرس مجموعه.',
                'step3Title' => 'هویت بصری',
                'step3Subtitle' => 'لوگو و کاور اختیاری‌اند؛ در صورت خالی بودن، تصویر پیش‌فرض استفاده می‌شود.',
                'step4Title' => 'بررسی و ساخت',
                'step4Subtitle' => 'اطلاعات را مرور کنید و مجموعه را بسازید.',
                'next' => 'مرحله بعد',
                'submit' => 'ساخت مجموعه',
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse|RedirectResponse
     */
    public function store(Request $request)
    {
        if (!config('settings.non_active_allow') && !$request->user()->hasVerifiedEmail()) {
            quick_alert_error(___('Verify your email address to post any content.'));
            return back()->withInput();
        }

        $validator = Validator::make($request->all(), [
            'color' => ['required'],
            'cover_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'main_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'slug' => ['nullable', 'alpha_dash', 'unique:posts'],
            'title' => ['required', 'string', 'max:150'],
            'sub_title' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'address' => ['required', 'string', 'max:255'],
            'timing' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'restaurant_template' => ['required', Rule::in(array_keys($this->getPostTemplates(null, $request->user())))],
            'venue_business_type' => ['required', Rule::in(app(VenueBusinessTypeService::class)->validTypes())],
        ]);
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $cover_image = $request->hasFile('cover_image')
            ? image_upload($request->file('cover_image'), 'storage/restaurant/cover/', '300')
            : 'default.png';
        $main_image = $request->hasFile('main_image')
            ? image_upload($request->file('main_image'), 'storage/restaurant/logo/', 'max:1600')
            : 'default.png';

        $post = Post::create([
            'user_id' => request()->user()->id,
            'color' => $request->color,
            'title' => $request->title,
            'slug' => !empty($request->slug)
                ? $request->slug
                : SlugService::createSlug(Post::class, 'slug', $request->title),
            'sub_title' => $request->sub_title,
            'description' => $request->description,
            'timing' => $request->timing,
            'phone' => $request->phone,
            'address' => $request->address,
            'main_image' => $main_image,
            'cover_image' => $cover_image,
        ]);

        $default_options = [
            'restaurant_template' => $request->restaurant_template,
            'allow_call_waiter' => 1,
            'allow_seating_control' => 0,
            'restaurant_on_table_order' => 1,
            'restaurant_takeaway_order' => 1,
            'restaurant_delivery_order' => 0,
            'restaurant_delivery_charge' => 0,
            'restaurant_send_order_notification' => 1,
            'restaurant_online_payment' => 0,
        ];
        foreach ($default_options as $key => $value) {
            PostOption::updatePostOption($post->id, $key, $value);
        }
        apply_iranian_restaurant_defaults($post->id);

        $businessTypeService = app(VenueBusinessTypeService::class);
        $businessTypeService->setBusinessType($post, $request->get('venue_business_type'));
        $businessTypeService->setMenuManagementV2($post, true);
        $businessTypeService->ensureDefaultCounter($post);

        quick_alert_success(___('Saved Successfully.'));

        return redirect()->route('venues.setup', $post);
    }

    /**
     * Guided setup checklist after venue creation.
     */
    public function setup(Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, ['restaurants.manage', 'restaurants.create', 'restaurants.edit'])) {
            return abort(404);
        }

        $progress = app(VenueSetupProgressService::class)->forVenue($restaurant);

        return Inertia::render('User/VenueSetupGuide', [
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
                'slug' => $restaurant->slug,
                'logo' => !empty($restaurant->main_image) && $restaurant->main_image !== 'default.png'
                    ? asset('storage/restaurant/logo/'.$restaurant->main_image)
                    : null,
                'public_url' => route('publicView', $restaurant->slug),
            ],
            'progress' => $progress,
            'labels' => [
                'title' => $progress['is_complete'] ? 'راه‌اندازی تکمیل شد' : 'راه‌اندازی مجموعه',
                'subtitle' => $progress['headline'],
                'progressTitle' => 'پیشرفت راه‌اندازی',
                'progressSubtitle' => $progress['summary'],
                'completeTitle' => 'مجموعه آماده پذیرش مشتری است',
                'completeSubtitle' => 'منو و QR آماده‌اند. لینک عمومی را باز کنید یا به لیست مجموعه‌ها برگردید.',
                'goToPanel' => 'بازگشت به مجموعه‌ها',
                'backToList' => 'بعداً ادامه می‌دهم',
                'currentStep' => 'گام فعلی',
                'allSteps' => 'همه گام‌ها',
                'optional' => 'اختیاری',
                'locked' => 'قفل',
                'done' => 'انجام شد',
                'minutes' => 'دقیقه',
                'openPublic' => 'مشاهده منوی عمومی',
            ],
        ]);
    }

    /**
     * Mark public preview step as seen during onboarding.
     */
    public function markSetupPreviewSeen(Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, ['restaurants.manage', 'restaurants.create', 'restaurants.edit'])) {
            return response()->json(['ok' => false], 403);
        }

        app(VenueSetupProgressService::class)->markPreviewSeen($restaurant);

        return response()->json(['ok' => true]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\Post $restaurant
     */
    public function edit(Post $restaurant)
    {
        if ($this->userCanAccessRestaurant($restaurant, 'restaurants.edit', 'restaurants.manage')) {
            $postOptions = post_options($restaurant->id);

            $templates = $this->getPostTemplates($restaurant);

            $post = $restaurant;

            $optionKeys = [
                'restaurant_template',
                'menu_layout',
                'default_language',
                'currency_code',
                'currency_sign',
                'currency_pos',
                'allow_call_waiter',
                'allow_seating_control',
                'restaurant_on_table_order',
                'restaurant_takeaway_order',
                'restaurant_delivery_order',
                'restaurant_delivery_charge',
                'restaurant_send_order_notification',
                'restaurant_online_payment',
                'restaurant_order_journeys',
                AlertSoundCatalog::ORDER_OPTION,
                AlertSoundCatalog::COUNTER_OPTION,
            ];

            $businessTypeService = app(VenueBusinessTypeService::class);

            $optionsPayload = [];
            foreach ($optionKeys as $optionKey) {
                $optionsPayload[$optionKey] = $postOptions->{$optionKey} ?? null;
            }
            $optionsPayload['restaurant_template'] = $this->resolveRestaurantTemplate(
                $optionsPayload['restaurant_template'] ?? null,
                $restaurant
            );
            $optionsPayload['modern_theme_colors'] = sanitize_modern_theme_colors(
                data_get($postOptions, 'modern_theme_colors')
            );
            $optionsPayload[AlertSoundCatalog::ORDER_OPTION] = AlertSoundCatalog::normalize(
                is_string($postOptions->{AlertSoundCatalog::ORDER_OPTION} ?? null)
                    ? $postOptions->{AlertSoundCatalog::ORDER_OPTION}
                    : null
            );
            $optionsPayload[AlertSoundCatalog::COUNTER_OPTION] = AlertSoundCatalog::normalize(
                is_string($postOptions->{AlertSoundCatalog::COUNTER_OPTION} ?? null)
                    ? $postOptions->{AlertSoundCatalog::COUNTER_OPTION}
                    : null
            );
            $optionsPayload['alert_sound_order_url'] = AlertSoundCatalog::publicUrl(
                is_string($postOptions->{AlertSoundCatalog::ORDER_FILE_OPTION} ?? null)
                    ? $postOptions->{AlertSoundCatalog::ORDER_FILE_OPTION}
                    : null
            );
            $optionsPayload['alert_sound_counter_url'] = AlertSoundCatalog::publicUrl(
                is_string($postOptions->{AlertSoundCatalog::COUNTER_FILE_OPTION} ?? null)
                    ? $postOptions->{AlertSoundCatalog::COUNTER_FILE_OPTION}
                    : null
            );
            $optionsPayload['alert_sound_order_name'] = AlertSoundCatalog::displayName($postOptions, AlertSoundCatalog::KIND_ORDER);
            $optionsPayload['alert_sound_counter_name'] = AlertSoundCatalog::displayName($postOptions, AlertSoundCatalog::KIND_COUNTER);
            $darkLogo = is_string($postOptions->logo_dark ?? null) ? $postOptions->logo_dark : '';
            $optionsPayload['dark_logo_url'] = $darkLogo !== ''
                && basename($darkLogo) === $darkLogo
                && $darkLogo !== 'default.png'
                && is_file(public_path('storage/restaurant/logo/'.$darkLogo))
                    ? asset('storage/restaurant/logo/'.$darkLogo)
                    : '';
            $favicon = is_string($postOptions->venue_favicon ?? null) ? $postOptions->venue_favicon : '';
            $optionsPayload['favicon_url'] = $favicon !== ''
                && basename($favicon) === $favicon
                && in_array(strtolower(pathinfo($favicon, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)
                && is_file(public_path('storage/restaurant/favicon/'.$favicon))
                    ? asset('storage/restaurant/favicon/'.$favicon)
                    : '';

            return Inertia::render('User/RestaurantsEdit', [
                'restaurant' => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'sub_title' => $post->sub_title,
                    'timing' => $post->timing,
                    'phone' => $post->phone,
                    'description' => $post->description,
                    'address' => $post->address,
                    'color' => $post->color,
                    'main_image' => $post->main_image,
                    'cover_image' => $post->cover_image,
                    'main_image_url' => asset('storage/restaurant/logo/' . ($post->main_image ?: 'default.png')),
                    'cover_image_url' => asset('storage/restaurant/cover/' . ($post->cover_image ?: 'default.png')),
                    'has_custom_logo' => !empty($post->main_image) && $post->main_image !== 'default.png',
                    'has_custom_cover' => !empty($post->cover_image) && $post->cover_image !== 'default.png',
                ],
                'defaults' => [
                    'logo_url' => asset('storage/restaurant/logo/default.png'),
                    'cover_url' => asset('storage/restaurant/cover/default.png'),
                ],
                'templates' => array_values($templates),
                'options' => $optionsPayload,
                'businessTypes' => $this->venueBusinessTypeOptions(),
                'venueBusinessType' => $businessTypeService->resolve($restaurant),
                'isVenueClassified' => $businessTypeService->isClassified($restaurant),
                'menuManagementV2' => $businessTypeService->usesMenuManagementV2($restaurant),
                'order_journeys' => $post->getOrderJourneyConfig(),
                'menu_url' => route('publicView', $restaurant->slug),
                'alert_sounds' => AlertSoundCatalog::forFrontend(),
                'labels' => [
                    'title' => ___('Edit Restaurant'),
                    'save' => ___('Save'),
                ],
            ]);
        } else {
            return abort(404);
        }
    }

    public function journeys(Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'restaurants.journeys.manage', 'restaurants.manage')) {
            return abort(404);
        }

        $eligibleRecipientIds = $this->restaurantAlertUserIds($restaurant);
        $phoneOverrides = $this->orderAlertPhoneOverrides($restaurant, $eligibleRecipientIds);
        $orderAlertRecipients = User::query()
            ->whereIn('id', $eligibleRecipientIds)
            ->orderBy('name')
            ->get(['id', 'name', 'phone_number'])
            ->map(fn (User $user) => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'phone_number' => $phoneOverrides[$user->id] ?? trim((string) $user->phone_number),
                'account_phone_number' => trim((string) $user->phone_number),
                'has_custom_phone_number' => isset($phoneOverrides[$user->id]),
                'is_owner' => (int) $user->id === (int) $restaurant->user_id,
            ])
            ->values()
            ->all();

        return Inertia::render('User/RestaurantsJourneys', [
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
                'slug' => $restaurant->slug,
                'color' => $restaurant->color,
                'main_image_url' => asset('storage/restaurant/logo/' . $restaurant->main_image),
            ],
            'order_journeys' => $restaurant->getOrderJourneyConfig(),
            'default_order_journeys' => Post::getDefaultOrderJourneyConfig(),
            'order_alert_recipients' => $orderAlertRecipients,
            'order_alert_user_ids' => $this->orderAlertRecipientUserIds($restaurant),
            'labels' => [
                'title' => ___('Order Journey Workflow'),
                'save' => ___('Save Workflow'),
                'addStep' => ___('Add step'),
            ],
        ]);
    }

    public function saveJourneys(Request $request, Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'restaurants.journeys.manage', 'restaurants.manage')) {
            return abort(404);
        }

        if ($request->has('order_alert_user_ids')) {
            $validated = $request->validate([
                'order_alert_user_ids' => ['required', 'array', 'min:1'],
                'order_alert_user_ids.*' => ['required', 'integer', 'distinct'],
            ]);
            $recipientIds = array_values(array_unique(array_map('intval', $validated['order_alert_user_ids'])));
            $invalidRecipientIds = array_diff($recipientIds, $this->restaurantAlertUserIds($restaurant));

            if (!empty($invalidRecipientIds)) {
                return back()->withErrors([
                    'order_alert_user_ids' => 'فقط صاحب مجموعه و کاربران متصل به همین مجموعه قابل انتخاب هستند.',
                ]);
            }

            $eligibleIds = $this->restaurantAlertUserIds($restaurant);
            $submittedPhoneNumbers = $request->input('order_alert_phone_numbers', []);
            if (!is_array($submittedPhoneNumbers)) {
                return back()->withErrors([
                    'order_alert_phone_numbers' => 'شماره‌های اعلان معتبر نیستند.',
                ]);
            }

            $phoneValidator = Validator::make(
                ['order_alert_phone_numbers' => $submittedPhoneNumbers],
                [
                    'order_alert_phone_numbers' => ['array'],
                    'order_alert_phone_numbers.*' => ['nullable', 'string', 'max:25'],
                ]
            );
            if ($phoneValidator->fails()) {
                return back()->withErrors($phoneValidator);
            }

            $unknownPhoneIds = array_diff(array_map('intval', array_keys($submittedPhoneNumbers)), $eligibleIds);
            if (!empty($unknownPhoneIds)) {
                return back()->withErrors([
                    'order_alert_phone_numbers' => 'شماره فقط برای کاربران متصل به همین مجموعه قابل تنظیم است.',
                ]);
            }

            $usersById = User::query()
                ->whereIn('id', $eligibleIds)
                ->get(['id', 'phone_number'])
                ->keyBy('id');
            $phoneOverrides = [];
            foreach ($submittedPhoneNumbers as $userId => $input) {
                $userId = (int) $userId;
                $input = trim((string) $input);
                if ($input === '') {
                    continue;
                }

                $mobile = normalize_iranian_mobile($input);
                if (!$mobile) {
                    return back()->withErrors([
                        "order_alert_phone_numbers.{$userId}" => 'شماره همراه معتبر وارد کنید (مثلاً 09123456789).',
                    ]);
                }

                $accountMobile = normalize_iranian_mobile((string) ($usersById->get($userId)?->phone_number ?? ''));
                if ($mobile !== $accountMobile) {
                    $phoneOverrides[$userId] = $mobile;
                }
            }

            PostOption::updatePostOption(
                $restaurant->id,
                'restaurant_order_alert_user_ids',
                json_encode($recipientIds)
            );
            PostOption::updatePostOption(
                $restaurant->id,
                'restaurant_order_alert_phone_numbers',
                json_encode($phoneOverrides, JSON_UNESCAPED_UNICODE)
            );

            $pendingAlerts = OrderAlertFallback::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereNull('sent_at')
                ->whereNull('cancelled_at');
            $pendingAlerts->whereNotIn('recipient_user_id', $recipientIds)->update([
                'cancelled_at' => now(),
                'last_error' => 'Recipient was removed from order alert settings.',
                'updated_at' => now(),
            ]);

            foreach ($recipientIds as $recipientId) {
                $user = $usersById->get($recipientId);
                $mobile = $phoneOverrides[$recipientId] ?? normalize_iranian_mobile((string) ($user?->phone_number ?? ''));
                if (!$mobile) {
                    continue;
                }

                OrderAlertFallback::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('recipient_user_id', $recipientId)
                    ->whereNull('sent_at')
                    ->whereNull('cancelled_at')
                    ->update([
                        'mobile' => $mobile,
                        'updated_at' => now(),
                    ]);
            }
        }

        $journeys = $request->get('restaurant_order_journeys', []);
        if (is_string($journeys)) {
            $decoded = json_decode($journeys, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $journeys = $decoded;
            }
        }

        if (is_array($journeys)) {
            $journeys = Post::sanitizeOrderJourneyConfig($journeys);
            PostOption::updatePostOption($restaurant->id, 'restaurant_order_journeys', json_encode($journeys, JSON_UNESCAPED_UNICODE));
        }

        quick_alert_success(___('Order journey workflow saved successfully.'));
        return redirect()->route('venues.journeys', $restaurant->id);
    }

    /**
     * Save modern-menu colors from the live customer menu.
     */
    public function saveThemeColors(Request $request, Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'restaurants.edit', 'restaurants.manage')) {
            abort(404);
        }

        $validator = Validator::make($request->all(), [
            'modern_theme_colors' => ['nullable', function ($attribute, $value, $fail) {
                if ($value === null || $value === '') {
                    return;
                }
                if (parse_modern_theme_colors($value) === false) {
                    $fail('رنگ‌های انتخاب‌شده معتبر نیستند.');
                }
            }],
            'brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first() ?: 'رنگ‌های انتخاب‌شده معتبر نیستند.',
            ], 422);
        }

        $palette = parse_modern_theme_colors($request->input('modern_theme_colors'));
        if (is_array($palette)) {
            PostOption::updatePostOption(
                $restaurant->id,
                'modern_theme_colors',
                json_encode($palette, JSON_UNESCAPED_UNICODE)
            );
        } else {
            PostOption::where('post_id', $restaurant->id)
                ->where('option_name', 'modern_theme_colors')
                ->delete();
        }

        if ($request->filled('brand_color')) {
            $restaurant->update(['color' => strtolower($request->input('brand_color'))]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Display the specified resource.
     *
     * Resource route includes `show`, but this panel uses edit/menu pages.
     * Redirecting avoids a 500 when `/venues/{id}` is opened directly.
     */
    public function show(Post $restaurant)
    {
        if ($this->userCanAccessRestaurant($restaurant, 'restaurants.edit', 'restaurants.manage')) {
            return redirect()->route('venues.edit', $restaurant->id);
        }

        abort(404);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Post $restaurant
     */
    public function update(Request $request, Post $restaurant)
    {
        if ($this->userCanAccessRestaurant($restaurant, 'restaurants.edit', 'restaurants.manage')) {
            try {

            if (!config('settings.non_active_allow') && !$request->user()->hasVerifiedEmail()) {
                quick_alert_error(___('Verify your email address to post any content.'));
                return back()->withInput();
            }

            $validator = Validator::make($request->all(), [
                'color' => ['required'],
                'cover_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
                'main_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
                'dark_logo_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
                'favicon_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
                'slug' => ['nullable', 'alpha_dash', 'unique:posts,slug,' . $restaurant->id],
                'title' => ['required', 'string', 'max:150'],
                'sub_title' => ['nullable', 'string', 'max:255'],
                'description' => ['required', 'string'],
                'address' => ['required', 'string', 'max:255'],
                'timing' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'restaurant_template' => ['required', Rule::in(array_keys($this->getPostTemplates($restaurant)))],
                'allow_call_waiter' => ['nullable', 'integer', 'in:0,1'],
                'allow_seating_control' => ['nullable', 'integer', 'in:0,1'],
                'restaurant_on_table_order' => ['nullable', 'integer', 'in:0,1'],
                'restaurant_takeaway_order' => ['nullable', 'integer', 'in:0,1'],
                'restaurant_delivery_order' => ['nullable', 'integer', 'in:0,1'],
                'restaurant_delivery_charge' => ['nullable', 'numeric', 'min:0'],
                'restaurant_send_order_notification' => ['nullable', 'integer', 'in:0,1'],
                'restaurant_online_payment' => ['nullable', 'integer', 'in:0,1'],
                AlertSoundCatalog::ORDER_OPTION => ['nullable', 'string', Rule::in(AlertSoundCatalog::allowedKeys())],
                AlertSoundCatalog::COUNTER_OPTION => ['nullable', 'string', Rule::in(AlertSoundCatalog::allowedKeys())],
                'alert_sound_order_upload' => ['nullable', 'file', 'max:1536', $this->alertSoundUploadRule()],
                'alert_sound_counter_upload' => ['nullable', 'file', 'max:1536', $this->alertSoundUploadRule()],
                'venue_business_type' => ['nullable', Rule::in(app(VenueBusinessTypeService::class)->validTypes())],
                'menu_management_v2' => ['nullable', 'integer', 'in:0,1'],
                'modern_theme_colors' => ['nullable', function ($attribute, $value, $fail) {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if (parse_modern_theme_colors($value) === false) {
                        $fail('رنگ‌های انتخاب‌شده معتبر نیستند.');
                    }
                }],
            ]);
            $validator->after(function ($validator) use ($request, $restaurant) {
                $this->assertCustomAlertSoundHasFile($validator, $request, $restaurant, AlertSoundCatalog::KIND_ORDER);
                $this->assertCustomAlertSoundHasFile($validator, $request, $restaurant, AlertSoundCatalog::KIND_COUNTER);
            });
            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $cover_image = $restaurant->cover_image;
            $main_image = $restaurant->main_image;
            $postOptions = post_options($restaurant->id);
            $dark_logo = is_string($postOptions->logo_dark ?? null) ? $postOptions->logo_dark : '';
            $favicon = is_string($postOptions->venue_favicon ?? null) ? $postOptions->venue_favicon : '';

            if ($request->hasFile('cover_image')) {
                $cover_image = image_upload(
                    $request->file('cover_image'),
                    'storage/restaurant/cover/',
                    null,
                    null,
                    $cover_image != 'default.png' ? $cover_image : null
                );
            } elseif ($request->boolean('clear_cover_image')) {
                if (!empty($cover_image) && $cover_image !== 'default.png') {
                    remove_file('storage/restaurant/cover/'.$cover_image);
                }
                $cover_image = 'default.png';
            }

            if ($request->hasFile('main_image')) {
                $main_image = image_upload(
                    $request->file('main_image'),
                    'storage/restaurant/logo/',
                    'max:1600',
                    null,
                    $main_image != 'default.png' ? $main_image : null
                );
            } elseif ($request->boolean('clear_main_image')) {
                if (!empty($main_image) && $main_image !== 'default.png') {
                    remove_file('storage/restaurant/logo/'.$main_image);
                }
                $main_image = 'default.png';
            }

            if ($request->hasFile('dark_logo_image')) {
                $dark_logo = image_upload(
                    $request->file('dark_logo_image'),
                    'storage/restaurant/logo/',
                    'max:1600',
                    null,
                    $dark_logo !== ''
                        && basename($dark_logo) === $dark_logo
                        && $dark_logo !== 'default.png'
                        && in_array(strtolower(pathinfo($dark_logo, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)
                            ? $dark_logo
                            : null
                );
            } elseif ($request->boolean('clear_dark_logo')) {
                if (
                    $dark_logo !== ''
                    && basename($dark_logo) === $dark_logo
                    && $dark_logo !== 'default.png'
                    && in_array(strtolower(pathinfo($dark_logo, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)
                ) {
                    remove_file('storage/restaurant/logo/'.$dark_logo);
                }
                $dark_logo = '';
            }

            PostOption::updatePostOption($restaurant->id, 'logo_dark', $dark_logo);

            if ($request->hasFile('favicon_image')) {
                $favicon = image_upload(
                    $request->file('favicon_image'),
                    'storage/restaurant/favicon/',
                    '200x200',
                    null,
                    $favicon !== ''
                        && basename($favicon) === $favicon
                        && in_array(strtolower(pathinfo($favicon, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)
                            ? $favicon
                            : null,
                    true
                );
            } elseif ($request->boolean('clear_favicon')) {
                if (
                    $favicon !== ''
                    && basename($favicon) === $favicon
                    && in_array(strtolower(pathinfo($favicon, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)
                ) {
                    remove_file('storage/restaurant/favicon/'.$favicon);
                }
                $favicon = '';
            }

            PostOption::updatePostOption($restaurant->id, 'venue_favicon', $favicon);

            $restaurant->update([
                'color' => $request->color,
                'title' => $request->title,
                'slug' => !empty($request->slug)
                    ? $request->slug
                    : SlugService::createSlug(Post::class, 'slug', $request->title),
                'sub_title' => $request->sub_title,
                'description' => $request->description,
                'timing' => $request->timing,
                'phone' => $request->phone,
                'address' => $request->address,
                'main_image' => $main_image,
                'cover_image' => $cover_image,
            ]);

            $options = [
                'restaurant_template',
                'menu_layout',
                'allow_call_waiter',
                'allow_seating_control',
                'restaurant_on_table_order',
                'restaurant_takeaway_order',
                'restaurant_delivery_order',
                'restaurant_delivery_charge',
                'restaurant_send_order_notification',
                'restaurant_online_payment',

                'restaurant_paypal_install',
                'restaurant_paypal_title',
                'restaurant_paypal_sandbox_mode',
                'restaurant_paypal_api_client_id',
                'restaurant_paypal_api_secret',
                'restaurant_paypal_api_app_id',

                'restaurant_stripe_install',
                'restaurant_stripe_title',
                'restaurant_stripe_secret_key',
                'restaurant_stripe_publishable_key',

                'restaurant_razorpay_install',
                'restaurant_razorpay_title',
                'restaurant_razorpay_api_key',
                'restaurant_razorpay_secret_key',

                'restaurant_mollie_install',
                'restaurant_mollie_title',
                'restaurant_mollie_api_key',

                'restaurant_paytm_install',
                'restaurant_paytm_title',
                'restaurant_paytm_sandbox_mode',
                'restaurant_paytm_merchant_key',
                'restaurant_paytm_merchant_mid',
                'restaurant_paytm_merchant_website',

                'restaurant_paystack_install',
                'restaurant_paystack_title',
                'restaurant_paystack_secret_key',
                'restaurant_paystack_public_key',

                'restaurant_payumoney_install',
                'restaurant_payumoney_title',
                'restaurant_payumoney_sandbox_mode',
                'restaurant_payumoney_merchant_pos_id',
                'restaurant_payumoney_signature_key',
                'restaurant_payumoney_oauth_client_id',
                'restaurant_payumoney_oauth_client_secret',

                'restaurant_iyzico_install',
                'restaurant_iyzico_title',
                'restaurant_iyzico_sandbox_mode',
                'restaurant_iyzico_api_key',
                'restaurant_iyzico_secret_key',

                'restaurant_midtrans_install',
                'restaurant_midtrans_title',
                'restaurant_midtrans_sandbox_mode',
                'restaurant_midtrans_client_key',
                'restaurant_midtrans_server_key',

                'restaurant_paytabs_install',
                'restaurant_paytabs_title',
                'restaurant_paytabs_region',
                'restaurant_paytabs_profile_id',
                'restaurant_paytabs_secret_key',

                'restaurant_telr_install',
                'restaurant_telr_title',
                'restaurant_telr_sandbox_mode',
                'restaurant_telr_store_id',
                'restaurant_telr_authkey',

                'restaurant_2checkout_install',
                'restaurant_2checkout_title',
                'restaurant_2checkout_sandbox_mode',
                'restaurant_2checkout_account_number',
                'restaurant_2checkout_public_key',
                'restaurant_2checkout_private_key',

                'restaurant_ccavenue_install',
                'restaurant_ccavenue_title',
                'restaurant_ccavenue_merchant_key',
                'restaurant_ccavenue_access_code',
                'restaurant_ccavenue_working_key',
            ];

            foreach ($options as $option) {
                PostOption::updatePostOption($restaurant->id, $option, $request->get($option));
            }

            $this->saveRestaurantAlertSounds($request, $restaurant);

            $businessTypeService = app(VenueBusinessTypeService::class);
            if ($request->filled('venue_business_type')) {
                $wasClassified = $businessTypeService->isClassified($restaurant);
                $businessTypeService->setBusinessType($restaurant, $request->get('venue_business_type'));
                if (!$wasClassified && !$request->has('menu_management_v2')) {
                    $businessTypeService->setMenuManagementV2($restaurant, true);
                }
            }
            if ($request->has('menu_management_v2') && $businessTypeService->isClassified($restaurant)) {
                $businessTypeService->setMenuManagementV2(
                    $restaurant,
                    (int) $request->get('menu_management_v2') === 1
                );
            }
            $businessTypeService->ensureDefaultCounter($restaurant);

            apply_iranian_restaurant_defaults($restaurant->id);

            if ($request->has('restaurant_order_journeys')) {
                $journeys = $request->get('restaurant_order_journeys');

                // Accept both array (typical) and JSON string (when form sent as FormData/stringified)
                if (is_string($journeys)) {
                    $decoded = json_decode($journeys, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $journeys = $decoded;
                    }
                }

                if (is_array($journeys)) {
                    $journeys = Post::sanitizeOrderJourneyConfig($journeys);
                    PostOption::updatePostOption($restaurant->id, 'restaurant_order_journeys', json_encode($journeys, JSON_UNESCAPED_UNICODE));
                }
            }

            if ($request->exists('modern_theme_colors')) {
                $palette = parse_modern_theme_colors($request->input('modern_theme_colors'));
                if (is_array($palette)) {
                    PostOption::updatePostOption(
                        $restaurant->id,
                        'modern_theme_colors',
                        json_encode($palette, JSON_UNESCAPED_UNICODE)
                    );
                } else {
                    PostOption::where('post_id', $restaurant->id)
                        ->where('option_name', 'modern_theme_colors')
                        ->delete();
                }
            }

            quick_alert_success(___('Updated Successfully.'));

            return redirect()->route('venues.edit', $restaurant->id);
            } catch (Throwable $e) {
                Log::error('Restaurant update failed', [
                    'restaurant_id' => $restaurant->id,
                    'user_id' => optional(request()->user())->id,
                    'message' => $e->getMessage(),
                ]);
                quick_alert_error(___('Error in updating, please try again.'));
                return redirect()->route('venues.edit', $restaurant->id)->withInput();
            }
        }

        abort(404);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\Post $restaurant
     * @return \Illuminate\Http\Response
     */
    public function destroy(Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'restaurants.delete', 'restaurants.manage')) {
            abort(404);
        }

        $restaurant->delete();

        $result = array(
            'success' => true,
            'message' => ___('Deleted Successfully')
        );
        return response()->json($result, 200);
    }

    /**
     * Show the QR builder page
     *
     * @param Post $restaurant
     * @return \Illuminate\Contracts\View\View
     */
    public function qrBuilder(Post $restaurant)
    {
        if ($this->userCanAccessRestaurant($restaurant, 'restaurants.qr.manage', 'restaurants.manage')) {
            $setupProgress = app(VenueSetupProgressService::class);
            // Visiting the QR builder once completes the setup step.
            $setupProgress->markQrDone($restaurant);

            $postOptions = post_options($restaurant->id);
            $qrImage = asset('storage/logo/' . config('settings.site_logo'));
            if (!empty($postOptions->qr_image)) {
                $qrImage = asset('storage/restaurant/logo/' . $postOptions->qr_image);
            }

            return Inertia::render('User/RestaurantsQrBuilder', [
                'restaurant' => [
                    'id' => $restaurant->id,
                    'title' => $restaurant->title,
                    'slug' => $restaurant->slug,
                ],
                'setupCoach' => $setupProgress->coachForPage($restaurant, 'qr'),
                'qr' => [
                    'url' => route('publicView', $restaurant->slug) . '?qr-id=' . urlencode(quick_xor_encrypt($restaurant->slug, 'quick-qr')),
                    'image_url' => $qrImage,
                    'fg_color' => $postOptions->qr_fg_color ?? '#000000',
                    'bg_color' => $postOptions->qr_bg_color ?? '#ffffff',
                    'padding' => (int) ($postOptions->qr_padding ?? 2),
                    'radius' => (int) ($postOptions->qr_radius ?? 50),
                    'mode' => (int) ($postOptions->qr_mode ?? 2),
                    'text' => $postOptions->qr_text ?? $restaurant->title,
                    'text_color' => $postOptions->qr_text_color ?? $restaurant->color,
                    'mode_size' => (int) ($postOptions->qr_mode_size ?? 10),
                    'position_x' => (int) ($postOptions->qr_position_x ?? 50),
                    'position_y' => (int) ($postOptions->qr_position_y ?? 50),
                ],
                'labels' => [
                    'title' => 'ساخت QR منو',
                    'colors' => 'رنگ‌ها',
                    'foreground' => 'رنگ QR',
                    'background' => 'پس‌زمینه',
                    'centerContent' => 'محتوای وسط',
                    'centerHint' => 'نام مجموعه یا لوگو را وسط QR بگذارید — یا ساده نگه دارید.',
                    'padding' => 'حاشیه سفید',
                    'paddingHint' => 'حاشیه بیشتر، اسکن آسان‌تر روی چاپ.',
                    'radius' => 'گردی گوشه‌ها',
                    'radiusHint' => '۰ = مربعی · ۵۰ = کاملاً گرد',
                    'advanced' => 'تنظیمات بیشتر',
                    'normal' => 'ساده',
                    'text' => 'متن',
                    'image' => 'لوگو',
                    'textColor' => 'رنگ متن',
                    'size' => 'اندازه محتوا',
                    'positionX' => 'موقعیت افقی',
                    'positionY' => 'موقعیت عمودی',
                    'uploadImage' => 'آپلود لوگو',
                    'changeImage' => 'تغییر لوگو',
                    'uploadHint' => 'PNG یا JPG · حداکثر ۲ مگابایت',
                    'saveSettings' => 'ذخیره تنظیمات',
                    'saving' => 'در حال ذخیره...',
                    'saveHint' => 'بعد از ذخیره، همین ظاهر برای چاپ بعدی نگه داشته می‌شود.',
                    'saveSuccess' => 'تنظیمات QR ذخیره شد.',
                    'saveFailed' => 'ذخیره‌سازی انجام نشد.',
                    'preview' => 'پیش‌نمایش',
                    'previewHint' => 'دانلود کنید و برای میزها یا ورودی چاپ کنید.',
                    'downloadImage' => 'دانلود تصویر',
                    'copy' => 'کپی',
                    'copyLink' => 'کپی لینک منو',
                    'linkCopied' => 'کپی شد',
                    'linkCopiedToast' => 'لینک منو کپی شد.',
                    'linkCopyFailed' => 'کپی لینک ممکن نشد.',
                ],
            ]);
        }

        abort(404);
    }

    /**
     * Update QR Details
     *
     * @param Request $request
     * @param Post $restaurant
     * @return \Illuminate\Http\RedirectResponse
     */
    public function qrBuilderSave(Request $request, Post $restaurant)
    {
        if ($this->userCanAccessRestaurant($restaurant, 'restaurants.qr.manage', 'restaurants.manage')) {
            $validator = Validator::make($request->all(), [
                'qr_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                }
                return back()->withInput();
            }

            $qr_image = post_options($restaurant->id, 'qr_image');

            if ($request->hasFile('qr_image')) {
                $qr_image = image_upload(
                    $request->file('qr_image'),
                    'storage/restaurant/logo/',
                    '150x150',
                    null,
                    $qr_image
                );
                PostOption::updatePostOption($restaurant->id, 'qr_image', $qr_image);
            }

            $requestData = $request->except('submit', 'qr_image', '_token');
            foreach ($requestData as $key => $value) {
                PostOption::updatePostOption($restaurant->id, $key, $value);
            }

            app(VenueSetupProgressService::class)->markQrDone($restaurant);

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            quick_alert_error(___('Unexpected Error'));
            return back()->withInput();
        }
    }

    /**
     * Show the Menu page
     *
     * @param Post $restaurant
     * @return \Illuminate\Contracts\View\View
     */
    public function menu(Post $restaurant)
    {
        if ($restaurant->user_id == request()->user()->id || Post::where('id', $restaurant->id)->whereJsonContains('user_ids', request()->user()->id)->exists()) {
            if (post_options($restaurant->id, 'restaurant_template') != 'flipbook') {
                $allergies = Allergy::query()
                    ->where('active', '1')
                    ->orderBy('position')
                    ->get();

                $businessTypeService = app(VenueBusinessTypeService::class);
                $businessTypeService->ensureDefaultCounter($restaurant);
                $restaurant->unsetRelation('menu_categories');
                $restaurant->load(['menu_categories']);
                $rootCategories = $restaurant->menu_categories;
                $menuProfile = $businessTypeService->menuManagementProfile($restaurant);

                $mapMenuItem = function ($item) {
                    return $this->mapMenuItemForManagement($item);
                };

                if (($menuProfile['mode'] ?? '') === VenueBusinessTypeService::MODE_SIMPLE) {
                    $defaultCounterId = (int) ($menuProfile['default_counter_id'] ?? 0);
                    $root = $rootCategories->firstWhere('id', $defaultCounterId) ?? $rootCategories->first();
                    $categories = collect($root?->subcategories ?? [])->map(function ($subcategory) use ($mapMenuItem) {
                        return [
                            'id' => $subcategory->id,
                            'name' => $subcategory->name,
                            'image' => !empty($subcategory->image) && $subcategory->image != 'default.png'
                                ? asset('storage/menu/' . $subcategory->image)
                                : null,
                            'description' => $subcategory->description ?? null,
                            'active' => $subcategory->active ?? '1',
                            'parent' => $subcategory->parent,
                            'menus' => $subcategory->menus->map($mapMenuItem)->values(),
                            'subcategories' => collect([]),
                        ];
                    })->values();
                } else {
                    $categories = $rootCategories->map(function ($category) use ($mapMenuItem) {
                        return [
                            'id' => $category->id,
                            'name' => $category->name,
                            'image' => !empty($category->image) ? asset('storage/menu/' . $category->image) : null,
                            'description' => $category->description ?? null,
                            'active' => $category->active ?? '1',
                            'menus' => $category->menus->map($mapMenuItem)->values(),
                            'subcategories' => $category->subcategories->map(function ($subcategory) use ($mapMenuItem) {
                                return [
                                    'id' => $subcategory->id,
                                    'name' => $subcategory->name,
                                    'image' => !empty($subcategory->image) && $subcategory->image != 'default.png'
                                        ? asset('storage/menu/' . $subcategory->image)
                                        : null,
                                    'description' => $subcategory->description ?? null,
                                    'active' => $subcategory->active ?? '1',
                                    'menus' => $subcategory->menus->map($mapMenuItem)->values(),
                                ];
                            })->values(),
                        ];
                    })->values();
                }

                $pageName = (
                    $businessTypeService->usesMenuManagementV2($restaurant)
                    || in_array($menuProfile['mode'] ?? '', [
                        VenueBusinessTypeService::MODE_SIMPLE,
                        VenueBusinessTypeService::MODE_COUNTERS,
                    ], true)
                )
                    ? 'User/RestaurantMenuV2'
                    : 'User/RestaurantMenu';

                $addCategoryLabel = $menuProfile['labels']['add_category']
                    ?? ___('Add Category');
                $emptyCategoriesLabel = $menuProfile['labels']['empty']
                    ?? ___('No categories available.');
                $subtitle = ($menuProfile['mode'] ?? '') === VenueBusinessTypeService::MODE_COUNTERS
                    ? 'پیشخوان‌ها، دسته‌ها و آیتم‌های منو را مدیریت کنید.'
                    : 'دسته‌بندی‌ها و آیتم‌های منو را حرفه‌ای مدیریت کنید.';

                return Inertia::render($pageName, [
                    'restaurant' => [
                        'id' => $restaurant->id,
                        'title' => $restaurant->title,
                    ],
                    'setupCoach' => app(VenueSetupProgressService::class)->coachForPage($restaurant, 'menu'),
                    'categories' => $categories,
                    'menuProfile' => $menuProfile,
                    'allergies' => $allergies->map(function ($allergy) {
                        return [
                            'id' => $allergy->id,
                            'title' => $allergy->title,
                        ];
                    })->values(),
                    'labels' => [
                        'title' => ___('Manage Menu'),
                        'subtitle' => $subtitle,
                        'addCategory' => $addCategoryLabel,
                        'editCategory' => ___('Edit Category'),
                        'addSubCategory' => $menuProfile['labels']['add_sub_category'] ?? ___('Add Sub Category'),
                        'editSubCategory' => ___('Edit Sub Category'),
                        'addMenuItem' => ___('Add Menu Item'),
                        'editMenuItem' => ___('Edit Menu'),
                        'edit' => ___('Edit'),
                        'delete' => ___('Delete'),
                        'extras' => ___('Extra & Variants'),
                        'available' => ___('Available'),
                        'notAvailable' => ___('Not Available'),
                        'backToRestaurants' => ___('Back'),
                        'emptyCategories' => $emptyCategoriesLabel,
                        'emptyItems' => ___('No items available.'),
                        'emptySearch' => 'موردی با این فیلتر پیدا نشد.',
                        'price' => ___('Price'),
                        'name' => ___('Name'),
                        'description' => ___('Description'),
                        'save' => ___('Save'),
                        'cancel' => ___('Cancel'),
                        'pleaseWait' => ___('Please wait...'),
                        'selectCategory' => ___('Select Category'),
                        'confirmDelete' => ___('Are you sure?'),
                        'confirmDeleteMessage' => ___('This action cannot be undone.'),
                        'unexpectedError' => ___('Unexpected Error'),
                        'searchPlaceholder' => 'جستجوی آیتم، دسته یا توضیحات…',
                        'filterAll' => 'همه',
                        'filterActive' => 'فعال',
                        'filterInactive' => 'غیرفعال',
                        'filterSuggested' => 'پیشنهادی',
                        'filterNoImage' => 'بدون تصویر',
                        'suggested' => ___('Suggested Item'),
                        'suggestedHint' => 'در منوی مشتری برجسته نمایش داده می‌شود.',
                        'suggestionTitle' => ___('Suggestion Title (e.g. Today\'s Special'),
                        'suggestionTitlePlaceholder' => 'مثلاً: پیشنهاد سرآشپز',
                        'markSuggested' => 'پیشنهادی کردن',
                        'unmarkSuggested' => 'برداشتن پیشنهاد',
                        'typeLabel' => 'نوع',
                        'typeVeg' => 'گیاهی',
                        'typeNonveg' => 'معمولی',
                        'itemCount' => 'آیتم',
                        'dragDisabledWhileFiltering' => 'برای جابجایی، فیلتر را پاک کنید.',
                    ],
                    'extrasLabels' => $this->getMenuExtrasLabels(),
                ]);
            } else {
                return redirect()->route('venues.edit', $restaurant->id);
            }
        }

        abort(404);
    }

    /**
     * Add New Category
     *
     * @param Request $request
     * @param Post $restaurant
     * @return RedirectResponse
     */
    public function addCategory(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.category.manage')) {
            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:500'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                    $errors[] = $error;
                }
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => implode('<br>', $errors)], 422);
                }
                return back();
            }

            $businessTypeService = app(VenueBusinessTypeService::class);
            $businessTypeService->ensureDefaultCounter($restaurant);
            $mode = $businessTypeService->resolveMenuUxMode($restaurant);

            // In simple mode, "add category" creates a subcategory under the hidden counter.
            if ($mode === VenueBusinessTypeService::MODE_SIMPLE) {
                $defaultCounterId = $businessTypeService->defaultCounterId($restaurant);
                if (!$defaultCounterId) {
                    $message = 'کانتر پیش‌فرض مجموعه یافت نشد.';
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $message], 422);
                    }
                    quick_alert_error($message);
                    return back();
                }

                $limit = $this->restaurantOwnerPlanLimit($restaurant, 'category_limit');
                if ($limit != "999") {
                    $total = MenuCategory::where('restaurant_id', $restaurant->id)
                        ->where('parent', $defaultCounterId)
                        ->count();
                    if ($total >= $limit) {
                        $message = 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
                        if ($request->wantsJson()) {
                            return response()->json(['success' => false, 'message' => $message], 422);
                        }
                        quick_alert_error($message);
                        return back();
                    }
                }

                $image = 'default.png';
                if ($request->hasFile('image')) {
                    $image = image_upload($request->file('image'), 'storage/menu/', 'max:1600');
                }

                $category = MenuCategory::create([
                    'name' => $request->get('name'),
                    'description' => $request->get('description'),
                    'restaurant_id' => $restaurant->id,
                    'parent' => $defaultCounterId,
                    'image' => $image,
                    'active' => (string) $request->input('active', '1') === '0' ? '0' : '1',
                ]);

                if ($request->wantsJson()) {
                    $mapped = $this->mapSubcategoryForManagement($category);
                    $mapped['subcategories'] = [];

                    return response()->json([
                        'success' => true,
                        'message' => ___('Saved Successfully'),
                        'data' => $mapped,
                    ], 200);
                }

                quick_alert_success(___('Saved Successfully'));
                return back();
            }

            $limit = $this->restaurantOwnerPlanLimit($restaurant, 'category_limit');
            if ($limit != "999") {
                $total = count($restaurant->menu_categories);

                if ($total >= $limit) {
                    $message = 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $message], 422);
                    }
                    quick_alert_error($message);
                    return back();
                }
            }

            $image = 'default.png';
            if ($request->hasFile('image')) {
                $image = image_upload($request->file('image'), 'storage/menu/', 'max:1600');
            }

            $category = MenuCategory::create([
                'name' => $request->get('name'),
                'description' => $request->get('description'),
                'restaurant_id' => $restaurant->id,
                'image' => $image,
                'active' => (string) $request->input('active', '1') === '0' ? '0' : '1',
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'data' => $this->mapMenuCategoryForManagement($category),
                ], 200);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Update Category
     *
     * @param Request $request
     * @param Post $restaurant
     * @return RedirectResponse
     */
    public function updateCategory(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.category.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
                'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:500'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                    $errors[] = $error;
                }
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => implode('<br>', $errors)], 422);
                }
                return back();
            }

            $category = MenuCategory::where('id', $request->get('id'))
                ->where('restaurant_id', $restaurant->id)
                ->firstOrFail();

            $name = $category->name;
            $translations = $category->translations ?? new \stdClass();
            if (!empty($_COOKIE['Quick_user_lang_code'])) {
                $translations->{$_COOKIE['Quick_user_lang_code']} = ['title' => $request->get('name')];

                /* Update default value if the language is default */
                if ($_COOKIE['Quick_user_lang_code'] == post_options($restaurant->id, 'default_language')) {
                    $name = $request->get('name');
                }
            } else {
                $name = $request->get('name');
            }
            $image = $category->image;
            if ($request->hasFile('image')) {
                $image = image_upload(
                    $request->file('image'),
                    'storage/menu/',
                    'max:1600',
                    null,
                    $image != 'default.png' ? $image : null
                );
            }
            $category->update([
                'name' => $name,
                'description' => $request->get('description'),
                'translations' => $translations,
                'image' => $image,
                'active' => (string) $request->input('active', '1') === '0' ? '0' : '1',
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'data' => $this->mapMenuCategoryForManagement($category->fresh(['menus', 'subcategories.menus'])),
                ], 200);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Delete Category
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function deleteCategory(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.category.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
            ]);
            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = ['success' => false, 'message' => implode('<br>', $errors)];
                return response()->json($result);
            }

            $categoryId = (int) $request->get('id');
            $businessTypeService = app(VenueBusinessTypeService::class);
            $mode = $businessTypeService->resolveMenuUxMode($restaurant);

            if ($mode === VenueBusinessTypeService::MODE_SIMPLE
                && $businessTypeService->isDefaultCounter($restaurant, $categoryId)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'حذف کانتر پیش‌فرض مجموعه مجاز نیست.',
                ], 422);
            }

            MenuCategory::where('id', $categoryId)
                ->where('restaurant_id', $restaurant->id)
                ->firstOrFail()
                ->delete();

            $result = ['success' => true, 'message' => ___('Deleted Successfully')];
            return response()->json($result);
        }

        $result = ['success' => false, 'message' => ___('Unexpected Error')];
        return response()->json($result);
    }

    /**
     * Reorder resources
     *
     * @return JsonResponse
     */
    public function reorderCategory(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.category.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    MenuCategory::where('id', $id)->update([
                        'position' => $index,
                    ]);
                }
            }
        }

        $result = array('success' => true, 'message' => ___('Updated Successfully'));
        return response()->json($result, 200);
    }

    /**
     * Add New Sub Category
     *
     * @param Request $request
     * @param Post $restaurant
     * @return RedirectResponse
     */
    public function addSubCategory(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.category.manage')) {
            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'parent' => ['required', 'integer'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                    $errors[] = $error;
                }
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => implode('<br>', $errors)], 422);
                }
                return back();
            }

            $limit = $this->restaurantOwnerPlanLimit($restaurant, 'category_limit');
            if ($limit != "999") {
                $businessTypeService = app(VenueBusinessTypeService::class);
                $mode = $businessTypeService->resolveMenuUxMode($restaurant);
                if ($mode === VenueBusinessTypeService::MODE_SIMPLE) {
                    $defaultCounterId = $businessTypeService->defaultCounterId($restaurant);
                    $total = $defaultCounterId
                        ? MenuCategory::where('restaurant_id', $restaurant->id)->where('parent', $defaultCounterId)->count()
                        : 0;
                } else {
                    $total = count($restaurant->menu_categories);
                }

                if ($total >= $limit) {
                    $message = 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $message], 422);
                    }
                    quick_alert_error($message);
                    return back();
                }
            }

            $image = 'default.png';
            if ($request->hasFile('image')) {
                $image = image_upload($request->file('image'), 'storage/menu/', 'max:1600');
            }

            $subcategory = MenuCategory::create([
                'name' => $request->get('name'),
                'restaurant_id' => $restaurant->id,
                'parent' => $request->get('parent'),
                'image' => $image,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'data' => $this->mapSubcategoryForManagement($subcategory),
                ], 200);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Update Sub Category
     *
     * @param Request $request
     * @param Post $restaurant
     * @return RedirectResponse
     */
    public function updateSubCategory(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.category.manage')) {
            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'parent' => ['required', 'integer'],
                'id' => ['required', 'integer'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                    $errors[] = $error;
                }
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => implode('<br>', $errors)], 422);
                }
                return back();
            }

            $category = MenuCategory::where('id', $request->get('id'))
                ->where('restaurant_id', $restaurant->id)
                ->firstOrFail();

            $name = $category->name;
            $translations = $category->translations ?? new \stdClass();
            if (!empty($_COOKIE['Quick_user_lang_code'])) {
                $translations->{$_COOKIE['Quick_user_lang_code']} = ['title' => $request->get('name')];

                /* Update default value if the language is default */
                if ($_COOKIE['Quick_user_lang_code'] == post_options($restaurant->id, 'default_language')) {
                    $name = $request->get('name');
                }
            } else {
                $name = $request->get('name');
            }

            $image = $category->image;
            if ($request->hasFile('image')) {
                $image = image_upload(
                    $request->file('image'),
                    'storage/menu/',
                    'max:1600',
                    null,
                    $image != 'default.png' ? $image : null
                );
            }

            $category->update([
                'parent' => $request->get('parent'),
                'name' => $name,
                'translations' => $translations,
                'image' => $image,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'data' => $this->mapSubcategoryForManagement($category->fresh(['menus'])),
                ], 200);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Add New Menu Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function addMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.item.manage')) {
            $validator = Validator::make($request->all(), [
                'category_id' => ['required', 'integer'],
                'name' => ['required', 'string', 'max:255'],
                'price' => ['required', 'numeric', 'min:0'],
                'description' => ['nullable', 'string', 'max:255'],
                'type' => ['required', 'in:veg,nonveg'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
                'suggestion_title' => ['nullable', 'string', 'max:255'],
                'suggested' => ['nullable', 'boolean']
            ]);
            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result, 200);
            }

            $limit = $this->restaurantOwnerPlanLimit($restaurant, 'menu_limit');
            if ($limit != "999") {
                $total = Menu::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('category_id', $request->get('category_id'))
                    ->count();

                if ($total >= $limit) {
                    $message = 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
                    $result = array(
                        'success' => false,
                        'message' => $message
                    );
                    return response()->json($result, 422);
                }
            }

            $image = 'default.png';
            if ($request->hasFile('image')) {
                $image = image_upload($request->file('image'), 'storage/menu/', 'max:1600');
            }

            $menu = Menu::create([
                'restaurant_id' => $restaurant->id,
                'name' => $request->get('name'),
                'description' => $request->get('description'),
                'type' => $request->get('type'),
                'image' => $image,
                'price' => $request->get('price'),
                'category_id' => $request->get('category_id'),
                'allergies' => $request->has('allergies')
                    ? implode(',', $request->get('allergies'))
                    : null,
                'active' => $request->has('active') ? '1' : '0',
                'suggested' => $request->has('suggested') ? '1' : '0',
                'suggestion_title' => $request->has('suggested') ? $request->get('suggestion_title') : null,
            ]);

            $result = array(
                'success' => true,
                'message' => ___('Saved Successfully'),
                'data' => $this->mapMenuItemForManagement($menu)
            );
            return response()->json($result, 200);
        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result, 200);
        }
    }

    /**
     * Update Menu Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function updateMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.item.manage')) {
            $validator = Validator::make($request->all(), [
                'category_id' => ['required', 'integer'],
                'name' => ['required', 'string', 'max:255'],
                'price' => ['required', 'numeric', 'min:0'],
                'description' => ['nullable', 'string', 'max:255'],
                'type' => ['required', 'in:veg,nonveg'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
                'suggested' => ['nullable', 'boolean'],
                'suggestion_title' => ['nullable', 'string', 'max:255']
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result, 200);
            }

            $menu = Menu::findOrFail($request->get('id'));

            $image = $menu->image;
            if ($request->hasFile('image')) {
                $image = image_upload($request->file('image'), 'storage/menu/', 'max:1600', null,
                    $image != 'default.png' ? $image : null);
            }

            $name = $menu->name;
            $description = $menu->description;
            $translations = $menu->translations ?? new \stdClass();
            if (!empty($_COOKIE['Quick_user_lang_code'])) {
                $translations->{$_COOKIE['Quick_user_lang_code']} = [
                    'title' => $request->get('name'),
                    'description' => $request->get('description'),
                ];

                /* Update default value if the language is default */
                if ($_COOKIE['Quick_user_lang_code'] == post_options($restaurant->id, 'default_language')) {
                    $name = $request->get('name');
                    $description = $request->get('description');
                }
            } else {
                $name = $request->get('name');
                $description = $request->get('description');
            }

            $menu->update([
                'name' => $name,
                'description' => $description,
                'type' => $request->get('type'),
                'image' => $image,
                'price' => $request->get('price'),
                'category_id' => $request->get('category_id'),
                'allergies' => $request->has('allergies')
                    ? implode(',', $request->get('allergies'))
                    : null,
                'active' => $request->has('active') ? '1' : '0',
                'suggested' => $request->has('suggested') ? '1' : '0',
                'suggestion_title' => $request->has('suggested') ? $request->get('suggestion_title') : null,
                'translations' => $translations
            ]);

            $result = array(
                'success' => true,
                'message' => ___('Saved Successfully'),
                'data' => $this->mapMenuItemForManagement($menu->fresh())
            );
            return response()->json($result, 200);

        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result, 200);
        }
    }

    /**
     * Delete Menu Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function deleteMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.item.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = ['success' => false, 'message' => implode('<br>', $errors)];
                return response()->json($result);
            }

            Menu::where('id', $request->get('id'))
                ->where('restaurant_id', $restaurant->id)
                ->firstOrFail()
                ->delete();

            $result = ['success' => true, 'message' => ___('Deleted Successfully')];
            return response()->json($result);
        }

        $result = ['success' => false, 'message' => ___('Unexpected Error')];
        return response()->json($result);
    }

    /**
     * Duplicate a menu item with variants and extras.
     */
    public function duplicateMenuItem(Request $request, Post $restaurant): JsonResponse
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.item.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => implode('<br>', $validator->errors()->all()),
            ], 422);
        }

        $source = Menu::query()
            ->where('id', $request->get('id'))
            ->where('restaurant_id', $restaurant->id)
            ->with(['variantOptions', 'variants', 'extraGroups', 'extras'])
            ->firstOrFail();

        $limit = $this->restaurantOwnerPlanLimit($restaurant, 'menu_limit');
        if ($limit != '999') {
            $total = Menu::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('category_id', $source->category_id)
                ->count();
            if ($total >= (int) $limit) {
                return response()->json([
                    'success' => false,
                    'message' => 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید',
                ], 422);
            }
        }

        $copy = DB::transaction(function () use ($source, $restaurant) {
            $maxPosition = (int) Menu::query()
                ->where('category_id', $source->category_id)
                ->max('position');

            $menu = Menu::create([
                'restaurant_id' => $restaurant->id,
                'post_id' => $restaurant->id,
                'category_id' => $source->category_id,
                'name' => $source->name . ' (کپی)',
                'description' => $source->description,
                'price' => $source->price,
                'type' => $source->type,
                'image' => $source->image,
                'active' => $source->active,
                'suggested' => '0',
                'suggestion_title' => null,
                'allergies' => $source->allergies,
                'variant_pricing_mode' => $source->variant_pricing_mode,
                'position' => $maxPosition + 1,
                'translations' => $source->translations,
            ]);

            $optionIdMap = [];
            foreach ($source->variantOptions as $option) {
                $newOption = MenuVariantOption::create([
                    'menu_id' => $menu->id,
                    'title' => $option->title,
                    'options' => $option->options,
                    'option_prices' => $option->option_prices,
                    'price_input_mode' => $option->price_input_mode ?? 'delta',
                    'default_option_index' => $option->default_option_index,
                    'position' => $option->position,
                    'active' => $option->active,
                    'translations' => $option->translations,
                ]);
                $optionIdMap[$option->id] = $newOption->id;
            }

            foreach ($source->variants as $variant) {
                $options = $variant->options;
                if (is_string($options)) {
                    $options = json_decode($options, true) ?: [];
                }
                $remapped = [];
                foreach ((array) $options as $oldGroupId => $value) {
                    if (isset($optionIdMap[$oldGroupId])) {
                        $remapped[$optionIdMap[$oldGroupId]] = $value;
                    }
                }
                MenuVariant::create([
                    'menu_id' => $menu->id,
                    'price' => $variant->price,
                    'options' => json_encode($remapped),
                    'active' => $variant->active,
                    'position' => $variant->position,
                ]);
            }

            $groupIdMap = [];
            foreach ($source->extraGroups as $group) {
                $newGroup = MenuExtraGroup::create([
                    'menu_id' => $menu->id,
                    'title' => $group->title,
                    'position' => $group->position,
                    'active' => $group->active,
                    'translations' => $group->translations,
                ]);
                $groupIdMap[$group->id] = $newGroup->id;
            }

            foreach ($source->extras as $extra) {
                MenuExtra::create([
                    'menu_id' => $menu->id,
                    'extra_group_id' => $extra->extra_group_id
                        ? ($groupIdMap[$extra->extra_group_id] ?? null)
                        : null,
                    'title' => $extra->title,
                    'price' => $extra->price,
                    'position' => $extra->position,
                    'active' => $extra->active,
                    'translations' => $extra->translations,
                ]);
            }

            return $menu->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => ___('Saved Successfully'),
            'data' => $this->mapMenuItemForManagement($copy),
        ]);
    }

    /**
     * Reorder resources
     *
     * @return JsonResponse
     */
    public function reorderMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.item.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    Menu::where('id', $id)->update([
                        'position' => $index,
                    ]);
                }
            }
        }

        $result = array('success' => true, 'message' => ___('Updated Successfully'));
        return response()->json($result, 200);
    }

    /**
     * Show the Menu Extras page
     *
     * @param Post $restaurant
     * @param Menu $menu
     * @return View
     */
    private function getMenuExtrasLabels(): array
    {
        return [
            'back' => ___('Back'),
            'manageMenuSetup' => ___('Menu setup'),
            'autoSaveHint' => ___('Save each row after editing'),
            'howItWorks' => ___('How to use this page'),
            'pageIntro' => ___('First create variant options, then build variants from them, and finally add optional extras for customers.'),
            'stepVariantOptions' => ___('1. Create variant options'),
            'stepVariants' => ___('2. Build variants'),
            'stepExtras' => ___('3. Add extras'),
            'variantOptions' => ___('Variant Options'),
            'requiredVariants' => ___('Required variants'),
            'optionalExtras' => ___('Optional extras'),
            'requiredBadge' => ___('Required'),
            'optionalBadge' => ___('Optional'),
            'requiredVariantsHelp' => ___('Required variants help'),
            'optionalExtrasHelp' => ___('Optional extras help'),
            'defaultOptionLabel' => ___('Default option'),
            'defaultOptionHelp' => ___('Default option help'),
            'generateVariants' => ___('Generate variants'),
            'generateVariantsHelp' => ___('Generate variants help'),
            'generatingVariants' => ___('Generating variants'),
            'comboTableLabel' => ___('Variant combinations'),
            'isDefaultCombo' => ___('Default combination'),
            'variantOptionsHelp' => ___('Define groups like size or sauce, then separate each choice with a comma.'),
            'variants' => ___('Variants'),
            'variantsHelp' => ___('Each variant combines the option values above and can have its own price.'),
            'extras' => ___('Extras'),
            'extrasHelp' => ___('Use extras for optional add-ons like cheese, sauce, or toppings.'),
            'variantOptionTitleLabel' => ___('Variant option title'),
            'variantOptionTitlePlaceholder' => ___('Example: Size'),
            'variantOptionTitleHelp' => ___('Use a short group name that helps the customer understand the choice.'),
            'variantOptionValuesLabel' => ___('Variant option values'),
            'variantOptionValuesPlaceholder' => ___('Example: Large'),
            'variantOptionValuesHelp' => ___('At least one option required'),
            'variantCombinationsLabel' => ___('Selected values'),
            'variantPriceLabel' => ___('Variant price'),
            'variantPricePlaceholder' => ___('Option delta price placeholder'),
            'variantPriceHelp' => ___('Option delta price help'),
            'variantSelectionHelp' => ___('Choose the correct value for this variant.'),
            'variantAvailabilityLabel' => ___('Variant availability'),
            'extraTitleLabel' => ___('Extra title'),
            'extraTitlePlaceholder' => ___('Example: Extra cheese'),
            'extraTitleHelp' => ___('Pick a clear add-on name that customers can recognize quickly.'),
            'extraPriceLabel' => ___('Extra price'),
            'extraPricePlaceholder' => ___('Example: 25000'),
            'extraPriceHelp' => ___('Set the additional price charged for this extra.'),
            'extraAvailabilityLabel' => ___('Extra availability'),
            'addVariantOption' => ___('Add Variant Option'),
            'addVariant' => ___('Add Variant'),
            'addExtra' => ___('Add Extra'),
            'title' => ___('Title'),
            'options' => ___('Options'),
            'price' => ___('Price'),
            'available' => ___('Available'),
            'save' => ___('Save'),
            'saving' => ___('Saving...'),
            'cancel' => ___('Cancel'),
            'delete' => ___('Delete'),
            'edit' => ___('Edit'),
            'noItems' => ___('No items available.'),
            'pleaseCreateVariantOptionFirst' => ___('Please create a variant option first.'),
            'savedSuccessfully' => ___('Saved Successfully'),
            'deletedSuccessfully' => ___('Deleted Successfully'),
            'updatedSuccessfully' => ___('Updated Successfully'),
            'unexpectedError' => ___('Unexpected Error'),
            'variantOptionBuilderHelp' => ___('Variant option builder help'),
            'addOptionRow' => ___('Add option'),
            'optionNamePlaceholder' => ___('Example: Large'),
            'optionPricePlaceholder' => ___('Price'),
            'loading' => ___('Loading'),
            'atLeastOneOptionRequired' => ___('At least one option required'),
            'tomman' => ___('Tomman'),
            'notAvailable' => ___('Not Available'),
            'comboPricingBanner' => ___('Combo pricing banner'),
            'fillAllWithBasePrice' => ___('Fill all with base price'),
            'copyFromDefaultCombo' => ___('Copy from default combo'),
            'variantPricingMode' => ___('Variant pricing mode'),
            'pricingModeCombo' => ___('Pricing mode combo'),
            'pricingModeAdditive' => ___('Pricing mode additive'),
            'pricingModeSwitchConfirm' => ___('Pricing mode switch confirm'),
            'optionDeltaPricePlaceholder' => ___('Option delta price placeholder'),
            'optionDeltaPriceHelp' => ___('Option delta price help'),
            'optionTotalPricePlaceholder' => ___('Option total price placeholder'),
            'optionTotalPriceHelp' => ___('Option total price help'),
            'variantOptionPriceType' => ___('Variant option price type'),
            'variantOptionPriceTypeDelta' => ___('Variant option price type delta'),
            'variantOptionPriceTypeTotal' => ___('Variant option price type total'),
            'variantOptionUseTotalPrice' => ___('Variant option use total price'),
            'variantOptionUseTotalPriceHelp' => ___('Variant option use total price help'),
            'addExtraGroup' => ___('Add extra group'),
            'editExtraGroup' => ___('Edit extra group'),
            'extraGroupTitleLabel' => ___('Extra group title label'),
            'extraGroupTitlePlaceholder' => ___('Extra group title placeholder'),
            'otherExtras' => ___('Other extras'),
            'tabVariants' => ___('Tab variants'),
            'tabExtras' => ___('Tab extras'),
            'addExtraToGroup' => ___('Add extra to group'),
            'multiVariantPricingHelp' => ___('Multi variant pricing help'),
        ];
    }

    private function mapMenuCategoryForManagement(MenuCategory $category): array
    {
        $category->loadMissing(['menus', 'subcategories.menus']);

        return [
            'id' => $category->id,
            'name' => $category->name,
            'description' => $category->description ?? null,
            'active' => $category->active ?? '1',
            'image' => !empty($category->image) ? asset('storage/menu/' . $category->image) : null,
            'menus' => $category->menus->map(fn ($item) => $this->mapMenuItemForManagement($item))->values(),
            'subcategories' => $category->subcategories->map(
                fn ($subcategory) => $this->mapSubcategoryForManagement($subcategory)
            )->values(),
        ];
    }

    private function mapSubcategoryForManagement(MenuCategory $subcategory): array
    {
        $subcategory->loadMissing(['menus']);

        return [
            'id' => $subcategory->id,
            'name' => $subcategory->name,
            'parent' => $subcategory->parent,
            'description' => $subcategory->description ?? null,
            'active' => $subcategory->active ?? '1',
            'image' => !empty($subcategory->image) && $subcategory->image != 'default.png'
                ? asset('storage/menu/' . $subcategory->image)
                : null,
            'menus' => $subcategory->menus->map(fn ($item) => $this->mapMenuItemForManagement($item))->values(),
        ];
    }

    private function mapMenuItemForManagement(Menu $item): array
    {
        $image = $item->image;
        $hasRealImage = !empty($image) && $image !== 'default.png';

        return [
            'id' => $item->id,
            'name' => $item->name,
            'description' => $item->description,
            'price' => (float) $item->price,
            'type' => $item->type,
            'active' => (string) $item->active === '1',
            'suggested' => (string) $item->suggested === '1',
            'suggestion_title' => $item->suggestion_title,
            'image' => $hasRealImage ? asset('storage/menu/' . $image) : null,
            'category_id' => $item->category_id,
        ];
    }

    private function resolveActiveFromRequest(Request $request, bool $default = true): bool
    {
        if (!$request->has('active')) {
            return $default;
        }

        return filter_var($request->input('active'), FILTER_VALIDATE_BOOLEAN);
    }

    private function parseOptionEntries(Request $request): array
    {
        $entries = $request->input('option_entries');
        if (is_array($entries) && count($entries)) {
            return array_values(array_filter(array_map(function ($entry) {
                $label = trim((string) ($entry['label'] ?? ''));
                if ($label === '') {
                    return null;
                }

                $price = null;
                if (array_key_exists('price', $entry) && $entry['price'] !== '' && $entry['price'] !== null) {
                    $price = (float) $entry['price'];
                }

                return [
                    'label' => $label,
                    'price' => $price,
                ];
            }, $entries)));
        }

        $options = explode(',', (string) $request->get('options', ''));
        $options = array_values(array_filter(array_map('trim', $options)));

        return array_map(fn ($label) => ['label' => $label, 'price' => null], $options);
    }

    private function mapMenuVariants(Menu $menu): \Illuminate\Support\Collection
    {
        return $this->mapMenuVariantsLight($menu, true);
    }

    private function mapMenuVariantsLight(Menu $menu, bool $withTitles = false): \Illuminate\Support\Collection
    {
        if (!$menu->relationLoaded('variants')) {
            return collect();
        }

        $optionLookup = null;
        if ($withTitles) {
            $menu->loadMissing('variantOptions');
            $optionLookup = $menu->variantOptions->keyBy('id');
        }

        return $menu->variants->map(function ($variant) use ($withTitles, $optionLookup) {
            $payload = [
                'id' => $variant->id,
                'price' => (float) $variant->price,
                'active' => (bool) $variant->active,
                'options' => (array) $variant->options,
            ];

            if ($withTitles && $optionLookup) {
                $title = [];
                foreach ((array) $variant->options as $id => $value) {
                    $variantOption = $optionLookup->get($id);
                    if ($variantOption && isset($variantOption->options[$value])) {
                        $title[] = $variantOption->options[$value];
                    }
                }
                $payload['title'] = implode(', ', $title);
            }

            return $payload;
        })->values();
    }

    private function shouldLoadVariantsForManagement(Menu $menu): bool
    {
        $menu->loadMissing('variantOptions');

        return $this->getActiveVariantOptionGroups($menu)->count() <= 1;
    }

    private function mapMenuVariantsForManagement(Menu $menu): \Illuminate\Support\Collection
    {
        if (!$this->shouldLoadVariantsForManagement($menu)) {
            return collect();
        }

        $menu->load([
            'variants' => function ($query) {
                $query->select(['id', 'menu_id', 'price', 'active', 'options', 'position'])
                    ->orderBy('position');
            },
        ]);

        return $this->mapMenuVariantsLight($menu);
    }

    private function resolveDefaultOptionIndex(Request $request, int $entryCount): int
    {
        if (!$request->has('default_option_index')) {
            return 0;
        }

        $index = (int) $request->input('default_option_index');
        if ($entryCount <= 0) {
            return 0;
        }

        return max(0, min($index, $entryCount - 1));
    }

    private function variantOptionsMatch($storedOptions, array $targetOptions): bool
    {
        $stored = (array) $storedOptions;
        if (count($stored) !== count($targetOptions)) {
            return false;
        }

        foreach ($targetOptions as $groupId => $index) {
            if (!array_key_exists((string) $groupId, $stored) && !array_key_exists($groupId, $stored)) {
                return false;
            }

            $storedIndex = $stored[(string) $groupId] ?? $stored[$groupId] ?? null;
            if ((int) $storedIndex !== (int) $index) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function buildVariantOptionCombinations(\Illuminate\Support\Collection $groups): array
    {
        $result = [[]];

        foreach ($groups as $group) {
            $options = array_values((array) $group->options);
            $next = [];

            foreach ($result as $partial) {
                foreach ($options as $index => $label) {
                    if ($label === null || $label === '') {
                        continue;
                    }
                    $next[] = array_merge($partial, [(string) $group->id => $index]);
                }
            }

            $result = $next;
        }

        return $result;
    }

    private function resolveVariantPricingMode(Menu $menu): string
    {
        $menu->loadMissing(['variantOptions', 'variants']);
        $groups = $menu->variantOptions->where('active', true)->values();
        $groupCount = $groups->count();

        if ($groupCount <= 1) {
            return 'single';
        }

        $hasConfiguredOptionPrices = $groups->contains(function (MenuVariantOption $group) {
            foreach ((array) ($group->option_prices ?? []) as $value) {
                if ($value !== null && $value !== '' && (float) $value !== 0.0) {
                    return true;
                }
            }

            return false;
        });

        $stored = $menu->variant_pricing_mode;
        if ($stored === 'combo' && $menu->variants->isNotEmpty()) {
            return 'combo';
        }

        if ($stored === 'additive') {
            // Keep additive when deltas exist; otherwise fall back to combo rows so
            // a 0-delta option cannot erase combo surcharges from other groups.
            if ($hasConfiguredOptionPrices || $menu->variants->isEmpty()) {
                return 'additive';
            }

            return 'combo';
        }

        if ($hasConfiguredOptionPrices || $menu->variants->isEmpty()) {
            return 'additive';
        }

        return 'combo';
    }

    private function getActiveVariantOptionGroups(Menu $menu): \Illuminate\Support\Collection
    {
        $menu->loadMissing('variantOptions');

        return $menu->variantOptions->where('active', true)->values();
    }

    private function extractOptionPricesFromEntries(array $entries): array
    {
        return array_map(function ($entry) {
            if (!array_key_exists('price', $entry) || $entry['price'] === null || $entry['price'] === '') {
                return 0.0;
            }

            return (float) $entry['price'];
        }, $entries);
    }

    private function resolvePriceInputMode(Request $request): string
    {
        $mode = strtolower(trim((string) $request->input('price_input_mode', 'delta')));

        return $mode === 'total' ? 'total' : 'delta';
    }

    /**
     * When price_input_mode is total, client sends final prices; store additive deltas.
     */
    private function normalizeOptionEntriesForStorage(Menu $menu, array $entries, string $priceInputMode): array
    {
        if ($priceInputMode !== 'total') {
            return $entries;
        }

        $basePrice = (float) $menu->price;

        return array_map(function ($entry) use ($basePrice) {
            if (!array_key_exists('price', $entry) || $entry['price'] === null || $entry['price'] === '') {
                return $entry;
            }

            $entry['price'] = max(0.0, (float) $entry['price'] - $basePrice);

            return $entry;
        }, $entries);
    }

    /**
     * When a menu becomes multi-group/additive, older single-group delta prices
     * live on MenuVariant rows (option_prices null). Copy them to per-option
     * deltas so a 0-price option cannot wipe surcharges from other groups.
     */
    private function backfillAdditiveOptionPricesFromVariants(Menu $menu): void
    {
        $menu->load(['variantOptions', 'variants']);

        foreach ($menu->variantOptions->where('active', true) as $group) {
            $existing = array_values((array) ($group->option_prices ?? []));
            $hasNonZero = false;
            foreach ($existing as $value) {
                if ($value !== null && $value !== '' && (float) $value !== 0.0) {
                    $hasNonZero = true;
                    break;
                }
            }
            if ($hasNonZero) {
                continue;
            }

            $options = array_values((array) ($group->options ?? []));
            if (!count($options)) {
                continue;
            }

            $prices = [];
            $foundAny = false;
            $groupId = (string) $group->id;

            foreach ($options as $index => $_label) {
                $variant = $menu->variants->first(function ($row) use ($groupId, $index) {
                    $opts = (array) ($row->options ?? []);
                    if (count($opts) !== 1 || !array_key_exists($groupId, $opts)) {
                        return false;
                    }

                    return (int) $opts[$groupId] === (int) $index;
                });

                if (!$variant) {
                    $prices[] = isset($existing[$index]) ? (float) $existing[$index] : 0.0;
                    continue;
                }

                $foundAny = true;
                // menu_variants.price is stored as an additive delta over base.
                $prices[] = max(0.0, (float) $variant->price);
            }

            if ($foundAny) {
                $group->update(['option_prices' => $prices]);
            }
        }
    }

    private function pruneStaleMenuVariants(Menu $menu): void
    {
        $groups = $this->getActiveVariantOptionGroups($menu);
        $expectedCount = $groups->count();
        $mode = $this->resolveVariantPricingMode($menu);

        if ($expectedCount === 0) {
            MenuVariant::where('menu_id', $menu->id)->delete();

            return;
        }

        if ($mode === 'additive' && $expectedCount >= 2) {
            return;
        }

        $validGroupIds = $groups->pluck('id')->map(fn ($id) => (string) $id)->all();

        MenuVariant::where('menu_id', $menu->id)->get()->each(function ($variant) use ($expectedCount, $validGroupIds, $groups) {
            $opts = (array) $variant->options;

            if ($expectedCount === 0 || count($opts) !== $expectedCount) {
                $variant->delete();

                return;
            }

            foreach (array_keys($opts) as $groupId) {
                if (!in_array((string) $groupId, $validGroupIds, true)) {
                    $variant->delete();

                    return;
                }
            }

            foreach ($groups as $group) {
                $groupId = (string) $group->id;
                $idx = (int) ($opts[$groupId] ?? $opts[$group->id] ?? -1);
                $options = array_values((array) $group->options);
                if (!isset($options[$idx])) {
                    $variant->delete();

                    return;
                }
            }
        });
    }

    private function generateMissingComboVariants(Menu $menu): int
    {
        $menu->load(['variantOptions', 'variants']);
        $groups = $this->getActiveVariantOptionGroups($menu);

        if ($groups->count() < 2) {
            return 0;
        }

        $combinations = $this->buildVariantOptionCombinations($groups);
        if (!count($combinations)) {
            return 0;
        }

        $existingVariants = $menu->variants()->get();
        $created = 0;

        foreach ($combinations as $optionsMap) {
            $exists = $existingVariants->first(function ($variant) use ($optionsMap) {
                return $this->variantOptionsMatch($variant->options, $optionsMap);
            });

            if ($exists) {
                continue;
            }

            MenuVariant::create([
                'menu_id' => $menu->id,
                'price' => 0,
                'options' => $optionsMap,
                'active' => true,
            ]);
            $created++;
        }

        return $created;
    }

    private function reconcileMenuVariants(Menu $menu, bool $generateMissing = true): int
    {
        $mode = $this->resolveVariantPricingMode($menu);
        $groupCount = $this->getActiveVariantOptionGroups($menu)->count();

        if ($mode === 'additive' || $groupCount < 2) {
            if ($groupCount >= 1) {
                $this->pruneStaleMenuVariants($menu);
            }

            return 0;
        }

        $this->pruneStaleMenuVariants($menu);

        if (!$generateMissing) {
            return 0;
        }

        return $this->generateMissingComboVariants($menu);
    }

    private function mapMenuVariantOption(MenuVariantOption $option): array
    {
        return [
            'id' => $option->id,
            'title' => $option->title,
            'options' => array_values((array) $option->options),
            'option_prices' => array_values((array) ($option->option_prices ?? [])),
            'price_input_mode' => ($option->price_input_mode ?? 'delta') === 'total' ? 'total' : 'delta',
            'default_option_index' => (int) ($option->default_option_index ?? 0),
            'active' => (bool) $option->active,
        ];
    }

    private function mapMenuExtraGroups(Menu $menu): \Illuminate\Support\Collection
    {
        $menu->loadMissing('extraGroups');

        return $menu->extraGroups->map(function ($group) {
            return [
                'id' => $group->id,
                'title' => $group->title,
                'active' => (bool) $group->active,
            ];
        })->values();
    }

    private function syncVariantsFromOptionEntries(Menu $menu, int $variantOptionId, array $entries): void
    {
        $menu->load('variantOptions');
        $mode = $this->resolveVariantPricingMode($menu);

        if ($mode === 'additive') {
            return;
        }

        if ($menu->variantOptions->count() !== 1) {
            return;
        }

        $existingVariants = MenuVariant::where('menu_id', $menu->id)->get();

        foreach ($entries as $index => $entry) {
            /* Price is an additive delta over base; 0 means add nothing. */
            $price = array_key_exists('price', $entry) && $entry['price'] !== null && $entry['price'] !== ''
                ? max(0.0, (float) $entry['price'])
                : 0.0;
            $optionsMap = [(string) $variantOptionId => $index];

            $variant = $existingVariants->first(function ($v) use ($variantOptionId, $index) {
                $opts = (array) $v->options;
                if (count($opts) !== 1) {
                    return false;
                }

                return isset($opts[(string) $variantOptionId]) && (int) $opts[(string) $variantOptionId] === $index;
            });

            if ($variant) {
                $variant->update(['price' => $price]);
            } else {
                MenuVariant::create([
                    'menu_id' => $menu->id,
                    'price' => $price,
                    'options' => $optionsMap,
                    'active' => true,
                ]);
            }
        }

        $validIndices = range(0, max(0, count($entries) - 1));
        MenuVariant::where('menu_id', $menu->id)->get()->each(function ($v) use ($variantOptionId, $validIndices) {
            $opts = (array) $v->options;
            if (count($opts) !== 1 || !isset($opts[(string) $variantOptionId])) {
                return;
            }

            $idx = (int) $opts[(string) $variantOptionId];
            if (!in_array($idx, $validIndices, true)) {
                $v->delete();
            }
        });
    }

    private function getMenuExtrasPayload(Post $restaurant, Menu $menu): array
    {
        $menu->load([
            'variantOptions' => function ($query) {
                $query->select([
                    'id',
                    'menu_id',
                    'title',
                    'options',
                    'option_prices',
                    'price_input_mode',
                    'default_option_index',
                    'active',
                    'position',
                ])->orderBy('position');
            },
            'extras' => function ($query) {
                $query->select(['id', 'menu_id', 'title', 'price', 'active', 'extra_group_id', 'position'])
                    ->orderBy('position');
            },
            'extraGroups' => function ($query) {
                $query->select(['id', 'menu_id', 'title', 'active', 'position'])
                    ->orderBy('position');
            },
        ]);

        $variantOptions = $menu->variantOptions->map(fn ($option) => $this->mapMenuVariantOption($option))->values();
        $variants = $this->mapMenuVariantsForManagement($menu);
        $extraGroups = $this->mapMenuExtraGroups($menu);

        $extras = $menu->extras->map(function ($extra) {
            return [
                'id' => $extra->id,
                'title' => $extra->title,
                'price' => (float) $extra->price,
                'active' => (bool) $extra->active,
                'extra_group_id' => $extra->extra_group_id ? (int) $extra->extra_group_id : null,
            ];
        })->values();

        return [
            'menu' => [
                'id' => $menu->id,
                'name' => $menu->name,
                'price' => (float) $menu->price,
                'variant_pricing_mode' => $this->resolveVariantPricingMode($menu),
            ],
            'variantOptions' => $variantOptions,
            'variants' => $variants,
            'extraGroups' => $extraGroups,
            'extras' => $extras,
        ];
    }

    /**
     * Show the Menu Extras page
     *
     * @param Post $restaurant
     * @param Menu $menu
     * @return View
     */
    public function menuItemExtras(Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, ['menu.options.manage', 'menu.options.sort'])) {
            $payload = $this->getMenuExtrasPayload($restaurant, $menu);

            if (request()->expectsJson()) {
                return response()->json($payload);
            }

            return redirect()->route('venues.menu', ['restaurant' => $restaurant->id]);
        }

        abort(404);
    }

    /**
     * Add New Variant Option
     *
     * @param Request $request
     * @param Post $restaurant
     * @param Menu $menu
     * @return RedirectResponse
     */
    public function menuAddVariantOption(Request $request, Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {

            $entries = $this->parseOptionEntries($request);
            $priceInputMode = $this->resolvePriceInputMode($request);
            $entries = $this->normalizeOptionEntriesForStorage($menu, $entries, $priceInputMode);
            $validator = Validator::make([
                'title' => $request->get('title'),
                'entries' => $entries,
            ], [
                'title' => ['required', 'string', 'max:255'],
                'entries' => ['required', 'array', 'min:1'],
            ]);
            if ($validator->fails()) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => implode(' ', $validator->errors()->all())], 422);
                }
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                }
                return back();
            }

            $options = array_column($entries, 'label');
            $defaultOptionIndex = $this->resolveDefaultOptionIndex($request, count($entries));
            $groupCount = $this->getActiveVariantOptionGroups($menu)->count() + 1;
            $useAdditivePrices = $groupCount >= 2;
            $optionPrices = $useAdditivePrices ? $this->extractOptionPricesFromEntries($entries) : null;

            $variantOption = MenuVariantOption::create([
                'title' => $request->get('title'),
                'options' => $options,
                'option_prices' => $optionPrices,
                'price_input_mode' => $priceInputMode,
                'default_option_index' => $defaultOptionIndex,
                'menu_id' => $menu->id,
                'active' => $this->resolveActiveFromRequest($request),
            ]);

            if ($useAdditivePrices) {
                $menu->update(['variant_pricing_mode' => 'additive']);
                $this->backfillAdditiveOptionPricesFromVariants($menu->fresh(['variantOptions', 'variants']));
            }

            $mode = $this->resolveVariantPricingMode($menu->fresh(['variantOptions', 'variants']));
            if ($mode !== 'additive') {
                $this->syncVariantsFromOptionEntries($menu->fresh(['variantOptions']), $variantOption->id, $entries);
            }

            $createdCombos = $this->reconcileMenuVariants($menu->fresh(['variantOptions']));
            $menu->refresh()->load(['variantOptions']);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'item' => $this->mapMenuVariantOption($variantOption->fresh()),
                    'variants' => $this->mapMenuVariantsForManagement($menu),
                    'createdCombos' => $createdCombos,
                    'variant_pricing_mode' => $this->resolveVariantPricingMode($menu),
                ]);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 422);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Update Variant Option
     *
     * @param Request $request
     * @param Post $restaurant
     * @param Menu $menu
     * @return JsonResponse
     */
    public function menuUpdateVariantOption(Request $request, Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {

            $entries = $this->parseOptionEntries($request);
            $priceInputMode = $this->resolvePriceInputMode($request);
            $entries = $this->normalizeOptionEntriesForStorage($menu, $entries, $priceInputMode);
            $validator = Validator::make([
                'id' => $request->get('id'),
                'title' => $request->get('title'),
                'entries' => $entries,
            ], [
                'id' => ['required'],
                'title' => ['required', 'string', 'max:255'],
                'entries' => ['required', 'array', 'min:1'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result);
            }

            $options = array_column($entries, 'label');
            $defaultOptionIndex = $this->resolveDefaultOptionIndex($request, count($entries));

            $variantOption = MenuVariantOption::findOrFail($request->get('id'));

            $title = $variantOption->title;
            $op = $options;
            $translations = $variantOption->translations ?? new \stdClass();
            if (!empty($_COOKIE['Quick_user_lang_code'])) {
                $translations->{$_COOKIE['Quick_user_lang_code']} = [
                    'title' => $request->get('title'),
                    'options' => $options,
                ];

                if ($_COOKIE['Quick_user_lang_code'] == post_options($restaurant->id, 'default_language')) {
                    $title = $request->get('title');
                    $op = $options;
                }
            } else {
                $title = $request->get('title');
                $op = $options;
            }

            $mode = $this->resolveVariantPricingMode($menu);
            $groupCount = $this->getActiveVariantOptionGroups($menu)->count();
            $optionPrices = $groupCount >= 2
                ? $this->extractOptionPricesFromEntries($entries)
                : ($mode === 'additive' ? $this->extractOptionPricesFromEntries($entries) : null);

            $variantOption->update([
                'title' => $title,
                'options' => $op,
                'option_prices' => $optionPrices,
                'price_input_mode' => $priceInputMode,
                'default_option_index' => $defaultOptionIndex,
                'active' => $this->resolveActiveFromRequest($request),
                'translations' => $translations,
            ]);

            if ($groupCount >= 2) {
                $menu->update(['variant_pricing_mode' => 'additive']);
                $this->backfillAdditiveOptionPricesFromVariants($menu->fresh(['variantOptions', 'variants']));
            }

            if ($mode !== 'additive' && $groupCount < 2) {
                $this->syncVariantsFromOptionEntries($menu->fresh(['variantOptions']), $variantOption->id, $entries);
            }

            $createdCombos = $this->reconcileMenuVariants($menu->fresh(['variantOptions']));
            $menu->refresh()->load(['variantOptions']);

            $result = [
                'success' => true,
                'message' => ___('Saved Successfully'),
                'item' => $this->mapMenuVariantOption($variantOption->fresh()),
                'variants' => $this->mapMenuVariantsForManagement($menu),
                'createdCombos' => $createdCombos,
                'variant_pricing_mode' => $this->resolveVariantPricingMode($menu),
            ];
            return response()->json($result);
        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result);
        }
    }

    /**
     * Reorder resources
     *
     * @return JsonResponse
     */
    public function menuReorderVariantOption(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    MenuVariantOption::where('id', $id)->update([
                        'position' => $index,
                    ]);
                }
            }
        }

        $result = array('success' => true, 'message' => ___('Updated Successfully'));
        return response()->json($result, 200);
    }

    /**
     * Delete Menu Variant
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function menuDeleteVariantOption(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = ['success' => false, 'message' => implode('<br>', $errors)];
                return response()->json($result);
            }

            $optionId = (int) $request->get('id');
            $menuId = MenuVariantOption::where('id', $optionId)->value('menu_id');

            if ($menuId) {
                MenuVariant::where('menu_id', $menuId)->get()->each(function ($variant) use ($optionId) {
                    $opts = (array) $variant->options;
                    if (array_key_exists((string) $optionId, $opts) || array_key_exists($optionId, $opts)) {
                        $variant->delete();
                    }
                });
            }

            MenuVariantOption::where('id', $optionId)->delete();

            if ($menuId) {
                $menuModel = Menu::find($menuId);
                if ($menuModel) {
                    $this->reconcileMenuVariants($menuModel->fresh(['variantOptions']));
                }
            }

            $result = ['success' => true, 'message' => ___('Deleted Successfully')];
            return response()->json($result);
        }

        $result = ['success' => false, 'message' => ___('Unexpected Error')];
        return response()->json($result);
    }

    /**
     * Add New Variant
     *
     * @param Request $request
     * @param Post $restaurant
     * @param Menu $menu
     * @return RedirectResponse
     */
    public function menuAddVariant(Request $request, Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {

            $validator = Validator::make($request->all(), [
                'price' => ['required', 'numeric', 'min:0']
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                }
                return back();
            }

            /* Price is an additive delta over base; 0 means add nothing. */
            $variantPrice = max(0.0, (float) $request->get('price'));

            $variant = MenuVariant::create([
                'price' => $variantPrice,
                'options' => $request->get('options'),
                'menu_id' => $menu->id,
                'active' => $this->resolveActiveFromRequest($request),
            ]);

            $title = [];
            foreach ((array) $variant->options as $id => $value) {
                $variantOption = $menu->variantOptions->find($id);
                if ($variantOption && isset($variantOption->options[$value])) {
                    $title[] = $variantOption->options[$value];
                }
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'item' => [
                        'id' => $variant->id,
                        'title' => implode(', ', $title),
                        'price' => (float) $variant->price,
                        'active' => (bool) $variant->active,
                        'options' => (array) $variant->options,
                    ],
                ]);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 422);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Update Variant
     *
     * @param Request $request
     * @param Post $restaurant
     * @param Menu $menu
     */
    public function menuUpdateVariant(Request $request, Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {

            $validator = Validator::make($request->all(), [
                'id' => ['required'],
                'price' => ['required', 'numeric', 'min:0']
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result);
            }

            /* Price is an additive delta over base; 0 means add nothing. */
            $variantPrice = max(0.0, (float) $request->get('price'));

            MenuVariant::findOrFail($request->get('id'))
                ->update([
                    'price' => $variantPrice,
                    'options' => $request->get('options'),
                    'active' => $this->resolveActiveFromRequest($request)
                ]);

            $title = [];
            foreach ($request->get('options') as $id => $value) {
                $variant_option = $menu->variantOptions->find($id);
                if (isset($variant_option->options[$value])) {
                    $title[] = $variant_option->options[$value];
                }
            }

            $result = array(
                'success' => true,
                'message' => ___('Saved Successfully'),
                'title' => implode(', ', $title)
            );
            return response()->json($result);
        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result);
        }
    }

    /**
     * Reorder resources
     *
     * @return JsonResponse
     */
    public function menuReorderVariant(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    MenuVariant::where('id', $id)->update([
                        'position' => $index,
                    ]);
                }
            }
        }

        $result = array('success' => true, 'message' => ___('Updated Successfully'));
        return response()->json($result, 200);
    }

    /**
     * Delete Menu Variant
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function menuDeleteVariant(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = ['success' => false, 'message' => implode('<br>', $errors)];
                return response()->json($result);
            }

            MenuVariant::where('id', $request->get('id'))
                ->delete();

            $result = ['success' => true, 'message' => ___('Deleted Successfully')];
            return response()->json($result);
        }

        $result = ['success' => false, 'message' => ___('Unexpected Error')];
        return response()->json($result);
    }

    /**
     * Generate missing variant combinations for multi-dimension menus.
     */
    public function menuGenerateVariants(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $menu->load(['variantOptions', 'variants']);
        $groups = $this->getActiveVariantOptionGroups($menu);

        if ($groups->count() < 2) {
            return response()->json([
                'success' => false,
                'message' => ___('Multi variant pricing help'),
            ], 422);
        }

        if ($this->resolveVariantPricingMode($menu) === 'additive') {
            return response()->json([
                'success' => false,
                'message' => ___('Pricing mode additive'),
            ], 422);
        }

        $this->pruneStaleMenuVariants($menu);
        $created = $this->generateMissingComboVariants($menu->fresh(['variantOptions', 'variants']));

        $menu->refresh()->load(['variantOptions', 'variants']);

        return response()->json([
            'success' => true,
            'message' => ___('Saved Successfully'),
            'created' => $created,
            'variants' => $this->mapMenuVariantsForManagement($menu),
        ]);
    }

    /**
     * Update variant pricing mode for a menu item.
     */
    public function menuUpdateVariantPricingMode(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $validator = Validator::make($request->all(), [
            'mode' => ['required', 'in:single,combo,additive'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => implode(' ', $validator->errors()->all())], 422);
        }

        $mode = $request->get('mode');
        $menu->update(['variant_pricing_mode' => $mode]);

        if ($mode === 'combo') {
            $this->reconcileMenuVariants($menu->fresh(['variantOptions', 'variants']));
        } elseif ($mode === 'additive') {
            $this->backfillAdditiveOptionPricesFromVariants($menu->fresh(['variantOptions', 'variants']));
            $this->pruneStaleMenuVariants($menu->fresh(['variantOptions', 'variants']));
        }

        $menu->refresh()->load(['variantOptions', 'variants']);

        return response()->json([
            'success' => true,
            'message' => ___('Saved Successfully'),
            'variant_pricing_mode' => $this->resolveVariantPricingMode($menu),
            'variants' => $this->mapMenuVariantsForManagement($menu),
        ]);
    }

    /**
     * Bulk update variant combo prices.
     */
    public function menuBulkUpdateVariants(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $validator = Validator::make($request->all(), [
            'action' => ['required', 'in:fill_base,copy_default'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => implode(' ', $validator->errors()->all())], 422);
        }

        $menu->load(['variantOptions', 'variants']);
        $action = $request->get('action');
        /* Prices are additive deltas; fill_base resets surcharge to 0. */
        $defaultPrice = 0.0;

        if ($action === 'copy_default') {
            $defaultCombo = $menu->variants->first(function ($variant) use ($menu) {
                $options = (array) $variant->options;
                foreach ($menu->variantOptions->where('active', true) as $group) {
                    $preferred = (int) ($group->default_option_index ?? 0);
                    $groupId = (string) $group->id;
                    if ((int) ($options[$groupId] ?? $options[$group->id] ?? -1) !== $preferred) {
                        return false;
                    }
                }

                return count($options) === $menu->variantOptions->where('active', true)->count();
            });

            if ($defaultCombo) {
                $defaultPrice = max(0.0, (float) $defaultCombo->price);
            }
        }

        $targetPrice = $action === 'fill_base' ? 0.0 : $defaultPrice;

        MenuVariant::where('menu_id', $menu->id)->update(['price' => $targetPrice]);
        $menu->refresh()->load(['variantOptions', 'variants']);

        return response()->json([
            'success' => true,
            'message' => ___('Saved Successfully'),
            'variants' => $this->mapMenuVariantsForManagement($menu),
        ]);
    }

    /**
     * Add extra group.
     */
    public function menuAddExtraGroup(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => implode(' ', $validator->errors()->all())], 422);
        }

        $group = MenuExtraGroup::create([
            'title' => $request->get('title'),
            'menu_id' => $menu->id,
            'active' => $this->resolveActiveFromRequest($request),
        ]);

        return response()->json([
            'success' => true,
            'message' => ___('Saved Successfully'),
            'item' => [
                'id' => $group->id,
                'title' => $group->title,
                'active' => (bool) $group->active,
            ],
        ]);
    }

    /**
     * Update extra group.
     */
    public function menuUpdateExtraGroup(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => implode(' ', $validator->errors()->all())], 422);
        }

        $group = MenuExtraGroup::where('menu_id', $menu->id)->findOrFail($request->get('id'));

        $title = $group->title;
        $translations = $group->translations ?? new \stdClass();
        if (!empty($_COOKIE['Quick_user_lang_code'])) {
            $translations->{$_COOKIE['Quick_user_lang_code']} = ['title' => $request->get('title')];
            if ($_COOKIE['Quick_user_lang_code'] == post_options($restaurant->id, 'default_language')) {
                $title = $request->get('title');
            }
        } else {
            $title = $request->get('title');
        }

        $group->update([
            'title' => $title,
            'active' => $this->resolveActiveFromRequest($request),
            'translations' => $translations,
        ]);

        return response()->json([
            'success' => true,
            'message' => ___('Saved Successfully'),
            'item' => [
                'id' => $group->id,
                'title' => $group->title,
                'active' => (bool) $group->active,
            ],
        ]);
    }

    /**
     * Delete extra group (extras become ungrouped).
     */
    public function menuDeleteExtraGroup(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 403);
        }

        $groupId = (int) $request->get('id');
        MenuExtra::where('extra_group_id', $groupId)->update(['extra_group_id' => null]);
        MenuExtraGroup::where('menu_id', $menu->id)->where('id', $groupId)->delete();

        return response()->json([
            'success' => true,
            'message' => ___('Deleted Successfully'),
        ]);
    }

    /**
     * Reorder extra groups.
     */
    public function menuReorderExtraGroup(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    MenuExtraGroup::where('id', $id)->update([
                        'position' => $index + 1,
                    ]);
                }
            }

            return response()->json(['success' => true, 'message' => ___('Updated Successfully')]);
        }

        return response()->json(['success' => false, 'message' => ___('Unexpected Error')]);
    }

    /**
     * Add New Extra Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @param Menu $menu
     * @return RedirectResponse
     */
    public function menuAddExtra(Request $request, Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {

            $validator = Validator::make($request->all(), [
                'title' => ['required', 'string', 'max:255'],
                'price' => ['required', 'numeric', 'min:0']
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    quick_alert_error($error);
                }
                return back();
            }

            $extra = MenuExtra::create([
                'title' => $request->get('title'),
                'price' => $request->get('price'),
                'menu_id' => $menu->id,
                'extra_group_id' => $request->input('extra_group_id') ?: null,
                'active' => $this->resolveActiveFromRequest($request),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => ___('Saved Successfully'),
                    'item' => [
                        'id' => $extra->id,
                        'title' => $extra->title,
                        'price' => (float) $extra->price,
                        'active' => (bool) $extra->active,
                        'extra_group_id' => $extra->extra_group_id ? (int) $extra->extra_group_id : null,
                    ],
                ]);
            }

            quick_alert_success(___('Saved Successfully'));
            return back();
        } else {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => ___('Unexpected Error')], 422);
            }
            quick_alert_error(___('Unexpected Error'));
            return back();
        }
    }

    /**
     * Update Extra Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @param Menu $menu
     * @return JsonResponse
     */
    public function menuUpdateExtra(Request $request, Post $restaurant, Menu $menu)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {

            $validator = Validator::make($request->all(), [
                'id' => ['required'],
                'title' => ['required', 'string', 'max:255'],
                'price' => ['required', 'numeric', 'min:0']
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result);
            }

            $extra = MenuExtra::findOrFail($request->get('id'));

            $title = $extra->title;
            $translations = $extra->translations ?? new \stdClass();
            if (!empty($_COOKIE['Quick_user_lang_code'])) {
                $translations->{$_COOKIE['Quick_user_lang_code']} = ['title' => $request->get('title')];

                /* Update default value if the language is default */
                if ($_COOKIE['Quick_user_lang_code'] == post_options($restaurant->id, 'default_language')) {
                    $title = $request->get('title');
                }
            } else {
                $title = $request->get('title');
            }

            $extra->update([
                'title' => $title,
                'price' => $request->get('price'),
                'extra_group_id' => $request->input('extra_group_id') ?: null,
                'active' => $this->resolveActiveFromRequest($request),
                'translations' => $translations,
            ]);

            $result = array(
                'success' => true,
                'message' => ___('Saved Successfully'),
                'item' => [
                    'id' => $extra->id,
                    'title' => $extra->title,
                    'price' => (float) $extra->price,
                    'active' => (bool) $extra->active,
                    'extra_group_id' => $extra->extra_group_id ? (int) $extra->extra_group_id : null,
                ],
            );
            return response()->json($result);
        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result);
        }
    }

    /**
     * Reorder resources
     *
     * @return JsonResponse
     */
    public function menuReorderExtra(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    MenuExtra::where('id', $id)->update([
                        'position' => $index,
                    ]);
                }
            }
        }

        $result = array('success' => true, 'message' => ___('Updated Successfully'));
        return response()->json($result, 200);
    }

    /**
     * Delete Menu Extra
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function menuDeleteExtra(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.options.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = ['success' => false, 'message' => implode('<br>', $errors)];
                return response()->json($result);
            }

            MenuExtra::where('id', $request->get('id'))
                ->delete();

            $result = ['success' => true, 'message' => ___('Deleted Successfully')];
            return response()->json($result);
        }

        $result = ['success' => false, 'message' => ___('Unexpected Error')];
        return response()->json($result);
    }

    /**
     * Add New Menu Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function addImageMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.image.manage')) {
            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'image' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result, 200);
            }

            $limit = $this->restaurantOwnerPlanLimit($restaurant, 'menu_limit');
            if ($limit != "999") {
                $total = ImageMenu::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->count();

                if ($total >= $limit) {
                    $message = 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
                    $result = array(
                        'success' => false,
                        'message' => $message
                    );
                    return response()->json($result, 422);
                }
            }

            $image = image_upload($request->file('image'), 'storage/menu/', '1000');

            ImageMenu::create([
                'restaurant_id' => $restaurant->id,
                'name' => $request->get('name'),
                'image' => $image,
                'active' => $request->has('active') ? '1' : '0',
            ]);

            $result = array('success' => true, 'message' => ___('Saved Successfully'));
            return response()->json($result, 200);
        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result, 200);
        }
    }

    /**
     * Update Menu Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function updateImageMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.image.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
                'name' => ['required', 'string', 'max:255'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = array('success' => false, 'message' => implode('<br>', $errors));
                return response()->json($result, 200);
            }

            $menu = ImageMenu::findOrFail($request->get('id'));

            $image = $menu->image;
            if ($request->hasFile('image')) {
                $image = image_upload(
                    $request->file('image'),
                    'storage/menu/',
                    '1000',
                    null,
                    $image != 'default.png' ? $image : null
                );
            }

            $menu->update([
                'name' => $request->get('name'),
                'image' => $image,
                'active' => $request->has('active') ? '1' : '0',
            ]);

            $result = array('success' => true, 'message' => ___('Saved Successfully'));
            return response()->json($result, 200);
        } else {
            $result = array('success' => false, 'message' => ___('Unexpected Error'));
            return response()->json($result, 200);
        }
    }

    /**
     * Delete Menu Item
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function deleteImageMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.image.manage')) {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'integer'],
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = $error;
                }
                $result = ['success' => false, 'message' => implode('<br>', $errors)];
                return response()->json($result);
            }

            ImageMenu::where('id', $request->get('id'))
                ->where('restaurant_id', $restaurant->id)
                ->firstOrFail()
                ->delete();

            $result = ['success' => true, 'message' => ___('Deleted Successfully')];
            return response()->json($result);
        }

        $result = ['success' => false, 'message' => ___('Unexpected Error')];
        return response()->json($result);
    }

    /**
     * Reorder resources
     *
     * @return JsonResponse
     */
    public function reorderImageMenuItem(Request $request, Post $restaurant)
    {
        if ($this->userCanManageRestaurantMenu($restaurant, 'menu.image.sort')) {
            $position = $request->position;
            if (is_array($request->position)) {
                foreach ($position as $index => $id) {
                    ImageMenu::where('id', $id)->update([
                        'position' => $index,
                    ]);
                }
            }
        }

        $result = array('success' => true, 'message' => ___('Updated Successfully'));
        return response()->json($result, 200);
    }
    public function orders(Post $restaurant = null)
    {
        $user = request()->user();
        $assistRestaurant = request()->attributes->get('assist_restaurant');
        $assistMode = $assistRestaurant instanceof Post
            && (!$restaurant || (int) $restaurant->id === (int) $assistRestaurant->id);

        if (!$assistMode && $user->isWaiter() && !request()->ajax()) {
            return $restaurant
                ? redirect()->route('garcon.floor', $restaurant->id)
                : redirect()->route('garcon.floor');
        }

        if ($assistMode) {
            $restaurant = $assistRestaurant;
            $accessible_restaurants = collect([$assistRestaurant]);
        } else {
            // Get all accessible restaurants for both owner and accountant
            $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
            $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
            $restaurantIds = array_merge($ownerRestaurantIds, $accountantRestaurantIds);

            // Get all accessible restaurants for dropdown
            $accessible_restaurants = Post::whereIn('id', $restaurantIds)->get();
        }

        if (!$restaurant && !$accessible_restaurants->isEmpty()) {
            $restaurant = $accessible_restaurants->first();
            return to_route('venues.orders', $restaurant->id);
        }

        if (!$restaurant) {
            quick_alert_error(___('No restaurants available.') . ' ' . ___('Add New Restaurant'));
            return redirect()->route('venues.create');
        }

        $post = $restaurant;

        // Check if user has access as owner or accountant
        $hasAccess = $assistMode || $restaurant->user_id == $user->id ||
            (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        if ($hasAccess) {
            $postOptions = post_options($restaurant->id);

            /* Update currency */
            config(['settings.currency_sign' => @$postOptions->currency_sign]);
            config(['settings.currency_pos' => @$postOptions->currency_pos]);
            config(['settings.currency_code' => @$postOptions->currency_code]);

            // دریافت دسته‌بندی‌های اصلی
            $categories = MenuCategory::where('restaurant_id', $restaurant->id)
                ->whereNull('parent')
                ->orderBy('position')
                ->get();

            // دریافت دسته‌بندی انتخاب شده
            $selectedCategory = null;
            if (request()->has('category')) {
                $selectedCategory = MenuCategory::find(request('category'));
            }

            // ساخت کوئری پایه برای دریافت سفارش‌های فعال (بدون تکمیل‌شده‌ها)
            $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();
            $orderRelations = ['items.menu', 'items.variant', 'items.itemExtras.extra', 'seatingTable'];
            if (!$assistMode) {
                $orderRelations[] = 'payments';
            }
            $baseQuery = Order::query()
                ->with($orderRelations)
                ->where('restaurant_id', $restaurant->id)
                ->whereNot('status', 'unpaid');

            if (!empty($completedStatuses)) {
                $baseQuery->whereNotIn('status', $completedStatuses);
            }

            // اعمال فیلتر دسته‌بندی اصلی
            if (request()->has('category')) {
                $categoryId = request('category');
                // دریافت زیردسته‌های این دسته‌بندی اصلی
                $subCategories = MenuCategory::where('parent', $categoryId)->pluck('id')->toArray();
                $allCategories = array_merge([$categoryId], $subCategories);

                $baseQuery->whereHas('items.menu', function ($q) use ($allCategories) {
                    $q->whereIn('category_id', $allCategories);
                });
            }

            if (request()->ajax() && !request()->header('X-Inertia') && !request()->expectsJson()) {
                /* Get only unseen orders for legacy HTML ajax */
                $orders = (clone $baseQuery)
                    ->where('seen', 0)
                    ->orderBy('created_at', 'asc')
                    ->get();
            } else {
                $orders = (clone $baseQuery)
                    ->orderBy('created_at', 'asc')
                    ->get();
            }

            foreach ($orders as $key => $order) {
                $storedPrice = (float) ($order->getAttributes()['price'] ?? $order->price ?? 0);
                $recalculated = 0.0;
                $hasSnapshot = false;

                if ($order->items) {
                    foreach ($order->items as $item) {
                        if (!$item->menu) {
                            continue;
                        }

                        if ($item->hasStoredUnitPrice()) {
                            $hasSnapshot = true;
                        }

                        $item->variant_title = $this->resolveOrderItemVariantTitle($item);
                        $recalculated += $item->resolveLineTotal();
                    }
                }

                if ($recalculated == 0 && $storedPrice <= 0) {
                    /* Remove order if menus not available */
                    $orders->forget($key);
                    continue;
                }

                $price = $recalculated;
                if ($order->type == 'delivery') {
                    $price += (float) ($postOptions->restaurant_delivery_charge ?? 0);
                }

                if (!$hasSnapshot && $storedPrice > $price) {
                    $price = $storedPrice;
                } elseif ($recalculated == 0 && $storedPrice > 0) {
                    $price = $storedPrice;
                }

                $order->price = $price;
            }

            /* Mark all the orders as seen */
            Order::query()
                ->whereIn('id', $orders->pluck('id')->toArray())
                ->update([
                    'seen' => 1
                ]);

            /* Return orders if it's ajax */
            $pendingWaiterCalls = !empty($postOptions->allow_call_waiter)
                ? $this->getPendingWaiterCallsForRestaurant($restaurant)
                : collect();

            if (request()->ajax() && !request()->header('X-Inertia')) {
                if (request()->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'orders' => $orders->map(function ($order) use ($restaurant, $postOptions, $assistMode) {
                            return $assistMode
                                ? $this->formatAssistOrderForFrontend($order, $restaurant, $postOptions)
                                : $this->formatOrderForFrontend($order, $restaurant, $postOptions);
                        })->values()->all(),
                        'waiter_calls' => $pendingWaiterCalls
                            ->map(fn (WaiterCall $call) => $this->formatWaiterCallForFrontend($call))
                            ->values()
                            ->all(),
                    ], 200);
                }

                $data = [];
                foreach ($orders as $order) {
                    $data[] = view(
                        $this->activeTheme . '.user.posts.orders.order-row',
                        compact('postOptions', 'order')
                    )->render();
                }

                $result = array('success' => true, 'orders' => $data);
                return response()->json($result, 200);
            }

            /* Delete old unpaid orders */
            Order::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('status', 'unpaid')
                ->where('created_at', '<=', Carbon::now()->subHours(3))
                ->delete();

            $menu_languages = $default_menu_language = [];
            if (@$postOptions->menu_languages && @$postOptions->default_language) {
                $menu_languages = Language::query()
                    ->whereIn('code', $postOptions->menu_languages)
                    ->get();
                if (!empty($menu_languages)) {
                    if (!empty($_COOKIE['Quick_user_lang_code'])) {
                        /* Get default language by cookie if user changed it */
                        $default_menu_language = $menu_languages
                            ->where('code', $_COOKIE['Quick_user_lang_code'])
                            ->first();
                    }
                    if (empty($default_menu_language)) {
                        /* Get default language */
                        $default_menu_language = $menu_languages
                            ->where('code', $postOptions->default_language)
                            ->first();
                    }
                }
            }

            return Inertia::render('User/Orders', [
                'restaurant' => [
                    'id' => $restaurant->id,
                    'title' => $restaurant->title,
                    'slug' => $restaurant->slug,
                    'address' => $assistMode ? null : $restaurant->address,
                ],
                'accessible_restaurants' => $accessible_restaurants->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->title,
                    ];
                })->values()->all(),
                'categories' => $categories->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                    ];
                })->values()->all(),
                'selected_category' => $selectedCategory ? $selectedCategory->id : null,
                'order_journeys' => $assistMode ? [] : $restaurant->getOrderJourneyConfig(),
                'orders' => $orders->map(function ($order) use ($restaurant, $postOptions, $assistMode) {
                    return $assistMode
                        ? $this->formatAssistOrderForFrontend($order, $restaurant, $postOptions)
                        : $this->formatOrderForFrontend($order, $restaurant, $postOptions);
                })->values()->all(),
                'waiter_calls' => $assistMode ? [] : $pendingWaiterCalls
                    ->map(fn (WaiterCall $call) => $this->formatWaiterCallForFrontend($call))
                    ->values()
                    ->all(),
                'allow_call_waiter' => !$assistMode && !empty($postOptions->allow_call_waiter),
                'allow_seating_control' => !$assistMode && !empty($postOptions->allow_seating_control),
                'seating_tables' => $assistMode ? [] : $this->getSeatingTablesForOrderPanel($restaurant),
                'postOptions' => [
                    'currency_sign' => $assistMode ? '' : ($postOptions->currency_sign ?? config('settings.currency_sign')),
                    'currency_pos' => $assistMode ? '' : ($postOptions->currency_pos ?? config('settings.currency_pos')),
                    'service_fee_rate' => $assistMode ? 0 : OrderServiceFeeResolver::rateForUser((int) $restaurant->user_id),
                ],
                'menu_items' => $assistMode ? [] : $this->getRestaurantMenuItemsForOrderEdit($restaurant),
                'delivery_charge' => $assistMode ? 0 : (float) ($postOptions->restaurant_delivery_charge ?? 0),
                'labels' => [
                    'orders' => ___('Orders'),
                    'search' => ___('Search orders'),
                    'statusFilterAll' => ___('All'),
                    'statusFilterPending' => ___('Pending'),
                    'statusFilterPreparing' => ___('Preparing'),
                    'statusFilterReady' => ___('Ready'),
                    'statusFilterCompleted' => ___('Completed'),
                    'typeFilterAll' => ___('All types'),
                    'typeFilterOnTable' => ___('Table orders'),
                    'typeFilterTakeaway' => ___('Takeaway'),
                    'typeFilterDelivery' => ___('Delivery'),
                    'details' => ___('Order details'),
                    'close' => ___('Close'),
                    'delete' => ___('Delete'),
                    'callCustomer' => ___('Call Customer'),
                    'refresh' => ___('Refresh'),
                    'noData' => ___('No orders found'),
                    'delayed' => ___('Delayed'),
                    'urgent' => ___('Urgent'),
                ],
                'selected_category' => $selectedCategory,
                'menu_languages' => $menu_languages,
                'default_menu_language' => $default_menu_language,
                'assistMode' => $assistMode,
                'assistContext' => $assistMode ? $this->assistPageContext(request(), $restaurant) : null,
                'assistCanUpdateStatus' => $assistMode
                    && app(\App\Services\People\AssistPermissions::class)->grantHas(
                        request()->attributes->get('assist_grant'),
                        'assist.orders.status.update'
                    ),
                'panelRoutes' => $assistMode ? [
                    'orders' => route('people.assist.panel.orders', $restaurant->id),
                    'garcon' => route('people.assist.panel.garcon', $restaurant->id),
                ] : [],
            ]);
        }

        abort(404);
    }

    /**
     * Completed orders history with search and filters.
     */
    public function orderHistory(Post $restaurant = null)
    {
        $user = request()->user();

        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
        $restaurantIds = array_merge($ownerRestaurantIds, $accountantRestaurantIds);
        $accessible_restaurants = Post::whereIn('id', $restaurantIds)->get();

        if (!$restaurant && !$accessible_restaurants->isEmpty()) {
            $restaurant = $accessible_restaurants->first();
            return to_route('venues.ordersHistory', $restaurant->id);
        }

        if (!$restaurant) {
            quick_alert_error(___('No restaurants available.') . ' ' . ___('Add New Restaurant'));
            return redirect()->route('venues.create');
        }

        $hasAccess = $restaurant->user_id == $user->id ||
            (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        if (!$hasAccess) {
            abort(404);
        }

        $postOptions = post_options($restaurant->id);
        config(['settings.currency_sign' => @$postOptions->currency_sign]);
        config(['settings.currency_pos' => @$postOptions->currency_pos]);
        config(['settings.currency_code' => @$postOptions->currency_code]);

        $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();
        $baseQuery = Order::query()
            ->with(['items.menu', 'items.itemExtras.extra', 'items.variant'])
            ->where('restaurant_id', $restaurant->id)
            ->whereNot('status', 'unpaid');

        if (!empty($completedStatuses)) {
            $baseQuery->whereIn('status', $completedStatuses);
        } else {
            $baseQuery->where('status', 'completed');
        }

        $search = trim((string) request('q', ''));
        if ($search !== '') {
            $baseQuery->where(function ($query) use ($search) {
                $query->where('id', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('phone_number', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%')
                    ->orWhere('table_number', 'like', '%' . $search . '%');
            });
        }

        $type = request('type');
        if (in_array($type, ['on-table', 'takeaway', 'delivery'], true)) {
            $baseQuery->where('type', $type);
        }

        $tableNumber = request('table');
        $tableId = request('table_id');
        if ($tableId !== null && $tableId !== '') {
            $baseQuery->where('table_id', (int) $tableId);
        } elseif ($tableNumber !== null && $tableNumber !== '') {
            $baseQuery->where(function ($query) use ($tableNumber) {
                $query->where('table_number', $tableNumber)
                    ->orWhereHas('seatingTable', function ($q) use ($tableNumber) {
                        $q->where('code', $tableNumber);
                    });
            });
        }

        $dateRange = request('date_range');
        if ($dateRange === 'today') {
            $baseQuery->whereDate('created_at', Carbon::today());
        } elseif ($dateRange === 'week') {
            $baseQuery->where('created_at', '>=', Carbon::now()->subDays(7));
        } elseif ($dateRange === 'month') {
            $baseQuery->where('created_at', '>=', Carbon::now()->subDays(30));
        } elseif ($dateRange === 'custom') {
            if ($from = request('date_from')) {
                $baseQuery->whereDate('created_at', '>=', $from);
            }
            if ($to = request('date_to')) {
                $baseQuery->whereDate('created_at', '<=', $to);
            }
        }

        $paymentMode = request('payment_mode');
        if ($paymentMode === 'gateway') {
            $baseQuery->where(function ($query) {
                $query->where('type', 'delivery')
                    ->orWhere(function ($inner) {
                        $inner->whereIn('type', ['on-table', 'takeaway'])
                            ->where('is_paid', 1);
                    });
            });
        } elseif ($paymentMode === 'on_table') {
            $baseQuery->whereIn('type', ['on-table', 'takeaway'])
                ->where(function ($query) {
                    $query->where('is_paid', 0)->orWhereNull('is_paid');
                });
        }

        $sort = request('sort', 'latest');
        if ($sort === 'oldest') {
            $baseQuery->orderBy('created_at', 'asc');
        } else {
            $baseQuery->orderByDesc('created_at');
        }

        $orders = $baseQuery->paginate(25)->withQueryString();
        $orders->getCollection()->transform(function ($order) use ($restaurant, $postOptions) {
            return $this->formatOrderForFrontend($order, $restaurant, $postOptions);
        });

        return Inertia::render('User/OrderHistory', [
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ],
            'accessible_restaurants' => $accessible_restaurants->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                ];
            })->values()->all(),
            'orders' => $orders,
            'filters' => [
                'q' => $search,
                'type' => $type ?: '',
                'payment_mode' => $paymentMode ?: '',
                'table' => $tableNumber ?: '',
                'date_range' => $dateRange ?: '',
                'date_from' => request('date_from', ''),
                'date_to' => request('date_to', ''),
                'sort' => $sort,
            ],
            'postOptions' => [
                'currency_sign' => $postOptions->currency_sign ?? config('settings.currency_sign'),
            ],
            'labels' => [
                'history' => ___('Order History'),
                'backToOrders' => ___('Active Orders'),
                'refresh' => ___('Refresh'),
                'search' => ___('Search'),
                'noData' => ___('No orders found'),
            ],
        ]);
    }


    /**
     * Mark Complete an order
     *
     * @return JsonResponse
     */
    public function completeOrder(Request $request, Order $order)
    {
        // اضافه کردن لاگ برای بررسی
        Log::info('User ID: ' . request()->user()->id);
        Log::info('Restaurant User ID: ' . $order->restaurant->user_id);
        Log::info('Restaurant User IDs: ' . json_encode($order->restaurant->user_ids));

        // بررسی دسترسی
        $hasAccess = $order->restaurant->user_id == request()->user()->id ||
            Post::where('id', $order->restaurant_id)
            ->whereJsonContains('user_ids', request()->user()->id)
            ->exists();

        Log::info('Has Access: ' . ($hasAccess ? 'true' : 'false'));

        if ($hasAccess) {
            try {
                $order->status = 'completed';
                $order->save();

                // بروزرسانی موجودی پس از تکمیل سفارش
                $order->updateInventory();
                app(LoyaltyOrderHook::class)->earnIfEligible($order);

                Log::info('Order status updated successfully');
            } catch (\Exception $e) {
                Log::error('Error updating order: ' . $e->getMessage());
                return response()->json(['success' => false, 'message' => ___('Error updating order')], 500);
            }
        }

        return response()->json(['success' => true, 'message' => ___('Updated Successfully')]);
    }
    /**
     * Delete an order
     *
     * @return JsonResponse
     */
    public function deleteOrder(Request $request, Order $order)
    {
        $hasAccess = $order->restaurant->user_id == request()->user()->id
            || Post::where('id', $order->restaurant_id)->whereJsonContains('user_ids', request()->user()->id)->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        if ($order->status === 'cancelled') {
            return response()->json(['success' => false, 'message' => 'این سفارش لغو شده و امکان انجام عملیات روی آن وجود ندارد.'], 400);
        }

        /** @var OrderOnlinePaymentService $onlinePaymentService */
        $onlinePaymentService = app(OrderOnlinePaymentService::class);
        $manualRefundInfo = null;

        try {
            $refundInfo = ['refund_toman' => 0, 'wallet_delta_toman' => 0];

            if ($onlinePaymentService->isOnlinePaidOrder($order)) {
                $feeRate = OrderServiceFeeResolver::rateForOrder($order);
                $manualRefundInfo = $this->buildManualRefundInfo(
                    $order,
                    OrderPaymentCalculator::gatewayPayableToman(
                        $onlinePaymentService->getPaidOrderAmount($order),
                        $feeRate
                    ),
                    'delete'
                );
                $refundInfo = $onlinePaymentService->processDeletionRefund($order, $request->ip());
            } else {
                $this->syncRestaurantServiceFeeForCounterOrder($order, 0, $request->ip());
            }

            $order->status = 'cancelled';
            $order->seen = 1;
            $order->save();
            app(OrderCounterPaymentService::class)->cancelRelatedTransactions($order);
            $order->refresh();
            $cancelSmsSent = $this->sendOrderCancellationSms(
                $order,
                (($refundInfo['refund_toman'] ?? 0) > 0)
                    ? (int) $refundInfo['refund_toman']
                    : null
            );

            $message = 'سفارش لغو شد و به تاریخچه منتقل شد.';
            if (($refundInfo['refund_toman'] ?? 0) > 0) {
                $message = sprintf(
                    'سفارش لغو شد و به تاریخچه منتقل شد. %s تومان  به حساب مشتری بازگردانده شد.',
                    number_format($refundInfo['refund_toman'])
                );
            }

            $postOptions = post_options($order->restaurant_id);

            return response()->json([
                'success' => true,
                'message' => $message,
                'cancelled' => true,
                'status' => 'cancelled',
                'status_label' => 'لغو شده',
                'is_journey_completed' => true,
                'sms_sent' => $cancelSmsSent,
                'refund' => $refundInfo,
                'order' => $this->formatOrderForFrontend($order, $order->restaurant, $postOptions),
            ], 200);
        } catch (\Throwable $exception) {
            Log::error('Order delete refund failed: ' . $exception->getMessage(), [
                'order_id' => $order->id,
            ]);

            if ($manualRefundInfo) {
                $order->status = 'cancelled';
                $order->seen = 1;
                $order->save();
                app(OrderCounterPaymentService::class)->cancelRelatedTransactions($order);
                $order->refresh();
                $cancelSmsSent = $this->sendOrderCancellationSms(
                    $order,
                    (int) ($manualRefundInfo['refund_toman'] ?? 0),
                    true
                );

                $postOptions = post_options($order->restaurant_id);

                return response()->json([
                    'success' => true,
                    'message' => 'سفارش لغو شد و به تاریخچه منتقل شد. استرداد خودکار انجام نشد و باید مبلغ به صورت دستی به مشتری پرداخت شود.',
                    'cancelled' => true,
                    'status' => 'cancelled',
                    'status_label' => 'لغو شده',
                    'is_journey_completed' => true,
                    'sms_sent' => $cancelSmsSent,
                    'refund_manual_required' => $manualRefundInfo,
                    'order' => $this->formatOrderForFrontend($order, $order->restaurant, $postOptions),
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => $manualRefundInfo
                    ? $manualRefundInfo['message']
                    : ($exception->getMessage() ?: ___('Error deleting order')),
                'refund_manual_required' => $manualRefundInfo,
            ], 422);
        }
    }

    /**
     * Update order details and items
     *
     * @return JsonResponse
     */
    public function updateOrder(Request $request, Order $order)
    {
        $hasAccess = $order->restaurant->user_id == request()->user()->id
            || Post::where('id', $order->restaurant_id)->whereJsonContains('user_ids', request()->user()->id)->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        if ($order->status === 'cancelled') {
            return response()->json(['success' => false, 'message' => 'این سفارش لغو شده و امکان ویرایش آن وجود ندارد.'], 400);
        }

        if ($order->status === 'completed') {
            return response()->json(['success' => false, 'message' => ___('Cannot edit completed order')], 400);
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:on-table,takeaway,delivery'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'table_number' => ['required_if:type,on-table', 'nullable', 'integer', 'min:1'],
            'address' => ['required_if:type,delivery', 'nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.menu_id' => ['required_without:items.*.id', 'nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.extras' => ['nullable', 'array'],
            'items.*.extras.*' => ['integer'],
            'items.*.variants' => ['nullable', 'integer', 'min:1'],
            'items.*.variant_text' => ['nullable', 'string', 'max:500'],
            'items.*.variant_title' => ['nullable', 'string', 'max:500'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $manualRefundInfo = null;

        try {
            $order->load(['items.menu', 'items.itemExtras.extra', 'items.variant']);
            $restaurant = $order->restaurant;
            $postOptions = post_options($restaurant->id);

            /** @var OrderOnlinePaymentService $onlinePaymentService */
            $onlinePaymentService = app(OrderOnlinePaymentService::class);
            $wasOnlinePaid = $onlinePaymentService->isOnlinePaidOrder($order);
            $oldAmount = $wasOnlinePaid
                ? $onlinePaymentService->getPaidOrderAmount($order)
                : $this->calculateOrderPrice($order, $postOptions);

            $order->type = $request->get('type');
            $order->customer_name = $request->get('customer_name');
            $order->phone_number = $request->get('phone_number');
            $order->message = $request->get('message');

            if ($request->get('type') === 'on-table') {
                $order->table_number = $request->get('table_number');
                $order->address = null;
            } elseif ($request->get('type') === 'takeaway') {
                $order->table_number = null;
                $order->address = null;
            } elseif ($request->get('type') === 'delivery') {
                $order->address = $request->get('address');
                $order->table_number = null;
            }

            $order->save();

            if ($request->has('items')) {
                $this->syncOrderItems($order, $request->get('items'));
                $order->load('items');
                if ($order->items->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => ___('At least one valid menu item is required'),
                    ], 422);
                }
            }

            $order->load(['items.menu', 'items.itemExtras.extra', 'items.variant']);

            foreach ($order->items as $item) {
                $item->variant_title = $this->resolveOrderItemVariantTitle($item);
            }

            $newAmount = $this->calculateOrderPrice($order, $postOptions);
            if ($request->has('items')) {
                $payloadAmount = $this->sumStaffItemPayloadTotals(
                    $request->get('items', []),
                    $order->type,
                    $postOptions
                );
                if ($payloadAmount > $newAmount) {
                    $newAmount = $payloadAmount;
                }
            }
            $order->price = $newAmount;
            $paymentAdjustment = ['action' => 'none'];

            if ($wasOnlinePaid) {
                $previewAdjustment = $onlinePaymentService->previewAdjustment($order, $newAmount);
                if (($previewAdjustment['action'] ?? null) === 'refund') {
                    $manualRefundInfo = $this->buildManualRefundInfo(
                        $order,
                        (int) ($previewAdjustment['refund_toman'] ?? 0),
                        'edit',
                        [
                            'old_order_amount' => $previewAdjustment['old_order_amount'] ?? null,
                            'new_order_amount' => $previewAdjustment['new_order_amount'] ?? null,
                        ]
                    );
                }

                $paymentAdjustment = $onlinePaymentService->processEditAdjustment(
                    $order,
                    $oldAmount,
                    $newAmount,
                    $request->ip()
                );
                // persist the new total only after the refund/charge went through
                $order->save();
            } else {
                // Persist the recomputed total: payment confirmation validates tenders against
                // orders.price, so a stale value blocked/under-recorded counter payments after edits.
                $order->save();
                if ($this->resolveOrderPayVia($order) === 'pay_on_counter') {
                    app(OrderCounterPaymentService::class)->syncPendingTransactionAmount($order, $newAmount);
                }
                $this->syncRestaurantServiceFeeForCounterOrder($order, $newAmount, $request->ip());
            }

            $responseMessage = ___('Updated Successfully');
            if (($paymentAdjustment['action'] ?? '') === 'refund') {
                $responseMessage = sprintf(
                    'سفارش ویرایش شد. %s تومان  به مشتری بازگردانده شد.',
                    number_format($paymentAdjustment['refund_toman'] ?? 0)
                );
            } elseif (($paymentAdjustment['action'] ?? '') === 'manual_charge') {
                $responseMessage = sprintf(
                    'سفارش ویرایش شد. مبلغ %s تومان  را به صورت دستی از مشتری دریافت کنید.',
                    number_format($paymentAdjustment['charge_payable_toman'] ?? 0)
                );
            }

            return response()->json([
                'success' => true,
                'message' => $responseMessage,
                'order' => $this->formatOrderForFrontend($order, $restaurant, $postOptions),
                'payment_adjustment' => $paymentAdjustment,
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating order: ' . $e->getMessage());
            if ($manualRefundInfo) {
                return response()->json([
                    'success' => false,
                    'message' => $manualRefundInfo['message'],
                    'refund_manual_required' => $manualRefundInfo,
                ], 422);
            }

            return response()->json(['success' => false, 'message' => ___('Error updating order')], 500);
        }
    }

    /**
     * Staff manual order create from the orders panel (POS-style).
     */
    public function createOrder(Request $request, Post $restaurant)
    {
        $user = $request->user();
        $hasAccess = $restaurant->user_id == $user->id
            || (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:on-table,takeaway,delivery'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'table_id' => ['nullable', 'integer', 'min:1'],
            'table_number' => ['nullable', 'integer', 'min:1'],
            'address' => ['required_if:type,delivery', 'nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:1000'],
            'payment_mode' => ['nullable', 'in:on_table,paid'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.extras' => ['nullable', 'array'],
            'items.*.extras.*' => ['integer'],
            'items.*.variants' => ['nullable', 'integer', 'min:1'],
            'items.*.variant_text' => ['nullable', 'string', 'max:500'],
            'items.*.variant_title' => ['nullable', 'string', 'max:500'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $postOptions = post_options($restaurant->id);
        $allowSeating = !empty($postOptions->allow_seating_control);
        $paymentMode = $request->get('payment_mode', 'on_table');
        $markPaid = $paymentMode === 'paid';
        $phoneInput = $request->get('phone_number');
        $customerPhone = !empty($phoneInput)
            ? ($this->normalizeIranianMobile($phoneInput) ?: trim((string) $phoneInput))
            : null;

        if ($request->get('type') === 'on-table') {
            if ($allowSeating && !$request->filled('table_id')) {
                return response()->json([
                    'success' => false,
                    'message' => 'انتخاب میز الزامی است',
                    'errors' => ['table_id' => ['انتخاب میز الزامی است']],
                ], 422);
            }
            if (!$allowSeating && !$request->filled('table_number')) {
                return response()->json([
                    'success' => false,
                    'message' => 'شماره میز الزامی است',
                    'errors' => ['table_number' => ['شماره میز الزامی است']],
                ], 422);
            }
        }

        try {
            $order = DB::transaction(function () use ($request, $restaurant, $postOptions, $markPaid, $customerPhone, $allowSeating) {
                $order = new Order();
                $order->restaurant_id = $restaurant->id;
                $order->type = $request->get('type');
                $customerName = trim((string) $request->get('customer_name'));
                $order->customer_name = $customerName !== '' ? $customerName : 'بدون اطلاعات مشتری';
                $order->phone_number = $customerPhone;
                $order->message = $request->get('message') ?: null;
                $order->seen = 1;
                $order->created_at = Carbon::now();

                if ($order->type === 'on-table') {
                    $resolvedTable = null;
                    if ($allowSeating) {
                        $resolvedTable = SeatingController::resolveTableForRestaurant(
                            $restaurant,
                            $request->get('table_id'),
                            $request->get('table_number')
                        );
                        if (!$resolvedTable) {
                            throw new \RuntimeException('میز انتخاب‌شده معتبر نیست.');
                        }
                    }

                    $order->table_id = $resolvedTable?->id;
                    $legacyNumber = $resolvedTable?->legacyNumber();
                    if ($legacyNumber !== null) {
                        $order->table_number = $legacyNumber;
                    } elseif ($request->filled('table_number')) {
                        $order->table_number = (int) $request->get('table_number');
                    } else {
                        $order->table_number = $resolvedTable?->id;
                    }
                    $order->address = null;
                } elseif ($order->type === 'delivery') {
                    $order->address = $request->get('address');
                    $order->table_number = null;
                    $order->table_id = null;
                } else {
                    $order->table_number = null;
                    $order->table_id = null;
                    $order->address = null;
                }

                // Paid-at-create uses pending so confirmPayment can settle the counter txn.
                // Unpaid dine-in/takeaway stay on awaiting_payment until staff advances status.
                if ($markPaid || $order->type === 'delivery') {
                    $order->status = 'pending';
                } else {
                    $order->status = 'awaiting_payment';
                }
                $order->is_paid = 0;
                $order->save();

                $this->syncOrderItems($order, $request->get('items', []));
                $order->load(['items.menu', 'items.itemExtras.extra', 'items.variant']);

                if ($order->items->isEmpty()) {
                    throw new \RuntimeException(___('At least one valid menu item is required'));
                }

                $amount = $this->calculateOrderPrice($order, $postOptions);
                $payloadAmount = $this->sumStaffItemPayloadTotals(
                    $request->get('items', []),
                    $order->type,
                    $postOptions
                );
                if ($payloadAmount > $amount) {
                    $amount = $payloadAmount;
                }
                $order->price = $amount;
                $order->save();

                $feeRate = OrderServiceFeeResolver::rateForUser((int) $restaurant->user_id);
                $title = sprintf('پرداخت برای %s (شناسه سفارش‌ها: #%s)', $restaurant->title, $order->id);

                Transaction::create([
                    'product_name' => $title,
                    'product_id' => $order->id,
                    'product_main' => $order->id,
                    'user_id' => $restaurant->user_id,
                    'post_id' => $restaurant->id,
                    'base_amount' => $amount,
                    'amount' => $amount,
                    'totalAmount' => $amount,
                    'currency_code' => $postOptions->currency_code ?? null,
                    'transaction_method' => 'order',
                    'transaction_ip' => $request->ip(),
                    'transaction_description' => $title,
                    'order_ids' => json_encode([$order->id]),
                    'details' => [
                        'customer_name' => $order->customer_name,
                        'phone' => $order->phone_number,
                        'pay_via' => 'pay_on_counter',
                        'fee_rate' => $feeRate,
                        'order_amounts' => [$order->id => $amount],
                        'created_by_staff' => true,
                        'staff_user_id' => $request->user()->id,
                    ],
                    'status' => $amount <= 0
                        ? Transaction::STATUS_SUCCESS
                        : Transaction::STATUS_PENDING,
                ]);

                if ($amount > 0) {
                    $this->syncRestaurantServiceFeeForCounterOrder($order, (float) $amount, $request->ip());
                }

                if ($markPaid && $amount > 0) {
                    $paymentService = app(OrderCounterPaymentService::class);
                    $tenders = $paymentService->normalizeTenders(
                        is_array($request->input('tenders')) ? $request->input('tenders') : [],
                        OrderPaymentCalculator::gatewayPayableToman((float) $amount, $feeRate)
                    );
                    $paymentService->confirmPayment(
                        $order,
                        $tenders,
                        (int) $request->user()->id,
                        $this->openAccountCustomerFromRequest($request)
                    );
                }

                return $order->fresh(['items.menu', 'items.itemExtras.extra', 'items.variant', 'seatingTable']);
            });

            return response()->json([
                'success' => true,
                'message' => 'سفارش با موفقیت ثبت شد',
                'order' => $this->formatOrderForFrontend($order, $restaurant, $postOptions),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            Log::error('Error creating staff order: ' . $e->getMessage(), [
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
            ]);

            return response()->json(['success' => false, 'message' => 'خطا در ثبت سفارش'], 500);
        }
    }

    /**
     * Get flat menu list for order editing in dashboard
     *
     * @return JsonResponse
     */
    public function orderMenuItems(Post $restaurant)
    {
        $user = request()->user();
        $hasAccess = $restaurant->user_id == $user->id
            || (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        $postOptions = post_options($restaurant->id);
        $allowSeating = !empty($postOptions->allow_seating_control);

        return response()->json([
            'success' => true,
            'menus' => $this->getRestaurantMenuItemsForOrderEdit($restaurant),
            'delivery_charge' => (float) ($postOptions->restaurant_delivery_charge ?? 0),
            'allow_seating_control' => $allowSeating,
            'seating_tables' => $allowSeating ? $this->getSeatingTablesForOrderPanel($restaurant) : [],
        ]);
    }

    /**
     * Autocomplete past customers for manual / quick order create.
     */
    public function orderCustomerSuggest(Request $request, Post $restaurant): JsonResponse
    {
        $user = $request->user();
        $hasAccess = $restaurant->user_id == $user->id
            || (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        $q = trim((string) $request->get('q', ''));
        if (mb_strlen(to_english_digits($q)) < 2) {
            return response()->json(['success' => true, 'customers' => []]);
        }

        $customers = app(CustomerService::class)->suggestForOrder(
            (int) $restaurant->id,
            $q,
            min(15, max(1, (int) $request->get('limit', 8)))
        );

        return response()->json([
            'success' => true,
            'customers' => $customers,
        ]);
    }

    /**
     * Flat menu list for staff order create/edit.
     * Includes items hidden from customers so staff can still register them.
     */
    protected function getRestaurantMenuItemsForOrderEdit(Post $restaurant): array
    {
        return Menu::query()
            ->where(function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->orWhere('post_id', $restaurant->id);
            })
            ->with([
                'category.parentCategory',
                'extras' => function ($query) {
                    $query->where('active', 1)->orderBy('position');
                },
                'extraGroups' => function ($query) {
                    $query->where('active', 1)->orderBy('position');
                },
                'variantOptions' => function ($query) {
                    $query->where('active', 1)->orderBy('position');
                },
                'variants' => function ($query) {
                    $query->where('active', 1)->orderBy('position');
                },
            ])
            ->orderBy('position')
            ->get()
            ->map(function (Menu $menu) {
                if ($menu->variantOptions->where('active', true)->count() >= 2) {
                    $this->backfillAdditiveOptionPricesFromVariants($menu);
                    $menu->load(['variantOptions', 'variants']);
                }

                $variantOptions = $menu->variantOptions->map(function (MenuVariantOption $option) {
                    $options = $option->getOriginal('options');
                    if (is_string($options)) {
                        $options = json_decode($options, true) ?: [];
                    }
                    $options = (array) ($option->options ?? $options ?? []);

                    return [
                        'id' => $option->id,
                        'title' => $option->title,
                        'options' => $options,
                        'option_prices' => array_values((array) ($option->option_prices ?? [])),
                        'default_option_index' => (int) ($option->default_option_index ?? 0),
                        'position' => (int) ($option->position ?? 0),
                    ];
                })->values()->all();

                $category = $menu->category;
                $parentCategory = $category?->parentCategory;

                return [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'price' => (float) $menu->price,
                    'active' => (string) $menu->active === '1',
                    'position' => (int) ($menu->position ?? 0),
                    'category_id' => $category ? (int) $category->id : null,
                    'category_name' => $category?->name,
                    'category_position' => (int) ($category?->position ?? 0),
                    'parent_category_id' => $parentCategory ? (int) $parentCategory->id : ($category && !empty($category->parent) ? (int) $category->parent : null),
                    'parent_category_name' => $parentCategory?->name,
                    'parent_category_position' => (int) ($parentCategory?->position ?? 0),
                    'variant_pricing_mode' => $this->resolveVariantPricingMode($menu),
                    'variant_options' => $variantOptions,
                    'variants' => $menu->variants->map(fn (MenuVariant $variant) => [
                        'id' => $variant->id,
                        'price' => (float) $variant->price,
                        'options' => (array) ($variant->options ?? []),
                        'position' => (int) ($variant->position ?? 0),
                    ])->values()->all(),
                    'extra_groups' => $menu->extraGroups->map(fn ($group) => [
                        'id' => $group->id,
                        'title' => $group->title,
                    ])->values()->all(),
                    'extras' => $menu->extras->map(fn (MenuExtra $extra) => [
                        'id' => $extra->id,
                        'title' => $extra->title,
                        'price' => (float) $extra->price,
                        'extra_group_id' => $extra->extra_group_id ? (int) $extra->extra_group_id : null,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Active seating tables for staff order create (same labels as public menu picker).
     */
    protected function getSeatingTablesForOrderPanel(Post $restaurant): array
    {
        if (empty(post_options($restaurant->id)->allow_seating_control)) {
            return [];
        }

        $payload = app(SeatingController::class)->publicTables($restaurant)->getData(true);

        return array_map(static function (array $table) {
            // Staff may assign an occupied table intentionally.
            $table['selectable'] = true;
            return $table;
        }, $payload['tables'] ?? []);
    }

    /**
     * Prefer client unit prices when additive variants aren't stored as combo rows.
     */
    private function sumStaffItemPayloadTotals(array $itemsData, string $type, $postOptions): float
    {
        $total = 0.0;

        foreach ($itemsData as $itemData) {
            $unit = isset($itemData['unit_price']) ? (float) $itemData['unit_price'] : 0;
            $qty = max(1, (int) ($itemData['quantity'] ?? 1));
            if ($unit > 0) {
                $total += $unit * $qty;
            }
        }

        if ($total > 0 && $type === 'delivery') {
            $total += (float) ($postOptions->restaurant_delivery_charge ?? 0);
        }

        return $total;
    }

    /**
     * Sync order items from request payload
     */
    private function syncOrderItems(Order $order, array $itemsData): void
    {
        $keptIds = [];

        foreach ($itemsData as $itemData) {
            $quantity = max(1, (int) ($itemData['quantity'] ?? 1));

            if (!empty($itemData['id'])) {
                $orderItem = OrderItem::where('order_id', $order->id)->find($itemData['id']);
                if ($orderItem) {
                    $orderItem->quantity = $quantity;
                    if (isset($itemData['unit_price']) && is_numeric($itemData['unit_price'])) {
                        $orderItem->unit_price = (float) $itemData['unit_price'];
                    }
                    $orderItem->save();
                    $keptIds[] = $orderItem->id;
                }
                continue;
            }

            $menuId = (int) ($itemData['menu_id'] ?? 0);
            $menu = Menu::find($menuId);
            if (
                !$menu
                || (
                    (int) $menu->restaurant_id !== (int) $order->restaurant_id
                    && (int) $menu->post_id !== (int) $order->restaurant_id
                )
            ) {
                continue;
            }

            $variationId = is_numeric($itemData['variants'] ?? null) ? (int) $itemData['variants'] : 0;
            if ($variationId > 0) {
                $exists = MenuVariant::query()
                    ->where('menu_id', $menu->id)
                    ->where('id', $variationId)
                    ->whereIn('active', [true, 1, '1'])
                    ->exists();
                if (!$exists) {
                    $variationId = 0;
                }
            }

            $variantTitle = trim((string) ($itemData['variant_text'] ?? $itemData['variant_title'] ?? ''));

            $storedUnitPrice = null;
            if (isset($itemData['unit_price']) && is_numeric($itemData['unit_price'])) {
                $storedUnitPrice = (float) $itemData['unit_price'];
            }

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'item_id' => $menu->id,
                'quantity' => $quantity,
                'variation' => $variationId,
                'variant_title' => $variantTitle !== '' ? $variantTitle : null,
                'unit_price' => $storedUnitPrice,
            ]);
            $this->syncOrderItemExtras($orderItem, $itemData['extras'] ?? [], $menu->id);

            // If staff omitted unit_price, snapshot from live menu + extras after attach.
            if ($storedUnitPrice === null) {
                $orderItem->load(['menu', 'variant', 'itemExtras.extra']);
                $orderItem->unit_price = $orderItem->resolveUnitPrice();
                $orderItem->save();
            }

            $keptIds[] = $orderItem->id;
        }

        $removeQuery = OrderItem::where('order_id', $order->id);
        if (!empty($keptIds)) {
            $removeQuery->whereNotIn('id', $keptIds);
        }
        $removeQuery->each(function (OrderItem $item) {
            OrderItemExtra::where('order_item_id', $item->id)->delete();
            $item->delete();
        });
    }

    /**
     * Attach extras to an order item
     */
    private function syncOrderItemExtras(OrderItem $orderItem, array $extraIds, int $menuId): void
    {
        OrderItemExtra::where('order_item_id', $orderItem->id)->delete();

        foreach ($extraIds as $extraId) {
            $extra = MenuExtra::query()
                ->where('menu_id', $menuId)
                ->whereIn('active', [true, 1, '1'])
                ->find($extraId);

            if ($extra) {
                OrderItemExtra::create([
                    'order_item_id' => $orderItem->id,
                    'extra_id' => $extra->id,
                ]);
            }
        }
    }

    /**
     * Calculate order total price
     */
    private function calculateOrderPrice(Order $order, $postOptions): float
    {
        return app(\App\Services\OrderTotalService::class)->itemsTotal($order, $postOptions);
    }

    /**
     * Keep the restaurant service fee in sync for pay-at-counter orders.
     */
    private function syncRestaurantServiceFeeForCounterOrder(Order $order, float $orderAmount, ?string $ip = null): void
    {
        if ($this->resolveOrderPayVia($order) !== 'pay_on_counter') {
            return;
        }

        $restaurant = $order->restaurant ?: Post::find($order->restaurant_id);

        if (!$restaurant) {
            return;
        }

        $targetFee = $this->calculateOrderServiceFee($orderAmount, (int) $restaurant->user_id);

        DB::transaction(function () use ($order, $restaurant, $targetFee, $orderAmount, $ip) {
            $lockedRestaurant = Post::whereKey($restaurant->id)->lockForUpdate()->first();

            if (!$lockedRestaurant) {
                return;
            }

            $feeRate = OrderServiceFeeResolver::rateForUser((int) $lockedRestaurant->user_id);

            $currentFee = (float) abs(Transaction::where('transaction_type', self::SERVICE_FEE_TRANSACTION_TYPE)
                ->where('product_id', $order->id)
                ->where('status', Transaction::STATUS_SUCCESS)
                ->lockForUpdate()
                ->sum('amount'));

            $feeDelta = $targetFee - $currentFee;

            if (abs($feeDelta) < 1) {
                return;
            }

            $walletDelta = -$feeDelta;
            $transactionAmount = -$feeDelta;
            $adjustmentType = $currentFee <= 0
                ? 'initial_counter_order_fee'
                : ($feeDelta > 0 ? 'counter_order_fee_increase' : 'counter_order_fee_decrease');

            if ($targetFee <= 0) {
                $adjustmentType = 'counter_order_fee_reversal';
            }

            $lockedRestaurant->wallet = ((float) ($lockedRestaurant->wallet ?? 0)) + $walletDelta;
            $lockedRestaurant->save();

            $title = match ($adjustmentType) {
                'initial_counter_order_fee' => sprintf('کارمزد پرداخت در محل سفارش #%s', $order->id),
                'counter_order_fee_increase' => sprintf('افزایش کارمزد پرداخت در محل سفارش #%s', $order->id),
                'counter_order_fee_decrease' => sprintf('برگشت بخشی از کارمزد پرداخت در محل سفارش #%s', $order->id),
                'counter_order_fee_reversal' => sprintf('برگشت کامل کارمزد پرداخت در محل سفارش #%s', $order->id),
                default => sprintf('اصلاح کارمزد پرداخت در محل سفارش #%s', $order->id),
            };

            $payload = [
                'product_name' => $title,
                'product_id' => $order->id,
                'product_main' => $order->id,
                'user_id' => $lockedRestaurant->user_id,
                'post_id' => $lockedRestaurant->id,
                'transaction_type' => self::SERVICE_FEE_TRANSACTION_TYPE,
                'base_amount' => $transactionAmount,
                'amount' => $transactionAmount,
                'totalAmount' => $transactionAmount,
                'currency_code' => post_options($lockedRestaurant->id, 'currency_code'),
                'transaction_method' => 'service_fee',
                'transaction_ip' => $ip,
                'transaction_description' => $title,
                'order_ids' => json_encode([$order->id]),
                'details' => [
                    'pay_via' => 'pay_on_counter',
                    'fee_rate' => $feeRate,
                    'order_amount' => $orderAmount,
                    'previous_fee_toman' => $currentFee,
                    'new_fee_toman' => $targetFee,
                    'fee_delta_toman' => $feeDelta,
                    'wallet_delta_toman' => $walletDelta,
                    'adjustment_type' => $adjustmentType,
                    'reason' => 'callbell_service_fee',
                ],
                'status' => Transaction::STATUS_SUCCESS,
            ];

            $feeTransaction = Transaction::create($payload);

            app(SalesRepCommissionService::class)->syncCounterOrderFeeDelta(
                $lockedRestaurant,
                $order,
                (int) round($feeDelta),
                $feeTransaction->id
            );
        });
    }

    private function calculateOrderServiceFee(float $orderAmount, ?int $userId = null): float
    {
        $feeRate = OrderServiceFeeResolver::rateForUser($userId);

        return (float) OrderPaymentCalculator::serviceFeeToman($orderAmount, $feeRate);
    }

    private function resolveOrderPayVia(Order $order): ?string
    {
        $transactions = Transaction::where('transaction_method', 'order')
            ->where(function ($query) use ($order) {
                $query->whereJsonContains('order_ids', (int) $order->id)
                    ->orWhereJsonContains('order_ids', (string) $order->id)
                    ->orWhere('product_main', $order->id)
                    ->orWhere('product_id', $order->id);
            })
            ->latest('id')
            ->get();

        foreach ($transactions as $transaction) {
            $details = $transaction->details;

            if (is_object($details) && !empty($details->pay_via)) {
                return $details->pay_via;
            }

            if (is_array($details) && !empty($details['pay_via'])) {
                return $details['pay_via'];
            }
        }

        return null;
    }

    private function buildManualRefundInfo(Order $order, int $refundToman, string $context, array $extra = []): array
    {
        $refundToman = max(0, $refundToman);
        $formattedAmount = number_format($refundToman);

        return array_merge([
            'order_id' => $order->id,
            'customer_name' => $order->customer_name,
            'phone_number' => $order->phone_number,
            'refund_toman' => $refundToman,
            'context' => $context,
            'title' => 'استرداد خودکار انجام نشد',
            'message' => sprintf(
                'به دلیل اختلال موقت در سرویس استرداد وجه زرین‌پال، بازگشت وجه خودکار انجام نشد. لطفاً مبلغ %s تومان را به صورت دستی به مشتری پرداخت کنید و رسید آن را نزد خود نگه دارید.',
                $formattedAmount
            ),
        ], $extra);
    }

    private function sendOrderCancellationSms(Order $order, ?int $refundToman = null, bool $manualRefundRequired = false): bool
    {
        $restaurantName = optional($order->restaurant)->title ?: 'رستوران';
        $message = sprintf(
            "مشتری گرامی، سفارش #%s در %s لغو شد.",
            $order->id,
            $restaurantName
        );

        if ($refundToman && $refundToman > 0) {
            if ($manualRefundRequired) {
                $message .= sprintf(
                    "\nبه دلیل اختلال موقت در سرویس استرداد، مبلغ %s تومان توسط مجموعه پیگیری و به صورت دستی بازگردانده می‌شود.",
                    number_format($refundToman)
                );
            } else {
                $message .= sprintf(
                    "\nمبلغ %s تومان به حساب شما بازگردانده شد.",
                    number_format($refundToman)
                );
            }
        }

        return $this->sendSmsNotification($order->phone_number, $message, $order->restaurant);
    }

    /**
     * Heartbeat
     *
     * @return JsonResponse
     */
    public function heartbeat(Request $request)
    {
        // دریافت مجموعه‌های مالک و حسابدار
        $restaurantIds = Post::where(function ($query) use ($request) {
            $query->where('user_id', $request->user()->id)
                ->orWhereJsonContains('user_ids', $request->user()->id);
        })->pluck('id')->toArray();

        /* Check orders available */
        $orders = Order::query()
            ->whereIn('restaurant_id', $restaurantIds)
            ->where('seen', 0)
            ->whereNot('status', 'unpaid')
            ->count();

        if ($orders) {
            /* Mark as seen */
            Order::query()
                ->whereIn('restaurant_id', $restaurantIds)
                ->where('seen', 0)
                ->whereNot('status', 'unpaid')
                ->update(['seen' => 1]);
        }

        /* Notify staff about new waiter calls without deleting them */
        $calls = WaiterCall::query()
            ->with('restaurant')
            ->whereIn('restaurant_id', $restaurantIds)
            ->pending()
            ->where('seen', 0)
            ->orderByDesc('created_at')
            ->get();

        $notifications = [];
        foreach ($calls as $call) {
            $reasonLabel = WaiterCall::reasonLabel($call->reason);
            $notifications[] = '<small><i class="far fa-utensils"></i> ' . e($call->restaurant->title) . '</small>'
                . '<br><i class="fa fa-bell"></i> فراخوان گارسون — میز ' . e((string) $call->table_no)
                . '<br><span>' . e($reasonLabel) . '</span>';
        }

        if ($calls->isNotEmpty()) {
            WaiterCall::query()
                ->whereIn('id', $calls->pluck('id')->toArray())
                ->update(['seen' => 1]);
        }

        $result = array('success' => true, 'orders' => $orders, 'waiterCalls' => $notifications);
        return response()->json($result, 200);
    }

    /**
     * @return array
     */
    private function getPostTemplates(?Post $restaurant = null, ?User $user = null): array
    {
        $templates = [];
        $temPaths = array_filter(glob(base_path() . '/resources/views/post_templates/*'), 'is_dir');
        foreach ($temPaths as $temp) {
            $arr = explode('/', $temp);
            $tempname = end($arr);

            if (!$this->canUseRestaurantTemplate($tempname, $restaurant, $user)) {
                continue;
            }

            $filepath = public_path('assets/post_templates/' . $tempname . '/theme-info.txt');
            if (file_exists($filepath)) {
                $themefile = fopen($filepath, "r");

                $themeinfo = array();
                while (!feof($themefile)) {
                    $lineRead = fgets($themefile);
                    if (strpos($lineRead, ':') !== false) {
                        $line = explode(':', $lineRead);
                        $key = trim($line[0]);
                        $value = trim($line[1]);
                        $themeinfo[$key] = $value;
                    }
                }

                $templates[$tempname]['folder'] = $tempname;
                $templates[$tempname]['name'] = $themeinfo['Theme Name'];
                $previewPath = public_path('assets/post_templates/' . $tempname . '/preview.png');
                $templates[$tempname]['image'] = is_file($previewPath)
                    ? asset('assets/post_templates/' . $tempname . '/preview.png') . '?v=' . filemtime($previewPath)
                    : null;

                fclose($themefile);
            }
        }
        return $templates;
    }

    private function canUseRestaurantTemplate(string $template, ?Post $restaurant = null, ?User $user = null): bool
    {
        if (!in_array($template, self::PRIVATE_RESTAURANT_TEMPLATES, true)) {
            return true;
        }

        $allowedTemplates = $restaurant
            ? $this->allowedPrivateTemplates($restaurant)
            : $this->allowedPrivateTemplatesForUser($user);

        if (empty($allowedTemplates)) {
            return false;
        }

        return in_array($template, $allowedTemplates, true);
    }

    private function allowedPrivateTemplates(Post $restaurant): array
    {
        $allowed = array_merge(
            $this->normalizeTemplateList(PostOption::getPostOption($restaurant->id, self::PRIVATE_TEMPLATE_OPTION, [])),
            $this->allowedPrivateTemplatesForUser($restaurant->user)
        );

        // Keep the venue's already-configured private theme usable even if the
        // owner grant was wiped or the theme was newly marked private.
        $currentTemplate = PostOption::getPostOption($restaurant->id, 'restaurant_template');
        if (is_string($currentTemplate) && $currentTemplate !== '') {
            $allowed[] = $currentTemplate;
        }

        return array_values(array_intersect(
            array_unique($allowed),
            self::PRIVATE_RESTAURANT_TEMPLATES
        ));
    }

    private function allowedPrivateTemplatesForUser(?User $user): array
    {
        if (!$user) {
            return [];
        }

        return array_values(array_intersect(
            $this->normalizeTemplateList(UserOption::getUserOption($user->id, self::PRIVATE_TEMPLATE_OPTION, [])),
            self::PRIVATE_RESTAURANT_TEMPLATES
        ));
    }

    private function normalizeTemplateList($value): array
    {
        if (is_string($value)) {
            $value = trim($value);

            if ($value === '') {
                return [];
            }

            if (Str::isJson($value)) {
                $decoded = json_decode($value, true);
                return $this->normalizeTemplateList($decoded);
            }

            return array_values(array_filter(array_map('trim', explode(',', $value))));
        }

        if (is_object($value)) {
            $value = (array) $value;
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(static function ($template) {
            return is_scalar($template) ? trim((string) $template) : null;
        }, $value)));
    }

    private function resolveRestaurantTemplate($template, Post $restaurant, bool $enforceAcl = true): string
    {
        $template = is_string($template) && $template !== ''
            ? $template
            : self::DEFAULT_RESTAURANT_TEMPLATE;

        // Customer-facing menus must render the saved theme; ACL only gates
        // picking private themes in create/edit UI.
        if ($enforceAcl && !$this->canUseRestaurantTemplate($template, $restaurant)) {
            return self::DEFAULT_RESTAURANT_TEMPLATE;
        }

        $viewNameBase = 'post_templates.' . $template;
        if (view()->exists($viewNameBase . '.index-vue') || view()->exists($viewNameBase . '.index')) {
            return $template;
        }

        return self::DEFAULT_RESTAURANT_TEMPLATE;
    }

    /**
     * Display the specified resource.
     *
     * @param string $slug
     */
    public function publicView(Request $request, $slug = null)
    {
        $slug = $slug ?? $request->route('slug');

        if (blank($slug)) {
            abort(404);
        }

        // Numeric slugs are valid; only fall back to IDs for legacy URLs.
        $post = Post::where('slug', $slug)->first();
        if (!$post && is_numeric($slug)) {
            $post = Post::where('id', $slug)->first();
        }

        if ($post && $post->user->status == 1) {

            /* check user's plan is enabled */
            $plan = $post->user->plan();
            if ($plan->status) {

                // check for url
                if (request()->has('qr-id')) {
                    $qr_id = quick_xor_decrypt(request()->get('qr-id'), 'quick-qr');
                    if ($slug == $qr_id) {

                        if ($plan->settings->scan_limit != "999") {

                            $total = PostView::where('date', '>=', Carbon::now()->startOfMonth())
                                ->where('post_id', $post->id)
                                ->count();

                            if ($total >= $plan->settings->scan_limit) {
                                quick_alert_error(___("Scan Limit Exceed"));
                                return redirect()->route('home');
                            }
                        }

                        PostView::create([
                            'post_id' => $post->id,
                            'ip' => request()->ip(),
                            'date' => date('Y-m-d H:i:s')
                        ]);

                        // Keep seating QR context (do not re-append qr-id or this loops).
                        $query = array_filter([
                            'table_id' => request('table_id'),
                            'table' => request('table'),
                        ], static fn ($value) => $value !== null && $value !== '');

                        return redirect()->to(
                            route('publicView', $post->slug)
                            . ($query ? ('?' . http_build_query($query)) : '')
                        );
                    }
                }

                $postOptions = post_options($post->id);
                $postOptions->restaurant_template = $this->resolveRestaurantTemplate(
                    $postOptions->restaurant_template ?? null,
                    $post,
                    false
                );

                $theme = $postOptions->restaurant_template;

                if ($theme == 'flipbook') {
                    return view('post_templates.' . $theme . '.index', compact(
                        'post',
                        'theme',
                        'postOptions',
                        'plan',
                    ));
                } else {

                    $menu_languages = $default_menu_language = [];
                    if (@$postOptions->menu_languages && @$postOptions->default_language) {
                        $menu_languages = Language::query()
                            ->whereIn('code', @$postOptions->menu_languages)
                            ->get();
                        if (!empty($menu_languages)) {
                            if (!empty($_COOKIE['Quick_user_lang_code'])) {
                                /* Get default language by cookie if user changed it */
                                $default_menu_language = $menu_languages
                                    ->where('code', $_COOKIE['Quick_user_lang_code'])
                                    ->first();
                            }
                            if (empty($default_menu_language)) {
                                /* Get default language */
                                $default_menu_language = $menu_languages
                                    ->where('code', @$postOptions->default_language)
                                    ->first();
                            }

                            /* Change language of main site */
                            App::setLocale($default_menu_language->code);
                            Session::forget('locale');
                            Session::put('locale', $default_menu_language->code);
                        }
                    }

                    $allow_order = $allow_on_table = $allow_takeaway = $allow_delivery = $allow_payment = 0;

                    if ($plan->settings->allow_ordering) {
                        $allow_on_table = @$postOptions->restaurant_on_table_order;
                        $allow_takeaway = @$postOptions->restaurant_takeaway_order;
                        $allow_delivery = @$postOptions->restaurant_delivery_order;

                        $allow_payment = config('settings.admin_allow_online_payment') ? @$postOptions->restaurant_online_payment : 0;

                        $allow_order = $allow_on_table || $allow_takeaway || $allow_delivery;
                    }

                    $allergies = config('settings.admin_allergies')
                        ? Allergy::where('active', '1')->get()
                        : collect();

                    /* Get all menus with extra items */
                    $total_menus = [];
                    $menus = Menu::with([
                        'variantOptions' => function ($q) {
                            $q->where('active', 1);
                        },
                        'variants' => function ($q) {
                            $q->where('active', 1);
                        },
                        'extras' => function ($q) {
                            $q->where('active', 1);
                        },
                        'extraGroups' => function ($q) {
                            $q->where('active', 1);
                        },
                    ])
                        ->where('restaurant_id', $post->id)
                        ->where('active', '1')
                        ->orderBy('position')
                        ->get();

                    foreach ($menus as $menu) {
                        if ($menu->variantOptions->where('active', true)->count() >= 2) {
                            $this->backfillAdditiveOptionPricesFromVariants($menu);
                            $menu->load(['variantOptions', 'variants', 'extras', 'extraGroups']);
                        }
                        $total_menus[$menu->id] = $menu;
                    }

                    /* Update currency */
                    config(['settings.currency_sign' => @$postOptions->currency_sign]);
                    config(['settings.currency_pos' => @$postOptions->currency_pos]);
                    config(['settings.currency_code' => @$postOptions->currency_code]);

                    $viewNameBase = 'post_templates.' . $theme;
                    $vueView = $viewNameBase . '.index-vue';
                    $bladeView = $viewNameBase . '.index';

                    $viewToRender = view()->exists($vueView) ? $vueView : $bladeView;
                    $paletteEditor = $request->boolean('palette_editor')
                        && in_array($theme, ['modern-theme', 'private-qahvechi'], true)
                        && $this->userCanAccessRestaurant($post, 'restaurants.edit', 'restaurants.manage');

                    return view($viewToRender, compact(
                        'post',
                        'theme',
                        'postOptions',
                        'plan',
                        'menu_languages',
                        'default_menu_language',
                        'allow_order',
                        'allow_on_table',
                        'allow_takeaway',
                        'allow_delivery',
                        'allow_payment',
                        'allergies',
                        'total_menus',
                        'paletteEditor'
                    ));
                }
            }
        }

        return abort(404);
    }

    /**
     * Call The Waiter
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function callTheWaiter(Request $request, Post $restaurant)
    {
        $validator = Validator::make($request->all(), [
            'table' => ['required_without:table_id'],
            'table_id' => ['nullable', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'in:' . implode(',', WaiterCall::reasonKeys())],
            'note' => ['nullable', 'string', 'max:500'],
            'source' => ['nullable', 'string', 'max:30'],
        ]);
        if ($validator->fails()) {
            $errors = $validator->errors()->all();
            return response()->json([
                'success' => false,
                'message' => implode('<br>', $errors),
            ]);
        }

        $resolvedTable = SeatingController::resolveTableForRestaurant(
            $restaurant,
            $request->get('table_id'),
            $request->get('table')
        );

        if (!empty(post_options($restaurant->id)->allow_seating_control)
            && ($request->filled('table_id') || $request->filled('table'))
            && !$resolvedTable
            && RestaurantTable::forRestaurant($restaurant->id)->active()->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'میز انتخاب‌شده معتبر نیست.',
            ]);
        }

        $tableNo = $resolvedTable?->legacyNumber();
        if ($tableNo === null) {
            $rawTable = $request->get('table');
            $tableNo = is_numeric($rawTable) ? (int) $rawTable : ($resolvedTable?->id ?? 0);
        }

        if ($tableNo < 1 && !$resolvedTable) {
            return response()->json([
                'success' => false,
                'message' => 'شماره میز الزامی است.',
            ]);
        }

        $reason = $request->get('reason');
        $call = WaiterCall::create([
            'restaurant_id' => $restaurant->id,
            'table_no' => $tableNo ?: ($resolvedTable?->id ?? 0),
            'table_id' => $resolvedTable?->id,
            'reason' => $reason,
            'note' => trim((string) $request->get('note', '')) ?: null,
            'source' => $request->get('source') ?: 'menu',
            'status' => WaiterCall::STATUS_PENDING,
            'seen' => 0,
            'created_at' => now(),
        ]);

        $this->notifyRestaurantUsersWaiterCall($restaurant, $call);

        return response()->json([
            'success' => true,
            'message' => 'با موفقیت ثبت شد. گارسون به زودی سر میز شما می‌آید.',
            'call' => $this->formatWaiterCallForFrontend($call, $restaurant),
        ]);
    }

    public function pendingWaiterCalls(Request $request)
    {
        $user = $request->user();
        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
        $restaurantIds = array_values(array_unique(array_merge($ownerRestaurantIds, $accountantRestaurantIds)));

        if (empty($restaurantIds)) {
            return response()->json([
                'success' => true,
                'allow_call_waiter' => false,
                'waiter_calls' => [],
            ]);
        }

        $restaurants = Post::whereIn('id', $restaurantIds)->get()->keyBy('id');
        $calls = collect();
        $allowCallWaiter = false;

        foreach ($restaurantIds as $restaurantId) {
            $postOptions = post_options($restaurantId);
            if (empty($postOptions->allow_call_waiter)) {
                continue;
            }

            $allowCallWaiter = true;
            $restaurant = $restaurants->get($restaurantId);
            if (!$restaurant) {
                continue;
            }

            $calls = $calls->merge($this->getPendingWaiterCallsForRestaurant($restaurant));
        }

        $calls = $calls
            ->sort(function (WaiterCall $a, WaiterCall $b) {
                $aTime = $a->created_at?->timestamp ?? 0;
                $bTime = $b->created_at?->timestamp ?? 0;
                if ($aTime !== $bTime) {
                    return $bTime <=> $aTime;
                }

                return $b->id <=> $a->id;
            })
            ->values();

        return response()->json([
            'success' => true,
            'allow_call_waiter' => $allowCallWaiter,
            'waiter_calls' => $calls
                ->map(fn (WaiterCall $call) => $this->formatWaiterCallForFrontend($call, $restaurants->get($call->restaurant_id)))
                ->values()
                ->all(),
        ]);
    }

    public function pendingOrderAlerts(Request $request)
    {
        $user = $request->user();
        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
        $restaurantIds = array_values(array_unique(array_merge($ownerRestaurantIds, $accountantRestaurantIds)));

        if (empty($restaurantIds)) {
            return response()->json([
                'success' => true,
                'orders' => [],
            ]);
        }

        $restaurants = Post::whereIn('id', $restaurantIds)->get()->keyBy('id');
        $orders = collect();

        foreach ($restaurants as $restaurant) {
            $postOptions = post_options($restaurant->id);
            $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();

            $query = Order::query()
                ->with(['items.menu', 'items.itemExtras.extra', 'items.variant'])
                ->where('restaurant_id', $restaurant->id)
                ->whereNot('status', 'unpaid');

            if (!empty($completedStatuses)) {
                $query->whereNotIn('status', $completedStatuses);
            } else {
                $query->whereNotIn('status', ['completed', 'cancelled']);
            }

            $orders = $orders->merge(
                $query
                    ->orderByDesc('created_at')
                    ->limit(50)
                    ->get()
                    ->map(fn (Order $order) => $this->formatOrderForFrontend($order, $restaurant, $postOptions))
            );
        }

        return response()->json([
            'success' => true,
            'orders' => $orders
                ->sortByDesc('created_at')
                ->values()
                ->take(100)
                ->all(),
        ]);
    }

    public function resolveWaiterCall(Request $request, WaiterCall $waiterCall)
    {
        $restaurant = $waiterCall->restaurant;
        if (!$restaurant) {
            return response()->json(['success' => false, 'message' => 'رستوران یافت نشد.'], 404);
        }

        $hasAccess = $restaurant->user_id == $request->user()->id
            || Post::where('id', $restaurant->id)
                ->whereJsonContains('user_ids', $request->user()->id)
                ->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => 'دسترسی غیرمجاز.'], 403);
        }

        if (!$waiterCall->isPending()) {
            return response()->json([
                'success' => true,
                'message' => 'این فراخوان قبلاً پیگیری شده است.',
                'call' => $this->formatWaiterCallForFrontend($waiterCall),
            ]);
        }

        $waiterCall->update([
            'status' => WaiterCall::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'فراخوان میز ' . $waiterCall->table_no . ' پیگیری شد.',
            'call' => $this->formatWaiterCallForFrontend($waiterCall->fresh()),
        ]);
    }

    protected function getPendingWaiterCallsForRestaurant(Post $restaurant)
    {
        return WaiterCall::query()
            ->where('restaurant_id', $restaurant->id)
            ->pending()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    private function alertSoundUploadRule(): \Closure
    {
        return function (string $attribute, $value, \Closure $fail): void {
            if (!$value || !method_exists($value, 'getClientOriginalExtension')) {
                return;
            }

            $extension = strtolower((string) $value->getClientOriginalExtension());
            if (!in_array($extension, AlertSoundCatalog::EXTENSIONS, true)) {
                $fail('فقط فایل‌های mp3، wav، ogg یا m4a مجاز هستند.');
            }
        };
    }

    private function assertCustomAlertSoundHasFile($validator, Request $request, Post $restaurant, string $kind): void
    {
        $option = $kind === AlertSoundCatalog::KIND_COUNTER
            ? AlertSoundCatalog::COUNTER_OPTION
            : AlertSoundCatalog::ORDER_OPTION;
        if (AlertSoundCatalog::normalize($request->get($option)) !== AlertSoundCatalog::CUSTOM) {
            return;
        }

        $uploadKey = $kind === AlertSoundCatalog::KIND_COUNTER
            ? 'alert_sound_counter_upload'
            : 'alert_sound_order_upload';
        if ($request->hasFile($uploadKey)) {
            return;
        }

        $existing = post_options($restaurant->id, AlertSoundCatalog::fileOption($kind));
        $clearKey = $kind === AlertSoundCatalog::KIND_COUNTER
            ? 'clear_alert_sound_counter'
            : 'clear_alert_sound_order';
        if (AlertSoundCatalog::isStoredFilename(is_string($existing) ? $existing : null) && !$request->boolean($clearKey)) {
            return;
        }

        $validator->errors()->add($option, 'برای صدای شخصی یک فایل کوتاه آپلود کنید.');
    }

    private function saveRestaurantAlertSounds(Request $request, Post $restaurant): void
    {
        foreach ([AlertSoundCatalog::KIND_ORDER, AlertSoundCatalog::KIND_COUNTER] as $kind) {
            $option = $kind === AlertSoundCatalog::KIND_COUNTER
                ? AlertSoundCatalog::COUNTER_OPTION
                : AlertSoundCatalog::ORDER_OPTION;
            if (!$request->exists($option)) {
                continue;
            }

            $key = AlertSoundCatalog::normalize($request->get($option));
            $fileOption = AlertSoundCatalog::fileOption($kind);
            $nameOption = AlertSoundCatalog::nameOption($kind);
            $uploadKey = $kind === AlertSoundCatalog::KIND_COUNTER
                ? 'alert_sound_counter_upload'
                : 'alert_sound_order_upload';
            $clearKey = $kind === AlertSoundCatalog::KIND_COUNTER
                ? 'clear_alert_sound_counter'
                : 'clear_alert_sound_order';
            $existing = post_options($restaurant->id, $fileOption);
            $existing = is_string($existing) ? $existing : null;

            if ($request->hasFile($uploadKey) && $key === AlertSoundCatalog::CUSTOM) {
                $stored = AlertSoundCatalog::storeUpload($request->file($uploadKey), $existing);
                $label = trim((string) $request->file($uploadKey)->getClientOriginalName());
                $label = $label !== '' ? mb_substr($label, 0, 80) : 'صدای شخصی';
                PostOption::updatePostOption($restaurant->id, $fileOption, $stored);
                PostOption::updatePostOption($restaurant->id, $nameOption, $label);
            } elseif ($request->boolean($clearKey) && $key !== AlertSoundCatalog::CUSTOM) {
                AlertSoundCatalog::deleteStoredFile($existing);
                PostOption::updatePostOption($restaurant->id, $fileOption, '');
                PostOption::updatePostOption($restaurant->id, $nameOption, '');
            }

            PostOption::updatePostOption($restaurant->id, $option, $key);
        }
    }

    protected function formatWaiterCallForFrontend(WaiterCall $call, ?Post $restaurant = null): array
    {
        $createdAt = $call->created_at ? Carbon::parse($call->created_at) : null;
        $restaurant = $restaurant ?: Post::find($call->restaurant_id);
        $tableLabel = $call->table_no;
        if ($call->table_id) {
            $seatingTable = $call->relationLoaded('seatingTable')
                ? $call->seatingTable
                : RestaurantTable::find($call->table_id);
            if ($seatingTable) {
                $tableLabel = $seatingTable->displayLabel();
            }
        }

        return [
            'id' => $call->id,
            'restaurant_id' => $call->restaurant_id,
            'restaurant_title' => $restaurant?->title ?? '',
            'table_no' => $call->table_no,
            'table_id' => $call->table_id,
            'table_label' => $tableLabel,
            'reason' => $call->reason,
            'reason_label' => WaiterCall::reasonLabel($call->reason),
            'reason_description' => WaiterCall::reasonDescription($call->reason),
            'note' => $call->note,
            'source' => $call->source,
            'status' => $call->status ?? WaiterCall::STATUS_PENDING,
            'created_at' => $createdAt?->toIso8601String(),
            'created_at_formatted' => $createdAt
                ? Jalalian::fromCarbon($createdAt)->format('H:i - d M')
                : '',
            'alert_sound' => ($counterSound = AlertSoundCatalog::selectionForRestaurant((int) $call->restaurant_id, AlertSoundCatalog::KIND_COUNTER))['key'],
            'alert_sound_url' => $counterSound['url'],
            'routes' => [
                'resolve' => route('venues.resolveWaiterCall', $call->id),
            ],
        ];
    }

    private function notifyRestaurantUsersWaiterCall(Post $restaurant, WaiterCall $call): void
    {
        $userIds = $this->restaurantAlertUserIds($restaurant);
        $counterSound = AlertSoundCatalog::selectionForRestaurant((int) $restaurant->id, AlertSoundCatalog::KIND_COUNTER);
        $title = 'فراخوان گارسون · ' . $restaurant->title;
        $body = 'میز ' . $call->table_no . ' · ' . WaiterCall::reasonLabel($call->reason);
        $payload = [
            'url' => route('venues.orders', ['restaurant' => $restaurant->id], true),
            'type' => 'waiter_call',
            'restaurant_id' => (string) $restaurant->id,
            'restaurant_name' => (string) $restaurant->title,
            'waiter_call_id' => (string) $call->id,
            'table_no' => (string) $call->table_no,
            'sender_name' => (string) $restaurant->title,
            'alert_sound' => $counterSound['key'],
            'alert_sound_url' => $counterSound['url'],
        ];

        try {
            app(MobileAlertRealtimeService::class)->publish(
                $userIds,
                'waiter_call',
                $title,
                $body,
                $payload
            );
        } catch (Throwable $exception) {
            Log::warning('Realtime waiter call notification failed', [
                'restaurant_id' => $restaurant->id,
                'waiter_call_id' => $call->id,
                'error' => $exception->getMessage(),
            ]);
        }

        try {
            app(FcmPushService::class)->sendToUsers($userIds, $title, $body, $payload);
        } catch (Throwable $exception) {
            Log::warning('FCM waiter call notification failed', [
                'restaurant_id' => $restaurant->id,
                'waiter_call_id' => $call->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Send Order
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function sendOrder(Request $request, Post $restaurant)
    {

        $orderingType = $request->get('ordering-type');

        $postOptions = post_options($restaurant->id);

        if ($orderingType === 'delivery' && empty($postOptions->restaurant_delivery_order)) {
            return response()->json([
                'success' => false,
                'message' => 'سفارش ارسال به منزل برای این مجموعه فعال نیست.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'items' => ['required'],
            'name' => ['required', 'string', 'max:255'],
            'ordering-type' => ['required', 'in:on-table,takeaway,delivery'],
            'table' => ['nullable'],
            'table_id' => ['nullable', 'integer', 'min:1'],
            'phone-number' => ['required', 'regex:/^(?:\+?98|0098|0)?9\d{9}$/'],
            'address' => ['required_if:ordering-type,delivery', 'nullable', 'string', 'max:500'],
            'delivery_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'pay_via' => ['required'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'points_to_redeem' => ['nullable', 'integer', 'min:0'],
            'referral_code' => ['nullable', 'string', 'max:16'],
            'birth_month' => ['nullable', 'integer', 'between:1,12'],
            'birth_day' => ['nullable', 'integer', 'between:1,31'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $errors[] = $error;
            }
            $result = ['success' => false, 'message' => implode('<br>', $errors)];
            return response()->json($result);
        }

        $birthMonth = $request->filled('birth_month') ? (int) $request->get('birth_month') : null;
        $birthDay = $request->filled('birth_day') ? (int) $request->get('birth_day') : null;
        $customerBirthday = null;
        if ($birthMonth || $birthDay) {
            $customerBirthday = app(CustomerService::class)->birthdayFromMonthDay($birthMonth, $birthDay);
            if (!$customerBirthday) {
                return response()->json([
                    'success' => false,
                    'message' => 'روز یا ماه تولد شمسی نامعتبر است.',
                ]);
            }
        }

        if ($orderingType === 'on-table' && !$request->filled('table') && !$request->filled('table_id')) {
            return response()->json([
                'success' => false,
                'message' => 'شماره میز الزامی است.',
            ]);
        }

        $payVia = $request->get('pay_via');
        $customerPhoneInput = $request->get('phone-number');
        $customerPhone = !empty($customerPhoneInput)
            ? $this->normalizeIranianMobile($customerPhoneInput)
            : null;

        if (empty($customerPhone)) {
            return response()->json([
                'success' => false,
                'message' => ___('Invalid phone number.'),
            ]);
        }

        // شماره همراه باید با OTP یا توکن دستگاه تایید شده باشد
        $phoneTrust = app(GuestPhoneTrustService::class);
        if (!$phoneTrust->isVerifiedFor($customerPhone, $request)) {
            return response()->json([
                'success' => false,
                'message' => 'لطفاً ابتدا شماره همراه خود را تایید کنید.',
                'require_otp' => true
            ], 422);
        }

        $resolvedTable = null;
        if ($orderingType === 'on-table') {
            $resolvedTable = SeatingController::resolveTableForRestaurant(
                $restaurant,
                $request->get('table_id'),
                $request->get('table')
            );

            if (!empty(post_options($restaurant->id)->allow_seating_control)
                && $request->filled('table_id')
                && !$resolvedTable
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'میز انتخاب‌شده معتبر نیست.',
                ]);
            }

            if ($resolvedTable
                && !empty(post_options($restaurant->id)->allow_seating_control)
                && $resolvedTable->tracksOccupancy()
            ) {
                $mode = $resolvedTable->resolveOccupancyMode();
                $capacity = max(1, (int) $resolvedTable->capacity);
                $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();
                $openOrdersQuery = Order::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('type', 'on-table')
                    ->whereNot('status', 'unpaid')
                    ->where(function ($q) use ($resolvedTable) {
                        $q->where('table_id', $resolvedTable->id);
                        $legacy = $resolvedTable->legacyNumber();
                        if ($legacy !== null) {
                            $q->orWhere('table_number', $legacy);
                        }
                    });
                if (!empty($completedStatuses)) {
                    $openOrdersQuery->whereNotIn('status', $completedStatuses);
                }

                $openCount = (int) $openOrdersQuery->count();
                $manualBlocked = in_array($resolvedTable->manual_status, [
                    RestaurantTable::STATUS_RESERVED,
                    RestaurantTable::STATUS_BLOCKED,
                ], true);
                $manualFull = $resolvedTable->manual_status === RestaurantTable::STATUS_OCCUPIED;

                $isFull = $mode === RestaurantTable::MODE_SHARED
                    ? ($openCount >= $capacity || $manualFull || $manualBlocked)
                    : ($openCount > 0 || $manualFull || $manualBlocked);

                if ($isFull) {
                    return response()->json([
                        'success' => false,
                        'message' => $mode === RestaurantTable::MODE_SHARED
                            ? 'ظرفیت این میز پر شده است. لطفاً میز دیگری انتخاب کنید.'
                            : 'این میز الان اشغال است. لطفاً میز دیگری انتخاب کنید.',
                    ]);
                }
            }
        }

        $items = json_decode($request->get('items'));
        if (!is_array($items) || !app(OrderSplitService::class)->itemsBelongToRestaurant($restaurant, $items)) {
            return response()->json([
                'success' => false,
                'message' => 'سبد خرید شامل آیتمی از مجموعه دیگری است. لطفاً سبد را بررسی کنید.',
            ], 422);
        }

        $phoneTrust->clearSessionVerified($customerPhone);
        $phoneTrust->touch($request);
        $request->merge(['phone-number' => $customerPhone]);

        $orderBuckets = app(OrderSplitService::class)->resolveOrderBuckets($restaurant, $items);
        $totalAmount = 0;
        $orders = [];
        $orderAmounts = [];
        $transactions = [];
        $result = ['success' => false, 'message' => 'خطا در ثبت سفارش', 'whatsapp_url' => ''];
        Log::info('Order buckets:', array_map(fn ($b) => [
            'category_id' => $b['category_id'],
            'item_count' => count($b['items']),
        ], $orderBuckets));
        foreach ($orderBuckets as $bucket) {
            $categoryId = $bucket['category_id'];
            Log::info('Processing order bucket', ['category_id' => $categoryId]);
            try {
                $order = new Order();
                $order->restaurant_id = $restaurant->id;
                $order->type = $request->get('ordering-type');
                $order->customer_name = $request->get('name');
                $order->phone_number = $customerPhone;

                $customer_details = $request->get('name') . "\n";

                $icon_menu_item = "▪️";
                $icon_menu_extra = "▫️";
                $icon_phone = "☎️";
                $icon_hash = "#️⃣";
                $icon_address = "📌";
                $icon_message = "📝";

                $order_type = '';
                $amount = $delivery_charge = 0;

                if ($request->get('ordering-type') == 'on-table') {
                    /* on table */
                    $order->table_id = $resolvedTable?->id;
                    $legacyNumber = $resolvedTable?->legacyNumber();
                    if ($legacyNumber !== null) {
                        $order->table_number = $legacyNumber;
                    } elseif (is_numeric($request->get('table'))) {
                        $order->table_number = (int) $request->get('table');
                    } else {
                        $order->table_number = $resolvedTable?->id;
                    }

                    $tableLabel = $resolvedTable?->displayLabel() ?? $request->get('table');
                    $customer_details .= $icon_hash . ' ' . $tableLabel;
                    $order_type = ___('On table');
                } else if ($request->get('ordering-type') == 'takeaway') {
                    /* takeaway */
                    $customer_details .= $icon_phone . ' ' . $customerPhone;
                    $order_type = ___('Takeaway');
                } else if ($request->get('ordering-type') == 'delivery') {
                    /* delivery */
                    $order->address = $request->get('address');
                    if ($request->filled('delivery_lat') && $request->filled('delivery_lng')) {
                        $order->delivery_lat = (float) $request->get('delivery_lat');
                        $order->delivery_lng = (float) $request->get('delivery_lng');
                    }
                    $customer_details .= $icon_phone . ' ' . $customerPhone . "\n";
                    $customer_details .= $icon_address . ' ' . $request->get('address');
                    $order_type = ___('Delivery');
                    $delivery_charge = post_options($restaurant->id, 'restaurant_delivery_charge', 0);
                }

                if ($request->get('ordering-type') == 'on-table' && !empty($customerPhone)) {
                    $customer_details .= "\n" . $icon_phone . ' ' . $customerPhone;
                }

                if (!empty($request->get('message'))) {
                    $customer_details .= "\n" . $icon_message . ' ' . $request->get('message') . "\n";
                }

                $order->message = $request->get('message');
                $order->created_at = Carbon::now();

                if ($payVia === 'pay_online') {
                    $order->status = 'unpaid';
                } elseif ($request->get('ordering-type') === 'delivery') {
                    $order->status = 'pending';
                } elseif (in_array($request->get('ordering-type'), ['on-table', 'takeaway'], true)) {
                    $order->status = 'awaiting_payment';
                }

                $order->save();
                $orders[] = $order;
                $order_msg = $order_whatsapp_detail = '';

                // فیلتر آیتم‌ها برای پیشخوان (دسته اصلی) جاری — زیردسته‌ها هم roll-up می‌شوند
                $categoryItems = $bucket['items'];

                foreach ($categoryItems as $item) {
                    $item_id = $item->id;
                    $quantity = $item->quantity;
                    $variants = $item->variants ?? null;
                    $variantTitleSnapshot = trim((string) ($item->variant_text ?? $item->variant_title ?? ''));

                    $menu = Menu::find($item_id);

                    if ($menu) {
                        $variationId = is_numeric($variants) ? (int) $variants : 0;
                        $variant_title_parts = [];

                        if ($variationId > 0) {
                            $menu_variant = MenuVariant::query()
                                ->where('menu_id', $item_id)
                                ->find($variationId);

                            if ($menu_variant) {
                                $menu->price = $menu->resolveVariantUnitPrice($menu_variant);

                                foreach ((array) $menu_variant->options as $option_id => $option_key) {
                                    $menu_variant_option = MenuVariantOption::find($option_id);
                                    if (!$menu_variant_option) {
                                        continue;
                                    }

                                    $options = $menu_variant_option->getOriginal('options');
                                    if (is_string($options)) {
                                        $options = json_decode($options, true) ?: [];
                                    }
                                    $options = (array) $options;
                                    if (isset($options[$option_key]) && $options[$option_key] !== '') {
                                        $variant_title_parts[] = $options[$option_key];
                                    }
                                }
                            } else {
                                $variationId = 0;
                            }
                        }

                        $resolvedVariantTitle = $variantTitleSnapshot !== ''
                            ? $variantTitleSnapshot
                            : implode('، ', $variant_title_parts);

                        // Cart unit price already includes selected variants + extras.
                        $cartUnitPrice = isset($item->item_price) && is_numeric($item->item_price)
                            ? (float) $item->item_price
                            : null;

                        $order_item = OrderItem::create([
                            'order_id' => $order->id,
                            'item_id' => $item_id,
                            'quantity' => $quantity,
                            'variation' => $variationId,
                            'variant_title' => $resolvedVariantTitle !== '' ? $resolvedVariantTitle : null,
                            'unit_price' => $cartUnitPrice,
                        ]);

                        $variant_title = $resolvedVariantTitle !== '' ? ' (' . $resolvedVariantTitle . ')' : '';

                        if ($cartUnitPrice !== null) {
                            $amount += $cartUnitPrice * $quantity;
                        } else {
                            $amount += $menu->price * $quantity;
                        }

                        $order_msg .= $menu->getOriginal('name') . $variant_title . ($quantity > 1 ? ' &times; ' . $quantity : '') . '<br>';
                        $order_whatsapp_detail .= $icon_menu_item . $menu->getOriginal('name') . $variant_title . ' X ' . $quantity . "\n";

                        $extras = $item->extras ?? [];
                        if (is_array($extras) || $extras instanceof \Traversable) {
                            foreach ($extras as $extra) {
                                $extraId = is_object($extra) ? ($extra->id ?? null) : $extra;
                                if (!$extraId) {
                                    continue;
                                }

                                $menu_extra = MenuExtra::find($extraId);

                                if ($menu_extra) {
                                    /* ذخیره اکستراهای آیتم */
                                    OrderItemExtra::create([
                                        'order_item_id' => $order_item->id,
                                        'extra_id' => $menu_extra->id,
                                    ]);

                                    if ($cartUnitPrice === null) {
                                        $amount += $menu_extra->price * $quantity;
                                    }

                                    $order_msg .= $menu_extra->getOriginal('title') . '<br>';
                                    $order_whatsapp_detail .= "\t" . $icon_menu_extra . $menu_extra->getOriginal('title') . "\n";
                                }
                            }
                        }

                        if ($cartUnitPrice === null) {
                            $order_item->load(['menu', 'variant', 'itemExtras.extra']);
                            $order_item->unit_price = $order_item->resolveUnitPrice();
                            $order_item->save();
                        }

                        $order_msg .= '<br>';
                    }
                }


                $totalAmount += $amount;
                $orderAmounts[$order->id] = $amount;
                $order->price = $amount;
                Log::info('Total : ' . $totalAmount);

                $order->save();
            } catch (\Exception $e) {
                Log::error('Error in loop for category_id: ' . $categoryId . ' | Message: ' . $e->getMessage());
            }

            /* Update currency */
            config(['settings.currency_sign' => post_options($restaurant->id, 'currency_sign')]);
            config(['settings.currency_pos' => post_options($restaurant->id, 'currency_pos')]);
            config(['settings.currency_code' => post_options($restaurant->id, 'currency_code')]);

            /* Send email to restaurant owner */
            if (post_options($restaurant->id, 'restaurant_send_order_notification', 1)) {

                $restaurant->user->sendMail(new RestaurantOrder([
                    'restaurant_name' => $restaurant->title,
                    'customer_name' => $request->get('name'),
                    'table_number' => $request->get('table'),
                    'phone_number' => $request->get('phone-number'),
                    'address' => $request->get('address'),
                    'order_type' => $order_type,
                    'order' => $order_msg,
                    'message' => $request->get('message'),
                ]));
            }

            $result = ['success' => true, 'message' => '', 'whatsapp_url' => ''];

            /* Whatsapp Ordering Plugin */
            if (is_plugin_enabled('quickorder') && post_options($restaurant->id, 'quickorder_enable')) {
                $whatsapp_number = post_options($restaurant->id, 'whatsapp_number');
                $whatsapp_message = post_options($restaurant->id, 'whatsapp_message');

                if (empty($whatsapp_message))
                    $whatsapp_message = config('settings.quickorder_whatsapp_message');

                $short_codes = [
                    '{ORDER_ID}' => $order->id,
                    '{ORDER_DETAILS}' => $order_whatsapp_detail,
                    '{CUSTOMER_DETAILS}' => $customer_details,
                    '{ORDER_TYPE}' => $order_type,
                    '{ORDER_TOTAL}' => price_code_format($amount)
                ];

                $whatsapp_message = str_replace(array_keys($short_codes), array_values($short_codes), $whatsapp_message);

                $result['whatsapp_url'] = 'https://api.whatsapp.com/send?phone=' . $whatsapp_number . '&text=' . urlencode($whatsapp_message);
            }
        }
        $orderIds = array_map(fn($order) => $order->id, $orders);
        $formatTransactionTitle = function (array $ids, ?int $primaryId = null) use ($restaurant) {
            $orderedIds = $ids;
            if (!empty($primaryId) && in_array($primaryId, $orderedIds)) {
                $orderedIds = array_merge([$primaryId], array_filter($orderedIds, fn($id) => $id !== $primaryId));
            }

            $reference = !empty($orderedIds)
                ? '#' . implode('، #', $orderedIds)
                : '#' . ($primaryId ?? '');

            return sprintf(
                'پرداخت برای %s (شناسه سفارش‌ها: %s)',
                $restaurant->title,
                $reference
            );
        };
        $primaryTransaction = null;

        if (!empty($orders) && $totalAmount > 0) {
            $loyaltyHook = app(LoyaltyOrderHook::class);
            $loyaltyCheckout = app(LoyaltyCheckoutService::class);
            $loyaltyOptions = [
                'coupon_code' => $request->get('coupon_code'),
                'points_to_redeem' => (int) $request->get('points_to_redeem', 0),
                'referral_code' => $request->get('referral_code'),
                'cart_items' => $loyaltyHook->buildCartItems(is_array($items) ? $items : []),
                'birthday' => $customerBirthday,
            ];

            try {
                // Validate coupon/points before redeeming; then apply on primary order.
                $loyaltyCheckout->preview(
                    (int) $restaurant->id,
                    $totalAmount,
                    $customerPhone,
                    $loyaltyOptions
                );

                $primaryOrder = $orders[0];
                $primaryOrder->phone_number = $customerPhone;
                $primaryOrder->customer_name = $request->get('name');
                $loyaltyPreview = $loyaltyCheckout->applyToOrder($primaryOrder, $totalAmount, $loyaltyOptions);
                $loyaltyDiscount = (int) ($loyaltyPreview['total_discount'] ?? 0);

                if ($loyaltyDiscount > 0) {
                    $totalAmount = max(0, $totalAmount - $loyaltyDiscount);
                }

                foreach ($orders as $orderRow) {
                    if (!isset($orderAmounts[$orderRow->id])) {
                        continue;
                    }

                    $orderRow->price = $orderAmounts[$orderRow->id];

                    if ($orderRow->id === $primaryOrder->id) {
                        $orderRow->discount_amount = $loyaltyDiscount;
                        $orderRow->customer_id = $primaryOrder->customer_id;
                        $orderRow->coupon_code = $primaryOrder->coupon_code;
                        $orderRow->points_redeemed = $primaryOrder->points_redeemed;
                        $orderRow->campaign_id = $primaryOrder->campaign_id;
                    } elseif ($primaryOrder->customer_id) {
                        $orderRow->customer_id = $primaryOrder->customer_id;
                    }

                    $orderRow->save();
                }

                $result['loyalty'] = [
                    'discount' => $loyaltyDiscount,
                    'points_redeemed' => (int) ($loyaltyPreview['points_to_redeem'] ?? 0),
                    'campaign_title' => $loyaltyPreview['campaign_title'] ?? null,
                ];
            } catch (\Throwable $exception) {
                foreach ($orders as $orphanOrder) {
                    try {
                        $orphanOrder->items()->delete();
                        $orphanOrder->delete();
                    } catch (\Throwable $cleanupException) {
                        Log::warning('Failed cleaning loyalty-failed order', [
                            'order_id' => $orphanOrder->id ?? null,
                            'message' => $cleanupException->getMessage(),
                        ]);
                    }
                }

                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ]);
            }
        } elseif (!empty($orders) && ($customerBirthday || $orderingType === 'delivery')) {
            $customer = app(CustomerService::class)->upsertFromOrder(
                $orders[0],
                $request->get('referral_code'),
                $customerBirthday
            );
            if ($customer) {
                foreach ($orders as $orderRow) {
                    $orderRow->customer_id = $customer->id;
                    $orderRow->save();
                }
            }
        }

        if (!empty($orders)) {
            $isFreeCheckout = $totalAmount <= 0;
            $transactionStatus = $isFreeCheckout
                ? Transaction::STATUS_SUCCESS
                : Transaction::STATUS_PENDING;
            $checkoutPayVia = $isFreeCheckout ? 'free' : $payVia;
            $orderServiceFeeRate = OrderServiceFeeResolver::rateForUser((int) $restaurant->user_id);
            $transactionPayload = [
                'product_name' => $formatTransactionTitle($orderIds, $orders[0]->id),
                'product_id' => $orders[0]->id,
                'product_main' => $orders[0]->id,
                'user_id' => $restaurant->user_id,
                'post_id' => $restaurant->id,
                'base_amount' => $totalAmount,
                'amount' => $totalAmount,
                'totalAmount' => $totalAmount,
                'currency_code' => post_options($restaurant->id, 'currency_code'),
                'transaction_method' => 'order',
                'transaction_ip' => $request->ip(),
                'transaction_description' => $formatTransactionTitle($orderIds, $orders[0]->id),
                'order_ids' => json_encode($orderIds),
                'transaction_gatway' => $isFreeCheckout ? 'loyalty' : null,
                'details' => [
                    'whatsapp_url' => $result['whatsapp_url'],
                    'customer_name' => $request->get('name'),
                    'phone' => $customerPhone,
                    'pay_via' => $checkoutPayVia,
                    'free_checkout' => $isFreeCheckout,
                    'fee_rate' => $orderServiceFeeRate,
                    'order_amounts' => $orderAmounts,
                ],
                'status' => $transactionStatus,
            ];

            $primaryTransaction = Transaction::create($transactionPayload);
            $transactions[] = $primaryTransaction;
            $transactionIds = [$primaryTransaction->id];

            foreach ($orders as $index => $orderItem) {
                if ($index === 0) {
                    continue;
                }

                $orderAmount = $isFreeCheckout ? 0 : ($orderAmounts[$orderItem->id] ?? 0);

                $singleOrderPayload = [
                    'product_name' => $formatTransactionTitle($orderIds, $orderItem->id),
                    'product_id' => $orderItem->id,
                    'product_main' => $orderItem->id,
                    'user_id' => $restaurant->user_id,
                    'post_id' => $restaurant->id,
                    'base_amount' => $orderAmount,
                    'amount' => $orderAmount,
                    'totalAmount' => $orderAmount,
                    'currency_code' => post_options($restaurant->id, 'currency_code'),
                    'transaction_method' => 'order',
                    'transaction_ip' => $request->ip(),
                    'transaction_description' => $formatTransactionTitle($orderIds, $orderItem->id),
                    'order_ids' => json_encode([$orderItem->id]),
                    'transaction_gatway' => $isFreeCheckout ? 'loyalty' : null,
                    'details' => [
                        'whatsapp_url' => $result['whatsapp_url'],
                        'customer_name' => $request->get('name'),
                        'phone' => $customerPhone,
                        'pay_via' => $checkoutPayVia,
                        'free_checkout' => $isFreeCheckout,
                        'fee_rate' => $orderServiceFeeRate,
                        'group_transaction_id' => $primaryTransaction->id,
                        'order_amounts' => [$orderItem->id => ($orderAmounts[$orderItem->id] ?? 0)],
                    ],
                    'status' => $transactionStatus,
                ];

                $secondaryTransaction = Transaction::create($singleOrderPayload);
                $transactions[] = $secondaryTransaction;
                $transactionIds[] = $secondaryTransaction->id;
            }

            if ($isFreeCheckout) {
                Log::info('Free checkout after loyalty discount', [
                    'transaction_id' => $primaryTransaction->id,
                    'order_ids' => $orderIds,
                ]);
                PaymentController::paySuccess($primaryTransaction, 'loyalty');
                $invoiceUrl = localized_route('order.status', $primaryTransaction->unique_code);
                $result['success'] = true;
                $result['message'] = $invoiceUrl;
                $result['redirect_url'] = $invoiceUrl;
                $result['invoice_url'] = $invoiceUrl;
                $result['pay_via'] = 'free';
                $result['free_checkout'] = true;
            } elseif ($payVia === 'pay_online') {
                Log::info('Total Amount before saving transaction:', ['totalAmount' => $totalAmount]);
                $paymentUrl = localized_route('payment.payWithZarinpal', $primaryTransaction->id);
                $result['success'] = true;
                $result['message'] = $paymentUrl;
                $result['redirect_url'] = $paymentUrl;
                $result['pay_via'] = 'pay_online';
            } elseif ($payVia === 'pay_on_counter') {
                // هدایت به صفحه فاکتور برای پرداخت در کافه (مشابه پرداخت آنلاین)
                $invoiceUrl = localized_route('order.status', $primaryTransaction->unique_code);
                $result['success'] = true;
                $result['message'] = $invoiceUrl;
                $result['redirect_url'] = $invoiceUrl;
                $result['invoice_url'] = $invoiceUrl;
                $result['pay_via'] = 'pay_on_counter';
            }

            if ($payVia === 'pay_on_counter' && !$isFreeCheckout) {
                foreach ($orders as $orderItem) {
                    $this->syncRestaurantServiceFeeForCounterOrder(
                        $orderItem,
                        (float) ($orderAmounts[$orderItem->id] ?? 0),
                        $request->ip()
                    );
                }
            }

            if (!empty($customerPhone) && $payVia === 'pay_on_counter' && !$isFreeCheckout && !empty($orders)) {
                $invoiceUrl = localized_route('order.status', $primaryTransaction->unique_code);
                $firstOrder = $orders[0];
                $stepKey = (string) ($firstOrder->status ?: 'pending');
                $paymentMode = $firstOrder->type === 'delivery' ? null : 'on_table';
                $orderIdLabel = count($orderIds) > 1
                    ? implode('، #', $orderIds)
                    : (string) $firstOrder->id;

                config(['settings.currency_sign' => post_options($restaurant->id, 'currency_sign')]);
                config(['settings.currency_pos' => post_options($restaurant->id, 'currency_pos')]);
                config(['settings.currency_code' => post_options($restaurant->id, 'currency_code')]);

                $message = $this->buildOrderJourneySmsMessage(
                    $restaurant,
                    $firstOrder,
                    $stepKey,
                    $paymentMode,
                    [
                        'amount' => $this->formatCustomerPayableAmount($totalAmount, (int) $restaurant->user_id),
                        'invoice_url' => $invoiceUrl,
                        'order_id' => $orderIdLabel,
                    ]
                );

                if (!empty($message)) {
                    $this->sendSmsNotification($customerPhone, $message, $restaurant);
                }
            }
        }

        // $result = [
        //     'success' => true,
        //     'message' => 'Transaction created successfully',
        //     'transaction_url' => route('transaction.show', $transaction->id), // مسیر صفحه‌ی پرداخت
        // ];
        //        if ($order->save()) {  // If the order is saved successfully then send the SMS.
        //            try {
        //                $sender = env('KAVENEGAR_SENDER');   //This is the Sender number
        
        //                $message = "سفارش شما ثبت شد و پرداخت با موفقیت انجام شد";        //The body of SMS
        //                $mobile = $request->get('phone-number');
        //                $receptor = array($mobile);            //Receptors numbers
        
        //                $result = Kavenegar::Send($sender, $receptor, $message);
        
        //            } catch (\Kavenegar\Exceptions\ApiException $e) {
        //                // Handle API exception
        //                echo $e->errorMessage();
        //            } catch (\Kavenegar\Exceptions\HttpException $e) {
        //                // Handle HTTP exception
        //                echo $e->errorMessage();
        //            } catch (\Exceptions $ex) {
        //                // Handle other exceptions
        //                echo $ex->getMessage();
        //            }
        //        }
        if (!empty($orders) && !empty($restaurant)) {
            $this->notifyRestaurantOwnerNewOrder($restaurant, $orders, $request);
        }

        return response()->json($result);
    }

    /**
     * Push a high-priority notification to the restaurant owner's mobile app.
     */
    private function notifyRestaurantOwnerNewOrder(Post $restaurant, array $orders, Request $request): void
    {
        $orderIds = array_map(static fn (Order $order) => $order->id, $orders);
        $orderLabel = count($orderIds) > 1
            ? implode('، #', $orderIds)
            : (string) ($orderIds[0] ?? '');

        $customerName = trim((string) $request->get('name', ''));
        $bodyParts = array_filter([
            $customerName !== '' ? "مشتری: {$customerName}" : null,
            $orderLabel !== '' ? "سفارش #{$orderLabel}" : null,
        ]);

        $userIds = $this->orderAlertRecipientUserIds($restaurant);
        $this->scheduleOrderAlertFallbacks($restaurant, $orders, $userIds);
        $orderSound = AlertSoundCatalog::selectionForRestaurant((int) $restaurant->id, AlertSoundCatalog::KIND_ORDER);
        $title = 'سفارش جدید · ' . $restaurant->title;
        $body = implode("\n", $bodyParts) ?: 'یک سفارش جدید ثبت شد';
        $payload = [
            'url' => route('venues.orders', ['restaurant' => $restaurant->id], true),
            'type' => 'new_order',
            'restaurant_id' => (string) $restaurant->id,
            'restaurant_name' => (string) $restaurant->title,
            'order_id' => (string) ($orderIds[0] ?? ''),
            'customer_name' => $customerName,
            'sender_name' => (string) $restaurant->title,
            'alert_sound' => $orderSound['key'],
            'alert_sound_url' => $orderSound['url'],
        ];

        try {
            app(MobileAlertRealtimeService::class)->publish(
                $userIds,
                'new_order',
                $title,
                $body,
                $payload
            );
        } catch (Throwable $exception) {
            Log::warning('Realtime order notification failed', [
                'restaurant_id' => $restaurant->id,
                'error' => $exception->getMessage(),
            ]);
        }

        try {
            app(FcmPushService::class)->sendToUsers($userIds, $title, $body, $payload);
        } catch (Throwable $exception) {
            Log::warning('FCM order notification failed', [
                'restaurant_id' => $restaurant->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function restaurantAlertUserIds(Post $restaurant): array
    {
        $userIds = [(int) $restaurant->user_id];
        $assignedUserIds = json_decode($restaurant->user_ids ?? '[]', true);

        if (is_array($assignedUserIds)) {
            foreach ($assignedUserIds as $userId) {
                $userIds[] = (int) $userId;
            }
        }

        return array_values(array_unique(array_filter($userIds)));
    }

    private function orderAlertRecipientUserIds(Post $restaurant): array
    {
        $eligibleIds = $this->restaurantAlertUserIds($restaurant);
        $stored = PostOption::query()
            ->where('post_id', $restaurant->id)
            ->where('option_name', 'restaurant_order_alert_user_ids')
            ->value('option_value');

        if (!is_string($stored)) {
            return $eligibleIds;
        }

        $selectedIds = json_decode($stored, true);
        if (!is_array($selectedIds)) {
            Log::warning('Invalid order alert recipient setting; using all assigned restaurant users.', [
                'restaurant_id' => $restaurant->id,
            ]);
            return $eligibleIds;
        }

        $selectedRecipientIds = array_values(array_intersect(
            $eligibleIds,
            array_values(array_unique(array_map('intval', $selectedIds)))
        ));

        if (empty($selectedRecipientIds)) {
            Log::warning('Order alert recipient setting has no eligible recipients; falling back to the owner.', [
                'restaurant_id' => $restaurant->id,
            ]);
            return [(int) $restaurant->user_id];
        }

        return $selectedRecipientIds;
    }

    private function orderAlertPhoneOverrides(Post $restaurant, array $eligibleUserIds): array
    {
        $stored = PostOption::query()
            ->where('post_id', $restaurant->id)
            ->where('option_name', 'restaurant_order_alert_phone_numbers')
            ->value('option_value');

        if (!is_string($stored)) {
            return [];
        }

        $overrides = json_decode($stored, true);
        if (!is_array($overrides)) {
            Log::warning('Invalid order alert phone number setting.', [
                'restaurant_id' => $restaurant->id,
            ]);
            return [];
        }

        $validOverrides = [];
        foreach ($overrides as $userId => $mobile) {
            $userId = (int) $userId;
            $normalizedMobile = normalize_iranian_mobile(is_string($mobile) ? $mobile : null);
            if (in_array($userId, $eligibleUserIds, true) && $normalizedMobile) {
                $validOverrides[$userId] = $normalizedMobile;
            }
        }

        return $validOverrides;
    }

    private function scheduleOrderAlertFallbacks(Post $restaurant, array $orders, array $userIds): void
    {
        if (empty($orders) || empty($userIds)) {
            return;
        }

        try {
            $phoneOverrides = $this->orderAlertPhoneOverrides($restaurant, $userIds);
            $recipients = User::query()
                ->whereIn('id', $userIds)
                ->get(['id', 'phone_number']);
            $seenMobiles = [];
            $dueAt = now()->addMinutes(2);

            foreach ($recipients as $recipient) {
                $mobile = $phoneOverrides[$recipient->id]
                    ?? normalize_iranian_mobile((string) $recipient->phone_number);
                if (!$mobile) {
                    continue;
                }
                $mobileKey = preg_replace('/\D+/', '', $mobile);
                if (isset($seenMobiles[$mobileKey])) {
                    continue;
                }
                $seenMobiles[$mobileKey] = true;

                foreach ($orders as $order) {
                    if (!$order instanceof Order || !$order->id) {
                        continue;
                    }

                    OrderAlertFallback::query()->firstOrCreate(
                        [
                            'order_id' => $order->id,
                            'recipient_user_id' => $recipient->id,
                        ],
                        [
                            'restaurant_id' => $restaurant->id,
                            'mobile' => $mobile,
                            'due_at' => $dueAt,
                        ]
                    );
                }
            }
        } catch (Throwable $exception) {
            Log::error('Could not schedule SMS fallbacks for new orders.', [
                'restaurant_id' => $restaurant->id,
                'order_ids' => array_map(static fn ($order) => $order instanceof Order ? $order->id : null, $orders),
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * ارسال کد OTP برای تایید شماره همراه در سفارش
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendOrderOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => [
                'required',
                'string',
                'regex:/^(?:\+?98|0098|0)?9\d{9}$/',
            ],
        ], [
            'phone_number.required' => 'وارد کردن شماره تلفن الزامی است.',
            'phone_number.regex' => 'شماره تلفن باید یک شماره موبایل ایرانی معتبر باشد.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => implode('<br>', $validator->errors()->all())
            ], 422);
        }

        $phoneNumber = $this->normalizeIranianMobile($request->phone_number);
        
        if (empty($phoneNumber)) {
            return response()->json([
                'success' => false,
                'message' => 'شماره تلفن نامعتبر است.'
            ], 422);
        }

        // تولید کد OTP تصادفی 6 رقمی
        $otp = mt_rand(100000, 999999);

        // ذخیره OTP در کش به مدت 5 دقیقه
        Cache::put('order_otp_' . $phoneNumber, $otp, now()->addMinutes(5));

        $otpMessage = "کد تایید سفارش شما: {$otp}";
        $smsSent = app(SmsService::class)->sendOtp($phoneNumber, (string) $otp, $otpMessage);

        if (!$smsSent && !config('app.debug')) {
            $meliBodyMissing = in_array(strtolower((string) config('sms.driver')), ['melipayamak', 'meli'], true)
                && (int) config('melipayamak.otp-body-id') <= 0;

            return response()->json([
                'success' => false,
                'message' => $meliBodyMissing
                    ? 'ارسال کد تایید نیاز به پترن خدماتی ملی‌پیامک دارد. شناسه پترن (bodyId) هنوز در سرور تنظیم نشده است.'
                    : 'خطا در ارسال پیامک. لطفاً دوباره تلاش کنید.',
            ], 503);
        }

        // پاسخ به کلاینت
        $response = [
            'success' => true,
            'message' => $smsSent
                ? "کد تایید به شماره {$phoneNumber} ارسال شد."
                : "کد تایید تولید شد. (پیامک ارسال نشد — حالت توسعه)",
            'sms_sent' => $smsSent,
        ];

        // فقط در محیط توسعه، کد را بازمی‌گردانیم
        if (config('app.debug')) {
            $response['dev_otp'] = $otp;
        }

        return response()->json($response);
    }

    /**
     * تایید کد OTP برای سفارش
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyOrderOtp(Request $request, GuestPhoneTrustService $phoneTrust)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => [
                'required',
                'string',
                'regex:/^(?:\+?98|0098|0)?9\d{9}$/',
            ],
            'otp_code' => [
                'required',
                'string',
                'size:6',
            ],
        ], [
            'phone_number.required' => 'وارد کردن شماره تلفن الزامی است.',
            'phone_number.regex' => 'شماره تلفن باید یک شماره موبایل ایرانی معتبر باشد.',
            'otp_code.required' => 'وارد کردن کد تایید الزامی است.',
            'otp_code.size' => 'کد تایید باید 6 رقمی باشد.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => implode('<br>', $validator->errors()->all())
            ], 422);
        }

        $phoneNumber = $this->normalizeIranianMobile($request->phone_number);
        
        if (empty($phoneNumber)) {
            return response()->json([
                'success' => false,
                'message' => 'شماره تلفن نامعتبر است.'
            ], 422);
        }

        // بررسی صحت کد OTP
        $cachedOtp = Cache::get('order_otp_' . $phoneNumber);

        if (!$cachedOtp || $cachedOtp != $request->otp_code) {
            return response()->json([
                'success' => false,
                'message' => 'کد تایید نامعتبر است یا منقضی شده است.'
            ], 422);
        }

        $phoneTrust->markSessionVerified($phoneNumber);
        Cache::forget('order_otp_' . $phoneNumber);

        return response()->json([
            'success' => true,
            'message' => 'شماره همراه با موفقیت تایید شد.',
            'phone' => $phoneNumber,
            'verified' => true,
        ])->withCookie($phoneTrust->issue($phoneNumber, $request));
    }

    /**
     * Trusted guest phone for this browser/device (skip OTP when present).
     */
    public function orderPhoneTrust(Request $request, GuestPhoneTrustService $phoneTrust): JsonResponse
    {
        $phone = $phoneTrust->resolve($request);

        if (!$phone) {
            return response()->json([
                'success' => true,
                'verified' => false,
                'phone' => null,
            ]);
        }

        $phoneTrust->markSessionVerified($phone);

        return response()->json([
            'success' => true,
            'verified' => true,
            'phone' => $phone,
        ]);
    }

    /**
     * Forget trusted guest phone on this device (change number).
     */
    public function forgetOrderPhoneTrust(Request $request, GuestPhoneTrustService $phoneTrust): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'شماره ذخیره‌شده روی این دستگاه پاک شد.',
            'verified' => false,
            'phone' => null,
        ])->withCookie($phoneTrust->revoke($request));
    }

    /**
     * Printable invoice for an order.
     */
    public function orderInvoice(Order $order): View
    {
        $user = request()->user();
        $restaurant = Post::find($order->restaurant_id);

        abort_if(!$restaurant, 404);

        $hasAccess = $restaurant->user_id == $user->id
            || (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        abort_if(!$hasAccess, 403);

        $postOptions = post_options($restaurant->id);
        config(['settings.currency_sign' => @$postOptions->currency_sign]);
        config(['settings.currency_pos' => @$postOptions->currency_pos]);
        config(['settings.currency_code' => @$postOptions->currency_code]);

        $orderItems = OrderItem::where('order_id', $order->id)
            ->with(['menu', 'variant', 'itemExtras.extra'])
            ->get();

        foreach ($orderItems as $item) {
            if (!$item->menu) {
                continue;
            }

            $item->variant_title = $this->resolveOrderItemVariantTitle($item);
            $unitPrice = $item->resolveUnitPrice();
            $item->unit_price = $unitPrice;
            $item->line_total = $item->resolveLineTotal();
        }

        $orderAmount = (int) round($this->calculateOrderPrice($order, $postOptions));
        $deliveryCharge = $order->type === 'delivery'
            ? (int) round((float) ($postOptions->restaurant_delivery_charge ?? 0))
            : 0;
        $feeRate = OrderServiceFeeResolver::rateForOrder($order);
        $payableAmount = (int) OrderPaymentCalculator::gatewayPayableToman($orderAmount, $feeRate);

        /** @var OrderOnlinePaymentService $onlinePaymentService */
        $onlinePaymentService = app(OrderOnlinePaymentService::class);
        $transaction = $onlinePaymentService->findOrderPaymentTransaction($order);
        $payVia = $onlinePaymentService->resolvePayVia($order);

        $paymentLabel = null;
        if ($order->is_paid) {
            if ($payVia === 'pay_online') {
                $paymentLabel = $transaction && !empty($transaction->transaction_gatway)
                    ? 'پرداخت آنلاین (' . ucfirst($transaction->transaction_gatway) . ')'
                    : 'پرداخت شده';
            } elseif ($payVia === 'pay_on_counter') {
                $paymentLabel = 'پرداخت در محل';
            } else {
                $paymentLabel = 'پرداخت شده';
            }
        } else {
            $paymentLabel = 'در انتظار پرداخت';
        }

        $orderTypeLabel = match ($order->type) {
            'on-table' => 'میز',
            'takeaway' => 'بیرون‌بر',
            'delivery' => 'ارسال',
            default => ucfirst((string) $order->type),
        };

        return view('admin.transactions.order-invoice', compact(
            'order',
            'restaurant',
            'orderItems',
            'orderAmount',
            'deliveryCharge',
            'payableAmount',
            'paymentLabel',
            'orderTypeLabel',
        ));
    }

    /**
     * Build a human-readable variant title for an order item.
     */
    protected function resolveOrderItemVariantTitle(?OrderItem $item): string
    {
        if (!$item) {
            return '';
        }

        $stored = trim((string) ($item->variant_title ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        $item->loadMissing('variant');

        if (!$item->variant) {
            return '';
        }

        $parts = [];
        foreach ((array) $item->variant->options as $optionId => $optionKey) {
            $variantOption = MenuVariantOption::find($optionId);
            if (!$variantOption) {
                continue;
            }

            $options = $variantOption->options;
            if (is_object($options)) {
                $options = (array) $options;
            }
            if (!is_array($options)) {
                $raw = $variantOption->getOriginal('options');
                $options = is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;
            }

            $label = $options[$optionKey] ?? $options[(string) $optionKey] ?? null;
            if ($label !== null && $label !== '') {
                $parts[] = (string) $label;
            }
        }

        return implode('، ', $parts);
    }

    /**
     * Serialize an order for the Vue orders panel / JSON polling.
     */
    protected function formatOrderForFrontend(Order $order, Post $restaurant, $postOptions): array
    {
        $order->loadMissing(['items.menu', 'items.variant', 'items.itemExtras.extra']);

        $paymentMode = $order->resolvePaymentMode();
        $journeyType = $order->getJourneyType();
        $steps = $restaurant->getOrderJourneySteps($journeyType, $paymentMode);
        $stepKeys = array_column($steps, 'step_key');
        $currentIndex = array_search($order->status, $stepKeys, true);
        $progressPercent = 0;
        if ($currentIndex !== false && count($stepKeys) > 0) {
            $progressPercent = intval((($currentIndex + 1) / count($stepKeys)) * 100);
        }

        $typeLabel = match ($order->type) {
            'on-table' => ___('Table Order'),
            'takeaway' => ___('Takeaway'),
            'delivery' => ___('Delivery'),
            default => ucfirst($order->type),
        };

        $statusLabel = $order->status === 'cancelled'
            ? 'لغو شده'
            : ($restaurant
                ? $restaurant->getOrderJourneyStepTitle($journeyType, $order->status, $paymentMode)
                : ___('Pending'));
        $statusGroup = in_array($order->status, ['confirmed', 'preparing'], true)
            ? 'preparing'
            : ($order->status === 'ready' ? 'ready' : (in_array($order->status, ['completed', 'cancelled'], true) ? 'completed' : 'pending'));
        $createdAt = Carbon::parse($order->created_at);
        $ageMinutes = Carbon::now()->diffInMinutes($createdAt);
        $isDelayed = $order->status !== 'cancelled'
            && in_array($order->status, ['pending', 'confirmed', 'preparing'], true)
            && $ageMinutes > 15;
        $isUrgent = $order->status !== 'cancelled'
            && (($order->status === 'pending' && $ageMinutes > 30)
                || ($order->status === 'confirmed' && $ageMinutes > 25)
                || ($order->status === 'preparing' && $ageMinutes > 20));

        $searchKeywords = [
            $order->id,
            $statusLabel,
            $typeLabel,
            $order->customer_name,
            $order->phone_number,
            $order->address,
        ];

        foreach ($order->items as $item) {
            if ($item->menu) {
                $searchKeywords[] = $item->menu->name;
            }
            $variantTitle = $this->resolveOrderItemVariantTitle($item);
            $item->variant_title = $variantTitle;
            if ($variantTitle !== '') {
                $searchKeywords[] = $variantTitle;
            }
            foreach ($item->itemExtras as $itemExtra) {
                $searchKeywords[] = optional($itemExtra->extra)->title;
            }
        }

        $onlinePaymentService = app(OrderOnlinePaymentService::class);
        $isOnlinePaid = $onlinePaymentService->isOnlinePaidOrder($order);
        $paidAmount = $isOnlinePaid ? $onlinePaymentService->getPaidOrderAmount($order) : 0;
        $orderPrice = $order->price ?? $this->calculateOrderPrice($order, $postOptions);
        $orderAmountToman = (int) round((float) ($orderPrice ?? 0));
        $feeRate = OrderServiceFeeResolver::rateForOrder($order);
        $payableToman = OrderPaymentCalculator::gatewayPayableToman($orderAmountToman, $feeRate);
        $serviceFeeToman = OrderPaymentCalculator::serviceFeeToman($orderAmountToman, $feeRate);

        return [
            'id' => $order->id,
            'restaurant_id' => $restaurant->id,
            'restaurant_title' => $restaurant->title,
            'type' => $order->type,
            'type_label' => $typeLabel,
            'status' => $order->status,
            'status_label' => $statusLabel,
            'status_group' => $statusGroup,
            'payment_mode' => $paymentMode,
            'is_paid' => $order->is_paid,
            'payment' => array_merge([
                'is_online_paid' => $isOnlinePaid,
                'paid_amount' => $paidAmount,
                'paid_payable' => $isOnlinePaid
                    ? OrderPaymentCalculator::gatewayPayableToman($paidAmount, $feeRate)
                    : 0,
                'service_fee_rate' => $feeRate,
                'order_amount' => $orderAmountToman,
                'payable_toman' => $payableToman,
                'service_fee_toman' => $serviceFeeToman,
                'payable_formatted' => price_symbol_format($payableToman),
                'service_fee_formatted' => price_symbol_format($serviceFeeToman),
                'order_amount_formatted' => price_symbol_format($orderAmountToman),
            ], app(OrderCounterPaymentService::class)->tenderPayload($order)),
            'price' => $orderAmountToman,
            'payable_toman' => $payableToman,
            'price_formatted' => price_symbol_format($payableToman),
            'order_amount_formatted' => price_symbol_format($orderAmountToman),
            'customer_name' => $order->customer_name,
            'phone_number' => $order->phone_number,
            'address' => $order->address,
            'table_number' => $order->table_number,
            'table_id' => $order->table_id,
            'table_label' => $order->seatingTable?->displayLabel()
                ?? ($order->table_number !== null ? (string) $order->table_number : null),
            'created_at' => $createdAt->toIso8601String(),
            'created_at_formatted' => Jalalian::fromCarbon($createdAt)->format('d M / H:i'),
            'progress_percent' => $progressPercent,
            'is_delayed' => $isDelayed,
            'is_urgent' => $isUrgent,
            'is_journey_completed' => $order->isJourneyCompleted(),
            'search_text' => Str::lower(trim(implode(' ', array_filter($searchKeywords)))),
            'alert_sound' => AlertSoundCatalog::selection($postOptions, AlertSoundCatalog::KIND_ORDER)['key'],
            'alert_sound_url' => AlertSoundCatalog::selection($postOptions, AlertSoundCatalog::KIND_ORDER)['url'],
            'last_voice_call_at' => $order->last_voice_call_at ? $order->last_voice_call_at->toIso8601String() : null,
            'routes' => [
                'delete' => route('venues.deleteOrder', $order->id),
                'call' => route('venues.callCustomer', $order->id),
                'update' => route('venues.updateOrder', $order->id),
                'status' => route('venues.updateOrderStatus', ['order' => $order->id, 'status' => '__STATUS__']),
                'payment_tenders' => route('venues.updateOrderPaymentTenders', $order->id),
                'invoice' => route('venues.orderInvoice', $order->id),
            ],
            'items' => $order->items->map(function ($item) {
                if (!$item->menu) {
                    return null;
                }

                $unitPrice = $item->resolveUnitPrice();
                $lineTotal = $item->resolveLineTotal();
                $variantTitle = $item->variant_title ?: $this->resolveOrderItemVariantTitle($item);

                return [
                    'id' => $item->id,
                    'quantity' => $item->quantity,
                    'variant_title' => $variantTitle,
                    'unit_price' => (float) $unitPrice,
                    'line_total' => (float) $lineTotal,
                    'line_total_formatted' => price_symbol_format($lineTotal),
                    'menu' => $item->menu ? [
                        'id' => $item->menu->id,
                        'name' => $item->menu->name,
                        'price' => $item->hasStoredUnitPrice()
                            ? (float) $item->unit_price
                            : (float) $item->menu->resolveVariantUnitPrice($item->variant),
                        'category_id' => $item->menu->category_id,
                    ] : null,
                    'extras' => $item->itemExtras
                        ->filter(fn ($itemExtra) => $itemExtra->extra)
                        ->map(function ($itemExtra) {
                            return [
                                'id' => $itemExtra->extra_id,
                                'title' => $itemExtra->extra->title,
                                'price' => $itemExtra->extra->price,
                            ];
                        })->values()->all(),
                ];
            })->filter()->values()->all(),
            'delivery_charge' => $order->type === 'delivery'
                ? (float) ($postOptions->restaurant_delivery_charge ?? 0)
                : 0,
            'message' => $order->message,
            'invoice_url' => route('venues.orderInvoice', $order->id),
        ];
    }

    protected function formatAssistOrderForFrontend(Order $order, Post $restaurant, $postOptions): array
    {
        $createdAt = $order->created_at ? Carbon::parse($order->created_at) : now();
        $statusLabels = [
            'pending' => 'در انتظار تأیید',
            'confirmed' => 'تأیید شده',
            'preparing' => 'در حال آماده‌سازی',
            'ready' => 'آماده',
            'completed' => 'تکمیل شده',
            'cancelled' => 'لغو شده',
        ];
        $items = $order->items->map(function ($item) {
            if (!$item->menu) {
                return null;
            }

            return [
                'id' => $item->id,
                'quantity' => (int) $item->quantity,
                'variant_title' => $item->variant_title ?: $item->variant?->name,
                'menu' => ['name' => $item->menu->name],
                'extras' => $item->itemExtras
                    ->filter(fn ($itemExtra) => $itemExtra->extra)
                    ->map(fn ($itemExtra) => [
                        'id' => $itemExtra->extra_id,
                        'title' => $itemExtra->extra->title ?? $itemExtra->extra->name ?? '',
                    ])->values()->all(),
            ];
        })->filter()->values()->all();

        $payload = [
            'id' => $order->id,
            'restaurant_id' => $restaurant->id,
            'type' => $order->type,
            'type_label' => [
                'on-table' => 'میز',
                'takeaway' => 'بیرون‌بر',
                'delivery' => 'ارسال',
            ][$order->type] ?? $order->type,
            'status' => $order->status,
            'status_label' => $statusLabels[$order->status] ?? $order->status,
            'table_number' => $order->table_number,
            'table_id' => $order->table_id,
            'table_label' => $order->seatingTable?->displayLabel()
                ?? ($order->table_number !== null ? (string) $order->table_number : null),
            'created_at' => $createdAt->toIso8601String(),
            'created_at_formatted' => Jalalian::fromCarbon($createdAt)->format('d M / H:i'),
            'is_delayed' => $createdAt->diffInMinutes(now()) >= 45,
            'is_urgent' => false,
            'is_journey_completed' => $order->isJourneyCompleted(),
            'search_text' => trim(implode(' ', array_filter([
                'سفارش '.$order->id,
                $order->table_number ? 'میز '.$order->table_number : null,
                $order->type,
            ]))),
            'items' => $items,
            'routes' => [],
        ];

        $grant = request()->attributes->get('assist_grant');
        if (app(\App\Services\People\AssistPermissions::class)->grantHas($grant, 'assist.orders.status.update')) {
            $payload['routes']['status'] = route('people.assist.orders.status', [
                'restaurant' => $restaurant->id,
                'order' => $order->id,
            ]);
        }

        return $payload;
    }

    protected function assistPageContext(Request $request, Post $restaurant): array
    {
        $session = $request->attributes->get('assist_session');
        $owner = $request->attributes->get('assist_owner');
        $grant = $request->attributes->get('assist_grant');

        return [
            'cafe' => ['id' => $restaurant->id, 'title' => $restaurant->title],
            'ownerName' => $owner?->name ?? '',
            'prName' => $request->user()?->name ?? '',
            'restaurantId' => $restaurant->id,
            'sessionExpiresAt' => $session?->expires_at?->toIso8601String(),
            'permissions' => app(\App\Services\People\AssistPermissions::class)->effectivePermissions($grant),
        ];
    }

    /**
     * Update order status
     *
     * @param Request $request
     * @param Order $order
     * @return JsonResponse
     */
    public function updateOrderStatus(Request $request, Order $order)
    {
        // بررسی دسترسی
        $hasAccess = $order->restaurant->user_id == request()->user()->id ||
            Post::where('id', $order->restaurant_id)
            ->whereJsonContains('user_ids', request()->user()->id)
            ->exists();

        if ($hasAccess) {
            if ($order->status === 'cancelled') {
                return response()->json(['success' => false, 'message' => 'این سفارش لغو شده و امکان تغییر وضعیت آن وجود ندارد.'], 400);
            }

            try {
                $status = $request->route('status');
                $restaurant = $order->restaurant;
                $paymentMode = $order->resolvePaymentMode();
                $validStatuses = [];

                if ($restaurant) {
                    $validStatuses = $restaurant->getOrderJourneyStepKeys($order->getJourneyType(), $paymentMode);
                }

                if (empty($validStatuses)) {
                    $validStatuses = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];
                }

                if (!in_array($status, $validStatuses)) {
                    return response()->json(['success' => false, 'message' => ___('Invalid status')], 400);
                }

                $previousStatus = $order->status;
                $paymentService = app(OrderCounterPaymentService::class);
                $leavingCounterPayment = $previousStatus === 'awaiting_payment'
                    && $status !== 'awaiting_payment'
                    && $status !== 'cancelled'
                    && $paymentService->isCounterPaymentOrder($order);
                $normalizedTenders = null;

                if ($leavingCounterPayment && $paymentService->collectibleToman($order) > 0) {
                    try {
                        $normalizedTenders = $paymentService->normalizeTenders(
                            is_array($request->input('tenders')) ? $request->input('tenders') : [],
                            $paymentService->collectibleToman($order)
                        );
                    } catch (\InvalidArgumentException $e) {
                        return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
                    }
                }

                $order->status = $status;
                $order->save();

                if ($leavingCounterPayment) {
                    try {
                        $confirmed = $paymentService->confirmPayment(
                            $order,
                            $normalizedTenders,
                            (int) $request->user()->id,
                            $this->openAccountCustomerFromRequest($request)
                        );
                    } catch (\InvalidArgumentException $e) {
                        $order->status = $previousStatus;
                        $order->save();

                        return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
                    }

                    if ($normalizedTenders !== null && !$confirmed) {
                        $order->status = $previousStatus;
                        $order->save();

                        return response()->json([
                            'success' => false,
                            'message' => 'ثبت روش پرداخت ممکن نشد. دوباره تلاش کنید.',
                        ], 422);
                    }
                }

                $sendSms = $request->boolean('send_sms');
                $smsSent = false;
                if (
                    $sendSms
                    && $restaurant
                    && $restaurant->shouldNotifyOnOrderJourneyStep($order->getJourneyType(), $status, $paymentMode)
                ) {
                    $template = $restaurant->getOrderJourneyStepSmsTemplate($order->getJourneyType(), $status, $paymentMode);
                    if (empty($template)) {
                        $template = $restaurant->getOrderJourneyStepCustomerText($order->getJourneyType(), $status, $paymentMode);
                    }

                    if (!empty($template) && !empty($order->phone_number)) {
                        $order->loadMissing(['items.menu', 'items.variant', 'items.itemExtras.extra']);
                        $message = $this->buildOrderJourneySmsMessage(
                            $restaurant,
                            $order,
                            $status,
                            $paymentMode
                        );
                        $smsSent = $this->sendSmsNotification($order->phone_number, $message, $restaurant);
                    }
                }

                // بروزرسانی موجودی پس از تکمیل سفارش
                if ($status === 'completed') {
                    $order->updateInventory();
                    app(LoyaltyOrderHook::class)->earnIfEligible($order);
                }

                $steps = $restaurant ? $restaurant->getOrderJourneySteps($order->getJourneyType(), $paymentMode) : [];
                $stepKeys = array_column($steps, 'step_key');
                $currentIndex = array_search($status, $stepKeys, true);
                $progressPercent = 0;
                if ($currentIndex !== false && count($stepKeys) > 0) {
                    $progressPercent = intval((($currentIndex + 1) / count($stepKeys)) * 100);
                }

                $order->refresh();
                $order->unsetRelation('payments');

                return response()->json([
                    'success' => true,
                    'message' => ___('Status updated successfully'),
                    'status' => $status,
                    'status_label' => $restaurant
                        ? $restaurant->getOrderJourneyStepTitle($order->getJourneyType(), $status, $paymentMode)
                        : $status,
                    'progress_percent' => $progressPercent,
                    'sms_sent' => $smsSent,
                    'is_paid' => (bool) $order->is_paid,
                    'payment_gateway' => $order->payment_gateway,
                    'payment' => $paymentService->tenderPayload($order),
                    'is_journey_completed' => $order->isJourneyCompleted(),
                ]);
            } catch (\Exception $e) {
                Log::error('Error updating order status: ' . $e->getMessage());
                return response()->json(['success' => false, 'message' => ___('Error updating order status')], 500);
            }
        }

        return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
    }

    /**
     * Correct recorded counter-payment tenders without changing journey status.
     */
    public function updateOrderPaymentTenders(Request $request, Order $order)
    {
        $hasAccess = $order->restaurant->user_id == request()->user()->id ||
            Post::where('id', $order->restaurant_id)
            ->whereJsonContains('user_ids', request()->user()->id)
            ->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        try {
            $payment = app(OrderCounterPaymentService::class)->updateTenders(
                $order,
                is_array($request->input('tenders')) ? $request->input('tenders') : [],
                (int) $request->user()->id,
                $this->openAccountCustomerFromRequest($request)
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            Log::error('Error updating order payment tenders: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'خطا در ثبت روش پرداخت'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'روش پرداخت ثبت شد',
            'is_paid' => (bool) $order->fresh()->is_paid,
            'payment' => $payment,
        ]);
    }

    /**
     * Call customer via voice call (TTS)
     *
     * @param Request $request
     * @param Order $order
     * @return JsonResponse
     */
    public function callCustomer(Request $request, Order $order)
    {
        // بررسی دسترسی
        $hasAccess = $order->restaurant->user_id == request()->user()->id ||
            Post::where('id', $order->restaurant_id)
            ->whereJsonContains('user_ids', request()->user()->id)
            ->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => ___('Access denied')], 403);
        }

        if ($order->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'این سفارش لغو شده و امکان تماس عملیاتی برای آن وجود ندارد.',
            ], 400);
        }

        try {
            // بررسی کول‌دان 5 دقیقه‌ای
            $cooldownMinutes = 5;
            if ($order->last_voice_call_at) {
                $lastCallTime = \Carbon\Carbon::parse($order->last_voice_call_at);
                $now = \Carbon\Carbon::now();
                $minutesPassed = $now->diffInMinutes($lastCallTime);
                
                if ($minutesPassed < $cooldownMinutes) {
                    $remainingMinutes = $cooldownMinutes - $minutesPassed;
                    return response()->json([
                        'success' => false,
                        'message' => "لطفاً {$remainingMinutes} دقیقه دیگر تلاش کنید",
                        'cooldown_remaining' => $remainingMinutes * 60, // به ثانیه
                        'last_call_at' => $order->last_voice_call_at
                    ], 429);
                }
            }

            $order->loadMissing('items.menu.category.parentCategory', 'restaurant');

            $phone = $this->normalizeIranianMobile($order->phone_number);
            if (empty($phone)) {
                return response()->json(['success' => false, 'message' => ___('Phone number not found')], 400);
            }

            $categoryName = $this->resolveOrderCounterName($order);

            $message = "سفارش شما با کد {$order->id} از کانتر {$categoryName} آماده تحویل است";
            
            $this->sendVoiceCallNotification($phone, $message);

            // به‌روزرسانی زمان آخرین تماس
            $order->last_voice_call_at = \Carbon\Carbon::now();
            $order->save();

            return response()->json([
                'success' => true,
                'message' => ___('Voice call sent successfully'),
                'last_call_at' => $order->last_voice_call_at
            ]);
        } catch (\Exception $e) {
            Log::error('Error calling customer: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => ___('Error sending voice call')], 500);
        }
    }

    /**
     * Send SMS to customer when order status changes to ready.
     */
    protected function notifyOrderReady(Order $order, bool $makeCall = false): void
    {
        $order->loadMissing('items.menu.category.parentCategory', 'restaurant');

        $phone = $this->normalizeIranianMobile($order->phone_number);
        if (empty($phone)) {
            return;
        }

        $categoryName = $this->resolveOrderCounterName($order);

        $message = "سفارش شما با کد {$order->id} از کانتر {$categoryName} آماده تحویل است";
        $this->sendSmsNotification($phone, $message, $order->restaurant);

        // ارسال تماس کوتاه در صورت درخواست
        if ($makeCall) {
            $this->sendVoiceCallNotification($phone, $message);
        }
    }

    /**
     * Counter label for customer-facing ready notifications (main category / پیشخوان).
     */
    protected function resolveOrderCounterName(Order $order): string
    {
        $category = $order->items
            ->map(fn ($item) => $item->menu?->category)
            ->filter()
            ->first();

        if ($category) {
            $mainCategory = !empty($category->parent)
                ? ($category->relationLoaded('parentCategory')
                    ? $category->parentCategory
                    : MenuCategory::query()->find($category->parent))
                : $category;

            if ($mainCategory && !empty($mainCategory->name)) {
                return $mainCategory->name;
            }

            if (!empty($category->name)) {
                return $category->name;
            }
        }

        if ($order->restaurant) {
            return $order->restaurant->title;
        }

        return ___('Restaurant counter');
    }

    /**
     * Format the customer-facing payable amount (order total + service fee).
     */
    protected function formatCustomerPayableAmount(float $orderAmount, ?int $userId = null): string
    {
        $feeRate = OrderServiceFeeResolver::rateForUser($userId);

        return price_code_format(OrderPaymentCalculator::gatewayPayableToman($orderAmount, $feeRate));
    }

    /**
     * Build SMS body from a journey step template.
     */
    protected function buildOrderJourneySmsMessage(
        Post $restaurant,
        Order $order,
        string $stepKey,
        ?string $paymentMode = null,
        array $overrides = []
    ): string {
        $template = $restaurant->getOrderJourneyStepSmsTemplate($order->getJourneyType(), $stepKey, $paymentMode);
        if (empty($template)) {
            $template = $restaurant->getOrderJourneyStepCustomerText($order->getJourneyType(), $stepKey, $paymentMode);
        }

        if (empty($template)) {
            return '';
        }

        $amount = $overrides['amount'] ?? null;
        if ($amount === null) {
            $postOptions = post_options($restaurant->id);
            config(['settings.currency_sign' => post_options($restaurant->id, 'currency_sign')]);
            config(['settings.currency_pos' => post_options($restaurant->id, 'currency_pos')]);
            config(['settings.currency_code' => post_options($restaurant->id, 'currency_code')]);

            if ($order->relationLoaded('items') && $order->items->isNotEmpty()) {
                $amount = $this->formatCustomerPayableAmount(
                    $this->calculateOrderPrice($order, $postOptions),
                    (int) $restaurant->user_id
                );
            } elseif (!empty($order->price)) {
                $amount = $this->formatCustomerPayableAmount((float) $order->price, (int) $restaurant->user_id);
            } else {
                $amount = '';
            }
        }

        $invoiceUrl = $overrides['invoice_url'] ?? '';
        if ($invoiceUrl === '') {
            $transaction = Transaction::query()
                ->where('transaction_method', 'order')
                ->where(function ($query) use ($order) {
                    $query->whereJsonContains('order_ids', (int) $order->id)
                        ->orWhereJsonContains('order_ids', (string) $order->id)
                        ->orWhere('product_main', $order->id)
                        ->orWhere('product_id', $order->id);
                })
                ->latest('id')
                ->first();

            if ($transaction?->unique_code) {
                $invoiceUrl = localized_route('order.status', $transaction->unique_code);
            }
        }

        return str_replace(
            ['%order_id%', '%customer_name%', '%status%', '%restaurant%', '%amount%', '%invoice_url%'],
            [
                $overrides['order_id'] ?? (string) $order->id,
                $order->customer_name ?: ___('Customer'),
                $restaurant->getOrderJourneyStepTitle($order->getJourneyType(), $stepKey, $paymentMode),
                $restaurant->title,
                $amount,
                $invoiceUrl,
            ],
            $template
        );
    }

    /**
     * Dispatch billed SMS through the restaurant owner's credit.
     */
    protected function sendSmsNotification(?string $mobile, string $message, $restaurant = null): bool
    {
        $post = $restaurant instanceof Post ? $restaurant : null;
        $owner = app(SmsCreditService::class)->ownerForRestaurant($post);

        return app(SmsCreditService::class)->sendBilled($owner, $mobile, $message, [
            'reason' => 'order',
            'restaurant_id' => $post?->id,
        ]);
    }

    /**
     * Dispatch voice call (TTS) through Kavenegar.
     *
     * توجه: برای تماس صوتی، شماره ارسال‌کننده (caller ID)
     * باید در تنظیمات پنل کاوه‌نگار تنظیم شود و معمولاً
     * نباید به‌صورت پارامتر در API ارسال شود؛ در غیر این صورت
     * خطای «ارسال کننده نامعتبر است» (412) برمی‌گردد.
     */
    protected function sendVoiceCallNotification(?string $mobile, string $message): void
    {
        if (empty($mobile) || empty($message)) {
            return;
        }

        try {
            /** @var \Kavenegar\KavenegarApi $kavenegarApi */
            $kavenegarApi = app('kavenegar');

            // برای تماس صوتی، sender را در پارامترها ارسال نمی‌کنیم
            // و خط تماس (مثلاً 9982003438) را در پنل کاوه‌نگار
            // به‌عنوان خط پیش‌فرض تماس تنظیم می‌کنیم.
            $result = $kavenegarApi->CallMakeTTS($mobile, $message);

            Log::info('Kavenegar voice call sent (CallMakeTTS)', [
                'mobile' => $mobile,
                'result' => $result,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Kavenegar voice call failed', [
                'mobile' => $mobile,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Normalize Iranian mobile numbers to 09xxxxxxxxx format.
     */
    protected function normalizeIranianMobile(?string $mobile): ?string
    {
        if (empty($mobile)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $mobile);

        if (Str::startsWith($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (Str::startsWith($digits, '98')) {
            $digits = substr($digits, 2);
        }

        if (Str::startsWith($digits, '9') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        if (!Str::startsWith($digits, '09') || strlen($digits) !== 11) {
            return null;
        }

        return $digits;
    }

    /**
     * Send Order API (For Vue Component)
     *
     * @param Request $request
     * @param Post $restaurant
     * @return JsonResponse
     */
    public function sendOrderApi(Request $request, Post $restaurant)
    {
        return $this->sendOrder($request, $restaurant);
    }

    /**
     * Send Order OTP API
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendOrderOtpApi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => ['required', 'string']
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'شماره تلفن نامعتبر است'
            ], 422);
        }

        $phoneNumber = $this->normalizeIranianMobile($request->phone_number);
        if (!$phoneNumber) {
            return response()->json([
                'success' => false,
                'message' => 'شماره تلفن نامعتبر است'
            ], 422);
        }

        try {
            $code = random_int(100000, 999999);
            Cache::put('otp_' . $phoneNumber, $code, now()->addMinutes(10));

            $smsSent = app(SmsService::class)->sendOtp($phoneNumber, (string) $code, "کد تایید: $code");
            if (!$smsSent) {
                Log::error('Failed to send OTP SMS', ['mobile' => $phoneNumber]);
            }

            return response()->json([
                'success' => true,
                'message' => 'کد تایید ارسال شد'
            ]);
        } catch (\Throwable $e) {
            Log::error('OTP Send Error', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'خطا در ارسال کد'
            ], 500);
        }
    }

    /**
     * Verify Order OTP API
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyOrderOtpApi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6']
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'داده‌های نامعتبر'
            ], 422);
        }

        $phoneNumber = $this->normalizeIranianMobile($request->phone_number);
        if (!$phoneNumber) {
            return response()->json([
                'success' => false,
                'message' => 'شماره تلفن نامعتبر است'
            ], 422);
        }

        $storedCode = Cache::get('otp_' . $phoneNumber);

        if (!$storedCode || $storedCode != $request->code) {
            return response()->json([
                'success' => false,
                'message' => 'کد تایید نامعتبر است'
            ], 422);
        }

        Cache::forget('otp_' . $phoneNumber);

        return response()->json([
            'success' => true,
            'message' => 'تایید شد'
        ]);
    }

    /**
     * @return array{customer_name: string, phone: string}|null
     */
    private function openAccountCustomerFromRequest(Request $request): ?array
    {
        $payload = $request->input('open_account');
        if (!is_array($payload)) {
            return null;
        }

        $name = trim((string) ($payload['customer_name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));

        if ($name === '' && $phone === '') {
            return null;
        }

        return [
            'customer_name' => $name,
            'phone' => $phone,
        ];
    }
}
