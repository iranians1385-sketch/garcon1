/**
 * Throwable hero: keep physics on all devices.
 * Vertical swipe = page scroll; intentional drag = throw logos.
 * Patches Matter.Mouse so touch preventDefault does not lock scroll.
 */
(function () {
    'use strict';

    var THRESH = 10;
    var sceneAllowScroll = false;
    var dragMode = false; // true only after horizontal/intentional throw

    function getScene() {
        return document.querySelector('.sec-1-home-12 [data-t-throwable-scene]');
    }

    function getPlugin(scene) {
        if (!scene || typeof jQuery === 'undefined') return null;
        return jQuery(scene).data('plugin_tThrowable') || null;
    }

    function setDragging(on) {
        document.body.classList.toggle('is-throw-dragging', !!on);
    }

    function releaseMatterGrab(plugin) {
        if (!plugin) return;
        try {
            if (plugin.mouse && typeof plugin.mouse.mouseup === 'function') {
                var fake = { type: 'mouseup', preventDefault: function () {} };
                plugin.mouse.mouseup(fake);
            }
            if (plugin.mouse) {
                plugin.mouse.button = -1;
            }
            if (plugin.mouseConstraint) {
                plugin.mouseConstraint.body = null;
                if (plugin.mouseConstraint.constraint) {
                    plugin.mouseConstraint.constraint.bodyB = null;
                }
            }
            if (plugin.DOM && plugin.DOM.element) {
                plugin.DOM.element.style.pointerEvents = '';
            }
        } catch (err) {
            /* ignore */
        }
    }

    function mutePreventDefault(e, fn) {
        if (!e || !e.changedTouches) return fn();
        var orig = e.preventDefault;
        e.preventDefault = function () {};
        try {
            return fn();
        } finally {
            e.preventDefault = orig;
        }
    }

    function patchMatterMouse(plugin) {
        var mouse = plugin && plugin.mouse;
        if (!mouse || mouse.__garconScrollPatched) return;
        mouse.__garconScrollPatched = true;

        var origMove = mouse.mousemove;
        var origDown = mouse.mousedown;
        var origUp = mouse.mouseup;

        mouse.mousedown = function (e) {
            if (e && e.changedTouches) {
                // Never lock scroll on touchstart; wait for drag confirmation
                return mutePreventDefault(e, function () {
                    return origDown.call(mouse, e);
                });
            }
            return origDown.call(mouse, e);
        };

        mouse.mousemove = function (e) {
            if (e && e.changedTouches && (sceneAllowScroll || !dragMode)) {
                // During undecided / scroll: update coords without locking the page
                return mutePreventDefault(e, function () {
                    if (sceneAllowScroll) {
                        mouse.button = -1;
                        return;
                    }
                    return origMove.call(mouse, e);
                });
            }
            return origMove.call(mouse, e);
        };

        mouse.mouseup = function (e) {
            if (e && e.changedTouches) {
                return mutePreventDefault(e, function () {
                    return origUp.call(mouse, e);
                });
            }
            return origUp.call(mouse, e);
        };

        // Only enlarge hit-area while confirmed dragging (desktop / throw)
        if (plugin.mouseConstraint && typeof Matter !== 'undefined' && Matter.Events) {
            Matter.Events.on(plugin.mouseConstraint, 'mousedown', function () {
                if (!dragMode && !sceneAllowScroll) {
                    // touch still undecided — keep layer non-blocking
                    if (plugin.DOM && plugin.DOM.element) {
                        plugin.DOM.element.style.pointerEvents = '';
                    }
                }
            });
        }
    }

    function blockSelect(e) {
        e.preventDefault();
    }

    function bindGuards(scene) {
        scene.addEventListener('selectstart', blockSelect);
        scene.addEventListener('dragstart', blockSelect);

        document.addEventListener(
            'mousedown',
            function (e) {
                if (e.target && e.target.closest && e.target.closest('[data-t-throwable-el]')) {
                    dragMode = true;
                    setDragging(true);
                    var sel = window.getSelection && window.getSelection();
                    if (sel && sel.removeAllRanges) sel.removeAllRanges();
                    var plugin = getPlugin(scene);
                    if (plugin && plugin.DOM && plugin.DOM.element) {
                        plugin.DOM.element.style.pointerEvents = 'auto';
                    }
                }
            },
            true
        );

        function endDrag() {
            dragMode = false;
            sceneAllowScroll = false;
            setDragging(false);
            document.querySelectorAll('.sec-1-home-12 [data-t-throwable-el].is-throw-drag').forEach(function (el) {
                el.classList.remove('is-throw-drag');
            });
            var plugin = getPlugin(scene);
            if (plugin && plugin.DOM && plugin.DOM.element) {
                plugin.DOM.element.style.pointerEvents = '';
            }
        }

        document.addEventListener('mouseup', endDrag, true);
        document.addEventListener('touchend', endDrag, true);
        document.addEventListener('touchcancel', endDrag, true);
        window.addEventListener('blur', endDrag);
    }

    function bindScrollFriendlyTouch(scene) {
        var logos = scene.querySelectorAll('[data-t-throwable-el]');

        logos.forEach(function (logo) {
            var startX = 0;
            var startY = 0;
            var mode = 'undecided';

            logo.addEventListener(
                'touchstart',
                function (e) {
                    if (!e.touches || !e.touches[0]) return;
                    startX = e.touches[0].clientX;
                    startY = e.touches[0].clientY;
                    mode = 'undecided';
                    dragMode = false;
                    sceneAllowScroll = false;
                    logo.classList.remove('is-throw-drag');
                },
                { passive: true }
            );

            logo.addEventListener(
                'touchmove',
                function (e) {
                    if (!e.touches || !e.touches[0]) return;
                    var dx = e.touches[0].clientX - startX;
                    var dy = e.touches[0].clientY - startY;
                    var adx = Math.abs(dx);
                    var ady = Math.abs(dy);
                    var plugin = getPlugin(scene);

                    if (mode === 'scroll') {
                        sceneAllowScroll = true;
                        releaseMatterGrab(plugin);
                        return;
                    }

                    if (mode === 'undecided') {
                        if (ady < THRESH && adx < THRESH) return;

                        if (ady > adx * 1.15) {
                            mode = 'scroll';
                            sceneAllowScroll = true;
                            dragMode = false;
                            releaseMatterGrab(plugin);
                            setDragging(false);
                            logo.classList.remove('is-throw-drag');
                            logo.style.pointerEvents = 'none';
                            var restore = function () {
                                logo.style.pointerEvents = '';
                                logo.removeEventListener('touchend', restore);
                                logo.removeEventListener('touchcancel', restore);
                            };
                            logo.addEventListener('touchend', restore);
                            logo.addEventListener('touchcancel', restore);
                            return;
                        }

                        mode = 'drag';
                        dragMode = true;
                        sceneAllowScroll = false;
                        logo.classList.add('is-throw-drag');
                        setDragging(true);
                        if (plugin && plugin.DOM && plugin.DOM.element) {
                            plugin.DOM.element.style.pointerEvents = 'auto';
                        }
                    }

                    if (mode === 'drag' && e.cancelable) {
                        e.preventDefault();
                    }
                },
                { passive: false }
            );
        });
    }

    function whenPluginReady(scene, cb) {
        var tries = 0;
        (function tick() {
            var plugin = getPlugin(scene);
            if (plugin && plugin.mouse) {
                cb(plugin);
                return;
            }
            if (++tries > 80) return;
            setTimeout(tick, 50);
        })();
    }

    function boot() {
        var scene = getScene();
        if (!scene) return;

        bindGuards(scene);
        bindScrollFriendlyTouch(scene);
        whenPluginReady(scene, patchMatterMouse);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(boot, 0);
        });
    } else {
        setTimeout(boot, 0);
    }
})();
