<template>
  <LoyaltyShell
    :title="labels.customers || 'مشتریان'"
    :subtitle="labels.club || 'باشگاه مشتریان'"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    :show-restaurant-filter="false"
  >
    <UiCard class="loyalty-filter-card">
      <div class="customers-filters">
        <div class="loyalty-field" v-if="restaurants.length">
          <label>{{ labels.restaurant || 'مجموعه' }}</label>
          <UiSelect v-model="form.restaurant_id" @update:modelValue="applyFilters">
            <option v-for="r in restaurants" :key="r.id" :value="String(r.id)">{{ r.title }}</option>
          </UiSelect>
        </div>
        <div v-if="!assistMode" class="loyalty-field">
          <label>جستجو</label>
          <UiInput v-model="form.q" placeholder="نام، موبایل یا کد معرف" @keyup.enter="applyFilters" />
        </div>
        <div class="loyalty-field">
          <label>سطح</label>
          <UiSelect v-model="form.tier_id" @update:modelValue="applyFilters">
            <option value="">همه سطوح</option>
            <option v-for="t in tiers" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
          </UiSelect>
        </div>
        <div class="loyalty-field">
          <label>&nbsp;</label>
          <UiButton type="button" @click="applyFilters">
            <i class="bx bx-search"></i>
            {{ labels.search || 'جستجو' }}
          </UiButton>
        </div>
      </div>
    </UiCard>

    <UiCard class="loyalty-table-card">
      <div v-if="rows.length" class="loyalty-table-wrap">
        <table class="loyalty-table">
          <thead>
            <tr>
              <th>نام</th>
              <th>موبایل</th>
              <th>سطح</th>
              <th>امتیاز</th>
              <th v-if="!assistMode">سفارش‌ها</th>
              <th v-if="!assistMode">آخرین سفارش</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in rows" :key="c.id">
              <td data-label="نام">{{ c.name || '—' }}</td>
              <td class="mono" data-label="موبایل">{{ c.phone }}</td>
              <td data-label="سطح">{{ c.tier?.name || '—' }}</td>
              <td class="mono" data-label="امتیاز">{{ formatNumber(c.points_balance) }}</td>
              <td v-if="!assistMode" class="mono" data-label="سفارش‌ها">{{ formatNumber(c.lifetime_orders) }}</td>
              <td v-if="!assistMode" data-label="آخرین سفارش">{{ c.last_order_at || '—' }}</td>
              <td data-label="عملیات">
                <Link :href="showUrl(c.id)" class="loyalty-link">جزئیات</Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="loyalty-empty-state">
        <i class="bx bx-user-x"></i>
        <p>{{ emptyMessage }}</p>
        <UiButton v-if="hasActiveFilters" type="button" ghost @click="clearFilters">پاک کردن فیلتر</UiButton>
      </div>
    </UiCard>

    <nav v-if="paginationLinks.length > 3" class="loyalty-pagination" aria-label="صفحه‌بندی مشتریان">
      <button
        v-for="link in paginationLinks"
        :key="link.label + (link.url || '')"
        type="button"
        class="loyalty-page-btn"
        :class="{ active: link.active }"
        :disabled="!link.url"
        @click="goToPage(link.url)"
        v-html="stripLabel(link.label)"
      />
    </nav>
  </LoyaltyShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, reactive } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import { useAppRoute } from '../../../composables/useAppRoute';
import LoyaltyShell from '../../../components/loyalty/LoyaltyShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiInput from '../../../components/ui/UiInput.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';

const props = defineProps({
  assistMode: { type: Boolean, default: false },
  restaurants: Array,
  restaurantId: [Number, String, null],
  customers: { type: [Object, Array], default: () => ({ data: [] }) },
  tiers: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  labels: { type: Object, default: () => ({}) },
});

const form = reactive({
  restaurant_id: props.restaurantId ? String(props.restaurantId) : '',
  q: props.filters.q || '',
  tier_id: props.filters.tier_id ? String(props.filters.tier_id) : '',
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const assistMode = computed(() => props.assistMode || page.props.value?.assistMode === true);

const rows = computed(() => {
  if (Array.isArray(props.customers)) return props.customers;
  return props.customers?.data || [];
});

const paginationLinks = computed(() => {
  if (Array.isArray(props.customers)) return [];
  return props.customers?.links || [];
});

const hasActiveFilters = computed(() => !!(form.q || form.tier_id));

const emptyMessage = computed(() => (
  hasActiveFilters.value
    ? 'نتیجه‌ای با این فیلتر پیدا نشد.'
    : assistMode.value
      ? 'هنوز عضوی در باشگاه ثبت نشده است.'
      : 'هنوز عضوی در باشگاه ثبت نشده است. از داشبورد همگام‌سازی را اجرا کنید.'
));

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n || 0);
const stripLabel = (label) => String(label).replace(/<[^>]*>/g, '');

const applyFilters = () => {
  const url = assistMode.value
    ? routeFn('people.assist.loyalty.customers', { restaurant: props.restaurantId })
    : routeFn('loyalty.customers');

  Inertia.get(url, {
    restaurant_id: form.restaurant_id,
    q: form.q || undefined,
    tier_id: form.tier_id || undefined,
  }, { preserveState: true, preserveScroll: true });
};

const clearFilters = () => {
  form.q = '';
  form.tier_id = '';
  applyFilters();
};

const goToPage = (url) => {
  if (!url) return;
  Inertia.visit(url, { preserveScroll: true });
};

const showUrl = (id) => assistMode.value
  ? routeFn('people.assist.loyalty.customers.show', { restaurant: props.restaurantId, customer: id })
  : routeFn('loyalty.customers.show', { customer: id });
</script>

<style scoped>
.customers-filters {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 160px), 1fr));
  gap: 0.75rem;
  align-items: end;
}

@media (max-width: 720px) {
  .customers-filters {
    grid-template-columns: 1fr;
  }
}
</style>
