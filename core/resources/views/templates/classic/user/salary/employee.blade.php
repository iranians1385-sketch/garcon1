@extends($activeTheme . 'layouts.app')
@section('title', ___('My Salary'))
@section('content')

    <!-- کارت‌های آماری -->
    <div class="row">
        <!-- موجودی فعلی -->
        <div class="col-xl-4 col-md-4 col-sm-12 mb-3">
            <div class="dashboard-box">
                <div class="headline">
                    <h3><i class="icon-feather-dollar-sign"></i> {{ ___('Current Balance') }}</h3>
                </div>
                <div class="content with-padding">
                    <div class="text-center">
                        <h2>{{ price_symbol_format($stats['current_balance']) }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- کل دریافتی -->
        <div class="col-xl-4 col-md-4 col-sm-12 mb-3">
            <div class="dashboard-box">
                <div class="headline">
                    <h3><i class="icon-feather-trending-up"></i> {{ ___('Total Received') }}</h3>
                </div>
                <div class="content with-padding">
                    <div class="text-center">
                        <h2>{{ price_symbol_format($stats['total_received']) }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- در انتظار تایید -->
        <div class="col-xl-4 col-md-4 col-sm-12 mb-3">
            <div class="dashboard-box">
                <div class="headline">
                    <h3><i class="icon-feather-clock"></i> {{ ___('Pending Amount') }}</h3>
                </div>
                <div class="content with-padding">
                    <div class="text-center">
                        <h2>{{ price_symbol_format($stats['pending_amount']) }}</h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- نمایش درخواست در انتظار -->
    @if ($pendingRequest)
        <div class="dashboard-box margin-top-30 p-3">
            <div class="headline">
                <h3><i class="icon-feather-alert-circle"></i> {{ ___('Pending Settlement Request') }}</h3>
            </div>
            <div class="content with-padding">
                <div class="notification warning">
                    <p>{{ ___('You have a pending settlement request for') }}
                        <strong>{{ price_symbol_format(abs($pendingRequest->amount)) }}</strong>
                        {{ ___('submitted on') }} {{ jdate($pendingRequest->created_at)->format('Y/m/d H:i') }}
                    </p>
                    <p>{{ ___('Description') }}: {{ $pendingRequest->transaction_description }}</p>
                    <p>{{ ___('Please wait for admin approval.') }}</p>
                </div>
            </div>
        </div>
    @endif

    <!-- فرم درخواست تسویه -->
    <div class="dashboard-box margin-top-30 p-3">
        <div class="headline">
            <h3><i class="icon-feather-credit-card"></i> {{ ___('Request Settlement') }}</h3>
        </div>
        <div class="content with-padding">
            @if ($pendingRequest)
                <div class="notification warning">
                    <p>{{ ___('You cannot submit a new settlement request until your pending request is processed by the admin.') }}
                    </p>
                </div>
            @elseif($stats['current_balance'] > 0)
                <form method="post" action="{{ route('salary.settlement.request') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 col-sm-12 mb-3">
                            <div class="form-group">
                                <label>{{ ___('Amount') }}</label>
                                <div class="input-with-icon">
                                    <input type="number" name="amount" class="form-control" min="1"
                                        max="{{ $stats['current_balance'] }}" required>
                                    <i class="currency-sign">{{ config('settings.currency_sign') }}</i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-12 mb-3">
                            <div class="form-group">
                                <label>{{ ___('Bank Information') }}</label>
                                <textarea name="bank_info" class="form-control" rows="3" required
                                    placeholder="{{ ___('Enter your bank account information') }}"></textarea>
                            </div>
                        </div>
                    </div>
                    <button type="submit"
                        class="button ripple-effect btn-block-mobile">{{ ___('Submit Settlement Request') }}</button>
                </form>
            @else
                <div class="notification warning">
                    <p>{{ ___('You do not have any balance to settle') }}</p>
                </div>
            @endif
        </div>
    </div>

    <!-- تاریخچه حقوق -->
    <div class="dashboard-box margin-top-30 p-3">
        <div class="headline">
            <h3><i class="icon-feather-list"></i> {{ ___('Salary History') }}</h3>
        </div>
        <div class="content px-2 py-3">
            <!-- فیلتر ماه و سال -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <form action="{{ route('salary.employee') }}" method="GET" class="row">
                        <div class="col-md-3 col-sm-12 mb-3">
                            <div class="form-group">
                                <label>{{ ___('Month') }}</label>
                                <select name="month" class="form-control">
                                    <option value="">{{ ___('All Months') }}</option>
                                    @php
                                        $jalaliMonths = [
                                            1 => 'فروردین',
                                            2 => 'اردیبهشت',
                                            3 => 'خرداد',
                                            4 => 'تیر',
                                            5 => 'مرداد',
                                            6 => 'شهریور',
                                            7 => 'مهر',
                                            8 => 'آبان',
                                            9 => 'آذر',
                                            10 => 'دی',
                                            11 => 'بهمن',
                                            12 => 'اسفند',
                                        ];
                                    @endphp
                                    @foreach ($jalaliMonths as $num => $monthName)
                                        <option value="{{ $num }}"
                                            {{ request('month') == $num ? 'selected' : '' }}>
                                            {{ $monthName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-12 mb-3">
                            <div class="form-group">
                                <label>{{ ___('Year') }}</label>
                                <select name="year" class="form-control">
                                    <option value="">{{ ___('All Years') }}</option>
                                    @php
                                        $currentYear = jdate()->getYear();
                                        $startYear = $currentYear - 5;
                                    @endphp
                                    @for ($year = $currentYear; $year >= $startYear; $year--)
                                        <option value="{{ $year }}"
                                            {{ request('year') == $year ? 'selected' : '' }}>
                                            {{ $year }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-12"
                            style="display: flex
;
    align-items: center;
    margin-top: 15px;">
                            <div class="form-group filter-buttons">
                                <button type="submit" class="button ripple-effect  mr-2">
                                    <i class="icon-feather-filter"></i> {{ ___('Filter') }}
                                </button>
                                @if (request('month') || request('year'))
                                    <a href="{{ route('salary.employee') }}" class="button gray ripple-effect mb-2">
                                        <i class="icon-feather-x"></i> {{ ___('Clear Filter') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table basic-table">
                    <thead>
                        <tr>
                            <th>{{ ___('Date') }}</th>
                            <th>{{ ___('Restaurant/Source') }}</th>
                            <th>{{ ___('Amount') }}</th>
                            <th>{{ ___('Description') }}</th>
                            <th>{{ ___('Type') }}</th>
                            <th>{{ ___('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- تمام درخواست‌های تسویه (در انتظار، تایید شده و رد شده) -->
                        @foreach ($settlementRequests as $request)
                            <tr class="{{ $request->status == 'pending' ? 'bg-light' : '' }}">
                                <td>{{ jdate($request->created_at)->format('Y/m/d H:i') }}</td>
                                <td>{{ ___('Settlement Request') }}</td>
                                <td>{{ price_symbol_format(abs($request->amount)) }}</td>
                                <td>{{ $request->transaction_description }}</td>
                                <td><span class="dashboard-status-button btn-primary">{{ ___('Settlement') }}</span></td>
                                <td>
                                    @if($request->status == 'pending')
                                        <span class="dashboard-status-button btn-warning">{{ ___('Pending') }}</span>
                                    @elseif($request->status == 'success')
                                        <span class="dashboard-status-button btn-success">{{ ___('Approved') }}</span>
                                    @elseif($request->status == 'rejected')
                                        <span class="dashboard-status-button btn-danger">{{ ___('Rejected') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        <!-- تاریخچه پرداخت‌های حقوق -->
                        @forelse ($salaryPayments as $payment)
                            <tr>
                                <td>{{ jdate($payment->created_at)->format('Y/m/d H:i') }}</td>
                                <td>{{ $payment->restaurant->title }}</td>
                                <td>{{ price_symbol_format($payment->amount) }}</td>
                                <td>{{ $payment->description ?: '-' }}</td>
                                <td><span class="dashboard-status-button green">{{ ___('Salary') }}</span></td>
                                <td>
                                    @if ($payment->withdrawTransaction)
                                        @if ($payment->withdrawTransaction->status == 'pending')
                                            <span class="dashboard-status-button yellow">{{ ___('Pending') }}</span>
                                        @elseif($payment->withdrawTransaction->status == 'success')
                                            <span class="dashboard-status-button green">{{ ___('Approved') }}</span>
                                        @elseif($payment->withdrawTransaction->status == 'rejected')
                                            <span class="dashboard-status-button red">{{ ___('Rejected') }}</span>
                                        @endif
                                    @else
                                        <span class="dashboard-status-button gray">{{ ___('Unknown') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            @if(count($settlementRequests) == 0)
                                <tr>
                                    <td colspan="6" class="text-center">
                                        {{ ___('No salary payments or settlement requests found') }}</td>
                                </tr>
                            @endif
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $salaryPayments->appends(request()->query())->links($activeTheme . 'pagination/default') }}
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .input-with-icon {
            position: relative;
        }

        .input-with-icon .currency-sign {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            right: 15px;
            font-style: normal;
        }

        .input-with-icon input {
            padding-right: 30px;
        }

        /* استایل‌های واکنش‌گرا برای موبایل */
        @media (max-width: 767px) {
            .filter-buttons {
                margin-top: 15px;
                display: flex;
                flex-wrap: wrap;
            }

            .btn-block-mobile {
                display: block;
                width: 100%;
            }

            .form-group {
                margin-bottom: 15px;
            }

            .dashboard-box .content {
                padding: 15px !important;
            }

            .table-responsive {
                border: none;
                margin-bottom: 0;
            }

            .table td,
            .table th {
                padding: 10px 5px;
            }

            .dashboard-status-button {
                padding: 5px 8px;
                font-size: 12px;
            }
        }
    </style>
@endpush
