<template>
  <div class="sales-rep-dashboard">
    <section class="hero">
      <div>
        <h1>داشبورد نماینده فروش</h1>
        <p class="subtitle">خلاصه درآمد و وضعیت کمیسیون شما</p>
      </div>
    </section>

    <section class="summary-grid">
      <UiCard class="summary-card">
        <div class="summary-icon"><i class="bx bx-wallet"></i></div>
        <div>
          <span class="label">موجودی قابل برداشت</span>
          <strong class="value">{{ formatCurrency(balance) }}</strong>
        </div>
      </UiCard>
      <UiCard class="summary-card">
        <div class="summary-icon"><i class="bx bx-trending-up"></i></div>
        <div>
          <span class="label">مجموع درآمد</span>
          <strong class="value">{{ formatCurrency(totalEarnings) }}</strong>
        </div>
      </UiCard>
      <UiCard class="summary-card">
        <div class="summary-icon"><i class="bx bx-group"></i></div>
        <div>
          <span class="label">مجموعه‌های معرفی‌شده</span>
          <strong class="value">{{ referredOwnersCount }}</strong>
        </div>
      </UiCard>
      <UiCard class="summary-card">
        <div class="summary-icon"><i class="bx bx-percent"></i></div>
        <div>
          <span class="label">نرخ کمیسیون شما</span>
          <strong class="value">{{ commissionRate }}٪ از کارمزد</strong>
        </div>
      </UiCard>
    </section>

    <UiCard v-if="pendingWithdrawalAmount > 0" class="notice-card">
      <i class="bx bx-time-five"></i>
      <span>مبلغ {{ formatCurrency(pendingWithdrawalAmount) }} در انتظار تایید برداشت است.</span>
    </UiCard>

    <UiCard class="table-card">
      <header class="card-header">
        <h2>آخرین درآمدها</h2>
        <Link :href="route('sales-rep.earnings')" class="link-more">مشاهده همه</Link>
      </header>
      <div v-if="recentEarnings.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>مجموعه</th>
              <th>مالک</th>
              <th>کارمزد پلتفرم</th>
              <th>کمیسیون</th>
              <th>منبع</th>
              <th>تاریخ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in recentEarnings" :key="item.id">
              <td>{{ item.restaurant_title || '—' }}</td>
              <td>{{ item.owner_name || '—' }}</td>
              <td class="mono">{{ formatCurrency(item.platform_fee_toman) }}</td>
              <td class="mono" :class="{ negative: item.commission_toman < 0 }">
                {{ formatCurrency(item.commission_toman) }}
              </td>
              <td>{{ sourceLabel(item.source) }}</td>
              <td>{{ formatDate(item.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="empty">هنوز درآمدی ثبت نشده است.</p>
    </UiCard>
  </div>
</template>

<script>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import SalesRepLayout from '../../Layouts/SalesRepLayout.vue';
import UiCard from '../../components/ui/UiCard.vue';
import { useAppRoute } from '../../composables/useAppRoute';

export default {
  name: 'SalesRepDashboard',
  layout: SalesRepLayout,
  components: { UiCard, Link },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const formatCurrency = (value) => `${new Intl.NumberFormat('fa-IR').format(Number(value) || 0)} تومان`;
    const formatDate = (value) => {
      if (!value) return '—';
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('fa-IR').format(date);
    };
    const sourceLabel = (source) => {
      if (source === 'online') return 'پرداخت آنلاین';
      if (source === 'counter') return 'پرداخت در محل';
      return 'اصلاح';
    };

    return {
      route,
      balance: computed(() => props.value.balance ?? 0),
      totalEarnings: computed(() => props.value.totalEarnings ?? 0),
      referredOwnersCount: computed(() => props.value.referredOwnersCount ?? 0),
      pendingWithdrawalAmount: computed(() => props.value.pendingWithdrawalAmount ?? 0),
      commissionRate: computed(() => props.value.commissionRate ?? 0),
      recentEarnings: computed(() => props.value.recentEarnings ?? []),
      formatCurrency,
      formatDate,
      sourceLabel,
    };
  },
};
</script>

<style scoped>
.sales-rep-dashboard { max-width: 1120px; margin: 0 auto; padding: 24px; }
.hero h1 { margin: 0; font-size: 1.55rem; }
.subtitle { margin: 0.35rem 0 0; color: var(--text-muted, #64748b); }
.summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin: 14px 0; }
.summary-card { display: flex; align-items: center; gap: 14px; padding: 18px; }
.summary-icon {
  width: 44px; height: 44px; border-radius: 10px; display: grid; place-items: center;
  background: rgba(227, 38, 82, 0.12); color: #e32652; font-size: 1.3rem;
}
.label { display: block; font-size: 0.82rem; color: var(--text-muted, #64748b); }
.value { display: block; margin-top: 4px; font-size: 1.1rem; }
.notice-card { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding: 14px 16px; color: #b45309; }
.table-card { padding: 0; overflow: hidden; }
.card-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 18px; border-bottom: 1px solid var(--panel-border, #e2e8f0); }
.card-header h2 { margin: 0; font-size: 1rem; }
.link-more { color: #e32652; text-decoration: none; font-size: 0.86rem; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 12px 14px; text-align: right; border-bottom: 1px solid var(--panel-border, #e2e8f0); font-size: 0.88rem; }
th { color: var(--text-muted, #64748b); font-weight: 600; }
.mono { font-variant-numeric: tabular-nums; }
.negative { color: #dc2626; }
.empty { padding: 24px; text-align: center; color: var(--text-muted, #64748b); }
</style>
