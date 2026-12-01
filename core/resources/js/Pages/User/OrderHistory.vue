<template>
  <div class="history-page">
    <section class="history-topbar">
      <div class="topbar-info">
        <button type="button" class="back-link" @click="goToActiveOrders">
          <span>{{ labels.backToOrders }}</span>

          <i class="fa-solid fa-arrow-right"></i>
        </button>
        <h1>{{ labels.history }}</h1>
        <p class="subtitle">{{ restaurant.title }}</p>
        <span class="order-count">
          <i class="fa-solid fa-box-archive"></i>
          {{ ordersMeta.total || 0 }} سفارش در تاریخچه
        </span>
      </div>
      <div class="topbar-actions">
        <UiButton type="button" ghost @click="reloadPage">
          <i class="fa-solid fa-sync-alt"></i> {{ labels.refresh }}
        </UiButton>
      </div>
    </section>

    <section class="history-toolbar">
      <div class="toolbar-row">
        <div class="search-wrap">
          <i class="fa-solid fa-search"></i>
          <UiInput
            v-model="searchQuery"
            placeholder="جستجو: شماره، نام، تلفن، میز..."
            class="search-input"
            @keydown.enter="submitFilters"
            @input="debouncedSearch"
          />
        </div>
        <UiButton type="button" @click="submitFilters">اعمال فیلتر</UiButton>
        <button v-if="hasActiveFilters" type="button" class="clear-filters" @click="clearFilters">
          <i class="fa-solid fa-times"></i> پاک کردن
        </button>
      </div>

      <div class="filters-grid">
        <div class="filter-field">
          <label>رستوران</label>
          <UiSelect v-model="selectedRestaurantId" @change="submitFilters">
            <option v-for="item in accessibleRestaurants" :key="item.id" :value="item.id">
              {{ item.title }}
            </option>
          </UiSelect>
        </div>
        <div class="filter-field">
          <label>نوع سفارش</label>
          <UiSelect v-model="typeFilter" @change="submitFilters">
            <option value="">همه انواع</option>
            <option value="on-table">میز</option>
            <option value="takeaway">بیرون بر</option>
            <option value="delivery">تحویل</option>
          </UiSelect>
        </div>
        <div class="filter-field">
          <label>روش پرداخت</label>
          <UiSelect v-model="paymentModeFilter" @change="submitFilters">
            <option value="">همه</option>
            <option value="gateway">پرداخت آنلاین</option>
            <option value="on_table">پرداخت در محل</option>
          </UiSelect>
        </div>
        <div class="filter-field">
          <label>بازه زمانی</label>
          <UiSelect v-model="dateRangeFilter" @change="onDateRangeChange">
            <option value="">همه</option>
            <option value="today">امروز</option>
            <option value="week">۷ روز اخیر</option>
            <option value="month">۳۰ روز اخیر</option>
            <option value="custom">بازه دلخواه</option>
          </UiSelect>
        </div>
        <div class="filter-field">
          <label>مرتب‌سازی</label>
          <UiSelect v-model="sortBy" @change="submitFilters">
            <option value="latest">جدیدترین</option>
            <option value="oldest">قدیمی‌ترین</option>
          </UiSelect>
        </div>
        <div class="filter-field">
          <label>شماره میز</label>
          <UiInput v-model="tableNumberFilter" type="number" placeholder="مثال: 5" min="0" @keydown.enter="submitFilters" />
        </div>
      </div>

      <div v-if="dateRangeFilter === 'custom'" class="custom-date-row">
        <div class="filter-field">
          <label>از تاریخ</label>
          <UiInput v-model="dateFrom" type="date" />
        </div>
        <div class="filter-field">
          <label>تا تاریخ</label>
          <UiInput v-model="dateTo" type="date" />
        </div>
        <UiButton type="button" @click="submitFilters">اعمال بازه</UiButton>
      </div>
    </section>

    <section class="history-list-section">
      <div v-if="orders.length" class="history-table-wrap">
        <table class="history-table">
          <thead>
            <tr>
              <th>شناسه</th>
              <th>مشتری</th>
              <th>نوع</th>
              <th>وضعیت</th>
              <th>آیتم‌ها</th>
              <th>مبلغ</th>
              <th>تاریخ</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in orders" :key="order.id" @click="openOrder(order)">
              <td data-label="شناسه"><strong>#{{ order.id }}</strong></td>
              <td data-label="مشتری">
                <div class="customer-cell">
                  <span>{{ order.customer_name || 'بدون نام' }}</span>
                  <small v-if="order.phone_number">{{ order.phone_number }}</small>
                </div>
              </td>
              <td data-label="نوع">
                <span class="type-tag" :data-type="order.type">{{ getOrderTypeLabel(order.type) }}</span>
              </td>
              <td data-label="وضعیت">
                <span class="status-tag" :data-status="order.status">{{ order.status_label }}</span>
              </td>
              <td data-label="آیتم‌ها">{{ order.items?.length || 0 }}</td>
              <td data-label="مبلغ">{{ order.price_formatted }}</td>
              <td data-label="تاریخ">{{ order.created_at_formatted }}</td>
              <td data-label="">
                <button type="button" class="view-btn" @click.stop="openOrder(order)">
                  <i class="fa-solid fa-eye"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="empty-state">
        <i class="fa-solid fa-box-open"></i>
        <p>{{ labels.noData }}</p>
        <button v-if="hasActiveFilters" type="button" class="clear-filters" @click="clearFilters">
          پاک کردن فیلترها
        </button>
      </div>
    </section>

    <section v-if="paginationLinks.length > 1" class="history-pagination">
      <nav>
        <button
          v-for="link in paginationLinks"
          :key="`${link.label}-${link.url}`"
          type="button"
          :disabled="!link.url"
          :class="['page-btn', { active: link.active }]"
          @click="goToPage(link.url)"
          v-html="stripLabel(link.label)"
        />
      </nav>
    </section>

    <Teleport to="body">
      <transition name="drawer-fade">
        <div v-if="drawerOpen" class="panel-modal-overlay panel-modal-overlay--drawer-end order-drawer-backdrop" :data-theme="drawerTheme" @click.self="closeDrawer">
        <aside class="order-drawer">
          <div class="drawer-header">
            <div>
              <h3>سفارش #{{ selectedOrder?.id }}</h3>
              <div class="drawer-meta">
                <span class="status-tag" :data-status="selectedOrder?.status">{{ selectedOrder?.status_label }}</span>
                <span class="type-tag" :data-type="selectedOrder?.type">{{ getOrderTypeLabel(selectedOrder?.type) }}</span>
              </div>
            </div>
            <button type="button" class="drawer-close" @click="closeDrawer">×</button>
          </div>

          <div v-if="selectedOrder" class="drawer-content">
            <div class="drawer-section">
              <h4><i class="fa-solid fa-user"></i> مشتری</h4>
              <div class="drawer-details">
                <div v-if="selectedOrder.customer_name" class="detail-row">
                  <span class="detail-label">نام</span>
                  <span class="detail-value">{{ selectedOrder.customer_name }}</span>
                </div>
                <div v-if="selectedOrder.phone_number" class="detail-row">
                  <span class="detail-label">تلفن</span>
                  <span class="detail-value">{{ selectedOrder.phone_number }}</span>
                </div>
                <div v-if="selectedOrder.table_number" class="detail-row">
                  <span class="detail-label">میز</span>
                  <span class="detail-value">{{ selectedOrder.table_number }}</span>
                </div>
                <div v-if="selectedOrder.address" class="detail-row">
                  <span class="detail-label">آدرس</span>
                  <span class="detail-value">{{ selectedOrder.address }}</span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">زمان</span>
                  <span class="detail-value">{{ selectedOrder.created_at_formatted }}</span>
                </div>
              </div>
            </div>

            <div class="drawer-section">
              <h4><i class="fa-solid fa-box"></i> محصولات ({{ selectedOrder.items?.length || 0 }})</h4>
              <ul class="items-list">
                <li v-for="item in selectedOrder.items" :key="item.id" class="item-row">
                  <div class="item-main">
                    <strong>{{ item.menu?.name }}</strong>
                    <span class="item-qty">×{{ item.quantity }}</span>
                  </div>
                  <div v-if="item.variant_title" class="item-variant">
                    <i class="fa-solid fa-sliders"></i> {{ item.variant_title }}
                  </div>
                  <div
                    v-for="extra in item.extras || []"
                    :key="`${item.id}-extra-${extra.id || extra.title}`"
                    class="item-extra"
                  >
                    <i class="fa-solid fa-plus"></i> {{ extra.title }}
                  </div>
                </li>
              </ul>
            </div>

            <div class="drawer-section total-section">
              <div class="total-row">
                <span>جمع کل</span>
                <span class="total-amount">{{ selectedOrder.price_formatted }}</span>
              </div>
            </div>
          </div>

          <div v-if="selectedOrder" class="drawer-actions">
            <button type="button" class="action-invoice full" @click="printInvoice(selectedOrder)">
              <i class="fa-solid fa-print"></i> پرینت فاکتور
            </button>
          </div>
        </aside>
        </div>
      </transition>
    </Teleport>
  </div>
</template>

<script>
import { computed, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import { useAppRoute } from '../../composables/useAppRoute';
import { useAppTheme } from '../../composables/useAppTheme';

export default {
  name: 'UserOrderHistory',
  layout: AppLayout,
  components: {
    UiButton,
    UiInput,
    UiSelect,
  },
  setup() {
    const page = usePage();
    const restaurant = computed(() => page.props.value?.restaurant || {});
    const accessibleRestaurants = computed(() => page.props.value?.accessible_restaurants || []);
    const filters = computed(() => page.props.value?.filters || {});
    const labels = computed(() => page.props.value?.labels || {});

    const orders = computed(() => page.props.value?.orders?.data || []);
    const ordersMeta = computed(() => ({
      total: page.props.value?.orders?.total || 0,
      from: page.props.value?.orders?.from || 0,
      to: page.props.value?.orders?.to || 0,
    }));
    const paginationLinks = computed(() => page.props.value?.orders?.links || []);

    const selectedRestaurantId = ref(restaurant.value.id || null);
    const searchQuery = ref(filters.value.q || '');
    const typeFilter = ref(filters.value.type || '');
    const paymentModeFilter = ref(filters.value.payment_mode || '');
    const tableNumberFilter = ref(filters.value.table || '');
    const dateRangeFilter = ref(filters.value.date_range || '');
    const dateFrom = ref(filters.value.date_from || '');
    const dateTo = ref(filters.value.date_to || '');
    const sortBy = ref(filters.value.sort || 'latest');

    const drawerOpen = ref(false);
    const { theme: drawerTheme } = useAppTheme(drawerOpen);
    const selectedOrder = ref(null);

    let searchDebounce = null;

    const routeHelper = useAppRoute(() => page.props.value);

    const getOrderTypeLabel = (type) => {
      const typeLabels = {
        'on-table': 'میز',
        'takeaway': 'بیرون بر',
        'delivery': 'تحویل',
      };
      return typeLabels[type] || type;
    };

    const buildFilterParams = () => {
      const params = {
        q: searchQuery.value.trim(),
        type: typeFilter.value,
        payment_mode: paymentModeFilter.value,
        table: tableNumberFilter.value,
        date_range: dateRangeFilter.value,
        sort: sortBy.value,
      };
      if (dateRangeFilter.value === 'custom') {
        params.date_from = dateFrom.value;
        params.date_to = dateTo.value;
      }
      return params;
    };

    const hasActiveFilters = computed(() => {
      return Boolean(
        searchQuery.value.trim()
        || typeFilter.value
        || paymentModeFilter.value
        || tableNumberFilter.value
        || dateRangeFilter.value
        || sortBy.value !== 'latest'
      );
    });

    const submitFilters = () => {
      const url = routeHelper('venues.ordersHistory', { restaurant: selectedRestaurantId.value });
      Inertia.get(url, buildFilterParams(), {
        preserveScroll: true,
        preserveState: false,
        replace: true,
      });
    };

    const onDateRangeChange = () => {
      if (dateRangeFilter.value !== 'custom') {
        submitFilters();
      }
    };

    const clearFilters = () => {
      searchQuery.value = '';
      typeFilter.value = '';
      paymentModeFilter.value = '';
      tableNumberFilter.value = '';
      dateRangeFilter.value = '';
      dateFrom.value = '';
      dateTo.value = '';
      sortBy.value = 'latest';
      submitFilters();
    };

    const reloadPage = () => {
      Inertia.reload({ preserveScroll: true, preserveState: true });
    };

    const goToActiveOrders = () => {
      const url = routeHelper('venues.orders', { restaurant: restaurant.value.id });
      Inertia.visit(url);
    };

    const goToPage = (url) => {
      if (!url) return;
      Inertia.visit(url, { preserveScroll: true });
    };

    const stripLabel = (label) => String(label).replace(/<[^>]*>/g, '');

    const openOrder = (order) => {
      selectedOrder.value = order;
      drawerOpen.value = true;
    };

    const closeDrawer = () => {
      drawerOpen.value = false;
      selectedOrder.value = null;
    };

    const printInvoice = (order) => {
      const url = order?.invoice_url || order?.routes?.invoice;
      if (!url) {
        return;
      }
      window.open(url, '_blank', 'noopener,noreferrer');
    };

    const debouncedSearch = () => {
      if (searchDebounce) clearTimeout(searchDebounce);
      searchDebounce = setTimeout(() => {
        submitFilters();
      }, 450);
    };

    watch(selectedRestaurantId, (value) => {
      if (value && value !== restaurant.value.id) {
        submitFilters();
      }
    });

    return {
      restaurant,
      accessibleRestaurants,
      labels,
      orders,
      ordersMeta,
      paginationLinks,
      selectedRestaurantId,
      searchQuery,
      typeFilter,
      paymentModeFilter,
      tableNumberFilter,
      dateRangeFilter,
      dateFrom,
      dateTo,
      sortBy,
      hasActiveFilters,
      drawerOpen,
      drawerTheme,
      selectedOrder,
      getOrderTypeLabel,
      submitFilters,
      onDateRangeChange,
      clearFilters,
      reloadPage,
      goToActiveOrders,
      goToPage,
      stripLabel,
      openOrder,
      closeDrawer,
      printInvoice,
      debouncedSearch,
    };
  },
};
</script>

<style scoped>
.history-page {
  display: grid;
  gap: 1rem;
  color: var(--text-main, #0f172a);
}

.history-topbar {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  padding: 1.25rem 1.5rem;
  border-radius: 10px;
  background: var(--panel-bg, #ffffff);
  border: 1px solid var(--panel-border, #e2e8f0);
  box-shadow: var(--shadow-soft, 0 2px 8px rgba(0, 0, 0, 0.04));
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border: none;
  background: transparent;
  color: var(--brand-600, #e83d64);
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  margin-bottom: 0.35rem;
}

.back-link:hover {
  text-decoration: underline;
}

.topbar-info h1 {
  margin: 0;
  font-size: 1.35rem;
  font-weight: 700;
}

.subtitle {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.875rem;
}

.order-count {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  margin-top: 0.5rem;
  padding: 0.3rem 0.65rem;
  background: rgba(100, 116, 139, 0.12);
  color: var(--text-muted, #64748b);
  border-radius: 10px;
  font-size: 0.8rem;
  font-weight: 600;
}

.history-toolbar {
  background: var(--panel-bg, #ffffff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 1rem 1.25rem;
  display: grid;
  gap: 0.85rem;
}

.toolbar-row {
  display: flex;
  gap: 0.65rem;
  flex-wrap: wrap;
  align-items: center;
}

.search-wrap {
  position: relative;
  flex: 1;
  min-width: 220px;
}

.search-wrap i {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted, #64748b);
  pointer-events: none;
}

.search-input {
  padding-right: 2.25rem !important;
}

.filters-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 0.75rem;
}

.custom-date-row {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
  align-items: flex-end;
  padding-top: 0.5rem;
  border-top: 1px solid var(--panel-border, #e2e8f0);
}

.filter-field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.filter-field label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-muted, #64748b);
}

.clear-filters {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  border: none;
  background: transparent;
  color: #dc2626;
  cursor: pointer;
  font-size: 0.85rem;
  font-weight: 600;
}

.history-list-section {
  background: var(--panel-bg, #ffffff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  overflow: hidden;
}

.history-table-wrap {
  overflow-x: auto;
}

.history-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.history-table th,
.history-table td {
  padding: 0.85rem 1rem;
  text-align: right;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
}

.history-table th {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--text-muted, #64748b);
  background: var(--btn-soft-bg, #f8fafc);
}

.history-table tbody tr {
  cursor: pointer;
  transition: background 0.12s;
}

.history-table tbody tr:hover {
  background: var(--nav-hover, #f1f5f9);
}

.customer-cell {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.customer-cell small {
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
}

.status-tag,
.type-tag {
  display: inline-flex;
  padding: 0.15rem 0.5rem;
  border-radius: 10px;
  font-size: 0.75rem;
  font-weight: 600;
}

.status-tag[data-status="completed"] {
  background: rgba(100, 116, 139, 0.12);
  color: #64748b;
}

.status-tag[data-status="cancelled"] {
  background: rgba(239, 68, 68, 0.12);
  color: #b91c1c;
}

.type-tag[data-type="on-table"] { background: rgba(227, 38, 82, 0.1); color: #e83d64; }
.type-tag[data-type="takeaway"] { background: rgba(249, 115, 22, 0.1); color: #ea580c; }
.type-tag[data-type="delivery"] { background: rgba(22, 163, 74, 0.1); color: #15803d; }

.view-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: transparent;
  border-radius: 10px;
  cursor: pointer;
  color: var(--text-muted, #64748b);
}

.view-btn:hover {
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  padding: 3rem 1.5rem;
  color: var(--text-muted, #64748b);
  text-align: center;
}

.empty-state i {
  font-size: 2rem;
  opacity: 0.4;
}

.history-pagination {
  display: flex;
  justify-content: center;
}

.history-pagination nav {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.page-btn {
  min-width: 36px;
  height: 36px;
  padding: 0 0.5rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: var(--panel-bg, #fff);
  border-radius: 10px;
  cursor: pointer;
  font-size: 0.85rem;
}

.page-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.page-btn.active {
  background: var(--brand-500, #e32652);
  border-color: var(--brand-500, #e32652);
  color: #fff;
}

.order-drawer-backdrop {
  overscroll-behavior: contain;
}

.order-drawer {
  width: min(420px, 100%);
  background: var(--panel-bg, #ffffff);
  display: flex;
  flex-direction: column;
  border-right: 1px solid var(--panel-border, #e2e8f0);
  box-shadow: -4px 0 20px rgba(0, 0, 0, 0.1);
}

.drawer-header {
  position: relative;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
}

.drawer-header h3 {
  margin: 0 0 0.5rem;
  font-size: 1.15rem;
}

.drawer-meta {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.drawer-close {
  position: absolute;
  top: 1rem;
  left: 1rem;
  border: none;
  background: transparent;
  font-size: 1.6rem;
  line-height: 1;
  cursor: pointer;
  color: var(--text-muted, #64748b);
}

.drawer-content {
  flex: 1;
  overflow-y: auto;
  padding: 1.25rem 1.5rem;
  display: grid;
  gap: 1.25rem;
}

.drawer-section h4 {
  margin: 0 0 0.65rem;
  font-size: 0.9rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.drawer-details {
  display: grid;
  gap: 0.5rem;
}

.detail-row {
  display: grid;
  grid-template-columns: 70px 1fr;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.detail-label {
  color: var(--text-muted, #64748b);
  font-weight: 600;
}

.items-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.5rem;
}

.item-row {
  padding: 0.65rem 0;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
  font-size: 0.875rem;
}

.item-main {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
}

.item-variant,
.item-extra {
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
  margin-top: 0.2rem;
}

.item-variant i,
.item-extra i {
  margin-inline-end: 0.25rem;
  opacity: 0.75;
}

.total-section {
  padding-top: 0.75rem;
  border-top: 1px solid var(--panel-border, #e2e8f0);
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: 600;
}

.total-amount {
  font-size: 1.1rem;
  color: var(--brand-600, #e83d64);
}

.drawer-actions {
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--panel-border, #e2e8f0);
}

.action-invoice {
  padding: 0.65rem 1rem;
  border: 1px solid rgba(29, 78, 216, 0.25);
  background: rgba(29, 78, 216, 0.08);
  color: var(--brand-600, #e83d64);
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  width: 100%;
}

.action-invoice:hover {
  background: rgba(29, 78, 216, 0.14);
}

.drawer-fade-enter-active,
.drawer-fade-leave-active {
  transition: opacity 0.2s ease;
}

.drawer-fade-enter-from,
.drawer-fade-leave-to {
  opacity: 0;
}

@media (max-width: 768px) {
  .history-topbar {
    flex-direction: column;
    padding: 1rem;
  }

  .history-table thead {
    display: none;
  }

  .history-table tr {
    display: grid;
    gap: 0.35rem;
    padding: 0.85rem 1rem;
  }

  .history-table td {
    display: flex;
    justify-content: space-between;
    border: none;
    padding: 0.2rem 0;
  }

  .history-table td::before {
    content: attr(data-label);
    font-weight: 600;
    color: var(--text-muted, #64748b);
  }
}
</style>
