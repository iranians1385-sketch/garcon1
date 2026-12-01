{{--
    Google Search favicon guidelines:
    - square (1:1), preferably ≥48px
    - stable crawlable URLs
    - declare rel="icon" (not only shortcut icon)
--}}
@php
    $garconFavicon48 = garcon_brand_favicon_url(48);
    $garconFavicon96 = garcon_brand_favicon_url(96);
    $garconFavicon192 = garcon_brand_favicon_url(192);
    $garconFavicon512 = garcon_brand_favicon_url(512);
    $garconAppleTouch = asset('landing/garcon/assets/imgs/template/logo/apple-touch-icon.png');
    $garconFaviconIco = asset('favicon.ico');
    $garconManifest = asset('site.webmanifest');
@endphp
<link rel="icon" href="{{ $garconFaviconIco }}" sizes="any">
<link rel="icon" type="image/png" sizes="48x48" href="{{ $garconFavicon48 }}">
<link rel="icon" type="image/png" sizes="96x96" href="{{ $garconFavicon96 }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ $garconFavicon192 }}">
<link rel="icon" type="image/png" sizes="512x512" href="{{ $garconFavicon512 }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ $garconAppleTouch }}">
<link rel="manifest" href="{{ $garconManifest }}">
<link rel="shortcut icon" href="{{ $garconFaviconIco }}">
