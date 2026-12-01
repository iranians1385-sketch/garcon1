/**
 * Landing plans — call-lead bottom sheet.
 * Must live on document.body (outside ScrollSmoother #smooth-content).
 */
(function () {
    const PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
    const ARABIC = '٠١٢٣٤٥٦٧٨٩';
    const SUCCESS_CLOSE_MS = 4200;

    function toEnglishDigits(value) {
        return String(value ?? '')
            .replace(/[۰-۹]/g, (char) => String(PERSIAN.indexOf(char)))
            .replace(/[٠-٩]/g, (char) => String(ARABIC.indexOf(char)));
    }

    function sanitizePhoneInput(value) {
        return toEnglishDigits(value).replace(/[^\d+]/g, '');
    }

    function getScrollSmoother() {
        if (typeof window.ScrollSmoother === 'undefined' || typeof window.ScrollSmoother.get !== 'function') {
            return null;
        }
        try {
            return window.ScrollSmoother.get() || null;
        } catch (_) {
            return null;
        }
    }

    function resetCaptchaIn(root) {
        if (!window.grecaptcha || typeof window.grecaptcha.reset !== 'function') {
            return;
        }
        const widget = root?.querySelector('.g-recaptcha');
        if (!widget) {
            return;
        }
        const all = Array.from(document.querySelectorAll('.g-recaptcha'));
        const index = all.indexOf(widget);
        try {
            if (index >= 0) {
                window.grecaptcha.reset(index);
            } else {
                window.grecaptcha.reset();
            }
        } catch (_) {
            /* ignore */
        }
    }

    function firstError(payload) {
        if (!payload || !payload.errors) {
            return payload?.message || 'لطفاً اطلاعات فرم را بررسی کنید.';
        }

        if (payload.errors['g-recaptcha-response']) {
            return 'لطفاً تأیید امنیتی را انجام دهید.';
        }

        if (payload.errors.phone) {
            return 'شماره همراه را معتبر وارد کنید.';
        }

        const groups = Object.values(payload.errors);
        const first = groups.find((item) => Array.isArray(item) && item.length);
        return first?.[0] || payload.message || 'لطفاً اطلاعات فرم را بررسی کنید.';
    }

    function init() {
        const root = document.querySelector('[data-plan-lead]');
        const form = root?.querySelector('[data-plan-lead-form]');
        const submit = form?.querySelector('[data-plan-lead-submit]');
        if (!root || !form || !submit) {
            return;
        }

        // ScrollSmoother transforms #smooth-content; fixed UI must be on body.
        if (root.parentElement !== document.body) {
            document.body.appendChild(root);
        }

        const formView = root.querySelector('[data-plan-lead-form-view]');
        const successView = root.querySelector('[data-plan-lead-success]');
        const titleEl = root.querySelector('[data-plan-lead-title]');
        const priceEl = root.querySelector('[data-plan-lead-price]');
        const errorEl = root.querySelector('[data-plan-lead-error]');
        const successText = root.querySelector('[data-plan-lead-success-text]');
        const phoneInput = form.querySelector('[data-plan-lead-phone]');
        const planIdInput = form.querySelector('[data-plan-lead-plan-id]');
        const planNameInput = form.querySelector('[data-plan-lead-plan-name]');
        const subjectInput = form.querySelector('[data-plan-lead-subject]');
        const messageInput = form.querySelector('[data-plan-lead-message]');

        let closeTimer = null;
        let pausedSmoother = false;

        function lockPageScroll() {
            const smoother = getScrollSmoother();
            if (smoother && typeof smoother.paused === 'function') {
                smoother.paused(true);
                pausedSmoother = true;
            }
            document.documentElement.classList.add('plan-lead-open');
        }

        function unlockPageScroll() {
            document.documentElement.classList.remove('plan-lead-open');
            if (pausedSmoother) {
                const smoother = getScrollSmoother();
                if (smoother && typeof smoother.paused === 'function') {
                    smoother.paused(false);
                }
                pausedSmoother = false;
            }
        }

        function setError(message) {
            if (!errorEl) {
                return;
            }
            if (!message) {
                errorEl.hidden = true;
                errorEl.textContent = '';
                return;
            }
            errorEl.hidden = false;
            errorEl.textContent = message;
        }

        function applyPlan(planId, planName, planPrice) {
            if (planIdInput) planIdInput.value = planId || '';
            if (planNameInput) planNameInput.value = planName || '';

            if (planName) {
                if (titleEl) titleEl.textContent = `درخواست تماس — پلن ${planName}`;
                if (subjectInput) subjectInput.value = `درخواست تماس — پلن ${planName}`;
                if (messageInput) {
                    messageInput.value = `درخواست تماس از بخش پلن‌های لندینگ\nپلن انتخابی: ${planName}`;
                }
            } else {
                if (titleEl) titleEl.textContent = 'درخواست تماس';
                if (subjectInput) subjectInput.value = 'درخواست تماس — مشاوره پلن';
                if (messageInput) messageInput.value = 'درخواست تماس از بخش پلن‌های لندینگ';
            }

            if (priceEl) {
                if (planPrice) {
                    priceEl.hidden = false;
                    priceEl.textContent = planPrice;
                } else {
                    priceEl.hidden = true;
                    priceEl.textContent = '';
                }
            }
        }

        function showFormView() {
            if (formView) formView.hidden = false;
            if (successView) successView.hidden = true;
            setError('');
        }

        function showSuccessView(message) {
            if (formView) formView.hidden = true;
            if (successView) successView.hidden = false;
            if (successText && message) {
                successText.textContent = message;
            }
        }

        function openSheet(trigger) {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }

            applyPlan(
                trigger?.getAttribute?.('data-plan-id') || '',
                trigger?.getAttribute?.('data-plan-name') || '',
                trigger?.getAttribute?.('data-plan-price') || ''
            );
            showFormView();
            if (phoneInput) phoneInput.value = '';
            resetCaptchaIn(form);

            root.classList.remove('is-closing');
            root.hidden = false;
            void root.offsetHeight;
            lockPageScroll();
            requestAnimationFrame(() => {
                root.classList.add('is-open');
            });
        }

        function closeSheet() {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }

            root.classList.add('is-closing');
            root.classList.remove('is-open');

            window.setTimeout(() => {
                root.hidden = true;
                root.classList.remove('is-closing');
                unlockPageScroll();
                showFormView();
            }, 400);
        }

        document.addEventListener('click', (event) => {
            const openTrigger = event.target.closest?.('[data-plan-lead-open]');
            if (openTrigger) {
                event.preventDefault();
                event.stopPropagation();
                openSheet(openTrigger);
                return;
            }

            if (!root.classList.contains('is-open')) {
                return;
            }

            const closeTrigger = event.target.closest?.('[data-plan-lead-close]');
            if (closeTrigger && root.contains(closeTrigger)) {
                event.preventDefault();
                closeSheet();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && root.classList.contains('is-open')) {
                closeSheet();
            }
        });

        if (phoneInput) {
            phoneInput.addEventListener('input', () => {
                const cleaned = sanitizePhoneInput(phoneInput.value);
                if (phoneInput.value !== cleaned) {
                    phoneInput.value = cleaned;
                }
            });
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            setError('');

            if (phoneInput) {
                phoneInput.value = sanitizePhoneInput(phoneInput.value);
            }

            if (!form.reportValidity()) {
                return;
            }

            submit.disabled = true;
            submit.classList.add('is-loading');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const message = firstError(payload);
                    setError(message);
                    window.landingToast?.show(message, 'error');
                    resetCaptchaIn(form);
                    return;
                }

                const okMessage = payload.message
                    || 'درخواست شما ثبت شد؛ به‌زودی با همین شماره تماس می‌گیریم.';
                const savedPlanId = planIdInput?.value || '';
                const savedPlanName = planNameInput?.value || '';
                const savedPrice = priceEl?.hidden ? '' : (priceEl?.textContent || '');
                showSuccessView(okMessage);
                form.reset();
                applyPlan(savedPlanId, savedPlanName, savedPrice);
                resetCaptchaIn(form);

                closeTimer = window.setTimeout(() => {
                    closeSheet();
                }, SUCCESS_CLOSE_MS);
            } catch (_) {
                const message = 'ارتباط برقرار نشد. لطفاً چند لحظه دیگر دوباره تلاش کنید.';
                setError(message);
                window.landingToast?.show(message, 'error');
            } finally {
                submit.disabled = false;
                submit.classList.remove('is-loading');
            }
        });

        const params = new URLSearchParams(window.location.search);
        if (params.get('plan_id') || params.get('plan')) {
            openSheet({
                getAttribute(name) {
                    if (name === 'data-plan-id') return params.get('plan_id') || '';
                    if (name === 'data-plan-name') return params.get('plan') || '';
                    if (name === 'data-plan-price') return '';
                    return null;
                },
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
