<template>
  <button
    type="button"
    class="mm-icon-btn mm-theme-toggle"
    :class="{ 'is-dark': isDark }"
    :aria-label="isDark ? 'حالت روشن' : 'حالت تاریک'"
    :aria-pressed="isDark ? 'true' : 'false'"
    @click="$emit('toggle-theme', $event)"
  >
    <span class="mm-theme-toggle__stage" aria-hidden="true">
      <Sun class="mm-theme-toggle__icon mm-theme-toggle__icon--sun" :size="18" :stroke-width="1.75" />
      <Moon class="mm-theme-toggle__icon mm-theme-toggle__icon--moon" :size="18" :stroke-width="1.75" />
    </span>
  </button>
</template>

<script setup>
import { Sun, Moon } from '@lucide/vue';

defineProps({
  isDark: { type: Boolean, default: false },
});

defineEmits(['toggle-theme']);
</script>
