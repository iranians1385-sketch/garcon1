import { createApp } from 'vue';
import ModernMenuApp from './components/menu/ModernMenuApp.vue';
import './styles/menu-app.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor, applyMenuColorScheme } from './composables/useMenuTheme';
import { applyModernThemePalette } from './composables/modernThemePalette';
import { readMenuBoot } from './composables/useMenuBootstrap';

const resolveAssetBase = () => {
  if (typeof window === 'undefined') return '';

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

  const base = document.querySelector('base')?.href;
  if (base) {
    try {
      const url = new URL(base);
      return `${url.origin}${url.pathname.replace(/\/$/, '')}`;
    } catch (_) {
      /* ignore */
    }
  }

  // Last resort: derive subdirectory from pathname (e.g. /garcon/gozar → /garcon)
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
  if (document.getElementById('modern-bbc-fonts')) return;
  const base = `${resolveAssetBase()}/assets/fonts/bbc-reith-qalam`;
  const style = document.createElement('style');
  style.id = 'modern-bbc-fonts';
  style.textContent = `
    @font-face {
      font-family: 'BBC Reith Qalam';
      font-weight: 300;
      font-style: normal;
      font-display: swap;
      src: url('${base}/light/bbc-reight-qalam-light.woff2') format('woff2'),
           url('${base}/light/bbc-reight-qalam-light.woff') format('woff');
    }
    @font-face {
      font-family: 'BBC Reith Qalam';
      font-weight: 400;
      font-style: normal;
      font-display: swap;
      src: url('${base}/normal/bbc-reight-qalam-normal.woff2') format('woff2'),
           url('${base}/normal/bbc-reight-qalam-normal.woff') format('woff');
    }
    @font-face {
      font-family: 'BBC Reith Qalam';
      font-weight: 700;
      font-style: normal;
      font-display: swap;
      src: url('${base}/bold/bbc-reight-qalam-bold.woff2') format('woff2'),
           url('${base}/bold/bbc-reight-qalam-bold.woff') format('woff');
    }
    /* Modern menu shell + teleported chrome: Reith globally (landing untouched) */
    .mm-app,
    .mm-app *,
    .mm-sheet-overlay,
    .mm-sheet,
    .mm-dock,
    .mem-overlay,
    .mem-sheet,
    .dms-overlay,
    .dms-sheet {
      font-family: 'BBC Reith Qalam', system-ui, -apple-system, 'Segoe UI', sans-serif;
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
  applyBrandColor('#e32652');
}

const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(ModernMenuApp).mount(mountTarget);
}
