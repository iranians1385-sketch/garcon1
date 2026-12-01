@extends($activeTheme . 'layouts.auth')
@section('auth_body_class', 'auth-body--minimal')
@section('title', ___('Reset Password'))
@section('content')
    <div id="password-reset-app"></div>
@endsection

@push('scripts_at_bottom')
    @include($activeTheme.'auth.passwords.partials.scripts', [
        'step' => 'reset',
        'phone' => $phone ?? session('password_reset_phone'),
    ])
@endpush
