@extends($activeTheme . 'layouts.app')
@section('title', ___('Transactions'))
@section('content')
    <div class="dashboard-box margin-top-0">
        <div class="headline mb-3">
            <h3 style="font-family: vazir;margin:0"><i class="tf-icons bx bx-package"></i>لیست تراکنش ها</h3>
        </div>

        <!-- منوی انتخاب مجموعه -->
        <div class="restaurant-selector-container mb-4">
            <h4 class="selector-title">انتخاب مجموعه :</h4>
            <form action="" method="GET" id="restaurantForm" class="mb-3">
                <div class="select-wrapper">
                    <select name="restaurant_id" class="form-control select-lg" onchange="this.form.submit()">
                        @foreach ($restaurants as $restaurant)
                            <option value="{{ $restaurant->id }}"
                                {{ $current_restaurant && $current_restaurant->id == $restaurant->id ? 'selected' : '' }}>
                                {{ $restaurant->title }}
                            </option>
                        @endforeach
                    </select>
                    <i class="fa fa-chevron-down select-arrow"></i>
                </div>
            </form>

            <div class="form-group">
                <label>{{ ___('Transaction Type') }}</label>
                <form action="{{ route('transactions') }}" method="GET" id="transactionTypeForm">
                    <input type="hidden" name="restaurant_id" value="{{ $current_restaurant ? $current_restaurant->id : '' }}">
                    <select name="transaction_type" class="form-control" onchange="this.form.submit()">
                        <option value="">{{ ___('All Transactions') }}</option>

                        <option value="sales" {{ request('transaction_type') == 'sales' ? 'selected' : '' }}>
                            {{ ___('Income & Sales') }}</option>
                        <option value="expenses" {{ request('transaction_type') == 'expenses' ? 'selected' : '' }}>
                            {{ ___('Expenses & Withdrawals') }}</option>
                    </select>
                </form>
            </div>
        </div>


        <table class="basic-table">
            <thead>
                <tr>
                    <th>{{ ___('ID') }}</th>
                    <th>{{ ___('Restaurant') }}</th>
                    <th>{{ ___('Title') }}</th>
                    <th>{{ ___('Price') }}</th>
                    <th>{{ ___('Payment Method') }}</th>
                    <th>{{ ___('Date') }}</th>
                    <th>{{ ___('Status') }}</th>
                    <th>{{ ___('Invoice') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td>#{{ $transaction->id }}</td>
                        <td>{{ $restaurantNames[$transaction->post_id] ?? '-' }}</td>
                        <td>{{ $transaction->transaction_description }}</td>
                        <td class="pelak">
                            {{ price_symbol_format($transaction->amount) }}
                        </td>
                        <td>{{ $transaction->transaction_gatway ? ucfirst($transaction->transaction_gatway) : '-' }}</td>
                        <td>{{ jdate($transaction->created_at)->format('d, M Y h:i A') }}</td>
                        <td>
                            @if ($transaction->status == \App\Models\Transaction::STATUS_SUCCESS)
                                @if ($transaction->amount > 0)
                                    <span class="dashboard-status-button green">{{ ___('Paid') }}</span>
                                @else
                                    <span class="dashboard-status-button green">{{ ___('Done') }}</span>
                                @endif
                            @elseif($transaction->status == \App\Models\Transaction::STATUS_PENDING)
                                <span class="dashboard-status-button yellow">{{ ___('Pending') }}</span>
                            @else
                                <span class="dashboard-status-button red">{{ ___('Cancelled') }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($transaction->status == \App\Models\Transaction::STATUS_SUCCESS && $transaction->amount > 0)
                                <a title="{{ ___('Invoice') }}" data-tippy-placement="top"
                                    href="{{ route('invoice', $transaction->id) }}" target="_blank"><i
                                        class="fa fa-paperclip"></i></a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">{{ ___('No Data Found') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        {{ $transactions->links($activeTheme . 'pagination/default') }}
    </div>

    <style>
        .restaurant-selector-container {
            padding: 20px;
            background-color: #f9f9f9;
            border: 1px solid #eee;
            border-radius: 4px;
            margin: 0 20px;
        }

        .selector-title {
            font-family: vazir;
            font-size: 16px;
            color: #333;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .select-wrapper {
            position: relative;
            display: block;
        }

        .select-wrapper select {
            width: 100%;
            padding: 12px;
            padding-left: 30px;
            font-size: 16px;
            border-radius: 4px;
            border: 1px solid #ddd;
            background-color: white;
            cursor: pointer;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .select-arrow {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            pointer-events: none;
        }

        .select-wrapper select:focus {
            outline: none;
            border-color: #66afe9;
            box-shadow: 0 0 5px rgba(102, 175, 233, .5);
        }

        .headline {
            padding: 15px 20px;
            background-color: #f9f9f9;
            border-bottom: 1px solid #eee;
        }


    </style>
@endsection
