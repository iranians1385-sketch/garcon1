{{--
    Landing page entry point
    ────────────────────────
    Extends the standalone landing layout and includes only the hero section.
    Additional sections (features, pricing, FAQ, etc.) will be added here later.
--}}
@extends('landing.layout')

@section('title', 'گارسون | سیستم هوشمند سفارش‌گیری و مدیریت مجموعه')
@section('description', 'گارسون راهکار یکپارچه سفارش‌گیری QR، مدیریت سفارش، پرداخت آنلاین، گزارش‌گیری و مدیریت شعب برای مجموعه‌ها، کافه‌ها و فودکورت‌ها است.')
@section('og_image', asset('storage/logo/'.@$settings->social_share_image))

@section('content')
    @include('landing.hero')
    @include('landing.fund-emptying')
    {{-- @include('landing.command-center') --}}
    @include('landing.order-flow')
    @include('landing.process-merge')
@endsection

@push('head')
    {{-- Structured data for SEO --}}
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "SoftwareApplication",
            "name": "Garcon",
            "applicationCategory": "BusinessApplication",
            "operatingSystem": "Web",
            "description": "سیستم هوشمند سفارش‌گیری و مدیریت مجموعه شامل منو دیجیتال، ثبت سفارش، پرداخت آنلاین، گزارش‌گیری و مدیریت چندشعبه‌ای.",
            "url": "{{ url()->current() }}",
            "inLanguage": "fa",
            "brand": {
                "@type": "Brand",
                "name": "Garcon"
            },
            "offers": {
                "@type": "Offer",
                "price": "0",
                "priceCurrency": "IRR",
                "availability": "https://schema.org/InStock"
            }
        }
    </script>
@endpush
