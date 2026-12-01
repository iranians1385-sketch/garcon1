<template>
  <div class="oa-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="oa-hero">
      <div>
        <h1>{{ labels.title || 'حساب‌های باز' }}</h1>
        <p class="oa-subtitle">{{ labels.subtitle || 'بدهی مشتریان و تسویه بعدی' }}</p>
      </div>
    </section>

    <UiCard v-if="restaurants.length" class="oa-filter-card">
      <div class="oa-filters">
        <div class="oa-field" v-if="restaurants.length > 1">
          <label>{{ labels.restaurant || 'مجموعه' }}</label>
          <UiSelect v-model="form.restaurant_id" @update:modelValue="changeRestaurant">
            <option v-for="r in restaurants" :key="r.id" :value="String(r.id)">{{ r.title }}</option>
          </UiSelect>
        </div>
        <div class="oa-field grow">
          <label>{{ labels.search || 'جستجو' }}</label>
          <div class="oa-search" :class="{ focused: searchFocused, filled: Boolean(form.q) }">
            <i class="bx bx-search oa-search-icon" aria-hidden="true"></i>
            <input
              v-model="form.q"
              type="search"
              class="oa-search-input"
              :placeholder="labels.searchPlaceholder || 'نام یا موبایل…'"
              autocomplete="off"
              enterkeyhint="search"
              @focus="searchFocused = true"
              @blur="searchFocused = false"
              @keydown.escape.prevent="clearSearch"
            />
            <span v-if="searchBusy" class="oa-search-spinner" aria-hidden="true"></span>
            <button
              v-else-if="form.q"
              type="button"
              class="oa-search-clear"
              aria-label="پاک کردن جستجو"
              @mousedown.prevent="clearSearch"
            >
              <i class="bx bx-x"></i>
            </button>
          </div>
          <p v-if="hasSearchQuery" class="oa-search-meta">
            <template v-if="filteredCustomers.length">
              {{ formatNumber(filteredCustomers.length) }} از {{ formatNumber(customers.length) }} مشتری
            </template>
            <template v-else>
              نتیجه‌ای برای «{{ form.q.trim() }}» پیدا نشد
            </template>
          </p>
        </div>
      </div>
    </UiCard>

    <section v-if="summary" class="oa-summary-grid">
      <UiCard class="oa-summary-card">
        <div class="oa-summary-icon"><i class="bx bx-wallet"></i></div>
        <div>
          <span>{{ labels.totalBalance || 'جمع مانده' }}</span>
          <strong>{{ summary.total_balance_formatted }}</strong>
        </div>
      </UiCard>
      <UiCard class="oa-summary-card">
        <div class="oa-summary-icon soft"><i class="bx bx-user"></i></div>
        <div>
          <span>{{ labels.debtors || 'مشتری بدهکار' }}</span>
          <strong>{{ formatNumber(summary.debtor_customers) }}</strong>
        </div>
      </UiCard>
      <UiCard class="oa-summary-card">
        <div class="oa-summary-icon soft"><i class="bx bx-receipt"></i></div>
        <div>
          <span>{{ labels.openOrders || 'سفارش باز' }}</span>
          <strong>{{ formatNumber(summary.open_orders) }}</strong>
        </div>
      </UiCard>
    </section>

    <div class="oa-layout" v-if="restaurantId">
      <UiCard class="oa-list-card">
        <div class="oa-list-head">
          <h2>{{ labels.customers || 'مشتریان بدهکار' }}</h2>
          <span v-if="customers.length" class="oa-list-count">{{ formatNumber(filteredCustomers.length) }}</span>
        </div>
        <div v-if="filteredCustomers.length" class="oa-table-wrap" :class="{ dimmed: searchBusy }">
          <table class="oa-table">
            <thead>
              <tr>
                <th>نام</th>
                <th>موبایل</th>
                <th>{{ labels.balance || 'مانده' }}</th>
                <th>سفارش‌ها</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="c in filteredCustomers"
                :key="c.id"
                :class="{ active: Number(selectedCustomer?.id) === Number(c.id) }"
                @click="selectCustomer(c.id)"
              >
                <td data-label="نام">
                  <span v-html="highlightMatch(c.name || '—', form.q)"></span>
                </td>
                <td class="mono" data-label="موبایل">
                  <span v-html="highlightMatch(c.phone, form.q)"></span>
                </td>
                <td class="mono" data-label="مانده">{{ c.balance_formatted }}</td>
                <td class="mono" data-label="سفارش‌ها">{{ formatNumber(c.open_orders) }}</td>
                <td>
                  <button type="button" class="oa-link" @click.stop="selectCustomer(c.id)">جزئیات</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="oa-empty">
          <i :class="hasSearchQuery ? 'bx bx-search-alt' : 'bx bx-book-open'"></i>
          <p>{{ emptyListMessage }}</p>
          <button v-if="hasSearchQuery" type="button" class="oa-btn ghost" @click="clearSearch">
            پاک کردن جستجو
          </button>
        </div>
      </UiCard>

      <UiCard v-if="detail" class="oa-detail-card">
        <div class="oa-detail-head">
          <div>
            <h2>{{ detail.customer.name || 'مشتری' }}</h2>
            <p class="mono">{{ detail.customer.phone }}</p>
          </div>
          <div class="oa-detail-balance">
            <span>{{ labels.balance || 'مانده' }}</span>
            <strong>{{ detail.customer.balance_formatted }}</strong>
          </div>
        </div>

        <form v-if="detail.customer.balance > 0" class="oa-settle-form" @submit.prevent="submitSettle">
          <h3>{{ labels.settle || 'ثبت تسویه' }}</h3>
          <div class="oa-settle-grid">
            <label>
              <span>{{ labels.amount || 'مبلغ' }}</span>
              <input
                v-model="settleForm.amountText"
                type="text"
                inputmode="numeric"
                class="oa-input"
                dir="ltr"
                placeholder="مبلغ"
              />
            </label>
            <label>
              <span>{{ labels.method || 'روش دریافت' }}</span>
              <select v-model="settleForm.method" class="oa-input">
                <option v-for="m in settlementMethods" :key="m.key" :value="m.key">{{ m.label }}</option>
              </select>
            </label>
            <label class="full">
              <span>{{ labels.note || 'یادداشت (اختیاری)' }}</span>
              <input v-model="settleForm.note" type="text" class="oa-input" maxlength="500" />
            </label>
          </div>
          <div class="oa-settle-actions">
            <button type="button" class="oa-btn ghost" @click="fillFullBalance">کل مانده</button>
            <UiButton type="submit" :disabled="settling || settleAmount <= 0">
              {{ settling ? '...' : (labels.settle || 'ثبت تسویه') }}
            </UiButton>
          </div>
        </form>

        <section class="oa-section">
          <h3>{{ labels.charges || 'بدهی‌ها' }}</h3>
          <div v-if="detail.charges.length" class="oa-mini-list">
            <div v-for="charge in detail.charges" :key="charge.id" class="oa-mini-row">
              <div>
                <strong>{{ labels.order || 'سفارش' }} #{{ charge.order_id }}</strong>
                <span class="muted">{{ charge.status_label }} · {{ charge.created_at_formatted || '—' }}</span>
              </div>
              <div class="oa-mini-amounts">
                <span>مانده {{ charge.remaining_formatted }}</span>
                <span class="muted">از {{ charge.amount_formatted }}</span>
              </div>
            </div>
          </div>
          <p v-else class="muted">بدهی ثبت‌شده‌ای نیست.</p>
        </section>

        <section class="oa-section">
          <h3>{{ labels.settlements || 'تسویه‌ها' }}</h3>
          <div v-if="detail.settlements.length" class="oa-mini-list">
            <div v-for="row in detail.settlements" :key="row.id" class="oa-mini-row">
              <div>
                <strong>{{ row.method_label }}</strong>
                <span class="muted">{{ row.created_at_formatted || '—' }}</span>
              </div>
              <div class="oa-mini-amounts">
                <span>{{ row.amount_formatted }}</span>
              </div>
            </div>
          </div>
          <p v-else class="muted">هنوز تسویه‌ای ثبت نشده.</p>
        </section>
      </UiCard>

      <UiCard v-else class="oa-detail-card oa-detail-placeholder">
        <i class="bx bx-user-circle"></i>
        <p>یک مشتری را از لیست انتخاب کنید تا جزئیات و تسویه را ببینید.</p>
      </UiCard>
    </div>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import axios from 'axios';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { useToast } from '../../../composables/useToast';

const props = defineProps({
  restaurants: { type: Array, default: () => [] },
  restaurantId: { type: [Number, String, null], default: null },
  summary: { type: Object, default: null },
  customers: { type: Array, default: () => [] },
  selectedCustomer: { type: Object, default: null },
  detail: { type: Object, default: null },
  search: { type: String, default: '' },
  settlementMethods: { type: Array, default: () => [] },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();

const form = reactive({
  restaurant_id: props.restaurantId ? String(props.restaurantId) : '',
  q: props.search || '',
});

const settleForm = reactive({
  amountText: '',
  method: props.settlementMethods[0]?.key || 'cash',
  note: '',
});

const settling = ref(false);
const searchFocused = ref(false);
const searchBusy = ref(false);
const liveQuery = ref(String(props.search || '').trim());
let searchTimer = null;

const toEnglishDigits = (value) => String(value ?? '')
  .replace(/[۰-۹]/g, (digit) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
  .replace(/[٠-٩]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)));

const escapeHtml = (value) => String(value ?? '')
  .replace(/&/g, '&amp;')
  .replace(/</g, '&lt;')
  .replace(/>/g, '&gt;')
  .replace(/"/g, '&quot;');

const normalizeSearch = (value) => toEnglishDigits(value).trim().toLowerCase();

const customerMatches = (customer, query) => {
  const q = normalizeSearch(query);
  if (!q) return true;

  const name = normalizeSearch(customer?.name || '');
  const phone = toEnglishDigits(customer?.phone || '');
  const digitQuery = q.replace(/\D+/g, '');

  if (name && name.includes(q)) return true;
  if (phone && phone.toLowerCase().includes(q)) return true;
  if (digitQuery.length >= 2) {
    const phoneDigits = phone.replace(/\D+/g, '');
    if (phoneDigits.includes(digitQuery)) return true;
  }

  return false;
};

const highlightMatch = (text, query) => {
  const raw = String(text ?? '');
  const q = normalizeSearch(query);
  if (!q || !raw) return escapeHtml(raw);

  const source = toEnglishDigits(raw);
  const lower = source.toLowerCase();
  const digitQuery = q.replace(/\D+/g, '');
  let start = lower.indexOf(q);

  if (start < 0 && digitQuery.length >= 2) {
    const onlyDigits = source.replace(/\D+/g, '');
    const digitStart = onlyDigits.indexOf(digitQuery);
    if (digitStart >= 0) {
      // Map digit index back to source index approximately by scanning.
      let seen = 0;
      for (let i = 0; i < source.length; i += 1) {
        if (/\d/.test(source[i])) {
          if (seen === digitStart) {
            start = i;
            break;
          }
          seen += 1;
        }
      }
      if (start >= 0) {
        const escaped = escapeHtml(raw);
        // Fallback: highlight whole phone when digit match maps poorly
        return `<mark>${escaped}</mark>`;
      }
    }
  }

  if (start < 0) return escapeHtml(raw);

  const end = start + q.length;
  const before = escapeHtml(source.slice(0, start));
  const match = escapeHtml(source.slice(start, end));
  const after = escapeHtml(source.slice(end));
  return `${before}<mark>${match}</mark>${after}`;
};

const hasSearchQuery = computed(() => Boolean(String(liveQuery.value || '').trim()));

const filteredCustomers = computed(() => {
  const list = Array.isArray(props.customers) ? props.customers : [];
  if (!hasSearchQuery.value) return list;
  return list.filter((customer) => customerMatches(customer, liveQuery.value));
});

const emptyListMessage = computed(() => {
  if (hasSearchQuery.value) {
    return `نتیجه‌ای برای «${String(liveQuery.value).trim()}» پیدا نشد.`;
  }
  return props.labels.empty || 'مانده حساب بازی وجود ندارد.';
});

watch(
  () => props.restaurantId,
  (id) => {
    form.restaurant_id = id ? String(id) : '';
  }
);

watch(
  () => props.search,
  (q) => {
    if (!searchFocused.value) {
      form.q = q || '';
      liveQuery.value = String(q || '').trim();
    }
  }
);

watch(
  () => form.q,
  (value) => {
    searchBusy.value = true;
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      liveQuery.value = String(value || '').trim();
      searchBusy.value = false;
    }, 180);
  }
);

watch(
  () => props.selectedCustomer?.id,
  () => {
    settleForm.amountText = '';
    settleForm.note = '';
    settleForm.method = props.settlementMethods[0]?.key || 'cash';
  }
);

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
});

const parseAmount = (value) => {
  const digits = String(value ?? '')
    .replace(/[۰-۹]/g, (digit) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
    .replace(/[٠-٩]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)))
    .replace(/[^\d]/g, '');
  return digits ? parseInt(digits, 10) : 0;
};

const settleAmount = computed(() => parseAmount(settleForm.amountText));

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

const clearSearch = () => {
  form.q = '';
  liveQuery.value = '';
  searchBusy.value = false;
  if (searchTimer) clearTimeout(searchTimer);
};

const changeRestaurant = () => {
  const params = {};
  if (form.restaurant_id) params.restaurant_id = form.restaurant_id;
  Inertia.get(route('open-accounts.index'), params, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const selectCustomer = (customerId) => {
  const params = {
    restaurant_id: form.restaurant_id || props.restaurantId,
    customer_id: customerId,
  };
  Inertia.get(route('open-accounts.index'), params, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const fillFullBalance = () => {
  const balance = Number(props.detail?.customer?.balance || 0);
  settleForm.amountText = balance > 0 ? balance.toLocaleString('en-US') : '';
};

const submitSettle = async () => {
  if (!props.selectedCustomer?.id || settleAmount.value <= 0 || settling.value) return;
  settling.value = true;
  try {
    const url = route('open-accounts.settle', { customer: props.selectedCustomer.id });
    const response = await axios.post(url, {
      amount: settleAmount.value,
      method: settleForm.method,
      note: settleForm.note || null,
    });
    if (!response.data?.success) {
      throw new Error(response.data?.message || 'خطا در ثبت تسویه');
    }
    showToast('success', response.data.message || 'تسویه ثبت شد');
    Inertia.reload({ preserveScroll: true });
  } catch (error) {
    showToast('error', error.response?.data?.message || error.message || 'خطا در ثبت تسویه');
  } finally {
    settling.value = false;
  }
};
</script>

<style scoped>
.oa-page {
  display: grid;
  gap: 1rem;
  padding: 0.25rem 0 1.5rem;
}

.oa-hero h1 {
  margin: 0;
  font-size: 1.35rem;
}

.oa-subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #585959);
  font-size: 0.9rem;
}

.oa-filter-card,
.oa-list-card,
.oa-detail-card {
  padding: 1rem;
}

.oa-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: end;
}

.oa-field {
  display: grid;
  gap: 0.35rem;
  min-width: 10rem;
}

.oa-field.grow {
  flex: 1;
  min-width: 14rem;
}

.oa-field label {
  font-size: 0.8rem;
  color: var(--text-muted, #585959);
}

.oa-search {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.35rem;
  min-height: 2.7rem;
  padding: 0 0.65rem 0 0.55rem;
  border: 1px solid var(--panel-border, #dfdfdf);
  border-radius: 12px;
  background: var(--panel-bg, #fff);
  transition: border-color 0.16s ease, box-shadow 0.16s ease;
}

.oa-search.focused,
.oa-search.filled {
  border-color: rgba(227, 38, 82, 0.55);
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.12);
}

.oa-search-icon {
  color: var(--text-muted, #585959);
  font-size: 1.15rem;
  flex-shrink: 0;
}

.oa-search.focused .oa-search-icon {
  color: #e32652;
}

.oa-search-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  color: var(--text-main, #1d1d1d);
  font: inherit;
  font-size: 0.92rem;
  padding: 0.55rem 0.15rem;
}

.oa-search-input::-webkit-search-cancel-button {
  display: none;
}

.oa-search-clear {
  width: 1.7rem;
  height: 1.7rem;
  border: none;
  border-radius: 999px;
  background: rgba(0, 0, 0, 0.06);
  color: var(--text-muted, #585959);
  display: grid;
  place-items: center;
  cursor: pointer;
  flex-shrink: 0;
}

.oa-search-clear:hover {
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
}

.oa-search-spinner {
  width: 1rem;
  height: 1rem;
  border-radius: 50%;
  border: 2px solid rgba(227, 38, 82, 0.2);
  border-top-color: #e32652;
  animation: oa-spin 0.7s linear infinite;
  flex-shrink: 0;
}

@keyframes oa-spin {
  to { transform: rotate(360deg); }
}

.oa-search-meta {
  margin: 0.15rem 0 0;
  font-size: 0.75rem;
  color: var(--text-muted, #585959);
}

.oa-list-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.75rem;
}

.oa-list-head h2 {
  margin: 0;
}

.oa-list-count {
  min-width: 1.6rem;
  padding: 0.15rem 0.5rem;
  border-radius: 999px;
  background: rgba(227, 38, 82, 0.1);
  color: #e32652;
  font-size: 0.78rem;
  font-weight: 700;
  text-align: center;
}

.oa-table-wrap.dimmed {
  opacity: 0.72;
  transition: opacity 0.15s ease;
}

.oa-table tbody tr {
  cursor: pointer;
  transition: background 0.12s ease;
}

.oa-table tbody tr:hover {
  background: rgba(227, 38, 82, 0.04);
}

.oa-table :deep(mark) {
  background: rgba(227, 38, 82, 0.18);
  color: inherit;
  border-radius: 3px;
  padding: 0 0.1em;
}

.oa-summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.oa-summary-card {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  padding: 1rem;
}

.oa-summary-card span {
  display: block;
  font-size: 0.8rem;
  color: var(--text-muted, #585959);
}

.oa-summary-card strong {
  font-size: 1.1rem;
}

.oa-summary-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
  font-size: 1.2rem;
}

.oa-summary-icon.soft {
  background: rgba(0, 0, 0, 0.06);
  color: #444;
}

.oa-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  gap: 0.85rem;
  align-items: start;
}

.oa-list-card h2,
.oa-detail-card h2,
.oa-section h3,
.oa-settle-form h3 {
  margin: 0 0 0.75rem;
  font-size: 1rem;
}

.oa-list-head h2 {
  margin: 0;
}

.oa-table-wrap {
  overflow-x: auto;
}

.oa-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}

.oa-table th,
.oa-table td {
  padding: 0.65rem 0.4rem;
  border-bottom: 1px solid var(--panel-border, #e8e8e8);
  text-align: right;
}

.oa-table tr.active {
  background: rgba(227, 38, 82, 0.06);
}

.oa-link {
  border: none;
  background: transparent;
  color: #e32652;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.oa-empty,
.oa-detail-placeholder {
  display: grid;
  justify-items: center;
  gap: 0.5rem;
  padding: 2rem 1rem;
  text-align: center;
  color: var(--text-muted, #585959);
}

.oa-empty i,
.oa-detail-placeholder i {
  font-size: 2rem;
}

.oa-detail-head {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.oa-detail-head p {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #585959);
}

.oa-detail-balance {
  text-align: left;
}

.oa-detail-balance span {
  display: block;
  font-size: 0.75rem;
  color: var(--text-muted, #585959);
}

.oa-detail-balance strong {
  color: #e32652;
  font-size: 1.15rem;
}

.oa-settle-form {
  display: grid;
  gap: 0.75rem;
  padding: 0.85rem;
  border-radius: 12px;
  background: rgba(227, 38, 82, 0.05);
  border: 1px solid rgba(227, 38, 82, 0.18);
  margin-bottom: 1rem;
}

.oa-settle-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.55rem;
}

.oa-settle-grid label {
  display: grid;
  gap: 0.3rem;
  font-size: 0.78rem;
  color: var(--text-muted, #585959);
}

.oa-settle-grid label.full {
  grid-column: 1 / -1;
}

.oa-input {
  width: 100%;
  border: 1px solid var(--panel-border, #dfdfdf);
  background: var(--panel-bg, #fff);
  border-radius: 10px;
  padding: 0.55rem 0.65rem;
  font: inherit;
}

.oa-settle-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  align-items: center;
}

.oa-btn.ghost {
  border: 1px solid var(--panel-border, #dfdfdf);
  background: transparent;
  border-radius: 10px;
  padding: 0.55rem 0.8rem;
  font: inherit;
  cursor: pointer;
}

.oa-section {
  margin-top: 1rem;
}

.oa-mini-list {
  display: grid;
  gap: 0.45rem;
}

.oa-mini-row {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.65rem 0.7rem;
  border-radius: 10px;
  background: rgba(0, 0, 0, 0.03);
}

.oa-mini-row strong {
  display: block;
  font-size: 0.88rem;
}

.oa-mini-row .muted,
.muted {
  color: var(--text-muted, #585959);
  font-size: 0.78rem;
}

.oa-mini-amounts {
  text-align: left;
  display: grid;
  gap: 0.15rem;
  font-size: 0.85rem;
}

.mono {
  font-variant-numeric: tabular-nums;
  direction: ltr;
  unicode-bidi: plaintext;
}

@media (max-width: 900px) {
  .oa-summary-grid,
  .oa-layout,
  .oa-settle-grid {
    grid-template-columns: 1fr;
  }
}
</style>
