/**
 * OTP autofill via WebOTP API (Chrome Android) and autocomplete="one-time-code" (iOS).
 */

import { onUnmounted, watch } from 'vue';

const DEFAULT_TIMEOUT_MS = 120_000;

function normalizeOtpCode(value) {
    return String(value || '').replace(/\D/g, '').slice(0, 6);
}

function supportsWebOtp() {
    return typeof window !== 'undefined'
        && 'OTPCredential' in window
        && typeof navigator?.credentials?.get === 'function';
}

/**
 * Listen for SMS OTP via WebOTP API.
 * @param {{ onCode: (code: string) => void, timeoutMs?: number, signal?: AbortSignal }} options
 * @returns {() => void} cleanup
 */
export function listenForOtpAutofill({ onCode, timeoutMs = DEFAULT_TIMEOUT_MS, signal } = {}) {
    if (!supportsWebOtp() || typeof onCode !== 'function') {
        return () => {};
    }

    const controller = new AbortController();
    const abort = () => {
        if (!controller.signal.aborted) {
            controller.abort();
        }
    };

    if (signal) {
        if (signal.aborted) {
            return abort;
        }
        signal.addEventListener('abort', abort, { once: true });
    }

    const timeoutId = window.setTimeout(abort, timeoutMs);

    navigator.credentials.get({
        otp: { transport: ['sms'] },
        signal: controller.signal,
    }).then((credential) => {
        const code = normalizeOtpCode(credential?.code);
        if (code) {
            onCode(code);
        }
    }).catch(() => {
        // User dismissed, timeout, or unsupported — ignore.
    }).finally(() => {
        window.clearTimeout(timeoutId);
    });

    return () => {
        window.clearTimeout(timeoutId);
        abort();
        if (signal) {
            signal.removeEventListener('abort', abort);
        }
    };
}

/**
 * Vue composable: starts WebOTP when `active` is true.
 * @param {import('vue').Ref<boolean>|import('vue').ComputedRef<boolean>} active
 * @param {(code: string) => void} onCode
 * @param {{ timeoutMs?: number }} [options]
 */
export function useOtpAutofill(active, onCode, options = {}) {
    let cleanup = () => {};

    const stop = () => {
        cleanup();
        cleanup = () => {};
    };

    watch(
        active,
        (isActive) => {
            stop();
            if (!isActive) {
                return;
            }
            cleanup = listenForOtpAutofill({
                onCode,
                timeoutMs: options.timeoutMs,
            });
        },
        { immediate: true },
    );

    onUnmounted(stop);

    return { stop };
}

/**
 * Vanilla helper for blade / jQuery pages.
 * @param {HTMLInputElement|null} inputEl
 * @param {(code: string) => void} onCode
 * @param {{ timeoutMs?: number }} [options]
 * @returns {() => void}
 */
export function attachOtpAutofill(inputEl, onCode, options = {}) {
    if (!inputEl || typeof onCode !== 'function') {
        return () => {};
    }

    const applyCode = (raw) => {
        const code = normalizeOtpCode(raw);
        if (!code) {
            return;
        }
        inputEl.value = code;
        inputEl.dispatchEvent(new Event('input', { bubbles: true }));
        onCode(code);
    };

    const cleanupWebOtp = listenForOtpAutofill({
        onCode: applyCode,
        timeoutMs: options.timeoutMs,
    });

    const onInput = () => {
        const code = normalizeOtpCode(inputEl.value);
        if (code !== inputEl.value) {
            inputEl.value = code;
        }
    };

    inputEl.addEventListener('input', onInput);

    return () => {
        cleanupWebOtp();
        inputEl.removeEventListener('input', onInput);
    };
}
