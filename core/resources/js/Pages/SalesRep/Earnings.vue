<template>
  <div class="sales-rep-earnings">
    <section class="hero">
      <h1>درآمدها</h1>
      <p class="subtitle">تاریخچه کمیسیون دریافتی از کارمزد پلتفرم</p>
    </section>

    <UiCard class="balance-card">
      <span>موجودی فعلی</span>
      <strong>{{ formatCurrency(balance) }}</strong>
    </UiCard>

    <UiCard class="table-card">
      <div v-if="earnings.data?.length" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>مجموعه</th>
              <th>مالک</th>
              <th>سفارش</th>
              <th>کارمزد پلتفرم</th>
              <th>نرخ</th>
              <th>کمیسیون</th>
              <th>منبع</th>
              <th>تاریخ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in earnings.data" :key="item.id">
              <td>{{ item.restaurant_title || '—' }}</td>
              <td>{{ item.owner_name || '—' }}</td>
              <td>#{{ item.order_id || '—' }}</td>
              <td class="mono">{{ formatCurrency(item.platform_fee_toman) }}</td>
              <td>{{ item.commission_rate }}٪</td>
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

      <div v-if="earnings.links?.length > 3" class="pagination">
        <button
          v-for="link in earnings.links"
          :key="link.label"
          type="button"
          :disabled="!link.url || link.active"
          :class="{ active: link.active }"
          @click="goToPage(link.url)"
          v-html="link.label"
        />
      </div>
    </UiCard>
  </div>
</template>

<script>
import { computed } from 'vue';
import { Inertia, usePage } from '@inertiajs/inertia-vue3';
import SalesRepLayout from '../../Layouts/SalesRepLayout.vue';
import UiCard from '../../components/ui/UiCard.vue';

export default {
  name: 'SalesRepEarnings',
  layout: SalesRepLayout,
  components: { UiCard },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});

    const formatCurrency = (value) => `${new Intl.NumberFormat('fa-IR').format(Number(value) || 0)} تومان`;
    const formatDate = (value) => {
      if (!value) return '—';
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('fa-IR').format(date);
    };
    const sourceLabel = (source) => {
      if (source === 'online') return 'آنلاین';
      if (source === 'counter') return 'در محل';
      return 'اصلاح';
    };
    const goToPage = (url) => {
      if (url) Inertia.visit(url, { preserveScroll: true });
    };

    return {
      balance: computed(() => props.value.balance ?? 0),
      earnings: computed(() => props.value.earnings ?? { data: [], links: [] }),
      formatCurrency,
      formatDate,
      sourceLabel,
      goToPage,
    };
  },
};
</script>

<style scoped>
.sales-rep-earnings { max-width: 1120px; margin: 0 auto; padding: 24px; }
.hero h1 { margin: 0; font-size: 1.55rem; }
.subtitle { margin: 0.3rem 0 12px; color: var(--text-muted, #64748b); }
.balance-card { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding: 16px 18px; }
.balance-card strong { font-size: 1.15rem; }
.table-card { padding: 0; overflow: hidden; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 12px 14px; text-align: right; border-bottom: 1px solid var(--panel-border, #e2e8f0); font-size: 0.88rem; }
.mono { font-variant-numeric: tabular-nums; }
.negative { color: #dc2626; }
.empty { padding: 24px; text-align: center; color: var(--text-muted, #64748b); }
.pagination { display: flex; flex-wrap: wrap; gap: 6px; padding: 14px; }
.pagination button {
  border: 1px solid var(--panel-border, #e2e8f0); background: transparent; border-radius: 10px;
  padding: 6px 10px; cursor: pointer;
}
.pagination button.active { background: #e32652; color: #fff; border-color: #e32652; }
.pagination button:disabled { opacity: 0.5; cursor: default; }
</style>
