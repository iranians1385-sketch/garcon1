<template>
  <div class="sales-rep-withdrawals">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="hero">
      <h1>برداشت</h1>
      <p class="subtitle">درخواست برداشت از موجودی کمیسیون</p>
    </section>

    <UiCard class="balance-card">
      <div>
        <span class="label">موجودی قابل برداشت</span>
        <strong>{{ formatCurrency(balance) }}</strong>
      </div>
    </UiCard>

    <UiCard v-if="!hasPendingRequest" class="form-card">
      <h2>ثبت درخواست برداشت</h2>
      <form class="withdraw-form" @submit.prevent="submit">
        <div class="field">
          <label for="amount">مبلغ (تومان)</label>
          <UiInput
            id="amount"
            v-model="form.amount"
            type="number"
            :min="minAmount"
            :max="balance"
            :invalid="!!form.errors.amount"
            placeholder="حداقل ۱۰,۰۰۰ تومان"
          />
          <p v-if="form.errors.amount" class="field-error">{{ form.errors.amount }}</p>
        </div>
        <div class="field">
          <label for="bank_info">اطلاعات حساب بانکی</label>
          <textarea
            id="bank_info"
            v-model="form.bank_info"
            rows="3"
            class="bank-textarea"
            :class="{ invalid: !!form.errors.bank_info }"
            placeholder="شماره شبا، نام بانک، صاحب حساب..."
          />
          <p v-if="form.errors.bank_info" class="field-error">{{ form.errors.bank_info }}</p>
        </div>
        <UiButton type="submit" :disabled="form.processing">
          <span v-if="form.processing"><i class="bx bx-loader-alt bx-spin"></i> در حال ثبت...</span>
          <span v-else>ثبت درخواست</span>
        </UiButton>
      </form>
    </UiCard>

    <UiCard v-else class="notice-card">
      <i class="bx bx-info-circle"></i>
      <span>یک درخواست برداشت در انتظار تایید دارید. تا زمان بررسی، درخواست جدید ثبت نمی‌شود.</span>
    </UiCard>

    <UiCard class="table-card">
      <h2>تاریخچه درخواست‌ها</h2>
      <div v-if="withdrawals.data?.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>شناسه</th>
              <th>مبلغ</th>
              <th>وضعیت</th>
              <th>اطلاعات بانکی</th>
              <th>تاریخ</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in withdrawals.data" :key="item.id">
              <td>#{{ item.id }}</td>
              <td class="mono">{{ formatCurrency(item.amount) }}</td>
              <td><span :class="['status', item.status]">{{ statusLabel(item.status) }}</span></td>
              <td class="bank-cell">{{ item.bank_info }}</td>
              <td>{{ formatDate(item.created_at) }}</td>
              <td>
                <UiButton
                  v-if="item.status === 'pending'"
                  type="button"
                  ghost
                  @click="cancelWithdrawal(item.id)"
                >
                  لغو
                </UiButton>
                <span v-else-if="item.admin_response" class="admin-note">{{ item.admin_response }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="empty">هنوز درخواستی ثبت نشده است.</p>
    </UiCard>
  </div>
</template>

<script>
import { computed } from 'vue';
import { Inertia, useForm, usePage } from '@inertiajs/inertia-vue3';
import SalesRepLayout from '../../Layouts/SalesRepLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';

export default {
  name: 'SalesRepWithdrawals',
  layout: SalesRepLayout,
  components: { UiButton, UiCard, UiInput, UiToastStack },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);
    const { toasts, closeToast, showToast } = useToast();
    useFlashToast(showToast);

    const form = useForm({
      amount: '',
      bank_info: '',
    });

    const formatCurrency = (value) => `${new Intl.NumberFormat('fa-IR').format(Number(value) || 0)} تومان`;
    const formatDate = (value) => {
      if (!value) return '—';
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('fa-IR').format(date);
    };
    const statusLabel = (status) => {
      if (status === 'pending') return 'در انتظار';
      if (status === 'approved') return 'تایید شده';
      if (status === 'rejected') return 'رد شده';
      return status;
    };

    const submit = () => {
      form.post(route('sales-rep.withdrawals.store'), {
        preserveScroll: true,
        onError: (errors) => showToast('error', firstFormError(errors) || 'ثبت درخواست انجام نشد.'),
      });
    };

    const cancelWithdrawal = (id) => {
      if (!confirm('درخواست لغو شود و مبلغ به موجودی برگردد؟')) return;
      Inertia.delete(route('sales-rep.withdrawals.destroy', { withdrawal: id }), {
        preserveScroll: true,
        onError: (errors) => showToast('error', firstFormError(errors) || 'لغو انجام نشد.'),
      });
    };

    return {
      form,
      route,
      toasts,
      closeToast,
      balance: computed(() => props.value.balance ?? 0),
      minAmount: computed(() => props.value.minAmount ?? 10000),
      hasPendingRequest: computed(() => props.value.hasPendingRequest ?? false),
      withdrawals: computed(() => props.value.withdrawals ?? { data: [] }),
      formatCurrency,
      formatDate,
      statusLabel,
      submit,
      cancelWithdrawal,
    };
  },
};
</script>

<style scoped>
.sales-rep-withdrawals { max-width: 900px; margin: 0 auto; padding: 24px; }
.hero h1 { margin: 0; font-size: 1.55rem; }
.subtitle { margin: 0.3rem 0 12px; color: var(--text-muted, #64748b); }
.balance-card { margin-bottom: 16px; padding: 16px 18px; }
.label { display: block; font-size: 0.82rem; color: var(--text-muted, #64748b); }
.form-card, .table-card { padding: 18px; margin-bottom: 16px; }
.form-card h2, .table-card h2 { margin: 0 0 14px; font-size: 1rem; }
.withdraw-form { display: grid; gap: 14px; }
.field label { display: block; margin-bottom: 6px; font-size: 0.88rem; }
.bank-textarea {
  width: 100%; border: 1px solid var(--panel-border, #e2e8f0); border-radius: 10px;
  padding: 10px 12px; font-family: inherit; resize: vertical; background:transparent;
}
.bank-textarea.invalid { border-color: #dc2626; }
.field-error { color: #dc2626; font-size: 0.82rem; margin-top: 4px; }
.notice-card { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 16px; color: #b45309; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 10px 12px; text-align: right; border-bottom: 1px solid var(--panel-border, #e2e8f0); font-size: 0.86rem; }
.mono { font-variant-numeric: tabular-nums; }
.bank-cell { max-width: 200px; white-space: pre-wrap; word-break: break-word; }
.status.pending { color: #b45309; }
.status.approved { color: #16a34a; }
.status.rejected { color: #dc2626; }
.admin-note { font-size: 0.8rem; color: var(--text-muted, #64748b); }
.empty { text-align: center; color: var(--text-muted, #64748b); padding: 16px 0; }
</style>
