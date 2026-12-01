import { ref } from 'vue';

export function useToast(maxItems = 4) {
  const toasts = ref([]);
  let toastCounter = 0;

  const closeToast = (id) => {
    toasts.value = toasts.value.filter((item) => item.id !== id);
  };

  const showToast = (type, message, duration = 3600) => {
    const id = ++toastCounter;
    toasts.value = [...toasts.value, { id, type, message, duration }].slice(-1 * Math.max(1, maxItems));
    setTimeout(() => {
      closeToast(id);
    }, duration);
  };

  return {
    toasts,
    showToast,
    closeToast,
  };
}
