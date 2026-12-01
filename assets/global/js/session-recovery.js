/**
 * Session Recovery
 * Auto-refreshes the page on expired sessions and notifies the user why.
 */
(function (window, document) {
    'use strict';

    var NOTICE_KEY = 'cb_auto_reload_notice';
    var RELOAD_TS_KEY = 'cb_auto_reload_ts';
    var RELOAD_COOLDOWN_MS = 12000;
    var recovering = false;

    function isPersian() {
        var lang = (document.documentElement.getAttribute('lang') || '').toLowerCase();
        var dir = (document.documentElement.getAttribute('dir') || document.body.getAttribute('dir') || '').toLowerCase();
        return lang.indexOf('fa') === 0 || lang.indexOf('ar') === 0 || dir === 'rtl';
    }

    var messages = {
        session_expired_reload: {
            fa: 'نشست شما منقضی شده بود؛ صفحه به‌صورت خودکار تازه‌سازی شد.',
            en: 'Your session had expired; the page was refreshed automatically.'
        },
        csrf_expired_reload: {
            fa: 'توکن امنیتی صفحه منقضی شده بود؛ صفحه به‌صورت خودکار تازه‌سازی شد.',
            en: 'The page security token had expired; the page was refreshed automatically.'
        },
        session_renewed: {
            fa: 'نشست شما تمدید شد. می‌توانید ادامه دهید.',
            en: 'Your session was renewed. You can continue.'
        },
        refreshing_now: {
            fa: 'نشست منقضی شده — در حال تازه‌سازی صفحه…',
            en: 'Session expired — refreshing the page…'
        }
    };

    function t(key) {
        var entry = messages[key] || messages.session_expired_reload;
        return isPersian() ? entry.fa : entry.en;
    }

    function showNotice(message, type) {
        if (!message) {
            return;
        }
        type = type || 'info';

        if (typeof window.quick_alert === 'function') {
            window.quick_alert(message, type === 'info' ? 'info' : type);
            return;
        }

        if (typeof window.Snackbar === 'function' || (window.Snackbar && typeof window.Snackbar.show === 'function')) {
            try {
                window.Snackbar.show({
                    text: message,
                    pos: isPersian() ? 'bottom-left' : 'bottom-right',
                    duration: 5000,
                    actionText: isPersian() ? 'باشه' : 'OK'
                });
                return;
            } catch (e) {
                // fall through
            }
        }

        ensureToastStyles();
        var existing = document.getElementById('cb-session-recovery-toast');
        if (existing && existing.parentNode) {
            existing.parentNode.removeChild(existing);
        }

        var toast = document.createElement('div');
        toast.id = 'cb-session-recovery-toast';
        toast.setAttribute('role', 'status');
        toast.className = 'cb-session-recovery-toast cb-session-recovery-toast--' + type;
        toast.textContent = message;
        document.body.appendChild(toast);

        requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });

        setTimeout(function () {
            toast.classList.remove('is-visible');
            setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 280);
        }, 5600);
    }

    function ensureToastStyles() {
        if (document.getElementById('cb-session-recovery-style')) {
            return;
        }
        var style = document.createElement('style');
        style.id = 'cb-session-recovery-style';
        style.textContent =
            '.cb-session-recovery-toast{position:fixed;z-index:99999;inset-inline-start:16px;bottom:16px;max-width:min(420px,calc(100vw - 32px));' +
            'padding:14px 16px;border-radius:12px;background:#1f2937;color:#fff;font:14px/1.5 sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.18);' +
            'opacity:0;transform:translateY(10px);transition:opacity .25s ease,transform .25s ease;}' +
            '.cb-session-recovery-toast.is-visible{opacity:1;transform:translateY(0);}' +
            '.cb-session-recovery-toast--info{background:#0f766e;}' +
            '.cb-session-recovery-toast--error{background:#b91c1c;}' +
            '.cb-session-recovery-toast--success{background:#15803d;}';
        document.head.appendChild(style);
    }

    function consumePendingNotice() {
        var raw = null;
        try {
            raw = sessionStorage.getItem(NOTICE_KEY);
            if (raw) {
                sessionStorage.removeItem(NOTICE_KEY);
            }
        } catch (e) {
            return;
        }
        if (!raw) {
            return;
        }
        try {
            var payload = JSON.parse(raw);
            showNotice(payload.message || t('session_expired_reload'), payload.type || 'info');
        } catch (e) {
            showNotice(t('session_expired_reload'), 'info');
        }
    }

    function canReload() {
        try {
            var last = parseInt(sessionStorage.getItem(RELOAD_TS_KEY) || '0', 10);
            return !last || (Date.now() - last) > RELOAD_COOLDOWN_MS;
        } catch (e) {
            return true;
        }
    }

    function markReload() {
        try {
            sessionStorage.setItem(RELOAD_TS_KEY, String(Date.now()));
        } catch (e) {
            // ignore
        }
    }

    function queueNotice(message, type) {
        try {
            sessionStorage.setItem(NOTICE_KEY, JSON.stringify({
                message: message,
                type: type || 'info',
                at: Date.now()
            }));
        } catch (e) {
            // ignore
        }
    }

    /**
     * Soft notify (no reload) — e.g. after silent CSRF renewal.
     */
    function notifyRenewed() {
        showNotice(t('session_renewed'), 'success');
    }

    /**
     * Reload the page and show a post-reload explanation toast.
     * @param {string} [reasonKey]
     * @param {string} [customMessage]
     */
    function reloadWithNotice(reasonKey, customMessage) {
        if (recovering) {
            return;
        }
        recovering = true;

        var message = customMessage || t(reasonKey || 'session_expired_reload');

        if (!canReload()) {
            showNotice(message, 'info');
            recovering = false;
            return;
        }

        showNotice(t('refreshing_now'), 'info');
        queueNotice(message, 'info');
        markReload();

        setTimeout(function () {
            if (window.location.pathname.indexOf('/login') !== -1) {
                recovering = false;
                return;
            }
            window.location.reload();
        }, 700);
    }

    function getCsrfRefreshUrl() {
        var meta = document.querySelector('meta[name="csrf-refresh-url"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        return '/csrf-token/refresh';
    }

    function applyCsrfToken(token) {
        if (!token) {
            return;
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', token);
        }
        document.querySelectorAll('input[name="_token"]').forEach(function (input) {
            input.value = token;
        });
        if (window.axios && window.axios.defaults && window.axios.defaults.headers) {
            window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
        }
    }

    function refreshCsrfToken() {
        return fetch(getCsrfRefreshUrl(), {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('csrf refresh failed');
            }
            return response.json();
        }).then(function (data) {
            if (!data || !data.csrf_token) {
                throw new Error('csrf missing');
            }
            applyCsrfToken(data.csrf_token);
            return data.csrf_token;
        });
    }

    var refreshingOrderForms = new WeakSet();
    var resubmittingOrderForms = new WeakSet();

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM' || form.id !== 'send-order-form') {
            return;
        }

        if (resubmittingOrderForms.has(form)) {
            resubmittingOrderForms.delete(form);
            return;
        }

        event.preventDefault();
        if (refreshingOrderForms.has(form)) {
            return;
        }

        refreshingOrderForms.add(form);
        var submitter = event.submitter;
        refreshCsrfToken()
            .catch(function (error) {
                console.warn('Could not refresh the order form CSRF token before submission.', error);
                return null;
            })
            .then(function () {
                refreshingOrderForms.delete(form);
                if (!document.documentElement.contains(form)) {
                    return;
                }

                resubmittingOrderForms.add(form);
                try {
                    if (typeof form.requestSubmit === 'function') {
                        if (submitter && submitter.form === form) {
                            form.requestSubmit(submitter);
                        } else {
                            form.requestSubmit();
                        }
                    } else {
                        var submitEvent = document.createEvent('Event');
                        submitEvent.initEvent('submit', true, true);
                        if (form.dispatchEvent(submitEvent)) {
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    }
                } finally {
                    resubmittingOrderForms.delete(form);
                }
            })
            .catch(function (error) {
                refreshingOrderForms.delete(form);
                console.error('Could not resume the QR order form after refreshing its CSRF token.', error);
            });
    }, true);

    function looksLikeSessionExpiry(status, bodyText) {
        if (status === 419) {
            return true;
        }
        if (!bodyText || typeof bodyText !== 'string') {
            return false;
        }
        var text = bodyText.toLowerCase();
        return (
            text.indexOf('page expired') !== -1 ||
            text.indexOf('session expired') !== -1 ||
            text.indexOf('csrf token mismatch') !== -1 ||
            text.indexOf('نشست منقضی') !== -1 ||
            text.indexOf('لطفاً رفرش') !== -1 ||
            text.indexOf('لطفا رفرش') !== -1 ||
            text.indexOf('صفحه را رفرش') !== -1
        );
    }

    /**
     * Handle an expired session response.
     * Tries silent CSRF refresh first; falls back to full reload + notice.
     * @param {{retry?: Function, preferReload?: boolean, reasonKey?: string}} [options]
     * @returns {Promise<boolean>} true if recovered without full reload
     */
    function recover(options) {
        options = options || {};
        if (recovering) {
            return Promise.resolve(false);
        }

        if (options.preferReload) {
            reloadWithNotice(options.reasonKey || 'session_expired_reload');
            return Promise.resolve(false);
        }

        recovering = true;
        return refreshCsrfToken()
            .then(function () {
                recovering = false;
                if (typeof options.retry === 'function') {
                    return Promise.resolve(options.retry()).then(function () {
                        notifyRenewed();
                        return true;
                    });
                }
                notifyRenewed();
                return true;
            })
            .catch(function () {
                recovering = false;
                reloadWithNotice(options.reasonKey || 'csrf_expired_reload');
                return false;
            });
    }

    // Show queued notice after a smart reload (defer slightly so toast helpers can load)
    function schedulePendingNotice() {
        var run = function () {
            setTimeout(consumePendingNotice, 120);
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', run);
        } else {
            run();
        }
        window.addEventListener('load', function () {
            setTimeout(consumePendingNotice, 200);
        });
    }

    schedulePendingNotice();

    window.CallbellSessionRecovery = {
        t: t,
        showNotice: showNotice,
        notifyRenewed: notifyRenewed,
        reloadWithNotice: reloadWithNotice,
        recover: recover,
        refreshCsrfToken: refreshCsrfToken,
        applyCsrfToken: applyCsrfToken,
        looksLikeSessionExpiry: looksLikeSessionExpiry,
        getCsrfRefreshUrl: getCsrfRefreshUrl
    };
})(window, document);
