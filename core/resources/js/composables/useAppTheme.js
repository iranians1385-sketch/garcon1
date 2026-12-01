import { onMounted, onUnmounted, ref, watch } from 'vue';

/**
 * Keep teleported overlays in sync with the panel light/dark theme.
 * Theme tokens live on `.app-shell`, so body-teleported UI needs its own data-theme.
 */
export function useAppTheme(openRef = null) {
  const theme = ref('light');

  const syncTheme = () => {
    const rootTheme = document.documentElement.getAttribute('data-theme');
    const shellTheme = document.querySelector('.app-shell')?.getAttribute('data-theme');
    const garconTheme = document.querySelector('.garcon-root')?.getAttribute('data-theme');
    theme.value = rootTheme === 'dark' || shellTheme === 'dark' || garconTheme === 'dark' ? 'dark' : 'light';
  };

  const handleThemeChange = (event) => {
    theme.value = event.detail?.theme === 'dark' ? 'dark' : 'light';
  };

  onMounted(() => {
    syncTheme();
    window.addEventListener('app-theme-change', handleThemeChange);
  });

  onUnmounted(() => {
    window.removeEventListener('app-theme-change', handleThemeChange);
  });

  if (openRef) {
    watch(openRef, (open) => {
      if (open) syncTheme();
    }, { immediate: true });
  }

  return { theme, syncTheme };
}
