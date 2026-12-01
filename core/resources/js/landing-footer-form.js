/**
 * Landing footer form — AJAX demo/consult submit (independent of plan lead sheet).
 */
(function () {
    const PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
    const ARABIC = '٠١٢٣٤٥٦٧٨٩';

    function toEnglishDigits(value) {
        return String(value ?? '')
            .replace(/[۰-۹]/g, (char) => String(PERSIAN.indexOf(char)))
            .replace(/[٠-٩]/g, (char) => String(ARABIC.indexOf(char)));
    }

    function sanitizePhoneInput(value) {
        return toEnglishDigits(value).replace(/[^\d+]/g, '');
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
        const form = document.querySelector('[data-footer-demo-form]');
        const submit = form?.querySelector('[data-footer-demo-submit]');
        if (!form || !submit) return;

        const phoneInput = form.querySelector('[data-footer-demo-phone], input[name="phone"]');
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

            if (phoneInput) {
                phoneInput.value = sanitizePhoneInput(phoneInput.value);
            }

            if (!form.reportValidity()) return;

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
                    window.landingToast?.show(firstError(payload), 'error');
                    resetCaptchaIn(form);
                    return;
                }

                form.reset();
                resetCaptchaIn(form);
                if (phoneInput) phoneInput.value = '';

                const hint = form.querySelector('[data-footer-demo-plan-hint]');
                if (hint) {
                    hint.hidden = true;
                    hint.textContent = '';
                }

                window.landingToast?.show(payload.message || 'درخواست شما ثبت شد؛ به‌زودی با شما تماس می‌گیریم.', 'success');
            } catch (error) {
                window.landingToast?.show('ارتباط برقرار نشد. لطفاً چند لحظه دیگر دوباره تلاش کنید.', 'error');
            } finally {
                submit.disabled = false;
                submit.classList.remove('is-loading');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
