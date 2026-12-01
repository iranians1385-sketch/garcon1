<template>
  <LoyaltyShell
    ref="shellRef"
    :title="labels.settings || 'تنظیمات امتیاز و سطح'"
    subtitle="قوانین امتیاز را طوری تنظیم کنید که مشتری و پرسنل هر دو سریع بفهمند"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    filter-route="loyalty.settings"
  >
    <form v-if="form" class="settings-form" @submit.prevent="save">
      <UiCard class="settings-hero-card" :class="{ 'is-off': !form.enabled }">
        <div class="settings-hero">
          <div class="settings-hero__copy">
            <div class="settings-hero__badge">
              <i :class="form.enabled ? 'bx bx-check-circle' : 'bx bx-pause-circle'"></i>
              {{ form.enabled ? 'باشگاه فعال است' : 'باشگاه خاموش است' }}
            </div>
            <h3>{{ form.enabled ? 'امتیاز برای سفارش‌های منو ثبت می‌شود' : 'تا وقتی خاموش باشد هیچ امتیازی داده یا خرج نمی‌شود' }}</h3>
            <p>
              {{ form.enabled
                ? 'قوانین زیر روی سفارش‌های منوی QR این مجموعه اعمال می‌شوند.'
                : 'می‌توانید قوانین را آماده کنید و هر وقت خواستید باشگاه را روشن کنید.' }}
            </p>
          </div>
          <div class="settings-hero__toggle">
            <span>فعال‌سازی باشگاه</span>
            <UiToggle v-model="form.enabled" />
          </div>
        </div>
      </UiCard>

      <div class="settings-layout" :class="{ 'is-disabled': !form.enabled }">
        <UiCard class="loyalty-section-card">
          <div class="section-head">
            <div>
              <h3>کسب امتیاز</h3>
              <p class="section-desc">مشتری با هر خرید چقدر امتیاز بگیرد؟</p>
            </div>
            <span class="section-icon"><i class="bx bx-plus-circle"></i></span>
          </div>

          <div class="rule-sentence">
            <span>به ازای هر</span>
            <UiInput v-model.number="form.earn_amount" type="number" min="1" dir="ltr" class="rule-input" />
            <span>تومان خرید،</span>
            <UiInput v-model.number="form.earn_points" type="number" min="1" dir="ltr" class="rule-input" />
            <span>امتیاز بده</span>
          </div>

          <div class="live-preview">
            <i class="bx bx-bulb"></i>
            <div>
              <strong>مثال زنده:</strong>
              <p>{{ earnPreview }}</p>
            </div>
          </div>
        </UiCard>

        <UiCard class="loyalty-section-card">
          <div class="section-head">
            <div>
              <h3>خرج امتیاز</h3>
              <p class="section-desc">امتیاز چطور به تخفیف تبدیل شود؟</p>
            </div>
            <span class="section-icon"><i class="bx bx-minus-circle"></i></span>
          </div>

          <div class="rule-sentence">
            <span>هر</span>
            <UiInput v-model.number="form.redeem_points" type="number" min="1" dir="ltr" class="rule-input" />
            <span>امتیاز =</span>
            <UiInput v-model.number="form.redeem_amount" type="number" min="1" dir="ltr" class="rule-input" />
            <span>تومان تخفیف</span>
          </div>

          <div class="loyalty-form-grid limits-grid">
            <div class="loyalty-field">
              <label>حداقل امتیاز قابل خرج</label>
              <UiInput v-model.number="form.min_redeem_points" type="number" min="1" dir="ltr" />
              <p class="loyalty-hint">کمتر از این مقدار را نمی‌تواند خرج کند.</p>
            </div>
            <div class="loyalty-field">
              <label>سقف تخفیف از مبلغ سبد (%)</label>
              <UiInput v-model.number="form.max_redeem_percent" type="number" min="1" max="100" dir="ltr" />
              <p class="loyalty-hint">مثلاً ۳۰٪ یعنی حداکثر ۳۰٪ فاکتور با امتیاز قابل پرداخت است.</p>
            </div>
          </div>

          <div class="live-preview">
            <i class="bx bx-bulb"></i>
            <div>
              <strong>مثال زنده:</strong>
              <p>{{ redeemPreview }}</p>
            </div>
          </div>
        </UiCard>

        <UiCard class="loyalty-section-card">
          <div class="section-head">
            <div>
              <h3>اولویت تخفیف‌ها</h3>
              <p class="section-desc">اگر چند تخفیف هم‌زمان فعال باشند، کدام اول اعمال شود؟</p>
            </div>
            <span class="section-icon"><i class="bx bx-sort-alt-2"></i></span>
          </div>

          <div class="priority-list">
            <div v-for="(item, index) in priorityItems" :key="item.key" class="priority-item">
              <span class="priority-rank">{{ index + 1 }}</span>
              <div class="priority-copy">
                <strong>{{ item.label }}</strong>
                <p>{{ item.hint }}</p>
              </div>
              <div class="priority-actions">
                <button type="button" :disabled="index === 0" @click="movePriority(index, -1)" aria-label="بالا">
                  <i class="bx bx-chevron-up"></i>
                </button>
                <button
                  type="button"
                  :disabled="index === priorityItems.length - 1"
                  @click="movePriority(index, 1)"
                  aria-label="پایین"
                >
                  <i class="bx bx-chevron-down"></i>
                </button>
              </div>
            </div>
          </div>
        </UiCard>

        <UiCard class="loyalty-section-card">
          <div class="section-head">
            <div>
              <h3>پاداش‌های ویژه</h3>
              <p class="section-desc">هدیه تولد و معرفی دوست را جداگانه روشن کنید.</p>
            </div>
            <span class="section-icon"><i class="bx bx-gift"></i></span>
          </div>

          <div class="bonus-grid">
            <div class="bonus-card" :class="{ 'is-off': !form.birthday_enabled }">
              <div class="toggle-row">
                <div>
                  <strong>هدیه تولد</strong>
                  <p class="loyalty-hint">در روز تولد مشتری، امتیاز هدیه بدهید.</p>
                </div>
                <UiToggle v-model="form.birthday_enabled" />
              </div>
              <div class="loyalty-field">
                <label>امتیاز هدیه</label>
                <UiInput
                  v-model.number="form.birthday_bonus_points"
                  type="number"
                  min="0"
                  dir="ltr"
                  :disabled="!form.birthday_enabled"
                />
              </div>
            </div>

            <div class="bonus-card" :class="{ 'is-off': !form.referral_enabled }">
              <div class="toggle-row">
                <div>
                  <strong>سیستم معرف</strong>
                  <p class="loyalty-hint">با معرفی دوست، به معرف امتیاز بدهید.</p>
                </div>
                <UiToggle v-model="form.referral_enabled" />
              </div>
              <div class="loyalty-field">
                <label>امتیاز معرفی موفق</label>
                <UiInput
                  v-model.number="form.referral_bonus_points"
                  type="number"
                  min="0"
                  dir="ltr"
                  :disabled="!form.referral_enabled"
                />
              </div>
            </div>
          </div>
        </UiCard>

        <UiCard class="loyalty-section-card tiers-card">
          <div class="tier-head">
            <div>
              <h3>سطوح عضویت</h3>
              <p class="section-desc">سطح مشتری بر اساس «امتیاز تجمعی» (همه امتیازهایی که تا حالا گرفته) تعیین می‌شود؛ خرج کردن امتیاز سطح را پایین نمی‌آورد.</p>
            </div>
            <UiButton type="button" ghost @click="addTier">
              <i class="bx bx-plus"></i>
              افزودن سطح
            </UiButton>
          </div>

          <div v-if="!form.tiers.length" class="tiers-empty">
            <p>هنوز سطحی ندارید. با چند سطح ساده شروع کنید.</p>
            <UiButton type="button" ghost @click="addSuggestedTiers">افزودن سطوح پیشنهادی</UiButton>
          </div>

          <div v-else class="tiers-list">
            <div v-for="(tier, index) in sortedTierIndexes" :key="tier.originalIndex" class="tier-card">
              <div class="tier-card__top">
                <span class="tier-badge">سطح {{ index + 1 }}</span>
                <button type="button" class="tier-remove" @click="removeTier(tier.originalIndex)" aria-label="حذف سطح">
                  <i class="bx bx-trash"></i>
                </button>
              </div>
              <div class="tier-row">
                <div class="loyalty-field">
                  <label>نام سطح</label>
                  <UiInput v-model="form.tiers[tier.originalIndex].name" placeholder="مثلاً طلایی" />
                </div>
                <div class="loyalty-field">
                  <label>حداقل امتیاز تجمعی</label>
                  <UiInput v-model.number="form.tiers[tier.originalIndex].min_points" type="number" min="0" dir="ltr" />
                </div>
                <div class="loyalty-field">
                  <label>ضریب امتیاز</label>
                  <UiInput
                    v-model.number="form.tiers[tier.originalIndex].earn_multiplier"
                    type="number"
                    min="0.1"
                    max="10"
                    step="0.1"
                    dir="ltr"
                  />
                </div>
              </div>
              <p class="tier-preview">{{ tierPreview(form.tiers[tier.originalIndex]) }}</p>
            </div>
          </div>
        </UiCard>
      </div>

      <div class="settings-footer">
        <div class="settings-footer__summary">
          <i class="bx bx-info-circle"></i>
          <span>{{ footerSummary }}</span>
        </div>
        <UiButton type="submit" :disabled="processing">
          {{ processing ? 'در حال ذخیره...' : (labels.save || 'ذخیره تنظیمات') }}
        </UiButton>
      </div>
    </form>

    <UiCard v-else class="loyalty-table-card">
      <div class="loyalty-empty-state">
        <i class="bx bx-cog"></i>
        <p>مجموعه‌ای برای تنظیم باشگاه انتخاب نشده است.</p>
      </div>
    </UiCard>
  </LoyaltyShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError } from '../../../composables/useFlashToast';
import LoyaltyShell from '../../../components/loyalty/LoyaltyShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiInput from '../../../components/ui/UiInput.vue';
import UiToggle from '../../../components/ui/UiToggle.vue';

const PRIORITY_META = {
  campaign: {
    label: 'کمپین فروش',
    hint: 'تخفیف‌های کمپین مثل درصد تخفیف یا بخر/ببر',
  },
  coupon: {
    label: 'کد تخفیف',
    hint: 'کدهایی که مشتری در سبد وارد می‌کند',
  },
  points: {
    label: 'خرج امتیاز',
    hint: 'تبدیل امتیاز باشگاه به تخفیف ریالی',
  },
};

const SUGGESTED_TIERS = [
  { name: 'برنزی', min_points: 0, earn_multiplier: 1 },
  { name: 'نقره‌ای', min_points: 200, earn_multiplier: 1.2 },
  { name: 'طلایی', min_points: 500, earn_multiplier: 1.5 },
];

const props = defineProps({
  restaurants: Array,
  restaurantId: [Number, String, null],
  settings: { type: Object, default: null },
  tiers: { type: Array, default: () => [] },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const shellRef = ref(null);
const processing = ref(false);
const form = ref(null);

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(Math.max(0, Number(n) || 0));

const parsePriority = (value) => {
  const defaults = ['campaign', 'coupon', 'points'];
  const parts = String(value || '')
    .split(',')
    .map((p) => p.trim())
    .filter(Boolean);
  const merged = [...parts.filter((p) => defaults.includes(p)), ...defaults];
  return [...new Set(merged)];
};

const buildFormState = () => {
  if (!props.settings) return null;
  return reactive({
    restaurant_id: props.restaurantId,
    enabled: !!props.settings.enabled,
    earn_amount: props.settings.earn_amount,
    earn_points: props.settings.earn_points,
    redeem_points: props.settings.redeem_points,
    redeem_amount: props.settings.redeem_amount,
    min_redeem_points: props.settings.min_redeem_points,
    max_redeem_percent: props.settings.max_redeem_percent,
    birthday_bonus_points: props.settings.birthday_bonus_points,
    birthday_enabled: !!props.settings.birthday_enabled,
    referral_bonus_points: props.settings.referral_bonus_points,
    referral_enabled: !!props.settings.referral_enabled,
    discount_priority: props.settings.discount_priority || 'campaign,coupon,points',
    priority_order: parsePriority(props.settings.discount_priority),
    tiers: (props.tiers || []).map((t) => ({
      id: t.id,
      name: t.name,
      min_points: Number(t.min_points) || 0,
      earn_multiplier: t.earn_multiplier,
      sort_order: t.sort_order,
    })),
  });
};

form.value = buildFormState();

watch(
  () => [props.restaurantId, props.settings, props.tiers],
  () => {
    form.value = buildFormState();
  },
);

const priorityItems = computed(() => {
  if (!form.value) return [];
  return form.value.priority_order.map((key) => ({
    key,
    label: PRIORITY_META[key]?.label || key,
    hint: PRIORITY_META[key]?.hint || '',
  }));
});

const earnPreview = computed(() => {
  if (!form.value) return '';
  const amount = Number(form.value.earn_amount) || 0;
  const points = Number(form.value.earn_points) || 0;
  if (amount <= 0 || points <= 0) return 'مقادیر کسب امتیاز را کامل کنید.';
  const sampleOrder = Math.max(amount * 10, 100000);
  const earned = Math.floor((sampleOrder / amount) * points);
  return `اگر مشتری ${formatNumber(sampleOrder)} تومان خرید کند، ${formatNumber(earned)} امتیاز می‌گیرد.`;
});

const redeemPreview = computed(() => {
  if (!form.value) return '';
  const points = Number(form.value.redeem_points) || 0;
  const amount = Number(form.value.redeem_amount) || 0;
  const minPoints = Number(form.value.min_redeem_points) || 0;
  const maxPercent = Number(form.value.max_redeem_percent) || 0;
  if (points <= 0 || amount <= 0) return 'مقادیر خرج امتیاز را کامل کنید.';
  const samplePoints = Math.max(points * 5, minPoints || points);
  const money = Math.floor((samplePoints / points) * amount);
  return `${formatNumber(samplePoints)} امتیاز ≈ ${formatNumber(money)} تومان تخفیف (حداقل خرج: ${formatNumber(minPoints)} امتیاز، سقف سبد: ${formatNumber(maxPercent)}٪).`;
});

const sortedTierIndexes = computed(() => {
  if (!form.value) return [];
  return form.value.tiers
    .map((tier, originalIndex) => ({ originalIndex, min_points: Number(tier.min_points) || 0 }))
    .sort((a, b) => a.min_points - b.min_points);
});

const tierPreview = (tier) => {
  if (!form.value) return '';
  const amount = Number(form.value.earn_amount) || 0;
  const points = Number(form.value.earn_points) || 0;
  const multiplier = Number(tier.earn_multiplier) || 1;
  const minPoints = Number(tier.min_points) || 0;
  const name = tier.name || 'این سطح';
  if (amount <= 0 || points <= 0) {
    return `${name}: از ${formatNumber(minPoints)} امتیاز تجمعی فعال می‌شود.`;
  }
  const sampleOrder = Math.max(amount * 10, 100000);
  const base = Math.floor((sampleOrder / amount) * points);
  const boosted = Math.floor(base * multiplier);
  const approxSpend = Math.ceil(minPoints / points) * amount;
  return `${name}: از ${formatNumber(minPoints)} امتیاز تجمعی (≈ ${formatNumber(approxSpend)} تومان خرید با نرخ پایه) · در خرید ${formatNumber(sampleOrder)} تومانی ≈ ${formatNumber(boosted)} امتیاز (ضریب ×${formatNumber(multiplier)})`;
};

const footerSummary = computed(() => {
  if (!form.value) return '';
  if (!form.value.enabled) return 'باشگاه خاموش است؛ بعد از ذخیره هم امتیازی ثبت نمی‌شود تا دوباره روشن شود.';
  return `${earnPreview.value} ${redeemPreview.value}`;
});

const movePriority = (index, delta) => {
  if (!form.value) return;
  const next = index + delta;
  if (next < 0 || next >= form.value.priority_order.length) return;
  const list = [...form.value.priority_order];
  const [item] = list.splice(index, 1);
  list.splice(next, 0, item);
  form.value.priority_order = list;
  form.value.discount_priority = list.join(',');
};

const addTier = () => {
  if (!form.value) return;
  const last = form.value.tiers[form.value.tiers.length - 1];
  form.value.tiers.push({
    name: '',
    min_points: last ? Number(last.min_points || 0) + 100 : 0,
    earn_multiplier: last ? Math.min(10, Number(last.earn_multiplier || 1) + 0.2) : 1,
    sort_order: form.value.tiers.length + 1,
  });
};

const addSuggestedTiers = () => {
  if (!form.value) return;
  form.value.tiers = SUGGESTED_TIERS.map((tier, index) => ({
    ...tier,
    sort_order: index + 1,
  }));
};

const removeTier = (index) => {
  form.value?.tiers.splice(index, 1);
};

const save = () => {
  if (!form.value || processing.value) return;
  processing.value = true;
  form.value.discount_priority = form.value.priority_order.join(',');
  form.value.tiers = form.value.tiers.map((tier, index) => ({
    ...tier,
    sort_order: index + 1,
  }));
  Inertia.put(routeFn('loyalty.settings.update'), form.value, {
    onError: (errors) => shellRef.value?.showToast?.('error', firstFormError(errors) || 'ذخیره تنظیمات ناموفق بود.'),
    onFinish: () => { processing.value = false; },
  });
};
</script>

<style scoped>
.settings-form {
  display: grid;
  gap: 1rem;
}

.settings-hero-card {
  padding: 1.1rem 1.15rem !important;
  border-color: color-mix(in srgb, var(--brand-500, #0f766e) 28%, var(--panel-border, #e2e8f0)) !important;
  background:
    linear-gradient(135deg, color-mix(in srgb, var(--brand-500, #0f766e) 10%, transparent), transparent 55%),
    var(--panel-bg, #fff);
}

.settings-hero-card.is-off {
  border-color: color-mix(in srgb, #f59e0b 28%, var(--panel-border, #e2e8f0)) !important;
  background:
    linear-gradient(135deg, rgba(245, 158, 11, 0.12), transparent 55%),
    var(--panel-bg, #fff);
}

.settings-hero {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.settings-hero__copy {
  display: grid;
  gap: 0.35rem;
  min-width: 0;
  flex: 1;
}

.settings-hero__badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  width: fit-content;
  padding: 0.3rem 0.65rem;
  border-radius: 10px;
  font-size: 0.82rem;
  font-weight: 700;
  background: color-mix(in srgb, var(--brand-500, #0f766e) 14%, transparent);
  color: var(--brand-700, #0f766e);
}

.settings-hero-card.is-off .settings-hero__badge {
  background: rgba(245, 158, 11, 0.16);
  color: #b45309;
}

.settings-hero__copy h3 {
  margin: 0;
  font-size: 1.05rem;
  color: var(--text-main, #0f172a);
}

.settings-hero__copy p {
  margin: 0;
  color: var(--text-muted, #64748b);
  line-height: 1.6;
  font-size: 0.9rem;
}

.settings-hero__toggle {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 0.9rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
  font-weight: 600;
}

.settings-layout {
  display: grid;
  gap: 1rem;
  transition: opacity 0.2s ease;
}

.settings-layout.is-disabled {
  opacity: 0.72;
}

.section-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.section-head h3 {
  margin: 0;
}

.section-desc {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.9rem;
  line-height: 1.55;
}

.section-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: color-mix(in srgb, var(--brand-500, #0f766e) 12%, transparent);
  color: var(--brand-600, #0f766e);
  font-size: 1.25rem;
}

.rule-sentence {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.55rem;
  padding: 0.85rem 0.95rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 35%, transparent);
  color: var(--text-main, #0f172a);
  font-weight: 600;
  line-height: 1.7;
}

.rule-input {
  width: 7.5rem;
  min-width: 7.5rem;
  flex: 0 0 auto;
}

.rule-sentence :deep(.ui-input) {
  width: 7.5rem;
  min-width: 7.5rem;
}

.live-preview {
  display: flex;
  gap: 0.7rem;
  align-items: flex-start;
  margin-top: 0.9rem;
  padding: 0.85rem 0.95rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--brand-500, #0f766e) 8%, transparent);
  border: 1px solid color-mix(in srgb, var(--brand-500, #0f766e) 16%, transparent);
}

.live-preview i {
  color: var(--brand-600, #0f766e);
  font-size: 1.25rem;
  margin-top: 0.1rem;
}

.live-preview strong {
  display: block;
  margin-bottom: 0.2rem;
}

.live-preview p {
  margin: 0;
  color: var(--text-muted, #64748b);
  line-height: 1.6;
  font-size: 0.9rem;
}

.limits-grid {
  margin-top: 0.9rem;
}

.priority-list {
  display: grid;
  gap: 0.65rem;
}

.priority-item {
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: 0.75rem;
  align-items: center;
  padding: 0.75rem 0.85rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
}

.priority-rank {
  width: 2rem;
  height: 2rem;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-weight: 800;
  background: color-mix(in srgb, var(--brand-500, #0f766e) 14%, transparent);
  color: var(--brand-700, #0f766e);
}

.priority-copy strong {
  display: block;
  margin-bottom: 0.15rem;
}

.priority-copy p {
  margin: 0;
  color: var(--text-muted, #64748b);
  font-size: 0.85rem;
}

.priority-actions {
  display: inline-flex;
  gap: 0.25rem;
}

.priority-actions button {
  width: 2rem;
  height: 2rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 35%, transparent);
  color: var(--text-main, #0f172a);
  cursor: pointer;
}

.priority-actions button:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.bonus-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
  gap: 0.85rem;
}

.bonus-card {
  display: grid;
  gap: 0.85rem;
  padding: 0.9rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 22%, transparent);
}

.bonus-card.is-off {
  opacity: 0.72;
}

.toggle-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.toggle-row strong {
  display: block;
  margin-bottom: 0.2rem;
}

.tier-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
  margin-bottom: 0.85rem;
}

.tier-head h3 {
  margin: 0;
}

.tiers-empty {
  display: grid;
  gap: 0.75rem;
  justify-items: start;
  padding: 1.1rem;
  border-radius: 10px;
  border: 1px dashed var(--panel-border, #e2e8f0);
  color: var(--text-muted, #64748b);
}

.tiers-empty p {
  margin: 0;
}

.tiers-list {
  display: grid;
  gap: 0.85rem;
}

.tier-card {
  padding: 0.9rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 18%, transparent);
}

.tier-card__top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.75rem;
}

.tier-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.65rem;
  border-radius: 10px;
  font-size: 0.8rem;
  font-weight: 700;
  background: color-mix(in srgb, var(--brand-500, #0f766e) 12%, transparent);
  color: var(--brand-700, #0f766e);
}

.tier-remove {
  width: 2.1rem;
  height: 2.1rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
  color: #b91c1c;
  cursor: pointer;
}

.tier-row {
  display: grid;
  grid-template-columns: 1.2fr 1fr 0.8fr;
  gap: 0.65rem;
  align-items: end;
}

.tier-preview {
  margin: 0.75rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.86rem;
  line-height: 1.55;
}

.settings-footer {
  position: sticky;
  bottom: 0.75rem;
  z-index: 5;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.85rem;
  flex-wrap: wrap;
  padding: 0.85rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: color-mix(in srgb, var(--panel-bg, #fff) 88%, transparent);
  backdrop-filter: blur(10px);
  box-shadow: var(--shadow-soft, 0 14px 28px rgba(15, 23, 42, 0.06));
}

.settings-footer__summary {
  display: flex;
  gap: 0.55rem;
  align-items: flex-start;
  min-width: 0;
  flex: 1;
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
  line-height: 1.55;
}

.settings-footer__summary i {
  color: var(--brand-600, #0f766e);
  margin-top: 0.1rem;
}

.settings-footer :deep(.ui-button) {
  width: auto;
  min-width: 10rem;
}

@media (max-width: 700px) {
  .settings-hero__toggle {
    width: 100%;
    justify-content: space-between;
  }

  .rule-sentence {
    align-items: stretch;
  }

  .rule-input,
  .rule-sentence :deep(.ui-input) {
    width: 100%;
    min-width: 0;
  }

  .tier-head {
    flex-direction: column;
    align-items: stretch;
  }

  .tier-row {
    grid-template-columns: 1fr;
  }

  .settings-footer {
    position: static;
  }

  .settings-footer :deep(.ui-button) {
    width: 100%;
  }
}
</style>
