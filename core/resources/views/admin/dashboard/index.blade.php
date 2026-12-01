@extends('admin.layouts.main')
@section('title', 'داشبورد')
@section('content')
    @php
        $periodLabels = [7 => '۷ روز', 30 => '۳۰ روز', 90 => '۹۰ روز'];
        $cards = [
            [
                'key' => 'earnings',
                'title' => 'درآمد موفق',
                'total' => price_symbol_format($metrics['earnings']['total']),
                'current' => price_symbol_format($metrics['earnings']['current']),
                'icon' => 'icon-feather-dollar-sign',
                'tone' => 'revenue',
            ],
            [
                'key' => 'users',
                'title' => 'کاربران',
                'total' => number_format($metrics['users']['total']),
                'current' => number_format($metrics['users']['current']),
                'icon' => 'icon-feather-users',
                'tone' => 'users',
            ],
            [
                'key' => 'restaurants',
                'title' => 'رستوران‌ها',
                'total' => number_format($metrics['restaurants']['total']),
                'current' => number_format($metrics['restaurants']['current']),
                'icon' => 'icon-feather-briefcase',
                'tone' => 'restaurants',
            ],
            [
                'key' => 'scans',
                'title' => 'بازدید منوها',
                'total' => number_format($metrics['scans']['total']),
                'current' => number_format($metrics['scans']['current']),
                'icon' => 'icon-feather-eye',
                'tone' => 'scans',
            ],
        ];
    @endphp

    <div class="superadmin-dashboard" dir="{{ current_language()->direction ?? 'rtl' }}">
        <section class="dashboard-welcome">
            <div class="dashboard-welcome-copy">
                <span class="dashboard-eyebrow">مرکز مدیریت گارچن</span>
                <h1>وضعیت کسب‌وکار</h1>
                <p>رشد، وضعیت مالی و مواردی را که همین حالا نیاز به پیگیری دارند یک‌جا ببینید.</p>
            </div>
            <div class="dashboard-period">
                <span class="dashboard-period-label">بازهٔ گزارش</span>
                <nav class="dashboard-period-options" aria-label="بازهٔ گزارش">
                    @foreach ($periodLabels as $value => $label)
                        <a href="{{ route('admin.dashboard', ['period' => $value]) }}"
                           class="{{ $period === $value ? 'is-active' : '' }}"
                           @if ($period === $value) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
                <span class="dashboard-updated">به‌روزرسانی: {{ date_formating(now()->toDateString(), 'd M Y') }}</span>
            </div>
        </section>

        <section class="dashboard-section" aria-labelledby="dashboard-summary-title">
            <div class="dashboard-section-heading">
                <div>
                    <h2 id="dashboard-summary-title">شاخص‌های کلیدی</h2>
                    <p>مجموع کل و تغییرات در {{ $periodLabels[$period] }} اخیر</p>
                </div>
            </div>

            <div class="dashboard-metrics">
                @foreach ($cards as $card)
                    @php
                        $metric = $metrics[$card['key']];
                        $change = $metric['change'];
                    @endphp
                    <article class="dashboard-metric dashboard-metric--{{ $card['tone'] }}">
                        <div class="dashboard-metric-top">
                            <span class="dashboard-metric-icon"><i class="{{ $card['icon'] }}" aria-hidden="true"></i></span>
                            @if ($change === null)
                                <span class="dashboard-trend dashboard-trend--neutral">مبنای مقایسه ندارد</span>
                            @elseif ($change > 0)
                                <span class="dashboard-trend dashboard-trend--up">
                                    <i class="icon-feather-trending-up" aria-hidden="true"></i>
                                    {{ number_format(abs($change), 1) }}٪
                                </span>
                            @elseif ($change < 0)
                                <span class="dashboard-trend dashboard-trend--down">
                                    <i class="icon-feather-trending-down" aria-hidden="true"></i>
                                    {{ number_format(abs($change), 1) }}٪
                                </span>
                            @else
                                <span class="dashboard-trend dashboard-trend--neutral">بدون تغییر</span>
                            @endif
                        </div>
                        <h3>{{ $card['title'] }}</h3>
                        <strong class="dashboard-metric-total">{{ $card['total'] }}</strong>
                        <div class="dashboard-metric-foot">
                            <span>{{ $card['current'] }}</span>
                            <span>در {{ $periodLabels[$period] }} اخیر</span>
                        </div>
                        <small>درصد تغییر نسبت به بازهٔ قبل</small>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="dashboard-section" aria-labelledby="dashboard-actions-title">
            <div class="dashboard-section-heading">
                <div>
                    <h2 id="dashboard-actions-title">نیازمند پیگیری</h2>
                    <p>موارد باز را بررسی کنید تا فرصت یا درخواست مهمی از دست نرود.</p>
                </div>
            </div>
            <div class="dashboard-action-grid">
                <a class="dashboard-action-card" href="{{ route('admin.demo-requests.index', ['status' => 'new']) }}">
                    <span class="dashboard-action-icon dashboard-action-icon--amber"><i class="icon-feather-message-square" aria-hidden="true"></i></span>
                    <span class="dashboard-action-copy">
                        <strong>درخواست‌های تازه</strong>
                        <small>درخواست‌های ارتباط و معرفی محصول</small>
                    </span>
                    <span class="dashboard-action-count">{{ format_number_count($newDemoRequests) }}</span>
                    <i class="icon-feather-chevron-left dashboard-action-arrow" aria-hidden="true"></i>
                </a>
                <a class="dashboard-action-card" href="{{ route('admin.transactions.index') }}">
                    <span class="dashboard-action-icon dashboard-action-icon--blue"><i class="icon-feather-credit-card" aria-hidden="true"></i></span>
                    <span class="dashboard-action-copy">
                        <strong>تراکنش‌های در انتظار</strong>
                        <small>بررسی وضعیت پرداخت‌ها</small>
                    </span>
                    <span class="dashboard-action-count">{{ format_number_count($pendingTransactions) }}</span>
                    <i class="icon-feather-chevron-left dashboard-action-arrow" aria-hidden="true"></i>
                </a>
            </div>
        </section>

        <section class="dashboard-section" aria-labelledby="dashboard-shortcuts-title">
            <div class="dashboard-section-heading">
                <div>
                    <h2 id="dashboard-shortcuts-title">دسترسی سریع</h2>
                    <p>بخش‌های پرکاربرد مدیریت</p>
                </div>
            </div>
            <div class="dashboard-shortcuts">
                <a href="{{ route('admin.posts.index') }}"><i class="icon-feather-briefcase" aria-hidden="true"></i><span>رستوران‌ها</span></a>
                <a href="{{ route('admin.users.index') }}"><i class="icon-feather-users" aria-hidden="true"></i><span>کاربران</span></a>
                <a href="{{ route('admin.customer-success.index') }}"><i class="icon-feather-trending-up" aria-hidden="true"></i><span>رشد مشتریان</span></a>
                <a href="{{ route('admin.plans.index') }}"><i class="icon-feather-layers" aria-hidden="true"></i><span>پلن‌ها</span></a>
                <a href="{{ route('admin.transactions.index') }}"><i class="icon-feather-credit-card" aria-hidden="true"></i><span>تراکنش‌ها</span></a>
                <a href="{{ route('admin.notifications.index') }}"><i class="icon-feather-bell" aria-hidden="true"></i><span>اعلان‌ها</span></a>
            </div>
        </section>

        <section class="dashboard-section" aria-labelledby="dashboard-trends-title">
            <div class="dashboard-section-heading">
                <div>
                    <h2 id="dashboard-trends-title">روند عملکرد</h2>
                    <p>مقایسهٔ روزانه در {{ $periodLabels[$period] }} اخیر</p>
                </div>
            </div>
            <div class="dashboard-chart-grid">
                <article class="dashboard-panel">
                    <div class="dashboard-panel-heading">
                        <div>
                            <h3>درآمد موفق</h3>
                            <p>مبالغ تراکنش‌های موفق</p>
                        </div>
                        <span class="dashboard-panel-icon dashboard-panel-icon--green"><i class="icon-feather-dollar-sign" aria-hidden="true"></i></span>
                    </div>
                    <div class="dashboard-chart">
                        <canvas id="superadmin-earnings-chart" role="img" aria-label="نمودار درآمد موفق روزانه"></canvas>
                    </div>
                </article>
                <article class="dashboard-panel">
                    <div class="dashboard-panel-heading">
                        <div>
                            <h3>ثبت‌نام کاربران</h3>
                            <p>تعداد کاربران جدید در هر روز</p>
                        </div>
                        <span class="dashboard-panel-icon dashboard-panel-icon--violet"><i class="icon-feather-user-plus" aria-hidden="true"></i></span>
                    </div>
                    <div class="dashboard-chart">
                        <canvas id="superadmin-users-chart" role="img" aria-label="نمودار ثبت‌نام روزانهٔ کاربران"></canvas>
                    </div>
                </article>
            </div>
        </section>

        <section class="dashboard-section" aria-labelledby="dashboard-activity-title">
            <div class="dashboard-section-heading">
                <div>
                    <h2 id="dashboard-activity-title">اتفاق‌های اخیر</h2>
                    <p>تغییرات تازه در کاربران، درخواست‌ها و پرداخت‌ها</p>
                </div>
            </div>
            <article class="dashboard-panel dashboard-activity-panel">
                @forelse ($recentActivity as $activity)
                    <a class="dashboard-activity-row" href="{{ $activity['url'] }}">
                        <span class="dashboard-activity-icon dashboard-activity-icon--{{ $activity['type'] }}">
                            @if ($activity['type'] === 'transaction')
                                <i class="icon-feather-credit-card" aria-hidden="true"></i>
                            @elseif ($activity['type'] === 'user')
                                <i class="icon-feather-user-plus" aria-hidden="true"></i>
                            @else
                                <i class="icon-feather-message-square" aria-hidden="true"></i>
                            @endif
                        </span>
                        <span class="dashboard-activity-copy">
                            <strong>{{ $activity['title'] }}</strong>
                            <small>{{ $activity['description'] }}</small>
                        </span>
                        <time datetime="{{ optional($activity['date'])->toIso8601String() }}">
                            {{ optional($activity['date'])->diffForHumans() }}
                        </time>
                        <i class="icon-feather-chevron-left dashboard-action-arrow" aria-hidden="true"></i>
                    </a>
                @empty
                    <div class="dashboard-empty-state">
                        <span class="dashboard-empty-icon"><i class="icon-feather-activity" aria-hidden="true"></i></span>
                        <strong>هنوز فعالیتی ثبت نشده است</strong>
                        <p>با ثبت‌نام کاربران یا انجام تراکنش‌ها، رویدادهای جدید اینجا نمایش داده می‌شوند.</p>
                    </div>
                @endforelse
            </article>
        </section>
    </div>

    @push('scripts_at_top')
        <script type="text/javascript">
            "use strict";
            const QuickMenu = {"page": "dashboard"};
        </script>
    @endpush
    @push('scripts_vendor')
        <script src="{{ asset('assets/admin/js/chart.min.js') }}"></script>
        <script>
            const currencySign = @json($settings->currency_sign);
            const currencyPosition = @json($settings->currency_pos);
            const numberLocale = @json(get_lang());
            const earningsCanvas = document.getElementById('superadmin-earnings-chart');
            const usersCanvas = document.getElementById('superadmin-users-chart');

            new Chart(earningsCanvas, {
                type: 'line',
                data: {
                    labels: @json($earningData['labels']),
                    datasets: [{
                        label: 'درآمد موفق',
                        data: @json($earningData['data']),
                        fill: true,
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        borderColor: '#198754',
                        borderWidth: 2,
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#198754',
                        tension: 0.35,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            rtl: true,
                            callbacks: {
                                label: function(context) {
                                    const value = Number(context.parsed.y || 0).toLocaleString(numberLocale);
                                    return currencyPosition == 1 ? currencySign + value : value + currencySign;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: @json($earningData['max']),
                            ticks: { callback: function(value) { return Number(value).toLocaleString(numberLocale); } }
                        }
                    }
                }
            });

            new Chart(usersCanvas, {
                type: 'bar',
                data: {
                    labels: @json($usersChartData['labels']),
                    datasets: [{
                        label: 'کاربران جدید',
                        data: @json($usersChartData['data']),
                        backgroundColor: 'rgba(111, 66, 193, 0.72)',
                        borderRadius: 5,
                        maxBarThickness: 24,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { rtl: true }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: @json($usersChartData['max']),
                            ticks: { precision: 0, callback: function(value) { return Number(value).toLocaleString(numberLocale); } }
                        }
                    }
                }
            });
        </script>
    @endpush
@endsection
