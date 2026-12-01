<template>
  <div class="settlements-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="settlements-hero">
      <div>
        <h1>{{ labels.title }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
      </div>
      <div class="hero-actions">

        <UiButton type="button" @click="goToCreateSettlement">
          <i class="bx bx-plus"></i>
          <span>{{ labels.createRequest }}</span>
        </UiButton>
      </div>
    </section>

    <UiCard v-if="restaurants.length > 1" class="filter-card">
      <div class="filter-block">
        <label>{{ labels.selectRestaurant }}</label>
        <UiSelect v-model="selectedRestaurantId" @update:modelValue="submitRestaurantFilter">
          <option v-for="restaurant in restaurants" :key="restaurant.id" :value="restaurant.id">
            {{ restaurant.title }}
          </option>
        </UiSelect>
      </div>
    </UiCard>

    <div class="notice-banner" role="status">
      <i class="bx bx-info-circle"></i>
      <span>{{ labels.identityNotice }}</span>
    </div>

    <section class="settlements-summary-grid">
      <UiCard class="summary-card wallet-card">
        <div class="summary-icon">
          <i class="bx bx-wallet"></i>
        </div>
        <div class="summary-content">
          <span class="summary-label">
            {{ labels.walletBalance }}
            <template v-if="currentRestaurant?.title"> — {{ currentRestaurant.title }}</template>
          </span>
          <strong class="summary-value">{{ formatCurrency(walletAmount) }}</strong>
        </div>
      </UiCard>

      <UiCard class="summary-card pending-card">
        <div class="summary-icon">
          <i class="bx bx-time-five"></i>
        </div>
        <div class="summary-content">
          <span class="summary-label">{{ labels.pendingAmount }}</span>
          <strong class="summary-value">{{ formatCurrency(pendingAmount) }}</strong>
        </div>
      </UiCard>
    </section>

    <UiCard class="table-card">
      <div v-if="settlements.length" class="settlements-table-wrapper">
        <table class="settlements-table">
          <thead>
            <tr>
              <th>{{ labels.id }}</th>
              <th>{{ labels.restaurant }}</th>
              <th>{{ labels.amount }}</th>
              <th>{{ labels.status }}</th>
              <th>{{ labels.date }}</th>
              <th>{{ labels.actions }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="settlement in settlements" :key="settlement.id">
              <td class="mono" :data-label="labels.id"><span>#{{ settlement.id }}</span></td>
              <td :data-label="labels.restaurant"><span>{{ restaurantName(settlement.post_id) }}</span></td>
              <td class="mono amount-cell" :data-label="labels.amount">
                <span>{{ formatCurrency(settlement.amount) }}</span>
              </td>
              <td :data-label="labels.status">
                <span :class="['status-chip', statusClass(settlement.status)]">
                  {{ statusLabel(settlement.status) }}
                </span>
              </td>
              <td class="mono" :data-label="labels.date">
                <span>{{ formatDate(settlement.created_at) }}</span>
              </td>
              <td :data-label="labels.actions">
                <UiButton
                  v-if="settlement.status === 'pending'"
                  type="button"
                  class="delete-button"
                  ghost
                  @click="openDeleteModal(settlement.id)"
                >
                  <i class="bx bx-trash"></i>
                </UiButton>
                <span v-else class="no-action">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="empty-state">
        <i class="bx bx-receipt"></i>
        <p>{{ labels.noData }}</p>
        <button type="button" class="empty-action" @click="goToCreateSettlement">
          {{ labels.createFirst }}
        </button>
      </div>
    </UiCard>

    <section v-if="paginationLinks.length" class="settlements-pagination">
      <nav>
        <button
          v-for="link in paginationLinks"
          :key="link.label + (link.url || '')"
          :disabled="!link.url"
          type="button"
          class="page-button"
          :class="{ active: link.active }"
          @click="goToPage(link.url)"
          v-html="stripLabel(link.label)"
        />
      </nav>
    </section>

    <UiConfirmModal
      v-model="confirmState.open"
      :title="labels.confirmDeleteTitle"
      :message="labels.confirmDeleteMessage"
      :confirm-text="labels.delete"
      :cancel-text="labels.cancel"
      :danger="true"
      @confirm="confirmDeleteSettlement"
    />
  </div>
</template>

<script>
import { computed, reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';

export default {
  name: 'UserSettlements',
  layout: AppLayout,
  components: {
    UiButton,
    UiCard,
    UiSelect,
    UiConfirmModal,
    UiToastStack,
  },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => props.value);
    const { toasts, showToast, closeToast } = useToast();
    useFlashToast(showToast);

    const restaurants = computed(() => props.value.restaurants || []);
    const currentRestaurant = computed(() => props.value.current_restaurant || null);
    const settlements = computed(() => props.value.settlements?.data || []);
    const paginationLinks = computed(() => props.value.settlements?.links || []);
    const walletAmount = computed(() => props.value.walletAmount || 0);
    const pendingAmount = computed(() => props.value.pendingAmount || 0);

    const selectedRestaurantId = ref(currentRestaurant.value?.id || '');

    const labels = {
      title: 'تسویه‌حساب',
      subtitle: 'مدیریت درخواست‌های برداشت و وضعیت کیف پول',
      createRequest: 'درخواست تسویه حساب',
      selectRestaurant: 'انتخاب مجموعه',
      identityNotice: 'برای احراز هویت با شما تماس می‌گیریم.',
      walletBalance: 'موجودی کیف پول',
      pendingAmount: 'مبالغ در انتظار تایید',
      id: 'شناسه',
      restaurant: 'مجموعه',
      amount: 'مبلغ',
      status: 'وضعیت',
      date: 'تاریخ',
      actions: 'عملیات',
      delete: 'حذف',
      cancel: 'انصراف',
      noData: 'هنوز درخواست تسویه‌ای ثبت نشده است.',
      createFirst: 'ثبت اولین درخواست',
      confirmDeleteTitle: 'حذف درخواست تسویه',
      confirmDeleteMessage: 'آیا مطمئن هستید که می‌خواهید این درخواست را حذف کنید؟ مبلغ به کیف پول مجموعه بازمی‌گردد.',
    };

    const createSettlementUrl = computed(() => {
      const base = route('settlements.create');
      if (!base || base === '#') {
        return base;
      }
      if (!selectedRestaurantId.value) {
        return base;
      }
      return `${base}?restaurant_id=${encodeURIComponent(selectedRestaurantId.value)}`;
    });

    const goToCreateSettlement = () => {
      const url = createSettlementUrl.value;
      if (!url || url === '#') {
        showToast('error', 'مسیر ثبت درخواست در دسترس نیست.');
        return;
      }
      Inertia.visit(url);
    };

    const confirmState = reactive({
      open: false,
      settlementId: null,
    });

    const formatCurrency = (value) => {
      const number = Number(value) || 0;
      return `${new Intl.NumberFormat('fa-IR').format(number)} تومان`;
    };

    const formatDate = (value) => {
      if (!value) return '—';
      const date = new Date(value);
      if (Number.isNaN(date.getTime())) return value;
      return new Intl.DateTimeFormat('fa-IR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
      }).format(date);
    };

    const restaurantName = (id) => props.value.restaurantNames?.[id] || 'نامشخص';

    const statusLabel = (status) => {
      if (status === 'pending') return 'در انتظار تایید';
      if (status === 'approved') return 'تایید شده';
      if (status === 'rejected') return 'رد شده';
      return status || '—';
    };

    const statusClass = (status) => {
      if (status === 'pending') return 'status-pending';
      if (status === 'approved') return 'status-approved';
      if (status === 'rejected') return 'status-rejected';
      return 'status-unknown';
    };

    const submitRestaurantFilter = () => {
      const url = route('settlements');
      if (!url || url === '#') return;

      Inertia.get(url, { restaurant_id: selectedRestaurantId.value }, {
        preserveScroll: true,
        preserveState: false,
        replace: true,
      });
    };

    const reloadPage = () => {
      Inertia.reload({ preserveScroll: true, preserveState: true });
    };

    const goToPage = (url) => {
      if (!url) return;
      Inertia.visit(url, { preserveScroll: true });
    };

    const stripLabel = (label) => String(label).replace(/<[^>]*>/g, '');

    const openDeleteModal = (settlementId) => {
      confirmState.open = true;
      confirmState.settlementId = settlementId;
    };

    const confirmDeleteSettlement = () => {
      const settlementId = confirmState.settlementId;
      if (!settlementId) return;

      Inertia.delete(route('settlement.destroy', settlementId), {
        preserveScroll: true,
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'حذف درخواست انجام نشد. دوباره تلاش کنید.');
        },
      });

      confirmState.settlementId = null;
    };

    return {
      labels,
      restaurants,
      currentRestaurant,
      settlements,
      paginationLinks,
      walletAmount,
      pendingAmount,
      selectedRestaurantId,
      createSettlementUrl,
      confirmState,
      toasts,
      closeToast,
      formatCurrency,
      formatDate,
      restaurantName,
      statusLabel,
      statusClass,
      submitRestaurantFilter,
      reloadPage,
      goToPage,
      stripLabel,
      openDeleteModal,
      confirmDeleteSettlement,
      goToCreateSettlement,
    };
  },
};
</script>

<style scoped>
.settlements-page {
  max-width: 1120px;
  margin: 0 auto;
  padding: 24px 20px 40px;
}

.settlements-hero {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 18px;
  margin-bottom: 22px;
}

.settlements-hero h1 {
  font-size: 28px;
  margin: 0;
  color: var(--text-main, #0f172a);
}

.settlements-hero .subtitle {
  margin: 8px 0 0;
  color: var(--text-secondary, #64748b);
  line-height: 1.6;
}

.hero-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-block {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.filter-block label {
  color: var(--text-secondary, #64748b);
  font-size: 14px;
}

.notice-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  margin-bottom: 20px;
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.1);
  border: 1px solid rgba(227, 38, 82, 0.2);
  color: #e83d64;
  font-size: 14px;
}

.notice-banner i {
  font-size: 20px;
}

.settlements-summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 22px;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 20px;
}

.summary-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: 22px;
}

.wallet-card .summary-icon {
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
}

.pending-card .summary-icon {
  background: rgba(245, 158, 11, 0.14);
  color: #d97706;
}

.summary-content {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.summary-label {
  font-size: 14px;
  color: var(--text-secondary, #64748b);
  line-height: 1.5;
}

.summary-value {
  font-size: 24px;
  font-weight: 700;
  color: var(--text-main, #0f172a);
}

.table-card {
  padding: 0;
  overflow: hidden;
}

.settlements-table-wrapper {
  overflow-x: auto;
}

.settlements-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 760px;
}

.settlements-table th,
.settlements-table td {
  padding: 16px 18px;
  text-align: right;
  color: var(--text-main, #0f172a);
  border-bottom: 1px solid rgba(148, 163, 184, 0.12);
}

.settlements-table th {
  font-weight: 700;
  font-size: 14px;
  color: var(--text-secondary, #475569);
  background: rgba(148, 163, 184, 0.06);
}

.mono {
  font-variant-numeric: tabular-nums;
}

.amount-cell {
  font-weight: 700;
}

.status-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 6px 12px;
  border-radius: 10px;
  font-size: 13px;
  min-width: 108px;
}

.status-pending {
  background: rgba(250, 204, 21, 0.16);
  color: var(--text-main);
}

.status-approved {
  background: rgba(34, 197, 94, 0.16);
  color: #166534;
}

.status-rejected {
  background: rgba(244, 63, 94, 0.16);
  color: #b91c1c;
}

.status-unknown {
  background: rgba(148, 163, 184, 0.16);
  color: #475569;
}

.delete-button {
  background: transparent !important;
  box-shadow: none !important;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #dc2626 !important;
  border-color: rgba(239, 68, 68, 0.25) !important;
}

.no-action {
  color: var(--text-secondary, #94a3b8);
}

.empty-state {
  padding: 52px 24px;
  text-align: center;
  color: var(--text-secondary, #64748b);
}

.empty-state i {
  font-size: 42px;
  margin-bottom: 12px;
  display: block;
}

.empty-state p {
  margin: 0 0 12px;
}

.empty-action {
  border: 0;
  background: transparent;
  color: var(--primary, #e32652);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.settlements-pagination {
  margin-top: 24px;
  display: flex;
  justify-content: center;
}

.settlements-pagination nav {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.page-button {
  border: 1px solid rgba(148, 163, 184, 0.3);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  padding: 10px 16px;
  cursor: pointer;
  min-width: 48px;
}

.page-button.active {
  background: rgba(227, 38, 82, 0.12);
  border-color: rgba(227, 38, 82, 0.35);
  color: #e83d64;
  font-weight: 700;
}

.page-button:disabled {
  opacity: 0.5;
  cursor: default;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

@media (max-width: 900px) {
  .settlements-summary-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .settlements-page {
    padding: 16px 12px 24px;
    max-width: 100%;
    box-sizing: border-box;
  }

  .settlements-hero {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    margin-bottom: 16px;
  }

  .settlements-hero h1 {
    font-size: 20px;
  }

  .settlements-hero .subtitle {
    font-size: 14px;
    margin-top: 4px;
  }

  .hero-actions {
    width: 100%;
    gap: 8px;
  }

  .hero-actions .refresh-button,
  .hero-actions .ui-button {
    flex: 1;
    justify-content: center;
  }

  .notice-banner {
    padding: 12px 14px;
    font-size: 13px;
    margin-bottom: 16px;
  }

  .settlements-summary-grid {
    gap: 12px;
    margin-bottom: 16px;
  }

  .summary-card {
    padding: 14px;
  }

  .summary-label {
    font-size: 12px;
  }

  .summary-value {
    font-size: 18px;
  }

  .table-card {
    padding: 0;
    background: transparent;
    border: 0;
    box-shadow: none;
  }

  .settlements-table-wrapper {
    overflow: visible;
    background: transparent;
    border: 0;
    box-shadow: none;
    border-radius: 0;
  }

  .settlements-table {
    min-width: 0;
    border-collapse: separate;
    border-spacing: 0 12px;
    font-size: 13px;
  }

  .settlements-table thead {
    display: none;
  }

  .settlements-table,
  .settlements-table tbody,
  .settlements-table tr,
  .settlements-table td {
    display: block;
    width: 100%;
  }

  .settlements-table tbody tr {
    padding: 6px 14px;
    border-radius: 10px;
    background: var(--panel-bg, #fff);
    border: 1px solid rgba(148, 163, 184, 0.14);
    box-shadow: 0 14px 34px rgba(15, 23, 42, 0.06);
    box-sizing: border-box;
  }

  .settlements-table td {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 11px 0;
    font-size: 13px;
    line-height: 1.7;
    text-align: left;
    border-bottom: 1px dashed rgba(148, 163, 184, 0.18);
    overflow-wrap: anywhere;
    direction: ltr;
  }

  .settlements-table td:last-child {
    border-bottom: 0;
  }

  .settlements-table td::before {
    content: attr(data-label);
    flex: 0 0 auto;
    color: var(--text-secondary, #64748b);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    direction: rtl;
  }

  .settlements-table td > * {
    direction: rtl;
    text-align: left;
  }

  .status-chip {
    padding: 5px 10px;
    font-size: 12px;
    min-width: auto;
  }

  .settlements-pagination nav {
    gap: 8px;
  }

  .page-button {
    padding: 8px 12px;
    font-size: 12px;
    min-width: 40px;
  }
}

@media (max-width: 480px) {
  .settlements-page {
    padding: 12px 10px 20px;
  }

  .settlements-hero {
    gap: 10px;
    margin-bottom: 12px;
  }

  .settlements-hero h1 {
    font-size: 18px;
  }

  .settlements-hero .subtitle {
    font-size: 13px;
  }

  .hero-actions {
    flex-direction: column;
  }

  .hero-actions .refresh-button,
  .hero-actions .ui-button {
    width: 100%;
    flex: none;
  }

  .summary-card {
    padding: 12px;
  }

  .summary-icon {
    width: 40px;
    height: 40px;
    font-size: 18px;
  }

  .summary-label {
    font-size: 11px;
  }

  .summary-value {
    font-size: 16px;
  }

  .settlements-table {
    border-spacing: 0 10px;
    font-size: 12px;
  }

  .settlements-table tbody tr {
    padding: 4px 12px;
    border-radius: 10px;
  }

  .settlements-table td {
    gap: 10px;
    padding: 10px 0;
    font-size: 12px;
  }

  .settlements-table td::before {
    font-size: 11px;
  }

  .status-chip {
    padding: 4px 8px;
    font-size: 11px;
  }

  .empty-state {
    padding: 36px 16px;
  }

  .settlements-pagination {
    margin-top: 16px;
  }
}
</style>
