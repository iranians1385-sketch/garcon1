<template>
  <div class="restaurant-journey-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />
    <UiConfirmModal
      v-model="confirmState.open"
      :title="confirmState.title"
      :message="confirmState.message"
      :confirm-text="confirmState.confirmText"
      :cancel-text="confirmCancelText"
      :danger="confirmDanger"
      @confirm="handleConfirm"
    />

    <section class="journey-hero">
      <div class="hero-copy">
        <p class="hero-chip">مسیر سفارش</p>
        <h1>{{ restaurant.title || labels.title }}</h1>
        <p class="hero-subtitle">مراحل workflow را برای هر نوع سفارش تعریف کنید. مشتری در هر مرحله متن وضعیت را می‌بیند.</p>
      </div>
      <div class="hero-actions desktop-only">
        <UiButton type="button" ghost @click="resetJourney" :disabled="form.processing || isPristine">
          <i class="bx bx-rotate-left"></i>
          بازنشانی
        </UiButton>
        <UiButton type="button" @click="save" :disabled="form.processing || isPristine">
          <i class="bx bx-save"></i>
          {{ labels.save }}
        </UiButton>
      </div>
    </section>

    <section class="context-bar">
      <div class="context-group">
        <span class="context-label">نوع سفارش</span>
        <div class="segmented-control" role="tablist">
          <button
            v-for="type in journeyTypes"
            :key="type.key"
            type="button"
            role="tab"
            :aria-selected="selectedJourneyType === type.key"
            :class="['segment-btn', { 'is-active': selectedJourneyType === type.key }]"
            @click="selectJourneyType(type.key)"
          >
            <i :class="type.icon"></i>
            <span>{{ type.label }}</span>
          </button>
        </div>
      </div>

      <div v-if="showPaymentModeSelector" class="context-group">
        <span class="context-label">روش پرداخت</span>
        <div class="segmented-control segmented-compact" role="tablist">
          <button
            v-for="mode in paymentModes"
            :key="mode.key"
            type="button"
            role="tab"
            :aria-selected="selectedPaymentMode === mode.key"
            :class="['segment-btn', { 'is-active': selectedPaymentMode === mode.key }]"
            @click="selectedPaymentMode = mode.key"
          >
            <i :class="mode.icon"></i>
            <span>{{ mode.label }}</span>
          </button>
        </div>
      </div>

      <div class="context-stats">
        <span class="stat-chip">
          <i class="bx bx-list-ol"></i>
          {{ currentSteps.length }} مرحله
        </span>
        <span class="stat-chip is-success">
          <i class="bx bx-check-circle"></i>
          {{ enabledStepCount }} فعال
        </span>
        <span v-if="smsStepCount" class="stat-chip is-sms">
          <i class="bx bx-mobile-alt"></i>
          {{ smsStepCount }} پیامک
        </span>
      </div>
    </section>

    <section class="alert-settings-card">
      <header class="alert-settings-header">
        <div class="alert-settings-icon"><i class="bx bx-bell"></i></div>
        <div class="alert-settings-title">
          <h2>هشدار سفارش جدید</h2>
          <p>مشخص کنید چه کسانی با پیامک از سفارش‌های جدید باخبر شوند.</p>
        </div>
        <span class="alert-count-badge">{{ selectedOrderAlertRecipientCount }} گیرنده</span>
      </header>

      <div class="alert-settings-info">
        <div class="alert-info-item">
          <i class="bx bx-time-five"></i>
          <span>اگر سفارش دیده نشود، پیامک پشتیبان حدود ۲ دقیقه بعد ارسال می‌شود.</span>
        </div>
        <div class="alert-info-item">
          <i class="bx bx-credit-card"></i>
          <span>هزینه پیامک از اعتبار پیامکی صاحب مجموعه کسر می‌شود.</span>
        </div>
      </div>

      <div v-if="orderAlertRecipients.length" class="alert-recipient-list">
        <article
          v-for="recipient in orderAlertRecipients"
          :key="recipient.id"
          class="alert-recipient"
          :class="{
            'is-selected': form.order_alert_user_ids.includes(recipient.id),
            'has-phone-error': phoneError(recipient.id),
          }"
        >
          <label class="alert-recipient-toggle">
            <input
              v-model="form.order_alert_user_ids"
              type="checkbox"
              :value="recipient.id"
            >
            <span class="alert-checkmark"><i class="bx bx-check"></i></span>
            <span class="alert-recipient-copy">
              <strong>{{ recipient.name || `کاربر ${recipient.id}` }}</strong>
              <small>{{ recipient.is_owner ? 'صاحب مجموعه' : 'کاربر متصل به مجموعه' }}</small>
            </span>
          </label>

          <div class="alert-phone-editor">
            <label :for="`order-alert-phone-${recipient.id}`">شماره پیامک این مجموعه</label>
            <div class="alert-phone-input-wrap">
              <i class="bx bx-mobile-alt"></i>
              <UiInput
                :id="`order-alert-phone-${recipient.id}`"
                v-model="form.order_alert_phone_numbers[recipient.id]"
                type="tel"
                inputmode="tel"
                dir="ltr"
                autocomplete="off"
                placeholder="09123456789"
                :disabled="!form.order_alert_user_ids.includes(recipient.id)"
                :invalid="!!phoneError(recipient.id)"
              />
              <button
                v-if="recipient.has_custom_phone_number"
                type="button"
                class="restore-account-phone"
                :disabled="!form.order_alert_user_ids.includes(recipient.id)"
                title="بازگردانی شماره حساب"
                aria-label="بازگردانی شماره حساب"
                @click="form.order_alert_phone_numbers[recipient.id] = recipient.account_phone_number || ''"
              >
                <i class="bx bx-reset"></i>
              </button>
            </div>
            <p v-if="phoneError(recipient.id)" class="alert-recipient-error">
              {{ phoneError(recipient.id) }}
            </p>
            <p v-else-if="recipient.account_phone_number" class="alert-phone-note">
              <template v-if="recipient.has_custom_phone_number">
                شماره حساب: <bdi dir="ltr">{{ recipient.account_phone_number }}</bdi>
                <span> · بازنشانی، شماره حساب را برای اعلان‌ها فعال می‌کند</span>
              </template>
              <template v-else>شماره حساب پیش‌فرض است؛ تغییر این فیلد فقط برای اعلان‌های این مجموعه اعمال می‌شود.</template>
            </p>
            <p v-else class="alert-phone-note is-warning">
              شماره‌ای در حساب ثبت نشده؛ برای دریافت پیامک، شماره اینجا وارد کنید.
            </p>
          </div>
        </article>
      </div>
      <div v-else class="alert-empty-state">
        <i class="bx bx-user-x"></i>
        <strong>گیرنده‌ای برای این مجموعه پیدا نشد</strong>
        <span>ابتدا از بخش مدیریت دسترسی‌ها، صاحب مجموعه یا کاربران را به این مجموعه متصل کنید.</span>
      </div>

      <p v-if="form.errors.order_alert_user_ids" class="alert-recipient-error">
        {{ form.errors.order_alert_user_ids }}
      </p>
      <p v-if="form.errors.order_alert_phone_numbers" class="alert-recipient-error">
        {{ form.errors.order_alert_phone_numbers }}
      </p>
    </section>

    <div class="mobile-view-toggle mobile-only" role="tablist">
      <button
        type="button"
        role="tab"
        :aria-selected="mobileView === 'edit'"
        :class="['view-toggle-btn', { 'is-active': mobileView === 'edit' }]"
        @click="mobileView = 'edit'"
      >
        <i class="bx bx-edit-alt"></i>
        ویرایش مراحل
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="mobileView === 'preview'"
        :class="['view-toggle-btn', { 'is-active': mobileView === 'preview' }]"
        @click="mobileView = 'preview'"
      >
        <i class="bx bx-show"></i>
        پیش‌نمایش
      </button>
    </div>

    <section class="journey-grid">
      <article class="journey-card" :class="{ 'is-mobile-hidden': mobileView === 'preview' }">
        <div class="field field-inline">
          <label>نام مسیر</label>
          <UiInput v-model="currentJourney.name" placeholder="مثلاً مسیر سفارش داخل سالن" />
        </div>

        <div class="steps-section">
          <div class="steps-head">
            <div>
              <h2>مراحل مسیر</h2>
              <p class="control-note">ترتیب را با دکمه‌های بالا/پایین تغییر دهید. روی هر مرحله بزنید تا ویرایش شود.</p>
            </div>
          </div>

          <div v-if="!currentSteps.length" class="empty-state">
            <i class="bx bx-git-commit"></i>
            <strong>هنوز مرحله‌ای ندارید</strong>
            <span>اولین مرحله workflow را اضافه کنید.</span>
            <UiButton type="button" @click="addStep">
              <i class="bx bx-plus"></i>
              افزودن مرحله
            </UiButton>
          </div>

          <div v-else class="journey-steps">
            <div
              v-for="(step, index) in currentSteps"
              :key="step.step_key + '-' + index"
              class="journey-step"
              :class="{
                'is-expanded': isStepExpanded(index),
                'is-disabled': !step.is_enabled,
                'is-protected': isProtectedStep(step),
              }"
            >
              <header
                class="step-header"
                role="button"
                tabindex="0"
                :aria-expanded="isStepExpanded(index)"
                @click="toggleStepExpanded(index)"
                @keydown.enter.prevent="toggleStepExpanded(index)"
                @keydown.space.prevent="toggleStepExpanded(index)"
              >
                <div class="step-header-main">
                  <span class="step-order">{{ index + 1 }}</span>
                  <div class="step-summary">
                    <strong>{{ step.title || step.step_key || 'مرحله جدید' }}</strong>
                    <p v-if="!isStepExpanded(index) && step.customer_text" class="step-preview-text">
                      {{ step.customer_text }}
                    </p>
                    <div class="step-meta">
                      <span v-if="!step.is_enabled" class="meta-badge is-muted">غیرفعال</span>
                      <span v-if="step.notify_on_enter" class="meta-badge is-sms">
                        <i class="bx bx-mobile-alt"></i>
                        پیامک
                      </span>
                      <span v-if="isProtectedStep(step)" class="meta-badge is-locked">
                        <i class="bx bx-lock-alt"></i>
                        ثابت
                      </span>
                    </div>
                  </div>
                </div>

                <div class="step-header-actions" @click.stop>
                  <button
                    type="button"
                    class="icon-button"
                    :disabled="index === 0"
                    title="جابجایی به بالا"
                    @click="moveStep(index, -1)"
                  >
                    <i class="bx bx-chevron-up"></i>
                  </button>
                  <button
                    type="button"
                    class="icon-button"
                    :disabled="index === currentSteps.length - 1"
                    title="جابجایی به پایین"
                    @click="moveStep(index, 1)"
                  >
                    <i class="bx bx-chevron-down"></i>
                  </button>
                  <button
                    type="button"
                    class="icon-button danger"
                    :disabled="isProtectedStep(step)"
                    :title="isProtectedStep(step) ? 'این مرحله قابل حذف نیست' : 'حذف مرحله'"
                    @click="removeStep(index)"
                  >
                    <i class="bx bx-trash"></i>
                  </button>
                  <button type="button" class="icon-button expand-toggle" :title="isStepExpanded(index) ? 'بستن' : 'ویرایش'">
                    <i :class="isStepExpanded(index) ? 'bx bx-chevron-up' : 'bx bx-chevron-down'"></i>
                  </button>
                </div>
              </header>

              <transition name="accordion">
                <div v-if="isStepExpanded(index)" class="step-body">
                  <div class="field">
                    <label>عنوان مرحله</label>
                    <UiInput v-model="step.title" placeholder="مثلاً در حال آماده‌سازی" />
                  </div>

                  <div class="field">
                    <label>متن نمایش به مشتری</label>
                    <textarea
                      v-model="step.customer_text"
                      class="ui-textarea"
                      rows="3"
                      placeholder="این متن در صفحه پیگیری سفارش مشتری نمایش داده می‌شود."
                    ></textarea>
                  </div>

                  <div class="toggles-row">
                    <label class="switch-line modern-switch" :class="{ 'is-on': step.is_enabled }">

                      <span class="switch-copy">
                        <strong>فعال</strong>
                        <small>مرحله در جریان سفارش نمایش داده شود</small>
                      </span>
                      <input type="checkbox" v-model="step.is_enabled" />
                      <span class="switch-track"><span class="switch-thumb"><i :class="step.is_enabled ? 'bx bx-check' : 'bx bx-x'" /></span></span>
                    </label>
                    <label class="switch-line modern-switch" :class="{ 'is-on': step.notify_on_enter }">
                      <span class="switch-copy">
                        <strong>پیامک</strong>
                        <small>با ورود به این مرحله پیامک ارسال شود</small>
                      </span>
                      <input type="checkbox" v-model="step.notify_on_enter" />
                      <span class="switch-track"><span class="switch-thumb"><i :class="step.notify_on_enter ? 'bx bx-check' : 'bx bx-x'" /></span></span>

                    </label>
                  </div>

                  <details class="advanced-block" :open="isProtectedStep(step)">
                    <summary>
                      <i class="bx bx-cog"></i>
                      تنظیمات پیشرفته
                    </summary>
                    <div class="advanced-body">
                      <div class="field">
                        <label>شناسه مرحله</label>
                        <UiInput v-model="step.step_key" :readonly="isProtectedStep(step)" />
                        <small v-if="isProtectedStep(step)" class="field-note">شناسه ثابت — فقط جابجایی مجاز است.</small>
                      </div>
                      <div class="field">
                        <label>الگوی پیامک</label>
                        <textarea
                          v-model="step.sms_template"
                          class="ui-textarea"
                          rows="4"
                          placeholder="%customer_name%، %order_id%، %restaurant%، %amount%، %invoice_url%"
                        ></textarea>
                        <small class="field-note">متغیرها: %customer_name%، %order_id%، %restaurant%، %amount%، %invoice_url%</small>
                      </div>
                    </div>
                  </details>
                </div>
              </transition>
            </div>
          </div>

          <button v-if="currentSteps.length" type="button" class="add-step-button" @click="addStep">
            <i class="bx bx-plus"></i>
            افزودن مرحله جدید
          </button>
        </div>
      </article>

      <aside class="journey-preview-card" :class="{ 'is-mobile-hidden': mobileView === 'edit' }">
        <div class="preview-head">
          <h2>پیش‌نمایش مشتری</h2>
          <p>روی هر مرحله بزنید تا ببینید مشتری در آن لحظه چه می‌بیند.</p>
        </div>

        <div v-if="!previewSteps.length" class="preview-empty">
          <i class="bx bx-info-circle"></i>
          <span>مرحله فعالی برای پیش‌نمایش وجود ندارد.</span>
        </div>

        <template v-else>
          <OrderJourneyTimeline
            :journey="{ steps: previewSteps }"
            :current-status="previewCurrentStatus"
            :notifications-sent="previewSentNotifications"
            :clickable="true"
            @step-click="onPreviewStepClick"
          />
          <div v-if="previewCurrentStep" class="preview-customer-card">
            <span class="preview-live-badge">نمای مشتری</span>
            <strong>{{ previewCurrentStep.title }}</strong>
            <p>{{ previewCurrentStep.customer_text || 'متن وضعیت برای این مرحله تعریف نشده است.' }}</p>
          </div>
        </template>
      </aside>
    </section>

    <div class="mobile-save-bar mobile-only" :class="{ 'has-changes': !isPristine }">
      <span v-if="!isPristine" class="unsaved-hint">
        <i class="bx bx-error-circle"></i>
        تغییرات ذخیره نشده
      </span>
      <div class="mobile-save-actions">
        <UiButton type="button" ghost @click="resetJourney" :disabled="form.processing || isPristine">
          بازنشانی
        </UiButton>
        <UiButton type="button" @click="save" :disabled="form.processing || isPristine">
          <i class="bx bx-save"></i>
          {{ labels.save }}
        </UiButton>
      </div>
    </div>
  </div>
</template>

<script>
import { computed, ref, reactive, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import OrderJourneyTimeline from '../../components/order/OrderJourneyTimeline.vue';
import { useToast } from '../../composables/useToast';

const PROTECTED_STEP_KEYS = ['awaiting_payment'];

const DEFAULT_AWAITING_PAYMENT_STEP = {
  step_key: 'awaiting_payment',
  title: 'در انتظار پرداخت',
  customer_text: 'سفارش شما در انتظار پرداخت است.',
  sms_template: 'سلام %customer_name%، سفارش #%order_id% در %restaurant% ثبت شد. مبلغ قابل پرداخت: %amount%. لطفاً برای پرداخت به مجموعه مراجعه کنید.\nفاکتور: %invoice_url%',
  is_enabled: true,
  notify_on_enter: true,
  sort_order: 1,
};

export default {
  name: 'RestaurantsJourneys',
  layout: AppLayout,
  components: { UiButton, UiInput, UiToastStack, UiConfirmModal, OrderJourneyTimeline },
  setup() {
    const page = usePage();
    const labels = computed(() => page.props.value?.labels || {});
    const restaurant = computed(() => page.props.value?.restaurant || {});
    const initialJourneys = computed(() => page.props.value?.order_journeys || {});
    const defaultOrderJourneys = computed(() => page.props.value?.default_order_journeys || initialJourneys.value);
    const orderAlertRecipients = computed(() => page.props.value?.order_alert_recipients || []);
    const initialOrderAlertUserIds = computed(() => page.props.value?.order_alert_user_ids || []);
    const initialOrderAlertPhoneNumbers = computed(() => Object.fromEntries(
      orderAlertRecipients.value.map((recipient) => [recipient.id, recipient.phone_number || ''])
    ));
    const { toasts, showToast, closeToast } = useToast();
    const selectedJourneyType = ref('on-table');
    const selectedPaymentMode = ref('gateway');
    const mobileView = ref('edit');
    const expandedSteps = ref(new Set());
    const previewCurrentStatus = ref('');

    const form = useForm({
      restaurant_order_journeys: JSON.parse(JSON.stringify(initialJourneys.value)),
      order_alert_user_ids: JSON.parse(JSON.stringify(initialOrderAlertUserIds.value)),
      order_alert_phone_numbers: JSON.parse(JSON.stringify(initialOrderAlertPhoneNumbers.value)),
    });

    const getJourney = (type) => {
      if (!form.restaurant_order_journeys[type]) {
        form.restaurant_order_journeys[type] = { name: '', steps: [] };
      }

      if (['on-table', 'takeaway'].includes(type)) {
        if (!form.restaurant_order_journeys[type].payment_modes) {
          form.restaurant_order_journeys[type].payment_modes = {
            gateway: { steps: JSON.parse(JSON.stringify(form.restaurant_order_journeys[type].steps || [])) },
            on_table: { steps: JSON.parse(JSON.stringify(form.restaurant_order_journeys[type].steps || [])) },
          };
        } else {
          form.restaurant_order_journeys[type].payment_modes.gateway = form.restaurant_order_journeys[type].payment_modes.gateway || { steps: JSON.parse(JSON.stringify(form.restaurant_order_journeys[type].steps || [])) };
          form.restaurant_order_journeys[type].payment_modes.on_table = form.restaurant_order_journeys[type].payment_modes.on_table || { steps: JSON.parse(JSON.stringify(form.restaurant_order_journeys[type].steps || [])) };
        }

        ensureAwaitingPaymentStep(form.restaurant_order_journeys[type].payment_modes.on_table.steps);
      }

      return form.restaurant_order_journeys[type];
    };

    const isProtectedStep = (step) => PROTECTED_STEP_KEYS.includes(step?.step_key);

    const ensureAwaitingPaymentStep = (steps = []) => {
      if (!Array.isArray(steps)) {
        return;
      }

      const existing = steps.find((step) => step.step_key === 'awaiting_payment');
      if (existing) {
        existing.step_key = 'awaiting_payment';
        existing.title = existing.title || DEFAULT_AWAITING_PAYMENT_STEP.title;
        existing.customer_text = existing.customer_text || DEFAULT_AWAITING_PAYMENT_STEP.customer_text;
        existing.sms_template = existing.sms_template || DEFAULT_AWAITING_PAYMENT_STEP.sms_template;
        existing.notify_on_enter = existing.notify_on_enter ?? DEFAULT_AWAITING_PAYMENT_STEP.notify_on_enter;
        return;
      }

      steps.unshift(JSON.parse(JSON.stringify(DEFAULT_AWAITING_PAYMENT_STEP)));
      steps.forEach((step, index) => {
        step.sort_order = index + 1;
      });
    };

    const currentJourney = computed(() => getJourney(selectedJourneyType.value));

    const getStepsRef = () => {
      const j = getJourney(selectedJourneyType.value);
      if (['on-table', 'takeaway'].includes(selectedJourneyType.value)) {
        return j.payment_modes[selectedPaymentMode.value].steps;
      }
      return j.steps;
    };

    const currentSteps = computed(() => getStepsRef() || []);

    const previewSteps = computed(() => {
      return currentSteps.value.filter((step) => step?.step_key && step.is_enabled !== false);
    });

    const enabledStepCount = computed(() => previewSteps.value.length);

    const smsStepCount = computed(() => {
      return currentSteps.value.filter((step) => step.notify_on_enter).length;
    });

    const previewCurrentStep = computed(() => {
      return previewSteps.value.find((step) => step.step_key === previewCurrentStatus.value) || null;
    });

    const previewCurrentIndex = computed(() => {
      return previewSteps.value.findIndex((step) => step.step_key === previewCurrentStatus.value);
    });

    const previewSentNotifications = computed(() => {
      if (previewCurrentIndex.value <= 0) {
        return [];
      }
      return previewSteps.value
        .slice(0, previewCurrentIndex.value)
        .filter((step) => step.notify_on_enter)
        .map((step) => step.step_key);
    });

    const showPaymentModeSelector = computed(() => ['on-table', 'takeaway'].includes(selectedJourneyType.value));

    const syncPreviewStatus = () => {
      const steps = previewSteps.value;
      if (!steps.length) {
        previewCurrentStatus.value = '';
        return;
      }
      if (!steps.some((step) => step.step_key === previewCurrentStatus.value)) {
        previewCurrentStatus.value = steps[0].step_key;
      }
    };

    watch([previewSteps, selectedJourneyType, selectedPaymentMode], syncPreviewStatus, { immediate: true });

    const normalizeSteps = () => {
      const steps = getStepsRef();
      const normalized = (steps || []).map((step, idx) => ({ ...step, sort_order: idx + 1 }));
      if (['on-table', 'takeaway'].includes(selectedJourneyType.value)) {
        currentJourney.value.payment_modes[selectedPaymentMode.value].steps = normalized;
      } else {
        currentJourney.value.steps = normalized;
      }
    };

    const isStepExpanded = (index) => expandedSteps.value.has(index);

    const toggleStepExpanded = (index) => {
      const next = new Set(expandedSteps.value);
      if (next.has(index)) {
        next.delete(index);
      } else {
        if (typeof window !== 'undefined' && window.innerWidth <= 768) {
          next.clear();
        }
        next.add(index);
      }
      expandedSteps.value = next;
    };

    const addStep = () => {
      const steps = getStepsRef();
      steps.push({
        step_key: '',
        title: '',
        customer_text: '',
        sms_template: '',
        is_enabled: true,
        notify_on_enter: false,
        sort_order: (steps || []).length + 1,
      });
      expandedSteps.value = new Set([steps.length - 1]);
      mobileView.value = 'edit';
    };

    const removeStep = (index) => {
      const steps = getStepsRef();
      if (isProtectedStep(steps[index])) {
        showToast('error', 'مرحله «در انتظار پرداخت» قابل حذف نیست؛ فقط می‌توانید جای آن را تغییر دهید.');
        return;
      }

      openConfirm({
        title: 'حذف مرحله',
        message: 'آیا از حذف این مرحله مطمئن هستید؟',
        confirmText: 'حذف',
        action: () => {
          const stepList = getStepsRef();
          stepList.splice(index, 1);
          normalizeSteps();
          expandedSteps.value = new Set();
          showToast('success', 'مرحله حذف شد.');
        },
      });
    };

    const moveStep = (index, direction) => {
      const steps = getStepsRef();
      const target = index + direction;
      if (target < 0 || target >= (steps || []).length) {
        return;
      }
      const item = steps[index];
      steps.splice(index, 1);
      steps.splice(target, 0, item);
      normalizeSteps();

      const nextExpanded = new Set();
      expandedSteps.value.forEach((openIndex) => {
        if (openIndex === index) {
          nextExpanded.add(target);
        } else if (direction > 0 && openIndex > index && openIndex <= target) {
          nextExpanded.add(openIndex - 1);
        } else if (direction < 0 && openIndex < index && openIndex >= target) {
          nextExpanded.add(openIndex + 1);
        } else {
          nextExpanded.add(openIndex);
        }
      });
      expandedSteps.value = nextExpanded;
    };

    const confirmState = reactive({ open: false, title: '', message: '', confirmText: 'تایید' });
    const confirmCancelText = 'انصراف';
    const confirmDanger = false;

    let pendingConfirmAction = null;

    const openConfirm = ({ title = 'تایید', message = '', confirmText = 'تایید', action = null } = {}) => {
      confirmState.title = title;
      confirmState.message = message;
      confirmState.confirmText = confirmText;
      pendingConfirmAction = action;
      confirmState.open = true;
    };

    const handleConfirm = () => {
      try {
        if (typeof pendingConfirmAction === 'function') pendingConfirmAction();
      } catch (e) {
        console.error(e);
      }
      pendingConfirmAction = null;
      confirmState.open = false;
    };

    const route = (name, params = {}, absolute = true) => {
      if (typeof globalThis.route === 'function') {
        try {
          const resolved = globalThis.route(name, params, absolute);
          if (resolved && resolved !== '#') return resolved;
        } catch (e) {
          // fall through
        }
      }

      const ziggy = page.props.value?.ziggy || {};
      const routeDef = ziggy?.routes?.[name];
      if (routeDef) {
        let uri = String(routeDef.uri || '');
        if (params !== null && params !== undefined && params !== '') {
          uri = uri.replace(/\{[^}]+\??\}/, encodeURIComponent(String(params)));
        }
        const base = String(ziggy.url || window.location.origin).replace(/\/+$/g, '');
        return `${base}/${uri.replace(/^\/+/, '')}`;
      }

      const cleanPath = String(window.location.pathname || '').replace(/\/+$/g, '');
      const match = cleanPath.match(/^(.*)\/venues/);
      const prefix = match ? match[1] : '';
      return `${prefix}/venues/${params}/journeys`;
    };

    const resetJourney = () => {
      openConfirm({
        title: 'بازنشانی مسیرها',
        message: 'آیا می‌خواهید مسیر فعلی به حالت پیش‌فرض بازگردد؟',
        confirmText: 'بازنشانی',
        action: () => {
          form.restaurant_order_journeys = JSON.parse(JSON.stringify(defaultOrderJourneys.value));
          expandedSteps.value = new Set();
          showToast('success', 'مسیرها به تنظیمات پیش‌فرض بازگشت.');
        },
      });
    };

    const selectJourneyType = (type) => {
      selectedJourneyType.value = type;
      expandedSteps.value = new Set();
      if (!['on-table', 'takeaway'].includes(type)) {
        selectedPaymentMode.value = 'gateway';
      }
    };

    const onPreviewStepClick = (step) => {
      if (step?.step_key) {
        previewCurrentStatus.value = step.step_key;
      }
    };

    const save = () => {
      const saveUrl = route('venues.journeys.save', restaurant.value.id);
      form.post(saveUrl, {
        preserveScroll: true,
        onSuccess: () => showToast('success', 'تنظیمات مسیر و اعلان با موفقیت ذخیره شد.'),
        onError: () => showToast('error', 'خطا در ذخیره‌سازی تنظیمات. دوباره تلاش کنید.'),
      });
    };

    const selectedOrderAlertRecipientCount = computed(() => form.order_alert_user_ids.length);
    const phoneError = (userId) => form.errors[`order_alert_phone_numbers.${userId}`] || '';

    const isPristine = computed(() => {
      const currentRecipients = [...form.order_alert_user_ids].sort((a, b) => a - b);
      const initialRecipients = [...initialOrderAlertUserIds.value].sort((a, b) => a - b);
      const sortedPhones = (phones) => Object.entries(phones)
        .sort(([left], [right]) => Number(left) - Number(right));

      return JSON.stringify(form.restaurant_order_journeys) === JSON.stringify(initialJourneys.value)
        && JSON.stringify(currentRecipients) === JSON.stringify(initialRecipients)
        && JSON.stringify(sortedPhones(form.order_alert_phone_numbers)) === JSON.stringify(sortedPhones(initialOrderAlertPhoneNumbers.value));
    });

    return {
      labels,
      restaurant,
      orderAlertRecipients,
      selectedOrderAlertRecipientCount,
      phoneError,
      form,
      toasts,
      closeToast,
      selectedJourneyType,
      journeyTypes: [
        { key: 'on-table', label: 'داخل سالن', icon: 'bx bx-restaurant' },
        { key: 'takeaway', label: 'بیرون‌بر', icon: 'bx bx-shopping-bag' },
      ],
      paymentModes: [
        { key: 'gateway', label: 'آنلاین', icon: 'bx bx-credit-card' },
        { key: 'on_table', label: 'در محل', icon: 'bx bx-wallet' },
      ],
      currentJourney,
      currentSteps,
      previewSteps,
      previewCurrentStatus,
      previewCurrentStep,
      previewSentNotifications,
      enabledStepCount,
      smsStepCount,
      showPaymentModeSelector,
      mobileView,
      addStep,
      removeStep,
      moveStep,
      resetJourney,
      save,
      isPristine,
      selectedPaymentMode,
      selectJourneyType,
      isProtectedStep,
      isStepExpanded,
      toggleStepExpanded,
      onPreviewStepClick,
      confirmState,
      confirmCancelText,
      confirmDanger,
      handleConfirm,
    };
  },
};
</script>

<style scoped>
.restaurant-journey-page {
  display: grid;
  gap: 1rem;
  padding-bottom: 5.5rem;
  width: 100%;
  min-width: 0;
  max-width: 100%;
  box-sizing: border-box;
  overflow-x: clip;
}

.journey-hero {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  flex-wrap: wrap;
  border-radius: 10px;
  padding: 1.1rem 1.15rem;
  background:
    radial-gradient(circle at 85% 15%, rgba(227, 38, 82, 0.14), transparent 42%),
    radial-gradient(circle at 10% 90%, rgba(227, 38, 82, 0.1), transparent 38%),
    var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #d7e0eb);
}

.hero-chip {
  margin: 0 0 0.35rem;
  font-size: 0.78rem;
  color: #e32652;
  font-weight: 700;
}

.journey-hero h1 {
  margin: 0;
  font-size: 1.45rem;
  line-height: 1.3;
}

.hero-subtitle {
  margin: 0.45rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
  line-height: 1.55;
  max-width: 42rem;
}

.hero-actions {
  display: flex;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.context-bar {
  display: grid;
  gap: 0.85rem;
  padding: 0.95rem 1rem;
  border: 1px solid var(--panel-border, #d7e0eb);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
}

.context-group {
  display: grid;
  gap: 0.45rem;
}

.context-label {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--text-muted, #64748b);
}

.segmented-control {
  display: grid;
  gap: .4rem;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  width: 100%;
  flex-wrap: wrap;
}

.segment-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  border: 1px solid var(--panel-border, #d7e0eb);
  background: color-mix(in srgb, var(--panel-bg, #fff) 94%, #f8fafc 6%);
  color: var(--text-main, #0f172a);
  border-radius: 10px;
  padding: 0.6rem 0.85rem;
  cursor: pointer;
  transition: all 0.18s ease;
  font: inherit;
  font-size: 0.86rem;
  min-height: 42px;
}

.segment-btn i {
  font-size: 1.05rem;
}

.segment-btn.is-active {
  background: #e32652;
  color: #fff;
  border-color: transparent;
  box-shadow: 0 8px 20px rgba(227, 38, 82, 0.22);
}

.segmented-compact .segment-btn {
  flex: 1 1 0;
}

.context-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  padding-top: 0.15rem;
}

.stat-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.3rem 0.65rem;
  border-radius: 10px;
  font-size: 0.78rem;
  font-weight: 600;
  background: color-mix(in srgb, var(--panel-bg, #fff) 88%, #f1f5f9 12%);
  color: var(--text-muted, #64748b);
  border: 1px solid var(--panel-border, #e2e8f0);
}

.stat-chip.is-success {
  color: #15803d;
  background: rgba(34, 197, 94, 0.1);
  border-color: rgba(34, 197, 94, 0.25);
}

.stat-chip.is-sms {
  color: #be185d;
  background: rgba(244, 114, 182, 0.1);
  border-color: rgba(244, 114, 182, 0.25);
}

.mobile-view-toggle {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.45rem;
  padding: 0.35rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--panel-bg, #fff) 90%, #f1f5f9 10%);
  border: 1px solid var(--panel-border, #d7e0eb);
}

.view-toggle-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  border: 0;
  border-radius: 10px;
  padding: 0.65rem 0.5rem;
  background: transparent;
  color: var(--text-muted, #64748b);
  font: inherit;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.18s ease;
}

.view-toggle-btn.is-active {
  background: var(--panel-bg, #fff);
  color: #e32652;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
}

.journey-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
  gap: 1rem;
  min-width: 0;
}

.journey-card,
.journey-preview-card {
  height: fit-content;
  min-width: 0;
  border: 1px solid var(--panel-border, #d7e0eb);
  background: var(--panel-bg, #fff);
  border-radius: 10px;
  padding: 1rem;
  display: grid;
  gap: 1rem;
}

.alert-settings-card {
  display: grid;
  gap: 1rem;
  min-width: 0;
  margin: 1rem 0;
  padding: 1.15rem;
  border: 1px solid var(--panel-border, #d7e0eb);
  border-radius: 16px;
  background:
    radial-gradient(ellipse at 100% 0, rgba(227, 38, 82, 0.07), transparent 38%),
    var(--panel-bg, #fff);
  box-shadow: 0 8px 26px rgba(15, 23, 42, 0.045);
}

.alert-settings-header {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  min-width: 0;
}

.alert-settings-icon {
  display: grid;
  width: 2.8rem;
  height: 2.8rem;
  flex: 0 0 auto;
  place-items: center;
  border-radius: 13px;
  background: rgba(227, 38, 82, 0.1);
  color: #e32652;
  font-size: 1.45rem;
}

.alert-settings-title {
  min-width: 0;
  flex: 1;
}

.alert-settings-title h2 {
  margin: 0;
  color: var(--text-main, #0f172a);
  font-size: 1rem;
}

.alert-settings-title p {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
  line-height: 1.55;
}

.alert-count-badge {
  flex: 0 0 auto;
  padding: 0.35rem 0.7rem;
  border: 1px solid rgba(227, 38, 82, 0.18);
  border-radius: 999px;
  background: rgba(227, 38, 82, 0.07);
  color: #c51f45;
  font-size: 0.75rem;
  font-weight: 700;
}

.alert-settings-info {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem 1rem;
  padding: 0.75rem 0.85rem;
  border-radius: 11px;
  background: var(--input-bg, rgba(148, 163, 184, 0.08));
}

.alert-info-item {
  display: flex;
  align-items: flex-start;
  gap: 0.4rem;
  color: var(--text-muted, #64748b);
  font-size: 0.76rem;
  line-height: 1.5;
}

.alert-info-item i {
  margin-top: 0.08rem;
  color: #e32652;
  font-size: 1rem;
}

.alert-recipient-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 330px), 1fr));
  gap: 0.75rem;
}

.alert-recipient {
  display: grid;
  align-content: start;
  gap: 0.85rem;
  min-width: 0;
  padding: 0.9rem;
  border: 1px solid var(--panel-border, #d7e0eb);
  border-radius: 13px;
  background: var(--panel-bg, #fff);
  transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
}

.alert-recipient.is-selected {
  border-color: rgba(227, 38, 82, 0.48);
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.07);
}

.alert-recipient.has-phone-error {
  border-color: #ef4444;
}

.alert-recipient-toggle {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  min-width: 0;
  cursor: pointer;
}

.alert-recipient-toggle input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
}

.alert-checkmark {
  display: grid;
  width: 1.3rem;
  height: 1.3rem;
  flex: 0 0 auto;
  place-items: center;
  border: 1.5px solid var(--panel-border, #cbd5e1);
  border-radius: 6px;
  color: transparent;
  transition: all 0.18s ease;
}

.alert-recipient-toggle input:focus-visible + .alert-checkmark {
  outline: 3px solid rgba(227, 38, 82, 0.22);
  outline-offset: 2px;
}

.alert-recipient-toggle input:checked + .alert-checkmark {
  border-color: #e32652;
  background: #e32652;
  color: #fff;
}

.alert-recipient-copy {
  display: grid;
  min-width: 0;
  gap: 0.15rem;
}

.alert-recipient-copy strong {
  color: var(--text-main, #0f172a);
  font-size: 0.86rem;
}

.alert-recipient-copy small {
  color: var(--text-muted, #64748b);
  font-size: 0.74rem;
}

.alert-phone-editor {
  display: grid;
  gap: 0.38rem;
  min-width: 0;
  padding-top: 0.75rem;
  border-top: 1px solid var(--panel-border, #e2e8f0);
}

.alert-phone-editor > label {
  color: var(--text-main, #334155);
  font-size: 0.76rem;
  font-weight: 700;
}

.alert-phone-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
  min-width: 0;
}

.alert-phone-input-wrap > i {
  position: absolute;
  z-index: 1;
  inset-inline-start: 0.75rem;
  color: var(--text-muted, #94a3b8);
  font-size: 1.1rem;
  pointer-events: none;
}

.alert-phone-input-wrap :deep(.ui-input) {
  padding-inline-start: 2.35rem;
  padding-inline-end: 2.5rem;
  text-align: left;
}

.restore-account-phone {
  position: absolute;
  inset-inline-end: 0.45rem;
  display: grid;
  width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  border: 0;
  border-radius: 7px;
  background: transparent;
  color: #c51f45;
  font-size: 1.15rem;
  cursor: pointer;
}

.restore-account-phone:hover:not(:disabled) {
  background: rgba(227, 38, 82, 0.09);
}

.restore-account-phone:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.alert-phone-note,
.alert-recipient-error {
  margin: 0;
  color: var(--text-muted, #64748b);
  font-size: 0.7rem;
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.alert-phone-note.is-warning,
.alert-recipient-error {
  color: #b91c1c;
}

.alert-empty-state {
  display: grid;
  justify-items: center;
  gap: 0.4rem;
  padding: 1.5rem 1rem;
  border: 1px dashed var(--panel-border, #cbd5e1);
  border-radius: 12px;
  color: var(--text-muted, #64748b);
  text-align: center;
}

.alert-empty-state > i {
  color: #e32652;
  font-size: 1.7rem;
}

.alert-empty-state strong {
  color: var(--text-main, #334155);
  font-size: 0.88rem;
}

.alert-empty-state span {
  max-width: 34rem;
  font-size: 0.76rem;
  line-height: 1.5;
}

.field {
  display: grid;
  gap: 0.35rem;
}

.field label {
  font-weight: 700;
  color: var(--text-main, #0f172a);
  font-size: 0.88rem;
}

.field-note {
  color: var(--text-muted, #64748b);
  font-size: 0.76rem;
  line-height: 1.45;
  overflow-wrap: anywhere;
}

.control-note {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
  line-height: 1.5;
}

.steps-section {
  display: grid;
  gap: 0.85rem;
  min-width: 0;
}

.steps-head h2 {
  margin: 0;
  font-size: 1rem;
}

.empty-state {
  border: 1px dashed var(--panel-border, #cbd5e1);
  border-radius: 10px;
  padding: 1.25rem 1rem;
  display: grid;
  gap: 0.55rem;
  justify-items: center;
  text-align: center;
  color: var(--text-muted, #64748b);
}

.empty-state i {
  font-size: 1.8rem;
  color: #94a3b8;
}

.empty-state strong {
  color: var(--text-main, #0f172a);
}

.journey-steps {
  display: grid;
  gap: 0.65rem;
  min-width: 0;
}

.journey-step {
  border: 1px solid var(--panel-border, #d7e0eb);
  border-radius: 10px;
  overflow: hidden;
  min-width: 0;
  max-width: 100%;
  background: var(--panel-bg, #fff);
  transition: border-color 0.18s ease, box-shadow 0.18s ease;
  contain: layout style;
}

.journey-step.is-expanded {
  border-color: rgba(227, 38, 82, 0.35);
  box-shadow: 0 4px 16px rgba(227, 38, 82, 0.08);
  overflow-x: hidden;
}

.journey-step.is-disabled {
  opacity: 0.82;
}

.step-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.65rem;
  padding: 0.8rem 0.85rem;
  cursor: pointer;
  background: color-mix(in srgb, var(--panel-bg, #fff) 96%, #f8fafc 4%);
  border: 0;
  width: 100%;
  text-align: right;
  font: inherit;
}

.step-header:focus-visible {
  outline: 2px solid #e32652;
  outline-offset: -2px;
}

.step-header-main {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  min-width: 0;
  flex: 1;
}

.step-order {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.1);
  color: #e32652;
  font-size: 0.82rem;
  font-weight: 800;
  flex-shrink: 0;
}

.step-summary {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.step-summary strong {
  font-size: 0.92rem;
  overflow-wrap: anywhere;
}

.step-preview-text {
  margin: 0;
  font-size: 0.78rem;
  color: var(--text-muted, #64748b);
  line-height: 1.45;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.step-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.3rem;
}

.meta-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  padding: 0.12rem 0.45rem;
  border-radius: 10px;
  font-size: 0.7rem;
  font-weight: 700;
}

.meta-badge.is-muted {
  background: rgba(148, 163, 184, 0.15);
  color: #64748b;
}

.meta-badge.is-sms {
  background: rgba(244, 114, 182, 0.12);
  color: #be185d;
}

.meta-badge.is-locked {
  background: rgba(227, 38, 82, 0.1);
  color: #e32652;
}

.step-header-actions {
  display: flex;
  gap: 0.3rem;
  align-items: center;
  flex-shrink: 0;
}

.icon-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #d7e0eb);
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  cursor: pointer;
  transition: background 0.18s ease;
}

.icon-button:hover:not(:disabled) {
  background: color-mix(in srgb, var(--panel-bg, #fff) 85%, #e2e8f0 15%);
}

.icon-button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.icon-button.danger {
  color: #b91c1c;
}

.icon-button.expand-toggle {
  display: none;
}

.step-body {
  display: grid;
  gap: 0.85rem;
  padding: 0 0.85rem 0.9rem;
  min-width: 0;
  max-width: 100%;
  box-sizing: border-box;
  overflow-x: clip;
}

.step-body .field {
  min-width: 0;
}

.step-body :deep(.ui-input) {
  max-width: 100%;
  min-width: 0;
  box-sizing: border-box;
}

.ui-textarea {
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  min-width: 0;
  min-height: 88px;
  border: 1px solid var(--panel-border, #cbd5e1);
  border-radius: 10px;
  padding: 0.75rem 0.85rem;
  font-family: inherit;
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
  resize: vertical;
  background: var(--panel-bg, #fff);
}

.toggles-row {
  display: grid;
  gap: 0.65rem;
  min-width: 0;
}

.switch-line {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
  border: 1px solid var(--panel-border, #d7e0eb);
  border-radius: 10px;
  background: color-mix(in srgb, var(--panel-bg, #fff) 94%, #f8fafc 6%);
  padding: 0.6rem 0.8rem;
  cursor: pointer;
}

.switch-line input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.modern-switch.is-on {
  border-color: rgba(34, 197, 94, 0.45);
  background: linear-gradient(135deg, rgba(240, 253, 244, 0.96), rgba(220, 252, 231, 0.82));
}

.switch-track {
  width: 50px;
  height: 28px;
  border-radius: 10px;
  background: #cbd5e1;
  padding: 3px;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  overflow: hidden;
  flex-shrink: 0;
  isolation: isolate;
}

.switch-thumb {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: #fff;
  color: #64748b;
  box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14);
  transition: margin-inline-start 0.2s ease, color 0.2s ease;
  margin-inline-start: 0;
  flex-shrink: 0;
}

.modern-switch.is-on .switch-track {
  background: linear-gradient(135deg, #22c55e, #16a34a);
}

.modern-switch.is-on .switch-thumb {
  color: #16a34a;
  margin-inline-start: auto;
}

.switch-copy {
  display: grid;
  gap: 0.08rem;
  text-align: right;
  min-width: 0;
}

.switch-copy strong {
  font-size: 0.84rem;
}

.switch-copy small {
  font-size: 0.74rem;
  color: var(--text-muted, #64748b);
  line-height: 1.4;
}

.advanced-block {
  border: 1px dashed var(--panel-border, #cbd5e1);
  border-radius: 10px;
  padding: 0.55rem 0.7rem;
  min-width: 0;
  max-width: 100%;
  box-sizing: border-box;
  background: color-mix(in srgb, var(--panel-bg, #fff) 96%, #f8fafc 4%);
}

.advanced-block summary {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  cursor: pointer;
  font-size: 0.84rem;
  font-weight: 700;
  color: var(--text-muted, #64748b);
  list-style: none;
}

.advanced-block summary::-webkit-details-marker {
  display: none;
}

.advanced-body {
  display: grid;
  gap: 0.75rem;
  padding-top: 0.75rem;
  min-width: 0;
}

.add-step-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  width: 100%;
  border: 1px dashed var(--panel-border, #94a3b8);
  border-radius: 10px;
  padding: 0.7rem;
  background: transparent;
  color: #e32652;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.18s ease;
}

.add-step-button:hover {
  background: rgba(227, 38, 82, 0.06);
}

.journey-preview-card {
  position: sticky;
  top: 1rem;
}

.preview-head h2 {
  margin: 0;
  font-size: 1rem;
}

.preview-head p {
  margin: 0.3rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
  line-height: 1.5;
}

.preview-empty {
  display: grid;
  gap: 0.45rem;
  padding: 1rem;
  border: 1px dashed var(--panel-border, #cbd5e1);
  border-radius: 10px;
  color: var(--text-muted, #64748b);
  text-align: center;
}

.preview-customer-card {
  display: grid;
  gap: 0.35rem;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  border: 1px solid rgba(227, 38, 82, 0.2);
  background: transparent;
}

.preview-customer-card strong {
  font-size: 0.95rem;
}

.preview-customer-card p {
  margin: 0;
  color: var(--text-muted, #475569);
  font-size: 0.86rem;
  line-height: 1.55;
}

.preview-live-badge {
  display: inline-flex;
  width: fit-content;
  padding: 0.15rem 0.5rem;
  border-radius: 10px;
  background: #e32652;
  color: #fff;
  font-size: 0.68rem;
  font-weight: 700;
}

.mobile-save-bar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 40;
  display: grid;
  gap: 0.45rem;
  padding: 0.65rem 0.85rem calc(0.65rem + env(safe-area-inset-bottom, 0px));
  background: color-mix(in srgb, var(--panel-bg, #fff) 92%, transparent 8%);
  backdrop-filter: blur(10px);
  border-top: 1px solid var(--panel-border, #d7e0eb);
  box-shadow: 0 -8px 24px rgba(15, 23, 42, 0.08);
}

.mobile-save-bar.has-changes {
  border-top-color: rgba(227, 38, 82, 0.35);
}

.unsaved-hint {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.78rem;
  color: #b45309;
  font-weight: 600;
}

.mobile-save-actions {
  display: grid;
  grid-template-columns: 1fr 1.4fr;
  gap: 0.45rem;
}

.mobile-only {
  display: none;
}

.desktop-only {
  display: flex;
}

.accordion-enter-active,
.accordion-leave-active {
  transition: opacity 0.18s ease;
  overflow: hidden;
  max-width: 100%;
  min-width: 0;
}

.accordion-enter-from,
.accordion-leave-to {
  opacity: 0;
}

@media (max-width: 980px) {
  .journey-grid {
    grid-template-columns: 1fr;
  }

  .journey-preview-card {
    position: static;
  }
}

@media (max-width: 768px) {
  .alert-settings-card {
    padding: 0.9rem;
    border-radius: 13px;
  }

  .alert-settings-header {
    flex-wrap: wrap;
  }

  .alert-count-badge {
    margin-inline-start: 3.6rem;
  }

  .alert-settings-info {
    display: grid;
  }

  .mobile-only {
    display: grid;
  }

  .desktop-only {
    display: none !important;
  }

  .journey-card.is-mobile-hidden,
  .journey-preview-card.is-mobile-hidden {
    display: none;
  }

  .segmented-control {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .segmented-compact {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .segment-btn {
    flex-direction: column;
    gap: 0.2rem;
    padding: 0.55rem 0.35rem;
    font-size: 0.76rem;
    min-height: 58px;
  }

  .segment-btn span {
    line-height: 1.2;
    text-align: center;
  }

  .step-header {
    flex-wrap: wrap;
    overflow: hidden;
  }

  .step-header-actions .icon-button:not(.expand-toggle):not(.danger) {
    display: none;
  }

  .icon-button.expand-toggle {
    display: inline-flex;
  }

  .step-header-actions {
    margin-inline-start: auto;
  }

  .journey-step.is-expanded {
    box-shadow: none;
  }

  .journey-hero h1 {
    font-size: 1.2rem;
  }

  .hero-subtitle {
    font-size: 0.82rem;
  }

  .journey-card,
  .journey-preview-card {
    padding: 0.85rem;
    border-radius: 10px;
  }
}

@media (max-width: 420px) {
  .segmented-control {
    grid-template-columns: 1fr;
  }

  .segmented-compact {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
