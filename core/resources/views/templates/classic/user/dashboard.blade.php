@extends($activeTheme.'layouts.app')
@section('title', ___('Dashboard'))
@section('content')

    <div id="dashboard-app"></div>

    <script>
        window.dashboardData = {
            labels: {
                monthLabel: @json(___('Last 14 Days Scans')),
                chartLabel: @json(___('Scans')),
                totalRestaurants: @json(___('Total Restaurants')),
                todayLabel: @json(___('Today')),
            },
            data: {
                labels: @json($days),
                series: @json($scans),
                totalRestaurants: @json(count($accessible_restaurants)),
                themeColor: @json($settings->theme_color ?? '#22c55e'),
            }
        };
    </script>

    @vite(['resources/js/dashboard.js'])

@endsection
