import { watch } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';

export function useFlashToast(showToast) {
  const page = usePage();

  const readFlash = () => page.props.value?.flash || {};

  const notifyFlash = () => {
    const flash = readFlash();
    if (flash.success) {
      showToast('success', flash.success);
    }
    if (flash.error) {
      showToast('error', flash.error);
    }
  };

  watch(() => page.props.value?.flash, notifyFlash, { deep: true, immediate: true });

  return { notifyFlash };
}

export function firstFormError(errors = {}) {
  const values = Object.values(errors || {});
  if (!values.length) {
    return null;
  }
  const first = values[0];
  return Array.isArray(first) ? first[0] : first;
}
