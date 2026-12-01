<script>
    "use strict";
    var themecolor = @json($settings->theme_color);
    var template_name = @json(env('THEME_NAME'));
    var siteurl = @json(route('home'));
    var assetsUrl = @json(asset('assets'));
    var storageurl = @json(asset('storage'));
    var heartBeatRoute = @json(route('venues.heartbeat'));

    var LANG_LOGGED_IN_SUCCESS = @json(___('Logged in successfully'));
    var LANG_DEVELOPED_BY = @json(___('Developed by'));
    var DEVELOPER_CREDIT = @json(@$settings->developer_credit);
    var LIVE_CHAT = @json(@$settings->live_chat);

    var LANG_NEW_ORDERS = @json(___('New Orders available.'));
    //
    // if ($("body").hasClass("rtl")) {
    //     var rtl = true;
    // } else {
    //     var rtl = false;
    // }

</script>

@stack('scripts_at_top')

<script src="{{ asset('assets/global/js/session-recovery.js') }}"></script>
<script src="{{ asset($activeThemeAssets.'js/main/auth.js') }}"></script>

<link rel="stylesheet" href="{{ asset($activeThemeAssets.'css/alertify.css') }}">
<script src="{{ asset($activeThemeAssets.'js/alertify.min.js') }}"></script>


@stack('scripts_at_bottom')

@if(\Session::has('quick_alert_message'))
    <script>
        Snackbar.show({
            text: @json(\Session::get('quick_alert_message')),

            @if(\Session::get('quick_alert_type') == 'error')
            actionText: '<i class="fas fa-times"></i>',
            showAction: true,
            duration: 100000,
            actionTextColor: '#ffffff',
            backgroundColor: '#ee5252'
            @elseif(\Session::get('quick_alert_type') == 'success')
            backgroundColor: '#383838'
            @elseif(\Session::get('quick_alert_type') == 'info')
            backgroundColor: '#45cfe1'
            @endif
        });
    </script>
@endif
