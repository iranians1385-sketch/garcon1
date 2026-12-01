@extends('errors.layout')

@section('title', __('Page Expired'))
@section('code', '419')
@section('message', __('Page Expired'))
@section('description')
    {{ __('Your session has expired. This usually happens when the page has been open for too long.') }}
    {{ __('Please refresh the page or log in again.') }}
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err__btn err__btn--primary">
        {{ __('Refresh Page') }}
    </button>
    <a href="{{ route('login') }}" class="err__btn err__btn--ghost">
        {{ __('Go to Login') }}
    </a>
@endsection

@section('meta')
    {{ __('Auto-refreshing in') }} <span id="countdown">5</span> {{ __('seconds') }}...
@endsection

@push('scripts')
<script src="{{ asset('assets/global/js/session-recovery.js') }}"></script>
<script>
    var countdownElement = document.getElementById('countdown');
    var countdown = 5;
    var isFa = (document.documentElement.lang || '').toLowerCase().indexOf('fa') === 0
        || (document.documentElement.getAttribute('dir') || '') === 'rtl';
    var reloadMessage = isFa
        ? 'توکن امنیتی صفحه منقضی شده بود؛ صفحه به‌صورت خودکار تازه‌سازی شد.'
        : 'The page security token had expired; the page was refreshed automatically.';

    var interval = setInterval(function () {
        countdown--;
        if (countdownElement) {
            countdownElement.textContent = countdown;
        }

        if (countdown <= 0) {
            clearInterval(interval);

            if (window.CallbellSessionRecovery) {
                window.CallbellSessionRecovery.reloadWithNotice('csrf_expired_reload', reloadMessage);
                return;
            }

            try {
                sessionStorage.setItem('cb_auto_reload_notice', JSON.stringify({
                    message: reloadMessage,
                    type: 'info',
                    at: Date.now()
                }));
            } catch (e) {}
            window.location.reload();
        }
    }, 1000);

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>
@endpush
