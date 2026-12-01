<template>
  <div class="qh-logo-video" :class="{ 'is-ready': ready, 'is-frozen': frozen, 'is-keyed': keyed }">
    <video
      ref="videoEl"
      class="qh-logo-video__el"
      :src="keyed ? keyedSrc : undefined"
      muted
      playsinline
      webkit-playsinline
      preload="auto"
      :autoplay="autoplay"
      @loadedmetadata="onLoadedMetadata"
      @loadeddata="onLoadedData"
      @canplay="onCanPlay"
      @play="onPlay"
      @timeupdate="onTimeUpdate"
      @ended="onEnded"
      @error="onError"
    >
      <template v-if="!keyed">
        <source v-if="webm" :src="webm" type="video/webm">
        <source v-if="mp4" :src="mp4" type="video/mp4">
      </template>
    </video>
    <canvas
      v-if="keyed"
      ref="canvasEl"
      class="qh-logo-video__canvas"
      aria-hidden="true"
    />
    <img
      v-show="frozen && freezeUrl"
      class="qh-logo-video__freeze"
      :class="{ 'is-shown': frozen }"
      :src="freezeUrl || undefined"
      alt=""
      decoding="async"
    >
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
  webm: { type: String, default: '' },
  mp4: { type: String, default: '' },
  freezeUrl: { type: String, default: '' },
  autoplay: { type: Boolean, default: true },
});

const emit = defineEmits(['ready', 'play', 'timeupdate', 'duration', 'complete', 'error']);

const videoEl = ref(null);
const canvasEl = ref(null);
const ready = ref(false);
const frozen = ref(false);
const knownDuration = ref(0);
let playAttempted = false;
let playSucceeded = false;
let retryTimer = null;
let usedFallback = false;
let frameHandle = 0;
let matteSynced = false;

/**
 * iOS / Safari / any Apple WebKit mobile cannot play VP9 alpha. They show the
 * opaque plate baked into the MP4 (often color-lifted vs CSS). Key that plate
 * out on a 2D canvas so the welcome background shows through.
 *
 * Do NOT use WebGL for keying on these UAs — Safari frequently ignores
 * destination alpha and leaves the green plate as an opaque rectangle.
 */
const needsMatteKey = () => {
  if (typeof navigator === 'undefined') return false;
  const ua = navigator.userAgent || '';
  if (/iPad|iPhone|iPod/i.test(ua)) return true;
  if (typeof navigator.platform === 'string'
    && navigator.platform === 'MacIntel'
    && navigator.maxTouchPoints > 1) {
    return true;
  }
  if (/CriOS|FxiOS|EdgiOS/i.test(ua)) return true;
  if (/AppleWebKit/i.test(ua) && /Mobile/i.test(ua) && !/Android/i.test(ua)) return true;
  const safari = /Safari/i.test(ua) && !/Chrome|Chromium|CriOS|EdgiOS|FxiOS|Android/i.test(ua);
  return safari;
};

const keyed = needsMatteKey() && Boolean(props.mp4 || props.webm);
const keyedSrc = props.mp4 || props.webm || '';

const rgbToHex = (r, g, b) => {
  const h = (n) => Math.max(0, Math.min(255, Math.round(n))).toString(16).padStart(2, '0');
  return `#${h(r)}${h(g)}${h(b)}`;
};

/** Sync welcome CSS to the plate Safari actually paints (Rec.709 lift etc.). */
const syncWelcomeMatteFromVideo = (video) => {
  if (matteSynced || !video || video.readyState < 2) return;
  try {
    const probe = document.createElement('canvas');
    probe.width = 16;
    probe.height = 16;
    const ctx = probe.getContext('2d', { willReadFrequently: true, alpha: false });
    if (!ctx) return;
    ctx.drawImage(video, 0, 0, 16, 16);
    const pts = [[1, 1], [14, 1], [1, 14], [14, 14], [8, 1], [1, 8]];
    let rSum = 0;
    let gSum = 0;
    let bSum = 0;
    let n = 0;
    for (const [x, y] of pts) {
      const p = ctx.getImageData(x, y, 1, 1).data;
      const r = p[0];
      const g = p[1];
      const b = p[2];
      // Only accept green-dominant dark plate samples
      if (g > r + 4 && g >= b - 4 && g < 140) {
        rSum += r;
        gSum += g;
        bSum += b;
        n += 1;
      }
    }
    if (!n) return;
    const hex = rgbToHex(rSum / n, gSum / n, bSum / n);
    matteSynced = true;
    document.documentElement.style.setProperty('--qh-bg', hex);
    document.documentElement.style.setProperty('--qh-matte', hex);
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', hex);
  } catch {
    /* ignore probe failures */
  }
};

/** Prefer WebM (VP9 alpha); opaque MP4 is only the non-alpha fallback. */
const primarySrc = computed(() => (keyed ? keyedSrc : (props.webm || props.mp4 || '')));
const fallbackSrc = computed(() => {
  if (props.webm && props.mp4 && primarySrc.value === props.webm) return props.mp4;
  if (props.mp4 && props.webm && primarySrc.value === props.mp4) return props.webm;
  return '';
});

const clearRetry = () => {
  if (retryTimer != null) {
    clearTimeout(retryTimer);
    retryTimer = null;
  }
};

const readDuration = (video) => {
  const d = video?.duration;
  if (Number.isFinite(d) && d > 0) {
    knownDuration.value = d;
    return d;
  }
  return knownDuration.value || 0;
};

const emitDuration = (video) => {
  const d = readDuration(video);
  if (d > 0) {
    emit('duration', { duration: d });
  }
  return d;
};

const stopKeyLoop = () => {
  const video = videoEl.value;
  if (frameHandle && video && typeof video.cancelVideoFrameCallback === 'function') {
    try { video.cancelVideoFrameCallback(frameHandle); } catch { /* ignore */ }
  } else if (frameHandle) {
    cancelAnimationFrame(frameHandle);
  }
  frameHandle = 0;
};

const containBox = (boxW, boxH, srcW, srcH) => {
  const sw = srcW || boxW;
  const sh = srcH || boxH;
  const scale = Math.min(boxW / sw, boxH / sh);
  const w = sw * scale;
  const h = sh * scale;
  return {
    x: (boxW - w) / 2,
    y: (boxH - h) / 2,
    w,
    h,
  };
};

const keyPixels = (imageData) => {
  const d = imageData.data;
  for (let i = 0; i < d.length; i += 4) {
    const r = d[i];
    const g = d[i + 1];
    const b = d[i + 2];
    const lum = r * 0.2126 + g * 0.7152 + b * 0.0722;
    // Plate is green-dominant (file #102A1E, Safari often lifts to ~#1e513b).
    // Logo strokes are cream / near-white — keep those only.
    const greenPlate = g > r + 4 && g >= b - 6 && g < 160 && lum < 150;
    let alpha = 0;
    if (!greenPlate && lum >= 168) alpha = 1;
    else if (!greenPlate && lum > 118) alpha = (lum - 118) / 50;
    d[i + 3] = Math.round(alpha * 255);
  }
};

const releaseVideoLayer = (video) => {
  if (!video) return;
  try {
    video.pause();
    video.removeAttribute('src');
    video.load();
  } catch {
    /* ignore */
  }
};

const drawKeyedFrame = () => {
  const video = videoEl.value;
  const canvas = canvasEl.value;
  if (!keyed || !video || !canvas || video.readyState < 2) return;

  syncWelcomeMatteFromVideo(video);

  const rect = canvas.getBoundingClientRect();
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  const width = Math.max(2, Math.round((rect.width || 520) * dpr));
  const height = Math.max(2, Math.round((rect.height || 293) * dpr));
  if (canvas.width !== width || canvas.height !== height) {
    canvas.width = width;
    canvas.height = height;
  }

  const box = containBox(width, height, video.videoWidth, video.videoHeight);
  box.x = Math.round(box.x);
  box.y = Math.round(box.y);
  box.w = Math.max(1, Math.round(box.w));
  box.h = Math.max(1, Math.round(box.h));

  // Always 2D canvas keying on Safari/iOS (WebGL alpha is unreliable there).
  const ctx = canvas.getContext('2d', { willReadFrequently: true, alpha: true });
  if (!ctx) return;
  ctx.clearRect(0, 0, width, height);
  ctx.drawImage(video, box.x, box.y, box.w, box.h);
  const frame = ctx.getImageData(box.x, box.y, box.w, box.h);
  keyPixels(frame);
  ctx.putImageData(frame, box.x, box.y);
};

const scheduleKeyLoop = () => {
  if (!keyed || frozen.value) return;
  const video = videoEl.value;
  if (!video || video.paused || video.ended) return;
  const tick = () => {
    drawKeyedFrame();
    const current = videoEl.value;
    if (!current || current.paused || current.ended || frozen.value) return;
    if (typeof current.requestVideoFrameCallback === 'function') {
      frameHandle = current.requestVideoFrameCallback(tick);
    } else {
      frameHandle = requestAnimationFrame(tick);
    }
  };
  stopKeyLoop();
  tick();
};

const armMediaFlags = (video) => {
  video.muted = true;
  video.defaultMuted = true;
  video.playsInline = true;
  video.setAttribute('muted', '');
  video.setAttribute('playsinline', '');
  video.setAttribute('webkit-playsinline', '');
};

const seekToStart = (video) => new Promise((resolve) => {
  if (!Number.isFinite(video.currentTime) || video.currentTime <= 0.02) {
    resolve();
    return;
  }
  let done = false;
  const finish = () => {
    if (done) return;
    done = true;
    video.removeEventListener('seeked', finish);
    clearTimeout(safety);
    resolve();
  };
  const safety = setTimeout(finish, 400);
  video.addEventListener('seeked', finish);
  try {
    video.currentTime = 0;
  } catch {
    finish();
  }
});

const tryPlay = async () => {
  const video = videoEl.value;
  if (!video || !props.autoplay || frozen.value || playAttempted) return;
  if (!primarySrc.value) {
    onError();
    return;
  }
  playAttempted = true;
  armMediaFlags(video);
  try {
    await seekToStart(video);
    const playPromise = video.play();
    if (playPromise && typeof playPromise.then === 'function') {
      await playPromise;
    }
    playSucceeded = true;
    clearRetry();
    scheduleKeyLoop();
  } catch {
    playAttempted = false;
    clearRetry();
    retryTimer = window.setTimeout(() => {
      if (!frozen.value && props.autoplay && !playSucceeded) {
        tryPlay();
      }
    }, 280);
  }
};

const freezeOnLastFrame = () => {
  const video = videoEl.value;
  if (!video) {
    frozen.value = true;
    return;
  }
  try {
    video.pause();
  } catch {
    /* ignore */
  }
  // On keyed Safari, paint the current end frame onto the canvas and keep it.
  // Swapping to the freeze PNG caused a visible size jump vs the motion frames.
  if (keyed) {
    drawKeyedFrame();
    frozen.value = true;
    stopKeyLoop();
    releaseVideoLayer(video);
    return;
  }
  try {
    if (Number.isFinite(video.duration) && video.duration > 0) {
      video.currentTime = Math.max(0, video.duration - 0.05);
    }
  } catch {
    /* ignore */
  }
  frozen.value = true;
  stopKeyLoop();
};

const onLoadedMetadata = () => {
  emitDuration(videoEl.value);
};

const onLoadedData = () => {
  ready.value = true;
  const duration = emitDuration(videoEl.value);
  emit('ready', { duration });
  drawKeyedFrame();
  if (props.autoplay) tryPlay();
};

const onCanPlay = () => {
  emitDuration(videoEl.value);
  if (props.autoplay && !frozen.value && !playSucceeded) tryPlay();
};

const onPlay = () => {
  const video = videoEl.value;
  const duration = emitDuration(video);
  emit('play', {
    duration,
    currentTime: video?.currentTime || 0,
  });
  scheduleKeyLoop();
};

const onTimeUpdate = () => {
  const video = videoEl.value;
  if (!video || frozen.value) return;
  const duration = readDuration(video);
  emit('timeupdate', {
    currentTime: video.currentTime || 0,
    duration,
  });
};

const onEnded = () => {
  // Spurious ended before real playback (seek/play race on cached media)
  if (!playSucceeded && (videoEl.value?.currentTime || 0) < 0.25) {
    playAttempted = false;
    tryPlay();
    return;
  }
  freezeOnLastFrame();
  emit('complete', { duration: knownDuration.value || readDuration(videoEl.value) });
};

const onError = () => {
  const video = videoEl.value;
  if (!usedFallback && fallbackSrc.value && video) {
    usedFallback = true;
    playAttempted = false;
    playSucceeded = false;
    video.src = fallbackSrc.value;
    video.load();
    return;
  }
  frozen.value = true;
  emit('error');
  emit('complete', { duration: knownDuration.value || 0 });
};

watch(
  () => [props.webm, props.mp4],
  () => {
    playAttempted = false;
    playSucceeded = false;
    usedFallback = false;
    frozen.value = false;
    ready.value = false;
    knownDuration.value = 0;
    const video = videoEl.value;
    if (video) {
      video.load();
    }
  },
);

watch(
  () => props.autoplay,
  (enabled) => {
    if (enabled && !frozen.value && !playSucceeded) {
      playAttempted = false;
      tryPlay();
    }
  },
);

onMounted(() => {
  const video = videoEl.value;
  if (!video) return;
  armMediaFlags(video);
  if (keyed && keyedSrc) {
    video.src = keyedSrc;
  }
  if (video.readyState >= 1) {
    emitDuration(video);
  }
  if (video.readyState >= 2) {
    onLoadedData();
  }
});

onUnmounted(() => {
  clearRetry();
  stopKeyLoop();
  const video = videoEl.value;
  if (video) {
    video.pause();
    video.removeAttribute('src');
    video.load();
  }
});

defineExpose({
  freeze: freezeOnLastFrame,
  getDuration: () => knownDuration.value || readDuration(videoEl.value),
  replay: () => {
    playAttempted = false;
    playSucceeded = false;
    frozen.value = false;
    tryPlay();
  },
});
</script>
