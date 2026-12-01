/**
 * Garson FA text animations
 * Word/line based — keeps Persian letter joining intact (no char split).
 * Requires: gsap, SplitText, ScrollTrigger (from plugin.js / main.js)
 */
(function () {
    'use strict';

    function splitTitleIntoWords(textEl) {
        // Preserve optional trailing <sup> (e.g. ®)
        const sup = textEl.querySelector('sup');
        const supHtml = sup ? sup.outerHTML : '';
        if (sup) sup.remove();

        const text = textEl.textContent.trim();
        textEl.setAttribute('aria-label', text);

        const words = text.split(/\s+/).filter(Boolean);
        const html = words
            .map(function (word, i) {
                return (
                    '<span class="word" aria-hidden="true" style="--word:' +
                    (i + 1) +
                    ';">' +
                    word +
                    '</span>'
                );
            })
            .join(' ');

        textEl.innerHTML = html + (supHtml ? ' ' + supHtml : '');
    }

    function initTitleWords() {
        var titles = document.querySelectorAll('.at-title-text-fa');
        if (!titles.length) return;
        titles.forEach(splitTitleIntoWords);
    }

    function initRevealWords() {
        if (typeof gsap === 'undefined' || typeof SplitText === 'undefined') return;

        var headings = document.querySelectorAll('.reveal-text-fa');
        if (!headings.length) return;

        gsap.registerPlugin(SplitText);
        if (typeof ScrollTrigger !== 'undefined') {
            gsap.registerPlugin(ScrollTrigger);
        }

        // Scrub feels unreliable with touch + ScrollSmoother; play-once is solid on small screens
        var preferPlayOnce =
            window.matchMedia && window.matchMedia('(max-width: 991.98px)').matches;

        headings.forEach(function (el) {
            var split = new SplitText(el, {
                type: 'words,lines',
                linesClass: 'split-line',
                wordsClass: 'split-word',
            });

            if (!split.words || !split.words.length) return;

            // RTL: slide in from the left (negative x) so the line-start
            // word on the right is never clipped by the container edge
            gsap.set(split.words, {
                opacity: 0.35,
                x: -8,
            });

            var vars = {
                x: 0,
                y: 0,
                opacity: 1,
                duration: 0.7,
                stagger: preferPlayOnce ? 0.08 : 0.12,
                ease: preferPlayOnce ? 'power2.out' : 'none',
            };

            if (preferPlayOnce) {
                vars.scrollTrigger = {
                    trigger: el,
                    start: 'top 85%',
                    toggleActions: 'play none none none',
                    once: true,
                };
            } else {
                vars.scrollTrigger = {
                    trigger: el,
                    start: 'top 80%',
                    end: 'top 20%',
                    markers: false,
                    scrub: 1,
                };
            }

            gsap.to(split.words, vars);
        });
    }

    function boot() {
        initTitleWords();
        initRevealWords();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        // main.js already ran; wait a tick so ScrollTrigger layout is ready
        setTimeout(boot, 0);
    }
})();
