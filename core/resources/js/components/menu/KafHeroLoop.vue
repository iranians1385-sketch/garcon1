<template>
  <div class="kaf-hero-loop" aria-hidden="true">
    <canvas ref="canvasRef" class="kaf-hero-loop__canvas" />
  </div>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  images: { type: Array, default: () => [] },
  currentFrame: { type: Number, default: 0 },
});

const canvasRef = ref(null);
let resizeObserver = null;
let layoutWidth = 0;
let layoutHeight = 0;

const resetLayout = () => {
  layoutWidth = 0;
  layoutHeight = 0;
};

const drawFrame = (index) => {
  const canvas = canvasRef.value;
  const img = props.images[index];
  if (!canvas || !img?.complete || !img.naturalWidth) return;

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const width = canvas.clientWidth;
  const height = canvas.clientHeight;
  if (width <= 0 || height <= 0) return;

  const dpr = Math.min(window.devicePixelRatio || 1, 3);
  if (layoutWidth !== width || layoutHeight !== height) {
    layoutWidth = width;
    layoutHeight = height;
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  ctx.clearRect(0, 0, width, height);

  const scale = Math.max(width / img.naturalWidth, height / img.naturalHeight);
  const drawW = img.naturalWidth * scale;
  const drawH = img.naturalHeight * scale;
  const x = (width - drawW) / 2;
  const y = (height - drawH) / 2;

  ctx.imageSmoothingEnabled = scale < 1;
  ctx.imageSmoothingQuality = 'high';
  ctx.drawImage(img, x, y, drawW, drawH);
};

watch(
  () => props.currentFrame,
  (frame) => drawFrame(frame),
);

watch(
  () => props.images,
  () => {
    resetLayout();
    drawFrame(props.currentFrame);
  },
);

onMounted(() => {
  drawFrame(props.currentFrame);

  const observeTarget = canvasRef.value?.parentElement || canvasRef.value;
  if (typeof ResizeObserver !== 'undefined' && observeTarget) {
    resizeObserver = new ResizeObserver(() => {
      resetLayout();
      drawFrame(props.currentFrame);
    });
    resizeObserver.observe(observeTarget);
  }
});

onUnmounted(() => {
  resizeObserver?.disconnect();
});
</script>
