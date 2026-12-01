/**
 * Vanilla OTP autofill (WebOTP + input normalization) for blade/jQuery pages.
 */
(function (window) {
    'use strict';

    var DEFAULT_TIMEOUT_MS = 120000;

    function normalizeOtpCode(value) {
        return String(value || '').replace(/\D/g, '').slice(0, 6);
    }

    function supportsWebOtp() {
        return 'OTPCredential' in window
            && window.navigator
            && window.navigator.credentials
            && typeof window.navigator.credentials.get === 'function';
    }

    function listenForOtpAutofill(options) {
        options = options || {};
        var onCode = options.onCode;
        var timeoutMs = options.timeoutMs || DEFAULT_TIMEOUT_MS;

        if (!supportsWebOtp() || typeof onCode !== 'function') {
            return function () {};
        }

        var controller = new AbortController();
        var timeoutId = window.setTimeout(function () {
            controller.abort();
        }, timeoutMs);

        window.navigator.credentials.get({
            otp: { transport: ['sms'] },
            signal: controller.signal,
        }).then(function (credential) {
            var code = normalizeOtpCode(credential && credential.code);
            if (code) {
                onCode(code);
            }
        }).catch(function () {
            // dismissed / unsupported
        }).finally(function () {
            window.clearTimeout(timeoutId);
        });

        return function () {
            window.clearTimeout(timeoutId);
            if (!controller.signal.aborted) {
                controller.abort();
            }
        };
    }

    function attachOtpAutofill(inputEl, onCode, options) {
        if (!inputEl || typeof onCode !== 'function') {
            return function () {};
        }

        options = options || {};

        function applyCode(raw) {
            var code = normalizeOtpCode(raw);
            if (!code) {
                return;
            }
            inputEl.value = code;
            if (typeof Event === 'function') {
                inputEl.dispatchEvent(new Event('input', { bubbles: true }));
            }
            onCode(code);
        }

        var cleanupWebOtp = listenForOtpAutofill({
            onCode: applyCode,
            timeoutMs: options.timeoutMs,
        });

        function onInput() {
            var code = normalizeOtpCode(inputEl.value);
            if (code !== inputEl.value) {
                inputEl.value = code;
            }
        }

        inputEl.addEventListener('input', onInput);

        return function () {
            cleanupWebOtp();
            inputEl.removeEventListener('input', onInput);
        };
    }

    window.OtpAutofill = {
        normalizeOtpCode: normalizeOtpCode,
        listenForOtpAutofill: listenForOtpAutofill,
        attachOtpAutofill: attachOtpAutofill,
    };
}(window));
