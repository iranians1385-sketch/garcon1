<template>
  <div class="create-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="page-head">
      <div>
        <Link :href="route('venues.index')" class="back-link">
          <i class="bx bx-right-arrow-alt"></i> مجموعه‌ها
        </Link>
        <h1>{{ wizardLabels.pageTitle }}</h1>
        <p>{{ wizardLabels.pageSubtitle }}</p>
      </div>
    </header>

    <VenueWizardStepper :steps="wizardSteps" :current="step" @go="goToStep" />

    <form class="wizard-body" @submit.prevent="step === 3 ? submit() : nextStep()">
      <Transition name="step-slide" mode="out-in">
        <section v-if="step === 0" key="identity" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-store"></i></span>
            <div>
              <h2>{{ wizardLabels.step1Title }}</h2>
              <p>{{ wizardLabels.step1Subtitle }}</p>
            </div>
          </div>

          <div class="fields">
            <label>
              <span>نام مجموعه <em>*</em></span>
              <UiInput v-model="form.title" :invalid="!!form.errors.title" placeholder="مثلاً کافه دژاوو" />
              <small v-if="form.errors.title" class="error">{{ form.errors.title }}</small>
            </label>

            <label>
              <span>آدرس اینترنتی (Slug) <small>اختیاری — خالی بگذارید تا خودکار ساخته شود</small></span>
              <UiInput
                v-model="form.slug"
                :invalid="!!form.errors.slug"
                dir="ltr"
                placeholder="مثلاً cafe-dejavu"
                @input="slugTouched = true"
              />
              <small v-if="form.errors.slug" class="error">{{ form.errors.slug }}</small>
            </label>

            <label>
              <span>زیرعنوان <small>اختیاری</small></span>
              <UiInput v-model="form.sub_title" placeholder="مثلاً بهترین قهوه شهر" />
            </label>

            <div>
              <span class="field-label">نوع کسب‌وکار <em>*</em></span>
              <VenueBusinessTypeCards
                v-model="form.venue_business_type"
                :business-types="businessTypes"
              />
            </div>
          </div>
        </section>

        <section v-else-if="step === 1" key="contact" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-phone"></i></span>
            <div>
              <h2>{{ wizardLabels.step2Title }}</h2>
              <p>{{ wizardLabels.step2Subtitle }}</p>
            </div>
          </div>

          <div class="fields">
            <div class="field-row">
              <label>
                <span>تلفن <small>اختیاری</small></span>
                <UiInput v-model="form.phone" dir="ltr" placeholder="مثلاً 021-12345678" />
              </label>
              <label>
                <span>ساعت کاری <small>اختیاری</small></span>
                <UiInput v-model="form.timing" placeholder="مثلاً ۹ صبح تا ۱۱ شب" />
              </label>
            </div>

            <label>
              <span>آدرس <em>*</em></span>
              <UiInput v-model="form.address" :invalid="!!form.errors.address" placeholder="مثلاً تهران، خیابان ولیعصر، پلاک ۱۲" />
              <small v-if="form.errors.address" class="error">{{ form.errors.address }}</small>
            </label>

            <label>
              <span>توضیحات <em>*</em></span>
              <textarea
                v-model="form.description"
                class="field textarea"
                rows="5"
                :class="{ 'is-invalid': !!form.errors.description }"
                placeholder="مثلاً کافه دنج با فضای آرام و منوی قهوه تخصصی..."
              ></textarea>
              <small v-if="form.errors.description" class="error">{{ form.errors.description }}</small>
            </label>
          </div>
        </section>

        <section v-else-if="step === 2" key="branding" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-palette"></i></span>
            <div>
              <h2>{{ wizardLabels.step3Title }}</h2>
              <p>{{ wizardLabels.step3Subtitle }}</p>
            </div>
          </div>

          <div class="fields">
            <label>
              <span>رنگ برند</span>
              <div class="color-row">
                <UiInput v-model="form.color" type="color" class="color-input" />
                <span class="color-value" dir="ltr">{{ form.color }}</span>
              </div>
            </label>

            <div>
              <span class="field-label">قالب منوی دیجیتال <em>*</em></span>
              <VenueTemplatePicker v-model="form.restaurant_template" :templates="templates" />
            </div>

            <VenueBrandMediaUpload
              :brand-color="form.color"
              :default-logo-url="defaults.logo_url"
              :default-cover-url="defaults.cover_url"
              :existing-logo-url="defaults.logo_url"
              :existing-cover-url="defaults.cover_url"
              :logo-error="form.errors.main_image || ''"
              :cover-error="form.errors.cover_image || ''"
              @update:logo="onLogoUpdate"
              @update:cover="onCoverUpdate"
              @preview-change="onPreviewChange"
            />
          </div>
        </section>

        <section v-else key="review" class="step-card">
          <div class="step-head">
            <span class="step-icon"><i class="bx bx-check-double"></i></span>
            <div>
              <h2>{{ wizardLabels.step4Title }}</h2>
              <p>{{ wizardLabels.step4Subtitle }}</p>
            </div>
          </div>

          <div class="review-preview" :style="{ '--brand-color': form.color }">
            <div class="review-cover">
              <img v-if="reviewCover" :src="reviewCover" alt="" />
              <div v-else class="review-cover-fallback"></div>
            </div>
            <div class="review-logo-wrap">
              <img v-if="reviewLogo" :src="reviewLogo" class="review-logo" alt="" />
              <div v-else class="review-logo-fallback"><i class="bx bx-store"></i></div>
            </div>
            <div class="review-title-block">
              <h3>{{ form.title || '—' }}</h3>
              <p v-if="form.sub_title">{{ form.sub_title }}</p>
            </div>
          </div>

          <div class="review-grid">
            <article>
              <span>نوع کسب‌وکار</span>
              <strong>{{ selectedBusinessTypeLabel }}</strong>
            </article>
            <article>
              <span>قالب</span>
              <strong>{{ selectedTemplateLabel }}</strong>
            </article>
            <article>
              <span>تلفن</span>
              <strong>{{ form.phone || '—' }}</strong>
            </article>
            <article>
              <span>ساعت کاری</span>
              <strong>{{ form.timing || '—' }}</strong>
            </article>
            <article class="review-wide">
              <span>آدرس</span>
              <strong>{{ form.address || '—' }}</strong>
            </article>
            <article class="review-wide">
              <span>توضیحات</span>
              <strong>{{ form.description || '—' }}</strong>
            </article>
          </div>

          <div class="review-note">
            <i class="bx bx-info-circle"></i>
            <span>پس از ساخت، راهنمای گام‌به‌گام برای تکمیل منو و QR در اختیار شما قرار می‌گیرد.</span>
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
      <div v-else class="footer-spacer"></div>

      <span class="step-indicator">{{ formatStep(step + 1) }} از {{ formatStep(4) }}</span>

      <button
        type="button"
        class="nav-btn primary"
        :disabled="!canProceed || (step === 3 && form.processing)"
        @click="step === 3 ? submit() : nextStep()"
      >
        {{ step === 3 ? (form.processing ? 'در حال ساخت...' : wizardLabels.submit) : wizardLabels.next }}
        <i v-if="step < 3" class="bx bx-left-arrow-alt"></i>
        <i v-else-if="!form.processing" class="bx bx-check"></i>
      </button>
    </footer>
  </div>
</template>

<script>
import AppLayout from '../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError } from '../../composables/useFlashToast';
import { useToast } from '../../composables/useToast';
import VenueBrandMediaUpload from '../../components/venue/VenueBrandMediaUpload.vue';
import VenueBusinessTypeCards from '../../components/venue/VenueBusinessTypeCards.vue';
import VenueTemplatePicker from '../../components/venue/VenueTemplatePicker.vue';
import VenueWizardStepper from '../../components/venue/VenueWizardStepper.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';

const DRAFT_KEY = 'venue-create-draft';

const props = defineProps({
  templates: { type: Array, default: () => [] },
  defaults: { type: Object, default: () => ({}) },
  businessTypes: { type: Array, default: () => [] },
  wizardLabels: { type: Object, default: () => ({}) },
});

const wizardSteps = [
  { key: 'identity', title: 'شناسه', subtitle: 'نام و نوع' },
  { key: 'contact', title: 'تماس', subtitle: 'آدرس و توضیحات' },
  { key: 'branding', title: 'هویت بصری', subtitle: 'لوگو و قالب' },
  { key: 'review', title: 'ساخت', subtitle: 'بررسی نهایی' },
];

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();

const step = ref(0);
const slugTouched = ref(false);
const previewLogo = ref(props.defaults?.logo_url || '');
const previewCover = ref(props.defaults?.cover_url || '');

const defaults = computed(() => ({
  logo_url: props.defaults?.logo_url || '',
  cover_url: props.defaults?.cover_url || '',
  theme_color: props.defaults?.theme_color || '#22c55e',
  venue_business_type: props.defaults?.venue_business_type || 'cafe',
}));

const reviewLogo = computed(() => previewLogo.value || defaults.value.logo_url);
const reviewCover = computed(() => previewCover.value || defaults.value.cover_url);

const form = useForm({
  title: '',
  slug: '',
  color: props.defaults.theme_color || '#22c55e',
  sub_title: '',
  timing: '',
  phone: '',
  description: '',
  address: '',
  main_image: null,
  cover_image: null,
  restaurant_template: props.templates[0]?.folder || 'classic',
  venue_business_type: props.defaults.venue_business_type || 'cafe',
});

const formatStep = (value) => Number(value).toLocaleString('fa-IR');

const generateSlug = (title) => String(title || '')
  .trim()
  .toLowerCase()
  .replace(/\s+/g, '-')
  .replace(/[^a-z0-9\u0600-\u06FF-]/g, '')
  .slice(0, 60);

watch(() => form.title, (title) => {
  if (!slugTouched.value) {
    form.slug = generateSlug(title);
  }
});

const selectedBusinessTypeLabel = computed(() => {
  const match = props.businessTypes.find((t) => t.value === form.venue_business_type);
  return match?.label || '—';
});

const selectedTemplateLabel = computed(() => {
  const match = props.templates.find((t) => t.folder === form.restaurant_template);
  return match?.name || form.restaurant_template || '—';
});

const stepValidators = [
  () => Boolean(form.title?.trim() && form.venue_business_type),
  () => Boolean(form.description?.trim() && form.address?.trim()),
  () => Boolean(form.restaurant_template),
  () => Boolean(
    form.title?.trim()
    && form.venue_business_type
    && form.description?.trim()
    && form.address?.trim()
    && form.restaurant_template,
  ),
];

const canProceed = computed(() => stepValidators[step.value]?.() ?? true);

const saveDraft = () => {
  try {
    const draft = {
      step: step.value,
      slugTouched: slugTouched.value,
      data: {
        title: form.title,
        slug: form.slug,
        color: form.color,
        sub_title: form.sub_title,
        timing: form.timing,
        phone: form.phone,
        description: form.description,
        address: form.address,
        restaurant_template: form.restaurant_template,
        venue_business_type: form.venue_business_type,
      },
    };
    sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
  } catch {
    // ignore storage errors
  }
};

const restoreDraft = () => {
  try {
    const raw = sessionStorage.getItem(DRAFT_KEY);
    if (!raw) return;
    const draft = JSON.parse(raw);
    if (draft.data) {
      Object.assign(form, draft.data);
    }
    if (typeof draft.step === 'number') step.value = draft.step;
    if (draft.slugTouched) slugTouched.value = true;
  } catch {
    // ignore parse errors
  }
};

const clearDraft = () => {
  try {
    sessionStorage.removeItem(DRAFT_KEY);
  } catch {
    // ignore
  }
};

watch(
  () => [
    form.title, form.slug, form.color, form.sub_title, form.timing,
    form.phone, form.description, form.address, form.restaurant_template,
    form.venue_business_type, step.value,
  ],
  saveDraft,
);

onMounted(restoreDraft);

const onLogoUpdate = (file) => {
  form.main_image = file;
};

const onCoverUpdate = (file) => {
  form.cover_image = file;
};

const onPreviewChange = ({ logo, cover }) => {
  previewLogo.value = logo || defaults.value.logo_url;
  previewCover.value = cover || defaults.value.cover_url;
};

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

const submit = () => {
  if (!canProceed.value || form.processing) return;

  form.post(route('venues.store'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => clearDraft(),
    onError: (errors) => {
      showToast('error', firstFormError(errors) || 'ذخیره‌سازی ناموفق بود. خطاها را بررسی کنید.');
    },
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

.page-head h1 {
  margin: 0.25rem 0 0;
  font-size: 1.35rem;
  color: var(--text-main, #0f172a);
}

.page-head p {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.85rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-muted, #64748b);
  text-decoration: none;
  font-size: 0.82rem;
  font-weight: 700;
}

.step-card {
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  padding: 1.1rem;
  display: grid;
  gap: 1rem;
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
  background: linear-gradient(135deg, rgba(201, 31, 71, 0.12), rgba(168, 26, 60, 0.08));
  color: #e83d64;
  font-size: 1.3rem;
}

.step-head h2 {
  margin: 0;
  font-size: 1rem;
}

.step-head p {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
  line-height: 1.55;
}

.fields {
  display: grid;
  gap: 0.85rem;
}

.fields label,
.fields > div {
  display: grid;
  gap: 0.35rem;
}

.fields span,
.field-label {
  font-weight: 700;
  font-size: 0.88rem;
  color: var(--text-main, #0f172a);
}

.fields em {
  color: #dc2626;
  font-style: normal;
}

.fields small {
  color: var(--text-muted, #64748b);
  font-size: 0.75rem;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}

.textarea {
  min-height: 120px;
  border: 1px solid var(--panel-border, #cbd5e1);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  padding: 0.65rem 0.75rem;
  font: inherit;
  resize: vertical;
}

.textarea.is-invalid {
  border-color: #dc2626;
}

.color-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.color-input {
  width: 56px;
  height: 44px;
  padding: 0.2rem;
}

.color-value {
  font-size: 0.85rem;
  color: var(--text-muted, #64748b);
}

.error {
  color: #dc2626;
  font-size: 0.78rem;
}

.review-preview {
  position: relative;
  border-radius: 10px;
  overflow: hidden;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
}

.review-cover {
  height: 120px;
  background: linear-gradient(135deg, var(--brand-color, #22c55e), color-mix(in srgb, var(--brand-color, #22c55e) 60%, #000));
}

.review-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.review-cover-fallback {
  width: 100%;
  height: 100%;
}

.review-logo-wrap {
  position: absolute;
  top: 80px;
  right: 1rem;
}

.review-logo,
.review-logo-fallback {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  border: 3px solid #fff;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.review-logo {
  object-fit: cover;
  background: #fff;
}

.review-logo-fallback {
  display: grid;
  place-items: center;
  background: var(--brand-color, #22c55e);
  color: #fff;
  font-size: 1.5rem;
}

.review-title-block {
  padding: 2.5rem 1rem 1rem;
}

.review-title-block h3 {
  margin: 0;
  font-size: 1.1rem;
}

.review-title-block p {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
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

.review-grid article.review-wide {
  grid-column: 1 / -1;
}

.review-grid span {
  color: var(--text-muted, #64748b);
  font-size: 0.65rem;
}

.review-grid strong {
  font-size: 0.78rem;
  line-height: 1.5;
}

.review-note {
  display: flex;
  gap: 0.5rem;
  padding: 0.75rem;
  border-radius: 10px;
  background: #eff6ff;
  color: #e32652;
  font-size: 0.78rem;
  line-height: 1.65;
}

.review-note i {
  flex: 0 0 auto;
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

.footer-spacer {
  flex: 1;
}

.step-indicator {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-muted, #64748b);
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
  border: none;
  transition: transform 0.15s ease, opacity 0.15s ease;
}

.nav-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.nav-btn.ghost {
  background: var(--btn-soft-bg, #f1f5f9);
  color: var(--text-main, #0f172a);
  flex: 1;
}

.nav-btn.primary {
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  flex: 1;
  box-shadow: 0 6px 18px rgba(201, 31, 71, 0.28);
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

@media (max-width: 768px) {
  .field-row {
    grid-template-columns: 1fr;
  }

  .review-grid {
    grid-template-columns: 1fr;
  }
}
</style>
