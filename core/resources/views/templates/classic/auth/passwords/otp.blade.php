@extends($activeTheme.'layouts.auth')
@section('auth_body_class', 'auth-body--minimal')
@section('title', ___('Verify OTP'))
@section('content')
    <div id="password-reset-app"></div>
@endsection

@push('scripts_at_bottom')
    @include($activeTheme.'auth.passwords.partials.scripts', [
        'step' => 'otp',
        'phone' => $phone ?? session('password_reset_phone'),
    ])
@endpush
