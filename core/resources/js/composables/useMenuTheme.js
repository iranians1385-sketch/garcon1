import { nextTick, ref, onMounted } from 'vue';

const STORAGE_KEY = 'theme';

export function applyBrandColor(color) {
  if (!color || typeof color !== 'string') return;
  const normalized = color.trim();
  if (!normalized) return;
  document.documentElement.style.setProperty('--theme-color-1', normalized);
}

const isPalettePreview = () => Boolean(window.__MENU_BOOT__?.palettePreview);

export function applyMenuColorScheme(mode, {
  persist = true,
  notify = false,
  storageKey = STORAGE_KEY,
} = {}) {
  const theme = mode === 'dark' ? 'dark' : 'light';
  const root = document.documentElement;
  root.setAttribute('data-theme', theme);
  root.style.colorScheme = theme;
  document.body.setAttribute('data-theme', theme);
  document.body.style.background = 'var(--mm-bg)';
  document.body.style.color = 'var(--mm-text)';
  syncThemeColorMeta();
  if (persist) localStorage.setItem(storageKey, theme);
  if (notify && window.parent && window.parent !== window) {
    window.parent.postMessage({ type: 'cb-modern-theme', theme }, window.location.origin);
  }
  return theme;
}

let themeWipe = null;

function prefersReducedMotion() {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function canWipeTheme() {
  return typeof document.startViewTransition === 'function'
    && !prefersReducedMotion()
    && !document.hidden
    && !themeWipe;
}

function originFromEvent(event) {
  const target = event?.currentTarget || event?.target;
  if (target && typeof target.getBoundingClientRect === 'function') {
    const rect = target.getBoundingClientRect();
    if (rect.width || rect.height) {
      return {
        x: rect.left + rect.width / 2,
        y: rect.top + rect.height / 2,
        radius: Math.max(rect.width, rect.height) / 2,
      };
    }
  }

  if (typeof event?.clientX === 'number' && (event.clientX || event.clientY)) {
    return { x: event.clientX, y: event.clientY, radius: 22 };
  }

  return { x: window.innerWidth / 2, y: 72, radius: 22 };
}

function syncThemeColorMeta() {
  const meta = document.querySelector('meta[name="theme-color"]');
  if (!meta) return;
  const bg = getComputedStyle(document.documentElement).getPropertyValue('--mm-bg').trim();
  if (bg) meta.setAttribute('content', bg);
}

/**
 * Iris the new color scheme out from the toggle, so surfaces, type, and
 * imagery switch as one frame instead of a muddy per-property fade.
 */
export function transitionMenuColorScheme(mode, event, options = {}) {
  const { afterApply, ...schemeOptions } = options;
  if (themeWipe) {
    return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }

  const commit = () => {
    const theme = applyMenuColorScheme(mode, schemeOptions);
    afterApply?.(theme);
    return theme;
  };

  if (!canWipeTheme()) {
    return commit();
  }

  const { x, y, radius } = originFromEvent(event);
  const endRadius = Math.hypot(
    Math.max(x, window.innerWidth - x),
    Math.max(y, window.innerHeight - y),
  ) + 8;
  const root = document.documentElement;
  root.classList.add('mm-theme-vt');

  let transition;
  try {
    transition = document.startViewTransition(async () => {
      commit();
      await nextTick();
    });
  } catch (_) {
    root.classList.remove('mm-theme-vt');
    return commit();
  }

  themeWipe = transition;
  const duration = 640;

  transition.ready.then(() => {
    const anim = root.animate(
      {
        clipPath: [
          `circle(${Math.max(20, Math.round(radius))}px at ${x}px ${y}px)`,
          `circle(${Math.ceil(endRadius)}px at ${x}px ${y}px)`,
        ],
      },
      {
        duration,
        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
        pseudoElement: '::view-transition-new(root)',
      },
    );

    anim.finished.then(() => {
      if (typeof transition.skipTransition === 'function') transition.skipTransition();
    }).catch(() => {});
  }).catch(() => {
    if (typeof transition.skipTransition === 'function') transition.skipTransition();
  });

  const finish = () => {
    if (themeWipe === transition) themeWipe = null;
    root.classList.remove('mm-theme-vt');
  };
  const safety = window.setTimeout(() => {
    try {
      transition.skipTransition?.();
    } catch (_) {
      /* already finished */
    }
    finish();
  }, duration + 80);
  transition.finished.then(() => {
    window.clearTimeout(safety);
    finish();
  }, () => {
    window.clearTimeout(safety);
    finish();
  });

  return mode === 'dark' ? 'dark' : 'light';
}

export function useMenuTheme({ storageKey = STORAGE_KEY } = {}) {
  const isDark = ref(false);

  const applyTheme = (mode) => {
    const theme = applyMenuColorScheme(mode, {
      persist: !isPalettePreview(),
      notify: isPalettePreview(),
      storageKey,
    });
    isDark.value = theme === 'dark';
  };

  const toggleTheme = (event) => {
    const next = isDark.value ? 'light' : 'dark';
    transitionMenuColorScheme(next, event, {
      persist: !isPalettePreview(),
      notify: isPalettePreview(),
      storageKey,
      afterApply: (theme) => {
        isDark.value = theme === 'dark';
      },
    });
  };

  onMounted(() => {
    if (isPalettePreview()) {
      isDark.value = document.documentElement.getAttribute('data-theme') === 'dark';
      window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        if (event.data?.type !== 'cb-modern-palette') return;
        if (event.data.theme === 'dark' || event.data.theme === 'light') {
          isDark.value = event.data.theme === 'dark';
        }
      });
      return;
    }
    const saved = localStorage.getItem(storageKey);
    applyTheme(saved === 'dark' ? 'dark' : 'light');
  });

  return { isDark, applyTheme, toggleTheme };
}
