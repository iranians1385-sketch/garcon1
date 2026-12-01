<template>
  <teleport to="body">
    <transition name="fade">
      <div
        v-if="isOpen"
        class="bill-split-shell"
        :data-theme="theme"
        @click.self="close"
      >
        <div class="bill-split-modal" role="dialog" aria-modal="true">
          <button type="button" class="modal-close" aria-label="بستن" @click="close">×</button>
          <OrderBillSplitPanel
            v-if="mode !== 'edit'"
            :order="order"
            :order-amount="orderAmount"
            :items="items"
            :delivery-charge="deliveryCharge"
            :currency-sign="currencySign"
            :order-id="orderId"
            :customer-name="customerName"
            :table-number="tableNumber"
            :lookup-url="lookupUrl"
            as-modal
            :confirm-label="confirmLabel"
            @confirm="handleConfirm"
            @close="close"
          />
          <div v-else class="tender-edit">
            <h4>اصلاح روش پرداخت</h4>
            <p v-if="subtitle" class="tender-edit-sub">{{ subtitle }}</p>
            <OrderPaymentTenderPicker
              :key="`${orderId}-edit`"
              :payable="editPayable"
              :currency-sign="currencySign"
              :initial-tenders="initialTenders"
              :initial-customer-name="customerName || order?.customer_name || ''"
              :initial-customer-phone="order?.phone_number || ''"
              :restaurant-id="order?.restaurant_id || null"
              :lookup-url="lookupUrl"
              @change="onTendersChange"
            />
            <div class="tender-edit-actions">
              <button type="button" class="btn-secondary" @click="close">انصراف</button>
              <button type="button" class="btn-primary" :disabled="!tendersValid" @click="confirmEdit">
                ذخیره روش پرداخت
              </button>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script>
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';
import OrderBillSplitPanel from './OrderBillSplitPanel.vue';
import OrderPaymentTenderPicker from './OrderPaymentTenderPicker.vue';

export default {
  name: 'OrderCounterPaymentModal',
  components: { OrderBillSplitPanel, OrderPaymentTenderPicker },
  props: {
    mode: {
      type: String,
      default: 'settle',
    },
    isOpen: {
      type: Boolean,
      default: false,
    },
    order: {
      type: Object,
      default: null,
    },
    orderId: {
      type: [Number, String],
      default: null,
    },
    customerName: {
      type: String,
      default: '',
    },
    tableNumber: {
      type: [Number, String],
      default: null,
    },
    orderAmount: {
      type: Number,
      default: 0,
    },
    items: {
      type: Array,
      default: () => [],
    },
    deliveryCharge: {
      type: Number,
      default: 0,
    },
    currencySign: {
      type: String,
      default: '',
    },
    confirmLabel: {
      type: String,
      default: 'پرداخت دریافت شد — مرحله بعد',
    },
    initialTenders: {
      type: Array,
      default: () => [],
    },
    lookupUrl: {
      type: String,
      default: '',
    },
  },
  emits: ['close', 'confirm'],
  setup(props, { emit }) {
    const theme = ref('light');
    const tenderState = ref({ tenders: [], valid: false, open_account: null });

    const editPayable = computed(() => Number(
      props.order?.payment?.collectible_toman
      ?? props.order?.payment?.payable_toman
      ?? props.orderAmount
      ?? 0
    ));

    const subtitle = computed(() => {
      const parts = [];
      if (props.orderId || props.order?.id) parts.push(`سفارش #${props.orderId || props.order?.id}`);
      if (props.customerName) parts.push(props.customerName);
      if (props.tableNumber) parts.push(`میز ${props.tableNumber}`);
      return parts.join(' · ');
    });

    const tendersValid = computed(() => tenderState.value.valid);

    const onTendersChange = (state) => {
      tenderState.value = state || { tenders: [], valid: false, open_account: null };
    };

    const confirmEdit = () => {
      if (!tenderState.value.valid) return;
      emit('confirm', {
        tenders: tenderState.value.tenders,
        open_account: tenderState.value.open_account || null,
      });
      close();
    };

    const syncTheme = () => {
      theme.value = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    };

    const handleThemeChange = (event) => {
      theme.value = event.detail?.theme === 'dark' ? 'dark' : 'light';
    };

    const close = () => emit('close');

    const handleConfirm = (payload) => {
      emit('confirm', payload);
      close();
    };

    watch(
      () => props.isOpen,
      (open) => {
        if (open) syncTheme();
      }
    );

    onMounted(() => {
      syncTheme();
      window.addEventListener('app-theme-change', handleThemeChange);
    });

    onUnmounted(() => {
      window.removeEventListener('app-theme-change', handleThemeChange);
    });

    return {
      theme,
      close,
      handleConfirm,
      editPayable,
      subtitle,
      tendersValid,
      onTendersChange,
      confirmEdit,
    };
  },
};
</script>

<style scoped>
.bill-split-shell {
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

.bill-split-shell[data-theme='dark'] {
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
}

.bill-split-modal {
  position: relative;
  width: min(100%, 520px);
  max-height: calc(100vh - 2rem);
  overflow-y: auto;
  background: var(--panel-bg);
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  padding: 1.25rem;
  box-shadow: var(--shadow-strong);
}

.modal-close {
  position: absolute;
  top: 0.75rem;
  left: 0.75rem;
  border: none;
  background: transparent;
  font-size: 1.5rem;
  line-height: 1;
  cursor: pointer;
  color: var(--text-muted);
  z-index: 1;
}

.modal-close:hover {
  color: #dc2626;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.tender-edit {
  display: grid;
  gap: 0.75rem;
}

.tender-edit h4 {
  margin: 0;
  font-size: 1rem;
}

.tender-edit-sub {
  margin: -0.35rem 0 0;
  font-size: 0.82rem;
  color: var(--text-muted);
}

.tender-edit-actions {
  display: grid;
  grid-template-columns: 1fr 1.4fr;
  gap: 0.5rem;
}

.btn-secondary,
.btn-primary {
  border: none;
  border-radius: 10px;
  padding: 0.7rem 1rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.btn-secondary {
  background: var(--btn-soft-bg);
  color: var(--text-main);
  border: 1px solid var(--panel-border);
}

.btn-primary {
  background: var(--brand-500);
  color: #fff;
}

.btn-primary:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
</style>
