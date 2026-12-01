<template>
  <div class="hm-logo-video" :class="{ 'is-ready': ready, 'is-frozen': frozen }">
    <video
      ref="videoEl"
      class="hm-logo-video__el"
      :src="src"
      muted
      playsinline
      webkit-playsinline
      preload="auto"
      @loadeddata="onLoadedData"
      @canplaythrough="onCanPlay"
      @ended="onEnded"
      @error="onError"
    />
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
  src: { type: String, required: true },
  autoplay: { type: Boolean, default: true },
});

const emit = defineEmits(['ready', 'complete', 'error']);

const videoEl = ref(null);
const ready = ref(false);
const frozen = ref(false);
let playAttempted = false;

const tryPlay = async () => {
  const video = videoEl.value;
  if (!video || playAttempted || frozen.value) return;
  playAttempted = true;
  try {
    await video.play();
  } catch {
    playAttempted = false;
  }
};

const onLoadedData = () => {
  ready.value = true;
  emit('ready');
  if (props.autoplay) tryPlay();
};

const onCanPlay = () => {
  if (props.autoplay && !frozen.value) tryPlay();
};

const onEnded = () => {
  const video = videoEl.value;
  if (video) {
    video.pause();
    frozen.value = true;
  }
  emit('complete');
};

const onError = () => {
  emit('error');
};

onMounted(() => {
  const video = videoEl.value;
  if (video?.readyState >= 2) {
    onLoadedData();
  }
});

onUnmounted(() => {
  const video = videoEl.value;
  if (video) {
    video.pause();
    video.removeAttribute('src');
    video.load();
  }
});
</script>
