{{-- Native Garcon landing CTA pair (hero-style primary + underline secondary) --}}
@php
    $ctaPrimaryHref = $ctaPrimaryHref ?? route('contact');
    $ctaPrimaryLabel = $ctaPrimaryLabel ?? 'تماس با ما';
    $ctaSecondaryHref = $ctaSecondaryHref ?? route('home');
    $ctaSecondaryLabel = $ctaSecondaryLabel ?? 'بازگشت به خانه';
@endphp
<div class="garcon-legal__cta">
    <a class="sec-1-home-12__btn-primary garcon-page-cta-primary" href="{{ $ctaPrimaryHref }}">
        <span class="sec-1-home-12__btn-primary-label">{{ $ctaPrimaryLabel }}</span>
        <span class="sec-1-home-12__btn-primary-icon" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none">
                <path d="M7 17L17 7M17 7H8M17 7V16" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </span>
    </a>
</div>
