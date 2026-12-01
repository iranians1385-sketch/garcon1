<template>
  <Teleport to="body">
    <Transition name="mm-redirect">
      <div
        v-if="show"
        class="mm-redirect"
        role="status"
        aria-live="polite"
        aria-busy="true"
      >
        <div class="mm-redirect__panel">
          <div class="mm-redirect__visual" :class="`is-${target}`">
            <span class="mm-redirect__orbit mm-redirect__orbit--a" aria-hidden="true" />
            <span class="mm-redirect__orbit mm-redirect__orbit--b" aria-hidden="true" />
            <span class="mm-redirect__icon-wrap" aria-hidden="true">
              <CreditCard v-if="target === 'payment'" class="mm-redirect__icon" :size="28" stroke-width="1.75" />
              <Receipt v-else class="mm-redirect__icon" :size="28" stroke-width="1.75" />
            </span>
          </div>

          <h2 class="mm-redirect__title">{{ title }}</h2>
          <p class="mm-redirect__message">{{ message }}</p>

          <div class="mm-redirect__progress" aria-hidden="true">
            <span class="mm-redirect__progress-bar" />
          </div>

          <div class="mm-redirect__dots" aria-hidden="true">
            <span /><span /><span />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue';
import { CreditCard, Receipt } from '@lucide/vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  target: { type: String, default: 'payment' },
});

const title = computed(() =>
  props.target === 'payment' ? 'در حال انتقال به درگاه پرداخت' : 'در حال آماده‌سازی فاکتور',
);

const message = computed(() =>
  props.target === 'payment'
    ? 'اتصال امن برقرار می‌شود. لطفاً صفحه را نبندید.'
    : 'سفارش شما ثبت شد و فاکتور در حال بارگذاری است.',
);
</script>
