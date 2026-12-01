@extends($activeTheme.'layouts.auth')
@section('auth_body_class', 'auth-body--minimal')
@section('title', ___('Sign Up'))
@section('robots', 'noindex, nofollow')
@section('content')

    <div id="register-app"></div>
@endsection

@push('scripts_at_bottom')
    <script>
        window.registerRoutes = {
            step1: @json(route('register.step1')),
            step2: @json(route('register.step2')),
            resendOtp: @json(route('register.otp.resend')),
            verifyOtp: @json(route('register.otp.verify')),
            login: @json(route('login')),
            home: @json(route('home')),
        };

        window.registerLabels = {
            title: @json(___('Create Account')),
            heroText: @json(___('Create your account in a few simple steps.')),
            otpHint: @json(___('Enter the code sent to your phone.')),
            togglePassword: @json(___('Toggle password visibility')),
            step2Title: @json(___('Set Password')),
            step3Title: @json(___('Verify Phone')),
            step4Title: @json(___('Account Created!')),
            haveAccount: @json(___('Already have an account?')),
            login: @json(___('Log In')),
            username: @json(___('Username')),
            phoneNumber: @json(___('Phone Number')),
            password: @json(___('Password')),
            passwordConfirm: @json(___('Confirm Password')),
            otpPlaceholder: @json(___('6-digit code')),
            otpLabel: @json(___('Verification Code')),
            continue: @json(___('Continue')),
            back: @json(___('Back')),
            verify: @json(___('Verify')),
            resendOtp: @json(___('Resend Code')),
            resendIn: @json(___('Resend in :seconds seconds')),
            goToDashboard: @json(___('Go to Dashboard')),
            pleaseWait: @json(___('Please wait...')),
            usernameRequired: @json(___('Username is required')),
            phoneRequired: @json(___('Phone number is required')),
            passwordRequired: @json(___('Password is required')),
            passwordConfirmRequired: @json(___('Password confirmation is required')),
            passwordMismatch: @json(___('Passwords do not match')),
            otpRequired: @json(___('Please enter the 6-digit code')),
            genericError: @json(___('Something went wrong. Please try again.')),
            devOtp: @json(___('Dev OTP')),
            stepOf: @json(___('Step :current of :total')),
            phonePlaceholder: @json(___('09123456789')),
            phoneHint: @json(___('Enter an Iranian mobile number starting with 09')),
            phoneInvalid: @json(___('Phone number must be a valid Iranian mobile number.')),
            logoAlt: @json(___('callbell')),
        };

        window.registerLogoUrl = @json(asset('storage/logo/'.$settings->site_logo));
        window.registerDirection = @json(current_language()->direction);
        window.csrfToken = @json(csrf_token());
    </script>
    @vite(['resources/js/register.js'])
@endpush
