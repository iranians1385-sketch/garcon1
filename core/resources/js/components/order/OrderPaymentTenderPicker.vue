<template>
  <section class="tender-picker">
    <div class="tender-head">
      <h5>نحوه دریافت</h5>
      <strong>{{ formatAmount(payable) }}</strong>
    </div>

    <p v-if="payable <= 0" class="tender-hint">مبلغی برای دریافت نیست.</p>

    <template v-else>
      <div class="method-row">
        <button
          v-for="method in methods"
          :key="method.key"
          type="button"
          :class="['method-chip', { active: !splitMode && selectedMethod === method.key }]"
          @click="selectFullAmount(method.key)"
        >
          <i :class="method.icon"></i>
          {{ method.label }}
        </button>
      </div>

      <button type="button" class="split-toggle" @click="toggleSplit">
        {{ splitMode ? 'یک روش برای کل مبلغ' : 'تقسیم پرداخت' }}
      </button>

      <div v-if="splitMode" class="split-rows">
        <div v-for="(row, index) in rows" :key="row.key" class="split-row">
          <select v-model="row.method" class="method-select" @change="emitChange">
            <option v-for="method in methods" :key="method.key" :value="method.key">
              {{ method.label }}
            </option>
          </select>
          <input
            :value="row.amountText"
            class="amount-input"
            inputmode="numeric"
            placeholder="مبلغ"
            @input="onAmountInput(index, $event.target.value)"
          />
          <button
            type="button"
            class="remove-row"
            :disabled="rows.length === 1"
            aria-label="حذف ردیف"
            @click="removeRow(index)"
          >
            ×
          </button>
        </div>
        <button type="button" class="add-row" @click="addRow">افزودن روش</button>
      </div>

      <div v-if="needsCustomer" class="open-account-box">
        <p class="open-account-title">
          <i class="fa-solid fa-book-open"></i>
          مشخصات مشتری برای حساب باز
        </p>
        <div class="open-account-fields">
          <label>
            <span>نام مشتری</span>
            <input
              v-model="customerName"
              type="text"
              autocomplete="name"
              placeholder="مثلاً علی رضایی"
              @input="onCustomerChange"
            />
          </label>
          <label>
            <span>موبایل</span>
            <input
              v-model="customerPhone"
              type="tel"
              inputmode="tel"
              autocomplete="tel"
              placeholder="09xxxxxxxxx"
              dir="ltr"
              @input="onPhoneInput"
            />
          </label>
        </div>
        <p v-if="lookupLoading" class="open-account-hint">در حال جستجو…</p>
        <p v-else-if="lookupCustomer" class="open-account-hint ok">
          مشتری پیدا شد
          <template v-if="lookupCustomer.name"> — {{ lookupCustomer.name }}</template>
          · مانده فعلی: {{ formatAmount(lookupCustomer.balance) }}
        </p>
        <p v-else-if="phoneLooksComplete && !lookupLoading" class="open-account-hint">
          مشتری جدید ثبت می‌شود.
        </p>
        <p v-if="customerError" class="open-account-hint bad">{{ customerError }}</p>
      </div>

      <p :class="['balance', balanceClass]">{{ balanceText }}</p>
    </template>
  </section>
</template>

<script>
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import { formatOrderAmount } from '../../composables/useOrderPayment';

const METHODS = [
  { key: 'cash', label: 'نقدی', icon: 'fa-solid fa-money-bill-wave' },
  { key: 'card_transfer', label: 'کارت به کارت', icon: 'fa-solid fa-money-bill-transfer' },
  { key: 'pos', label: 'دستگاه پوز', icon: 'fa-solid fa-credit-card' },
  { key: 'open_account', label: 'حساب باز', icon: 'fa-solid fa-book-open' },
];

let rowKey = 0;

function parseToman(value) {
  const digits = String(value ?? '')
    .replace(/[۰-۹]/g, (digit) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
    .replace(/[٠-٩]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)))
    .replace(/[^\d]/g, '');

  if (!digits) return 0;
  return parseInt(digits, 10);
}

function toEnglishDigits(value) {
  return String(value ?? '')
    .replace(/[۰-۹]/g, (digit) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
    .replace(/[٠-٩]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)));
}

function formatInput(amount) {
  const value = Number(amount || 0);
  return value > 0 ? value.toLocaleString('en-US') : '';
}

function normalizeIranianMobile(value) {
  let digits = toEnglishDigits(value).replace(/[^\d]/g, '');
  if (digits.startsWith('0098')) digits = digits.slice(4);
  if (digits.startsWith('98') && digits.length === 12) digits = digits.slice(2);
  if (digits.startsWith('9') && digits.length === 10) digits = `0${digits}`;
  if (/^09\d{9}$/.test(digits)) return digits;
  return '';
}

export default {
  name: 'OrderPaymentTenderPicker',
  props: {
    payable: { type: Number, default: 0 },
    currencySign: { type: String, default: '' },
    initialTenders: { type: Array, default: () => [] },
    initialCustomerName: { type: String, default: '' },
    initialCustomerPhone: { type: String, default: '' },
    restaurantId: { type: [Number, String], default: null },
    lookupUrl: { type: String, default: '' },
  },
  emits: ['change'],
  setup(props, { emit }) {
    const methods = METHODS;
    const splitMode = ref(false);
    const selectedMethod = ref('');
    const rows = ref([]);
    const customerName = ref('');
    const customerPhone = ref('');
    const lookupCustomer = ref(null);
    const lookupLoading = ref(false);
    const customerError = ref('');
    let lookupTimer = null;
    let lookupSeq = 0;

    const payableAmount = computed(() => Math.max(0, Math.round(Number(props.payable || 0))));

    const splitSum = computed(() => rows.value.reduce((sum, row) => sum + parseToman(row.amountText), 0));

    const remainder = computed(() => payableAmount.value - splitSum.value);

    const tenders = computed(() => {
      if (payableAmount.value <= 0) return [];
      if (!splitMode.value) {
        if (!selectedMethod.value) return [];
        return [{ method: selectedMethod.value, amount: payableAmount.value }];
      }

      return rows.value
        .map((row) => ({
          method: row.method,
          amount: parseToman(row.amountText),
        }))
        .filter((row) => row.method && row.amount > 0);
    });

    const needsCustomer = computed(() => tenders.value.some((row) => row.method === 'open_account'));

    const phoneLooksComplete = computed(() => Boolean(normalizeIranianMobile(customerPhone.value)));

    const customerValid = computed(() => {
      if (!needsCustomer.value) return true;
      const name = String(customerName.value || '').trim();
      if (!name || name === 'بدون اطلاعات مشتری') return false;
      return Boolean(normalizeIranianMobile(customerPhone.value));
    });

    const openAccountPayload = computed(() => {
      if (!needsCustomer.value) return null;
      return {
        customer_name: String(customerName.value || '').trim(),
        phone: normalizeIranianMobile(customerPhone.value) || String(customerPhone.value || '').trim(),
      };
    });

    const valid = computed(() => {
      if (payableAmount.value <= 0) return true;
      if (!splitMode.value) {
        return Boolean(selectedMethod.value) && customerValid.value;
      }
      if (!rows.value.length) return false;
      const complete = rows.value.every((row) => row.method && parseToman(row.amountText) > 0);
      return complete && remainder.value === 0 && customerValid.value;
    });

    const balanceText = computed(() => {
      if (!splitMode.value) {
        if (!selectedMethod.value) {
          return 'یک روش را انتخاب کنید، یا پرداخت را تقسیم کنید.';
        }
        if (selectedMethod.value === 'open_account') {
          return 'کل مبلغ روی حساب باز مشتری ثبت می‌شود.';
        }
        return 'کل مبلغ با همین روش ثبت می‌شود.';
      }
      if (remainder.value === 0) return 'جمع روش‌ها با مبلغ قابل دریافت برابر است.';
      if (remainder.value > 0) return `باقیمانده: ${formatAmount(remainder.value)}`;
      return `اضافه: ${formatAmount(Math.abs(remainder.value))}`;
    });

    const balanceClass = computed(() => {
      if (!splitMode.value) return selectedMethod.value && customerValid.value ? 'ok' : '';
      if (remainder.value === 0 && customerValid.value) return 'ok';
      return 'bad';
    });

    const formatAmount = (amount) => formatOrderAmount(amount, props.currencySign);

    const emitChange = () => {
      if (needsCustomer.value && !customerValid.value) {
        const name = String(customerName.value || '').trim();
        if (!name || name === 'بدون اطلاعات مشتری') {
          customerError.value = 'نام مشتری الزامی است.';
        } else if (!normalizeIranianMobile(customerPhone.value)) {
          customerError.value = 'موبایل معتبر ایرانی وارد کنید.';
        } else {
          customerError.value = '';
        }
      } else {
        customerError.value = '';
      }

      emit('change', {
        tenders: tenders.value,
        valid: valid.value,
        open_account: openAccountPayload.value,
      });
    };

    const blankRow = (method = 'cash', amount = 0) => ({
      key: `tender-${rowKey += 1}`,
      method,
      amountText: formatInput(amount),
    });

    const seedCustomer = () => {
      const name = String(props.initialCustomerName || '').trim();
      customerName.value = name === 'بدون اطلاعات مشتری' ? '' : name;
      customerPhone.value = String(props.initialCustomerPhone || '').trim();
      lookupCustomer.value = null;
    };

    const applyInitial = () => {
      const initial = (props.initialTenders || []).filter((row) => row?.method && Number(row.amount) > 0);
      const singleFull = initial.length === 1 && Number(initial[0].amount) === payableAmount.value;

      seedCustomer();

      if (payableAmount.value <= 0 || initial.length === 0) {
        splitMode.value = false;
        selectedMethod.value = '';
        rows.value = [blankRow('cash', payableAmount.value)];
        emitChange();
        return;
      }

      if (singleFull) {
        splitMode.value = false;
        selectedMethod.value = initial[0].method;
        rows.value = [blankRow(initial[0].method, payableAmount.value)];
        emitChange();
        return;
      }

      splitMode.value = true;
      selectedMethod.value = '';
      rows.value = initial.map((row) => blankRow(row.method, Number(row.amount)));
      emitChange();
    };

    const selectFullAmount = (method) => {
      splitMode.value = false;
      selectedMethod.value = method;
      emitChange();
    };

    const toggleSplit = () => {
      if (splitMode.value) {
        splitMode.value = false;
        if (!selectedMethod.value) selectedMethod.value = rows.value[0]?.method || '';
        emitChange();
        return;
      }

      splitMode.value = true;
      const method = selectedMethod.value || 'cash';
      rows.value = [blankRow(method, payableAmount.value)];
      emitChange();
    };

    const addRow = () => {
      const used = new Set(rows.value.map((row) => row.method));
      const next = methods.find((method) => !used.has(method.key)) || methods[0];
      rows.value.push(blankRow(next.key, Math.max(0, remainder.value)));
      emitChange();
    };

    const removeRow = (index) => {
      if (rows.value.length === 1) return;
      rows.value.splice(index, 1);
      emitChange();
    };

    const onAmountInput = (index, value) => {
      const amount = parseToman(value);
      rows.value[index].amountText = amount > 0 ? formatInput(amount) : '';
      emitChange();
    };

    const onCustomerChange = () => {
      emitChange();
    };

    const runLookup = async () => {
      const phone = normalizeIranianMobile(customerPhone.value);
      if (!phone || !props.lookupUrl || !props.restaurantId) {
        lookupCustomer.value = null;
        return;
      }

      const seq = ++lookupSeq;
      lookupLoading.value = true;
      try {
        const response = await axios.get(props.lookupUrl, {
          params: {
            restaurant_id: props.restaurantId,
            phone,
          },
        });
        if (seq !== lookupSeq) return;
        if (response.data?.found && response.data?.customer) {
          lookupCustomer.value = response.data.customer;
          if (!String(customerName.value || '').trim() && response.data.customer.name) {
            customerName.value = response.data.customer.name;
          }
        } else {
          lookupCustomer.value = null;
        }
      } catch (_) {
        if (seq === lookupSeq) lookupCustomer.value = null;
      } finally {
        if (seq === lookupSeq) lookupLoading.value = false;
        emitChange();
      }
    };

    const onPhoneInput = () => {
      emitChange();
      if (lookupTimer) clearTimeout(lookupTimer);
      lookupTimer = setTimeout(runLookup, 350);
    };

    watch(() => props.payable, applyInitial, { immediate: true });
    watch(
      () => [props.initialCustomerName, props.initialCustomerPhone],
      () => {
        if (!needsCustomer.value) {
          seedCustomer();
        }
      }
    );

    return {
      methods,
      splitMode,
      selectedMethod,
      rows,
      balanceText,
      balanceClass,
      formatAmount,
      selectFullAmount,
      toggleSplit,
      addRow,
      removeRow,
      onAmountInput,
      emitChange,
      needsCustomer,
      customerName,
      customerPhone,
      lookupCustomer,
      lookupLoading,
      customerError,
      phoneLooksComplete,
      onCustomerChange,
      onPhoneInput,
    };
  },
};
</script>

<style scoped>
.tender-picker {
  display: grid;
  gap: 0.65rem;
  padding-top: 0.15rem;
}

.tender-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.75rem;
}

.tender-head h5 {
  margin: 0;
  font-size: 0.92rem;
  color: var(--text-main, #1d1d1d);
}

.tender-head strong {
  font-size: 0.85rem;
  color: var(--brand-600, #e83d64);
}

.tender-hint,
.balance {
  margin: 0;
  font-size: 0.78rem;
  line-height: 1.6;
  color: var(--text-muted, #585959);
}

.balance.ok {
  color: #15803d;
}

.balance.bad {
  color: #b45309;
}

.method-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.4rem;
}

.method-chip,
.split-toggle,
.add-row {
  border: 1px solid var(--panel-border, #dfdfdf);
  background: var(--btn-soft-bg, #f8f8f8);
  color: var(--text-main, #1d1d1d);
  border-radius: 10px;
  font: inherit;
  cursor: pointer;
}

.method-chip {
  display: grid;
  justify-items: center;
  gap: 0.3rem;
  padding: 0.55rem 0.3rem;
  font-size: 0.72rem;
  font-weight: 700;
}

.method-chip.active {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-600, #e83d64);
}

.split-toggle,
.add-row {
  justify-self: start;
  padding: 0.35rem 0.7rem;
  font-size: 0.75rem;
  font-weight: 700;
}

.split-rows {
  display: grid;
  gap: 0.45rem;
}

.split-row {
  display: grid;
  grid-template-columns: 1.2fr 1fr auto;
  gap: 0.4rem;
}

.method-select,
.amount-input {
  width: 100%;
  border: 1px solid var(--panel-border, #dfdfdf);
  background: var(--panel-bg, #fff);
  color: var(--text-main, #1d1d1d);
  border-radius: 10px;
  padding: 0.55rem 0.65rem;
  font: inherit;
  font-size: 0.82rem;
}

.amount-input {
  direction: ltr;
  text-align: left;
}

.remove-row {
  width: 2.2rem;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--text-muted, #585959);
  font-size: 1.2rem;
  cursor: pointer;
}

.remove-row:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.open-account-box {
  display: grid;
  gap: 0.55rem;
  padding: 0.75rem;
  border-radius: 12px;
  border: 1px dashed var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.08));
}

.open-account-title {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--brand-600, #e83d64);
}

.open-account-fields {
  display: grid;
  gap: 0.45rem;
}

.open-account-fields label {
  display: grid;
  gap: 0.25rem;
  font-size: 0.75rem;
  color: var(--text-muted, #585959);
}

.open-account-fields input {
  width: 100%;
  border: 1px solid var(--panel-border, #dfdfdf);
  background: var(--panel-bg, #fff);
  color: var(--text-main, #1d1d1d);
  border-radius: 10px;
  padding: 0.55rem 0.65rem;
  font: inherit;
  font-size: 0.85rem;
}

.open-account-hint {
  margin: 0;
  font-size: 0.75rem;
  color: var(--text-muted, #585959);
}

.open-account-hint.ok {
  color: #15803d;
}

.open-account-hint.bad {
  color: #b45309;
}

@media (max-width: 480px) {
  .method-chip {
    font-size: 0.66rem;
  }
}
</style>
