<template>
  <Teleport to="body">
    <div
      v-if="showDock"
      ref="dockEl"
      class="mm-dock"
      :class="variant ? 'mm-dock--' + variant : null"
      dir="rtl"
    >
      <button
        v-if="allowCallWaiter"
        type="button"
        class="mm-dock__hand"
        aria-label="فراخوان پیشخوان"
        @click="$emit('call-waiter')"
      >
        <Hand :size="22" aria-hidden="true" />
      </button>

      <button
        v-if="allowOrder"
        type="button"
        class="mm-dock__cart"
        :class="{ 'is-filled': count > 0, 'is-bump': bumping }"
        :aria-label="count > 0 ? 'مشاهده سبد خرید، ' + countLabel : 'سبد خرید خالی است'"
        @click="$emit('open-cart')"
      >
        <span class="mm-dock__cart-icon-wrap">
          <ShoppingBag :size="18" class="mm-dock__cart-icon" aria-hidden="true" />
          <i v-if="showBadge && count > 0" class="mm-dock__cart-badge">{{ badgeLabel }}</i>
        </span>
        <span class="mm-dock__cart-copy">
          <template v-if="count > 0">
            {{ countLabel }}
            <span v-if="totalLabel" class="mm-dock__cart-price pelak">{{ totalLabel }}</span>
          </template>
          <template v-else>
            {{ emptyLabel }}
          </template>
        </span>
        <span v-if="showBadge && count > 0" class="mm-dock__cart-cta" aria-hidden="true">
          مشاهده سبد
          <ChevronLeft :size="16" />
        </span>
      </button>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ChevronLeft, Hand, ShoppingBag } from '@lucide/vue';

const props = defineProps({
  allowOrder: { type: Boolean, default: false },
  allowCallWaiter: { type: Boolean, default: false },
  count: { type: Number, default: 0 },
  total: { type: Number, default: 0 },
  formatPrice: { type: Function, default: null },
  // Optional skin, e.g. "gozar" => .mm-dock--gozar
  variant: { type: String, default: '' },
  emptyLabel: { type: String, default: 'سبد خالی است — برای افزودن روی محصول بزنید' },
});

defineEmits(['open-cart', 'call-waiter']);

const bumping = ref(false);
const dockEl = ref(null);
let resizeObserver = null;

const showDock = computed(() => props.allowOrder || props.allowCallWaiter);
const showBadge = computed(() => props.variant === 'gozar');

const countLabel = computed(() => {
  const n = Number(props.count || 0).toLocaleString('fa-IR');
  return n + ' قلم در سبد';
});

const badgeLabel = computed(() => Number(props.count || 0).toLocaleString('fa-IR'));

const totalLabel = computed(() => {
  if (!props.formatPrice || !props.count) return '';
  try {
    return props.formatPrice(props.total);
  } catch {
    return '';
  }
});

/*
 * Publish the real dock height (incl. safe-area padding) as --mm-dock-h on <html>
 * plus an html.has-mm-dock class, so page content can reserve exactly enough
 * bottom space and the last products are never hidden behind the dock.
 */
const root = () => (typeof document !== 'undefined' ? document.documentElement : null);

const publishHeight = () => {
  const html = root();
  if (!html) return;
  const el = dockEl.value;
  if (!el) {
    html.classList.remove('has-mm-dock');
    html.style.removeProperty('--mm-dock-h');
    return;
  }
  const h = Math.ceil(el.getBoundingClientRect().height);
  html.style.setProperty('--mm-dock-h', h + 'px');
  html.classList.add('has-mm-dock');
};

const observe = () => {
  if (resizeObserver) {
    resizeObserver.disconnect();
    resizeObserver = null;
  }
  if (dockEl.value && typeof ResizeObserver !== 'undefined') {
    resizeObserver = new ResizeObserver(publishHeight);
    resizeObserver.observe(dockEl.value);
  }
  publishHeight();
};

onMounted(() => {
  nextTick(observe);
  window.addEventListener('resize', publishHeight, { passive: true });
});

watch(showDock, () => nextTick(observe));

onBeforeUnmount(() => {
  if (resizeObserver) resizeObserver.disconnect();
  window.removeEventListener('resize', publishHeight);
  const html = root();
  if (html) {
    html.classList.remove('has-mm-dock');
    html.style.removeProperty('--mm-dock-h');
  }
});

watch(
  () => props.count,
  (next, prev) => {
    if (next <= (prev || 0)) return;
    bumping.value = true;
    window.setTimeout(() => {
      bumping.value = false;
    }, 420);
  },
);
</script>