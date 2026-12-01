{{-- Always hide native splash in the mobile app (login + dashboard). --}}
@if (!request()->is('admin*'))
    @vite(['resources/js/capacitor-splash.js'])
@endif

{{-- Full native bridge (FCM, status bar) only for authenticated panel users. --}}
@if (auth()->check() && !request()->is('admin*'))
    @vite(['resources/js/capacitor-bridge.js'])
@endif
