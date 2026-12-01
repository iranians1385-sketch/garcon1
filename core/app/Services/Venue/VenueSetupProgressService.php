<?php

namespace App\Services\Venue;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Post;
use App\Models\PostOption;

class VenueSetupProgressService
{
    public const STEP_IDENTITY = 'identity';
    public const STEP_BRANDING = 'branding';
    public const STEP_MENU_STRUCTURE = 'menu_structure';
    public const STEP_MENU_ITEMS = 'menu_items';
    public const STEP_QR = 'qr_code';
    public const STEP_PREVIEW = 'public_preview';

    /**
     * @return array{
     *   steps: list<array>,
     *   completed: int,
     *   total: int,
     *   percent: int,
     *   is_complete: bool,
     *   next_step: array|null,
     *   summary: string,
     *   headline: string,
     *   remaining_required: int,
     *   phases: list<array{key: string, title: string, done: int, total: int}>
     * }
     */
    public function forVenue(Post $restaurant): array
    {
        $context = $this->gatherContext($restaurant);
        $steps = $this->buildSteps($restaurant, $context);
        $steps = $this->applyStepStates($steps);

        $required = array_values(array_filter($steps, fn (array $step) => !($step['optional'] ?? false)));
        $completed = count(array_filter($required, fn (array $step) => $step['done']));
        $total = count($required);
        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 100;
        $isComplete = $completed >= $total;
        $nextStep = $this->resolveNextStep($steps);
        $remaining = max(0, $total - $completed);

        return [
            'steps' => $steps,
            'completed' => $completed,
            'total' => $total,
            'percent' => $percent,
            'is_complete' => $isComplete,
            'next_step' => $nextStep,
            'summary' => $this->buildSummary($percent, $remaining, $nextStep, $isComplete, $context),
            'headline' => $this->buildHeadline($isComplete, $nextStep, $remaining),
            'remaining_required' => $remaining,
            'phases' => $this->buildPhases($steps),
            'context' => [
                'mode' => $context['mode'],
                'category_count' => $context['category_count'],
                'item_count' => $context['item_count'],
                'has_logo' => $context['has_logo'],
                'has_qr' => $context['has_qr'],
            ],
        ];
    }

    /**
     * Compact payload for venue list cards.
     *
     * @return array<string, mixed>
     */
    public function forVenueCard(Post $restaurant): array
    {
        $progress = $this->forVenue($restaurant);
        $next = $progress['next_step'];

        return [
            'percent' => $progress['percent'],
            'is_complete' => $progress['is_complete'],
            'completed' => $progress['completed'],
            'total' => $progress['total'],
            'summary' => $progress['summary'],
            'headline' => $progress['headline'],
            'remaining_required' => $progress['remaining_required'],
            'next_step' => $next ? $this->compactStep($next) : null,
        ];
    }

    /**
     * Contextual coach for a specific owner page (menu / qr / edit).
     *
     * @return array<string, mixed>|null
     */
    public function coachForPage(Post $restaurant, string $page): ?array
    {
        $progress = $this->forVenue($restaurant);
        if ($progress['is_complete']) {
            return null;
        }

        $next = $progress['next_step'];
        if (!$next) {
            return null;
        }

        $pageSteps = match ($page) {
            'menu' => [self::STEP_MENU_STRUCTURE, self::STEP_MENU_ITEMS],
            'qr' => [self::STEP_QR],
            'edit' => [self::STEP_IDENTITY, self::STEP_BRANDING],
            default => [],
        };

        $relevantDone = true;
        foreach ($progress['steps'] as $step) {
            if (in_array($step['key'], $pageSteps, true) && !($step['optional'] ?? false) && !$step['done']) {
                $relevantDone = false;
                break;
            }
        }

        $onThisPage = in_array($next['key'], $pageSteps, true);

        if ($onThisPage) {
            return [
                'tone' => 'action',
                'title' => sprintf('گام فعلی: %s', $next['title']),
                'description' => $next['hint'] ?: $next['description'],
                'cta' => $next['cta'],
                'cta_href' => null,
                'secondary_label' => 'راهنمای کامل',
                'secondary_href' => route('venues.setup', $restaurant),
                'percent' => $progress['percent'],
                'step_key' => $next['key'],
                'evidence' => $next['evidence'] ?? null,
            ];
        }

        if ($relevantDone && $next) {
            return [
                'tone' => 'success',
                'title' => 'این بخش آماده است',
                'description' => sprintf('گام بعدی: %s — %s', $next['title'], $next['hint'] ?: $next['description']),
                'cta' => $next['cta'],
                'cta_href' => $next['href'],
                'secondary_label' => 'راهنمای کامل',
                'secondary_href' => route('venues.setup', $restaurant),
                'percent' => $progress['percent'],
                'step_key' => $next['key'],
                'evidence' => $next['evidence'] ?? null,
            ];
        }

        return [
            'tone' => 'info',
            'title' => $progress['headline'],
            'description' => $progress['summary'],
            'cta' => $next['cta'] ?? 'ادامه راه‌اندازی',
            'cta_href' => $next['href'] ?? route('venues.setup', $restaurant),
            'secondary_label' => 'راهنمای کامل',
            'secondary_href' => route('venues.setup', $restaurant),
            'percent' => $progress['percent'],
            'step_key' => $next['key'] ?? null,
            'evidence' => $next['evidence'] ?? null,
        ];
    }

    public function markQrDone(Post $restaurant): void
    {
        PostOption::updatePostOption($restaurant->id, 'onboarding_qr_done', 1);
    }

    public function markPreviewSeen(Post $restaurant): void
    {
        PostOption::updatePostOption($restaurant->id, 'onboarding_preview_seen', 1);
    }

    /**
     * @return array<string, mixed>
     */
    private function gatherContext(Post $restaurant): array
    {
        $businessTypeService = app(VenueBusinessTypeService::class);
        $mode = $businessTypeService->resolveMenuUxMode($restaurant);
        $hasCategories = $this->hasMeaningfulMenuStructure($restaurant, $mode, $businessTypeService);
        $categoryCount = $this->countMeaningfulCategories($restaurant, $mode, $businessTypeService);
        $itemCount = (int) Menu::where('restaurant_id', $restaurant->id)->count();
        $pricedItemCount = (int) Menu::where('restaurant_id', $restaurant->id)
            ->where(function ($q) {
                $q->where('price', '>', 0)->orWhereNotNull('price');
            })
            ->count();

        $hasLogo = !empty($restaurant->main_image) && $restaurant->main_image !== 'default.png';
        $qrImage = PostOption::getPostOption($restaurant->id, 'qr_image', null);
        $qrFlag = (bool) PostOption::getPostOption($restaurant->id, 'onboarding_qr_done', false);
        $hasQr = $qrFlag || (!empty($qrImage) && $qrImage !== 'default.png');
        $previewSeen = (int) ($restaurant->views_count ?? 0) > 0
            || (bool) PostOption::getPostOption($restaurant->id, 'onboarding_preview_seen', false);

        return [
            'mode' => $mode,
            'has_categories' => $hasCategories,
            'category_count' => $categoryCount,
            'item_count' => $itemCount,
            'priced_item_count' => $pricedItemCount,
            'has_logo' => $hasLogo,
            'has_qr' => $hasQr,
            'preview_seen' => $previewSeen,
            'business_type' => $businessTypeService->resolve($restaurant),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return list<array<string, mixed>>
     */
    private function buildSteps(Post $restaurant, array $context): array
    {
        $mode = $context['mode'];
        $structure = $this->structureCopy($mode, $context['category_count']);
        $itemHint = $context['item_count'] === 0
            ? 'اولین آیتم را با نام و قیمت اضافه کنید تا منو برای مشتری دیده شود.'
            : sprintf('تا الان %s آیتم دارید — برای شروع کافی است.', $this->fa($context['item_count']));

        $menuHref = route('venues.menu', $restaurant) . '?setup=1';
        $qrHref = route('venues.qrbuilder', $restaurant) . '?setup=1';
        $editHref = route('venues.edit', $restaurant) . '?setup=1';
        $previewHref = route('publicView', $restaurant->slug);

        return [
            [
                'key' => self::STEP_IDENTITY,
                'phase' => 'base',
                'title' => 'ساخت مجموعه',
                'description' => 'نام، نوع کسب‌وکار و قالب منو ثبت شد.',
                'hint' => 'پایه مجموعه آماده است؛ می‌توانید بعداً جزئیات را ویرایش کنید.',
                'done' => true,
                'href' => $editHref,
                'cta' => 'ویرایش اطلاعات',
                'icon' => 'bx bx-store',
                'optional' => false,
                'minutes' => 1,
                'requires' => [],
                'evidence' => $restaurant->title,
                'page' => 'edit',
            ],
            [
                'key' => self::STEP_BRANDING,
                'phase' => 'base',
                'title' => 'لوگو و هویت بصری',
                'description' => 'لوگوی مجموعه را اضافه کنید تا منو و QR حرفه‌ای‌تر دیده شوند.',
                'hint' => 'لوگوی مربعی با پس‌زمینه ساده بهترین نتیجه را می‌دهد.',
                'done' => (bool) $context['has_logo'],
                'href' => $editHref,
                'cta' => $context['has_logo'] ? 'ویرایش لوگو' : 'افزودن لوگو',
                'icon' => 'bx bx-image',
                'optional' => true,
                'minutes' => 2,
                'requires' => [self::STEP_IDENTITY],
                'evidence' => $context['has_logo'] ? 'لوگو ثبت شده' : 'بدون لوگو',
                'page' => 'edit',
            ],
            [
                'key' => self::STEP_MENU_STRUCTURE,
                'phase' => 'menu',
                'title' => $structure['title'],
                'description' => $structure['description'],
                'hint' => $structure['hint'],
                'done' => (bool) $context['has_categories'],
                'href' => $menuHref,
                'cta' => $structure['cta'],
                'icon' => 'bx bx-category',
                'optional' => false,
                'minutes' => 3,
                'requires' => [self::STEP_IDENTITY],
                'evidence' => $context['category_count'] > 0
                    ? sprintf('%s مورد ساخته شده', $this->fa($context['category_count']))
                    : 'هنوز چیزی ساخته نشده',
                'page' => 'menu',
            ],
            [
                'key' => self::STEP_MENU_ITEMS,
                'phase' => 'menu',
                'title' => 'آیتم‌های منو',
                'description' => 'حداقل یک آیتم واقعی با قیمت به منو اضافه کنید.',
                'hint' => $itemHint,
                'done' => $context['item_count'] > 0,
                'href' => $menuHref,
                'cta' => 'افزودن آیتم',
                'icon' => 'bx bx-food-menu',
                'optional' => false,
                'minutes' => 5,
                'requires' => [self::STEP_MENU_STRUCTURE],
                'evidence' => $context['item_count'] > 0
                    ? sprintf('%s آیتم در منو', $this->fa($context['item_count']))
                    : 'منو خالی است',
                'page' => 'menu',
            ],
            [
                'key' => self::STEP_QR,
                'phase' => 'launch',
                'title' => 'کد QR منو',
                'description' => 'یک‌بار وارد صفحه ساخت QR شوید تا این گام تکمیل شود؛ بعد می‌توانید ذخیره و دانلود کنید.',
                'hint' => 'با ورود به صفحه QR این مرحله تأیید می‌شود.',
                'done' => (bool) $context['has_qr'],
                'href' => $qrHref,
                'cta' => 'مشاهده و ساخت QR',
                'icon' => 'bx bx-qr',
                'optional' => false,
                'minutes' => 3,
                'requires' => [self::STEP_MENU_ITEMS],
                'evidence' => $context['has_qr'] ? 'صفحه QR باز شده' : 'هنوز وارد صفحه QR نشده‌اید',
                'page' => 'qr',
            ],
            [
                'key' => self::STEP_PREVIEW,
                'phase' => 'launch',
                'title' => 'بازدید نهایی مثل مشتری',
                'description' => 'منو را از لینک عمومی باز کنید و ظاهر، قیمت و دسته‌ها را چک کنید.',
                'hint' => 'ترجیحاً از گوشی خودتان یک‌بار منو را باز کنید.',
                'done' => (bool) $context['preview_seen'],
                'href' => $previewHref,
                'cta' => 'مشاهده منوی عمومی',
                'icon' => 'bx bx-mobile-alt',
                'optional' => true,
                'minutes' => 2,
                'requires' => [self::STEP_MENU_ITEMS],
                'evidence' => $context['preview_seen'] ? 'بازدید ثبت شده' : 'هنوز بازدید نشده',
                'page' => 'preview',
                'external' => true,
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @return list<array<string, mixed>>
     */
    private function applyStepStates(array $steps): array
    {
        $doneMap = [];
        foreach ($steps as $step) {
            $doneMap[$step['key']] = (bool) $step['done'];
        }

        $refined = [];
        foreach ($steps as $step) {
            $locked = false;
            $missingTitle = null;
            foreach ($step['requires'] ?? [] as $req) {
                if (empty($doneMap[$req])) {
                    $locked = true;
                    $missingTitle = $this->titleForKey($steps, $req);
                    break;
                }
            }

            if ($step['done']) {
                $step['status'] = 'done';
                $step['locked'] = false;
                $step['blocked_reason'] = null;
            } elseif ($locked) {
                $step['status'] = 'locked';
                $step['locked'] = true;
                $step['blocked_reason'] = $missingTitle
                    ? sprintf('اول «%s» را کامل کنید.', $missingTitle)
                    : 'گام‌های قبلی را کامل کنید.';
            } else {
                $step['status'] = 'upcoming';
                $step['locked'] = false;
                $step['blocked_reason'] = null;
            }

            $refined[] = $step;
        }

        // Prefer first incomplete required unlocked step as current.
        $currentIndex = null;
        foreach ($refined as $index => $step) {
            if (!$step['done'] && !($step['optional'] ?? false) && !($step['locked'] ?? false)) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex === null) {
            foreach ($refined as $index => $step) {
                if (!$step['done'] && !($step['locked'] ?? false)) {
                    $currentIndex = $index;
                    break;
                }
            }
        }

        if ($currentIndex !== null) {
            $refined[$currentIndex]['status'] = 'current';
        }

        return $refined;
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function resolveNextStep(array $steps): ?array
    {
        foreach ($steps as $step) {
            if (!($step['optional'] ?? false) && !$step['done'] && !($step['locked'] ?? false)) {
                return $step;
            }
        }

        foreach ($steps as $step) {
            if (!($step['optional'] ?? false) && !$step['done']) {
                return $step;
            }
        }

        foreach ($steps as $step) {
            if (($step['optional'] ?? false) && !$step['done'] && !($step['locked'] ?? false)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @return list<array{key: string, title: string, done: int, total: int}>
     */
    private function buildPhases(array $steps): array
    {
        $titles = [
            'base' => 'پایه',
            'menu' => 'منو',
            'launch' => 'انتشار',
        ];

        $phases = [];
        foreach ($titles as $key => $title) {
            $phaseSteps = array_values(array_filter(
                $steps,
                fn (array $step) => ($step['phase'] ?? '') === $key && !($step['optional'] ?? false)
            ));
            if (!$phaseSteps) {
                $phaseSteps = array_values(array_filter(
                    $steps,
                    fn (array $step) => ($step['phase'] ?? '') === $key
                ));
            }
            if (!$phaseSteps) {
                continue;
            }
            $done = count(array_filter($phaseSteps, fn (array $s) => $s['done']));
            $phases[] = [
                'key' => $key,
                'title' => $title,
                'done' => $done,
                'total' => count($phaseSteps),
            ];
        }

        return $phases;
    }

    private function buildHeadline(bool $isComplete, ?array $nextStep, int $remaining): string
    {
        if ($isComplete) {
            return 'مجموعه آماده است';
        }

        if ($nextStep) {
            return sprintf('الان: %s', $nextStep['title']);
        }

        return $remaining > 0
            ? sprintf('%s گام باقی مانده', $this->fa($remaining))
            : 'راه‌اندازی را ادامه دهید';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function buildSummary(int $percent, int $remaining, ?array $nextStep, bool $isComplete, array $context): string
    {
        if ($isComplete) {
            return 'منو و QR آماده‌اند. می‌توانید لینک عمومی را با مشتری‌ها به اشتراک بگذارید.';
        }

        if ($nextStep) {
            $hint = $nextStep['hint'] ?: $nextStep['description'];

            return $hint;
        }

        if ($percent <= 25) {
            return 'شروع خوبی بود؛ منو را بسازید تا مجموعه زنده شود.';
        }

        return $remaining === 1
            ? 'فقط یک گام تا آماده‌شدن مانده است.'
            : sprintf('%s گام تا آماده‌شدن مانده است.', $this->fa($remaining));
    }

    /**
     * @return array{title: string, description: string, hint: string, cta: string}
     */
    private function structureCopy(string $mode, int $categoryCount): array
    {
        return match ($mode) {
            VenueBusinessTypeService::MODE_COUNTERS => [
                'title' => 'پیشخوان‌ها',
                'description' => 'حداقل یک پیشخوان بسازید (مثلاً آشپزخانه، بار، شیرینی) تا سفارش‌ها جدا شوند.',
                'hint' => $categoryCount > 0
                    ? 'پیشخوان دارید؛ در صورت نیاز پیشخوان بعدی را اضافه کنید.'
                    : 'با ساخت اولین پیشخوان، ساختار مجموعه شکل می‌گیرد.',
                'cta' => 'ساخت پیشخوان',
            ],
            VenueBusinessTypeService::MODE_SIMPLE => [
                'title' => 'دسته‌بندی منو',
                'description' => 'دسته‌هایی مثل نوشیدنی، غذای اصلی یا دسر بسازید.',
                'hint' => $categoryCount > 0
                    ? sprintf('%s دسته دارید — برای شروع کافی است.', $this->fa($categoryCount))
                    : 'با ۲–۳ دسته شروع کنید؛ بعداً می‌توانید بیشتر اضافه کنید.',
                'cta' => 'افزودن دسته',
            ],
            default => [
                'title' => 'ساختار منو',
                'description' => 'حداقل یک دسته‌بندی برای منوی دیجیتال اضافه کنید.',
                'hint' => 'ساختار منو پایهٔ نمایش به مشتری است.',
                'cta' => 'افزودن دسته',
            ],
        };
    }

    private function hasMeaningfulMenuStructure(
        Post $restaurant,
        string $mode,
        VenueBusinessTypeService $businessTypeService
    ): bool {
        if ($mode === VenueBusinessTypeService::MODE_SIMPLE) {
            $defaultCounterId = $businessTypeService->defaultCounterId($restaurant);
            if (!$defaultCounterId) {
                return false;
            }

            return MenuCategory::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('parent', $defaultCounterId)
                ->exists();
        }

        if ($mode === VenueBusinessTypeService::MODE_COUNTERS) {
            return MenuCategory::query()
                ->where('restaurant_id', $restaurant->id)
                ->where(function ($query) {
                    $query->whereNull('parent')->orWhere('parent', 0);
                })
                ->exists();
        }

        return MenuCategory::where('restaurant_id', $restaurant->id)->exists();
    }

    private function countMeaningfulCategories(
        Post $restaurant,
        string $mode,
        VenueBusinessTypeService $businessTypeService
    ): int {
        if ($mode === VenueBusinessTypeService::MODE_SIMPLE) {
            $defaultCounterId = $businessTypeService->defaultCounterId($restaurant);
            if (!$defaultCounterId) {
                return 0;
            }

            return (int) MenuCategory::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('parent', $defaultCounterId)
                ->count();
        }

        if ($mode === VenueBusinessTypeService::MODE_COUNTERS) {
            return (int) MenuCategory::query()
                ->where('restaurant_id', $restaurant->id)
                ->where(function ($query) {
                    $query->whereNull('parent')->orWhere('parent', 0);
                })
                ->count();
        }

        return (int) MenuCategory::where('restaurant_id', $restaurant->id)->count();
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function titleForKey(array $steps, ?string $key): ?string
    {
        if (!$key) {
            return null;
        }

        foreach ($steps as $step) {
            if ($step['key'] === $key) {
                return $step['title'];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array<string, mixed>
     */
    private function compactStep(array $step): array
    {
        return [
            'key' => $step['key'],
            'title' => $step['title'],
            'hint' => $step['hint'] ?? $step['description'],
            'description' => $step['description'],
            'href' => $step['href'],
            'cta' => $step['cta'],
            'icon' => $step['icon'],
            'optional' => (bool) ($step['optional'] ?? false),
            'minutes' => $step['minutes'] ?? null,
            'evidence' => $step['evidence'] ?? null,
            'status' => $step['status'] ?? null,
            'locked' => (bool) ($step['locked'] ?? false),
            'blocked_reason' => $step['blocked_reason'] ?? null,
            'external' => (bool) ($step['external'] ?? false),
        ];
    }

    private function fa(int $number): string
    {
        return number_format($number);
    }
}
