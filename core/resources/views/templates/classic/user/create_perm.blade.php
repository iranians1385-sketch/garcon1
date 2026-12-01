@extends($activeTheme . 'layouts.app')
@section('title', ___('CreatePermissions'))
@section('content')
    <div class="dashboard-box margin-top-0">
        <!-- Headline -->
        <div class="headline">
            <h3 style="font-family: vazir;margin:0"><i class="icon-feather-settings"></i> ایجاد کاربر جدید</h3>
        </div>
        <div class="content with-padding vazir">
            <div class="container">
                <form action="{{ route('accountants.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="col-xl-12 col-md-12" style="margin-bottom: 16px">
                        <label for="restaurants">انتخاب مجموعه‌ها:</label>
                        <select name="restaurants[]" id="restaurants" class="form-control with-border selectpicker" multiple
                            required>
                            @foreach ($restaurants as $restaurant)
                                <option value="{{ $restaurant->id }}">{{ $restaurant->title }}</option>
                            @endforeach
                        </select>

                    </div>

                    <div class="col-xl-12 col-md-12">
                        <div class="form-group">
                            <label for="name">نام:</label>
                            <input type="text" name="name" id="name" class="form-control with-border" required>
                            @error('name')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12">
                        <div class="form-group">
                            <label for="username">نام کاربری:</label>
                            <input type="text" name="username" id="username" class="form-control with-border" required>
                            @error('username')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12">
                        <div class="form-group">
                            <label for="email">ایمیل:</label>
                            <input type="email" name="email" id="email" class="form-control with-border" required>
                            @error('email')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12">
                        <div class="form-group">
                            <label for="password">رمز عبور:</label>
                            <input type="password" name="password" id="password" class="form-control with-border" required>
                            @error('password')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12">
                        <div class="submit-field">
                            <h5>{{ ___('Country') }} *</h5>
                            <select style="padding: 0" name="country" id="country" class="with-border "
                                data-live-search="true" required>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                                @endforeach
                            </select>
                            @error('country')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12 mb-3">
                        <div class="form-group">
                            <label for="permission">نوع پرمیشن:</label>
                            <select name="permission" id="permission" class="form-control with-border" required>
                                <option value="accountant">حسابدار</option>
                                <option value="receiver">دریافت‌کننده</option>
                            </select>
                            @error('permission')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12">
                        <div class="form-group">
                            <label for="avatar">آواتار:</label>
                            <input style="padding:11px" type="file" name="avatar" id="avatar"
                                class="form-control with-border">
                            @error('avatar')
                                <div style="color: red; font-size: 12px;">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-xl-12 col-md-12">
                        <button type="submit" class="btn btn-primary with-border my-3">ایجاد کاربر</button>
                    </div>
                </form>
            </div>
        </div>

    @endsection
