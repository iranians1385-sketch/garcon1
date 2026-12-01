{{--
    Scroll-driven command center — intro + horizontal card scroll
--}}
@php
    $cmdTitle = 'پشت هر تجربه خوب، یک فرایند دقیق جریان دارد.';
    $steps = [
        [
            'label' => 'ازدحام',
            'headline' => 'دیگر لازم نیست مشتری برای یک سفارش ساده در صف بایستد؛',
            'desc' => 'منو، ثبت سفارش و پرداخت، مستقیم و بدون مراجعه به پیشخوان انجام می‌شود.',
        ],
        [
            'label' => 'ابهام',
            'headline' => 'وضعیت سفارش روشن است؛',
            'desc' => 'مشتری از ثبت تا آماده‌سازی و تحویل، مسیر سفارش را شفاف و قابل پیگیری می‌بیند.',
        ],
        [
            'label' => 'وقفه',
            'headline' => 'پرداخت، اطلاع‌رسانی و فراخوان، در یک مسیر یکپارچه انجام می‌شود؛',
            'desc' => 'بدون جابه‌جایی بین ابزارهای جدا، بدون مکث در تجربه سفارش.',
        ],
        [
            'label' => 'ابزارهای اضافه',
            'headline' => 'پیجر، منوی کاغذی و بخشی از وابستگی به تجهیزات سنتی کنار می‌رود؛',
            'desc' => 'گارسون چند بخش کلیدی تجربه سفارش حضوری را در یک بستر دیجیتال جمع می‌کند.',
        ],
    ];
@endphp

<section id="command-center"
         class="cmd-center cmd-center--js relative"
         aria-labelledby="cmd-center-heading">

    <div class="cmd-center__orbs pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="cmd-center__orb cmd-center__orb--warm"></div>
        <div class="cmd-center__orb cmd-center__orb--indigo"></div>
    </div>

    <div class="cmd-center__stack-scroll relative z-[1] w-full" data-cmd-stack-scroll>
        <div class="cmd-center__stack-pin" data-cmd-stack-pin>

            <header class="cmd-center__intro" data-cmd-intro>
                <h2 id="cmd-center-heading" class="cmd-center__title">
                    <span class="cmd-center__title-stack" data-cmd-title-stack>
                        <span class="cmd-center__title-outline" aria-hidden="true">{{ $cmdTitle }}</span>
                        <span class="cmd-center__title-fill" data-cmd-title-fill>{{ $cmdTitle }}</span>
                    </span>
                </h2>
                <p class="cmd-center__subtitle" data-cmd-subtitle>
                    <!-- گارسون داده‌ها، عملیات و گزارش‌ها را در یک جریان منظم کنار هم می‌آورد؛ -->
                </p>
            </header>

            <div class="cmd-center__stack-dock" data-cmd-stack-dock>
                <div class="cmd-center__cards-viewport" data-cmd-cards-viewport>
                    <div class="cmd-center__cards-track" data-cmd-cards-track>
                        @foreach ($steps as $index => $step)
                            <div class="cmd-center__card-wrapper" data-cmd-card-wrapper>
                                <article class="cmd-center__step cmd-center__step-card{{ $index === 0 ? ' is-active' : '' }}"
                                         data-cmd-step
                                         data-step-index="{{ $index }}"
                                         style="--step-i: {{ $index }}">
                                    <span class="cmd-center__step-label">{{ $step['label'] }}</span>
                                    <div class="cmd-center__step-headline-stack">
                                        <span class="cmd-center__step-headline-outline" aria-hidden="true">{{ $step['headline'] }}</span>
                                        <span class="cmd-center__step-headline-fill" data-cmd-step-headline-fill>{{ $step['headline'] }}</span>
                                    </div>
                                    <p class="cmd-center__step-desc" data-cmd-step-desc>{{ $step['desc'] }}</p>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

@push('scripts')
    @vite(['resources/js/landing-command-center.js'])
@endpush
