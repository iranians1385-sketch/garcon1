<template>
  <Transition name="mm-cart-slide">
    <div v-if="count > 0" class="mm-cart-bar">
      <div
        class="mm-cart-bar__panel"
        :class="{ 'is-bump': bumping }"
        role="button"
        tabindex="0"
        @click="$emit('open')"
        @keydown.enter.prevent="$emit('open')"
      >
        <div class="mm-cart-bar__meta">
          <p class="mm-cart-bar__label">
            <ShoppingBag size="16" class="mm-cart-bar__icon" aria-hidden="true" />
            <span>{{ count }} {{ itemLabel }}</span>
          </p>
          <span class="mm-cart-bar__price pelak">{{ formatPrice(total) }}</span>
        </div>
        <button type="button" class="mm-cart-bar__action" @click.stop="$emit('open')">
          {{ viewLabel }}
          <ChevronLeft size="18" aria-hidden="true" />
        </button>
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { ref, watch } from 'vue';
import { ShoppingBag, ChevronLeft } from '@lucide/vue';

const props = defineProps({
  count: { type: Number, default: 0 },
  total: { type: Number, default: 0 },
  formatPrice: { type: Function, required: true },
  itemLabel: { type: String, default: 'قلم' },
  viewLabel: { type: String, default: 'مشاهده سفارش' },
});

defineEmits(['open']);

const bumping = ref(false);

watch(
  () => props.count,
  (next, prev) => {
    if (next <= prev) return;
    bumping.value = true;
    window.setTimeout(() => {
      bumping.value = false;
    }, 420);
  },
);
</script>
