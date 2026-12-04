<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\People\AssistController;
use App\Models\PostView;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DashboardController extends Controller
{
    private $permissions = [
        'owner' => 'مالک',
        'accountant' => 'حسابدار',
        'receiver' => 'کارمند',
        'waiter' => 'گارسون',
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Display the page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {

        $user = request()->user();

        if ($user->isCommunityPartner()) {
            return app(AssistController::class)->dashboard(request());
        }

        if ($user->isWaiter()) {
            return redirect()->route('garcon.floor');
        }

        if (!$user->hasPermission('dashboard.view') && $user->hasPermission('orders.view')) {
            return redirect()->route('venues.orders');
        }

        abort_unless($user->hasPermission('dashboard.view'), 403);

        $chartDays = 14;
        $rangeStart = Carbon::now()->subDays($chartDays)->startOfDay();
        $rangeEnd = Carbon::now()->endOfDay();

        $days = [];
        $scans = [];
        
        // ساخت آرایه روزها از امروز تا ۱۴ روز قبل
        for ($date = $rangeStart->copy(); $date->lte($rangeEnd); $date->addDay()) {
            $jDate = \Morilog\Jalali\Jalalian::fromCarbon($date);
            $dayKey = $jDate->format('d M');
            $days[] = $dayKey;
            $scans[$dayKey] = 0;
        }

        $post_ids = [];
        foreach ( request()->user()->posts as $post ) {
            $post_ids[] = $post->id;
        }

        if (!empty($post_ids)) {
            $post_scans = PostView::whereIn('post_id', $post_ids)
                ->whereBetween('date', [$rangeStart, $rangeEnd])
                ->selectRaw('DATE(date) as created, COUNT(1) as scans')
                ->groupBy('created')
                ->orderBy('created', 'ASC')
                ->get();

            // لاگ برای دیباگ (فقط در حالت development)
            if (config('app.debug')) {
                Log::info('Dashboard scans data', [
                    'total_records' => $post_scans->count(),
                    'range_start' => $rangeStart->format('Y-m-d H:i:s'),
                    'range_end' => $rangeEnd->format('Y-m-d H:i:s'),
                    'post_ids' => $post_ids,
                    'scans_data' => $post_scans->toArray()
                ]);
            }

            foreach ($post_scans as $data) {
                // تبدیل تاریخ میلادی به شمسی با همان فرمت
                try {
                    // اطمینان از اینکه تاریخ به درستی parse شود
                    // DATE() در MySQL تاریخ را به صورت Y-m-d برمی‌گرداند
                    $carbonDate = Carbon::createFromFormat('Y-m-d', $data->created)->startOfDay();
                    $jDate = \Morilog\Jalali\Jalalian::fromCarbon($carbonDate);
                    $dayKey = $jDate->format('d M');
                    
                    // فقط اگر کلید وجود داشت، مقدار را تنظیم کن
                    if (isset($scans[$dayKey])) {
                        $scans[$dayKey] = (int)$data->scans;
                        if (config('app.debug')) {
                            Log::debug('Mapped scan data', [
                                'gregorian' => $data->created,
                                'jalali' => $dayKey,
                                'scans' => $data->scans
                            ]);
                        }
                    } else {
                        if (config('app.debug')) {
                            Log::warning('Day key not found in scans array', [
                                'day_key' => $dayKey,
                                'gregorian' => $data->created,
                                'available_keys_sample' => array_slice(array_keys($scans), 0, 5)
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    // اگر فرمت اول کار نکرد، از parse استفاده کن
                    try {
                        $carbonDate = Carbon::parse($data->created)->startOfDay();
                        $jDate = \Morilog\Jalali\Jalalian::fromCarbon($carbonDate);
                        $dayKey = $jDate->format('d M');
                        
                        if (isset($scans[$dayKey])) {
                            $scans[$dayKey] = (int)$data->scans;
                        }
                    } catch (\Exception $e2) {
                        Log::error('Error converting date in dashboard: ' . $e2->getMessage(), [
                            'created' => $data->created,
                            'original_error' => $e->getMessage()
                        ]);
                    }
                }
            }
        }
        
        // تبدیل به آرایه مرتب شده بر اساس ترتیب $days
        $scans = array_map(function($day) use ($scans) {
            return $scans[$day] ?? 0;
        }, $days);

        return Inertia::render('User/Dashboard', [
            'data' => [
                'labels' => $days,
                'series' => $scans,
                'themeColor' => $settings->theme_color ?? '#22c55e',
            ],
            'labels' => [
                'monthLabel' => ___('Last 14 Days Scans'),
                'chartLabel' => ___('Scans'),
                'todayLabel' => ___('Today'),
            ],
        ]);
    }
}
