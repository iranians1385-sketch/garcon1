<template>
  <div class="transactions-page">
    <header class="page-header">
      <div>
        <h1>{{ labels.pageTitle }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
      </div>
    </header>

    <section class="filters-card">
      <div class="filters-main">
        <div class="search-wrap" :class="{ focused: searchFocused, filled: !!searchQuery }">
          <i class="bx bx-search" aria-hidden="true"></i>
          <input
            v-model="searchQuery"
            type="search"
            class="search-input"
            :placeholder="labels.searchPlaceholder"
            @focus="searchFocused = true"
            @blur="searchFocused = false"
          />
          <button
            v-if="searchQuery"
            type="button"
            class="search-clear"
            :aria-label="labels.clearSearch"
            @click="searchQuery = ''"
          >
            <i class="bx bx-x"></i>
          </button>
        </div>

        <UiSelect
          v-model="selectedRestaurantId"
          class="filter-select"
          @update:modelValue="submitFilters"
        >
          <option value="">{{ labels.allRestaurants }}</option>
          <option
            v-for="restaurant in restaurants"
            :key="restaurant.id"
            :value="restaurant.id"
          >
            {{ restaurant.title }}
          </option>
        </UiSelect>

        <UiSelect
          v-model="selectedTransactionType"
          class="filter-select filter-select--type"
          @update:modelValue="submitFilters"
        >
          <option value="">{{ labels.allTransactions }}</option>
          <option value="sales">{{ labels.sales }}</option>
          <option value="expenses">{{ labels.expenses }}</option>
        </UiSelect>
      </div>

      <div class="filters-meta">
        <span>
          {{ paginationFrom }}–{{ paginationTo }}
          {{ labels.from }}
          {{ paginationTotal }}
          {{ labels.result }}
          <template v-if="searchQuery.trim()">
            · {{ filteredTransactions.length }} {{ labels.matched }}
          </template>
        </span>
        <button
          v-if="hasActiveFilters"
          type="button"
          class="clear-filters"
          @click="clearFilters"
        >
          <i class="bx bx-x-circle"></i>
          {{ labels.clearFilters }}
        </button>
      </div>
    </section>

    <section class="table-card">
      <div v-if="sortedTransactions.length" class="table-scroll">
        <table class="transactions-table">
          <thead>
            <tr>
              <th>
                <button type="button" class="th-sort" @click="toggleSort('id')">
                  {{ labels.id }}
                  <i :class="sortIcon('id')"></i>
                </button>
              </th>
              <th>{{ labels.restaurant }}</th>
              <th>{{ labels.columnTitle }}</th>
              <th>
                <button type="button" class="th-sort" @click="toggleSort('amount')">
                  {{ labels.price }}
                  <i :class="sortIcon('amount')"></i>
                </button>
              </th>
              <th>{{ labels.paymentMethod }}</th>
              <th>
                <button type="button" class="th-sort" @click="toggleSort('date')">
                  {{ labels.date }}
                  <i :class="sortIcon('date')"></i>
                </button>
              </th>
              <th>
                <button type="button" class="th-sort" @click="toggleSort('status')">
                  {{ labels.status }}
                  <i :class="sortIcon('status')"></i>
                </button>
              </th>
              <th class="th-actions">{{ labels.actions }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="transaction in sortedTransactions" :key="transaction.id">
              <td :data-label="labels.id">
                <button
                  type="button"
                  class="id-chip"
                  :title="labels.copyId"
                  @click="copyId(transaction.id)"
                >
                  #{{ transaction.id }}
                  <i class="bx bx-copy"></i>
                </button>
              </td>
              <td :data-label="labels.restaurant">
                <span class="restaurant-name">{{ restaurantName(transaction.post_id) }}</span>
              </td>
              <td :data-label="labels.columnTitle" class="desc-cell">
                <span :title="transaction.transaction_description || labels.noDescription">
                  {{ transaction.transaction_description || labels.noDescription }}
                </span>
              </td>
              <td :data-label="labels.price" :class="transactionAmountClass(transaction.amount)">
                {{ formatCurrency(transaction.amount) }}
              </td>
              <td :data-label="labels.paymentMethod">
                <span class="method-tag">{{ formatPaymentMethod(transaction) }}</span>
              </td>
              <td :data-label="labels.date">
                <div class="date-cell">
                  <span>{{ formatDatePart(transaction.created_at) }}</span>
                  <small>{{ formatTimePart(transaction.created_at) }}</small>
                </div>
              </td>
              <td :data-label="labels.status">
                <span :class="['status-chip', statusClass(transaction)]">
                  {{ statusLabel(transaction) }}
                </span>
              </td>
              <td :data-label="labels.actions" class="actions-cell">
                <a
                  v-if="showInvoiceLink(transaction)"
                  :href="transaction.invoice_url"
                  class="action-btn"
                  target="_blank"
                  rel="noopener"
                  :title="labels.invoice"
                >
                  <i class="bx bx-receipt"></i>
                  <span>{{ labels.invoice }}</span>
                </a>
                <span v-else class="muted-dash">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="empty-state">
        <i class="bx bx-receipt" aria-hidden="true"></i>
        <p>{{ searchQuery.trim() ? labels.noResults : labels.noData }}</p>
        <button
          v-if="searchQuery.trim() || hasActiveFilters"
          type="button"
          class="clear-filters"
          @click="clearFilters"
        >
          {{ labels.clearFilters }}
        </button>
      </div>
    </section>

    <section v-if="paginationLinks.length > 3" class="transactions-pagination">
      <nav>
        <button
          v-for="link in paginationLinks"
          :key="link.label + String(link.url)"
          :disabled="!link.url || link.active"
          type="button"
          class="page-button"
          :class="{ active: link.active }"
          @click="goToPage(link.url)"
          v-html="stripLabel(link.label)"
        />
      </nav>
    </section>

    <div v-if="copiedId" class="toast-copy" role="status">{{ labels.copied }}</div>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiSelect from '../../components/ui/UiSelect.vue';

export default {
  name: 'UserTransactions',
  layout: AppLayout,
  components: {
    UiSelect,
  },
  setup() {
    const page = usePage();
    const props = page.props.value || {};

    const restaurants = computed(() => props.restaurants || []);
    const transactions = computed(() => props.transactions?.data || []);
    const paginationLinks = computed(() => props.transactions?.links || []);
    const paginationFrom = computed(() => props.transactions?.from || 0);
    const paginationTo = computed(() => props.transactions?.to || 0);
    const paginationTotal = computed(() => props.transactions?.total || 0);

    const selectedRestaurantId = ref(props.current_restaurant?.id || '');
    const selectedTransactionType = ref(props.transaction_type || '');
    const searchQuery = ref('');
    const searchFocused = ref(false);
    const sortKey = ref('id');
    const sortDir = ref('desc');
    const copiedId = ref(false);
    let copyTimer = null;

    const labels = {
      pageTitle: props.labels?.transactionsTitle || 'تراکنش‌ها',
      subtitle: props.labels?.transactionsSubtitle || 'مرور، جستجو و مدیریت تراکنش‌ها',
      restaurant: props.labels?.restaurant || 'مجموعه',
      transactionType: props.labels?.transactionType || 'نوع تراکنش',
      allTransactions: props.labels?.allTransactions || 'همه تراکنش‌ها',
      sales: props.labels?.sales || 'فروش‌ها',
      expenses: props.labels?.expenses || 'برداشت‌ها',
      searchPlaceholder: props.labels?.searchPlaceholder || 'جستجو: شناسه، عنوان، مجموعه، روش پرداخت...',
      clearSearch: props.labels?.clearSearch || 'پاک کردن جستجو',
      allRestaurants: props.labels?.allRestaurants || 'همه مجموعه‌ها',
      id: props.labels?.id || 'شناسه',
      columnTitle: props.labels?.title || 'عنوان',
      price: props.labels?.price || 'مبلغ',
      paymentMethod: props.labels?.paymentMethod || 'روش پرداخت',
      date: props.labels?.date || 'تاریخ',
      status: props.labels?.status || 'وضعیت',
      invoice: props.labels?.invoice || 'فاکتور',
      actions: props.labels?.actions || 'عملیات',
      noData: props.labels?.noData || 'موردی یافت نشد',
      noResults: props.labels?.noResults || 'نتیجه‌ای برای این جستجو نیست',
      noDescription: props.labels?.noDescription || 'بدون توضیحات',
      from: props.labels?.from || 'از',
      result: props.labels?.result || 'مورد',
      matched: props.labels?.matched || 'مطابق جستجو',
      clearFilters: props.labels?.clearFilters || 'پاک کردن فیلترها',
      copyId: props.labels?.copyId || 'کپی شناسه',
      copied: props.labels?.copied || 'شناسه کپی شد',
    };

    const hasActiveFilters = computed(() => {
      return Boolean(searchQuery.value.trim() || selectedTransactionType.value);
    });

    const routeHelper = (name, params = {}) => {
      if (typeof globalThis.route === 'function') {
        try {
          return globalThis.route(name, params);
        } catch (error) {
          // fallback below
        }
      }
      const ziggy = props.ziggy || {};
      const routeDef = ziggy?.routes?.[name];
      if (!routeDef) return '#';
      let uri = String(routeDef.uri || '');
      Object.keys(params).forEach((key) => {
        uri = uri.replace(`{${key}}`, encodeURIComponent(String(params[key])));
      });
      const base = String(ziggy.url || window.location.origin).replace(/\/+$/g, '');
      return `${base}/${uri.replace(/^\/+/, '')}`;
    };

    const restaurantName = (id) => {
      return props.restaurantNames?.[id]
        || restaurants.value.find((item) => String(item.id) === String(id))?.title
        || '-';
    };

    const formatPaymentMethod = (transaction) => {
      const details = transaction?.details || {};
      const payVia = details.pay_via;

      if (transaction?.transaction_method === 'service_fee') {
        const percent = details.fee_rate != null
          ? Math.round(Number(details.fee_rate) * 100)
          : 5;
        return `پرداخت در محل (کارمزد ${percent}٪)`;
      }

      if (transaction?.transaction_method === 'order_manual_charge') {
        return 'پرداخت در محل (مابه‌التفاوت)';
      }

      if (transaction?.transaction_method === 'order_refund' || transaction?.transaction_type === 'order_refund') {
        return 'ریفاند آنلاین';
      }

      if (payVia === 'pay_on_counter') {
        return 'پرداخت در محل';
      }

      if (payVia === 'pay_online') {
        return transaction?.transaction_gatway === 'zarinpal' ? 'پرداخت آنلاین زرین‌پال' : 'پرداخت آنلاین';
      }

      const method = transaction?.transaction_gatway;
      if (!method) return '-';
      return method === 'cash' ? 'پرداخت در محل' : method === 'zarinpal' ? 'زرین‌پال' : method;
    };

    const filteredTransactions = computed(() => {
      if (!searchQuery.value.trim()) {
        return transactions.value;
      }
      const needle = searchQuery.value.trim().toLowerCase();
      return transactions.value.filter((item) => {
        const id = String(item.id || '');
        const title = String(item.transaction_description || '').toLowerCase();
        const restaurant = String(restaurantName(item.post_id) || '').toLowerCase();
        const paymentMethod = String(formatPaymentMethod(item) || '').toLowerCase();
        const amount = String(item.amount || '');
        return id.includes(needle)
          || title.includes(needle)
          || restaurant.includes(needle)
          || paymentMethod.includes(needle)
          || amount.includes(needle);
      });
    });

    const sortedTransactions = computed(() => {
      const rows = [...filteredTransactions.value];
      const dir = sortDir.value === 'asc' ? 1 : -1;
      const key = sortKey.value;

      rows.sort((a, b) => {
        let left;
        let right;

        if (key === 'amount') {
          left = Number(a.amount) || 0;
          right = Number(b.amount) || 0;
        } else if (key === 'date') {
          left = new Date(a.created_at).getTime() || 0;
          right = new Date(b.created_at).getTime() || 0;
        } else if (key === 'status') {
          left = String(a.status || '');
          right = String(b.status || '');
        } else {
          left = Number(a.id) || 0;
          right = Number(b.id) || 0;
        }

        if (left < right) return -1 * dir;
        if (left > right) return 1 * dir;
        return 0;
      });

      return rows;
    });

    const toggleSort = (key) => {
      if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
        return;
      }
      sortKey.value = key;
      sortDir.value = key === 'id' || key === 'date' ? 'desc' : 'asc';
    };

    const sortIcon = (key) => {
      if (sortKey.value !== key) return 'bx bx-sort-alt-2 sort-idle';
      return sortDir.value === 'asc' ? 'bx bx-sort-up sort-active' : 'bx bx-sort-down sort-active';
    };

    const formatCurrency = (value) => {
      const number = Number(value) || 0;
      const formatted = new Intl.NumberFormat('fa-IR').format(Math.abs(number));
      return `${number < 0 ? '−' : ''}${formatted} تومان`;
    };

    const formatDatePart = (value) => {
      if (!value) return '—';
      const date = new Date(value);
      if (Number.isNaN(date.getTime())) return value;
      return new Intl.DateTimeFormat('fa-IR', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
      }).format(date);
    };

    const formatTimePart = (value) => {
      if (!value) return '';
      const date = new Date(value);
      if (Number.isNaN(date.getTime())) return '';
      return new Intl.DateTimeFormat('fa-IR', {
        hour: '2-digit',
        minute: '2-digit',
      }).format(date);
    };

    const statusLabel = (transaction) => {
      if (transaction.status === 'success') {
        return transaction.amount > 0 ? 'پرداخت شده' : 'انجام شده';
      }
      if (transaction.status === 'pending') {
        return 'در انتظار';
      }
      return 'کنسل شده';
    };

    const statusClass = (transaction) => {
      if (transaction.status === 'success') return transaction.amount > 0 ? 'status-success' : 'status-done';
      if (transaction.status === 'pending') return 'status-pending';
      return 'status-cancelled';
    };

    const transactionAmountClass = (amount) => {
      return amount >= 0 ? 'amount-positive' : 'amount-negative';
    };

    const showInvoiceLink = (transaction) => {
      return Boolean(transaction.invoice_url);
    };

    const submitFilters = () => {
      const url = routeHelper('transactions');
      const params = {
        restaurant_id: selectedRestaurantId.value,
        transaction_type: selectedTransactionType.value,
      };

      if (url && url !== '#') {
        Inertia.get(url, params, {
          preserveScroll: true,
          preserveState: false,
          replace: true,
        });
        return;
      }

      const query = new URLSearchParams(params).toString();
      Inertia.visit(`${window.location.pathname}${query ? `?${query}` : ''}`, {
        preserveScroll: true,
        replace: true,
      });
    };

    const clearFilters = () => {
      searchQuery.value = '';
      selectedTransactionType.value = '';
      selectedRestaurantId.value = props.current_restaurant?.id || restaurants.value[0]?.id || '';
      submitFilters();
    };

    const copyId = async (id) => {
      try {
        await navigator.clipboard.writeText(String(id));
      } catch (error) {
        const input = document.createElement('input');
        input.value = String(id);
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
      }
      copiedId.value = true;
      clearTimeout(copyTimer);
      copyTimer = setTimeout(() => {
        copiedId.value = false;
      }, 1600);
    };

    const goToPage = (url) => {
      if (!url) return;
      Inertia.visit(url, { preserveScroll: true });
    };

    const stripLabel = (label) => String(label).replace(/<[^>]*>/g, '');

    return {
      labels,
      restaurants,
      selectedRestaurantId,
      selectedTransactionType,
      searchQuery,
      searchFocused,
      filteredTransactions,
      sortedTransactions,
      paginationLinks,
      paginationFrom,
      paginationTo,
      paginationTotal,
      hasActiveFilters,
      copiedId,
      restaurantName,
      formatCurrency,
      formatDatePart,
      formatTimePart,
      statusLabel,
      statusClass,
      transactionAmountClass,
      showInvoiceLink,
      formatPaymentMethod,
      submitFilters,
      clearFilters,
      toggleSort,
      sortIcon,
      copyId,
      goToPage,
      stripLabel,
    };
  },
};
</script>

<style scoped>
.transactions-page {
  max-width: 1180px;
  margin: 0 auto;
  padding: 20px 20px 48px;
  width: 100%;
  box-sizing: border-box;
  overflow-x: clip;
  display: flex;
  flex-direction: column;
  gap: 14px;
  position: relative;
}

.page-header h1 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--text-main, #0f172a);
  letter-spacing: -0.02em;
}

.page-header .subtitle {
  margin: 4px 0 0;
  font-size: 0.875rem;
  color: var(--text-muted, #64748b);
}

.filters-card {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px;
  border-radius: 12px;
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, rgba(148, 163, 184, 0.14));
}

.filters-main {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.search-wrap {
  flex: 1 1 260px;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 8px;
  height: 42px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid var(--btn-border, rgba(148, 163, 184, 0.28));
  background: var(--input-bg, #f8fafc);
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
}

.search-wrap.focused,
.search-wrap.filled {
  background: var(--input-bg, #fff);
  border-color: rgba(227, 38, 82, 0.4);
  box-shadow: 0 0 0 3px var(--ring-soft, rgba(227, 38, 82, 0.08));
}

.search-wrap i.bx-search {
  color: var(--text-muted, #94a3b8);
  font-size: 1.15rem;
  flex-shrink: 0;
}

.search-input {
  flex: 1;
  min-width: 0;
  border: 0;
  background: transparent;
  outline: none;
  font: inherit;
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
  height: 100%;
}

.search-input::-webkit-search-cancel-button {
  display: none;
}

.search-input::placeholder {
  color: var(--text-muted, #94a3b8);
}

.search-clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  border: 0;
  border-radius: 999px;
  background: var(--btn-bg, rgba(148, 163, 184, 0.18));
  color: var(--text-muted, #64748b);
  cursor: pointer;
  flex-shrink: 0;
  padding: 0;
}

.search-clear:hover {
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
}

.filter-select {
  flex: 0 1 180px;
  min-width: 140px;
  max-width: 220px;
}

.filter-select--type {
  flex: 0 1 160px;
  min-width: 130px;
  max-width: 180px;
}

.filters-card :deep(.ui-select__control) {
  height: 42px;
  min-height: 42px;
  border-radius: 10px;
  border-color: var(--btn-border, rgba(148, 163, 184, 0.28));
  background: var(--input-bg, #f8fafc);
  padding: 0 0.75rem;
}

.filters-card :deep(.ui-select.open .ui-select__control),
.filters-card :deep(.ui-select__control:hover) {
  border-color: rgba(227, 38, 82, 0.35);
  background: var(--input-bg, #fff);
}

.filters-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
  font-size: 0.78rem;
  color: var(--text-muted, #64748b);
  padding-top: 2px;
}

.clear-filters {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  border: 0;
  background: transparent;
  color: #e32652;
  font: inherit;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

.clear-filters:hover {
  text-decoration: underline;
}

.table-card {
  border-radius: 12px;
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, rgba(148, 163, 184, 0.14));
  overflow: hidden;
  min-width: 0;
}

.table-scroll {
  width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.transactions-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 920px;
}

.transactions-table th,
.transactions-table td {
  padding: 11px 14px;
  text-align: right;
  vertical-align: middle;
  border-bottom: 1px solid var(--panel-border, rgba(148, 163, 184, 0.1));
  font-size: 0.875rem;
  color: var(--text-main, #0f172a);
}

.transactions-table th {
  background: var(--btn-bg, #f8fafc);
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-muted, #64748b);
  white-space: nowrap;
  position: sticky;
  top: 0;
  z-index: 1;
}

.th-actions {
  width: 1%;
}

.th-sort {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  border: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

.th-sort:hover {
  color: var(--text-main, #0f172a);
}

.th-sort i {
  font-size: 0.95rem;
}

.sort-idle {
  opacity: 0.35;
}

.sort-active {
  color: #e32652;
  opacity: 1;
}

.transactions-table tbody tr {
  transition: background 0.12s ease;
}

.transactions-table tbody tr:hover {
  background: rgba(227, 38, 82, 0.028);
}

.transactions-table tbody tr:last-child td {
  border-bottom: 0;
}

.id-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  border: 1px solid var(--btn-border, rgba(148, 163, 184, 0.22));
  background: var(--btn-bg, #f8fafc);
  color: var(--text-muted, #475569);
  border-radius: 8px;
  padding: 3px 8px;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  cursor: pointer;
  transition: border-color 0.15s ease, color 0.15s ease, background 0.15s ease;
}

.id-chip i {
  font-size: 0.85rem;
  opacity: 0.55;
}

.id-chip:hover {
  border-color: rgba(227, 38, 82, 0.35);
  color: #e32652;
  background: rgba(227, 38, 82, 0.05);
}

.id-chip:hover i {
  opacity: 1;
}

.restaurant-name {
  font-weight: 600;
  font-size: 0.84rem;
}

.desc-cell {
  max-width: 240px;
}

.desc-cell span {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  line-height: 1.45;
}

.method-tag {
  display: inline-block;
  max-width: 180px;
  padding: 3px 8px;
  border-radius: 8px;
  background: var(--btn-bg, rgba(148, 163, 184, 0.12));
  color: var(--text-muted, #475569);
  font-size: 0.78rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.date-cell {
  display: flex;
  flex-direction: column;
  gap: 1px;
  line-height: 1.3;
}

.date-cell span {
  font-weight: 600;
  font-size: 0.84rem;
}

.date-cell small {
  color: var(--text-muted, #94a3b8);
  font-size: 0.75rem;
}

.amount-positive {
  color: #16a34a;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.amount-negative {
  color: #ef4444;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.status-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.status-success {
  background: rgba(34, 197, 94, 0.12);
  color: #15803d;
}

.status-done {
  background: rgba(227, 38, 82, 0.1);
  color: #be123c;
}

.status-pending {
  background: rgba(245, 158, 11, 0.14);
  color: #b45309;
}

.status-cancelled {
  background: rgba(244, 63, 94, 0.1);
  color: #b91c1c;
}

.app-shell[data-theme='dark'] .status-success {
  background: rgba(34, 197, 94, 0.18);
  color: #86efac;
}

.app-shell[data-theme='dark'] .status-done {
  background: rgba(227, 38, 82, 0.18);
  color: #fda4af;
}

.app-shell[data-theme='dark'] .status-pending {
  background: rgba(245, 158, 11, 0.2);
  color: #fcd34d;
}

.app-shell[data-theme='dark'] .status-cancelled {
  background: rgba(244, 63, 94, 0.18);
  color: #fda4af;
}

.actions-cell {
  white-space: nowrap;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 10px;
  border-radius: 8px;
  border: 1px solid rgba(227, 38, 82, 0.22);
  background: rgba(227, 38, 82, 0.06);
  color: #e32652;
  text-decoration: none;
  font-size: 0.78rem;
  font-weight: 600;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.action-btn:hover {
  background: rgba(227, 38, 82, 0.12);
  border-color: rgba(227, 38, 82, 0.4);
}

.muted-dash {
  color: var(--text-muted, #cbd5e1);
}

.empty-state {
  padding: 56px 20px;
  text-align: center;
  color: var(--text-muted, #64748b);
}

.empty-state i {
  display: block;
  font-size: 2rem;
  margin-bottom: 10px;
  opacity: 0.4;
}

.empty-state p {
  margin: 0 0 10px;
  font-size: 0.9375rem;
}

.transactions-pagination {
  display: flex;
  justify-content: center;
}

.transactions-pagination nav {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  justify-content: center;
}

.page-button {
  border: 1px solid var(--btn-border, rgba(148, 163, 184, 0.25));
  border-radius: 8px;
  background: var(--input-bg, var(--panel-bg, #fff));
  color: var(--text-main, #0f172a);
  padding: 7px 12px;
  cursor: pointer;
  min-width: 40px;
  white-space: nowrap;
  font-size: 0.8125rem;
}

.page-button:hover:not(:disabled) {
  border-color: rgba(227, 38, 82, 0.35);
  background: rgba(227, 38, 82, 0.04);
}

.page-button.active {
  background: #e32652;
  border-color: #e32652;
  color: #fff;
}

.page-button:disabled {
  opacity: 0.45;
  cursor: default;
}

.toast-copy {
  position: fixed;
  bottom: 24px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 50;
  padding: 10px 16px;
  border-radius: 10px;
  background: var(--dropdown-bg, #0f172a);
  color: var(--text-main, #fff);
  border: 1px solid var(--panel-border, transparent);
  font-size: 0.85rem;
  font-weight: 600;
  box-shadow: 0 12px 30px rgba(15, 23, 42, 0.25);
}

.app-shell[data-theme='dark'] .search-wrap.focused,
.app-shell[data-theme='dark'] .search-wrap.filled {
  background: var(--input-bg, #141414);
  border-color: rgba(227, 38, 82, 0.45);
}

.app-shell[data-theme='dark'] .transactions-table th {
  background: rgba(255, 255, 255, 0.04);
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .transactions-table tbody tr:hover {
  background: rgba(227, 38, 82, 0.08);
}

.app-shell[data-theme='dark'] .id-chip {
  background: rgba(255, 255, 255, 0.06);
  border-color: var(--btn-border, rgba(255, 255, 255, 0.14));
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .id-chip:hover {
  background: rgba(227, 38, 82, 0.14);
  color: #fda4af;
}

.app-shell[data-theme='dark'] .method-tag {
  background: rgba(255, 255, 255, 0.06);
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .amount-positive {
  color: #4ade80;
}

.app-shell[data-theme='dark'] .amount-negative {
  color: #f87171;
}

.app-shell[data-theme='dark'] .action-btn {
  background: rgba(227, 38, 82, 0.12);
  border-color: rgba(227, 38, 82, 0.35);
  color: #fda4af;
}

.app-shell[data-theme='dark'] .action-btn:hover {
  background: rgba(227, 38, 82, 0.2);
  border-color: rgba(227, 38, 82, 0.5);
}

.app-shell[data-theme='dark'] .page-button {
  background: var(--input-bg, #141414);
  border-color: var(--btn-border, rgba(255, 255, 255, 0.14));
}

@media (max-width: 768px) {
  .transactions-page {
    padding: 14px 12px 28px;
    gap: 12px;
  }

  .page-header h1 {
    font-size: 1.25rem;
  }

  .filters-main {
    gap: 8px;
  }

  .search-wrap {
    flex: 1 1 100%;
  }

  .filter-select,
  .filter-select--type {
    flex: 1 1 calc(50% - 4px);
    max-width: none;
    min-width: 0;
  }

  .table-card {
    background: transparent;
    border: 0;
    overflow: visible;
  }

  .table-scroll {
    overflow: visible;
  }

  .transactions-table {
    min-width: 0;
    border-collapse: separate;
    border-spacing: 0 10px;
  }

  .transactions-table thead {
    display: none;
  }

  .transactions-table,
  .transactions-table tbody,
  .transactions-table tr,
  .transactions-table td {
    display: block;
    width: 100%;
  }

  .transactions-table tbody tr {
    padding: 4px 14px;
    border-radius: 12px;
    background: var(--panel-bg, #fff);
    border: 1px solid var(--panel-border, rgba(148, 163, 184, 0.14));
    box-sizing: border-box;
  }

  .transactions-table tbody tr:hover {
    background: var(--panel-bg, #fff);
  }

  .transactions-table td {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 0;
    font-size: 0.8125rem;
    border-bottom: 1px dashed var(--panel-border, rgba(148, 163, 184, 0.16));
    direction: ltr;
    text-align: left;
  }

  .transactions-table td:last-child {
    border-bottom: 0;
  }

  .transactions-table td::before {
    content: attr(data-label);
    flex: 0 0 auto;
    color: var(--text-muted, #64748b);
    font-size: 0.75rem;
    font-weight: 600;
    white-space: nowrap;
    direction: rtl;
  }

  .transactions-table td > * {
    direction: rtl;
    text-align: left;
  }

  .desc-cell {
    max-width: none;
  }

  .desc-cell span {
    display: block;
    -webkit-line-clamp: unset;
  }

  .method-tag {
    max-width: 60%;
  }
}

@media (max-width: 480px) {
  .transactions-page {
    padding: 12px 10px 24px;
  }

  .page-header h1 {
    font-size: 1.125rem;
  }

  .filter-select,
  .filter-select--type {
    flex: 1 1 100%;
  }

  .action-btn span {
    display: none;
  }
}
</style>
