/**
 * Lazy-load heavy Garcon landing scripts (Three.js, Matter, Swiper)
 * after idle or when their targets approach the viewport.
 */
(function () {
    'use strict';

    var scriptEl = document.currentScript || document.querySelector('script[data-asset-base]');
    var base = (scriptEl && scriptEl.getAttribute('data-asset-base')) || '/landing/garcon/assets/js';
    base = base.replace(/\/$/, '');

    var loaded = Object.create(null);
    var loading = Object.create(null);

    function loadScript(src) {
        if (loaded[src]) return Promise.resolve();
        if (loading[src]) return loading[src];

        loading[src] = new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = function () {
                loaded[src] = true;
                loading[src] = null;
                resolve();
            };
            s.onerror = function () {
                loading[src] = null;
                reject(new Error('Failed to load ' + src));
            };
            document.body.appendChild(s);
        });

        return loading[src];
    }

    function whenIdle(fn, timeout) {
        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(fn, { timeout: timeout || 2000 });
        } else {
            setTimeout(fn, Math.min(timeout || 2000, 400));
        }
    }

    function onVisible(el, fn, rootMargin) {
        if (!el) {
            fn();
            return;
        }
        if (typeof IntersectionObserver === 'undefined') {
            fn();
            return;
        }
        var io = new IntersectionObserver(
            function (entries) {
                for (var i = 0; i < entries.length; i++) {
                    if (entries[i].isIntersecting) {
                        io.disconnect();
                        fn();
                        break;
                    }
                }
            },
            { rootMargin: rootMargin || '200px 0px' }
        );
        io.observe(el);
    }

    function waitForJQuery(cb) {
        var tries = 0;
        (function tick() {
            if (typeof window.jQuery !== 'undefined') {
                cb(window.jQuery);
                return;
            }
            if (++tries > 100) return;
            setTimeout(tick, 50);
        })();
    }

    function loadMatterStack() {
        waitForJQuery(function () {
            loadScript(base + '/matter.js')
                .then(function () {
                    return loadScript(base + '/throwable.js?v=20260723d');
                })
                .then(function () {
                    return loadScript(base + '/custom-throw-form.js');
                })
                .catch(function () {
                    /* ignore — physics is progressive enhancement */
                });
        });
    }

    function loadThreeStack() {
        loadScript(base + '/vendors/three.min.js')
            .then(function () {
                return loadScript(base + '/point-waves.js');
            })
            .catch(function () {
                /* ignore */
            });
    }

    function loadSwiperStack() {
        loadScript(base + '/vendors/swiper-bundle.min.js')
            .then(function () {
                return loadScript(base + '/custom-blog-slider.js');
            })
            .catch(function () {
                /* ignore */
            });
    }

    function prefersReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function saveDataPreferred() {
        return !!(navigator.connection && navigator.connection.saveData);
    }

    function boot() {
        var throwScene = document.querySelector('[data-t-throwable-scene]');
        var waves = document.querySelector('#point-waves');
        var blogSlider = document.querySelector('.home-2-section-13__slider');
        var skipHeavyFx = prefersReducedMotion() || saveDataPreferred();

        // Hero physics: start soon after idle (visible above the fold)
        if (!skipHeavyFx) {
            whenIdle(function () {
                onVisible(throwScene, loadMatterStack, '400px 0px');
            }, 1200);

            // WebGL waves: only when canvas nears viewport
            onVisible(waves, function () {
                whenIdle(loadThreeStack, 1500);
            }, '300px 0px');
        }

        // Blog Swiper: load as soon as section nears viewport (no idle delay —
        // otherwise mobile briefly shows the desktop stacked list)
        onVisible(blogSlider, loadSwiperStack, '700px 0px');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
