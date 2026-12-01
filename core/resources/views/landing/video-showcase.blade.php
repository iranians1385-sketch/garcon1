{{--
    Video showcase — placeholder frame until media is ready
--}}
@php
    $videoTitle = 'فراتر از منوی دیجیتال؛';
    $videoSubtitle = 'دیجیتالی‌سازی یکپارچه مجموعه شما';
    $videoSrc = null; // set URL when ready, e.g. asset('storage/videos/intro.mp4')
@endphp

<section id="video-showcase"
         class="video-showcase video-showcase--js relative pt-6 pb-16 sm:pt-8 sm:pb-24"
         aria-labelledby="video-showcase-heading">

    <div class="video-showcase__glow pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="video-showcase__orb video-showcase__orb--warm"></div>
        <div class="video-showcase__orb video-showcase__orb--indigo"></div>
    </div>

    <div class="video-showcase__inner relative z-[1] mx-auto w-full max-w-[960px] px-4 sm:px-6">

        <header class="video-showcase__header" data-video-header>
            <p class="video-showcase__eyebrow" data-video-eyebrow>تجربه گارسون</p>

            <h2 id="video-showcase-heading" class="video-showcase__title" data-video-title>
                <span class="video-showcase__title-text">{{ $videoTitle }}</span>
            </h2>

            <p class="video-showcase__subtitle" data-video-subtitle>
                {{ $videoSubtitle }}
            </p>
        </header>

        <div class="video-showcase__media-wrap" data-video-media>
            <div class="video-showcase__frame">
                <div class="video-showcase__frame-border" aria-hidden="true"></div>
                <div class="video-showcase__frame-shine" aria-hidden="true"></div>

                @if ($videoSrc)
                    <video class="video-showcase__video"
                           controls
                           playsinline
                           preload="metadata"
                           poster="{{ $videoPoster ?? '' }}">
                        <source src="{{ $videoSrc }}" type="video/mp4">
                    </video>
                @else
                    <div class="video-showcase__placeholder" role="img" aria-label="محل نمایش ویدیو — به‌زودی">
                        <div class="video-showcase__placeholder-grid" aria-hidden="true"></div>
                        <div class="video-showcase__placeholder-vignette" aria-hidden="true"></div>

                        <button type="button"
                                class="video-showcase__play"
                                tabindex="-1"
                                aria-hidden="true"
                                disabled>
                            <span class="video-showcase__play-ring" aria-hidden="true"></span>
                            <svg class="video-showcase__play-icon" width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                                <path d="M11 8.5v11l9-5.5-9-5.5z" fill="currentColor"/>
                            </svg>
                        </button>

                        <p class="video-showcase__placeholder-label">ویدیو به‌زودی</p>
                    </div>
                @endif
            </div>
        </div>

    </div>
</section>

@push('scripts')
    @vite(['resources/js/landing-video-showcase.js'])
@endpush
