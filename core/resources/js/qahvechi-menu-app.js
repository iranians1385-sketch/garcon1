import { createApp } from 'vue';
import QahvechiMenuApp from './components/menu/QahvechiMenuApp.vue';
import './styles/menu-app.css';
import './styles/qahvechi-menu.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor, applyMenuColorScheme } from './composables/useMenuTheme';
import { applyModernThemePalette } from './composables/modernThemePalette';
import { readMenuBoot } from './composables/useMenuBootstrap';

const LOCALE_SEGMENT = 'fa|en|ar|ku|tr|de|fr|ru|zh|es|it|pt|az|hy|ur';

const resolveAssetBase = () => {
  const stripLocale = (value = '') => String(value)
    .replace(new RegExp(`/(?:${LOCALE_SEGMENT})(?=/|$)`, 'i'), '')
    .replace(/\/+$/g, '');

  const site = String(globalThis.siteurl || '').replace(/\/+$/g, '');
  if (site) {
    try {
      const path = stripLocale(new URL(site, window.location.origin).pathname);
      if (path && path !== '/') return path;
    } catch {
      // fall through
    }
  }

  const fromBoot = window.__MENU_BOOT__?.assetBase || window.__MENU_BOOT__?.assetsBase;
  if (fromBoot) return String(fromBoot).replace(/\/$/, '');

  const appBase = window.APP_BASE_URL || window.siteurl;
  if (appBase) {
    try {
      return String(appBase).replace(/\/$/, '');
    } catch (_) {
      /* ignore */
    }
  }

  try {
    const path = String(window.location.pathname || '');
    const match = path.match(/^(\/[^/]+)(?:\/|$)/);
    if (match && match[1] && match[1] !== '/') {
      return `${window.location.origin}${match[1]}`;
    }
  } catch (_) {
    /* ignore */
  }

  return window.location.origin;
};

const injectBbcFonts = () => {
  if (document.getElementById('qahvechi-bbc-fonts')) return;
  const base = `${resolveAssetBase()}/assets/global/css/Font/darvish`;
  const style = document.createElement('style');
  style.id = 'qahvechi-bbc-fonts';
  style.textContent = `
    @font-face {
      font-family: 'Darvish';
      font-weight: 600;
      font-style: normal;
      font-display: swap;
      src: url('${base}/Darvish-SemiBold.ttf') format('truetype');
    }
    html[data-private-template="qahvechi"] {
      --qh-font-display: 'Darvish', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
    html[data-private-template="qahvechi"] .mm-app h1,
    html[data-private-template="qahvechi"] .mm-app h2,
    html[data-private-template="qahvechi"] .mm-app h3,
    html[data-private-template="qahvechi"] .mm-app h4,
    html[data-private-template="qahvechi"] .mm-app h5,
    html[data-private-template="qahvechi"] .mm-app h6,
    html[data-private-template="qahvechi"] .mm-app [class*="__title"],
    html[data-private-template="qahvechi"] .mm-app [class*="__name"],
    html[data-private-template="qahvechi"] .mm-app [class*="__ask"],
    html[data-private-template="qahvechi"] .mm-app [class*="__greeting"],
    html[data-private-template="qahvechi"] .mm-app [class*="--primary"],
    html[data-private-template="qahvechi"] .mm-app .qh-welcome,
    html[data-private-template="qahvechi"] .mm-app .qh-welcome *,
    html[data-private-template="qahvechi"] .mm-app .qh-welcome__line,
    html[data-private-template="qahvechi"] .mm-app .qh-welcome__cta {
      font-family: var(--qh-font-display) !important;
    }
  `;
  document.head.appendChild(style);
};

setupSessionRecovery({ inertia: false });
injectBbcFonts();

const boot = readMenuBoot();
if (boot.palettePreview) {
  window.addEventListener('message', (event) => {
    if (event.origin !== window.location.origin) return;
    const data = event.data;
    if (!data || data.type !== 'cb-modern-palette') return;
    applyModernThemePalette(data.palette);
    if (data.theme === 'dark' || data.theme === 'light') {
      applyMenuColorScheme(data.theme, { persist: false });
    }
  });
  if (window.parent && window.parent !== window) {
    window.parent.postMessage({ type: 'cb-modern-preview-ready' }, window.location.origin);
  }
} else if (!applyModernThemePalette(boot.themePalette)) {
  applyBrandColor(boot.themeColor || '#e32652');
}


const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(QahvechiMenuApp).mount(mountTarget);
}
