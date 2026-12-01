<template>
  <button
    ref="buttonRef"
    type="button"
    class="hm-tip-button"
    :class="{
      'is-clicked': clicked,
      'is-launching': launching,
      'is-impact': showImpact,
    }"
    :disabled="busy"
    @click="handleClick"
  >
    <span class="hm-tip-button__shell" aria-hidden="true" />
    <span class="hm-tip-button__impact" aria-hidden="true" />

    <span ref="innerRef" class="hm-tip-button__inner">
      <span ref="coinSeatRef" class="hm-tip-button__coin-seat" aria-hidden="true">
        <span class="hm-tip-button__coin-well" />
        <span class="hm-tip-button__coin-ring" />
        <div ref="wrapperRef" class="hm-item-wrapper" aria-hidden="true">
          <div ref="flipEl" class="hm-flip-item">
            <div class="hm-flip-item__middle" />
            <div class="hm-flip-item__back">
              <Croissant class="hm-flip-item__icon" stroke-width="1.75" />
            </div>
            <div class="hm-flip-item__front">
              <Coffee class="hm-flip-item__icon" stroke-width="1.75" />
            </div>
          </div>
        </div>
      </span>

      <span ref="contentRef" class="hm-tip-button__content">
        <span class="hm-tip-button__text">بریم سفارش بدیم</span>
        <span class="hm-tip-button__hint">ورود به منو</span>
      </span>
    </span>
  </button>
</template>

<script setup>
import { onUnmounted, ref } from 'vue';
import gsap from 'gsap';
import { Coffee, Croissant } from '@lucide/vue';

const emit = defineEmits(['enter']);

const buttonRef = ref(null);
const innerRef = ref(null);
const contentRef = ref(null);
const coinSeatRef = ref(null);
const wrapperRef = ref(null);
const flipEl = ref(null);
const clicked = ref(false);
const launching = ref(false);
const showImpact = ref(false);
const busy = ref(false);

let animCtx = null;

const prefersReducedMotion = () => (
  typeof window !== 'undefined'
  && window.matchMedia('(prefers-reduced-motion: reduce)').matches
);

const applyCoinFlip = (el, angle) => {
  if (!el) return;

  el.style.setProperty('--front-scale-multiplier', String(Math.max(Math.cos(angle), 0)));
  el.style.setProperty('--front-y-multiplier', String(Math.sin(angle)));
  el.style.setProperty('--middle-scale-multiplier', String(Math.abs(Math.cos(angle))));
  el.style.setProperty(
    '--middle-y-multiplier',
    String(Math.cos((angle + Math.PI / 2) % Math.PI)),
  );
  el.style.setProperty('--back-scale-multiplier', String(Math.max(Math.cos(angle - Math.PI), 0)));
  el.style.setProperty('--back-y-multiplier', String(Math.sin(angle - Math.PI)));
  el.style.setProperty(
    '--shine-opacity-multiplier',
    String(Math.max(0, 4 * Math.sin((angle + Math.PI / 2) % Math.PI) - 3.1)),
  );
  el.style.setProperty(
    '--shine-bg-multiplier',
    `${-40 * (Math.cos((angle + Math.PI / 2) % Math.PI) - 0.5)}%`,
  );
};

const runLaunchAnimation = () => {
  const button = buttonRef.value;
  const wrapper = wrapperRef.value;
  const coin = flipEl.value;
  const seat = coinSeatRef.value;
  const content = contentRef.value;

  if (!button || !wrapper || !coin || !seat) {
    emit('enter');
    return;
  }

  const seatRect = seat.getBoundingClientRect();
  const btnRect = button.getBoundingClientRect();

  const startX = seatRect.left + (seatRect.width / 2);
  const startY = seatRect.top + (seatRect.height / 2);
  const landX = btnRect.left + (btnRect.width / 2);
  const landY = btnRect.top + (btnRect.height / 2);
  const riseDistance = Math.min(Math.max(window.innerHeight * 0.18, 110), 190);
  const peakY = startY - riseDistance;

  launching.value = true;

  gsap.set(wrapper, {
    position: 'fixed',
    left: startX,
    top: startY,
    xPercent: -50,
    yPercent: -50,
    scale: 1,
    opacity: 1,
    zIndex: 60,
    pointerEvents: 'none',
  });

  const flip = { angle: 0 };

  animCtx?.revert();
  animCtx = gsap.context(() => {
    const tl = gsap.timeline({
      defaults: { ease: 'power2.out' },
      onComplete: () => {
        window.setTimeout(() => emit('enter'), 220);
      },
    });

    tl.to(content, { autoAlpha: 0, y: 6, duration: 0.22 }, 0);
    tl.to(button.querySelectorAll('.hm-tip-button__coin-well, .hm-tip-button__coin-ring'), {
      autoAlpha: 0,
      duration: 0.18,
    }, 0);

    tl.to(flip, {
      angle: Math.PI * 5,
      duration: 1.45,
      ease: 'none',
      onUpdate: () => applyCoinFlip(coin, flip.angle),
    }, 0);

    tl.to(wrapper, {
      top: peakY,
      scale: 2.35,
      duration: 0.58,
      ease: 'power3.out',
    }, 0.04);

    tl.to(wrapper, {
      left: landX,
      duration: 0.92,
      ease: 'power2.inOut',
    }, 0.34);

    tl.to(wrapper, {
      top: landY,
      scale: 1,
      duration: 0.62,
      ease: 'power3.in',
    }, 0.58);

    tl.to(wrapper, {
      scale: 0.86,
      duration: 0.07,
      ease: 'power2.in',
    }, 1.18);

    tl.add(() => {
      showImpact.value = true;
    }, 1.18);

    tl.to(wrapper, {
      scale: 1.04,
      duration: 0.16,
      ease: 'back.out(2.8)',
    }, 1.25);

    tl.to(wrapper, {
      scale: 1,
      duration: 0.12,
      ease: 'power2.out',
    }, 1.41);

    tl.to(wrapper, {
      autoAlpha: 0,
      duration: 0.2,
      ease: 'power1.in',
    }, 1.48);
  }, button);
};

const handleClick = () => {
  if (busy.value || clicked.value) return;

  if (prefersReducedMotion()) {
    emit('enter');
    return;
  }

  busy.value = true;
  clicked.value = true;

  window.setTimeout(runLaunchAnimation, 80);
};

onUnmounted(() => {
  animCtx?.revert();
});

defineExpose({
  getRootEl: () => buttonRef.value,
});
</script>

<style scoped>
.hm-tip-button {
  --hm-item-size: clamp(1.95rem, 9vw, 2.2rem);
  --hm-item-thickness: calc(var(--hm-item-size) / 11);
  --hm-seat-size: clamp(2.85rem, 13.5vw, 3.45rem);
  --hm-seat-gap: clamp(0.55rem, 2.8vw, 0.72rem);
  --hm-btn-h: clamp(3.65rem, 16vw, 4rem);
  --hm-btn-pad-x: clamp(0.85rem, 3.5vw, 1.1rem);

  position: relative;
  display: block;
  width: 100%;
  max-width: 100%;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 20px;
  background: transparent;
  cursor: pointer;
  outline: none;
  overflow: visible;
  transform-origin: 50% 100%;
  transition: transform 260ms var(--hm-ease-out, cubic-bezier(.22, 1, .36, 1));
  -webkit-tap-highlight-color: transparent;
  isolation: isolate;
  box-sizing: border-box;
}

.hm-tip-button:not(.is-clicked):hover {
  transform: translateY(-2px);
}

.hm-tip-button:not(.is-clicked):active {
  transform: translateY(-1px) scale(0.985);
}

.hm-tip-button.is-clicked {
  pointer-events: none;
}

.hm-tip-button.is-launching .hm-tip-button__shell {
  opacity: 0.92;
}

.hm-tip-button:not(.is-clicked):hover .hm-tip-button__shell {
  box-shadow:
    0 18px 40px rgba(0, 0, 0, 0.28),
    0 6px 16px rgba(16, 42, 30, 0.18),
    inset 0 1px 0 rgba(255, 255, 255, 0.72);
}

.hm-tip-button__impact {
  position: absolute;
  inset-inline-start: 50%;
  inset-block-start: 50%;
  z-index: 0;
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 50%;
  transform: translate(-50%, -50%) scale(0.35);
  opacity: 0;
  pointer-events: none;
  background: radial-gradient(circle, rgba(196, 168, 130, 0.42) 0%, transparent 68%);
}

.hm-tip-button.is-impact .hm-tip-button__impact {
  animation: hm-coin-impact 0.42s var(--hm-ease-out, cubic-bezier(.22, 1, .36, 1)) forwards;
}

@keyframes hm-coin-impact {
  0% {
    opacity: 0.75;
    transform: translate(-50%, -50%) scale(0.35);
  }
  100% {
    opacity: 0;
    transform: translate(-50%, -50%) scale(2.6);
  }
}

/* ── Shell ── */
.hm-tip-button__shell {
  position: absolute;
  inset: 0;
  z-index: 1;
  border-radius: 20px;
  background:
    radial-gradient(circle at 18% 12%, rgba(255, 255, 255, 0.72) 0%, transparent 46%),
    radial-gradient(circle at 86% 88%, rgba(196, 168, 130, 0.28) 0%, transparent 42%),
    linear-gradient(155deg, #f8f4ec 0%, #ebe3d4 52%, #e0d5c4 100%);
  box-shadow:
    0 14px 32px rgba(0, 0, 0, 0.22),
    0 4px 12px rgba(16, 42, 30, 0.12),
    inset 0 1px 0 rgba(255, 255, 255, 0.85),
    inset 0 -2px 4px rgba(123, 90, 78, 0.08);
  transition: opacity 0.25s ease;
}

.hm-tip-button__shell::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  border: 1px solid rgba(255, 255, 255, 0.55);
  box-shadow: inset 0 0 0 1px rgba(123, 90, 78, 0.06);
  pointer-events: none;
}

.hm-tip-button__shell::after {
  content: '';
  position: absolute;
  inset: 1px;
  border-radius: calc(20px - 1px);
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.35) 0%, transparent 46%);
  pointer-events: none;
}

/* ── Layout ── */
.hm-tip-button__inner {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: var(--hm-seat-size) 1fr var(--hm-seat-size);
  align-items: center;
  width: 100%;
  min-height: var(--hm-btn-h);
  padding-inline: var(--hm-seat-gap) var(--hm-btn-pad-x);
  pointer-events: none;
}

.hm-tip-button__coin-seat {
  position: relative;
  grid-column: 1;
  grid-row: 1;
  z-index: 3;
  width: var(--hm-seat-size);
  height: var(--hm-seat-size);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: visible;
}

.hm-tip-button__coin-well {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background:
    radial-gradient(circle at 50% 20%, rgba(255, 255, 255, 0.22) 0%, transparent 54%),
    linear-gradient(180deg, rgba(16, 42, 30, 0.12) 0%, rgba(16, 42, 30, 0.32) 100%);
  box-shadow:
    inset 0 4px 10px rgba(0, 0, 0, 0.28),
    inset 0 -2px 4px rgba(255, 255, 255, 0.1),
    0 0 0 1px rgba(16, 42, 30, 0.12);
}

.hm-tip-button__coin-ring {
  position: absolute;
  inset: 0.42rem;
  border-radius: 50%;
  background:
    radial-gradient(circle at 38% 28%, rgba(255, 255, 255, 0.14) 0%, transparent 48%),
    rgba(16, 42, 30, 0.1);
  box-shadow:
    inset 0 3px 7px rgba(0, 0, 0, 0.28),
    inset 0 -1px 0 rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(16, 42, 30, 0.1);
}

.hm-tip-button__content {
  grid-column: 1 / -1;
  grid-row: 1;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.12rem;
  min-width: 0;
  padding-inline: calc(var(--hm-seat-size) + var(--hm-seat-gap));
  text-align: center;
}

.hm-tip-button__text {
  color: #102a1e;
  font-family: var(--hm-font-bbc, "BBC Reith Qalam", "Vazir", sans-serif);
  font-size: clamp(0.88rem, 3.4vw, 1.06rem);
  font-weight: 400;
  line-height: 1.35;
  letter-spacing: 0.01em;
}

.hm-tip-button__hint {
  color: rgba(16, 42, 30, 0.58);
  font-family: var(--hm-font-ui, "Vazir", system-ui, sans-serif);
  font-size: clamp(0.62rem, 2.6vw, 0.7rem);
  font-weight: 400;
  line-height: 1.3;
  letter-spacing: 0.05em;
  opacity: 0.9;
}

/* ── Coin ── */
.hm-item-wrapper {
  position: absolute;
  inset: 0;
  z-index: 4;
  overflow: visible;
  pointer-events: none;
  will-change: transform, opacity;
}

.hm-flip-item {
  --front-y-multiplier: 0;
  --back-y-multiplier: 0;
  --shine-opacity-multiplier: 0.35;
  --shine-bg-multiplier: 50%;
  --front-scale-multiplier: 1;
  --middle-scale-multiplier: 1;
  --back-scale-multiplier: 0;

  position: absolute;
  top: 50%;
  inset-inline-start: 50%;
  width: var(--hm-item-size);
  height: var(--hm-item-size);
  transform: translate(-50%, -50%);
  filter: drop-shadow(0 2px 5px rgba(16, 42, 30, 0.18));
  will-change: transform;
}

.hm-flip-item__front,
.hm-flip-item__middle,
.hm-flip-item__back,
.hm-flip-item::before,
.hm-flip-item__front::after,
.hm-flip-item__back::after {
  position: absolute;
  inset-inline-start: 0;
  inset-block-start: 0;
  z-index: 3;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  box-sizing: border-box;
}

.hm-flip-item__front,
.hm-flip-item__back {
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  box-shadow:
    0 4px 10px rgba(16, 42, 30, 0.22),
    inset 0 1px 0 rgba(255, 255, 255, 0.18);
}

.hm-flip-item__icon {
  width: 58%;
  height: 58%;
  color: #f7f6f1;
}

.hm-flip-item__front {
  background:
    radial-gradient(circle at 50% 35%, rgba(255, 255, 255, 0.22), transparent 52%),
    linear-gradient(145deg, #1d4a38 0%, #102a1e 100%);
  transform: translateY(calc(var(--front-y-multiplier) * var(--hm-item-thickness) / 2))
    scaleY(var(--front-scale-multiplier));
}

.hm-flip-item__front::after {
  content: '';
  background: rgba(0, 0, 0, 0.18);
  opacity: var(--front-y-multiplier);
}

.hm-flip-item__middle {
  background: #40312b;
  transform: translateY(calc(var(--middle-y-multiplier) * var(--hm-item-thickness) / 2))
    scaleY(var(--middle-scale-multiplier));
}

.hm-flip-item__back {
  background:
    radial-gradient(circle at 50% 35%, rgba(255, 255, 255, 0.18), transparent 52%),
    linear-gradient(145deg, #9a705f 0%, #7b5a4e 100%);
  transform: translateY(calc(var(--back-y-multiplier) * var(--hm-item-thickness) / 2))
    scaleY(var(--back-scale-multiplier));
}

.hm-flip-item__back::after {
  content: '';
  background: rgba(0, 0, 0, 0.18);
  opacity: var(--back-y-multiplier);
}

.hm-flip-item::before {
  content: '';
  z-index: 10;
  background:
    radial-gradient(circle at 25% 65%, transparent 50%, rgba(255, 255, 255, 0.82) 90%),
    linear-gradient(
      55deg,
      transparent calc(var(--shine-bg-multiplier) + 0%),
      #e8efe8 calc(var(--shine-bg-multiplier) + 0%),
      transparent calc(var(--shine-bg-multiplier) + 50%)
    );
  opacity: var(--shine-opacity-multiplier);
  transform:
    translateY(calc(var(--middle-y-multiplier) * var(--hm-item-thickness) / -2))
    scaleY(var(--middle-scale-multiplier));
}

.hm-flip-item::after {
  content: '';
  position: absolute;
  inset-inline-start: 0;
  inset-block-start: 50%;
  z-index: 2;
  width: 100%;
  height: var(--hm-item-thickness);
  background: #40312b;
  transform: translateY(-50%);
}

.hm-tip-button:focus-visible .hm-tip-button__shell {
  outline: 2px solid rgba(196, 168, 130, 0.65);
  outline-offset: 3px;
}

@media (prefers-reduced-motion: reduce) {
  .hm-tip-button__coin-seat,
  .hm-item-wrapper {
    display: none;
  }

  .hm-tip-button__inner {
    grid-template-columns: 1fr;
    padding-inline: 1.15rem;
    min-height: 3.35rem;
  }

  .hm-tip-button__content {
    padding-inline: 0;
  }
}
</style>
