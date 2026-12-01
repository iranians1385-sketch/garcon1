<template>
  <div
    v-if="src && !failed"
    class="mm-menu-img"
    :class="[
      variantClass,
      {
        'is-ready': loaded,
        'is-loading': !loaded,
      },
    ]"
  >
    <img
      ref="imgRef"
      :src="src"
      :alt="alt"
      :loading="loading"
      decoding="async"
      class="mm-menu-img__img"
      :class="[imgClass, { 'is-ready': loaded }]"
      @load="onLoad"
      @error="onError"
    >
    <span
      v-show="!loaded"
      class="mm-menu-img__skeleton mm-skeleton"
      aria-hidden="true"
    />
    
  </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps({
  src: { type: String, default: '' },
  alt: { type: String, default: '' },
  imgClass: { type: String, default: '' },
  loading: { type: String, default: 'lazy' },
  /** card | rail | row | hero */
  variant: { type: String, default: 'card' },
});

const emit = defineEmits(['load', 'error']);

const imgRef = ref(null);
const loaded = ref(false);
const failed = ref(false);

const variantClass = computed(() => {
  const key = String(props.variant || 'card');
  return `mm-menu-img--${key}`;
});

const markLoaded = () => {
  if (failed.value) return;
  loaded.value = true;
  emit('load');
};

const onLoad = () => markLoaded();

const onError = () => {
  failed.value = true;
  loaded.value = false;
  emit('error');
};

const syncFromElement = async () => {
  await nextTick();
  const el = imgRef.value;
  if (!el || failed.value) return;
  if (el.complete && el.naturalWidth > 0) {
    markLoaded();
  }
};

watch(
  () => props.src,
  () => {
    loaded.value = false;
    failed.value = false;
    syncFromElement();
  },
  { immediate: true },
);
</script>
