{{--
    Process merge — traditional operation bubbles unified into Garcon.
--}}
@php
    $processBubbles = [
        ['label' => 'وقت', 'x' => 16, 'y' => 28, 'mx' => 24, 'my' => 26, 'size' => 7.4, 'tone' => 'indigo'],
        ['label' => 'صف', 'x' => 36, 'y' => 18, 'mx' => 50, 'my' => 18, 'size' => 6.4, 'tone' => 'cyan'],
        ['label' => 'پیجر', 'x' => 62, 'y' => 17, 'mx' => 76, 'my' => 27, 'size' => 6.9, 'tone' => 'warm'],
        ['label' => 'ویتر', 'x' => 82, 'y' => 31, 'mx' => 22, 'my' => 47, 'size' => 6.2, 'tone' => 'indigo'],
        ['label' => 'تجهیزات سنتی', 'x' => 22, 'y' => 57, 'mx' => 50, 'my' => 41, 'size' => 8.2, 'tone' => 'warm'],
        ['label' => 'رفت و آمد', 'x' => 77, 'y' => 58, 'mx' => 78, 'my' => 50, 'size' => 7.6, 'tone' => 'cyan'],
        ['label' => 'مراجعه به صندوق', 'x' => 28, 'y' => 82, 'mx' => 25, 'my' => 72, 'size' => 8.6, 'tone' => 'indigo'],
        ['label' => 'سوال مشتری', 'x' => 52, 'y' => 84, 'mx' => 50, 'my' => 78, 'size' => 7.7, 'tone' => 'warm'],
        ['label' => 'حسابداری', 'x' => 73, 'y' => 81, 'mx' => 75, 'my' => 72, 'size' => 7.3, 'tone' => 'cyan'],
    ];
@endphp

<section id="process-merge"
         class="process-merge process-merge--js relative"
         aria-labelledby="process-merge-heading">
    <div class="process-merge__glow pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="process-merge__orb process-merge__orb--cyan"></div>
        <div class="process-merge__orb process-merge__orb--warm"></div>
    </div>

    <div class="process-merge__pin relative z-[1]" data-process-merge-pin>
        <div class="process-merge__inner">
            <header class="process-merge__header" data-process-merge-header>
                <span class="process-merge__kicker">یکپارچه‌سازی عملیات</span>
                <h2 id="process-merge-heading" class="process-merge__title">
                    <span class="sr-only">فرایندهای پراکنده، در یک تجربه ساده جمع می‌شوند.</span>
                    <span class="process-merge__title-stack" data-process-merge-title-stack aria-hidden="true">
                        <span class="process-merge__title-outline">فرایندهای پراکنده، در یک تجربه ساده جمع می‌شوند.</span>
                        <span class="process-merge__title-fill" data-process-merge-title-fill>فرایندهای پراکنده، در یک تجربه ساده جمع می‌شوند.</span>
                    </span>
                </h2>
            </header>

            <div class="process-merge__stage"
                 data-process-merge-stage
                 role="list"
                 aria-label="فرایندهای سنتی که در Garcon ساده می‌شوند">
                <div class="process-merge__center-guide" aria-hidden="true"></div>

                @foreach ($processBubbles as $index => $bubble)
                    <div class="process-merge__bubble process-merge__bubble--{{ $bubble['tone'] }}"
                         data-process-merge-bubble
                         role="listitem"
                         style="--bubble-x: {{ $bubble['x'] }}%; --bubble-y: {{ $bubble['y'] }}%; --bubble-mobile-x: {{ $bubble['mx'] }}%; --bubble-mobile-y: {{ $bubble['my'] }}%; --bubble-size: {{ $bubble['size'] }}rem; --bubble-i: {{ $index }}">
                        <span>{{ $bubble['label'] }}</span>
                    </div>
                @endforeach

                <div class="process-merge__result" data-process-merge-result aria-live="polite">
                    <strong>Garcon</strong>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    @vite(['resources/js/landing-process-merge.js'])
@endpush
