import { ref } from 'vue';

const theme = ref('light');

const applyTheme = (nextTheme) => {
  const normalized = nextTheme === 'dark' ? 'dark' : 'light';
  theme.value = normalized;
  document.documentElement.setAttribute('data-theme', normalized);
  try {
    localStorage.setItem('app-theme', normalized);
  } catch (error) {
    // ignore
  }
  window.dispatchEvent(new CustomEvent('app-theme-change', { detail: { theme: normalized } }));
};

export function usePanelTheme() {
  const initTheme = (defaultTheme = 'light') => {
    let savedTheme = null;
    try {
      savedTheme = localStorage.getItem('app-theme');
    } catch (error) {
      savedTheme = null;
    }

    const isCapacitorShell = document.body.classList.contains('capacitor-app')
      || document.documentElement.classList.contains('capacitor-app');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyTheme(savedTheme || (isCapacitorShell ? defaultTheme : (prefersDark ? 'dark' : defaultTheme)));
  };

  const setTheme = (nextTheme) => {
    if (theme.value === nextTheme) return;
    applyTheme(nextTheme);
  };

  const toggleTheme = () => {
    setTheme(theme.value === 'dark' ? 'light' : 'dark');
  };

  return {
    theme,
    initTheme,
    setTheme,
    toggleTheme,
  };
}
