<template>
  <teleport to="body">
    <transition name="fade">
      <div
        v-if="isOpen"
        class="manual-charge-shell"
        :data-theme="theme"
        @click.self="close"
      >
        <div class="manual-charge-modal" role="dialog" aria-modal="true">
          <div class="modal-icon">
            <i class="fa-solid fa-hand-holding-dollar"></i>
          </div>

          <h3>مبلغ سفارش افزایش یافت</h3>
          <p class="modal-lead">
            سفارش <strong>#{{ orderId }}</strong>
            <template v-if="customerName"> ({{ customerName }})</template>
            ویرایش شد و مبلغ آن بیشتر شده است.
          </p>

          <div class="amount-box">
            <div class="amount-row">
              <span>مبلغ قبلی</span>
              <strong>{{ formatAmount(oldOrderAmount) }}</strong>
            </div>
            <div class="amount-row">
              <span>مبلغ جدید</span>
              <strong>{{ formatAmount(newOrderAmount) }}</strong>
            </div>
            <div class="amount-row highlight">
              <span>مابه‌التفاوت </span>
              <strong>{{ formatAmount(chargePayableToman) }}</strong>
            </div>
          </div>

          <p class="modal-note">
            <i class="fa-solid fa-circle-info"></i>
            این مبلغ را <strong>به صورت دستی</strong> از مشتری دریافت کنید.
          </p>

          <p v-if="smsSent" class="modal-sms">
            <i class="fa-solid fa-comment-sms"></i>
            پیامک پرداخت برای
            <span dir="ltr">{{ phoneNumber || 'مشتری' }}</span>
            ارسال شد.
          </p>

          <button type="button" class="btn-primary" @click="close">متوجه شدم</button>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script>
import { ref, watch, onMounted, onUnmounted } from 'vue';

export default {
  name: 'OrderManualChargeModal',
  props: {
    isOpen: {
      type: Boolean,
      default: false,
    },
    orderId: {
      type: [Number, String],
      default: null,
    },
    customerName: {
      type: String,
      default: '',
    },
    phoneNumber: {
      type: String,
      default: '',
    },
    oldOrderAmount: {
      type: Number,
      default: 0,
    },
    newOrderAmount: {
      type: Number,
      default: 0,
    },
    chargePayableToman: {
      type: Number,
      default: 0,
    },
    smsSent: {
      type: Boolean,
      default: true,
    },
    currencySign: {
      type: String,
      default: '',
    },
  },
  emits: ['close'],
  setup(props, { emit }) {
    const theme = ref('light');

    const syncTheme = () => {
      theme.value = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    };

    const handleThemeChange = (event) => {
      theme.value = event.detail?.theme === 'dark' ? 'dark' : 'light';
    };

    const formatAmount = (amount) => {
      const value = Number(amount || 0).toLocaleString('fa-IR');
      return props.currencySign ? `${value} ${props.currencySign}` : `${value} تومان`;
    };

    const close = () => emit('close');

    watch(
      () => props.isOpen,
      (open) => {
        if (open) {
          syncTheme();
        }
      }
    );

    onMounted(() => {
      syncTheme();
      window.addEventListener('app-theme-change', handleThemeChange);
    });

    onUnmounted(() => {
      window.removeEventListener('app-theme-change', handleThemeChange);
    });

    return { theme, formatAmount, close };
  },
};
</script>

<style scoped>
.manual-charge-shell {
  --panel-bg: #FEFEFE;
  --panel-border: #DFDFDF;
  --text-main: #1D1D1D;
  --text-muted: #585959;
  --btn-soft-bg: #00000008;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.12);
  --shadow-strong: 0 24px 64px rgba(0, 0, 0, 0.2);
  --backdrop: rgba(0, 0, 0, 0.55);
  --warn-bg: rgba(245, 158, 11, 0.12);
  --warn-fg: #92400e;
  --warn-icon-bg: rgba(245, 158, 11, 0.15);
  --warn-icon-fg: #d97706;
  --success-fg: #15803d;
  --highlight-bg: rgba(245, 158, 11, 0.08);

  position: fixed;
  inset: 0;
  z-index: 10050;
  background: var(--backdrop);
  display: grid;
  place-items: center;
  padding: 1rem;
  backdrop-filter: blur(2px);
  color: var(--text-main);
}

.manual-charge-shell[data-theme='dark'] {
  --panel-bg: #141414;
  --panel-border: #2D2D2D;
  --text-main: #EFEFEF;
  --text-muted: #B3B3B3;
  --btn-soft-bg: #212121;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.22);
  --shadow-strong: 0 24px 64px rgba(0, 0, 0, 0.45);
  --backdrop: rgba(0, 0, 0, 0.65);
  --warn-bg: rgba(251, 191, 36, 0.12);
  --warn-fg: #fbbf24;
  --warn-icon-bg: rgba(251, 191, 36, 0.15);
  --warn-icon-fg: #fbbf24;
  --success-fg: #4ade80;
  --highlight-bg: rgba(251, 191, 36, 0.1);
}

.manual-charge-modal {
  width: min(100%, 440px);
  background: var(--panel-bg);
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  padding: 1.5rem;
  box-shadow: var(--shadow-strong);
}

.modal-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--warn-icon-bg);
  color: var(--warn-icon-fg);
  font-size: 1.25rem;
  margin-bottom: 0.75rem;
}

.manual-charge-modal h3 {
  margin: 0 0 0.5rem;
  font-size: 1.1rem;
  color: var(--text-main);
}

.modal-lead {
  margin: 0 0 1rem;
  color: var(--text-muted);
  line-height: 1.7;
  font-size: 0.9rem;
}

.modal-lead strong {
  color: var(--text-main);
}

.amount-box {
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  overflow: hidden;
  margin-bottom: 1rem;
  background: var(--btn-soft-bg);
}

.amount-row {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.65rem 0.85rem;
  font-size: 0.875rem;
  border-bottom: 1px solid var(--panel-border);
  color: var(--text-muted);
}

.amount-row strong {
  color: var(--text-main);
}

.amount-row:last-child {
  border-bottom: none;
}

.amount-row.highlight {
  background: var(--highlight-bg);
  color: var(--warn-fg);
}

.amount-row.highlight strong {
  color: var(--warn-fg);
}

.modal-note,
.modal-sms {
  margin: 0 0 0.75rem;
  font-size: 0.85rem;
  line-height: 1.6;
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
}

.modal-note {
  color: var(--text-main);
}

.modal-note i {
  color: var(--brand-500);
  margin-top: 0.15rem;
}

.modal-sms {
  color: var(--success-fg);
  padding: 0.55rem 0.75rem;
  border-radius: 10px;
  background: rgba(22, 163, 74, 0.08);
}

.manual-charge-shell[data-theme='dark'] .modal-sms {
  background: rgba(74, 222, 128, 0.1);
}

.btn-primary {
  width: 100%;
  margin-top: 0.5rem;
  padding: 0.7rem 1rem;
  border: none;
  border-radius: 10px;
  background: var(--brand-500);
  color: #fff;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease;
}

.btn-primary:hover {
  background: var(--brand-600);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
