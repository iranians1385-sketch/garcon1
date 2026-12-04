<template>
  <LoyaltyShell
    ref="shellRef"
    :title="customer.name || customer.phone"
    subtitle="جزئیات عضو باشگاه"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    :show-restaurant-filter="false"
  >
    <template #actions>
      <Link :href="backUrl" class="loyalty-link">
        <i class="bx bx-arrow-back"></i>
        بازگشت به مشتریان
      </Link>
    </template>

    <div class="customer-grid">
      <UiCard class="loyalty-section-card">
        <h3>پروفایل</h3>
        <div v-if="assistMode" class="profile-form">
          <div class="loyalty-field">
            <label>هویت عضو</label>
            <UiInput :model-value="customer.name" disabled />
          </div>
          <div class="loyalty-field">
            <label>موبایل</label>
            <UiInput :model-value="customer.phone" disabled dir="ltr" />
          </div>
          <div class="loyalty-field">
            <label>سطح عضویت</label>
            <UiInput :model-value="customer.tier?.name || '—'" disabled />
          </div>
          <p class="loyalty-hint">
            امتیاز قابل خرج: {{ formatNumber(customer.points_balance) }} | امتیاز تجمعی: {{ formatNumber(customer.lifetime_points || 0) }}
          </p>
        </div>
        <form v-else class="profile-form" @submit.prevent="saveProfile">
          <div class="loyalty-field">
            <label>نام</label>
            <UiInput v-model="profile.name" />
          </div>
          <div class="loyalty-field">
            <label>موبایل</label>
            <UiInput :model-value="customer.phone" disabled dir="ltr" />
          </div>
          <div class="loyalty-field">
            <label>تاریخ تولد</label>
            <UiInput v-model="profile.birthday" type="date" dir="ltr" />
          </div>
          <div class="loyalty-field">
            <label>کد معرف</label>
            <UiInput :model-value="customer.referral_code || ''" disabled dir="ltr" />
          </div>
          <div class="loyalty-field">
            <label>نحوه تعیین سطح عضویت</label>
            <UiSelect v-model="profile.tier_mode">
              <option value="auto">خودکار (بر اساس امتیاز تجمعی)</option>
              <option value="manual">دستی</option>
            </UiSelect>
          </div>
          <div v-if="profile.tier_mode === 'manual'" class="loyalty-field">
            <label>سطح عضویت</label>
            <UiSelect v-model="profile.tier_id">
              <option value="">انتخاب سطح…</option>
              <option v-for="t in tiers" :key="t.id" :value="String(t.id)">{{ t.name }} (از {{ formatNumber(t.min_points || 0) }} امتیاز)</option>
            </UiSelect>
            <small v-if="!tiers.length" class="loyalty-hint">هنوز سطحی در تنظیمات باشگاه تعریف نشده است.</small>
            <small v-else class="loyalty-hint">در حالت دستی، سطح این مشتری با تغییر امتیازها خودکار عوض نمی‌شود.</small>
          </div>
          <p class="loyalty-hint">
            سطح: {{ customer.tier?.name || '—' }}{{ customer.tier_locked ? ' (دستی)' : '' }} | امتیاز قابل خرج: {{ formatNumber(customer.points_balance) }} | امتیاز تجمعی: {{ formatNumber(customer.lifetime_points || 0) }}
          </p>
          <UiButton type="submit" :disabled="processingProfile">{{ labels.save || 'ذخیره' }}</UiButton>
        </form>
      </UiCard>

      <UiCard v-if="!assistMode" class="loyalty-section-card">
        <h3>تنظیم دستی امتیاز</h3>
        <form class="profile-form" @submit.prevent="adjustPoints">
          <div class="loyalty-field">
            <label>مقدار (+ افزایش / − کاهش)</label>
            <UiInput v-model="pointsForm.points" type="number" dir="ltr" />
          </div>
          <div class="loyalty-field">
            <label>یادداشت</label>
            <UiInput v-model="pointsForm.note" />
          </div>
          <UiButton type="submit" :disabled="processingPoints">اعمال</UiButton>
        </form>
      </UiCard>
    </div>

    <UiCard class="loyalty-table-card">
      <div style="padding: 1rem 1rem 0">
        <h3 style="margin: 0">تاریخچه امتیاز</h3>
      </div>
      <div v-if="ledgers.length" class="loyalty-table-wrap">
        <table class="loyalty-table">
          <thead>
            <tr>
              <th>تاریخ</th>
              <th>نوع</th>
              <th>دلیل</th>
              <th>امتیاز</th>
              <th v-if="!assistMode">یادداشت</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in ledgers" :key="row.id">
              <td data-label="تاریخ">{{ row.created_at }}</td>
              <td data-label="نوع">{{ row.type }}</td>
              <td data-label="دلیل">{{ row.reason }}</td>
              <td
                class="mono"
                data-label="امتیاز"
                :class="row.points > 0 ? 'loyalty-credit' : 'loyalty-debit'"
              >
                {{ formatNumber(row.points) }}
              </td>
              <td v-if="!assistMode" data-label="یادداشت">{{ row.note || '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="loyalty-empty-state">
        <i class="bx bx-history"></i>
        <p>هنوز تراکنش امتیازی برای این مشتری ثبت نشده است.</p>
      </div>
    </UiCard>
  </LoyaltyShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError } from '../../../composables/useFlashToast';
import LoyaltyShell from '../../../components/loyalty/LoyaltyShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiInput from '../../../components/ui/UiInput.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';

const props = defineProps({
  assistMode: { type: Boolean, default: false },
  restaurants: Array,
  restaurantId: [Number, String],
  customer: Object,
  ledgers: { type: Array, default: () => [] },
  tiers: { type: Array, default: () => [] },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const assistMode = computed(() => props.assistMode || page.props.value?.assistMode === true);
const shellRef = ref(null);
const processingProfile = ref(false);
const processingPoints = ref(false);

const profile = reactive({
  name: props.customer.name || '',
  birthday: props.customer.birthday || '',
  tier_mode: props.customer.tier_locked ? 'manual' : 'auto',
  tier_id: props.customer.tier_id ? String(props.customer.tier_id) : '',
});

const pointsForm = reactive({
  points: '',
  note: '',
});

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n || 0);
const backUrl = assistMode.value
  ? routeFn('people.assist.loyalty.customers', { restaurant: props.restaurantId })
  : routeFn('loyalty.customers', { restaurant_id: props.restaurantId });
const toast = (type, message) => shellRef.value?.showToast?.(type, message);

const saveProfile = () => {
  processingProfile.value = true;
  Inertia.put(routeFn('loyalty.customers.update', { customer: props.customer.id }), {
    ...profile,
    tier_id: profile.tier_mode === 'manual' && profile.tier_id ? Number(profile.tier_id) : null,
  }, {
    onError: (errors) => toast('error', firstFormError(errors) || 'ذخیره پروفایل ناموفق بود.'),
    onFinish: () => { processingProfile.value = false; },
  });
};

const adjustPoints = () => {
  processingPoints.value = true;
  Inertia.post(routeFn('loyalty.customers.points', { customer: props.customer.id }), {
    points: Number(pointsForm.points),
    note: pointsForm.note,
  }, {
    onSuccess: () => {
      pointsForm.points = '';
      pointsForm.note = '';
    },
    onError: (errors) => toast('error', firstFormError(errors) || 'تغییر امتیاز ناموفق بود.'),
    onFinish: () => { processingPoints.value = false; },
  });
};
</script>

<style scoped>
.customer-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
  gap: 1rem;
}

.profile-form {
  display: grid;
  gap: 0.75rem;
}
</style>
