<template>
  <section
    class="mm-welcome"
    :class="{ 'mm-welcome--has-cover': Boolean(coverUrl) }"
  >
    <div
      class="mm-welcome__bg mm-welcome-anim-cover"
      :style="coverStyle"
      aria-hidden="true"
    />
    <div class="mm-welcome__overlay" aria-hidden="true" />

    <ThemeToggle
      class="mm-welcome__theme-btn"
      :is-dark="isDark"
      @toggle-theme="$emit('toggle-theme', $event)"
    />

    <div class="mm-welcome__stage">
      <div class="mm-welcome__logo mm-welcome-anim-logo mm-welcome-anim-logo--plain">
        <img
          v-if="logoUrl"
          :src="logoUrl"
          :alt="restaurant.title"
          loading="eager"
          decoding="async"
          @error="onLogoError"
        >
        <span v-else class="mm-welcome__initials">{{ initials }}</span>
      </div>
    </div>

    <header class="mm-welcome__copy mm-welcome-anim-identity">
      <h1 class="mm-welcome__title">{{ restaurant.title }}</h1>
      <p v-if="restaurant.subTitle" class="mm-welcome__subtitle">
        {{ restaurant.subTitle }}
      </p>
    </header>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import ThemeToggle from './ThemeToggle.vue';

const props = defineProps({
  restaurant: { type: Object, required: true },
  labels: { type: Object, default: () => ({}) },
  showcaseCount: { type: Number, default: 0 },
  allowOrder: { type: Boolean, default: false },
  isDark: { type: Boolean, default: false },
  logoUrl: { type: String, default: '' },
});

defineEmits(['toggle-theme']);

const logoBroken = ref(false);

watch(
  () => props.restaurant?.mainImage,
  () => {
    logoBroken.value = false;
  },
);

const isUsableImage = (url) => {
  if (!url || typeof url !== 'string') return false;
  const trimmed = url.trim();
  if (!trimmed) return false;
  // API may return bare directory URLs when image is empty/default
  if (/\/(logo|cover)\/?$/i.test(trimmed)) return false;
  if (/default\.png(?:\?|$)/i.test(trimmed)) return false;
  return true;
};

const logoUrl = computed(() => {
  if (logoBroken.value) return '';
  const url = props.logoUrl || props.restaurant?.mainImage;
  return isUsableImage(url) ? url : '';
});

const coverUrl = computed(() => {
  const url = props.restaurant?.coverImage;
  return isUsableImage(url) ? url : '';
});

const coverStyle = computed(() => {
  if (!coverUrl.value) return undefined;
  return { backgroundImage: `url("${coverUrl.value}")` };
});

const onLogoError = () => {
  logoBroken.value = true;
};

const initials = computed(() => {
  const title = props.restaurant.title || '';
  return title
    .split(/\s+/)
    .slice(0, 2)
    .map((word) => word[0] || '')
    .join('')
    .toUpperCase();
});
</script>
