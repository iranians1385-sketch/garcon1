import { createApp } from 'vue';
import HameMenuApp from './components/menu/HameMenuApp.vue';
import './styles/menu-app.css';
import './styles/hame-menu.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor } from './composables/useMenuTheme';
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

  const path = String(window.location.pathname || '');
  const match = path.match(new RegExp(`^(.*?)(?:/(?:${LOCALE_SEGMENT}))?(?:/|$)`, 'i'));
  if (match) {
    const base = stripLocale(match[1] || '');
    if (base && base !== '/') return base;
  }

  return '';
};

const injectBbcFonts = () => {
  if (document.getElementById('hame-bbc-fonts')) return;
  const base = `${resolveAssetBase()}/assets/fonts/bbc-reith-qalam`;
  const style = document.createElement('style');
  style.id = 'hame-bbc-fonts';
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
  `;
  document.head.appendChild(style);
};

setupSessionRecovery({ inertia: false });
injectBbcFonts();

const boot = readMenuBoot();
applyBrandColor(boot.themeColor);

const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(HameMenuApp).mount(mountTarget);
}
