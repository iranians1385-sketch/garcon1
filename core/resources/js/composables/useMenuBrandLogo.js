import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

export function useMenuBrandLogo(boot) {
  const theme = ref(document.documentElement.getAttribute('data-theme') || 'light');
  let observer;

  onMounted(() => {
    observer = new MutationObserver(() => {
      theme.value = document.documentElement.getAttribute('data-theme') || 'light';
    });
    observer.observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['data-theme'],
    });
  });

  onBeforeUnmount(() => observer?.disconnect());

  return computed(() => (
    theme.value === 'dark'
      ? (boot.brandLogoDarkUrl || boot.brandLogoUrl || null)
      : (boot.brandLogoUrl || null)
  ));
}
