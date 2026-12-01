<template>
  <div class="bill-split">
    <div v-if="showHeader" class="split-header">
      <div class="split-header-icon">
        <i class="fa-solid fa-receipt"></i>
      </div>
      <div>
        <h4>{{ title }}</h4>
        <p v-if="subtitle" class="split-subtitle">{{ subtitle }}</p>
      </div>
    </div>

    <div class="mode-tabs">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        :class="['mode-tab', { active: activeTab === tab.key }]"
        @click="activeTab = tab.key"
      >
        <i :class="tab.icon"></i>
        {{ tab.label }}
      </button>
    </div>

    <!-- فاکتور کامل -->
    <div v-if="activeTab === 'invoice'" class="tab-panel">
      <ul class="line-list">
        <li v-for="line in enrichedLines" :key="line.id" class="line-item">
          <div class="line-main">
            <div class="line-info">
              <strong>{{ line.name }}</strong>
              <span v-if="line.variantTitle" class="line-meta">{{ line.variantTitle }}</span>
              <span v-for="extra in line.extras" :key="extra.id || extra.title" class="line-meta">
                + {{ extra.title }}
              </span>
            </div>
            <div class="line-qty">×{{ line.quantity }}</div>
          </div>
          <div class="line-prices">
            <span class="line-unit">{{ formatAmount(line.unitPrice) }} × {{ line.quantity }}</span>
            <span class="line-base">{{ formatAmount(line.lineBase) }}</span>
            <span class="line-fee">+ کارمزد {{ formatAmount(line.feeShare) }}</span>
            <strong class="line-payable">{{ formatAmount(line.linePayable) }}</strong>
          </div>
        </li>
      </ul>

      <div class="summary-box">
        <div class="summary-row">
          <span>جمع آیتم‌ها</span>
          <strong>{{ formatAmount(breakdown.orderAmount) }}</strong>
        </div>
        <div class="summary-row fee">
          <span>کارمزد ({{ feePercentLabel }})</span>
          <strong>{{ formatAmount(breakdown.serviceFee) }}</strong>
        </div>
        <div class="summary-row total">
          <span>کل قابل دریافت</span>
          <strong>{{ formatAmount(breakdown.payable) }}</strong>
        </div>
      </div>
    </div>

    <!-- تقسیم مساوی -->
    <div v-else-if="activeTab === 'equal'" class="tab-panel">
      <p class="tab-hint">تعداد نفرات را مشخص کنید تا سهم هر نفر با کارمزد محاسبه شود.</p>

      <div class="people-control">
        <button type="button" class="step-btn" :disabled="personCount <= 2" @click="personCount -= 1">
          <i class="fa-solid fa-minus"></i>
        </button>
        <div class="people-value">
          <span class="people-number">{{ personCount.toLocaleString('fa-IR') }}</span>
          <span class="people-label">نفر</span>
        </div>
        <button type="button" class="step-btn" :disabled="personCount >= 12" @click="personCount += 1">
          <i class="fa-solid fa-plus"></i>
        </button>
      </div>

      <div class="quick-people">
        <button
          v-for="n in quickPeopleOptions"
          :key="n"
          type="button"
          :class="['people-chip', { active: personCount === n }]"
          @click="personCount = n"
        >
          {{ n.toLocaleString('fa-IR') }} نفر
        </button>
      </div>

      <div class="highlight-card">
        <span>سهم هر نفر</span>
        <strong>{{ formatAmount(equalSplit.perPerson) }}</strong>
      </div>

      <ul class="share-list">
        <li v-for="(share, index) in equalSplit.shares" :key="index" class="share-item">
          <span>نفر {{ (index + 1).toLocaleString('fa-IR') }}</span>
          <strong>{{ formatAmount(share) }}</strong>
        </li>
      </ul>
    </div>

    <!-- دنگ جدا -->
    <div v-else class="tab-panel">
      <p class="tab-hint">آیتم‌های هر نفر را انتخاب کنید تا مبلغ دنگ او با کارمزد نشان داده شود.</p>

      <div class="select-toolbar">
        <button type="button" class="toolbar-btn" @click="selectAllItems">انتخاب همه</button>
        <button type="button" class="toolbar-btn" @click="clearSelection">پاک کردن</button>
      </div>

      <ul class="select-list">
        <li
          v-for="line in enrichedLines"
          :key="line.id"
          :class="['select-item', { selected: selectedLineIds.has(line.id) }]"
          @click="toggleLine(line.id)"
        >
          <span class="select-check">
            <i :class="selectedLineIds.has(line.id) ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle'"></i>
          </span>
          <div class="select-body">
            <div class="select-title">
              <strong>{{ line.name }}</strong>
              <span>×{{ line.quantity }}</span>
            </div>
            <div v-if="line.variantTitle || line.extras.length" class="select-meta">
              <span v-if="line.variantTitle">{{ line.variantTitle }}</span>
              <span v-for="extra in line.extras" :key="extra.id || extra.title">+ {{ extra.title }}</span>
            </div>
          </div>
          <strong class="select-price">{{ formatAmount(line.linePayable) }}</strong>
        </li>
      </ul>

      <div class="summary-box selected-summary">
        <div class="summary-row">
          <span>{{ selectedShare.selectedCount }} آیتم انتخاب‌شده</span>
          <strong>{{ formatAmount(selectedShare.selectedBase) }}</strong>
        </div>
        <div class="summary-row fee">
          <span>سهم کارمزد</span>
          <strong>{{ formatAmount(selectedShare.feeShare) }}</strong>
        </div>
        <div class="summary-row total">
          <span>مبلغ این دنگ</span>
          <strong>{{ formatAmount(selectedShare.payable) }}</strong>
        </div>
      </div>
    </div>

    <OrderPaymentTenderPicker
      v-if="showActions"
      :key="order?.id || orderId || 'settle'"
      :payable="breakdown.payable"
      :currency-sign="currencySign"
      :initial-customer-name="customerName || order?.customer_name || ''"
      :initial-customer-phone="order?.phone_number || ''"
      :restaurant-id="order?.restaurant_id || null"
      :lookup-url="lookupUrl"
      @change="onTendersChange"
    />

    <div v-if="showActions" class="split-actions">
      <button v-if="asModal" type="button" class="btn-secondary" @click="$emit('close')">
        انصراف
      </button>
      <button type="button" class="btn-primary" :disabled="!tendersValid" @click="confirm">
        <i class="fa-solid fa-circle-check"></i>
        {{ confirmLabel }}
      </button>
    </div>
  </div>
</template>

<script>
import { computed, ref, watch } from 'vue';
import OrderPaymentTenderPicker from './OrderPaymentTenderPicker.vue';
import {
  buildOrderLines,
  formatFeePercentLabel,
  formatOrderAmount,
  getLinePayableShare,
  getOrderPaymentBreakdown,
  getSelectedShare,
  proportionalFeeShare,
  resolveFeeRate,
  splitBillEqually,
} from '../../composables/useOrderPayment';

export default {
  name: 'OrderBillSplitPanel',
  components: { OrderPaymentTenderPicker },
  props: {
    order: {
      type: Object,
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
    asModal: {
      type: Boolean,
      default: false,
    },
    showHeader: {
      type: Boolean,
      default: true,
    },
    showActions: {
      type: Boolean,
      default: true,
    },
    confirmLabel: {
      type: String,
      default: 'پرداخت دریافت شد — مرحله بعد',
    },
    lookupUrl: {
      type: String,
      default: '',
    },
  },
  emits: ['confirm', 'close'],
  setup(props, { emit }) {
    const activeTab = ref('invoice');
    const personCount = ref(2);
    const selectedLineIds = ref(new Set());
    const tenderState = ref({ tenders: [], valid: false, open_account: null });

    const tabs = [
      { key: 'invoice', label: 'فاکتور', icon: 'fa-solid fa-list-ul' },
      { key: 'equal', label: 'تقسیم مساوی', icon: 'fa-solid fa-users' },
      { key: 'items', label: 'دنگ جدا', icon: 'fa-solid fa-hand-pointer' },
    ];

    const quickPeopleOptions = [2, 3, 4, 5, 6];

    const resolvedOrderAmount = computed(() => {
      return Number(
        props.orderAmount
        || props.order?.payment?.order_amount
        || props.order?.price
        || 0
      );
    });

    const resolvedDeliveryCharge = computed(() => {
      return Number(props.deliveryCharge || props.order?.delivery_charge || 0);
    });

    const resolvedItems = computed(() => props.items?.length ? props.items : (props.order?.items || []));

    const resolvedFeeRate = computed(() => resolveFeeRate(props.order?.payment?.service_fee_rate));

    const breakdown = computed(() => getOrderPaymentBreakdown(
      resolvedOrderAmount.value,
      resolvedFeeRate.value
    ));

    const lines = computed(() => buildOrderLines(resolvedItems.value, resolvedDeliveryCharge.value));

    const enrichedLines = computed(() => lines.value.map((line) => {
      const feeShare = proportionalFeeShare(
        line.lineBase,
        breakdown.value.orderAmount,
        breakdown.value.serviceFee
      );
      const linePayable = getLinePayableShare(
        line.lineBase,
        breakdown.value.orderAmount,
        breakdown.value.serviceFee
      );

      return { ...line, feeShare, linePayable };
    }));

    const equalSplit = computed(() => splitBillEqually(breakdown.value.payable, personCount.value));

    const selectedShare = computed(() => getSelectedShare(
      selectedLineIds.value,
      lines.value,
      breakdown.value.orderAmount,
      breakdown.value.serviceFee
    ));

    const feePercentLabel = computed(() => formatFeePercentLabel(resolvedFeeRate.value));

    const title = computed(() => {
      const id = props.orderId || props.order?.id;
      return id ? `تسویه سفارش #${id}` : 'تسویه و تقسیم فاکتور';
    });

    const subtitle = computed(() => {
      const parts = [];
      const name = props.customerName || props.order?.customer_name;
      const table = props.tableNumber || props.order?.table_number;
      if (name) parts.push(name);
      if (table) parts.push(`میز ${table}`);
      return parts.join(' · ');
    });

    const formatAmount = (amount) => formatOrderAmount(amount, props.currencySign);

    const toggleLine = (lineId) => {
      const next = new Set(selectedLineIds.value);
      if (next.has(lineId)) {
        next.delete(lineId);
      } else {
        next.add(lineId);
      }
      selectedLineIds.value = next;
    };

    const selectAllItems = () => {
      selectedLineIds.value = new Set(lines.value.map((line) => line.id));
    };

    const clearSelection = () => {
      selectedLineIds.value = new Set();
    };

    const resetState = () => {
      activeTab.value = 'invoice';
      personCount.value = 2;
      selectedLineIds.value = new Set();
    };

    const tendersValid = computed(() => tenderState.value.valid);

    const onTendersChange = (state) => {
      tenderState.value = state || { tenders: [], valid: false, open_account: null };
    };

    const confirm = () => {
      if (!tenderState.value.valid) return;
      emit('confirm', {
        mode: activeTab.value,
        breakdown: breakdown.value,
        personCount: personCount.value,
        equalShares: equalSplit.value.shares,
        selectedShare: selectedShare.value,
        tenders: tenderState.value.tenders,
        open_account: tenderState.value.open_account || null,
      });
    };

    watch(
      () => [props.order?.id, props.orderAmount, props.items],
      resetState
    );

    return {
      activeTab,
      personCount,
      selectedLineIds,
      tabs,
      quickPeopleOptions,
      breakdown,
      enrichedLines,
      equalSplit,
      selectedShare,
      feePercentLabel,
      title,
      subtitle,
      formatAmount,
      tendersValid,
      onTendersChange,
      toggleLine,
      selectAllItems,
      clearSelection,
      confirm,
    };
  },
};
</script>

<style scoped>
.bill-split {
  display: grid;
  gap: 0.85rem;
}

.split-header {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.split-header-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: rgba(227, 38, 82, 0.12);
  color: var(--brand-600, #e83d64);
  font-size: 1.1rem;
  flex-shrink: 0;
}

.split-header h4 {
  margin: 0;
  font-size: 1rem;
  color: var(--text-main, #0f172a);
}

.split-subtitle {
  margin: 0.25rem 0 0;
  font-size: 0.82rem;
  color: var(--text-muted, #64748b);
}

.mode-tabs {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.35rem;
  padding: 0.25rem;
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
  border: 1px solid var(--panel-border, #e2e8f0);
}

.mode-tab {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.55rem 0.35rem;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--text-muted, #64748b);
  font: inherit;
  font-size: 0.74rem;
  font-weight: 700;
  cursor: pointer;
}

.mode-tab.active {
  background: var(--panel-bg, #fff);
  color: var(--brand-600, #e83d64);
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
}

.tab-panel {
  display: grid;
  gap: 0.75rem;
}

.tab-hint {
  margin: 0;
  font-size: 0.82rem;
  color: var(--text-muted, #64748b);
  line-height: 1.6;
}

.line-list,
.select-list,
.share-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.5rem;
  max-height: 280px;
  overflow-y: auto;
}

.line-item {
  padding: 0.75rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
}

.line-main {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.45rem;
}

.line-info {
  display: grid;
  gap: 0.15rem;
}

.line-info strong {
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
}

.line-meta {
  font-size: 0.75rem;
  color: var(--text-muted, #64748b);
}

.line-qty {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--text-muted, #64748b);
}

.line-prices {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 0.2rem 0.75rem;
  font-size: 0.78rem;
  color: var(--text-muted, #64748b);
}

.line-base {
  text-align: left;
  direction: ltr;
}

.line-fee {
  grid-column: 1;
}

.line-payable {
  grid-column: 2;
  grid-row: 1 / span 3;
  align-self: center;
  font-size: 0.95rem;
  color: var(--brand-600, #e83d64);
  direction: ltr;
}

.summary-box {
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  overflow: hidden;
  background: var(--btn-soft-bg, #f8fafc);
}

.summary-row {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.6rem 0.85rem;
  font-size: 0.85rem;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
  color: var(--text-muted, #64748b);
}

.summary-row:last-child {
  border-bottom: none;
}

.summary-row strong {
  color: var(--text-main, #0f172a);
}

.summary-row.fee strong {
  color: #d97706;
}

.summary-row.total {
  background: rgba(227, 38, 82, 0.08);
  font-weight: 700;
}

.summary-row.total span,
.summary-row.total strong {
  color: var(--brand-600, #e83d64);
}

.people-control {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1rem;
}

.step-btn {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  cursor: pointer;
}

.step-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.people-value {
  min-width: 90px;
  text-align: center;
}

.people-number {
  display: block;
  font-size: 1.8rem;
  font-weight: 800;
  color: var(--text-main, #0f172a);
}

.people-label {
  font-size: 0.78rem;
  color: var(--text-muted, #64748b);
}

.quick-people {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  justify-content: center;
}

.people-chip {
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
  border-radius: 10px;
  padding: 0.35rem 0.7rem;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.people-chip.active,
.people-chip:hover {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-600, #e83d64);
}

.highlight-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1rem;
  border-radius: 10px;
  background: rgba(22, 163, 74, 0.1);
  border: 1px solid rgba(22, 163, 74, 0.2);
  color: #15803d;
}

.highlight-card strong {
  font-size: 1.2rem;
}

.share-item {
  display: flex;
  justify-content: space-between;
  padding: 0.55rem 0.75rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  font-size: 0.85rem;
}

.select-toolbar {
  display: flex;
  gap: 0.5rem;
}

.toolbar-btn {
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--btn-soft-bg, #f8fafc);
  border-radius: 10px;
  padding: 0.4rem 0.7rem;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.select-item {
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.7rem 0.75rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  cursor: pointer;
  transition: border-color 0.12s ease, background 0.12s ease;
}

.select-item.selected {
  border-color: var(--brand-500, #e32652);
  background: rgba(227, 38, 82, 0.06);
}

.select-check {
  color: var(--text-muted, #64748b);
  font-size: 1.1rem;
}

.select-item.selected .select-check {
  color: var(--brand-600, #e83d64);
}

.select-title {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  font-size: 0.88rem;
}

.select-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin-top: 0.2rem;
  font-size: 0.74rem;
  color: var(--text-muted, #64748b);
}

.select-price {
  color: var(--brand-600, #e83d64);
  font-size: 0.88rem;
  white-space: nowrap;
}

.split-actions {
  display: grid;
  grid-template-columns: 1fr 1.4fr;
  gap: 0.5rem;
  padding-top: 0.25rem;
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
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
  border: 1px solid var(--panel-border, #e2e8f0);
}

.btn-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  background: var(--brand-500, #e32652);
  color: #fff;
}

.btn-primary:hover:not(:disabled) {
  background: var(--brand-600, #e83d64);
}

.btn-primary:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

@media (max-width: 480px) {
  .mode-tab {
    font-size: 0.68rem;
  }

  .split-actions {
    grid-template-columns: 1fr;
  }
}
</style>
