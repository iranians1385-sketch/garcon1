export const IRAN_MOBILE_PATTERN = /^(?:\+?98|0098|0)?9\d{9}$/;

/**
 * Convert Persian (۰-۹) and Arabic (٠-٩) digits to English (0-9).
 */
export function toEnglishDigits(value) {
    return String(value ?? '')
        .replace(/[۰-۹]/g, (char) => String(char.charCodeAt(0) - 1776))
        .replace(/[٠-٩]/g, (char) => String(char.charCodeAt(0) - 1632));
}

/**
 * Sanitize live phone input: English digits (+ optional leading +).
 */
export function sanitizePhoneInput(value) {
    return toEnglishDigits(value).replace(/[^\d+]/g, '');
}

export function normalizeIranianMobile(mobile) {
    if (!mobile) return null;

    let digits = toEnglishDigits(mobile).replace(/\D+/g, '');

    if (digits.startsWith('0098')) {
        digits = digits.slice(4);
    } else if (digits.startsWith('98')) {
        digits = digits.slice(2);
    }

    if (digits.startsWith('9') && digits.length === 10) {
        digits = '0' + digits;
    }

    if (digits.startsWith('09') && digits.length === 11) {
        return digits;
    }

    return null;
}

export function isValidIranianMobile(mobile) {
    return normalizeIranianMobile(mobile) !== null;
}
