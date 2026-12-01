{{--
    Garcon brand logo from backend settings.
    site_logo        → dark mark for light backgrounds (admin: Site Logo Dark)
    site_logo_footer → light mark for dark backgrounds (admin: Footer Logo Light)
--}}
@php
    $garconBrandAlt = $settings->site_title ?? 'گارسون';
    $garconLogoFallback = asset('landing/garcon/assets/imgs/template/logo/favicon.svg');
    $garconLogoDarkUrl = storage_logo_url($settings->site_logo ?? null);
    $garconLogoLightUrl = storage_logo_url($settings->site_logo_footer ?? null);
    $garconHasLogoDark = $garconLogoDarkUrl !== null;
    $garconHasLogoLight = $garconLogoLightUrl !== null;
    $garconLogoOnLight = $garconHasLogoDark
        ? $garconLogoDarkUrl
        : ($garconHasLogoLight ? $garconLogoLightUrl : $garconLogoFallback);
    $garconLogoOnDark = $garconHasLogoLight
        ? $garconLogoLightUrl
        : ($garconHasLogoDark ? $garconLogoDarkUrl : $garconLogoFallback);
    $garconLogoPair = $garconHasLogoDark || $garconHasLogoLight;

    if ($garconHasLogoDark && $garconHasLogoLight) {
        $garconLogoClassOnLight = 'garcon-brand-logo garcon-brand-logo--on-light invert-0';
        $garconLogoClassOnDark = 'garcon-brand-logo garcon-brand-logo--on-dark invert-0';
    } elseif ($garconHasLogoDark) {
        // Dark mark: fine on light; keep theme invert on dark canvas
        $garconLogoClassOnLight = 'garcon-brand-logo garcon-brand-logo--on-light invert-0';
        $garconLogoClassOnDark = 'garcon-brand-logo garcon-brand-logo--on-dark';
    } elseif ($garconHasLogoLight) {
        // Light mark: fine on dark; invert on light canvas
        $garconLogoClassOnLight = 'garcon-brand-logo garcon-brand-logo--on-light';
        $garconLogoClassOnDark = 'garcon-brand-logo garcon-brand-logo--on-dark invert-0';
    } else {
        $garconLogoClassOnLight = 'garcon-brand-logo garcon-brand-logo--on-light';
        $garconLogoClassOnDark = 'garcon-brand-logo garcon-brand-logo--on-dark';
    }
@endphp

@if($garconLogoPair)
    <img
        class="{{ $garconLogoClassOnLight }}"
        src="{{ $garconLogoOnLight }}"
        alt="{{ $garconBrandAlt }}"
        width="120"
        height="32"
        decoding="async"
        fetchpriority="high"
    >
    <img
        class="{{ $garconLogoClassOnDark }}"
        src="{{ $garconLogoOnDark }}"
        alt=""
        width="120"
        height="32"
        decoding="async"
        loading="lazy"
        aria-hidden="true"
    >
@else
    <img
        class="garcon-brand-logo garcon-brand-logo--fallback"
        data-width="30"
        src="{{ $garconLogoFallback }}"
        alt="{{ $garconBrandAlt }}"
        width="30"
        height="30"
        decoding="async"
        fetchpriority="high"
    >
@endif
