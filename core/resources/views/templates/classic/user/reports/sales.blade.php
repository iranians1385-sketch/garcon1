@extends($activeTheme . 'layouts.app')
@section('title', ___('گزارش فروش'))

@section('content')
    <!-- Add Persian Date Picker CSS -->
    <!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css"> -->

    <style>
        .dashboard-box {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border-radius: 10px;
            transition: all 0.3s;
        }

        .dashboard-box:hover {
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
            transform: translateY(-2px);
        }

        .headline {
            border-bottom: 1px solid #f0f0f0;
            padding: 15px 20px;
            background: #fafbfd;
            border-radius: 10px 10px 0 0;
        }

        .headline h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
        }

        .headline h3 i {
            margin-left: 8px;
            font-size: 20px;
            color: #36bd78;
        }

        .fun-fact {
            flex: 1;
            min-width: 200px;
            display: flex;
            padding: 20px;
            border-radius: 10px;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s;
        }

        .fun-fact:hover {
            transform: translateY(-3px);
        }

        .fun-fact-text h4 {
            font-size: 24px;
            font-weight: 600;
            margin-top: 5px;
        }

        .fun-fact-icon {
            font-size: 38px;
            color: rgba(0, 0, 0, 0.15);
        }

        .table thead th {
            background-color: #f9f9f9;
            font-weight: 600;
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        .table tbody td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        .table tbody tr:hover {
            background-color: #f5f9ff;
        }

        .chart-container {
            /* height: 500px; */
            /* padding: 20px; */
        }

        .restaurant-select {
            color: #000;
        }

        .date-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }

        /* اضافه کردن استایل‌های جدید برای چارت */
        #salesChart {
            width: 100% !important;
            height: 100% !important;
        }

        .chart-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .chart-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }
    </style>
    <div class="dashboard-content-inner">
        <!-- Dashboard Headline -->
        <div class="dashboard-headline">
            <h2 class="vazir" style="font-size: 24px; font-weight: 600;">
                <i class="fas fa-chart-line ml-2"></i> {{ ___('گزارش فروش') }}
            </h2>
        </div>
        <div class="dashboard-headline mb-4">
            <p class="text-muted vazir">{{ ___('تحلیل تمامی اطلاعات فروش محصولات شما') }}</p>
        </div>

        <!-- Filter Options -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="dashboard-box">
                    <div class="headline">
                        <h3><i class="fas fa-filter"></i> {{ ___('فیلتر گزارش') }}</h3>
                    </div>
                    <div class="content p-4">
                        <form action="{{ route('reports.sales') }}" method="GET" class="row align-items-end">
                            <div class="col-lg-3 col-md-6 mb-3">
                                <label class="form-label">{{ ___('مجموعه') }}</label>
                                <select name="restaurant_id" id="restaurant_id" class="form-control restaurant-select">
                                    <option value="">{{ ___('همه مجموعه‌ها') }}</option>
                                    @foreach ($restaurants as $restaurant)
                                        <option value="{{ $restaurant->id }}"
                                            @if ($selectedRestaurantId == $restaurant->id) selected @endif>
                                            {{ $restaurant->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-lg-6 col-md-6 mb-3">
                                <label class="form-label">{{ ___('بازه زمانی') }}</label>
                                <div class="d-flex gap-2 align-items-end">
                                    <div class="w-50">
                                        <label for="start_date" class="form-label">{{ ___('شروع') }}</label>
                                        <input type="text" id="start_date" name="start_date"
                                            class="form-control date-input" value="{{ $jalaliStartDate ?? '' }}"
                                            placeholder="شروع">
                                    </div>
                                    <div class="w-50">
                                        <label for="end_date" class="form-label">{{ ___('پایان') }}</label>
                                        <input type="text" id="end_date" name="end_date" class="form-control date-input"
                                            value="{{ $jalaliEndDate ?? '' }}" placeholder="پایان">
                                    </div>
                                </div>
                            </div>



                            <div class="col-lg-3 col-md-6 mb-3">
                                <button type="submit" class="btn btn-primary btn-block filter-button">
                                    <i class="fas fa-search ml-1"></i> {{ ___('نمایش') }}
                                </button>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-3" id="clearFilterContainer" style="display: none;">
                                <a href="{{ route('reports.sales') }}" class="btn btn-secondary btn-block">
                                    <i class="fas fa-times ml-1"></i> {{ ___('پاک کردن فیلتر') }}
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-3">
                                <a href="{{ route('reports.sales.export', request()->query()) }}"
                                    class="btn btn-success btn-block">
                                    <i class="fas fa-file-excel ml-1"></i> {{ ___('دانلود گزارش') }}
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales Summary Cards -->
        <div class="row mb-4">
            <div class="col-lg-6 col-md-6">
                <div class="dashboard-box h-100">
                    <div class="headline">
                        <h3><i class="fas fa-calculator"></i> {{ ___('خلاصه فروش') }}</h3>
                    </div>
                    <div class="content p-3">
                        <div class="fun-facts-container">
                            <div class="fun-fact" style="background: rgba(54, 189, 119, 0.08);">
                                <div class="fun-fact-text">
                                    <span style="color: #777;">{{ ___('تعداد فروش') }}</span>
                                    <h4>{{ $totalSales }}</h4>
                                </div>
                                <div class="fun-fact-icon"><i class="fas fa-shopping-cart"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 col-md-6">
                <div class="dashboard-box h-100">
                    <div class="headline">
                        <h3><i class="fas fa-money-bill"></i> {{ ___('درآمد کل') }}</h3>
                    </div>
                    <div class="content p-3">
                        <div class="fun-facts-container">
                            <div class="fun-fact" style="background: rgba(255, 134, 0, 0.08);">
                                <div class="fun-fact-text">
                                    <span style="color: #777;">{{ ___('درآمد (تومان)') }}</span>
                                    <h4>{{ number_format($totalRevenue) }}</h4>
                                </div>
                                <div class="fun-fact-icon"><i class="fas fa-money-bill-wave"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales Chart -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="dashboard-box">
                    <div class="headline">
                        <h3><i class="fas fa-chart-area"></i> {{ ___('روند فروش') }}</h3>
                    </div>
                    <div class="content p-3">
                        <div class="chart-container" style="height: 400px;">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Items and Categories -->
        <div class="row mb-4">
            <div class="col-lg-6 col-md-6 mb-4">
                <div class="dashboard-box h-100">
                    <div class="headline">
                        <h3><i class="fas fa-utensils"></i> {{ ___('محبوب‌ترین غذاها') }}</h3>
                    </div>
                    <div class="content p-0">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>{{ ___('نام غذا') }}</th>
                                        <th class="text-center">{{ ___('تعداد فروش') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($popularItems as $item)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if ($item['menu'] && isset($item['menu']->image))
                                                        <img src="{{ asset('storage/menu/' . $item['menu']->image) }}"
                                                            alt="{{ $item['menu']->name }}" class="rounded mr-2 mx-2"
                                                            width="40" height="40" style="object-fit: cover;">
                                                    @else
                                                        <div class="rounded mr-2 bg-light d-flex align-items-center justify-content-center"
                                                            style="width: 40px; height: 40px;">
                                                            <i class="fas fa-utensils text-muted"></i>
                                                        </div>
                                                    @endif
                                                    <span>{{ $item['menu'] ? $item['menu']->name : ___('محصول حذف شده') }}</span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-primary badge-pill"
                                                    style="font-size: 14px; padding: 5px 10px;">{{ $item['count'] }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center py-4">
                                                {{ ___('داده‌ای برای نمایش وجود ندارد') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 col-md-6 mb-4">
                <div class="dashboard-box h-100">
                    <div class="headline">
                        <h3><i class="fas fa-th-list"></i> {{ ___('دسته‌بندی‌های محبوب') }}</h3>
                    </div>
                    <div class="content p-0">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>{{ ___('دسته‌بندی') }}</th>
                                        <th class="text-center">{{ ___('تعداد فروش') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($popularCategories as $category)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center"
                                                        style="width: 32px; height: 32px; background-color: #f0f5ff;">
                                                        <i class="fas fa-folder text-primary"></i>
                                                    </div>
                                                    <span>{{ $category['category'] }}</span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-info badge-pill"
                                                    style="font-size: 14px; padding: 5px 10px;">{{ $category['count'] }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center py-4">
                                                {{ ___('داده‌ای برای نمایش وجود ندارد') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Add Persian Date Picker JS -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script> -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script> -->
    <script src="{{ asset($activeThemeAssets.'js/chart.min.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const reportForm = document.querySelector('form');
            const clearFilterContainer = document.getElementById('clearFilterContainer');
            const defaultStartDate = '{{ $jalaliStartDate ?? '' }}';
            const defaultEndDate = '{{ $jalaliEndDate ?? '' }}';

            // Initialize datepickers with shared config
            const datePickerConfig = {
                format: 'YYYY/MM/DD',
                autoClose: true,
                initialValueType: 'persian',
                observer: true,
                calendar: {
                    persian: {
                        locale: 'fa',
                        showHint: true,
                        leapYearMode: 'algorithmic'
                    }
                },
                formatter: function(unixDate) {
                    const pdate = new persianDate(unixDate);
                    return pdate.format('YYYY/MM/DD');
                },
                onSelect: function(unixDate) {
                    const pdate = new persianDate(unixDate);
                    const formatted = pdate.format('YYYY/MM/DD');
                    $(this).val(formatted);
                    console.log('Selected date:', formatted);
                    checkDates();
                },
                onHide: function() {
                    checkDates();
                },
                toolbox: {
                    calendarSwitch: {
                        enabled: false
                    }
                },
                initialValue: false
            };

            // Initialize start date picker
            if (startDateInput) {
                $(startDateInput).persianDatepicker({
                    ...datePickerConfig,
                    initialValue: defaultStartDate || false
                });
            }

            // Initialize end date picker
            if (endDateInput) {
                $(endDateInput).persianDatepicker({
                    ...datePickerConfig,
                    initialValue: defaultEndDate || false
                });
            }

            // Function to check if dates are different from default
            function checkDates() {
                const currentStartDate = $(startDateInput).val();
                const currentEndDate = $(endDateInput).val();

                console.log('Checking dates:', {
                    currentStartDate,
                    currentEndDate,
                    defaultStartDate,
                    defaultEndDate
                });

                // Show clear filter button if either:
                // 1. Current dates are set and different from defaults
                // 2. Current dates are set and defaults are empty
                const hasCustomDates = (currentStartDate && currentEndDate) &&
                    ((currentStartDate !== defaultStartDate) ||
                        (currentEndDate !== defaultEndDate) ||
                        (!defaultStartDate && !defaultEndDate));

                // Get URL parameters
                const urlParams = new URLSearchParams(window.location.search);
                const hasDateParams = urlParams.has('start_date') || urlParams.has('end_date');

                // Show clear button if we have custom dates or URL parameters
                if (hasCustomDates || hasDateParams) {
                    clearFilterContainer.style.display = 'block';
                } else {
                    clearFilterContainer.style.display = 'none';
                }
            }

            // Add input event listeners
            startDateInput.addEventListener('input', checkDates);
            endDateInput.addEventListener('input', checkDates);

            // Initial check
            checkDates();

            // Handle form submission
            if (reportForm) {
                reportForm.addEventListener('submit', function(e) {
                    const startDate = $(startDateInput).val();
                    const endDate = $(endDateInput).val();

                    console.log('Form submission:', {
                        startDate,
                        endDate
                    });

                    if (!startDate || !endDate) {
                        e.preventDefault();
                        alert('لطفاً هر دو تاریخ شروع و پایان را انتخاب کنید');
                        return;
                    }

                    // Validate date format
                    const dateRegex = /^\d{4}\/\d{2}\/\d{2}$/;
                    if (!dateRegex.test(startDate) || !dateRegex.test(endDate)) {
                        e.preventDefault();
                        alert('فرمت تاریخ باید به صورت YYYY/MM/DD باشد');
                        return;
                    }
                });
            }

            // Handle clear filter button
            const clearFilterButton = clearFilterContainer.querySelector('a');
            if (clearFilterButton) {
                clearFilterButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Clear the date inputs
                    $(startDateInput).val('').trigger('change');
                    $(endDateInput).val('').trigger('change');
                    // Remove the datepicker instances
                    $(startDateInput).persianDatepicker('destroy');
                    $(endDateInput).persianDatepicker('destroy');
                    // Reinitialize the datepickers
                    $(startDateInput).persianDatepicker(datePickerConfig);
                    $(endDateInput).persianDatepicker(datePickerConfig);
                    // Submit the form without date parameters
                    window.location.href = this.href;
                });
            }

            // Sales Chart
            Chart.defaults.global.defaultFontFamily = "Vazir, Nunito";
            Chart.defaults.global.defaultFontColor = '#333';
            Chart.defaults.global.defaultFontSize = '16';

            var ctx = document.getElementById('salesChart').getContext('2d');

            var chart = new Chart(ctx, {
                type: 'line',

                // The data for our dataset
                data: {
                    labels: @json($days),
                    datasets: [
                        {
                            label: "{{ ___('تعداد فروش') }}",
                            backgroundColor: 'rgba(54, 189, 120, 0.1)',
                            borderColor: '#36bd78',
                            borderWidth: "4",
                            data: @json($salesData),
                            pointRadius: 6,
                            pointHoverRadius: 8,
                            pointHitRadius: 12,
                            pointBackgroundColor: "#fff",
                            pointHoverBackgroundColor: "#fff",
                            pointBorderWidth: "3",
                            yAxisID: 'y-axis-1'
                        },
                        {
                            label: "{{ ___('درآمد (تومان)') }}",
                            backgroundColor: 'rgba(255, 134, 0, 0.1)',
                            borderColor: '#ff8600',
                            borderWidth: "4",
                            data: @json($revenueData),
                            pointRadius: 6,
                            pointHoverRadius: 8,
                            pointHitRadius: 12,
                            pointBackgroundColor: "#fff",
                            pointHoverBackgroundColor: "#fff",
                            pointBorderWidth: "3",
                            yAxisID: 'y-axis-2',
                            hidden: false // Make sure revenue is visible
                        }
                    ]
                },

                // Configuration options
                options: {
                    layout: {
                        padding: {
                            left: 20,
                            right: 20,
                            top: 20,
                            bottom: 20
                        }
                    },
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            boxWidth: 20,
                            fontColor: '#333',
                            fontSize: 16,
                            padding: 20
                        }
                    },
                    title: { display: false },
                    scales: {
                        yAxes: [
                            {
                                id: 'y-axis-1',
                                position: 'left',
                                scaleLabel: {
                                    display: true,
                                    labelString: "{{ ___('تعداد فروش') }}",
                                    fontSize: 16,
                                    fontColor: '#333'
                                },
                                gridLines: {
                                    borderDash: [6, 10],
                                    color: "#d8d8d8",
                                    lineWidth: 1,
                                },
                                ticks: {
                                    beginAtZero: true,
                                    fontSize: 14,
                                    padding: 10,
                                    callback: function(value) {
                                        if (value % 1 === 0) {
                                            return value.toLocaleString('fa-IR');
                                        }
                                    }
                                }
                            },
                            {
                                id: 'y-axis-2',
                                position: 'right',
                                scaleLabel: {
                                    display: true,
                                    labelString: "{{ ___('درآمد (تومان)') }}",
                                    fontSize: 16,
                                    fontColor: '#333'
                                },
                                gridLines: {
                                    display: false
                                },
                                ticks: {
                                    beginAtZero: true,
                                    fontSize: 14,
                                    padding: 10,
                                    callback: function(value) {
                                        return Math.round(value).toLocaleString('fa-IR');
                                    }
                                }
                            }
                        ],
                        xAxes: [{
                            scaleLabel: { display: false },
                            gridLines: { display: false },
                            ticks: {
                                fontSize: 14,
                                padding: 10,
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }],
                    },
                    tooltips: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFontSize: 16,
                        titleFontColor: '#fff',
                        bodyFontColor: '#fff',
                        bodyFontSize: 15,
                        displayColors: true,
                        xPadding: 15,
                        yPadding: 15,
                        intersect: false,
                        mode: 'index',
                        titleMarginBottom: 10,
                        callbacks: {
                            label: function(tooltipItem, data) {
                                var label = data.datasets[tooltipItem.datasetIndex].label || '';
                                var value = tooltipItem.yLabel;

                                // Format based on dataset
                                if (tooltipItem.datasetIndex === 0) { // Sales count
                                    return label + ': ' + Math.round(value).toLocaleString('fa-IR');
                                } else { // Revenue
                                    return label + ': ' + Math.round(value).toLocaleString('fa-IR') + ' تومان';
                                }
                            }
                        }
                    },
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        });
    </script>


@endsection
