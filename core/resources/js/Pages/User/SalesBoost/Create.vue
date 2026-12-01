<template>
  <div class="create-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="page-head">
      <div>
        <Link :href="route('sales-boost.index')" class="back-link">
          <i class="bx bx-right-arrow-alt"></i> کمپین‌ها
        </Link>
        <h1>طراحی کمپین افزایش فروش</h1>
        <p>مرحله‌به‌مرحله بریف را بسازید — هزینه را هر لحظه ببینید.</p>
      </div>
      <div class="secure-note">
        <i class="bx bx-check-shield"></i>
        <span>بدون پرداخت آنلاین<small>هماهنگی نهایی با کارشناس</small></span>
      </div>
    </header>

    <SalesBoostStepper :steps="wizardSteps" :current="step" @go="goToStep" />

    <form class="wizard-body" @submit.prevent="step === 3 ? submit() : nextStep()">
      <Transition name="step-slide" mode="out-in">
        <!-- Step 1: Basics -->
        <section v-if="step === 0" key="basics" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-store"></i></span>
            <div>
              <h2>مجموعه و هدف کمپین</h2>
              <p>این کمپین را برای کدام مجموعه و با چه هدفی می‌سازید؟</p>
            </div>
          </div>

          <div class="fields">
            <label>
              <span>مجموعه</span>
              <UiSelect
                v-model="form.post_id"
                :options="restaurantOptions"
                placeholder="انتخاب مجموعه"
                required
                :invalid="!!form.errors.post_id"
              />
              <small v-if="form.errors.post_id" class="error">{{ form.errors.post_id }}</small>
            </label>

            <label>
              <span>هدف کمپین</span>
              <UiSelect
                v-model="form.goal"
                :options="goalOptions"
                placeholder="انتخاب هدف"
                required
                :invalid="!!form.errors.goal"
              />
              <small v-if="form.errors.goal" class="error">{{ form.errors.goal }}</small>
            </label>
          </div>
        </section>

        <!-- Step 2: Audience -->
        <section v-else-if="step === 1" key="audience" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-target-lock"></i></span>
            <div>
              <h2>مخاطبان کمپین</h2>
              <p>فیلترها را انتخاب کنید و تعداد مخاطبان را تنظیم کنید.</p>
            </div>
          </div>

          <SalesBoostFilterSelects v-model="form.filters" :pricing="pricing" />

          <AudienceSlider
            v-model="form.audience_count"
            :minimum="limits.minimum"
            :maximum="limits.maximum"
            :available-audience="availableAudience"
            :global-pool="pricing.global_pool_size"
            :local-audience="currentRestaurant?.local_audience || 0"
            :targeted="limits.targeted"
          />
          <small v-if="form.errors.audience_count" class="error">{{ form.errors.audience_count }}</small>
        </section>

        <!-- Step 3: Message -->
        <section v-else-if="step === 2" key="message" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-message-rounded-dots"></i></span>
            <div>
              <h2>پیام و زمان پیشنهادی</h2>
              <p>متن اولیه را بنویسید؛ کارشناس پیش از اجرا آن را با شما نهایی می‌کند.</p>
            </div>
          </div>

          <div class="fields">
            <label>
              <span>متن پیشنهادی پیامک</span>
              <textarea
                v-model="form.message_body"
                class="field textarea"
                rows="5"
                maxlength="1000"
                placeholder="مثلاً: دلمان برایتان تنگ شده! این هفته با ارائه این پیام..."
                required
              ></textarea>
              <span class="field-meta">
                <small v-if="form.errors.message_body" class="error">{{ form.errors.message_body }}</small>
                <small>{{ form.message_body.length.toLocaleString('fa-IR') }} / ۱۰۰۰</small>
              </span>
            </label>

            <button
              type="button"
              :class="['link-toggle', { active: form.include_link }]"
              @click="toggleLink"
            >
              <span class="check"><i class="bx bx-check"></i></span>
              <span class="copy">
                <strong>افزودن لینک به پیامک</strong>
                <small>لینک منو، پیشنهاد یا صفحه فرود در متن پیام قرار می‌گیرد</small>
              </span>
              <em>+{{ formatNumber(pricing.link_surcharge) }} ت / پیامک</em>
            </button>

            <label v-if="form.include_link" class="link-field">
              <span>آدرس لینک</span>
              <input
                v-model="form.message_link"
                class="field"
                type="url"
                dir="ltr"
                maxlength="500"
                placeholder="https://example.com/menu"
                required
              >
              <small v-if="form.errors.message_link" class="error">{{ form.errors.message_link }}</small>
            </label>

            <label class="datetime-block">
              <span>زمان پیشنهادی ارسال <small>پیشنهاد هوشمند · تقویم شمسی</small></span>
              <PersianDateTimePicker v-model="form.preferred_send_at" />
              <small v-if="form.errors.preferred_send_at" class="error">{{ form.errors.preferred_send_at }}</small>
            </label>

            <label>
              <span>یادداشت برای کارشناس <em>اختیاری</em></span>
              <input
                v-model="form.notes"
                class="field"
                maxlength="2000"
                placeholder="جزئیات یا محدودیت خاص"
              >
              <small v-if="form.errors.notes" class="error">{{ form.errors.notes }}</small>
            </label>
          </div>
        </section>

        <!-- Step 4: Review -->
        <section v-else key="review" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-check-double"></i></span>
            <div>
              <h2>بررسی و ثبت</h2>
              <p>خلاصه درخواست را ببینید و در صورت تأیید ثبت کنید.</p>
            </div>
          </div>

          <div class="review-grid">
            <article>
              <span>مجموعه</span>
              <strong>{{ currentRestaurant?.title || '—' }}</strong>
            </article>
            <article>
              <span>هدف</span>
              <strong>{{ form.goal || '—' }}</strong>
            </article>
            <article>
              <span>مخاطبان</span>
              <strong>{{ formatNumber(form.audience_count) }} نفر · {{ limits.targeted ? 'هدفمند' : 'سراسری' }}</strong>
            </article>
            <article>
              <span>برآورد هزینه</span>
              <strong class="price">{{ formatNumber(totalPrice) }} تومان</strong>
            </article>
          </div>

          <div class="review-message">
            <span>متن پیام</span>
            <p>{{ form.message_body }}</p>
          </div>

          <div v-if="form.include_link" class="review-message subtle">
            <span>لینک پیامک</span>
            <p dir="ltr">{{ form.message_link }}</p>
          </div>

          <div class="review-message subtle">
            <span>زمان پیشنهادی</span>
            <p>{{ preferredSendLabel }}</p>
          </div>

          <button type="button" class="open-invoice" @click="priceSheetOpen = true">
            <i class="bx bx-receipt"></i>
            <span>مشاهده جزئیات پیش‌فاکتور</span>
            <i class="bx bx-chevron-up"></i>
          </button>

          <div class="review-note">
            <i class="bx bx-phone-call"></i>
            <span><strong>مرحله بعد: تماس کارشناس</strong> — درخواست شما بررسی می‌شود و برای هماهنگی نهایی تماس می‌گیریم.</span>
          </div>
        </section>
      </Transition>
    </form>

    <footer class="wizard-footer">
      <button
        v-if="step > 0"
        type="button"
        class="nav-btn ghost"
        @click="prevStep"
      >
        <i class="bx bx-right-arrow-alt"></i>
        قبلی
      </button>

      <button type="button" class="price-pill" @click="priceSheetOpen = true">
        <i class="bx bx-calculator"></i>
        <span>{{ formatNumber(totalPrice) }} <small>تومان</small></span>
        <i class="bx bx-chevron-up"></i>
      </button>

      <button
        type="button"
        class="nav-btn primary"
        :disabled="!canProceed || (step === 3 && form.processing)"
        @click="step === 3 ? submit() : nextStep()"
      >
        {{ step === 3 ? (form.processing ? 'در حال ثبت...' : 'ثبت درخواست') : 'مرحله بعد' }}
        <i v-if="step < 3" class="bx bx-left-arrow-alt"></i>
        <i v-else-if="!form.processing" class="bx bx-check"></i>
      </button>
    </footer>

    <SalesBoostPriceSheet
      v-model="priceSheetOpen"
      :pricing="pricing"
      :filters="form.filters"
      :audience-count="form.audience_count"
      :restaurant-name="currentRestaurant?.title || ''"
      :goal="form.goal"
      :targeted="limits.targeted"
      :active-filter-count="activeFilterCount"
      :include-link="form.include_link"
    />
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import AudienceSlider from '../../../components/salesBoost/AudienceSlider.vue';
import PersianDateTimePicker from '../../../components/salesBoost/PersianDateTimePicker.vue';
import SalesBoostFilterSelects from '../../../components/salesBoost/SalesBoostFilterSelects.vue';
import SalesBoostPriceSheet from '../../../components/salesBoost/SalesBoostPriceSheet.vue';
import SalesBoostStepper from '../../../components/salesBoost/SalesBoostStepper.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';
import { JALALI_MONTHS, parseIsoLocal, pad2, toJalaali } from '../../../utils/jalali';

const props = defineProps({
  restaurants: { type: Array, default: () => [] },
  pricing: { type: Object, required: true },
});

const wizardSteps = [
  { key: 'basics', title: 'مجموعه و هدف', subtitle: 'انتخاب مجموعه' },
  { key: 'audience', title: 'مخاطبان', subtitle: 'فیلتر و تعداد' },
  { key: 'message', title: 'پیام', subtitle: 'متن و زمان' },
  { key: 'review', title: 'ثبت', subtitle: 'بررسی نهایی' },
];

const goalOptions = [
  { value: 'بازگرداندن مشتریان قبلی', label: 'بازگرداندن مشتریان قبلی' },
  { value: 'افزایش فروش در ساعات کم‌تقاضا', label: 'افزایش فروش در ساعات کم‌تقاضا' },
  { value: 'معرفی محصول یا منوی جدید', label: 'معرفی محصول یا منوی جدید' },
  { value: 'افزایش میانگین مبلغ سفارش', label: 'افزایش میانگین مبلغ سفارش' },
  { value: 'اطلاع‌رسانی جشنواره و تخفیف', label: 'اطلاع‌رسانی جشنواره و تخفیف' },
  { value: 'هدف دیگر', label: 'هدف دیگر' },
];

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const step = ref(0);
const priceSheetOpen = ref(false);

const form = useForm({
  post_id: props.restaurants[0]?.id ?? '',
  goal: '',
  message_body: '',
  include_link: false,
  message_link: '',
  preferred_send_at: '',
  notes: '',
  filters: {
    gender: '',
    venue: '',
    grade: '',
    time: '',
    exclude_inactive: false,
  },
  audience_count: Number(props.pricing.broadcast_min || 3000),
});

const restaurantOptions = computed(() => props.restaurants.map((item) => ({
  value: item.id,
  label: item.title,
})));

const currentRestaurant = computed(() => props.restaurants.find(
  (item) => Number(item.id) === Number(form.post_id),
) || null);

const availableAudience = computed(() => Number(
  currentRestaurant.value?.available_audience || props.pricing.global_pool_size || 0,
));

const targeted = computed(() => Object.entries(form.filters).some(
  ([key, value]) => key !== 'exclude_inactive' ? Boolean(value) : false,
) || Boolean(form.filters.exclude_inactive));

const limits = computed(() => {
  const minimum = Number(targeted.value ? props.pricing.targeted_min : props.pricing.broadcast_min);
  const configuredMaximum = targeted.value
    ? Number(props.pricing.targeted_max)
    : Number(props.pricing.broadcast_max || availableAudience.value);
  return {
    targeted: targeted.value,
    minimum,
    maximum: Math.max(minimum, Math.min(configuredMaximum, availableAudience.value)),
  };
});

const activeFilterCount = computed(() => Object.values(form.filters).filter(Boolean).length);

const surchargeRows = computed(() => {
  const rows = [];
  const f = form.filters;
  if (f.gender) rows.push(Number(props.pricing.filter_gender || 0));
  if (f.venue) rows.push(Number(props.pricing[`filter_venue_${f.venue}`] || 0));
  if (f.grade) rows.push(Number(props.pricing.filter_grade || 0));
  if (f.time) rows.push(Number(props.pricing[`filter_time_${f.time}`] || 0));
  if (f.exclude_inactive) rows.push(Number(props.pricing.filter_exclude_inactive || 0));
  return rows;
});

const linkSurcharge = computed(() => (form.include_link ? Number(props.pricing.link_surcharge || 0) : 0));
const unitPrice = computed(() => Number(props.pricing.base_rate || 0) + surchargeRows.value.reduce((sum, n) => sum + n, 0) + linkSurcharge.value);
const totalPrice = computed(() => Number(form.audience_count || 0) * unitPrice.value);

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

const preferredSendLabel = computed(() => {
  if (!form.preferred_send_at) return 'هماهنگی با کارشناس';
  const parsed = parseIsoLocal(form.preferred_send_at);
  if (!parsed) return form.preferred_send_at;
  const jalali = toJalaali(parsed.gy, parsed.gm, parsed.gd);
  const month = JALALI_MONTHS.find((m) => m.value === jalali.jm)?.label || '';
  return `${formatNumber(jalali.jd)} ${month} · ${formatNumber(pad2(parsed.hour))}:${formatNumber(pad2(parsed.minute))}`;
});

const stepValidators = [
  () => Boolean(form.post_id && form.goal),
  () => Boolean(form.audience_count >= limits.value.minimum && form.audience_count <= limits.value.maximum),
  () => Boolean(form.message_body.trim()) && (!form.include_link || Boolean(form.message_link.trim())),
  () => Boolean(form.post_id && form.goal && form.message_body.trim()) && (!form.include_link || Boolean(form.message_link.trim())),
];

const canProceed = computed(() => stepValidators[step.value]?.() ?? true);

watch(
  () => [targeted.value, form.post_id, limits.value.minimum, limits.value.maximum],
  () => {
    if (form.audience_count < limits.value.minimum || form.audience_count > limits.value.maximum) {
      form.audience_count = limits.value.minimum;
    }
  },
);

const goToStep = (index) => {
  if (index < step.value) step.value = index;
};

const nextStep = () => {
  if (!canProceed.value) {
    showToast('error', 'لطفاً فیلدهای این مرحله را تکمیل کنید.');
    return;
  }
  if (step.value < 3) step.value += 1;
};

const prevStep = () => {
  if (step.value > 0) step.value -= 1;
};

const toggleLink = () => {
  form.include_link = !form.include_link;
  if (!form.include_link) {
    form.message_link = '';
  }
};

const normalizeFilters = (filters) => ({
  gender: filters.gender || null,
  venue: filters.venue || null,
  grade: filters.grade || null,
  time: filters.time || null,
  exclude_inactive: Boolean(filters.exclude_inactive),
});

const submit = () => {
  if (!canProceed.value || form.processing) return;

  form.transform((data) => ({
    ...data,
    filters: normalizeFilters(data.filters),
  })).post(route('sales-boost.store'), {
    preserveScroll: true,
    onError: (errors) => showToast('error', firstFormError(errors) || 'لطفاً اطلاعات فرم را بررسی کنید.'),
  });
};
</script>

<style scoped>
.create-page {
  display: grid;
  gap: 1rem;
  max-width: 720px;
  margin: 0 auto;
  padding-bottom: 5.5rem;
}

.page-head {
  display: flex;
  justify-content: space-between;
  align-items: end;
  gap: 1rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: #e83d64;
  text-decoration: none;
  font-size: 0.75rem;
}

.page-head h1 {
  margin: 0.35rem 0 0.15rem;
  font-size: 1.45rem;
}

.page-head p {
  margin: 0;
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
}

.secure-note {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.65rem 0.8rem;
  border: 1px solid #bbf7d0;
  border-radius: 10px;
  background: #f0fdf4;
  color: #166534;
  font-size: 0.72rem;
}

.secure-note i {
  font-size: 1.35rem;
}

.secure-note span {
  display: grid;
}

.secure-note small {
  color: #4d7c5a;
  font-size: 0.62rem;
}

.app-shell[data-theme='dark'] .secure-note {
  border-color: rgba(52, 211, 153, 0.35);
  background: rgba(16, 185, 129, 0.12);
  color: #6ee7b7;
}

.app-shell[data-theme='dark'] .secure-note small {
  color: #86efac;
}

.wizard-body {
  min-height: 280px;
}

.step-card {
  display: grid;
  gap: 1.15rem;
  padding: 1.25rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
}

.step-head {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.step-icon {
  width: 42px;
  height: 42px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.12), rgba(227, 38, 82, 0.12));
  color: #e32652;
  font-size: 1.3rem;
}

.app-shell[data-theme='dark'] .step-icon {
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.22), rgba(227, 38, 82, 0.18));
  color: #f2a3b5;
}

.step-head h2 {
  margin: 0;
  font-size: 1.05rem;
}

.step-head p {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.72rem;
  line-height: 1.7;
}

.fields {
  display: grid;
  gap: 0.9rem;
}

.fields.two {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

label {
  display: grid;
  gap: 0.4rem;
}

label > span {
  font-size: 0.76rem;
  font-weight: 800;
  color: var(--text-main, #0f172a);
}

label > span em {
  color: #94a3b8;
  font-style: normal;
  font-weight: 500;
  font-size: 0.65rem;
}

.field {
  width: 100%;
  min-height: 44px;
  padding: 0.6rem 0.7rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--input-bg, var(--panel-bg, #fff));
  color: var(--text-main, #0f172a);
  font: inherit;
  font-weight: 400;
  outline: none;
  transition: 0.18s;
  color-scheme: inherit;
}

.field:focus {
  border-color: #e32652;
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.1);
}

.textarea {
  resize: vertical;
  line-height: 1.8;
}

.field-meta {
  display: flex;
  justify-content: space-between;
  color: var(--text-muted, #64748b);
  font-weight: 400;
}

.error {
  color: #dc2626;
  font-size: 0.68rem;
}

.datetime-block span small {
  color: var(--text-muted, #64748b);
  font-weight: 500;
  font-size: 0.62rem;
}

.link-toggle {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  width: 100%;
  padding: 0.75rem 0.85rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
  text-align: right;
  cursor: pointer;
  transition: 0.18s;
}

.link-toggle.active {
  border-color: #f2a3b5;
  background: rgba(227, 38, 82, 0.06);
}

.app-shell[data-theme='dark'] .link-toggle.active {
  border-color: rgba(242, 163, 181, 0.45);
  background: rgba(227, 38, 82, 0.14);
}

.link-toggle .check {
  width: 22px;
  height: 22px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border: 2px solid var(--btn-border, #cbd5e1);
  border-radius: 10px;
  color: transparent;
  font-size: 0.85rem;
  transition: 0.18s;
}

.link-toggle.active .check {
  border-color: #e83d64;
  background: #e83d64;
  color: #fff;
}

.link-toggle .copy {
  flex: 1;
  display: grid;
  gap: 0.1rem;
}

.link-toggle strong {
  font-size: 0.76rem;
  color: var(--text-main, #0f172a);
}

.link-toggle small {
  color: var(--text-muted, #64748b);
  font-size: 0.62rem;
  line-height: 1.6;
}

.link-toggle em {
  flex: 0 0 auto;
  color: #e32652;
  font-size: 0.68rem;
  font-style: normal;
  font-weight: 800;
}

.link-field .field {
  direction: ltr;
  text-align: left;
}

.review-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.65rem;
}

.review-grid article {
  display: grid;
  gap: 0.15rem;
  padding: 0.75rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
}

.review-grid span {
  color: var(--text-muted, #64748b);
  font-size: 0.65rem;
}

.review-grid strong {
  font-size: 0.78rem;
  line-height: 1.5;
}

.review-grid .price {
  color: #e32652;
}

.review-message {
  display: grid;
  gap: 0.35rem;
  padding: 0.85rem;
  border: 1px dashed rgba(227, 38, 82, 0.25);
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.06);
}

.review-message span {
  color: #e32652;
  font-size: 0.65rem;
  font-weight: 800;
}

.review-message p {
  margin: 0;
  font-size: 0.78rem;
  line-height: 1.85;
  color: var(--text-main, #0f172a);
}

.review-message.subtle {
  border-color: var(--panel-border, #e2e8f0);
  background: var(--btn-soft-bg, #f8fafc);
}

.review-message.subtle span {
  color: var(--text-muted, #64748b);
}

.app-shell[data-theme='dark'] .review-message {
  border-color: rgba(242, 163, 181, 0.35);
  background: rgba(227, 38, 82, 0.12);
}

.app-shell[data-theme='dark'] .review-message span {
  color: #f2a3b5;
}

.open-invoice {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  width: 100%;
  padding: 0.75rem;
  border: 1px solid rgba(227, 38, 82, 0.25);
  border-radius: 10px;
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.12), rgba(227, 38, 82, 0.04));
  color: #e32652;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 800;
  cursor: pointer;
  transition: transform 0.15s ease;
}

.app-shell[data-theme='dark'] .open-invoice {
  border-color: rgba(242, 163, 181, 0.35);
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.18), rgba(168, 26, 60, 0.12));
  color: #f2a3b5;
}

.open-invoice:hover {
  transform: translateY(-1px);
}

.open-invoice i:last-child {
  font-size: 1rem;
}

.review-note {
  display: flex;
  gap: 0.5rem;
  padding: 0.75rem;
  border-radius: 10px;
  background: #eff6ff;
  color: #e32652;
  font-size: 0.7rem;
  line-height: 1.75;
}

.app-shell[data-theme='dark'] .review-note {
  background: rgba(227, 38, 82, 0.14);
  color: #f2a3b5;
}

.review-note i {
  flex: 0 0 auto;
  margin-top: 0.1rem;
  font-size: 1.1rem;
}

.wizard-footer {
  position: fixed;
  z-index: 100;
  inset-inline: 0;
  bottom: 0;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.75rem 1rem calc(0.75rem + env(safe-area-inset-bottom, 0px));
  border-top: 1px solid var(--panel-border, #e2e8f0);
  background: color-mix(in srgb, var(--panel-bg, #fff) 92%, transparent);
  backdrop-filter: blur(12px);
  box-shadow: 0 -8px 30px rgba(15, 23, 42, 0.06);
}

.app-shell[data-theme='dark'] .wizard-footer {
  box-shadow: 0 -8px 30px rgba(0, 0, 0, 0.35);
}

.nav-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  min-height: 44px;
  padding: 0.6rem 1rem;
  border-radius: 10px;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 800;
  cursor: pointer;
  transition: opacity 0.15s ease;
}

.nav-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.nav-btn.ghost {
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--btn-bg, #fff);
  color: var(--text-main, #0f172a);
}

.nav-btn.primary {
  flex: 1;
  border: 0;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  box-shadow: 0 8px 18px rgba(201, 31, 71, 0.22);
}

.price-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  min-height: 44px;
  padding: 0.55rem 0.85rem;
  border: 1px solid #e32652;
  border-radius: 10px;
  background: #0f172a;
  color: #fff;
  font: inherit;
  font-size: 0.72rem;
  font-weight: 800;
  cursor: pointer;
  white-space: nowrap;
}

.app-shell[data-theme='dark'] .price-pill {
  background: #e83d64;
  border-color: #e32652;
}

.price-pill small {
  font-size: 0.58rem;
  font-weight: 500;
  opacity: 0.8;
}

.price-pill i:last-child {
  font-size: 0.95rem;
  opacity: 0.7;
}

.step-slide-enter-active,
.step-slide-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.step-slide-enter-from {
  opacity: 0;
  transform: translateX(-12px);
}

.step-slide-leave-to {
  opacity: 0;
  transform: translateX(12px);
}

@media (max-width: 650px) {
  .page-head {
    align-items: flex-start;
  }

  .secure-note {
    display: none;
  }

  .fields.two {
    grid-template-columns: 1fr;
  }

  .review-grid {
    grid-template-columns: 1fr;
  }

  .wizard-footer {
    padding-inline: 0.75rem;
  }

  .nav-btn.ghost span,
  .nav-btn.ghost {
    padding-inline: 0.75rem;
  }
}

@media (min-width: 721px) {
  .wizard-footer {
    max-width: 720px;
    margin-inline: auto;
    inset-inline: 0;
    border-radius: 10px 10px 0 0;
  }
}
</style>
