@extends('admin.layouts.main')
@section('title', 'تنظیمات افزایش فروش')
@section('content')
    @include('admin.sales-boost.includes.nav', ['active' => 'settings', 'pendingCount' => $pendingCount])

    <form action="{{ route('admin.sales-boost.settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">وضعیت سرویس</h5>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="sales_boost_enabled" name="enabled" value="1" {{ $salesBoostSettings['enabled'] ? 'checked' : '' }}>
                    <label class="form-check-label" for="sales_boost_enabled">{{ $salesBoostSettings['enabled'] ? 'سرویس فعال' : 'سرویس غیرفعال' }}</label>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">نرخ پایه هر پیامک (تومان)</label>
                        <input type="number" name="base_rate" class="form-control" min="0" value="{{ old('base_rate', $salesBoostSettings['base_rate']) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">مخاطبان باشگاه سراسری (نفر)</label>
                        <input type="number" name="global_pool_size" class="form-control" min="0" value="{{ old('global_pool_size', $salesBoostSettings['global_pool_size']) }}" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">ارسال سراسری</h5></div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">وقتی هیچ فیلتری انتخاب نشده است</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">کف مخاطب</label>
                                <input type="number" name="broadcast_min" class="form-control" min="1" value="{{ old('broadcast_min', $salesBoostSettings['broadcast_min']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">سقف مخاطب</label>
                                <input type="number" name="broadcast_max" class="form-control" min="1" value="{{ old('broadcast_max', $salesBoostSettings['broadcast_max']) }}" placeholder="خالی = نامحدود">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">ارسال هدفمند</h5></div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">با انتخاب حداقل یک فیلتر</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">کف مخاطب</label>
                                <input type="number" name="targeted_min" class="form-control" min="1" value="{{ old('targeted_min', $salesBoostSettings['targeted_min']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">سقف مخاطب</label>
                                <input type="number" name="targeted_max" class="form-control" min="1" value="{{ old('targeted_max', $salesBoostSettings['targeted_max']) }}" required>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h5 class="mb-0">افزایش نرخ فیلترها (تومان)</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach([
                        'filter_gender' => 'جنسیت',
                        'filter_venue_cafe' => 'سلیقه مکانی: کافه',
                        'filter_venue_restaurant' => 'سلیقه مکانی: رستوران',
                        'filter_grade' => 'گرید مشتری',
                        'filter_time_day' => 'زمانی: صبح تا عصر',
                        'filter_time_night' => 'زمانی: عصر تا شب',
                        'filter_exclude_inactive' => 'حذف مشتری خاموش',
                        'link_surcharge' => 'افزودن لینک به هر پیامک',
                    ] as $field => $label)
                        <div class="col-md-4">
                            <label class="form-label">{{ $label }}</label>
                            <input type="number" name="{{ $field }}" class="form-control" min="0" value="{{ old($field, $salesBoostSettings[$field]) }}" required>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">تغییرات روی درخواست‌های جدید اعمال می‌شود؛ درخواست‌های قبلی قیمت ثبت‌شده خود را حفظ می‌کنند.</small>
            <button type="submit" class="btn btn-primary">{{ ___('Save Changes') }}</button>
        </div>
    </form>
@endsection

@push('scripts_at_top')
    <script type="text/javascript">
        "use strict";
        var QuickMenu = {"page": "sales-boost", "subpage": "sales-boost-settings"};
    </script>
@endpush
