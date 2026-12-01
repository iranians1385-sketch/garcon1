<template>
  <div class="salary-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="salary-hero">
      <div>
        <h1>{{ labels.title }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
      </div>

    </section>

    <UiCard v-if="restaurants.length > 1" class="filter-card">
      <div class="filter-block">
        <label>{{ labels.selectRestaurant }}</label>
        <UiSelect v-model="selectedRestaurantId" @update:modelValue="submitRestaurantFilter">
          <option v-for="restaurant in restaurants" :key="restaurant.id" :value="String(restaurant.id)">
            {{ restaurant.title }}
          </option>
        </UiSelect>
      </div>
    </UiCard>

    <section class="salary-summary-grid">
      <UiCard class="summary-card balance-card">
        <div class="summary-icon">
          <i class="bx bx-wallet"></i>
        </div>
        <div class="summary-content">
          <span class="summary-label">
            {{ labels.restaurantBalance }}
            <template v-if="selectedRestaurant?.title"> — {{ selectedRestaurant.title }}</template>
          </span>
          <strong class="summary-value">{{ formatCurrency(restaurantBalance) }}</strong>
          <span class="summary-hint">{{ balanceHint }}</span>
        </div>
      </UiCard>

      <UiCard class="summary-card staff-card">
        <div class="summary-icon">
          <i class="bx bx-group"></i>
        </div>
        <div class="summary-content">
          <span class="summary-label">{{ labels.staffCount }}</span>
          <strong class="summary-value">{{ staff.length }}</strong>
          <span class="summary-hint">{{ staffCountHint }}</span>
        </div>
      </UiCard>
    </section>

    <UiCard class="pay-card">
      <div class="card-header">
        <i class="bx bx-send"></i>
        <h2>{{ labels.paySalary }}</h2>
      </div>

      <form v-if="canPay" class="pay-form" @submit.prevent="openPayConfirm">
        <div class="form-grid">
          <div class="field">
            <label for="staff-member">{{ labels.selectStaff }}</label>
            <UiSelect
              id="staff-member"
              v-model="form.user_id"
              :invalid="!!form.errors.user_id"
            >
              <option value="">{{ labels.selectStaffPlaceholder }}</option>
              <option v-for="member in staff" :key="member.id" :value="String(member.id)">
                {{ member.name }}
              </option>
            </UiSelect>
            <p v-if="form.errors.user_id" class="field-error">{{ form.errors.user_id }}</p>
          </div>

          <div class="field">
            <label for="amount">{{ labels.amount }}</label>
            <div class="amount-input-wrap">
              <UiInput
                id="amount"
                v-model="form.amount"
                type="number"
                min="1"
                :max="restaurantBalance || undefined"
                step="1"
                :invalid="!!form.errors.amount"
                :placeholder="labels.amountPlaceholder"
              />
              <span class="currency-suffix">{{ labels.currency }}</span>
            </div>
            <p class="field-hint">{{ labels.maxAmountHint }}: {{ formatCurrency(restaurantBalance) }}</p>
            <p v-if="form.errors.amount" class="field-error">{{ form.errors.amount }}</p>
          </div>
        </div>

        <div class="field">
          <label for="description">{{ labels.description }}</label>
          <UiInput
            id="description"
            v-model="form.description"
            type="text"
            :invalid="!!form.errors.description"
            :placeholder="labels.descriptionPlaceholder"
          />
          <p v-if="form.errors.description" class="field-error">{{ form.errors.description }}</p>
        </div>

        <div class="form-actions">
          <UiButton type="submit" :disabled="form.processing || !isFormReady">
            <span v-if="form.processing" class="btn-loading">
              <i class="bx bx-loader-alt bx-spin"></i>
              {{ labels.processing }}
            </span>
            <span v-else>
              <i class="bx bx-check-circle"></i>
              {{ labels.processPayment }}
            </span>
          </UiButton>
        </div>
      </form>

      <div v-else class="empty-pay-state" role="status">
        <i class="bx bx-info-circle"></i>
        <p>{{ payUnavailableMessage }}</p>
      </div>
    </UiCard>

    <UiCard class="table-card">
      <div class="card-header">
        <i class="bx bx-history"></i>
        <h2>{{ labels.historyTitle }}</h2>
      </div>

      <div v-if="historyItems.length" class="salary-table-wrapper">
        <table class="salary-table">
          <thead>
            <tr>
              <th>{{ labels.date }}</th>
              <th>{{ labels.staffMember }}</th>
              <th>{{ labels.amount }}</th>
              <th>{{ labels.description }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="payment in historyItems" :key="payment.id">
              <td class="mono">{{ formatDate(payment.created_at) }}</td>
              <td>{{ payment.user?.name || '—' }}</td>
              <td class="mono amount-cell">{{ formatCurrency(payment.amount) }}</td>
              <td>{{ payment.description || '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="empty-state">
        <i class="bx bx-receipt"></i>
        <p>{{ labels.noHistory }}</p>
      </div>
    </UiCard>

    <section v-if="paginationLinks.length" class="salary-pagination">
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
      v-model="confirmPayOpen"
      :title="labels.confirmPayTitle"
      :message="confirmPayMessage"
      :confirm-text="labels.confirmPay"
      :cancel-text="labels.cancel"
      @confirm="submitPayment"
    />
  </div>
</template>

<script>
import { computed, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';

export default {
  name: 'UserSalary',
  layout: AppLayout,
  components: {
    UiButton,
    UiCard,
    UiInput,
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
    const selectedRestaurant = computed(() => props.value.selectedRestaurant || null);
    const staff = computed(() => props.value.staff || []);
    const historyItems = computed(() => props.value.salaryHistory?.data || []);
    const paginationLinks = computed(() => props.value.salaryHistory?.links || []);
    const restaurantBalance = computed(() => Number(props.value.restaurantBalance) || 0);

    const selectedRestaurantId = ref(String(selectedRestaurant.value?.id || restaurants.value[0]?.id || ''));

    const form = useForm({
      restaurant_id: selectedRestaurantId.value,
      user_id: '',
      amount: '',
      description: '',
    });

    const confirmPayOpen = ref(false);

    const labels = {
      title: 'مدیریت حقوق',
      subtitle: 'پرداخت حقوق به کارمندان و مشاهده تاریخچه پرداخت‌ها',
      selectRestaurant: 'انتخاب مجموعه',
      restaurantBalance: 'موجودی مجموعه',
      staffCount: 'تعداد کارمندان',
      paySalary: 'پرداخت حقوق',
      selectStaff: 'انتخاب کارمند',
      selectStaffPlaceholder: 'یک کارمند را انتخاب کنید',
      amount: 'مبلغ',
      amountPlaceholder: 'مثلاً ۵۰۰۰۰۰',
      currency: 'تومان',
      maxAmountHint: 'حداکثر قابل پرداخت',
      description: 'توضیحات (اختیاری)',
      descriptionPlaceholder: 'مثلاً حقوق ماهانه',
      processPayment: 'ثبت پرداخت',
      processing: 'در حال پردازش...',
      historyTitle: 'تاریخچه پرداخت حقوق',
      date: 'تاریخ',
      staffMember: 'کارمند',
      noHistory: 'هنوز پرداخت حقوقی ثبت نشده است.',
      confirmPayTitle: 'تایید پرداخت حقوق',
      confirmPay: 'تایید و پرداخت',
      cancel: 'انصراف',
    };

    watch(
      () => selectedRestaurant.value?.id,
      (nextId) => {
        const id = String(nextId || restaurants.value[0]?.id || '');
        selectedRestaurantId.value = id;
        form.restaurant_id = id;
      },
      { immediate: true }
    );

    const balanceHint = computed(() => {
      if (!selectedRestaurant.value) {
        return 'ابتدا یک مجموعه را انتخاب کنید';
      }
      return 'موجودی فعلی مجموعه انتخاب‌شده';
    });

    const staffCountHint = computed(() => {
      if (!selectedRestaurant.value) {
        return '—';
      }
      if (!staff.value.length) {
        return 'کارمندی برای این مجموعه ثبت نشده است';
      }
      return 'کارمندان فعال این مجموعه';
    });

    const canPay = computed(() => Boolean(selectedRestaurant.value) && staff.value.length > 0);

    const payUnavailableMessage = computed(() => {
      if (!selectedRestaurant.value) {
        return 'لطفاً ابتدا یک مجموعه را انتخاب کنید.';
      }
      return 'کارمندی برای این مجموعه ثبت نشده است.';
    });

    const isFormReady = computed(() => {
      const amount = Number(form.amount);
      return Boolean(form.user_id)
        && amount >= 1
        && amount <= restaurantBalance.value;
    });

    const selectedStaffName = computed(() => {
      const member = staff.value.find((item) => String(item.id) === String(form.user_id));
      return member?.name || 'کارمند';
    });

    const confirmPayMessage = computed(() => {
      const amount = formatCurrency(form.amount);
      return `آیا از پرداخت ${amount} به ${selectedStaffName.value} مطمئن هستید؟`;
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
      }).format(date);
    };

    const submitRestaurantFilter = () => {
      const url = route('salary.index');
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

    const openPayConfirm = () => {
      if (!isFormReady.value) {
        showToast('error', 'لطفاً کارمند و مبلغ معتبر را وارد کنید.');
        return;
      }
      confirmPayOpen.value = true;
    };

    const submitPayment = () => {
      form.post(route('salary.pay'), {
        preserveScroll: true,
        onSuccess: () => {
          form.reset('user_id', 'amount', 'description');
        },
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'پرداخت انجام نشد. دوباره تلاش کنید.');
        },
      });
    };

    return {
      labels,
      restaurants,
      selectedRestaurant,
      staff,
      historyItems,
      paginationLinks,
      restaurantBalance,
      selectedRestaurantId,
      form,
      confirmPayOpen,
      toasts,
      closeToast,
      balanceHint,
      staffCountHint,
      canPay,
      payUnavailableMessage,
      isFormReady,
      confirmPayMessage,
      formatCurrency,
      formatDate,
      submitRestaurantFilter,
      reloadPage,
      goToPage,
      stripLabel,
      openPayConfirm,
      submitPayment,
    };
  },
};
</script>

<style scoped>
.salary-page {
  max-width: 1120px;
  margin: 0 auto;
  padding: 24px 20px 40px;
}

.salary-hero {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 18px;
  margin-bottom: 22px;
}

.salary-hero h1 {
  font-size: 28px;
  margin: 0;
  color: var(--text-main, #0f172a);
}

.salary-hero .subtitle {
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

.salary-summary-grid {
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
  flex-shrink: 0;
}

.balance-card .summary-icon {
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
}

.staff-card .summary-icon {
  background: rgba(16, 185, 129, 0.12);
  color: #059669;
}

.summary-content {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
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

.summary-hint {
  font-size: 12px;
  color: var(--text-secondary, #94a3b8);
}

.pay-card,
.table-card {
  margin-bottom: 20px;
}

.card-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 18px;
  color: var(--text-main, #0f172a);
}

.card-header i {
  font-size: 22px;
  color: #e32652;
}

.card-header h2 {
  margin: 0;
  font-size: 18px;
}

.pay-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.field label {
  font-size: 14px;
  color: var(--text-secondary, #64748b);
}

.amount-input-wrap {
  position: relative;
}

.amount-input-wrap .ui-input {
  padding-left: 72px;
}

.currency-suffix {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-secondary, #64748b);
  font-size: 13px;
  pointer-events: none;
}

.field-hint {
  margin: 0;
  font-size: 12px;
  color: var(--text-secondary, #94a3b8);
}

.field-error {
  margin: 0;
  font-size: 13px;
  color: #dc2626;
}

.form-actions {
  display: flex;
  justify-content: flex-start;
}

.form-actions .ui-button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.btn-loading {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.empty-pay-state {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 16px;
  border-radius: 10px;
  background: rgba(245, 158, 11, 0.1);
  border: 1px solid rgba(245, 158, 11, 0.22);
  color: #92400e;
}

.empty-pay-state i {
  font-size: 20px;
  margin-top: 2px;
}

.empty-pay-state p {
  margin: 0;
  line-height: 1.6;
}

.table-card {
  padding: 0;
  overflow: hidden;
}

.table-card .card-header {
  padding: 20px 20px 0;
}

.salary-table-wrapper {
  overflow-x: auto;
}

.salary-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 680px;
}

.salary-table th,
.salary-table td {
  padding: 16px 18px;
  text-align: right;
  color: var(--text-main, #0f172a);
  border-bottom: 1px solid rgba(148, 163, 184, 0.12);
}

.salary-table th {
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
  color: #059669;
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
  margin: 0;
}

.salary-pagination {
  margin-top: 8px;
  display: flex;
  justify-content: center;
}

.salary-pagination nav {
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
  .salary-summary-grid,
  .form-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 680px) {
  .salary-page {
    padding: 16px 14px 30px;
  }

  .salary-hero {
    flex-direction: column;
    align-items: stretch;
  }

  .hero-actions {
    width: 100%;
  }

  .hero-actions .refresh-button {
    flex: 1;
  }

  .salary-table {
    min-width: 620px;
  }
}
</style>
