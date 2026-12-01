<template>
  <section
    class="flow-strip"
    :class="{
      'has-overflow': hasOverflow,
      'at-start': atStart,
      'at-end': atEnd,
    }"
    :style="{ '--cols': steps.length }"
  >
    <!--
      LTR scroller keeps scrollLeft consistent across browsers.
      row-reverse puts step 1 on the right (RTL reading order).
      Initial scrollLeft = max so the first step is visible.
    -->
    <div
      ref="scrollerRef"
      class="flow-strip-scroller"
      dir="ltr"
      @scroll.passive="onScroll"
    >
      <div class="flow-strip-rail">
        <article
          v-for="(step, index) in steps"
          :key="index"
          class="flow-strip-card"
        >
          <span class="flow-strip-badge">
            <i v-if="step.icon" :class="step.icon"></i>
            <template v-else>{{ step.label }}</template>
          </span>
          <div class="flow-strip-copy">
            <strong>{{ step.title }}</strong>
            <small>{{ step.text }}</small>
          </div>
        </article>
      </div>
    </div>

    <div class="flow-strip-edge flow-strip-edge--left" aria-hidden="true"></div>
    <div class="flow-strip-edge flow-strip-edge--right" aria-hidden="true"></div>
  </section>
</template>

<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue';

defineProps({
  steps: { type: Array, default: () => [] },
});

const scrollerRef = ref(null);
const hasOverflow = ref(false);
const atStart = ref(true);
const atEnd = ref(true);
const hasInteracted = ref(false);

let resizeObserver = null;
let suppressInteract = false;

const maxScroll = (el) => Math.max(0, el.scrollWidth - el.clientWidth);

const updateState = () => {
  const el = scrollerRef.value;
  if (!el) return;

  const max = maxScroll(el);
  hasOverflow.value = max > 4;

  if (!hasOverflow.value) {
    atStart.value = true;
    atEnd.value = true;
    return;
  }

  const left = el.scrollLeft;
  // With row-reverse: start (step 1) is at scrollLeft = max, end at 0.
  atStart.value = left >= max - 4;
  atEnd.value = left <= 4;
};

const scrollToStart = () => {
  const el = scrollerRef.value;
  if (!el || hasInteracted.value) return;
  suppressInteract = true;
  el.scrollLeft = maxScroll(el);
  requestAnimationFrame(() => {
    suppressInteract = false;
    updateState();
  });
};

const syncLayout = () => {
  scrollToStart();
  updateState();
};

const onScroll = () => {
  if (!suppressInteract) {
    hasInteracted.value = true;
  }
  updateState();
};

onMounted(async () => {
  await nextTick();
  syncLayout();
  requestAnimationFrame(() => {
    syncLayout();
    requestAnimationFrame(syncLayout);
  });

  const el = scrollerRef.value;
  if (!el) return;

  resizeObserver = new ResizeObserver(syncLayout);
  resizeObserver.observe(el);
  if (el.firstElementChild) {
    resizeObserver.observe(el.firstElementChild);
  }

  window.addEventListener('resize', syncLayout, { passive: true });
});

onUnmounted(() => {
  resizeObserver?.disconnect();
  window.removeEventListener('resize', syncLayout);
});
</script>

<style scoped>
.flow-strip {
  --card-w: 236px;
  position: relative;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  overflow: hidden;
}

.flow-strip-scroller {
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-x: contain;
  scroll-snap-type: x proximity;
  scroll-padding: 1rem;
  touch-action: pan-x;
  scrollbar-width: thin;
  scrollbar-color: #f2a3b5 transparent;
}

.flow-strip-scroller::-webkit-scrollbar {
  height: 4px;
}

.flow-strip-scroller::-webkit-scrollbar-thumb {
  background: #f2a3b5;
  border-radius: 10px;
}

.flow-strip-rail {
  display: flex;
  flex-direction: row-reverse;
  flex-wrap: nowrap;
  align-items: stretch;
  gap: .85rem;
  width: max-content;
  padding: 1.1rem 1.15rem;
  box-sizing: border-box;
}

.flow-strip-card {
  flex: 0 0 var(--card-w);
  width: var(--card-w);
  min-width: var(--card-w);
  display: flex;
  align-items: flex-start;
  gap: .65rem;
  scroll-snap-align: center;
  direction: rtl;
  user-select: none;
  -webkit-user-select: none;
  -webkit-touch-callout: none;
}

.flow-strip-badge {
  width: 38px;
  height: 38px;
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
  font-size: 1.05rem;
  font-weight: 900;
}

.app-shell[data-theme='dark'] .flow-strip-badge {
  background: rgba(227, 38, 82, 0.18);
  color: #f2a3b5;
}

.flow-strip-badge i {
  font-size: 1.15rem;
}

.flow-strip-copy {
  display: grid;
  gap: .15rem;
  min-width: 0;
}

.flow-strip-copy strong {
  font-size: .8rem;
  line-height: 1.5;
  color: var(--text-main, #0f172a);
}

.flow-strip-copy small {
  color: var(--text-muted, #64748b);
  font-size: .66rem;
  line-height: 1.7;
}

.flow-strip-edge {
  position: absolute;
  top: 0;
  bottom: 0;
  width: 40px;
  pointer-events: none;
  opacity: 0;
  transition: opacity .2s ease;
  z-index: 1;
}

.flow-strip-edge--left {
  left: 0;
  background: linear-gradient(to right, var(--panel-bg, #fff) 20%, transparent);
}

.flow-strip-edge--right {
  right: 0;
  background: linear-gradient(to left, var(--panel-bg, #fff) 20%, transparent);
}

/* More content to the left → left fade; more to the right → right fade */
.flow-strip.has-overflow:not(.at-end) .flow-strip-edge--left,
.flow-strip.has-overflow:not(.at-start) .flow-strip-edge--right {
  opacity: 1;
}

@media (min-width: 900px) {
  .flow-strip-scroller {
    overflow: visible;
    scroll-snap-type: none;
    touch-action: auto;
    scrollbar-width: none;
  }

  .flow-strip-scroller::-webkit-scrollbar {
    display: none;
  }

  .flow-strip-rail {
    display: grid;
    grid-template-columns: repeat(var(--cols, 4), minmax(0, 1fr));
    /* RTL flow: step 1 on the right, later steps to the left */
    direction: rtl;
    width: auto;
  }

  .flow-strip-card {
    flex: unset;
    width: auto;
    min-width: 0;
  }

  .flow-strip-edge {
    display: none;
  }
}
</style>
