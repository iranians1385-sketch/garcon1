@extends($activeTheme . 'layouts.app')
@section('title', ___('permissions'))
@section('content')
    <div class="dashboard-box margin-top-0">
        <!-- Headline -->
        <div class="headline">
            <h3 style="font-family: vazir; margin: 0;"><i class="icon-feather-settings"></i>ویرایش حساب</h3>
        </div>


        <div class="container mt-3 vazir">
            <form action="{{ route('accountants.update', $user) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="col-xl-12 col-md-12 mb-3">
                    <div class="form-group">
                        <label>مجموعه‌های مرتبط:</label>
                        <select name="restaurants[]" class="with-border form-control selectpicker" multiple="multiple">
                            @foreach ($restaurants as $restaurant)
                                <option value="{{ $restaurant->id }}"
                                    {{ in_array($restaurant->id, $userRestaurants) ? 'selected' : '' }}>
                                    {{ $restaurant->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-xl-12 col-md-12">
                    <div class="submit-field">
                        <h5>نام :</h5>
                        <div class="">
                            <input type="text" class="with-border" id="name" name="name"
                                value="{{ $user->name }}">
                        </div>
                        @error('username')
                            <span class='status-not-available'>{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="col-xl-12 col-md-12">
                    <div class="submit-field">
                        <h5>{{ ___('Username') }} *</h5>
                        <div class="">
                            <input type="text" class="with-border" id="username" name="username"
                                value="{{ $user->username }}">
                        </div>
                        @error('username')
                            <span class='status-not-available'>{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="col-xl-12 col-md-12">
                    <div class="submit-field">
                        <h5>{{ ___('Email') }} *</h5>
                        <div class="">
                            <input type="text" class="with-border" id="email" name="email"
                                value="{{ $user->email }}">
                        </div>
                        @error('email')
                            <span class='status-not-available'>{{ $message }}</span>
                        @enderror
                    </div>
                </div>


                <div class="col-xl-12 col-md-12">
                    <div class="submit-field">
                        <h5>رمز عبور جدید (اختیاری):</h5>
                        <div class="">
                            <input type="text" class="with-border" id="password" name="password">
                        </div>
                        @error('email')
                            <span class='status-not-available'>{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="col-xl-12 col-md-12">
                    <div class="submit-field">
                        <h5>{{ ___('Country') }} *</h5>
                        <select name="country" id="country" class="with-border " data-live-search="true" required>
                            <option value="" disabled selected>{{ ___('Choose') }}</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}"
                                    {{ $user->country === $country->name ? 'selected' : '' }}>{{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>


                </div>

                <div class="col-xl-12 col-md-12 mb-3">
                    <div class="form-group">
                        <label for="permission">پرمیشن:</label>
                        <select name="permission" id="permission" class="with-border form-control" required>
                            <option value="accountant" {{ $user->permission === 'accountant' ? 'selected' : '' }}>حسابدار
                            </option>
                            <option value="receiver" {{ $user->permission === 'receiver' ? 'selected' : '' }}>دریافت‌کننده
                            </option>
                        </select>
                    </div>
                </div>

                <div class="col-xl-12 col-md-12">
                    <div class="form-group">
                        <label for="avatar">آواتار:</label>
                        <input style="padding:11px" type="file" name="avatar" id="avatar"
                            class="form-control with-border">
                    </div>
                </div>

                <div class="col-xl-12 col-md-12 my-3">
                    <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                </div>
            </form>
        </div>
    </div>

@endsection
