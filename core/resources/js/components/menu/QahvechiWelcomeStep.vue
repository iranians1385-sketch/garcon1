<template>
  <section class="qh-welcome" :class="phaseClass" aria-live="polite">

    <div v-if="phase === 'loading'" class="qh-welcome__skeleton" aria-busy="true" aria-label="Loading">
      <div class="qh-welcome-skeleton" dir="rtl">
        <div class="qh-welcome-skeleton__stage" aria-hidden="true">
          <div class="qh-welcome-skeleton__logo qh-skel" />
        </div>
        <div class="qh-welcome-skeleton__copy" aria-hidden="true">
          <div class="qh-welcome-skeleton__line qh-skel" />
          <div class="qh-welcome-skeleton__line qh-welcome-skeleton__line--sub qh-skel" />
        </div>
        <div class="qh-welcome-skeleton__cta qh-skel" aria-hidden="true" />
      </div>
    </div>

    <div class="qh-welcome__stage" :class="{ 'is-visible': phase !== 'loading' }">
      <QahvechiLogoVideo
        v-if="phase !== 'loading'"
        ref="logoVideo"
        :webm="welcome.motionWebm"
        :mp4="welcome.motionMp4"
        :freeze-url="welcome.freezeUrl"
        :autoplay="phase === 'playing' || phase === 'cta'"
        @ready="onVideoReady"
        @duration="onVideoDuration"
        @play="onVideoPlay"
        @timeupdate="onVideoTimeUpdate"
        @complete="onVideoComplete"
        @error="onVideoError"
      />
    </div>

    <div
      class="qh-welcome__copy"
      :class="{ 'is-visible': showCopy, 'is-typing': typingActive }"
      dir="rtl"
    >
      <p class="qh-welcome__line qh-welcome__line--1">
        <span>{{ typedLine1 }}</span><span
          v-if="showCursor && typingLine === 1"
          class="qh-welcome__cursor"
          aria-hidden="true"
        />
      </p>
      <p class="qh-welcome__line qh-welcome__line--2">
        <span>{{ typedLine2 }}</span><span
          v-if="showCursor && typingLine === 2"
          class="qh-welcome__cursor"
          aria-hidden="true"
        />
      </p>
    </div>

    <div class="qh-welcome__cta-wrap" :class="{ 'is-visible': showCta }">
      <button type="button" class="qh-welcome__cta" @click="$emit('start')">
        {{ welcome.cta }}
      </button>
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import QahvechiLogoVideo from './QahvechiLogoVideo.vue';

const props = defineProps({
  menuReady: { type: Boolean, default: false },
  menuError: { type: String, default: null },
});

defineEmits(['start']);

const welcome = {
  motionWebm: window.__QAHVECHI_WELCOME__?.motionWebm || '',
  motionMp4: window.__QAHVECHI_WELCOME__?.motionMp4 || '',
  freezeUrl: window.__QAHVECHI_WELCOME__?.freezeUrl || '',
  line1: window.__QAHVECHI_WELCOME__?.line1 || 'هر آنچه داریم',
  line2: window.__QAHVECHI_WELCOME__?.line2 || 'از کمک کردن، کمک گرفتن است.',
  cta: window.__QAHVECHI_WELCOME__?.cta || 'شروع سفارش',
};

/** loading → playing (typewriter synced) → frozen → cta */
const phase = ref('loading');
const logoVideo = ref(null);
const typedLine1 = ref('');
const typedLine2 = ref('');
const typingActive = ref(false);
const typingLine = ref(0);
/** Typewriter completes in ~1.5s; CTA follows. Logo keeps its own timeline. */
const TYPEWRITER_DURATION_SEC = 1.5;
const videoDuration = ref(0);
let ctaTimer = null;
let safetyTimer = null;
let typingStarted = false;
let copyComplete = false;
let typeStartMs = 0;
let typeRaf = null;

const line1Chars = Array.from(welcome.line1);
const line2Chars = Array.from(welcome.line2);
/** Brief beat between lines, scaled to copy length (~8%). */
const PAUSE_UNITS = Math.max(2, Math.round((line1Chars.length + line2Chars.length) * 0.08));
const TOTAL_UNITS = line1Chars.length + PAUSE_UNITS + line2Chars.length;

const phaseClass = computed(() => `qh-welcome--${phase.value}`);
const showCopy = computed(() => (
  phase.value === 'playing'
  || phase.value === 'frozen'
  || phase.value === 'cta'
));
const showCta = computed(() => phase.value === 'cta');
const showCursor = computed(() => typingActive.value && !prefersReducedMotion());

const prefersReducedMotion = () => (
  typeof window !== 'undefined'
  && window.matchMedia('(prefers-reduced-motion: reduce)').matches
);

const revealFullCopy = () => {
  typedLine1.value = welcome.line1;
  typedLine2.value = welcome.line2;
  typingActive.value = false;
  typingLine.value = 0;
  copyComplete = true;
};

/**
 * Progress-driven typewriter: unit index maps 0→1 progress across both lines
 * with a short pause so typing finishes when the motion logo ends.
 */
const applyTypeProgress = (progress) => {
  const p = Math.max(0, Math.min(1, progress));
  const units = p >= 1 ? TOTAL_UNITS : Math.floor(p * TOTAL_UNITS);

  if (units <= line1Chars.length) {
    typedLine1.value = line1Chars.slice(0, units).join('');
    typedLine2.value = '';
    typingLine.value = units < line1Chars.length ? 1 : 1;
    typingActive.value = units < TOTAL_UNITS;
  } else if (units <= line1Chars.length + PAUSE_UNITS) {
    typedLine1.value = welcome.line1;
    typedLine2.value = '';
    typingLine.value = 0;
    typingActive.value = true;
  } else {
    const n = units - line1Chars.length - PAUSE_UNITS;
    typedLine1.value = welcome.line1;
    typedLine2.value = line2Chars.slice(0, Math.min(line2Chars.length, n)).join('');
    typingLine.value = n < line2Chars.length ? 2 : 0;
    typingActive.value = n < line2Chars.length;
  }

  if (units >= TOTAL_UNITS) {
    revealFullCopy();
  }
};

const clearTypeRaf = () => {
  if (typeRaf != null) {
    cancelAnimationFrame(typeRaf);
    typeRaf = null;
  }
};

const tickTypewriter = () => {
  if (!typingStarted || copyComplete || prefersReducedMotion()) {
    clearTypeRaf();
    return;
  }
  const elapsed = (performance.now() - typeStartMs) / 1000;
  const progress = Math.min(1, elapsed / TYPEWRITER_DURATION_SEC);
  applyTypeProgress(progress);
  if (progress >= 1) {
    clearTypeRaf();
    finishCopyThenCta();
    return;
  }
  typeRaf = requestAnimationFrame(tickTypewriter);
};

const startTypewriter = (durationSec) => {
  if (typingStarted || prefersReducedMotion()) return;
  typingStarted = true;
  copyComplete = false;
  typingActive.value = true;
  typingLine.value = 1;
  typedLine1.value = '';
  typedLine2.value = '';
  if (Number.isFinite(durationSec) && durationSec > 0) {
    videoDuration.value = durationSec;
  }
  typeStartMs = performance.now();
  clearTypeRaf();
  applyTypeProgress(0);
  typeRaf = requestAnimationFrame(tickTypewriter);
};

/** Show CTA after copy; do not freeze logo - video ends/freezes on its own. */
const finishCopyThenCta = () => {
  revealFullCopy();
  if (phase.value === 'cta') return;
  clearTimeout(ctaTimer);
  ctaTimer = window.setTimeout(() => {
    phase.value = 'cta';
  }, 60);
};

const tryStartPlayback = () => {
  if (!props.menuReady || phase.value !== 'loading') return;
  if (props.menuError) {
    revealFullCopy();
    phase.value = 'cta';
    return;
  }
  if (prefersReducedMotion()) {
    revealFullCopy();
    phase.value = 'cta';
    return;
  }
  phase.value = 'playing';
  clearTimeout(safetyTimer);
  safetyTimer = window.setTimeout(() => {
    if (phase.value === 'playing') {
      onVideoComplete();
    }
  }, 7000);
};

const onVideoReady = (payload = {}) => {
  const d = payload?.duration;
  if (Number.isFinite(d) && d > 0) {
    videoDuration.value = d;
  }
};

const onVideoDuration = (payload = {}) => {
  const d = payload?.duration;
  if (Number.isFinite(d) && d > 0) {
    videoDuration.value = d;
  }
};

const onVideoPlay = (payload = {}) => {
  const d = payload?.duration || videoDuration.value || logoVideo.value?.getDuration?.() || 0;
  if (Number.isFinite(d) && d > 0) {
    videoDuration.value = d;
  }
  startTypewriter(TYPEWRITER_DURATION_SEC);
};

const onVideoTimeUpdate = () => {
  // Typewriter is clock-driven (~1.5s); video timeline is independent.
};

const onVideoComplete = () => {
  clearTimeout(safetyTimer);
  // Logo finished on its own - only force CTA if typing never completed.
  if (phase.value === 'playing' || phase.value === 'frozen') {
    if (!copyComplete) {
      clearTypeRaf();
      applyTypeProgress(1);
      finishCopyThenCta();
    }
  }
};

const onVideoError = () => {
  clearTimeout(safetyTimer);
  clearTypeRaf();
  applyTypeProgress(1);
  finishCopyThenCta();
};

watch(() => props.menuReady, () => {
  tryStartPlayback();
});

watch(() => props.menuError, (err) => {
  if (err && phase.value === 'loading') {
    revealFullCopy();
    phase.value = 'cta';
  }
});

onMounted(() => {
  tryStartPlayback();
});

onUnmounted(() => {
  clearTimeout(ctaTimer);
  clearTimeout(safetyTimer);
  clearTypeRaf();
});
</script>
