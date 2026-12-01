<!-- کارت موجودی کارمند (اضافه کردن به داشبورد کارمند) -->
<div class="dashboard-box">
    <div class="form-group">
        <label>{{ ___('Select Restaurant') }}</label>
        <select name="restaurant_id" class="form-control" required>
            <option value="">{{ ___('Select a restaurant') }}</option>
            @foreach ($restaurants as $restaurant)
                <option value="{{ $restaurant->id }}">{{ $restaurant->title }}</option>
            @endforeach
        </select>
    </div>
    <div class="headline">
        <h3><i class="icon-feather-dollar-sign"></i> {{ ___('My Balance') }}</h3>
    </div>
    <div class="content with-padding">
        <div class="text-center">
            <h2>{{ price_symbol_format(auth()->user()->balance ?? 0) }}</h2>
            <p>{{ ___('Your current balance from salary payments') }}</p>
        </div>
    </div>
</div>
