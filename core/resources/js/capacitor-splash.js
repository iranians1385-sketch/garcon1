/**
 * Branded native↔web splash handoff + always-on mobile UX chrome
 * (network banner, double-back-to-exit) for the Capacitor WebView.
 */
import { App } from '@capacitor/app';
import { Capacitor } from '@capacitor/core';
import { SplashScreen } from '@capacitor/splash-screen';
import { StatusBar, Style } from '@capacitor/status-bar';

const OVERLAY_ID = 'garcon-native-loader';
const NETWORK_BANNER_ID = 'garcon-network-banner';
const SLOW_MS = 11000;
const MIN_VISIBLE_MS = 420;

let splashHidden = false;
let overlayDismissed = false;
let shownAt = 0;
let slowTimer;
let networkOnline = typeof navigator !== 'undefined' ? navigator.onLine : true;
let networkBannerHideTimer = null;
let lastBackPressAt = 0;
let shellUxBound = false;

const STAGES = {
  preparing: 'در حال آماده‌سازی…',
  connecting: 'در حال اتصال به پنل…',
  almost: 'تقریباً آماده‌ایم…',
  slow: 'اتصال کمی طول کشید',
};

function ensureOverlay() {
  let root = document.getElementById(OVERLAY_ID);
  if (root) {
    return root;
  }

  root = document.createElement('div');
  root.id = OVERLAY_ID;
  root.setAttribute('role', 'status');
  root.setAttribute('aria-live', 'polite');
  root.innerHTML = `
    <style>
      #${OVERLAY_ID} {
        position: fixed;
        inset: 0;
        z-index: 2147483000;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #0f0f17;
        color: #9aa0b4;
        font-family: 'Segoe UI', Tahoma, 'Noto Sans Arabic', system-ui, sans-serif;
        transition: opacity .38s ease, visibility .38s ease;
      }
      #${OVERLAY_ID}.is-leaving {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
      }
      #${OVERLAY_ID} .g-atmosphere {
        position: absolute;
        inset: -20%;
        background:
          radial-gradient(circle at 50% 36%, rgba(232,56,90,.22), transparent 42%),
          radial-gradient(circle at 20% 80%, rgba(80,40,90,.18), transparent 36%);
        pointer-events: none;
      }
      #${OVERLAY_ID} .g-stage {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 24px;
      }
      #${OVERLAY_ID} .g-orb {
        position: relative;
        width: 72px;
        height: 72px;
        margin-bottom: 28px;
      }
      #${OVERLAY_ID} .g-ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 1.5px solid transparent;
        border-top-color: #e8385a;
        border-right-color: rgba(232,56,90,.35);
        animation: g-spin 1.15s cubic-bezier(.55,.1,.35,.95) infinite;
      }
      #${OVERLAY_ID} .g-ring-soft {
        inset: 10px;
        border-top-color: transparent;
        border-right-color: transparent;
        border-bottom-color: rgba(232,56,90,.45);
        border-left-color: rgba(244,244,248,.12);
        animation-duration: 1.7s;
        animation-direction: reverse;
      }
      #${OVERLAY_ID} .g-label {
        margin: 0;
        min-height: 1.4em;
        font-size: .95rem;
        font-weight: 500;
      }
      #${OVERLAY_ID} .g-actions {
        margin-top: 22px;
        display: none;
      }
      #${OVERLAY_ID}.is-slow .g-actions {
        display: block;
      }
      #${OVERLAY_ID} .g-retry {
        border: 0;
        border-radius: 14px;
        padding: 12px 24px;
        background: linear-gradient(180deg, #f04568 0%, #e8385a 100%);
        color: #fff;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 12px 28px rgba(232,56,90,.32);
      }
      @keyframes g-spin { to { transform: rotate(360deg); } }
      @media (prefers-reduced-motion: reduce) {
        #${OVERLAY_ID} .g-ring,
        #${OVERLAY_ID} .g-ring-soft { animation: none !important; }
      }
    </style>
    <div class="g-atmosphere" aria-hidden="true"></div>
    <div class="g-stage">
      <div class="g-orb" aria-hidden="true">
        <div class="g-ring"></div>
        <div class="g-ring g-ring-soft"></div>
      </div>
      <p class="g-label">${STAGES.preparing}</p>
      <div class="g-actions">
        <button type="button" class="g-retry">تلاش مجدد</button>
      </div>
    </div>
  `;

  (document.body || document.documentElement).appendChild(root);
  root.querySelector('.g-retry')?.addEventListener('click', () => {
    window.location.reload();
  });

  shownAt = Date.now();
  return root;
}

function setStage(key) {
  const root = ensureOverlay();
  const label = root.querySelector('.g-label');
  if (label) {
    label.textContent = STAGES[key] || STAGES.connecting;
  }
  root.classList.toggle('is-slow', key === 'slow');
}

async function paintFrame() {
  await new Promise((resolve) => {
    requestAnimationFrame(() => requestAnimationFrame(() => resolve()));
  });
}

async function configureLoaderChrome() {
  try {
    await StatusBar.setStyle({ style: Style.Dark });
    await StatusBar.setBackgroundColor({ color: '#0F0F17' });
  } catch {
    // optional
  }
}

async function hideNativeSplash() {
  if (!Capacitor.isNativePlatform() || splashHidden) {
    return;
  }

  splashHidden = true;

  try {
    await SplashScreen.hide({ fadeOutDuration: 0 });
  } catch (error) {
    console.warn('[Capacitor] splash hide failed', error);
  }
}

async function dismissOverlay() {
  if (overlayDismissed) {
    return;
  }

  overlayDismissed = true;
  if (slowTimer) {
    window.clearTimeout(slowTimer);
  }

  const elapsed = Date.now() - shownAt;
  if (elapsed < MIN_VISIBLE_MS) {
    await new Promise((resolve) => window.setTimeout(resolve, MIN_VISIBLE_MS - elapsed));
  }

  setStage('almost');
  const root = document.getElementById(OVERLAY_ID);
  if (root) {
    root.classList.add('is-leaving');
    window.setTimeout(() => root.remove(), 400);
  }

  await hideNativeSplash();
}

function ensureNetworkBannerStyles() {
  if (document.getElementById(`${NETWORK_BANNER_ID}-style`)) {
    return;
  }

  const style = document.createElement('style');
  style.id = `${NETWORK_BANNER_ID}-style`;
  style.textContent = `
    #${NETWORK_BANNER_ID} {
      position: fixed;
      top: calc(env(safe-area-inset-top, 0px) + 0.65rem);
      left: 0.85rem;
      right: 0.85rem;
      z-index: 100000;
      display: flex;
      align-items: center;
      gap: 0.7rem;
      padding: 0.78rem 0.95rem;
      border-radius: 16px;
      font-family: inherit;
      font-size: 0.88rem;
      font-weight: 650;
      line-height: 1.35;
      color: #fff;
      box-shadow: 0 14px 34px rgba(0, 0, 0, 0.28);
      transform: translateY(-120%);
      opacity: 0;
      pointer-events: none;
      transition: transform .28s ease, opacity .28s ease;
    }
    #${NETWORK_BANNER_ID}.is-visible {
      transform: translateY(0);
      opacity: 1;
      pointer-events: auto;
    }
    #${NETWORK_BANNER_ID}.is-offline {
      background: linear-gradient(135deg, #7f1d1d, #b91c1c);
      border: 1px solid rgba(254, 202, 202, 0.28);
    }
    #${NETWORK_BANNER_ID}.is-online {
      background: linear-gradient(135deg, #14532d, #15803d);
      border: 1px solid rgba(187, 247, 208, 0.28);
    }
    #${NETWORK_BANNER_ID} .gnb-dot {
      width: 0.55rem;
      height: 0.55rem;
      border-radius: 999px;
      background: currentColor;
      box-shadow: 0 0 0 4px rgba(255,255,255,.16);
      flex-shrink: 0;
    }
    #${NETWORK_BANNER_ID} .gnb-copy { flex: 1; min-width: 0; }
    #${NETWORK_BANNER_ID} .gnb-copy strong { display: block; font-size: 0.9rem; }
    #${NETWORK_BANNER_ID} .gnb-copy span {
      display: block;
      margin-top: 0.15rem;
      font-size: 0.78rem;
      font-weight: 500;
      opacity: 0.88;
    }
    #${NETWORK_BANNER_ID} .gnb-action {
      border: 0;
      border-radius: 999px;
      padding: 0.4rem 0.75rem;
      background: rgba(255,255,255,.16);
      color: #fff;
      font: inherit;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
  `;
  document.head.appendChild(style);
}

function ensureNetworkBanner() {
  ensureNetworkBannerStyles();
  let banner = document.getElementById(NETWORK_BANNER_ID);
  if (banner) {
    return banner;
  }

  banner = document.createElement('div');
  banner.id = NETWORK_BANNER_ID;
  banner.setAttribute('role', 'status');
  banner.setAttribute('aria-live', 'polite');
  banner.innerHTML = `
    <span class="gnb-dot" aria-hidden="true"></span>
    <div class="gnb-copy">
      <strong></strong>
      <span></span>
    </div>
    <button type="button" class="gnb-action" hidden>تلاش مجدد</button>
  `;
  banner.querySelector('.gnb-action')?.addEventListener('click', () => {
    if (navigator.onLine) {
      window.location.reload();
      return;
    }
    showNetworkBanner(false);
  });
  (document.body || document.documentElement).appendChild(banner);
  return banner;
}

function showNetworkBanner(online) {
  const banner = ensureNetworkBanner();
  const title = banner.querySelector('strong');
  const detail = banner.querySelector('span');
  const action = banner.querySelector('.gnb-action');

  if (networkBannerHideTimer) {
    window.clearTimeout(networkBannerHideTimer);
    networkBannerHideTimer = null;
  }

  banner.classList.toggle('is-online', online);
  banner.classList.toggle('is-offline', !online);

  if (online) {
    if (title) title.textContent = 'اتصال برقرار شد';
    if (detail) detail.textContent = 'همگام‌سازی دوباره شروع شد';
    if (action) action.hidden = true;
    banner.classList.add('is-visible');
    networkBannerHideTimer = window.setTimeout(() => {
      banner.classList.remove('is-visible');
    }, 2400);
    return;
  }

  if (title) title.textContent = 'اینترنت قطع شد';
  if (detail) detail.textContent = 'صفحه باز می‌ماند · وقتی وصل شوید خودکار ادامه می‌دهیم';
  if (action) {
    action.hidden = false;
    action.textContent = 'تلاش مجدد';
  }
  banner.classList.add('is-visible');
}

function showExitHintBanner() {
  const banner = ensureNetworkBanner();
  const title = banner.querySelector('strong');
  const detail = banner.querySelector('span');
  const action = banner.querySelector('.gnb-action');

  if (networkBannerHideTimer) {
    window.clearTimeout(networkBannerHideTimer);
    networkBannerHideTimer = null;
  }

  banner.classList.remove('is-offline');
  banner.classList.add('is-online', 'is-visible');
  if (title) title.textContent = 'برای خروج دوباره بازگشت بزنید';
  if (detail) detail.textContent = 'با یک بار دیگر از اپ خارج می‌شوید';
  if (action) action.hidden = true;

  networkBannerHideTimer = window.setTimeout(() => {
    banner.classList.remove('is-visible');
  }, 1800);
}

function setNetworkOnline(nextOnline, { announce = true } = {}) {
  const wasOnline = networkOnline;
  networkOnline = Boolean(nextOnline);

  if (!announce && wasOnline === networkOnline) {
    return;
  }

  if (!networkOnline) {
    showNetworkBanner(false);
    window.dispatchEvent(new CustomEvent('garcon:network-offline'));
    return;
  }

  if (!wasOnline) {
    showNetworkBanner(true);
    window.dispatchEvent(new CustomEvent('garcon:network-online'));
    window.dispatchEvent(new CustomEvent('garcon:realtime-start'));
  }
}

function bindShellUx() {
  if (shellUxBound || !Capacitor.isNativePlatform()) {
    return;
  }
  shellUxBound = true;

  setNetworkOnline(navigator.onLine, { announce: false });

  window.addEventListener('offline', () => setNetworkOnline(false));
  window.addEventListener('online', () => setNetworkOnline(true));

  App.addListener('appStateChange', ({ isActive }) => {
    if (isActive) {
      setNetworkOnline(navigator.onLine, { announce: !navigator.onLine });
    }
  });

  App.addListener('backButton', ({ canGoBack }) => {
    if (canGoBack || window.history.length > 1) {
      window.history.back();
      return;
    }

    const now = Date.now();
    if (now - lastBackPressAt < 1800) {
      App.exitApp();
      return;
    }

    lastBackPressAt = now;
    showExitHintBanner();
  });
}

async function start() {
  if (!Capacitor.isNativePlatform()) {
    return;
  }

  bindShellUx();
  ensureOverlay();
  setStage('connecting');
  await configureLoaderChrome();
  await paintFrame();
  await hideNativeSplash();

  slowTimer = window.setTimeout(() => {
    if (!overlayDismissed) {
      setStage('slow');
    }
  }, SLOW_MS);

  const finish = () => {
    void dismissOverlay();
  };

  if (document.readyState === 'complete') {
    finish();
  } else {
    window.addEventListener('load', finish, { once: true });
    window.setTimeout(finish, 16000);
  }
}

void start();
