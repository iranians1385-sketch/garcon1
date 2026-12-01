{{--
    Order flow — scroll-stacked cards adapted from the provided GSAP reference.
--}}
@php
    $flowSteps = [
        [
            'eyebrow' => 'مرحله ۰۱',
            'title' => 'اسکن منو بدون مراجعه به پیشخوان',
            'desc' => 'اسکن منو بدون  هدر  رفت کاغذ و زمان',
            'image' => 'landing/order-flow-scan.png',
        ],
        [
            'eyebrow' => 'مرحله ۰۲',
            'title' => 'ثبت سفارش',
            'desc' => 'مشاهده عکس غذا و امکان سفارش دوم یا سوم باعث افزایش فروش %300 می‌شود.',
            'image' => 'landing/order-flow-order.png',
        ],
        [
            'eyebrow' => 'مرحله ۰۳',
            'title' => 'پرداخت',
            'desc' => 'پرداخت با دریافت نام و شماره مشتری همراه است + سریع ترین درگاه پرداخت.',
            'image' => 'landing/order-flow-payment.png',
        ],
        [
            'eyebrow' => 'مرحله ۰۴',
            'title' => 'رهگیری و تحویل',
            'desc' => 'رهگیری وضعیت سفارش در مطبخ و میز مشتری و مدیر مجموعه.',
            'image' => 'landing/order-flow-delivery.png',
        ],
        [
            'eyebrow' => 'جمع‌بندی',
            'title' => 'همش تو گارسون',
            'desc' => 'از اسکن منو تا تحویل، همه چیز در یک تجربه واحد و یکپارچه کنار هم قرار می‌گیرد.',
            'featured' => true,
        ],
    ];
    $preloadImages = array_values(array_filter(array_slice($flowSteps, 0, 2), fn ($step) => ! empty($step['image'])));
@endphp

@push('head')
    @foreach ($preloadImages as $preloadIndex => $step)
        <link rel="preload"
              as="image"
              href="{{ asset($step['image']) }}"
              @if ($preloadIndex === 0) fetchpriority="high" @endif>
    @endforeach
@endpush

<section id="order-flow"
         class="order-flow relative"
         aria-labelledby="order-flow-heading">
    <div class="order-flow__glow pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="order-flow__orb order-flow__orb--cyan"></div>
        <div class="order-flow__orb order-flow__orb--warm"></div>
    </div>

    <div class="order-flow__inner relative z-[1]">
        <header class="order-flow__header">
            <span class="order-flow__kicker">مسیر سفارش حضوری</span>
            <h2 id="order-flow-heading" class="order-flow__title">
                <span class="sr-only">چهار مرحله ساده؛ یک تجربه کامل.</span>
                <span class="order-flow__title-stack" data-order-flow-title-stack aria-hidden="true">
                    <span class="order-flow__title-outline">
                        <span>چهار مرحله ساده؛</span>
                        <span class="order-flow__title-muted-line">یک تجربه کامل.</span>
                    </span>
                    <span class="order-flow__title-fill" data-order-flow-title-fill>
                        <span>چهار مرحله ساده؛</span>
                        <span class="order-flow__title-muted-line">یک تجربه کامل.</span>
                    </span>
                </span>
            </h2>
        </header>

        <div class="order-flow__cards" data-order-flow-cards>
            @foreach ($flowSteps as $index => $step)
                @php
                    $stepNumber = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                @endphp
                <div class="order-flow__card-wrapper"
                     data-order-flow-card-wrapper
                     style="--flow-top: {{ 76 + ($index * 14) }}px; --flow-layer: {{ $index + 1 }}">
                    <article class="order-flow__card{{ ! empty($step['image']) ? ' order-flow__card--image' : '' }}{{ ! empty($step['featured']) ? ' order-flow__card--featured' : '' }}"
                             data-order-flow-card
                             style="--flow-progress: {{ ($index + 1) * 20 }}%">
                        @if (! empty($step['image']))
                            <img
                                src="{{ asset($step['image']) }}"
                                alt=""
                                class="order-flow__card-bg"
                                aria-hidden="true"
                                width="1024"
                                height="764"
                                loading="{{ $index < 2 ? 'eager' : 'lazy' }}"
                                decoding="async"
                                @if ($index < 2) fetchpriority="high" @endif
                                onload="this.classList.add('is-loaded')"
                            />
                        @endif

                        <div class="order-flow__card-body">
                            <span class="order-flow__card-index">{{ $stepNumber }}</span>
                            <h3 class="order-flow__card-title">{{ $step['title'] }}</h3>
                            <p class="order-flow__card-desc">{{ $step['desc'] }}</p>
                        </div>

                        @unless ($loop->last)
                            <span class="order-flow__card-line" aria-hidden="true"></span>
                        @endunless
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>

@push('scripts')
    @vite(['resources/js/landing-order-flow.js'])
@endpush
