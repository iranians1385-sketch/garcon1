<?php

namespace App\Http\Middleware;

use App\Models\Post;
use App\Services\Venue\VenueSetupProgressService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Defines the props that are shared by default.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function share(Request $request): array
    {
        $baseUrl = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');
        $toAbsolute = static function (?string $path) use ($baseUrl): ?string {
            if (!$path) {
                return null;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            return $baseUrl.'/'.ltrim($path, '/');
        };

        $user = $request->user();
        $userImage = $user?->image;

        $siteLogo = config('settings.site_logo');
        $siteAdminLogo = config('settings.site_admin_logo');
        $siteFavicon = config('settings.site_favicon');

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name ?? null,
                    'image' => $userImage ?? null,
                    'image_url' => $toAbsolute($userImage ? 'storage/profile/'.$userImage : null),
                    'default_image_url' => $toAbsolute('storage/profile/default_user.png'),
                    'permission' => $user->permission ?? null,
                    'user_type' => $user->user_type ?? null,
                    'is_sales_rep' => $user->isSalesRep(),
                    'is_waiter' => $user->isWaiter(),
                    'is_admin' => $user->isAdmin(),
                    'permissions' => $user->businessPermissions(),
                    'role_label' => $user->primaryRoleLabel(),
                ] : null,
            ],
            'settings' => [
                'site_title' => config('settings.site_title'),
                'site_logo' => $siteLogo,
                'site_logo_url' => $toAbsolute($siteLogo ? 'storage/logo/'.$siteLogo : null),
                'site_admin_logo' => $siteAdminLogo,
                'site_admin_logo_url' => $toAbsolute($siteAdminLogo ? 'storage/logo/'.$siteAdminLogo : null),
                'site_favicon' => $siteFavicon,
                'site_favicon_url' => $toAbsolute($siteFavicon ? 'storage/logo/'.$siteFavicon : null),
            ],
            'locale' => get_lang(),
            'flash' => [
                'success' => $request->session()->get('success')
                    ?? ($request->session()->get('quick_alert_type') === 'success'
                        ? $request->session()->get('quick_alert_message')
                        : null),
                'error' => $request->session()->get('error')
                    ?? ($request->session()->get('quick_alert_type') === 'error'
                        ? $request->session()->get('quick_alert_message')
                        : null),
            ],
            'smsCredit' => $this->sharedSmsCredit($user),
            'venueSetupReminder' => $this->sharedVenueSetupReminder($user),
            'adminPanel' => $user && $user->isAdmin() ? [
                'dashboardUrl' => route('admin.dashboard'),
            ] : null,
        ]);
    }

    protected function sharedSmsCredit($user): ?array
    {
        if (!$user) {
            return null;
        }

        $canManage = $user->hasPermission('sms_credit.manage');
        $balance = (int) ($user->sms_credit_balance ?? 0);
        $charsPerUnit = max(1, (int) (config('settings.sms_chars_per_unit') ?: 64));
        $threshold = max(0, (int) (config('settings.sms_low_balance_threshold') ?: 400));

        return [
            'balance' => $balance,
            'depleted' => $canManage && $balance === 0,
            'low' => $canManage && $balance > 0 && $balance <= $threshold,
            'threshold' => $threshold,
            'charsPerUnit' => $charsPerUnit,
            'rechargeUrl' => $canManage ? route('sms-credit.index') : null,
            'canManage' => $canManage,
        ];
    }

    protected function sharedVenueSetupReminder($user): ?array
    {
        if (!$user || (!$user->hasPermission('restaurants.manage') && !$user->hasPermission('restaurants.create'))) {
            return null;
        }

        $ownedVenues = Post::where('user_id', $user->id)
            ->withCount('views')
            ->latest()
            ->get();

        if ($ownedVenues->isEmpty()) {
            return null;
        }

        $service = app(VenueSetupProgressService::class);
        $incomplete = $ownedVenues
            ->map(function (Post $venue) use ($service) {
                $progress = $service->forVenueCard($venue);
                if ($progress['is_complete']) {
                    return null;
                }

                return [
                    'venue' => $venue,
                    'progress' => $progress,
                ];
            })
            ->filter()
            ->sortBy(fn (array $row) => $row['progress']['percent'])
            ->values();

        if ($incomplete->isEmpty()) {
            return null;
        }

        $focus = $incomplete->first();
        $venue = $focus['venue'];
        $progress = $focus['progress'];
        $next = $progress['next_step'] ?? null;

        return [
            'id' => $venue->id,
            'title' => $venue->title,
            'percent' => $progress['percent'],
            'href' => $next['href'] ?? route('venues.setup', $venue),
            'cta' => $next['cta'] ?? 'ادامه راه‌اندازی',
            'next_title' => $next['title'] ?? null,
            'summary' => $progress['summary'] ?? null,
            'incomplete_count' => $incomplete->count(),
        ];
    }
}
