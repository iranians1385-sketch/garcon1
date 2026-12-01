<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use App\Models\Post;
use App\Models\PostView;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the superadmin dashboard.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $allowedPeriods = [7, 30, 90];
        $requestedPeriod = (int) $request->query('period', 30);
        $period = in_array($requestedPeriod, $allowedPeriods, true) ? $requestedPeriod : 30;

        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $periodStart = $today->copy()->subDays($period - 1);
        $previousPeriodStart = $periodStart->copy()->subDays($period);
        $previousPeriodEnd = $periodStart->copy()->subSecond();

        $successfulTransactions = Transaction::where('status', Transaction::STATUS_SUCCESS);
        $totalEarnings = (clone $successfulTransactions)->sum('amount');
        $periodEarnings = (clone $successfulTransactions)
            ->whereBetween('created_at', [$periodStart, $now])
            ->sum('amount');
        $previousPeriodEarnings = (clone $successfulTransactions)
            ->whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])
            ->sum('amount');

        $totalPosts = Post::count();
        $periodPosts = Post::whereBetween('created_at', [$periodStart, $now])->count();
        $previousPeriodPosts = Post::whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])->count();

        $totalScans = PostView::count();
        $periodScans = PostView::whereBetween('date', [$periodStart, $now])->count();
        $previousPeriodScans = PostView::whereBetween('date', [$previousPeriodStart, $previousPeriodEnd])->count();

        $totalUsers = User::count();
        $periodUsers = User::whereBetween('created_at', [$periodStart, $now])->count();
        $previousPeriodUsers = User::whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])->count();

        $metric = static function ($total, $current, $previous) {
            return [
                'total' => $total,
                'current' => $current,
                'change' => $previous > 0 ? round((($current - $previous) / $previous) * 100, 1) : null,
            ];
        };

        $metrics = [
            'earnings' => $metric($totalEarnings, $periodEarnings, $previousPeriodEarnings),
            'restaurants' => $metric($totalPosts, $periodPosts, $previousPeriodPosts),
            'scans' => $metric($totalScans, $periodScans, $previousPeriodScans),
            'users' => $metric($totalUsers, $periodUsers, $previousPeriodUsers),
        ];

        $dates = collect();
        $date = $periodStart->copy();
        while ($date->lte($today)) {
            $dates->put($date->format('Y-m-d'), 0);
            $date->addDay();
        }

        $earningsByDay = (clone $successfulTransactions)
            ->whereBetween('created_at', [$periodStart, $now])
            ->selectRaw('DATE(created_at) as date, SUM(amount) as sum')
            ->groupBy('date')
            ->pluck('sum', 'date');
        $usersByDay = User::whereBetween('created_at', [$periodStart, $now])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        $earningsByDay = $dates->merge($earningsByDay);
        $usersByDay = $dates->merge($usersByDay);

        $chartLabels = [];
        $earningsData = [];
        $usersData = [];
        foreach ($dates as $key => $value) {
            $chartLabels[] = date_formating($key, 'd M');
            $earningsData[] = round((float) ($earningsByDay[$key] ?? 0), 2);
            $usersData[] = (int) ($usersByDay[$key] ?? 0);
        }

        $earningData = [
            'labels' => $chartLabels,
            'data' => $earningsData,
            'max' => max($earningsData) > 9 ? max($earningsData) + 2 : 10,
        ];
        $usersChartData = [
            'labels' => $chartLabels,
            'data' => $usersData,
            'max' => max($usersData) > 9 ? max($usersData) + 2 : 10,
        ];

        $pendingTransactions = Transaction::where('status', Transaction::STATUS_PENDING)->count();
        $newDemoRequests = DemoRequest::where('status', DemoRequest::STATUS_NEW)->count();

        $recentTransactions = Transaction::with('user')
            ->whereIn('status', [Transaction::STATUS_SUCCESS, Transaction::STATUS_PENDING])
            ->whereHas('user')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $recentUsers = User::orderByDesc('created_at')->limit(5)->get();
        $recentDemoRequests = DemoRequest::orderByDesc('created_at')->limit(5)->get();

        $recentActivity = collect()
            ->concat($recentTransactions->map(static function (Transaction $transaction) {
                return [
                    'type' => 'transaction',
                    'title' => $transaction->product_name ?: 'تراکنش',
                    'description' => $transaction->user->name.' · '.price_symbol_format($transaction->amount),
                    'date' => $transaction->created_at,
                    'url' => route('admin.transactions.show', $transaction->id),
                ];
            }))
            ->concat($recentUsers->map(static function (User $user) {
                return [
                    'type' => 'user',
                    'title' => 'ثبت‌نام کاربر جدید',
                    'description' => $user->name,
                    'date' => $user->created_at,
                    'url' => route('admin.users.edit', $user->id),
                ];
            }))
            ->concat($recentDemoRequests->map(static function (DemoRequest $demoRequest) {
                return [
                    'type' => 'request',
                    'title' => 'درخواست جدید',
                    'description' => collect([
                        $demoRequest->name,
                        $demoRequest->subject ?: $demoRequest->phone,
                    ])->filter()->implode(' · '),
                    'date' => $demoRequest->created_at,
                    'url' => route('admin.demo-requests.index'),
                ];
            }))
            ->sortByDesc('date')
            ->take(8)
            ->values();

        return view('admin.dashboard.index', compact(
            'period',
            'metrics',
            'earningData',
            'usersChartData',
            'pendingTransactions',
            'newDemoRequests',
            'recentActivity'
        ));
    }
}
