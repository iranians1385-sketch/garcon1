@extends('landing.garcon.layouts.auth')

@section('title', 'ورود')
@section('meta_description', 'ورود به گارسون')

@section('content')
    <div id="login-app"></div>
@endsection

@push('scripts_at_bottom')
    <script>
        window.loginRoutes = {
            login: @json(route('login')),
            register: @json(route('register')),
            passwordRequest: @json(route('password.request')),
            home: @json(route('home')),
        };

        window.loginLabels = {
            welcomeBack: 'خوش امدی',
            dontHaveAccount: 'هنوز مجموعه نداری؟ از اینجا شروع کن',
            register: 'ثبت‌نام',
            phoneNumber: 'شماره موبایل',
            password: 'رمز عبور',
            passwordPlaceholder: 'رمز عبورت',
            rememberMe: 'همین دستگاه یادم بماند',
            forgotPassword: 'رمز را فراموش کردی؟',
            login: 'بزن بریم',
            continue: 'ادامه',
            back: 'صفحه اصلی',
            pleaseWait: 'داره وارد می‌شه...',
            phoneRequired: 'شماره موبایل را وارد کن',
            passwordRequired: 'رمز عبور را وارد کن',
            loginFailed: 'این ترکیب درست نبود. یک‌بار دیگر امتحان کن.',
            stepOf: 'مرحله :current از :total',
            phonePlaceholder: '۰۹۱۲۱۲۳۴۵۶۷',
            phoneHint: '',
            phoneInvalid: 'شماره موبایل معتبر نیست',
            logoAlt: 'گارسون',
            togglePassword: 'نمایش رمز',
        };

        window.loginServerErrors = @json($errors->toArray());
        window.loginOld = {
            phone: @json(old('phone')),
            remember: @json(old('remember')),
        };

        window.loginLogoUrl = @json(asset('landing/garcon/assets/imgs/template/logo/favicon.svg'));
        window.loginDirection = 'rtl';
        window.csrfToken = @json(csrf_token());
    </script>
    @vite(['resources/js/login.js'])
@endpush
