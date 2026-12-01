/**
 * Keep ScrollTrigger / ScrollSmoother in sync after load and real width changes.
 * Stacking cards + throwable logos run on all viewports (same as desktop).
 */
(function () {
    'use strict';

    function refreshTriggers() {
        if (typeof ScrollTrigger === 'undefined') return;
        ScrollTrigger.refresh();
    }

    /**
     * Footer fade items can stay opacity:0 if ScrollTrigger misses a start
     * (late reCAPTCHA reflow, ScrollSmoother race). Force them visible once
     * they have entered (or passed) the viewport.
     */
    function revealStuckFooterFades() {
        if (typeof gsap === 'undefined') return;
        var items = document.querySelectorAll('.footer-12 .at_fade_anim');
        if (!items.length) return;

        var vh = window.innerHeight || document.documentElement.clientHeight;
        items.forEach(function (el) {
            var opacity = parseFloat(window.getComputedStyle(el).opacity);
            if (!(opacity < 0.05)) return;
            var rect = el.getBoundingClientRect();
            if (rect.top < vh * 0.95 && rect.bottom > 0) {
                gsap.to(el, { opacity: 1, x: 0, y: 0, duration: 0.35, overwrite: 'auto' });
            }
        });
    }

    function onLoad() {
        refreshTriggers();
        window.setTimeout(refreshTriggers, 250);
        window.setTimeout(function () {
            refreshTriggers();
            revealStuckFooterFades();
        }, 800);
        // reCAPTCHA iframe often lands after first paints
        window.setTimeout(function () {
            refreshTriggers();
            revealStuckFooterFades();
        }, 2000);
    }

    if (document.readyState === 'complete') {
        onLoad();
    } else {
        window.addEventListener('load', onLoad);
    }

    window.addEventListener('orientationchange', function () {
        window.setTimeout(function () {
            refreshTriggers();
            revealStuckFooterFades();
        }, 150);
    });

    var lastWidth = window.innerWidth;
    window.addEventListener(
        'resize',
        function () {
            var w = window.innerWidth;
            if (Math.abs(w - lastWidth) < 2) return;
            lastWidth = w;
            refreshTriggers();
            revealStuckFooterFades();
        },
        { passive: true }
    );
})();
