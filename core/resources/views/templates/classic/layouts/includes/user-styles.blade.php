<style>
    :root {
    @php $themecolor =$settings->theme_color;
        list($r, $g, $b)=sscanf($themecolor, "#%02x%02x%02x");

        $i =0.01;

        while($i <=1) {
            echo "--theme-color-" .str_replace('.', '_', $i).": rgba($r,$g,$b,$i);";
            $i +=0.01;
        }

        echo "--theme-color-1: rgba($r,$g,$b,1);";
    @endphp
    }
</style>

<style>
    .quick-alert-modern {
        position: fixed;
        bottom: 20px;
        z-index: 20000;
        pointer-events: none;
    }
    .quick-alert-modern[data-dir="rtl"] { left: 20px; right: auto; }
    .quick-alert-modern[data-dir="ltr"] { right: 20px; left: auto; }
    .quick-toast {
        width: min(360px, calc(100vw - 32px));
        display: flex;
        align-items: center;
        gap: 8px;
        pointer-events: auto;
        position: relative;
        overflow: hidden;
        padding: 10px 12px;
        border-radius: 10px;
        color: #111827;
        background: #fff;
        border: 1px solid #e5e7eb;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .08);
        transform: translateY(16px);
        opacity: 0;
        transition: transform .2s ease, opacity .2s ease;
    }
    .quick-toast + .quick-toast { margin-top: 10px; }
    .quick-toast.is-visible { transform: translateY(0); opacity: 1; }
    .quick-toast.is-closing { transform: translateY(8px); opacity: 0; }
    .quick-toast-success { border-inline-start: 4px solid #22c55e; }
    .quick-toast-error { border-inline-start: 4px solid #ef4444; }
    .quick-toast-info { border-inline-start: 4px solid #eab308; }
    .quick-toast-title { display: none; }
    .quick-toast-message { font-size: 13px; line-height: 1.5; word-break: break-word; color: #111827; }
    .quick-toast-body { flex: 1; min-width: 0; }
    .quick-toast-close {
        border: 0;
        background: transparent;
        color: #6b7280;
        font-size: 17px;
        line-height: 1;
        padding: 0 4px;
        cursor: pointer;
    }
    .quick-toast-progress {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 2px;
        width: 100%;
        background: #d1d5db;
        transform-origin: left center;
        animation: quickToastTimer 5s linear forwards;
    }
    .quick-toast-success .quick-toast-progress { background: #22c55e; }
    .quick-toast-error .quick-toast-progress { background: #ef4444; }
    .quick-toast-info .quick-toast-progress { background: #eab308; }
    [dir="rtl"] .quick-toast-progress { transform-origin: right center; }
    @keyframes quickToastTimer {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }
</style>


<link rel="stylesheet" href="{{ asset('assets/global/fonts/css/fontawesome.css') }}">
<link rel="stylesheet" href="{{ asset('assets/global/css/boxicons.css') }}">

<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/font.css') }}">


@stack('styles_vendor')
<script src="{{ asset($activeThemeAssets . 'js/color-modes.js') }}"></script>

<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/styles.css') }}?v={{ @filemtime(public_path($activeThemeAssets . 'css/styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/core.css') }}" class="template-customizer-core-css">
<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/theme-default.css') }}"
    class="template-customizer-theme-css">
<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/demo.css') }}">
<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/perfect-scrollbar.css') }}">
<link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/color.css') }}?v={{ @filemtime(public_path($activeThemeAssets . 'css/color.css')) ?: time() }}">
<script src="{{ asset($activeThemeAssets . 'js/helpers.js') }}"></script>
<script src="{{ asset($activeThemeAssets . 'js/config.js') }}"></script>



@if (current_language()->direction == 'rtl')
    <link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/rtl.css') }}">
@endif
<script src="{{ asset('assets/global/js/jquery.min.js') }}"></script>
@if (!empty(@$settings->external_code))
    {!! trim($settings->external_code) !!}
@endif

<style>
    /* رفع مشکل اسکرول سایدبار در موبایل */
    @media (max-width: 1199.98px) {
        .layout-menu {
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
        
        .layout-menu .menu-vertical {
            display: flex !important;
            flex-direction: column !important;
            height: 100% !important;
            overflow: hidden !important;
            flex: 1 1 auto !important;
        }
        
        .layout-menu .menu-inner {
            position: relative !important;
            top: auto !important;
            flex: 1 1 auto !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            -webkit-overflow-scrolling: touch !important;
            padding-bottom: 2rem !important;
            max-height: calc(100vh - 70px) !important;
        }
        
        /* اطمینان از اینکه app-brand در بالا ثابت بماند */
        .layout-menu .app-brand {
            flex-shrink: 0 !important;
            position: relative !important;
            z-index: 10 !important;
        }
        
        /* اطمینان از اینکه menu-inner-shadow درست کار کند */
        .layout-menu .menu-inner-shadow {
            display: none !important;
        }
    }
</style>
