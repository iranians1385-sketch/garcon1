<!-- صفحه مدیریت حقوق کارمندان -->
@extends($activeTheme . 'layouts.app')
@section('title', ___('Salary Management'))
@section('content')

    <div class="form-group">
        <label>{{ ___('Select Restaurant') }}</label>
        <form action="{{ route('salary.index') }}" method="GET" id="restaurantForm">
            <select name="restaurant_id" class="form-control" onchange="this.form.submit()">
                @foreach ($restaurants as $restaurant)
                    <option value="{{ $restaurant->id }}"
                        {{ $selectedRestaurant && $selectedRestaurant->id == $restaurant->id ? 'selected' : '' }}>
                        {{ $restaurant->title }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="row">
        <!-- کارت موجودی مجموعه -->
        <div class="col-xl-4">
            <div class="dashboard-box">
                <div class="headline">
                    <h3><i class="icon-feather-dollar-sign"></i> {{ ___('Restaurant Balance') }}</h3>
                </div>
                <div class="content with-padding">

                    <div class="text-center p-3">
                        <h2 class="pelak">{{ price_symbol_format($restaurantBalance) }}</h2>
                        <p>{{ $selectedRestaurant ? ___('Current balance for selected restaurant') : ___('Total balance of all restaurants') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>


        <!-- فرم پرداخت حقوق -->
        <div class="col-xl-8">
            <div class="dashboard-box">
                <div class="headline">
                    <h3><i class="icon-feather-send"></i> {{ ___('Pay Salary') }}</h3>
                </div>
                <div class="content with-padding p-3">
                    @if ($selectedRestaurant && $staff->count() > 0)
                        <form method="post" action="{{ route('salary.pay') }}">
                            @csrf
                            <input type="hidden" name="restaurant_id" value="{{ $selectedRestaurant->id }}">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ ___('Select Staff Member') }}</label>
                                        <select name="user_id" class="form-control" required>
                                            <option value="">{{ ___('Select a staff member') }}</option>
                                            @foreach ($staff as $member)
                                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ ___('Amount') }}</label>
                                        <div class="input-with-icon">
                                            <input type="number" name="amount" class="form-control" min="1"
                                                step="0.01" required>
                                            <i class="currency-sign">{{ config('settings.currency_sign') }}</i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>{{ ___('Description') }} ({{ ___('Optional') }})</label>
                                <input type="text" name="description" class="form-control"
                                    placeholder="{{ ___('Monthly salary Description') }}">
                            </div>
                            <button type="submit" class="button ripple-effect mt-3">{{ ___('Process Payment') }}</button>
                        </form>
                    @else
                        <div class="notification warning p-2">
                            <p>{{ $selectedRestaurant ? ___('No staff members available for this restaurant.') : ___('Please select a restaurant first.') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- تاریخچه پرداخت‌های حقوق -->
    <div class="dashboard-box margin-top-30 p-3">
        <div class="headline">
            <h3><i class="icon-feather-list"></i> {{ ___('Salary Payment History') }}</h3>
        </div>
        <div class="content">
            <div class="table-responsive">
                <table class="table basic-table">
                    <thead>
                        <tr>
                            <th>{{ ___('Date') }}</th>
                            <th>{{ ___('Staff Member') }}</th>
                            <th>{{ ___('Amount') }}</th>
                            <th>{{ ___('Description') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($salaryHistory as $payment)
                            <tr>
                                <td>{{ jdate($payment->created_at)->format('Y/m/d H:i') }}</td>
                                <td>{{ $payment->user->name }}</td>
                                <td>{{ price_symbol_format($payment->amount) }}</td>
                                <td>{{ $payment->description ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">{{ ___('No salary payments found') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $salaryHistory->links($activeTheme . 'pagination/default') }}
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
    </style>
@endpush
