/**
 * Home 2 Section 13 — blog list → Swiper on narrow viewports
 * Desktop (≥992px): stacked blog-card-2 rows (design intact)
 * Below 992px: horizontal slider (when 3-column card layout breaks)
 */
(function () {
    'use strict';

    var root = document.querySelector('.home-2-section-13__slider');
    if (!root || typeof Swiper === 'undefined') return;

    var mq = window.matchMedia('(max-width: 991.98px)');
    var swiper = null;

    function enableSlider() {
        if (swiper) return;

        swiper = new Swiper(root, {
            slidesPerView: 1.08,
            spaceBetween: 14,
            speed: 520,
            grabCursor: true,
            watchOverflow: true,
            resistanceRatio: 0.65,
            pagination: {
                el: root.querySelector('.home-2-section-13__pagination'),
                clickable: true,
            },
            breakpoints: {
                480: { slidesPerView: 1.18, spaceBetween: 16 },
                576: { slidesPerView: 1.32, spaceBetween: 18 },
                768: { slidesPerView: 1.5, spaceBetween: 22 },
            },
        });

        root.classList.add('is-slider');
    }

    function disableSlider() {
        if (!swiper) return;
        swiper.destroy(true, true);
        swiper = null;
        root.classList.remove('is-slider');
    }

    function sync() {
        if (mq.matches) enableSlider();
        else disableSlider();
    }

    sync();

    if (typeof mq.addEventListener === 'function') {
        mq.addEventListener('change', sync);
    } else if (typeof mq.addListener === 'function') {
        mq.addListener(sync);
    }
})();
