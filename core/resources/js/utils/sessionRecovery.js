import axios from 'axios';

/*
 * Session / CSRF recovery for the Inertia panel (wraps window.CallbellSessionRecovery from
 * assets/global/js/session-recovery.js).
 *
 * grokbot9 changes:
 *  - every request carries the CURRENT token from <meta name="csrf-token"> (axios otherwise sends the
 *    XSRF-TOKEN cookie, which other apps on the same host can overwrite);
 *  - a 419 on an Inertia visit refreshes the token silently and repeats the visit once instead of
 *    reloading the page with a "session expired" toast;
 *  - keep-alive: while the tab is visible the token is re-synced every 10 minutes and when the tab
 *    comes back after a while, so long-open waiter tablets neither expire nor hit stale tokens.
 */

const RETRY_HEADER = 'X-CB-Session-Retry';
const KEEPALIVE_MS = 10 * 60 * 1000;
const RESUME_AFTER_MS = 4 * 60 * 1000;

function api() {
  return window.CallbellSessionRecovery || null;
}

function currentToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function withUpdatedToken(config = {}) {
  const token = currentToken();
  const next = { ...config, headers: { ...(config.headers || {}) } };

  if (token) {
    next.headers['X-CSRF-TOKEN'] = token;
  }

  if (next.data instanceof FormData) {
    next.data.set('_token', token);
  } else if (typeof next.data === 'string' && next.data.startsWith('{')) {
    try { next.data = JSON.stringify({ ...JSON.parse(next.data), _token: token }); } catch { /* leave as is */ }
  } else if (next.data && typeof next.data === 'object' && !Array.isArray(next.data)) {
    next.data = { ...next.data, _token: token };
  }

  return next;
}

function isExpiryStatus(error) {
  const status = error?.response?.status;
  if (status === 419) {
    return true;
  }

  const recovery = api();
  if (!recovery) {
    return false;
  }

  const payload = error?.response?.data;
  const bodyText = typeof payload === 'string'
    ? payload
    : (payload?.message || payload?.error || '');

  return recovery.looksLikeSessionExpiry(status, String(bodyText || ''));
}

let axiosWired = false;
let inertiaWired = false;
let keepAliveWired = false;
let lastSync = Date.now();
let refreshing = null;

/** one refresh at a time, shared by every caller */
function refreshToken() {
  const recovery = api();
  if (!recovery) return Promise.reject(new Error('no recovery'));
  if (!refreshing) {
    refreshing = recovery.refreshCsrfToken()
      .then((t) => { lastSync = Date.now(); axios.defaults.headers.common['X-CSRF-TOKEN'] = t; return t; })
      .finally(() => { refreshing = null; });
  }
  return refreshing;
}

export function setupAxiosSessionRecovery() {
  const recovery = api();
  if (!recovery || axiosWired) {
    return;
  }

  axiosWired = true;
  axios.defaults.headers.common['X-Requested-With'] = axios.defaults.headers.common['X-Requested-With'] || 'XMLHttpRequest';
  const token = currentToken();
  if (token) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
  }

  // always send the page's current token (the header wins over the XSRF-TOKEN cookie on the server)
  axios.interceptors.request.use((config) => {
    const t = currentToken();
    if (t) {
      config.headers = config.headers || {};
      config.headers['X-CSRF-TOKEN'] = t; // the meta tag is the source of truth (kept fresh by the recovery helper)
    }
    return config;
  });

  axios.interceptors.response.use(
    (response) => response,
    async (error) => {
      const config = error?.config;
      if (!config || !isExpiryStatus(error) || config.headers?.[RETRY_HEADER]) {
        return Promise.reject(error);
      }
      // Inertia visits are retried by the 'invalid' handler below
      if (config.headers?.['X-Inertia']) {
        return Promise.reject(error);
      }

      try {
        await refreshToken();
        const retryConfig = withUpdatedToken({
          ...config,
          headers: {
            ...(config.headers || {}),
            [RETRY_HEADER]: '1',
          },
        });
        // silent: the user does not need to know the token was re-synced
        return await axios.request(retryConfig);
      } catch (e) {
        // refresh itself failed → the session is really gone (logged out elsewhere / server restarted)
        if (e?.response?.status === 401 || e?.message === 'csrf refresh failed' || e?.message === 'csrf missing') {
          recovery.reloadWithNotice('session_expired_reload');
        }
        return Promise.reject(error);
      }
    }
  );
}

export async function setupInertiaSessionRecovery() {
  const recovery = api();
  if (!recovery || inertiaWired) {
    return;
  }

  inertiaWired = true;
  try {
    const { Inertia } = await import('@inertiajs/inertia');
    let retried = 0;
    Inertia.on('invalid', (event) => {
      const response = event.detail?.response;
      if (response?.status !== 419) {
        return;
      }

      event.preventDefault();
      const cfg = response.config || {};
      const method = String(cfg.method || 'get').toLowerCase();
      if (retried >= 1) {
        // second 419 in a row → really expired
        retried = 0;
        recovery.recover({ reasonKey: 'csrf_expired_reload', preferReload: true });
        return;
      }
      retried += 1;
      refreshToken()
        .then(() => {
          let data = cfg.data;
          if (typeof data === 'string') { try { data = JSON.parse(data); } catch { data = {}; } }
          if (data && typeof data === 'object' && !(data instanceof FormData)) data = { ...data, _token: currentToken() };
          Inertia.visit(cfg.url, {
            method,
            data: method === 'get' ? {} : (data || {}),
            preserveState: true,
            preserveScroll: true,
            onFinish: () => { retried = 0; },
          });
        })
        .catch(() => {
          retried = 0;
          recovery.recover({ reasonKey: 'csrf_expired_reload', preferReload: true });
        });
    });
  } catch (e) {
    inertiaWired = false;
  }
}

/** keep the session sliding and the page token in sync on long-open screens */
export function setupKeepAlive() {
  if (keepAliveWired || !api() || typeof document === 'undefined') return;
  keepAliveWired = true;
  const sync = () => { if (!document.hidden) refreshToken().catch(() => {}); };
  setInterval(sync, KEEPALIVE_MS);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && Date.now() - lastSync > RESUME_AFTER_MS) sync();
  });
  window.addEventListener('online', sync);
}

export function setupSessionRecovery({ inertia = true } = {}) {
  setupAxiosSessionRecovery();
  setupKeepAlive();
  if (inertia) {
    void setupInertiaSessionRecovery();
  }
}

export default setupSessionRecovery;
