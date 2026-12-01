<template>
  <header class="mm-menu-header">
    <ThemeToggle
      v-if="showThemeToggle"
      :is-dark="isDark"
      @toggle-theme="$emit('toggle-theme', $event)"
    />

    <div class="mm-menu-header__end">
      <span
        v-if="tableLabel"
        class="mm-menu-header__table"
        :title="tableLabel"
      >
        <span class="mm-menu-header__table-dot" aria-hidden="true" />
        {{ tableLabel }}
      </span>

      <button
        type="button"
        class="mm-icon-btn mm-menu-header__burger"
        aria-label="منو"
        :aria-expanded="menuOpen ? 'true' : 'false'"
        @click="$emit('open-menu')"
      >
        <span class="mm-burger" aria-hidden="true">
          <i /><i /><i />
        </span>
      </button>
    </div>
  </header>
</template>

<script setup>
import ThemeToggle from './ThemeToggle.vue';

defineProps({
  isDark: { type: Boolean, default: false },
  showThemeToggle: { type: Boolean, default: true },
  tableLabel: { type: String, default: '' },
  menuOpen: { type: Boolean, default: false },
});

defineEmits(['toggle-theme', 'open-menu']);
</script>
