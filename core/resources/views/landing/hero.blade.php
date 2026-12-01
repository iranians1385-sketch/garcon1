{{--
    Cinematic hero — layered aurora, orbital rings, gradient headline
--}}
<section id="hero"
         class="gothic-hero relative flex min-h-screen items-center justify-center overflow-hidden pt-[60px]"
         aria-labelledby="hero-heading">
        

    {{-- Atmospheric layers --}}
    <div class="gothic-hero__aurora pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="gothic-hero__aurora-blob gothic-hero__aurora-blob--1"></div>
        <div class="gothic-hero__aurora-blob gothic-hero__aurora-blob--2"></div>
        <div class="gothic-hero__aurora-blob gothic-hero__aurora-blob--3"></div>
    </div>

    <div class="gothic-hero__rings pointer-events-none absolute inset-0 flex items-center justify-center" aria-hidden="true">
        <div class="gothic-hero__ring gothic-hero__ring--1"></div>
        <div class="gothic-hero__ring gothic-hero__ring--2"></div>
        <div class="gothic-hero__ring gothic-hero__ring--3"></div>
    </div>

    <div class="gothic-hero__beam pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="gothic-hero__glow pointer-events-none absolute inset-0" aria-hidden="true"></div>

    <div class="gothic-hero__watermark pointer-events-none absolute inset-0 flex items-center justify-center select-none" aria-hidden="true">
        <span>گارسون</span>
    </div>

    <div class="gothic-hero__content relative z-10">
        <div class="gothic-hero__badge">
            <span class="gothic-hero__badge-dot" aria-hidden="true"></span>
            <span class="gothic-hero__badge-text">کافه آبمیوه رستوران </span>
            <span class="gothic-hero__badge-shimmer" aria-hidden="true"></span>
        </div>

        <div class="gothic-hero__headline">
            <h1 id="hero-heading" class="gothic-hero__title">
                <span class="sr-only">با گارسون، پذیراییت رو سریع‌تر، ساده‌تر و لذیذ‌تر می‌شود</span>

                <span class="gothic-hero__title-line gothic-hero__title-line--1" aria-hidden="true">
                    <span class="gothic-hero__title-prefix">با</span>
                    <span class="gothic-hero__brand">گارسون</span><span class="gothic-hero__title-comma">،</span>
                    <span class="gothic-hero__title-em">مشتری من</span>
                </span>

                <span class="gothic-hero__title-stack" aria-hidden="true">
                    <span class="gothic-hero__title-line gothic-hero__title-line--2">
                        <span class="gothic-hero__rotator-wrap">
                            <span class="gothic-hero__rotator-glow" aria-hidden="true"></span>
                            <span class="gothic-hero__rotator rotating-text" data-hero-rotator>
                                @foreach ([
                                    ['text' => 'بیشتر‌سفارش‌میده', 'tone' => 'fast'],
                                    ['text' => 'راحت‌تر و راضی‌تره', 'tone' => 'simple'],
                                    ['text' => 'سر میز، خارج‌از صف', 'tone' => 'tasty'],
                                ] as $word)
                                    <span class="gothic-hero__rotator-word gothic-hero__rotator-word--{{ $word['tone'] }} word">{{ $word['text'] }}</span>
                                @endforeach
                            </span>
                        </span>
                    </span>
                    <!-- <span class="gothic-hero__title-line gothic-hero__title-line--3">می‌شه</span> -->

                </span>
            </h1>
        </div>
<!-- 
        <p class="gothic-hero__tagline">
        سادگی، در مقیاسِ بزرگ    
        </p> -->

        <div class="gothic-hero__accent-line" aria-hidden="true">
            <span class="gothic-hero__accent-gem gothic-hero__accent-gem--start">◆</span>
            <span class="gothic-hero__accent-gem gothic-hero__accent-gem--end">◆</span>
        </div>

        <!-- <div class="gothic-hero__ctas">
            <a href="{{ route('register') }}" class="landing-btn-primary gothic-hero__cta-btn gothic-hero__cta-btn--1">
                <span class="gothic-hero__cta-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 2v12M2 8h12" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
                </span>
                شروع گارسون
            </a>
            <a href="{{ route('contact') }}" class="landing-btn-secondary gothic-hero__cta-btn gothic-hero__cta-btn--2">
                <span class="gothic-hero__cta-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 4.5h10v7H3zM6.5 8l3 2v-4l-3 2z" stroke="currentColor" stroke-width="1.25" stroke-linejoin="round"/></svg>
                </span>
                مشاهده دمو
            </a>
        </div> -->

        <div class="gothic-hero__scroll-hint" aria-hidden="true">
            <span class="gothic-hero__scroll-line"></span>
            <span class="gothic-hero__scroll-text">و یازده ویژگی خوب دیگه</span>
        </div>
    </div>

</section>

@push('scripts')
    @vite(['resources/js/landing-hero-rotator.js'])
@endpush
