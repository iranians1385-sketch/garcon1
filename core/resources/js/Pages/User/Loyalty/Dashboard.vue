<template>
  <LoyaltyShell
    :title="labels.club || 'باشگاه مشتریان'"
    :subtitle="labels.dashboard || 'داشبورد باشگاه'"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    filter-route="loyalty.dashboard"
  >
    <template #actions>
      <UiButton v-if="restaurantId && !assistMode" type="button" ghost :disabled="processing" @click="backfill">
        <i class="bx bx-sync"></i>
        {{ labels.backfill || 'همگام‌سازی از سفارش‌ها' }}
      </UiButton>
    </template>

    <section v-if="setupSteps.length && !assistMode" class="loyalty-setup-banner" role="status">
      <div class="loyalty-setup-banner__title">
        <i class="bx bx-rocket"></i>
        راه‌اندازی سریع باشگاه
      </div>
      <ul class="loyalty-setup-steps">
        <li v-for="step in setupSteps" :key="step.key" :class="{ done: step.done }">
          <span class="step-label">
            <i :class="step.done ? 'bx bx-check-circle' : step.icon"></i>
            {{ step.label }}
          </span>
          <Link v-if="!step.done && step.href" :href="step.href" class="loyalty-link">{{ step.cta }}</Link>
          <UiButton v-else-if="!step.done && step.action === 'backfill'" type="button" ghost @click="backfill">
            {{ step.cta }}
          </UiButton>
        </li>
      </ul>
    </section>

    <div v-if="stats" class="loyalty-kpi-grid">
      <UiCard v-for="card in statCards" :key="card.key" class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon" :class="`loyalty-kpi-icon--${card.tone}`">
          <i :class="card.icon"></i>
        </div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">{{ card.label }}</span>
          <strong class="loyalty-kpi-value">{{ card.value }}</strong>
        </div>
      </UiCard>
    </div>

    <UiCard v-else class="loyalty-table-card">
      <div class="loyalty-empty-state">
        <i class="bx bx-store"></i>
        <p>هنوز مجموعه‌ای برای نمایش باشگاه وجود ندارد. ابتدا یک مجموعه بسازید.</p>
        <Link :href="restaurantsUrl" class="loyalty-link">رفتن به مجموعه‌ها</Link>
      </div>
    </UiCard>
  </LoyaltyShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import LoyaltyShell from '../../../components/loyalty/LoyaltyShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';

const props = defineProps({
  assistMode: { type: Boolean, default: false },
  restaurants: { type: Array, default: () => [] },
  restaurantId: { type: [Number, String, null], default: null },
  stats: { type: Object, default: null },
  setupHints: { type: Object, default: () => ({}) },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const processing = ref(false);
const assistMode = computed(() => props.assistMode || page.props.value?.assistMode === true);

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n || 0);

const restaurantsUrl = computed(() => (
  assistMode.value
    ? routeFn('people.assist.workspace', { restaurant: props.restaurantId })
    : routeFn('venues.index')
));

const withRestaurant = (name) => {
  const href = routeFn(name);
  if (!props.restaurantId) return href;
  if (String(href).includes('restaurant_id=')) return href;
  const join = String(href).includes('?') ? '&' : '?';
  return `${href}${join}restaurant_id=${props.restaurantId}`;
};

const setupSteps = computed(() => {
  if (!props.restaurantId || !props.stats) return [];
  const hints = props.setupHints || {};
  const steps = [
    {
      key: 'settings',
      done: !hints.needs_settings,
      icon: 'bx bx-cog',
      label: 'تنظیم قوانین امتیاز و فعال‌سازی باشگاه',
      cta: 'رفتن به تنظیمات',
      href: withRestaurant('loyalty.settings'),
    },
    {
      key: 'backfill',
      done: !hints.needs_backfill,
      icon: 'bx bx-sync',
      label: 'همگام‌سازی مشتریان از سفارش‌های قبلی',
      cta: 'همگام‌سازی',
      action: 'backfill',
    },
    {
      key: 'coupon',
      done: !hints.needs_coupon,
      icon: 'bx bx-purchase-tag',
      label: 'ایجاد اولین کد تخفیف مجموعه',
      cta: 'ایجاد کوپن',
      href: withRestaurant('loyalty.coupons'),
    },
  ];
  return steps.some((s) => !s.done) ? steps : [];
});

const backfill = () => {
  if (!props.restaurantId || processing.value) return;
  processing.value = true;
  Inertia.post(routeFn('loyalty.backfill'), { restaurant_id: props.restaurantId }, {
    onFinish: () => { processing.value = false; },
  });
};

const statCards = computed(() => {
  if (!props.stats) return [];
  return [
    { key: 'customers', tone: 'customers', icon: 'bx bx-group', label: 'کل اعضا', value: formatNumber(props.stats.customers) },
    { key: 'active', tone: 'active', icon: 'bx bx-user-check', label: 'فعال ۳۰ روز', value: formatNumber(props.stats.active_30d) },
    { key: 'issued', tone: 'issued', icon: 'bx bx-plus-circle', label: 'امتیاز صادرشده', value: formatNumber(props.stats.points_issued) },
    { key: 'redeemed', tone: 'redeemed', icon: 'bx bx-minus-circle', label: 'امتیاز خرج‌شده', value: formatNumber(props.stats.points_redeemed) },
    { key: 'campaigns', tone: 'campaigns', icon: 'bx bx-megaphone', label: 'کمپین فعال', value: formatNumber(props.stats.active_campaigns) },
    { key: 'coupons', tone: 'coupons', icon: 'bx bx-purchase-tag', label: 'کوپن فعال', value: formatNumber(props.stats.active_coupons) },
    { key: 'return', tone: 'return', icon: 'bx bx-refresh', label: 'نرخ بازگشت (%)', value: formatNumber(props.stats.returning_rate) },
  ];
});
</script>
