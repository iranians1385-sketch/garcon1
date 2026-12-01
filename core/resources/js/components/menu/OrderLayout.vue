<template>
  <div class="mm-app" :dir="direction">
    <header v-if="showChrome" class="mm-top-chrome">
      <slot name="chrome">
        <div v-if="brandLogo" class="mm-brand-logo">
          <img :src="brandLogo" :alt="brandTitle" loading="lazy" decoding="async">
        </div>
        <span v-else class="mm-brand">{{ brandTitle }}</span>
        <div class="mm-top-chrome__actions">
          <slot name="header-actions" />
          <ThemeToggle :is-dark="isDark" @toggle-theme="$emit('toggle-theme', $event)" />
        </div>
      </slot>
    </header>

    <div v-if="showSteps" class="mm-steps" aria-hidden="true">
      <span
        v-for="(dot, index) in stepCount"
        :key="index"
        class="mm-steps__dot"
        :class="{
          'is-active': stepIndex === index,
          'is-done': stepIndex > index,
        }"
      />
    </div>

    <OrderLoadingSkeleton v-if="loading" />

    <div v-else-if="error" class="mm-error-state">
      <EmptyState
        variant="search"
        title="خطا در بارگذاری"
        :description="error"
        action-label="تلاش مجدد"
        @action="$emit('retry')"
      />
    </div>

    <div v-else id="content" :class="{ 'has-cart': hasCart }">
      <slot />
    </div>
  </div>
</template>

<script setup>
import OrderLoadingSkeleton from './OrderLoadingSkeleton.vue';
import ThemeToggle from './ThemeToggle.vue';
import EmptyState from './EmptyState.vue';

defineProps({
  direction: { type: String, default: 'rtl' },
  brandTitle: { type: String, default: ' ' },
  brandLogo: { type: String, default: '' },
  showChrome: { type: Boolean, default: true },
  showSteps: { type: Boolean, default: true },
  stepIndex: { type: Number, default: 0 },
  stepCount: { type: Number, default: 3 },
  loading: { type: Boolean, default: false },
  error: { type: String, default: null },
  isDark: { type: Boolean, default: false },
  hasCart: { type: Boolean, default: false },
});

defineEmits(['toggle-theme', 'retry']);
</script>

<style scoped>
.mm-top-chrome__actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.mm-brand-logo {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 10px;
  overflow: hidden;
  flex-shrink: 0;
  border: 1px solid var(--mm-border);
  box-shadow: var(--mm-shadow);
}
.mm-brand-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}
.mm-error-state {
  padding: 2rem 1rem;
  max-width: var(--mm-max-w);
  margin: 0 auto;
}
</style>
