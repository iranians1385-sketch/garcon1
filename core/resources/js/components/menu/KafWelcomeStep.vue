<template>
  <section class="kaf-welcome">
    <div v-if="!ready" class="kaf-welcome__loader">
      <div class="kaf-welcome__loader-ring" aria-hidden="true" />
      <p class="kaf-welcome__loader-text">در حال آماده‌سازی…</p>
      <div
        class="kaf-welcome__loader-bar"
        role="progressbar"
        :aria-valuenow="progressPercent"
        aria-valuemin="0"
        aria-valuemax="100"
      >
        <span class="kaf-welcome__loader-bar-fill" :style="{ width: `${progressPercent}%` }" />
      </div>
      <p v-if="error" class="kaf-welcome__loader-error">{{ error }}</p>
    </div>

    <template v-else>
      <div class="kaf-welcome__stage">
        <KafHeroLoop :images="images" :current-frame="currentFrame" />
      </div>

      <button
        type="button"
        class="kaf-welcome__theme-btn mm-icon-btn"
        aria-label="تغییر تم"
        @click="$emit('toggle-theme')"
      >
        <Sun v-if="isDark" size="18" aria-hidden="true" />
        <Moon v-else size="18" aria-hidden="true" />
      </button>
    </template>
  </section>
</template>

<script setup>
import { computed, onMounted, watch } from 'vue';
import { Sun, Moon } from '@lucide/vue';
import KafHeroLoop from './KafHeroLoop.vue';

const props = defineProps({
  isDark: { type: Boolean, default: false },
  ready: { type: Boolean, default: false },
  images: { type: Array, default: () => [] },
  currentFrame: { type: Number, default: 0 },
  progress: { type: Number, default: 0 },
  error: { type: String, default: null },
});

const emit = defineEmits(['toggle-theme', 'visible']);

const progressPercent = computed(() => Math.round(props.progress * 100));

const notifyVisible = () => {
  if (props.ready) {
    emit('visible');
  }
};

onMounted(() => {
  notifyVisible();
});

watch(() => props.ready, (ready) => {
  if (ready) {
    emit('visible');
  }
});
</script>
