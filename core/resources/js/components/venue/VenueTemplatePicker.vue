<template>
  <div class="template-grid">
    <button
      v-for="item in templates"
      :key="item.folder"
      type="button"
      class="template-card"
      :class="{ 'is-selected': modelValue === item.folder }"
      @click="$emit('update:modelValue', item.folder)"
    >
      <div class="template-preview">
        <div
          v-if="item.image && isLoading(item.folder)"
          class="template-loading"
          aria-hidden="true"
        >
          <span class="template-spinner" />
        </div>
        <img
          v-if="item.image && !isBroken(item.folder)"
          :ref="(el) => bindImage(el, item.folder)"
          :src="item.image"
          :alt="item.name"
          loading="lazy"
          :class="{ 'is-ready': isReady(item.folder) }"
          @load="onImageLoad(item.folder)"
          @error="onImageError(item.folder)"
        />
        <div v-if="!item.image || isBroken(item.folder)" class="template-fallback">
          <i class="bx bx-layout"></i>
        </div>
      </div>
      <span class="template-name">{{ item.name }}</span>
      <span v-if="modelValue === item.folder" class="template-badge">
        <i class="bx bx-check"></i>
      </span>
    </button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue';

const props = defineProps({
  modelValue: { type: String, default: '' },
  templates: { type: Array, default: () => [] },
});

defineEmits(['update:modelValue']);

const imageState = reactive({});

const ensureState = (folder) => {
  if (!imageState[folder]) {
    imageState[folder] = { loading: true, broken: false, ready: false };
  }
  return imageState[folder];
};

const isLoading = (folder) => {
  const state = ensureState(folder);
  return state.loading && !state.broken && !state.ready;
};

const isBroken = (folder) => ensureState(folder).broken;
const isReady = (folder) => ensureState(folder).ready;

const onImageLoad = (folder) => {
  const state = ensureState(folder);
  state.loading = false;
  state.broken = false;
  state.ready = true;
};

const onImageError = (folder) => {
  const state = ensureState(folder);
  state.loading = false;
  state.broken = true;
  state.ready = false;
};

const bindImage = (el, folder) => {
  if (!el || !(el instanceof HTMLImageElement)) return;
  if (el.complete) {
    if (el.naturalWidth > 0) onImageLoad(folder);
    else onImageError(folder);
  }
};

watch(
  () => props.templates,
  (list) => {
    (list || []).forEach((item) => {
      if (!item?.folder) return;
      const state = ensureState(item.folder);
      if (item.image) {
        state.loading = true;
        state.broken = false;
        state.ready = false;
      } else {
        state.loading = false;
        state.broken = false;
        state.ready = false;
      }
    });
  },
  { immediate: true, deep: true }
);
</script>

<style scoped>
.template-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 0.75rem;
}

.template-card {
  position: relative;
  display: grid;
  gap: 0.5rem;
  padding: 0.55rem;
  border: 2px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  cursor: pointer;
  text-align: center;
  transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.15s ease;
}

.template-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}

.template-card.is-selected {
  border-color: #e83d64;
  box-shadow: 0 10px 28px rgba(201, 31, 71, 0.15);
}

.template-preview {
  position: relative;
  aspect-ratio: 3 / 4;
  border-radius: 10px;
  overflow: hidden;
  background: var(--nav-hover, #f1f5f9);
}

.template-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: 0;
  transition: opacity 0.2s ease;
}

.template-preview img.is-ready {
  opacity: 1;
}

.template-loading {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  background: var(--nav-hover, #f1f5f9);
  z-index: 1;
}

.template-spinner {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  border: 2px solid #cbd5e1;
  border-top-color: #e83d64;
  animation: template-spin 0.7s linear infinite;
}

.template-fallback {
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
  color: #94a3b8;
  font-size: 2rem;
}

.template-name {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--text-main, #0f172a);
  line-height: 1.4;
}

.template-badge {
  position: absolute;
  top: 0.45rem;
  left: 0.45rem;
  width: 24px;
  height: 24px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: #e83d64;
  color: #fff;
  font-size: 0.9rem;
}

@keyframes template-spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
