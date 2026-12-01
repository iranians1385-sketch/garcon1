<template>
  <LoyaltyShell
    ref="shellRef"
    :title="labels.campaigns || 'کمپین‌های فروش'"
    subtitle="کمپین فروش، BXGY و ضریب امتیاز"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    filter-route="loyalty.campaigns"
  >
    <UiCard class="loyalty-section-card">
      <h3>ایجاد کمپین</h3>
      <form class="loyalty-form-grid" @submit.prevent="createCampaign">
        <div class="loyalty-field">
          <label>عنوان</label>
          <UiInput v-model="form.title" placeholder="مثلاً جمعه طلایی" />
        </div>
        <div class="loyalty-field">
          <label>نوع</label>
          <UiSelect v-model="form.type">
            <option value="percent_off">درصد تخفیف</option>
            <option value="fixed_off">مبلغ ثابت</option>
            <option value="buy_x_get_y">بخر X ببر Y</option>
            <option value="points_multiplier">ضریب امتیاز</option>
          </UiSelect>
        </div>
        <LoyaltyAudienceFields
          v-model:audience="form.audience"
          v-model:audience-rules="form.audience_rules"
          :tiers="tiers"
          :settings-href="settingsUrl"
        />
        <div class="loyalty-field">
          <label>وضعیت</label>
          <UiSelect v-model="form.status">
            <option value="draft">پیش‌نویس</option>
            <option value="active">فعال</option>
            <option value="paused">متوقف</option>
          </UiSelect>
        </div>
        <div v-if="form.type === 'percent_off'" class="loyalty-field">
          <label>درصد</label>
          <UiInput v-model.number="rulePercent" type="number" dir="ltr" />
        </div>
        <div v-if="form.type === 'fixed_off'" class="loyalty-field">
          <label>مبلغ (تومان)</label>
          <UiInput v-model.number="ruleAmount" type="number" dir="ltr" />
        </div>
        <div v-if="form.type === 'points_multiplier'" class="loyalty-field">
          <label>ضریب</label>
          <UiInput v-model.number="ruleMultiplier" type="number" step="0.1" dir="ltr" />
        </div>
        <template v-if="form.type === 'buy_x_get_y'">
          <div class="loyalty-field">
            <label>بخر</label>
            <UiInput v-model.number="ruleBuy" type="number" dir="ltr" />
          </div>
          <div class="loyalty-field">
            <label>ببر</label>
            <UiInput v-model.number="ruleGet" type="number" dir="ltr" />
          </div>
        </template>
        <div v-if="form.type === 'percent_off' || form.type === 'fixed_off'" class="loyalty-field">
          <label>حداقل سفارش</label>
          <UiInput v-model.number="ruleMinOrder" type="number" dir="ltr" />
        </div>
        <div class="loyalty-field">
          <UiButton type="submit" :disabled="processing">{{ labels.create || 'ایجاد' }}</UiButton>
        </div>
      </form>
      <div v-if="previewText" class="loyalty-preview">
        <strong>پیش‌نمایش:</strong> {{ previewText }}
      </div>
    </UiCard>

    <UiCard class="loyalty-table-card">
      <div v-if="campaigns.length" class="loyalty-table-wrap">
        <table class="loyalty-table">
          <thead>
            <tr>
              <th>عنوان</th>
              <th>نوع</th>
              <th>مخاطب</th>
              <th>وضعیت</th>
              <th>استفاده</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in campaigns" :key="c.id">
              <td data-label="عنوان">{{ c.title }}</td>
              <td data-label="نوع">{{ typeLabel(c.type) }}</td>
              <td data-label="مخاطب">{{ audienceDisplay(c) }}</td>
              <td data-label="وضعیت">
                <span class="loyalty-status-chip" :class="`loyalty-status-chip--${c.status}`">
                  {{ statusLabel(c.status) }}
                </span>
                <div style="margin-top: 0.45rem; max-width: 140px">
                  <UiSelect :model-value="c.status" @update:modelValue="(v) => updateStatus(c, v)">
                    <option value="draft">پیش‌نویس</option>
                    <option value="active">فعال</option>
                    <option value="paused">متوقف</option>
                    <option value="ended">پایان‌یافته</option>
                  </UiSelect>
                </div>
              </td>
              <td class="mono" data-label="استفاده">{{ c.used_count }}{{ c.usage_limit ? ` / ${c.usage_limit}` : '' }}</td>
              <td data-label="عملیات">
                <UiButton type="button" ghost @click="openDelete(c)">
                  <i class="bx bx-trash"></i>
                </UiButton>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="loyalty-empty-state">
        <i class="bx bx-megaphone"></i>
        <p>هنوز کمپینی ندارید. اولین کمپین را از فرم بالا بسازید.</p>
      </div>
    </UiCard>

    <UiConfirmModal
      v-model="confirm.open"
      title="حذف کمپین"
      message="آیا از حذف این کمپین مطمئن هستید؟"
      :confirm-text="labels.delete || 'حذف'"
      cancel-text="انصراف"
      :danger="true"
      @confirm="confirmDelete"
    />
  </LoyaltyShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError } from '../../../composables/useFlashToast';
import LoyaltyAudienceFields from '../../../components/loyalty/LoyaltyAudienceFields.vue';
import LoyaltyShell from '../../../components/loyalty/LoyaltyShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiConfirmModal from '../../../components/ui/UiConfirmModal.vue';
import UiInput from '../../../components/ui/UiInput.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';

const props = defineProps({
  restaurants: Array,
  restaurantId: [Number, String, null],
  campaigns: { type: Array, default: () => [] },
  tiers: { type: Array, default: () => [] },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const shellRef = ref(null);
const processing = ref(false);

const settingsUrl = computed(() => {
  const href = routeFn('loyalty.settings');
  if (!props.restaurantId) return href;
  if (String(href).includes('restaurant_id=')) return href;
  const join = String(href).includes('?') ? '&' : '?';
  return `${href}${join}restaurant_id=${props.restaurantId}`;
});

const form = reactive({
  restaurant_id: props.restaurantId,
  title: '',
  type: 'percent_off',
  audience: 'all',
  audience_rules: {},
  status: 'active',
  rules: {},
});

const rulePercent = ref(10);
const ruleAmount = ref(50000);
const ruleMultiplier = ref(2);
const ruleBuy = ref(2);
const ruleGet = ref(1);
const ruleMinOrder = ref(0);
const confirm = reactive({ open: false, campaign: null });

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n || 0);
const toast = (type, message) => shellRef.value?.showToast?.(type, message);

const typeLabel = (type) => ({
  percent_off: 'درصدی',
  fixed_off: 'ثابت',
  buy_x_get_y: 'BXGY',
  points_multiplier: 'ضریب امتیاز',
  sms_blast: 'پیامک',
}[type] || type);

const audienceDisplay = (campaign) => {
  const audience = campaign.audience || 'all';
  const rules = campaign.audience_rules || {};
  if (audience === 'tier') {
    const ids = (rules.tier_ids || []).map(Number);
    const names = props.tiers
      .filter((tier) => ids.includes(Number(tier.id)))
      .map((tier) => tier.name);
    return names.length ? `سطح: ${names.join('، ')}` : 'بر اساس سطح';
  }
  if (audience === 'recent') {
    return `خرید ${formatNumber(rules.days ?? 30)} روز اخیر`;
  }
  if (audience === 'inactive') {
    return `غیرفعال ${formatNumber(rules.days ?? 30)} روز`;
  }
  return 'همه مشتریان';
};

const statusLabel = (status) => ({
  draft: 'پیش‌نویس',
  active: 'فعال',
  paused: 'متوقف',
  ended: 'پایان‌یافته',
}[status] || status);

const buildRules = () => {
  if (form.type === 'percent_off') return { percent: rulePercent.value, min_order: ruleMinOrder.value };
  if (form.type === 'fixed_off') return { amount: ruleAmount.value, min_order: ruleMinOrder.value };
  if (form.type === 'points_multiplier') return { multiplier: ruleMultiplier.value };
  if (form.type === 'buy_x_get_y') return { buy: ruleBuy.value, get: ruleGet.value };
  return {};
};

const buildAudienceRules = () => {
  if (form.audience === 'tier') {
    return { tier_ids: (form.audience_rules?.tier_ids || []).map(Number) };
  }
  if (form.audience === 'recent' || form.audience === 'inactive') {
    return { days: Number(form.audience_rules?.days) || 30 };
  }
  return {};
};

const audienceSummary = computed(() => {
  if (form.audience === 'tier') {
    const ids = (form.audience_rules?.tier_ids || []).map(Number);
    const names = props.tiers
      .filter((tier) => ids.includes(Number(tier.id)))
      .map((tier) => tier.name);
    return names.length ? `برای سطوح ${names.join('، ')}` : 'بدون انتخاب سطح';
  }
  if (form.audience === 'recent') {
    return `برای خریداران ${formatNumber(form.audience_rules?.days || 30)} روز اخیر`;
  }
  if (form.audience === 'inactive') {
    return `برای غیرفعال‌های ${formatNumber(form.audience_rules?.days || 30)} روز`;
  }
  return 'برای همه مشتریان';
});

const previewText = computed(() => {
  const title = form.title || 'کمپین جدید';
  let offer = title;
  if (form.type === 'percent_off') {
    const min = ruleMinOrder.value > 0 ? `، حداقل سفارش ${formatNumber(ruleMinOrder.value)}` : '';
    offer = `${title}: ${formatNumber(rulePercent.value)}٪ تخفیف${min}`;
  } else if (form.type === 'fixed_off') {
    const min = ruleMinOrder.value > 0 ? `، حداقل سفارش ${formatNumber(ruleMinOrder.value)}` : '';
    offer = `${title}: ${formatNumber(ruleAmount.value)} تومان تخفیف${min}`;
  } else if (form.type === 'points_multiplier') {
    offer = `${title}: ضریب امتیاز ×${formatNumber(ruleMultiplier.value)}`;
  } else if (form.type === 'buy_x_get_y') {
    offer = `${title}: بخر ${formatNumber(ruleBuy.value)} ببر ${formatNumber(ruleGet.value)}`;
  }
  return `${offer} — ${audienceSummary.value}`;
});

const createCampaign = () => {
  if (processing.value) return;

  if (form.audience === 'tier' && !(form.audience_rules?.tier_ids || []).length) {
    toast('error', 'حداقل یک سطح را انتخاب کنید.');
    return;
  }

  processing.value = true;
  Inertia.post(routeFn('loyalty.campaigns.store'), {
    ...form,
    restaurant_id: props.restaurantId,
    rules: buildRules(),
    audience_rules: buildAudienceRules(),
  }, {
    onSuccess: () => {
      form.title = '';
      form.audience = 'all';
      form.audience_rules = {};
    },
    onError: (errors) => toast('error', firstFormError(errors) || 'ایجاد کمپین ناموفق بود.'),
    onFinish: () => { processing.value = false; },
  });
};

const updateStatus = (campaign, status) => {
  Inertia.put(routeFn('loyalty.campaigns.update', { campaign: campaign.id }), {
    title: campaign.title,
    type: campaign.type,
    rules: campaign.rules || {},
    audience: campaign.audience,
    audience_rules: campaign.audience_rules || {},
    starts_at: campaign.starts_at,
    ends_at: campaign.ends_at,
    status,
    usage_limit: campaign.usage_limit,
    sms_message: campaign.sms_message,
  }, {
    onError: (errors) => toast('error', firstFormError(errors) || 'به‌روزرسانی کمپین ناموفق بود.'),
  });
};

const openDelete = (campaign) => {
  confirm.campaign = campaign;
  confirm.open = true;
};

const confirmDelete = () => {
  if (!confirm.campaign) return;
  Inertia.delete(routeFn('loyalty.campaigns.destroy', { campaign: confirm.campaign.id }), {
    onError: (errors) => toast('error', firstFormError(errors) || 'حذف کمپین ناموفق بود.'),
  });
  confirm.campaign = null;
};
</script>
