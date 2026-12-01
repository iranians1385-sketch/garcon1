import { readMenuBoot, getApiBase } from './useMenuBootstrap';

const RETRY_HEADER = 'X-CB-Session-Retry';

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function setCsrfToken(token) {
  if (!token) return;
  const meta = document.querySelector('meta[name="csrf-token"]');
  if (meta) meta.setAttribute('content', token);
  document.querySelectorAll('input[name="_token"]').forEach((input) => {
    input.value = token;
  });
  window.CallbellSessionRecovery?.applyCsrfToken?.(token);
}

function toFormBody(payload) {
  const params = new URLSearchParams();
  Object.entries(payload).forEach(([key, value]) => {
    if (value === undefined || value === null) return;
    if (typeof value === 'object' && key !== 'items') {
      params.append(key, JSON.stringify(value));
      return;
    }
    params.append(key, String(value));
  });
  return params;
}

function looksLikeSessionExpiry(status, bodyText = '') {
  if (status === 419) return true;
  const recovery = window.CallbellSessionRecovery;
  if (recovery?.looksLikeSessionExpiry) {
    return recovery.looksLikeSessionExpiry(status, String(bodyText || ''));
  }
  return false;
}

async function refreshCsrfToken() {
  const recovery = window.CallbellSessionRecovery;
  if (recovery?.refreshCsrfToken) {
    await recovery.refreshCsrfToken();
    return getCsrfToken();
  }

  const url = recovery?.getCsrfRefreshUrl?.() || '/csrf-token/refresh';
  const response = await fetch(url, {
    method: 'GET',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
    cache: 'no-store',
  });
  if (!response.ok) {
    throw new Error('csrf refresh failed');
  }
  const data = await response.json();
  if (!data?.csrf_token) {
    throw new Error('csrf refresh failed');
  }
  setCsrfToken(data.csrf_token);
  return data.csrf_token;
}

async function fetchWithCsrfRetry(url, buildOptions, { parseJson = true } = {}) {
  const run = async (isRetry = false) => {
    const options = buildOptions();
    if (isRetry) {
      options.headers = {
        ...(options.headers || {}),
        [RETRY_HEADER]: '1',
      };
    }

    const response = await fetch(url, options);
    const raw = await response.text();
    let data = null;
    try {
      data = raw ? JSON.parse(raw) : null;
    } catch {
      data = null;
    }

    const bodyText = typeof data === 'string'
      ? data
      : (data?.message || data?.error || raw || '');

    if (
      !isRetry
      && looksLikeSessionExpiry(response.status, bodyText)
      && !options.headers?.[RETRY_HEADER]
    ) {
      try {
        await refreshCsrfToken();
        window.CallbellSessionRecovery?.notifyRenewed?.();
        return run(true);
      } catch {
        window.CallbellSessionRecovery?.reloadWithNotice?.('session_expired_reload');
        return {
          ok: false,
          status: response.status,
          data: data || {
            success: false,
            message: 'نشست منقضی شده است. لطفاً صفحه را تازه‌سازی کنید.',
          },
          raw,
        };
      }
    }

    if (parseJson && data === null && raw?.trim()) {
      return {
        ok: response.ok,
        status: response.status,
        data: {
          success: false,
          message: raw.trim() || `خطا در ارتباط با سرور (HTTP ${response.status})`,
        },
        raw,
      };
    }

    return { ok: response.ok, status: response.status, data, raw };
  };

  return run(false);
}

// OTP cooldown tracking (60 seconds between sends)
const OTP_COOLDOWN_SECONDS = 60;
const otpCooldowns = new Map();

function getOtpCooldownRemaining(phoneNumber) {
  const lastSent = otpCooldowns.get(phoneNumber);
  if (!lastSent) return 0;
  const elapsed = Math.floor((Date.now() - lastSent) / 1000);
  return Math.max(0, OTP_COOLDOWN_SECONDS - elapsed);
}

function setOtpCooldown(phoneNumber) {
  otpCooldowns.set(phoneNumber, Date.now());
}

function restoreOtpCooldown(phoneNumber, lastSentAt) {
  if (!phoneNumber || !lastSentAt) return;
  otpCooldowns.set(phoneNumber, Number(lastSentAt));
}

function getOtpCooldownStartedAt(phoneNumber) {
  return otpCooldowns.get(phoneNumber) || 0;
}

export function useOrderApi() {
  const boot = readMenuBoot();
  const apiBase = getApiBase();

  const sendOrder = async (payload) => {
    const url = boot.routes?.sendOrder || `${apiBase}/api/${boot.restaurantId}/send-order-api`;
    const result = await fetchWithCsrfRetry(url, () => {
      const body = toFormBody({
        _token: getCsrfToken(),
        items: payload.items,
        name: payload.name,
        'ordering-type': payload.orderingType,
        table: payload.table,
        table_id: payload.tableId,
        'phone-number': payload.phoneNumber,
        address: payload.address,
        delivery_lat: payload.deliveryLat,
        delivery_lng: payload.deliveryLng,
        message: payload.message,
        pay_via: payload.payVia,
        coupon_code: payload.couponCode,
        points_to_redeem: payload.pointsToRedeem,
        referral_code: payload.referralCode,
        birth_day: payload.birthDay,
        birth_month: payload.birthMonth,
      });

      return {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-CSRF-TOKEN': getCsrfToken(),
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body,
      };
    });

    const data = result.data;
    if (!result.ok && !data?.message) {
      throw new Error(`HTTP ${result.status}`);
    }
    return data;
  };

  const postForm = async (url, fields) => {
    const result = await fetchWithCsrfRetry(url, () => ({
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': getCsrfToken(),
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: toFormBody({ _token: getCsrfToken(), ...fields }),
    }));

    return result.data || {
      success: false,
      message: result.raw?.trim() || `خطا در ارتباط با سرور (HTTP ${result.status})`,
    };
  };

  const sendOtp = async (phoneNumber) => {
    const remaining = getOtpCooldownRemaining(phoneNumber);
    if (remaining > 0) {
      return {
        success: false,
        message: `لطفاً ${remaining} ثانیه صبر کنید`,
        cooldown: remaining,
      };
    }

    const url = boot.routes?.otpSend || `${apiBase}/order/otp/send`;
    const result = await postForm(url, { phone_number: phoneNumber });

    if (result.success) {
      setOtpCooldown(phoneNumber);
    }

    return result;
  };

  const verifyOtp = async (phoneNumber, otpCode) => {
    const url = boot.routes?.otpVerify || `${apiBase}/order/otp/verify`;
    return postForm(url, { phone_number: phoneNumber, otp_code: otpCode });
  };

  const fetchPhoneTrust = async () => {
    const url = boot.routes?.phoneTrust || `${apiBase}/order/phone/trust`;
    const result = await fetchWithCsrfRetry(url, () => ({
      method: 'GET',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      cache: 'no-store',
    }));

    return result.data || { success: false, verified: false, phone: null };
  };

  const forgetPhoneTrust = async () => {
    const url = boot.routes?.phoneForget || `${apiBase}/order/phone/forget`;
    return postForm(url, {});
  };

  const fetchWallet = async (phoneNumber, orderingType = '') => {
    const restaurantId = boot.restaurantId;
    if (!restaurantId || !phoneNumber) {
      return { success: false, enabled: false };
    }

    const qs = new URLSearchParams({
      restaurant_id: String(restaurantId),
      phone: phoneNumber,
    });
    if (orderingType) qs.set('ordering_type', orderingType);

    const url = boot.routes?.loyaltyWallet
      || `${apiBase}/loyalty/wallet?${qs.toString()}`;

    const result = await fetchWithCsrfRetry(
      url.includes('?') ? url : `${url}?${qs.toString()}`,
      () => ({
        method: 'GET',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      }),
    );

    return result.data || { success: false, enabled: false };
  };

  const fetchCustomerProfile = async (phoneNumber) => {
    const restaurantId = boot.restaurantId;
    if (!restaurantId || !phoneNumber) {
      return { success: false, message: 'اطلاعات مجموعه یا شماره موبایل در دسترس نیست.' };
    }

    const qs = new URLSearchParams({
      restaurant_id: String(restaurantId),
      phone: phoneNumber,
    });
    const url = boot.routes?.loyaltyProfile
      || `${apiBase}/loyalty/profile?${qs.toString()}`;
    const result = await fetchWithCsrfRetry(
      url.includes('?') ? url : `${url}?${qs.toString()}`,
      () => ({
        method: 'GET',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        cache: 'no-store',
      }),
    );

    return result.data || {
      success: false,
      message: `خطا در دریافت پروفایل (HTTP ${result.status})`,
    };
  };

  const previewLoyalty = async (payload) => {
    const url = boot.routes?.loyaltyPreview || `${apiBase}/loyalty/preview`;
    return postForm(url, {
      restaurant_id: boot.restaurantId,
      phone: payload.phoneNumber,
      subtotal: payload.subtotal,
      coupon_code: payload.couponCode || '',
      points_to_redeem: payload.pointsToRedeem || 0,
      referral_code: payload.referralCode || '',
      cart_items: payload.cartItems || [],
    });
  };

  return {
    sendOtp,
    verifyOtp,
    sendOrder,
    postForm,
    getOtpCooldownRemaining,
    getOtpCooldownStartedAt,
    restoreOtpCooldown,
    fetchPhoneTrust,
    forgetPhoneTrust,
    fetchWallet,
    fetchCustomerProfile,
    previewLoyalty,
  };
}
