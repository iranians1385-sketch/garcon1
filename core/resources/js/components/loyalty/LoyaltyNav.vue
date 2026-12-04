<template>
  <nav
    class="loyalty-nav"
    :class="{
      'is-scrollable': isScrollable,
      'can-start': canScrollStart,
      'can-end': canScrollEnd,
    }"
    aria-label="ناوبری باشگاه مشتریان"
  >
    <div
      ref="scrollerRef"
      class="loyalty-nav__scroller"
      @pointerdown="onPointerDown"
      @pointermove="onPointerMove"
      @pointerup="onPointerUp"
      @pointercancel="onPointerUp"
      @scroll.passive="updateOverflow"
      @click.capture="onClickCapture"
      @dragstart.prevent
      @selectstart.prevent
    >
      <span
        class="loyalty-nav__indicator"
        :class="{ 'is-ready': indicator.ready }"
        :style="indicatorStyle"
        aria-hidden="true"
      />
      <Link
        v-for="item in items"
        :key="item.name"
        :href="itemHref(item)"
        class="loyalty-nav__link"
        :class="{ active: isActive(item) }"
        draggable="false"
      >
        <span class="loyalty-nav__icon" aria-hidden="true">
          <i :class="item.icon"></i>
        </span>
        <span class="loyalty-nav__label">{{ item.label }}</span>
      </Link>
    </div>

    <span class="loyalty-nav__fade loyalty-nav__fade--start" aria-hidden="true" />
    <span class="loyalty-nav__fade loyalty-nav__fade--end" aria-hidden="true" />

    <button
      type="button"
      class="loyalty-nav__nudge loyalty-nav__nudge--start"
      :disabled="!canScrollStart"
      aria-label="نمایش موارد سمت راست"
      @click="nudge(-1)"
    >
      <i class="bx bx-chevron-right"></i>
    </button>
    <button
      type="button"
      class="loyalty-nav__nudge loyalty-nav__nudge--end"
      :disabled="!canScrollEnd"
      aria-label="نمایش موارد سمت چپ"
      @click="nudge(1)"
    >
      <i class="bx bx-chevron-left"></i>
    </button>
  </nav>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';

const props = defineProps({
  restaurantId: { type: [Number, String, null], default: null },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const assistMode = computed(() => page.props.value?.assistMode === true);
const scrollerRef = ref(null);
const indicator = ref({ x: 0, y: 0, width: 0, height: 0, ready: false });
const isScrollable = ref(false);
const canScrollStart = ref(false);
const canScrollEnd = ref(false);
const isRtl = ref(true);
let resizeObserver;
let suppressClick = false;
const drag = {
  active: false,
  moved: false,
  pointerId: null,
  startX: 0,
  startScroll: 0,
};

const items = computed(() => {
  const safeItems = [
    { name: 'loyalty.dashboard', label: props.labels.dashboard || 'داشبورد', icon: 'bx bx-trophy', match: '/loyalty' },
    { name: 'loyalty.customers', label: props.labels.customers || 'مشتریان', icon: 'bx bx-user', match: '/loyalty/customers' },
  ];

  if (assistMode.value) return safeItems;

  return [
    ...safeItems,
    { name: 'loyalty.settings', label: props.labels.settings || 'تنظیمات', icon: 'bx bx-cog', match: '/loyalty/settings' },
    { name: 'loyalty.coupons', label: props.labels.coupons || 'کدهای تخفیف', icon: 'bx bx-purchase-tag', match: '/loyalty/coupons' },
    { name: 'loyalty.campaigns', label: props.labels.campaigns || 'کمپین‌ها', icon: 'bx bx-megaphone', match: '/loyalty/campaigns' },
    { name: 'loyalty.sms', label: props.labels.sms || 'پیامک', icon: 'bx bx-message-detail', match: '/loyalty/sms' },
  ];
});

const itemHref = (item) => {
  if (assistMode.value) {
    const routeName = item.name === 'loyalty.dashboard'
      ? 'people.assist.loyalty.dashboard'
      : 'people.assist.loyalty.customers';
    return routeFn(routeName, { restaurant: props.restaurantId });
  }

  const params = props.restaurantId ? { restaurant_id: props.restaurantId } : {};
  const href = routeFn(item.name, params);
  if (props.restaurantId && !String(href).includes('restaurant_id=')) {
    const join = String(href).includes('?') ? '&' : '?';
    return `${href}${join}restaurant_id=${props.restaurantId}`;
  }
  return href;
};

const isActive = (item) => {
  const path = String(page.url || '').split('?')[0];
  if (item.name === 'loyalty.dashboard') {
    return /\/loyalty\/?$/.test(path);
  }
  return path.includes(item.match);
};

const activeIndex = computed(() => items.value.findIndex((item) => isActive(item)));

const indicatorStyle = computed(() => ({
  width: `${indicator.value.width}px`,
  height: `${indicator.value.height}px`,
  transform: `translate3d(${indicator.value.x}px, ${indicator.value.y}px, 0)`,
}));

const syncIndicator = () => {
  const scroller = scrollerRef.value;
  const link = scroller?.querySelectorAll('.loyalty-nav__link')?.[activeIndex.value];
  if (!scroller || !link || activeIndex.value < 0) {
    indicator.value = { ...indicator.value, ready: false };
    return;
  }

  indicator.value = {
    x: link.offsetLeft,
    y: link.offsetTop,
    width: link.offsetWidth,
    height: link.offsetHeight,
    ready: true,
  };
};

const revealActive = () => {
  const scroller = scrollerRef.value;
  const link = scroller?.querySelectorAll('.loyalty-nav__link')?.[activeIndex.value];
  if (!scroller || !link) return;
  const scrollerBox = scroller.getBoundingClientRect();
  const linkBox = link.getBoundingClientRect();
  if (linkBox.left < scrollerBox.left) {
    scroller.scrollLeft += linkBox.left - scrollerBox.left - 36;
  } else if (linkBox.right > scrollerBox.right) {
    scroller.scrollLeft += linkBox.right - scrollerBox.right + 36;
  }
};

const updateOverflow = () => {
  const scroller = scrollerRef.value;
  const links = scroller?.querySelectorAll('.loyalty-nav__link');
  const first = links?.[0];
  const last = links?.[links.length - 1];
  if (!scroller || !first || !last) {
    isScrollable.value = false;
    canScrollStart.value = false;
    canScrollEnd.value = false;
    return;
  }

  isRtl.value = getComputedStyle(scroller).direction === 'rtl';
  const overflow = scroller.scrollWidth - scroller.clientWidth > 2;
  const box = scroller.getBoundingClientRect();
  const startBox = first.getBoundingClientRect();
  const endBox = last.getBoundingClientRect();
  const slack = 4;

  isScrollable.value = overflow;
  if (isRtl.value) {
    canScrollStart.value = overflow && startBox.right > box.right + slack;
    canScrollEnd.value = overflow && endBox.left < box.left - slack;
  } else {
    canScrollStart.value = overflow && startBox.left < box.left - slack;
    canScrollEnd.value = overflow && endBox.right > box.right + slack;
  }
};

const nudge = (towardEnd) => {
  const scroller = scrollerRef.value;
  if (!scroller) return;
  const distance = Math.max(160, Math.round(scroller.clientWidth * 0.62));
  const sign = isRtl.value ? -1 : 1;
  scroller.scrollBy({ left: towardEnd * sign * distance, behavior: 'smooth' });
};

const onPointerDown = (event) => {
  if (event.pointerType !== 'mouse' || event.button !== 0 || !isScrollable.value) return;
  const scroller = scrollerRef.value;
  if (!scroller) return;

  drag.active = true;
  drag.moved = false;
  drag.pointerId = event.pointerId;
  drag.startX = event.clientX;
  drag.startScroll = scroller.scrollLeft;
  scroller.setPointerCapture?.(event.pointerId);
};

const onPointerMove = (event) => {
  if (!drag.active || event.pointerId !== drag.pointerId) return;
  const scroller = scrollerRef.value;
  if (!scroller) return;

  const dx = event.clientX - drag.startX;
  if (!drag.moved && Math.abs(dx) < 5) return;

  drag.moved = true;
  scroller.classList.add('is-dragging');
  scroller.scrollLeft = drag.startScroll - dx;
  event.preventDefault();
};

const onPointerUp = (event) => {
  if (!drag.active || event.pointerId !== drag.pointerId) return;
  const scroller = scrollerRef.value;
  drag.active = false;
  scroller?.classList.remove('is-dragging');
  if (drag.moved) suppressClick = true;
  updateOverflow();
};

const onClickCapture = (event) => {
  if (!suppressClick) return;
  event.preventDefault();
  event.stopPropagation();
  suppressClick = false;
};

const refresh = () => {
  syncIndicator();
  updateOverflow();
};

onMounted(() => {
  nextTick(() => {
    refresh();
    revealActive();
    updateOverflow();
  });
  window.addEventListener('resize', refresh);
  if (typeof ResizeObserver !== 'undefined' && scrollerRef.value) {
    resizeObserver = new ResizeObserver(refresh);
    resizeObserver.observe(scrollerRef.value);
  }
  document.fonts?.ready?.then(() => nextTick(refresh));
});

onBeforeUnmount(() => {
  window.removeEventListener('resize', refresh);
  resizeObserver?.disconnect();
});

watch(
  () => [activeIndex.value, page.url],
  () => nextTick(() => {
    refresh();
    revealActive();
    updateOverflow();
  }),
);
</script>

<style scoped>
.loyalty-nav {
  position: relative;
  margin: 0 0 0.15rem;
  min-width: 0;
  max-width: 100%;
  user-select: none;
  -webkit-user-select: none;
}

.loyalty-nav__scroller {
  position: relative;
  display: flex;
  gap: 0.2rem;
  min-width: 0;
  padding: 0.32rem;
  border-radius: 12px;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.06));
  background:
    linear-gradient(180deg, color-mix(in srgb, var(--brand-500, #e32652) 7%, transparent), transparent 42%),
    var(--panel-bg, #ffffff08);
  backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  -webkit-backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  overflow-x: auto;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-x: contain;
  cursor: default;
}

.loyalty-nav.is-scrollable .loyalty-nav__scroller,
.loyalty-nav.is-scrollable .loyalty-nav__link {
  cursor: grab;
}

.loyalty-nav__scroller.is-dragging,
.loyalty-nav__scroller.is-dragging .loyalty-nav__link {
  cursor: grabbing;
}

.loyalty-nav__scroller::-webkit-scrollbar {
  display: none;
}

.loyalty-nav__indicator {
  position: absolute;
  top: 0;
  left: 0;
  z-index: 0;
  border-radius: 9px;
  background: linear-gradient(145deg, var(--brand-500, #e32652) 0%, var(--brand-600, #e83d64) 100%);
  box-shadow: 0 8px 18px var(--ring-soft, rgba(227, 38, 82, 0.2));
  opacity: 0;
  pointer-events: none;
  transition:
    transform 0.32s cubic-bezier(0.22, 1, 0.36, 1),
    width 0.32s cubic-bezier(0.22, 1, 0.36, 1),
    height 0.32s cubic-bezier(0.22, 1, 0.36, 1),
    opacity 0.2s ease;
}

.loyalty-nav__indicator.is-ready {
  opacity: 1;
}

.loyalty-nav__link {
  position: relative;
  z-index: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  flex: 1 1 0;
  min-width: max-content;
  padding: 0.42rem 0.72rem 0.42rem 0.42rem;
  border-radius: 9px;
  color: var(--text-muted, #585959);
  text-decoration: none;
  font-size: 0.86rem;
  font-weight: 650;
  line-height: 1.2;
  white-space: nowrap;
  user-select: none;
  -webkit-user-select: none;
  -webkit-user-drag: none;
  transition: color 0.2s ease, background 0.2s ease;
}

.loyalty-nav__fade {
  position: absolute;
  top: 1px;
  bottom: 1px;
  z-index: 2;
  width: 2.8rem;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.2s ease;
}

.loyalty-nav__fade--start {
  inset-inline-start: 1px;
  border-start-start-radius: 12px;
  border-end-start-radius: 12px;
  background: linear-gradient(to inline-end, var(--bg-main, #fefefe) 18%, transparent);
}

.loyalty-nav__fade--end {
  inset-inline-end: 1px;
  border-start-end-radius: 12px;
  border-end-end-radius: 12px;
  background: linear-gradient(to inline-start, var(--bg-main, #fefefe) 18%, transparent);
}

.loyalty-nav.can-start .loyalty-nav__fade--start,
.loyalty-nav.can-end .loyalty-nav__fade--end {
  opacity: 1;
}

.loyalty-nav__nudge {
  position: absolute;
  top: 50%;
  z-index: 3;
  display: none;
  place-items: center;
  width: 1.65rem;
  height: 1.65rem;
  margin: 0;
  padding: 0;
  border: 1px solid color-mix(in srgb, var(--brand-500, #e32652) 28%, transparent);
  border-radius: 999px;
  background: color-mix(in srgb, var(--bg-main, #fefefe) 88%, var(--brand-500, #e32652));
  color: var(--brand-500, #e32652);
  box-shadow: 0 6px 16px var(--ring-soft, rgba(227, 38, 82, 0.18));
  cursor: pointer;
  transform: translateY(-50%);
}

.loyalty-nav__nudge i {
  font-size: 1.25rem;
  line-height: 1;
}

.loyalty-nav__nudge--start {
  inset-inline-start: 0.35rem;
}

.loyalty-nav__nudge--end {
  inset-inline-end: 0.35rem;
}

.loyalty-nav.is-scrollable.can-start .loyalty-nav__nudge--start,
.loyalty-nav.is-scrollable.can-end .loyalty-nav__nudge--end {
  display: grid;
}

.loyalty-nav__nudge:hover {
  background: var(--brand-500, #e32652);
  color: #fff;
}

.loyalty-nav__icon {
  width: 1.7rem;
  height: 1.7rem;
  border-radius: 8px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-500, #e32652);
  transition: background 0.2s ease, color 0.2s ease;
}

.loyalty-nav__icon i {
  font-size: 1.02rem;
  line-height: 1;
}

.loyalty-nav__link:hover {
  color: var(--brand-500, #e32652);
}

.loyalty-nav__link:hover .loyalty-nav__icon {
  background: color-mix(in srgb, var(--brand-500, #e32652) 18%, transparent);
}

.loyalty-nav__link.active {
  color: #fff;
}

.loyalty-nav__link.active .loyalty-nav__icon {
  background: rgba(255, 255, 255, 0.18);
  color: #fff;
}

@media (max-width: 720px) {
  .loyalty-nav__link {
    padding-inline: 0.7rem 0.55rem;
    font-size: 0.82rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .loyalty-nav__indicator,
  .loyalty-nav__link,
  .loyalty-nav__icon {
    transition: none;
  }
}
</style>
