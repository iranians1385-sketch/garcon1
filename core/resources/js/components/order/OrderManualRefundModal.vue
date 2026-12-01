<template>
  <teleport to="body">
    <transition name="fade">
      <div
        v-if="isOpen"
        class="manual-refund-shell"
        :data-theme="theme"
        @click.self="close"
      >
        <div class="manual-refund-modal" role="dialog" aria-modal="true">
          <div class="modal-icon">
            <i class="fa-solid fa-triangle-exclamation"></i>
          </div>

          <h3>{{ title || 'استرداد خودکار انجام نشد' }}</h3>
          <p class="modal-lead">
            سفارش <strong>#{{ orderId }}</strong>
            <template v-if="customerName"> برای {{ customerName }}</template>
            نیاز به استرداد دستی دارد.
          </p>

          <div class="amount-box">
            <span>مبلغ قابل پرداخت به مشتری</span>
            <strong>{{ formatAmount(refundToman) }}</strong>
          </div>

          <p class="modal-note">
            <i class="fa-solid fa-circle-info"></i>
            {{ message || defaultMessage }}
          </p>

          <p v-if="phoneNumber" class="customer-phone">
            شماره مشتری:
            <span dir="ltr">{{ phoneNumber }}</span>
          </p>

          <button type="button" class="btn-primary" @click="close">متوجه شدم</button>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

export default {
  name: 'OrderManualRefundModal',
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
    refundToman: {
      type: Number,
      default: 0,
    },
    title: {
      type: String,
      default: '',
    },
    message: {
      type: String,
      default: '',
    },
    currencySign: {
      type: String,
      default: '',
    },
  },
  emits: ['close'],
  setup(props, { emit }) {
    const theme = ref('light');

    const defaultMessage = computed(() => {
      return 'به دلیل اختلال موقت در سرویس استرداد وجه زرین‌پال، بازگشت وجه خودکار انجام نشد. لطفاً مبلغ مشخص‌شده را به صورت دستی به مشتری پرداخت کنید و رسید آن را نزد خود نگه دارید.';
    });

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

    return { theme, defaultMessage, formatAmount, close };
  },
};
</script>

<style scoped>
.manual-refund-shell {
  --panel-bg: #ffffff;
  --panel-border: #e2e8f0;
  --text-main: #0f172a;
  --text-muted: #64748b;
  --btn-soft-bg: #f8fafc;
  --danger-500: #dc2626;
  --danger-600: #b91c1c;
  --danger-soft: rgba(220, 38, 38, 0.1);
  --shadow-strong: 0 24px 64px rgba(15, 23, 42, 0.2);
  --backdrop: rgba(15, 23, 42, 0.55);

  position: fixed;
  inset: 0;
  z-index: 10060;
  background: var(--backdrop);
  display: grid;
  place-items: center;
  padding: 1rem;
  backdrop-filter: blur(2px);
  color: var(--text-main);
}

.manual-refund-shell[data-theme='dark'] {
  --panel-bg: rgb(26, 26, 30);
  --panel-border: #2c2f37;
  --text-main: #e2e8f0;
  --text-muted: #94a3b8;
  --btn-soft-bg: #1f2434;
  --danger-500: #f87171;
  --danger-600: #ef4444;
  --danger-soft: rgba(248, 113, 113, 0.12);
  --shadow-strong: 0 24px 64px rgba(0, 0, 0, 0.45);
  --backdrop: rgba(0, 0, 0, 0.65);
}

.manual-refund-modal {
  width: min(100%, 460px);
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
  background: var(--danger-soft);
  color: var(--danger-500);
  font-size: 1.25rem;
  margin-bottom: 0.75rem;
}

.manual-refund-modal h3 {
  margin: 0 0 0.5rem;
  font-size: 1.1rem;
  color: var(--text-main);
}

.modal-lead,
.modal-note,
.customer-phone {
  margin: 0 0 1rem;
  color: var(--text-muted);
  line-height: 1.7;
  font-size: 0.9rem;
}

.modal-lead strong {
  color: var(--text-main);
}

.amount-box {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  align-items: center;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  padding: 0.85rem 1rem;
  margin-bottom: 1rem;
  background: var(--btn-soft-bg);
}

.amount-box span {
  color: var(--text-muted);
  font-size: 0.875rem;
}

.amount-box strong {
  color: var(--danger-500);
  font-size: 1rem;
  white-space: nowrap;
}

.modal-note {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
}

.modal-note i {
  color: var(--danger-500);
  margin-top: 0.2rem;
}

.customer-phone {
  padding: 0.55rem 0.75rem;
  border-radius: 10px;
  background: var(--danger-soft);
  color: var(--text-main);
}

.btn-primary {
  width: 100%;
  margin-top: 0.25rem;
  padding: 0.7rem 1rem;
  border: none;
  border-radius: 10px;
  background: var(--danger-500);
  color: #fff;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease;
}

.btn-primary:hover {
  background: var(--danger-600);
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
