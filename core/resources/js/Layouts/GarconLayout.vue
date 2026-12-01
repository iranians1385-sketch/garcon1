<template>
  <div class="garcon-root" dir="rtl" :data-theme="theme">
    <slot />
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, watch } from 'vue';
import { usePanelTheme } from '../composables/usePanelTheme';
import '../styles/garcon.css';

const LOCALE_SEGMENT = 'fa|en|ar|ku|tr|de|fr|ru|zh|es|it|pt|az|hy|ur';

const { theme, initTheme, setTheme } = usePanelTheme();

const resolveAssetBase = () => {
  const stripLocale = (value = '') => String(value)
    .replace(new RegExp(`/(?:${LOCALE_SEGMENT})(?=/|$)`, 'i'), '')
    .replace(/\/+$/g, '');

  const site = String(globalThis.siteurl || '').replace(/\/+$/g, '');
  if (site) {
    try {
      const path = stripLocale(new URL(site, window.location.origin).pathname);
      if (path && path !== '/') return path;
    } catch (error) {
      // fall through
    }
  }

  const path = String(window.location.pathname || '');
  const match = path.match(new RegExp(`^(.*?)(?:/(?:${LOCALE_SEGMENT}))?(?:/garcon(?:/|$)|/dashboard(?:/|$)|/orders(?:/|$)|/login(?:/|$))`, 'i'));
  if (match) {
    const base = stripLocale(match[1] || '');
    if (base && base !== '/') return base;
  }

  return '';
};

const injectFonts = () => {
  if (document.getElementById('garcon-fonts')) return;
  const base = `${resolveAssetBase()}/assets/fonts/bbc-reith-qalam`;
  const style = document.createElement('style');
  style.id = 'garcon-fonts';
  style.textContent = `
    @font-face {
      font-family: 'BBC Reith Qalam';
      font-weight: 300;
      font-style: normal;
      src: url('${base}/light/bbc-reight-qalam-light.woff2') format('woff2'),
           url('${base}/light/bbc-reight-qalam-light.woff') format('woff');
      font-display: swap;
    }
    @font-face {
      font-family: 'BBC Reith Qalam';
      font-weight: 400;
      font-style: normal;
      src: url('${base}/normal/bbc-reight-qalam-normal.woff2') format('woff2'),
           url('${base}/normal/bbc-reight-qalam-normal.woff') format('woff');
      font-display: swap;
    }
    @font-face {
      font-family: 'BBC Reith Qalam';
      font-weight: 700;
      font-style: normal;
      src: url('${base}/bold/bbc-reight-qalam-bold.woff2') format('woff2'),
           url('${base}/bold/bbc-reight-qalam-bold.woff') format('woff');
      font-display: swap;
    }
  `;
  document.head.appendChild(style);
};

const syncBodyTheme = (nextTheme) => {
  document.body.style.background = nextTheme === 'dark' ? '#0d0d0f' : '#fefefe';
};

const handleThemeChange = (event) => {
  const nextTheme = event.detail?.theme === 'dark' ? 'dark' : 'light';
  if (theme.value !== nextTheme) {
    setTheme(nextTheme);
  }
};

watch(theme, (nextTheme) => {
  syncBodyTheme(nextTheme);
}, { immediate: true });

onMounted(() => {
  injectFonts();
  initTheme();
  document.documentElement.setAttribute('data-garcon', '1');
  syncBodyTheme(theme.value);
  window.addEventListener('app-theme-change', handleThemeChange);
});

onBeforeUnmount(() => {
  window.removeEventListener('app-theme-change', handleThemeChange);
  document.documentElement.removeAttribute('data-garcon');
  document.body.style.background = '';
});
</script>

<script>
export default { name: 'GarconLayout' };
</script>

<style>
html[data-garcon='1'],
html[data-garcon='1'] body {
  margin: 0;
  overflow-x: hidden;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  width: 100%;
  max-width: 100%;
  height: 100%;
}

html[data-garcon='1'] body {
  overflow: hidden;
  position: relative;
}

html[data-garcon='1'] .garcon-root[data-theme='dark'],
.garcon-root[data-theme='dark'] {
  --g-bg: #0d0d0f;
  --g-bg-elevated: #141417;
  --g-card: #18181b;
  --g-card-hover: #1f1f24;
  --g-border: #2e2e36;
  --g-border-soft: #24242a;
  --g-text: #ffffff;
  --g-muted: rgba(255, 255, 255, 0.72);
  --g-subtle: rgba(255, 255, 255, 0.5);
  --g-surface-hover: rgba(255, 255, 255, 0.06);
  --g-input-bg: #18181b;
  --g-shadow: rgba(0, 0, 0, 0.45);
  --g-accent: #e32652;
  --g-accent-soft: rgba(227, 38, 82, 0.16);
  --g-green: #22c55e;
  --g-green-soft: rgba(34, 197, 94, 0.14);
  --g-red: #f87171;
  --g-red-soft: rgba(248, 113, 113, 0.12);
  --g-amber: #fbbf24;
  --g-amber-soft: rgba(251, 191, 36, 0.14);
  --g-radius: 14px;
  --g-radius-sm: 10px;
  --g-font: 'BBC Reith Qalam', Vazirmatn, vazir, Tahoma, sans-serif;
  --panel-border: var(--g-border-soft);
  --text-main: var(--g-text);
  --text-muted: var(--g-muted);
  --dropdown-bg: var(--g-card);
  --dropdown-head: var(--g-bg-elevated);
  --nav-hover: var(--g-surface-hover);
  --btn-soft-bg: var(--g-accent-soft);
  --bg-main: var(--g-bg);
  --brand-500: var(--g-accent);
  --brand-600: #e83d64;
  --brand-700: #ef5a7c;
  --brand-soft: var(--g-accent-soft);
  --panel-bg: var(--g-card);
  --glass-frost: rgba(255, 255, 255, 0.03);
  color-scheme: dark;
}

html[data-garcon='1'] .garcon-root[data-theme='light'],
.garcon-root[data-theme='light'] {
  --g-bg: #fefefe;
  --g-bg-elevated: #ffffff;
  --g-card: #f4f4f5;
  --g-card-hover: #ececee;
  --g-border: rgba(0, 0, 0, 0.12);
  --g-border-soft: rgba(0, 0, 0, 0.06);
  --g-text: #1d1d1d;
  --g-muted: #585959;
  --g-subtle: #888888;
  --g-surface-hover: rgba(0, 0, 0, 0.04);
  --g-input-bg: #ffffff;
  --g-shadow: rgba(0, 0, 0, 0.12);
  --g-accent: #e32652;
  --g-accent-soft: rgba(227, 38, 82, 0.1);
  --g-green: #16a34a;
  --g-green-soft: rgba(22, 163, 74, 0.1);
  --g-red: #dc2626;
  --g-red-soft: rgba(220, 38, 38, 0.08);
  --g-amber: #d97706;
  --g-amber-soft: rgba(217, 119, 6, 0.1);
  --g-radius: 14px;
  --g-radius-sm: 10px;
  --g-font: 'BBC Reith Qalam', Vazirmatn, vazir, Tahoma, sans-serif;
  --panel-border: var(--g-border-soft);
  --text-main: var(--g-text);
  --text-muted: var(--g-muted);
  --dropdown-bg: #ffffff;
  --dropdown-head: #f5f5f5;
  --nav-hover: var(--g-surface-hover);
  --btn-soft-bg: var(--g-accent-soft);
  --bg-main: var(--g-bg);
  --brand-500: var(--g-accent);
  --brand-600: #e83d64;
  --brand-700: #ef5a7c;
  --brand-soft: var(--g-accent-soft);
  --panel-bg: var(--g-card);
  --glass-frost: rgba(0, 0, 0, 0.03);
  color-scheme: light;
}
</style>
