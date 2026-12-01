{{--
    Fund emptying — ScrollTrigger illustration for صندوق خروج افراد
--}}
@php
    $people = [
        ['row' => 'front', 'slot' => 'left', 'exit' => 'last'],
        ['row' => 'front', 'slot' => 'center', 'exit' => 'last'],
        ['row' => 'front', 'slot' => 'right', 'exit' => 'first'],
        ['row' => 'side', 'slot' => 'right', 'exit' => 'middle'],
    ];
@endphp

<section id="fund-emptying"
         class="fund-emptying relative"
         aria-labelledby="fund-emptying-heading">
    <div class="fund-emptying__inner relative z-[1]">
        <h2 id="fund-emptying-heading" class="sr-only">خالی شدن صندوق</h2>

        <div class="fund-emptying__stage" data-fund-stage>
            <div class="fund-emptying__people" aria-hidden="true">
                @foreach ($people as $person)
                    <span class="fund-emptying__person fund-emptying__person--{{ $person['row'] }} fund-emptying__person--{{ $person['slot'] }}"
                          data-fund-person
                          data-fund-exit="{{ $person['exit'] }}"
                          style="--person-i: {{ $loop->index }}"></span>
                @endforeach
            </div>

            <p class="fund-emptying__result" data-fund-result>
                حذف صف
            </p>

            <div class="fund-emptying__box" data-fund-box>
                <span class="fund-emptying__cashier-head" aria-hidden="true"></span>
                <div class="fund-emptying__box-shine" aria-hidden="true"></div>
                <span class="fund-emptying__label">صندوق</span>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    @vite(['resources/js/landing-fund-emptying.js'])
@endpush
