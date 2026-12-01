<template>
  <Teleport to="body">
    <Transition name="mm-sheet-fade">
      <div v-if="open && !redirecting" class="mm-sheet-overlay" @click.self="close">
        <div class="mm-sheet mm-sheet--checkout" role="dialog" aria-modal="true">
          <div class="mm-sheet__handle" aria-hidden="true" />

          <header class="mm-sheet__head">
            <button
              type="button"
              class="mm-sheet__back"
              :aria-label="canGoBack || phase === 'otp' ? 'بازگشت' : 'بستن'"
              :disabled="loading || orderLocked || redirecting"
              @click="onHeadBack"
            >
              <ChevronRight size="18" aria-hidden="true" />
            </button>
            <div class="mm-sheet__head-copy mm-checkout-head">
              <h3>{{ currentTitle }}</h3>
              <div
                v-if="showProgress"
                class="mm-checkout-progress"
                role="navigation"
                aria-label="مراحل ثبت سفارش"
              >
                <span
                  v-for="(step, index) in progressSteps"
                  :key="step.id"
                  class="mm-checkout-progress__dot"
                  :class="{
                    'is-active': step.id === phase,
                    'is-done': progressIndex > index,
                  }"
                  :title="step.label"
                />
              </div>
            </div>
          </header>

          <div v-if="phase === 'success'" class="mm-sheet__body mm-success">
            <div class="mm-success__icon">
              <CheckCircle size="24" aria-hidden="true" />
            </div>
            <h4>{{ successTitle }}</h4>
            <p class="mm-success__text">{{ successBody }}</p>
            <button v-if="paymentUrl" type="button" class="mm-cta-btn mm-cta-btn--primary" style="margin-top: 1rem" @click="goPay">
              {{ payLabel }}
            </button>
          </div>

          <template v-else>
            <div class="mm-sheet__body">
              <div v-if="phase === 'cart'">
                <SkeletonCart v-if="loading && !items.length" />
                <EmptyState
                  v-else-if="!items.length"
                  variant="cart"
                  title="سبد خالی است"
                  description="هنوز آیتمی اضافه نکرده‌اید. منو را مرور کنید و اولین انتخابتان را اضافه کنید."
                />
                <div v-else>
                  <div v-for="(row, index) in items" :key="row.item_key || index" class="mm-checkout-item">
                    <div>
                      <p class="mm-checkout-item__title">{{ row.item_name }}</p>
                      <p class="mm-checkout-item__meta">
                        <span v-if="row.variant_text">• {{ row.variant_text }}<br></span>
                        <span v-for="(extra, i) in row.extras || []" :key="i">+ {{ extra.name }}<br></span>
                      </p>
                      <QuantityStepper
                        :model-value="Number(row.quantity)"
                        :min="0"
                        class="mm-checkout-item__qty"
                        @update:model-value="onQty(index, $event)"
                      />
                    </div>
                    <div class="mm-checkout-item__side">
                      <strong class="pelak">{{ formatPrice(Number(row.item_price) * Number(row.quantity)) }}</strong>
                      <button
                        type="button"
                        class="mm-checkout-item__remove"
                        aria-label="حذف"
                        @click="$emit('remove', index)"
                      >
                        <Trash2 size="16" aria-hidden="true" />
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="showTotalsBox" class="mm-total-box">
                <div class="mm-total-row">
                  <span>جمع</span>
                  <span class="pelak">{{ formatPrice(subtotal) }}</span>
                </div>
                <div v-if="deliveryChargeAmount > 0 && isDelivery" class="mm-total-row">
                  <span>هزینه ارسال</span>
                  <span class="pelak">{{ formatPrice(deliveryChargeAmount) }}</span>
                </div>
                <div v-if="loyaltyDiscount > 0" class="mm-total-row">
                  <span>تخفیف باشگاه</span>
                  <span class="pelak">− {{ formatPrice(loyaltyDiscount) }}</span>
                </div>
                <div class="mm-total-row is-grand">
                  <span>مبلغ نهایی</span>
                  <span class="pelak">{{ formatPrice(grandTotal) }}</span>
                </div>
              </div>

              <template v-if="phase === 'details'">
                <p v-if="deliveryMode" class="mm-form-hint">سفارش ارسال به منزل</p>
                <p v-else-if="fromQrTable" class="mm-form-hint">سفارش روی میز — از QR میز وارد شده‌اید</p>

                <div v-if="orderingOptions.length > 1 && !tableLocked && !deliveryMode" class="mm-checkout-choices">
                  <label class="mm-form-label">نوع سفارش</label>
                  <button
                    v-for="opt in orderingOptions"
                    :key="opt.value"
                    type="button"
                    class="mm-option"
                    :class="{ 'is-selected': form.orderingType === opt.value }"
                    @click="form.orderingType = opt.value"
                  >
                    <span class="mm-option__label">{{ opt.label }}</span>
                  </button>
                </div>
                <p v-else-if="orderingOptions.length === 1 && !deliveryMode" class="mm-form-hint">
                  {{ orderingOptions[0].label }}
                </p>

                <DeliveryAddressPicker
                  v-if="isDelivery"
                  v-model="form.address"
                  :lat="form.deliveryLat"
                  :lng="form.deliveryLng"
                  @update:lat="form.deliveryLat = $event"
                  @update:lng="form.deliveryLng = $event"
                />

                <template v-if="form.orderingType === 'on-table'">
                  <label class="mm-form-label">{{ tableLocked ? 'میز شما' : 'انتخاب میز' }}</label>
                  <input
                    v-if="tableLocked"
                    :value="form.table"
                    type="text"
                    class="mm-input is-locked"
                    readonly
                  >
                  <MenuSelect
                    v-else-if="useSeatingPicker"
                    v-model="selectedTableKey"
                    :options="tableSelectOptions"
                    placeholder="میز را انتخاب کنید"
                    @change="onTablePick"
                  />
                  <input
                    v-else
                    v-model="form.table"
                    type="text"
                    class="mm-input"
                    placeholder="مثلاً میز ۳"
                    required
                  >
                  <p v-if="tableLocked" class="mm-form-hint">میز از QR قفل شده و قابل تغییر نیست</p>
                  <p v-else-if="fromQrTable && useSeatingPicker" class="mm-form-hint">میز QR به‌صورت پیش‌فرض انتخاب شده؛ در صورت نیاز عوض کنید</p>
                  <p v-if="seatingError" class="mm-form-hint is-error">{{ seatingError }}</p>
                </template>

                <div v-if="paymentOptions.length > 1" class="mm-checkout-choices">
                  <label class="mm-form-label">روش پرداخت</label>
                  <button
                    v-for="opt in paymentOptions"
                    :key="opt.value"
                    type="button"
                    class="mm-option"
                    :class="{ 'is-selected': form.payVia === opt.value }"
                    @click="form.payVia = opt.value"
                  >
                    <span class="mm-option__label">{{ opt.label }}</span>
                  </button>
                </div>
                <p v-else class="mm-form-hint">{{ paymentOptions[0]?.label }}</p>

                <label class="mm-form-label">پیام (اختیاری)</label>
                <textarea v-model="form.message" class="mm-textarea" rows="2" />
              </template>

              <template v-if="phase === 'who'">
                <label class="mm-form-label">شماره همراه</label>
                <input
                  v-model="form.phoneNumber"
                  type="tel"
                  class="mm-input"
                  style="direction: ltr"
                  inputmode="numeric"
                  autocomplete="tel"
                  pattern="^(?:\+?98|0098|0)?9\d{9}$"
                  :readonly="phoneTrustedOnDevice"
                  required
                >
                <p v-if="phoneTrustedOnDevice" class="mm-phone-trusted">
                  <span>این شماره روی دستگاه شما تایید شده است</span>
                  <button
                    type="button"
                    class="mm-otp-edit-phone"
                    :disabled="loading || orderLocked || redirecting"
                    @click="changeTrustedPhone"
                  >
                    تغییر شماره
                  </button>
                </p>
                <p v-else class="mm-form-hint">برای تایید هویت و باشگاه مشتریان الزامی است</p>
              </template>

              <template v-if="phase === 'profile'">
                <div class="mm-profile-intro">
                  <p class="mm-profile-intro__title">
                    {{ needsBirthFields ? 'به باشگاه مشتریان خوش آمدید' : 'نامتان را تکمیل کنید' }}
                  </p>
                  <p class="mm-profile-intro__copy">
                    {{ needsBirthFields
                      ? 'نام و تاریخ تولد شمسی‌تان را وارد کنید تا هدیه تولد و امتیاز باشگاه برایتان فعال شود.'
                      : 'برای ثبت سفارش فقط نام نمایشی‌تان لازم است.' }}
                  </p>
                </div>

                <label class="mm-form-label" for="mm-profile-name">نام</label>
                <input
                  id="mm-profile-name"
                  v-model="form.name"
                  class="mm-input"
                  required
                  autocomplete="name"
                  placeholder="مثلاً سارا محمدی"
                >

                <template v-if="needsBirthFields">
                  <JalaliBirthDatePicker
                    v-model="birthModel"
                    :disabled="loading || orderLocked || redirecting"
                    @change="onBirthChange"
                  />
                </template>
              </template>

              <div v-if="phase === 'otp'" class="mm-otp-block">
                <p class="mm-otp-block__copy">
                  کد ۶ رقمی ارسال‌شده به
                  <strong dir="ltr">{{ form.phoneNumber }}</strong>
                  را وارد کنید
                </p>
                <button
                  type="button"
                  class="mm-otp-edit-phone"
                  :disabled="loading || orderLocked || redirecting"
                  @click="editPhoneNumber"
                >
                  ویرایش شماره
                </button>
                <input
                  ref="otpInputRef"
                  v-model="otpCode"
                  class="mm-input mm-otp-input"
                  maxlength="6"
                  inputmode="numeric"
                  pattern="[0-9]{6}"
                  autocomplete="one-time-code"
                  enterkeyhint="done"
                  :disabled="loading || orderLocked"
                  @keyup.enter="onPrimary"
                >
                <button
                  type="button"
                  class="mm-cta-btn"
                  style="margin-top: 0.5rem; opacity: 0.85"
                  :disabled="otpCooldown > 0 || loading"
                  @click="sendOtpCode"
                >
                  {{ otpCooldown > 0 ? `ارسال مجدد (${otpCooldown}s)` : 'ارسال مجدد کد' }}
                </button>
              </div>

              <template v-if="phase === 'club'">
                <div class="mm-loyalty-box">
                  <div v-if="walletLoaded" class="mm-loyalty-strip">
                    <div class="mm-loyalty-strip__who">
                      <strong>{{ walletCustomerName || form.name || 'عضو باشگاه' }}</strong>
                      <span v-if="walletTier" class="mm-loyalty-tier">{{ walletTier }}</span>
                    </div>
                    <div class="mm-loyalty-pts" dir="ltr">
                      <strong>{{ formatNumber(walletPoints) }}</strong>
                      <small>امتیاز</small>
                    </div>
                  </div>

                  <div v-if="campaignTitle" class="mm-loyalty-campaign">
                    <strong>{{ campaignTitle }}</strong>
                    <span v-if="campaignDiscount > 0">− {{ formatPrice(campaignDiscount) }}</span>
                  </div>

                  <div v-if="maxRedeemablePoints > 0" class="mm-loyalty-field">
                    <div class="mm-loyalty-field__head">
                      <label class="mm-loyalty-field__label">خرج امتیاز</label>
                      <button
                        v-if="canSuggestMaxPoints"
                        type="button"
                        class="mm-loyalty-max"
                        :disabled="loading"
                        @click="applyMaxPoints"
                      >
                        حداکثر {{ formatNumber(maxRedeemablePoints) }}
                        <template v-if="maxRedeemableMoney > 0"> · {{ formatPrice(maxRedeemableMoney) }}</template>
                      </button>
                    </div>
                    <input
                      v-model.number="form.pointsToRedeem"
                      type="number"
                      min="0"
                      class="mm-input mm-loyalty-input"
                      dir="ltr"
                      :max="walletPoints"
                      @change="refreshLoyaltyPreview"
                    >
                  </div>

                  <div v-if="hasActiveCoupons" class="mm-loyalty-field">
                    <label class="mm-loyalty-field__label">کد تخفیف</label>
                    <input
                      v-model="form.couponCode"
                      class="mm-input mm-loyalty-input"
                      dir="ltr"
                      placeholder="مثلاً NOWROUZ"
                      @change="refreshLoyaltyPreview"
                    >
                  </div>

                  <p v-if="loyaltyHint" class="mm-loyalty-hint">{{ loyaltyHint }}</p>

                  <button
                    type="button"
                    class="mm-loyalty-skip"
                    :disabled="loading || orderLocked || redirecting"
                    @click="submitWithoutLoyalty"
                  >
                    ادامه بدون تخفیف
                  </button>
                </div>
              </template>

              <p v-if="error" class="mm-msg-error">{{ error }}</p>
            </div>

            <footer v-if="phase !== 'success'" class="mm-sheet__foot mm-checkout-foot">
              <button
                type="button"
                class="mm-cta-btn mm-cta-btn--primary mm-checkout-cta"
                :disabled="loading || orderLocked || redirecting || !canProceed"
                @click="onPrimary"
              >
                {{ primaryLabel }}
              </button>
            </footer>
          </template>
        </div>
      </div>
    </Transition>

    <RedirectTransition :show="redirecting" :target="redirectTarget" />
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, toRef, nextTick, onMounted, onUnmounted } from 'vue';
import { ChevronRight, CheckCircle, Trash2 } from '@lucide/vue';
import { useOrderApi } from '../../composables/useOrderApi';
import { readGuestIdentity, saveGuestIdentity } from '../../composables/useGuestIdentity';
import { useScrollLock } from '../../composables/useScrollLock';
import { readMenuBoot } from '../../composables/useMenuBootstrap';
import QuantityStepper from './QuantityStepper.vue';
import EmptyState from './EmptyState.vue';
import SkeletonCart from './SkeletonCart.vue';
import RedirectTransition from './RedirectTransition.vue';
import { useOtpAutofill } from '../../utils/otpAutofill.js';
import { formatJalaliDisplay, jalaaliMonthLength } from '../../utils/jalali';

import DeliveryAddressPicker from './DeliveryAddressPicker.vue';
import MenuSelect from './MenuSelect.vue';
import JalaliBirthDatePicker from './JalaliBirthDatePicker.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  startAtCartOnOpen: { type: Boolean, default: false },
  items: { type: Array, default: () => [] },
  subtotal: { type: Number, default: 0 },
  formatPrice: { type: Function, required: true },
  allowOrder: { type: Boolean, default: true },
  allowOnTable: { type: Boolean, default: false },
  allowTakeaway: { type: Boolean, default: false },
  allowDelivery: { type: Boolean, default: false },
  deliveryCharge: { type: Number, default: 0 },
  allowOnlinePayment: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'update-qty', 'remove', 'success']);

useScrollLock(toRef(props, 'open'));

const menuBoot = readMenuBoot();
const {
  sendOrder,
  sendOtp,
  verifyOtp,
  getOtpCooldownRemaining,
  getOtpCooldownStartedAt,
  restoreOtpCooldown,
  fetchPhoneTrust,
  forgetPhoneTrust,
  fetchWallet,
  previewLoyalty,
} = useOrderApi();

/** @typedef {'cart'|'details'|'who'|'otp'|'profile'|'club'|'success'} CheckoutPhase */

const HISTORY_FLAG = 'mmMenuCheckout';
const DRAFT_VERSION = 1;

const phase = ref(/** @type {CheckoutPhase} */ ('cart'));
const loading = ref(false);
const error = ref('');
const otpCode = ref('');
const otpInputRef = ref(null);
const isOtpPhase = computed(() => phase.value === 'otp');
const phoneVerified = ref(false);
const trustedPhone = ref('');
const paymentUrl = ref('');
const redirecting = ref(false);
const orderLocked = ref(false);
const redirectTarget = ref('payment');
const otpCooldown = ref(0);
let historyArmed = false;
let ignorePopstate = false;
let autoSubmittingOtp = false;
let suppressDraftSave = false;
const loyaltyEnabled = ref(false);
const clubStepAvailable = ref(false);
const hasActiveCoupons = ref(false);
const isLoyaltyMember = ref(false);
const needsBirthFields = ref(true);
const walletLoaded = ref(false);
const walletPoints = ref(0);
const walletTier = ref('');
const walletCustomerName = ref('');
const campaignTitle = ref('');
const campaignDiscount = ref(0);
const loyaltyDiscount = ref(0);
const loyaltyHint = ref('');
const loyaltySettings = ref({
  min_redeem_points: 100,
  redeem_points: 100,
  redeem_amount: 10000,
  max_redeem_percent: 50,
});
const seatingTables = ref([]);
const seatingError = ref('');
const selectedTableKey = ref(menuBoot.lockedTableId ? String(menuBoot.lockedTableId) : '');
let cooldownInterval = null;
const form = ref({
  orderingType: menuBoot.deliveryMode ? 'delivery' : 'on-table',
  payVia: 'pay_on_counter',
  name: '',
  phoneNumber: '',
  birthDay: 0,
  birthMonth: 0,
  birthYear: 0,
  table: menuBoot.lockedTable || '',
  tableId: menuBoot.lockedTableId || null,
  message: '',
  address: '',
  deliveryLat: null,
  deliveryLng: null,
  couponCode: '',
  pointsToRedeem: 0,
  referralCode: '',
});

// QR prefill: with seating control the customer can change table; without it stay locked.
const fromQrTable = computed(() => Boolean(
  menuBoot.tableLocked && (menuBoot.lockedTable || menuBoot.lockedTableId),
));
const tableLocked = computed(() => Boolean(
  fromQrTable.value
  && !menuBoot.allowSeatingControl
  && (form.value.table || form.value.tableId),
));
const useSeatingPicker = computed(() => Boolean(menuBoot.allowSeatingControl && seatingTables.value.length));

const isPrefillTable = (row) => (
  fromQrTable.value
  && menuBoot.lockedTableId
  && String(row?.id) === String(menuBoot.lockedTableId)
);

const successTitle = 'ثبت شد';
const successBody = 'سفارش شما با موفقیت ثبت شد.';
const payLabel = window.LANG_PAY_NOW || 'پرداخت';

const PHASE_META = {
  cart: { label: 'سبد' },
  details: { label: 'جزئیات سفارش' },
  who: { label: 'شماره همراه' },
  otp: { label: 'تایید شماره' },
  profile: { label: 'مشخصات شما' },
  club: { label: 'باشگاه مشتریان' },
  success: { label: 'ثبت شد' },
};

const deliveryMode = computed(() => Boolean(menuBoot.deliveryMode && props.allowDelivery));

const orderingOptions = computed(() => {
  if (deliveryMode.value) {
    return [{ value: 'delivery', label: 'ارسال به منزل' }];
  }
  const list = [];
  if (fromQrTable.value || props.allowOnTable) {
    list.push({ value: 'on-table', label: 'روی میز' });
  }
  if (!tableLocked.value && props.allowTakeaway) {
    list.push({ value: 'takeaway', label: 'بیرون‌بر' });
  }
  if (!tableLocked.value && props.allowDelivery) {
    list.push({ value: 'delivery', label: 'ارسال به منزل' });
  }
  return list;
});

const paymentOptions = computed(() => {
  const list = [];
  if (props.allowOnlinePayment) list.push({ value: 'pay_online', label: 'پرداخت آنلاین' });
  list.push({ value: 'pay_on_counter', label: 'پرداخت در محل' });
  return list;
});

const howStepNeeded = computed(() => {
  if (deliveryMode.value) return false;
  if (orderingOptions.value.length > 1 && !tableLocked.value) return true;
  if (isOnTable.value && !tableLocked.value) return true;
  return false;
});

const isDelivery = computed(() => form.value.orderingType === 'delivery');
const deliveryChargeAmount = computed(() => (
  isDelivery.value && props.subtotal > 0 ? Number(props.deliveryCharge || 0) : 0
));

const detailsStepNeeded = computed(() => (
  isDelivery.value
  || howStepNeeded.value
  || paymentOptions.value.length > 1
));

function normalizePhone(value) {
  let str = String(value || '');
  str = str.replace(/[\u06F0-\u06F9]/g, (c) => String(c.charCodeAt(0) - 0x06f0));
  str = str.replace(/[\u0660-\u0669]/g, (c) => String(c.charCodeAt(0) - 0x0660));
  return str.trim();
}

const phoneTrustedOnDevice = computed(() => {
  const phone = normalizePhone(form.value.phoneNumber);
  const trusted = normalizePhone(trustedPhone.value);
  return Boolean(phoneVerified.value && phone && trusted && phone === trusted);
});

const progressSteps = computed(() => {
  const steps = [];
  if (detailsStepNeeded.value) {
    steps.push({ id: 'details', label: PHASE_META.details.label });
  }
  steps.push({ id: 'who', label: PHASE_META.who.label });
  if (!phoneTrustedOnDevice.value) {
    steps.push({ id: 'otp', label: PHASE_META.otp.label });
  }
  if (!isLoyaltyMember.value || !form.value.name.trim()) {
    steps.push({ id: 'profile', label: PHASE_META.profile.label });
  }
  if (clubStepAvailable.value) {
    steps.push({ id: 'club', label: PHASE_META.club.label });
  }
  return steps;
});

const progressIndex = computed(() => {
  const idx = progressSteps.value.findIndex((s) => s.id === phase.value);
  return idx < 0 ? -1 : idx;
});

const showProgress = computed(() => phase.value !== 'cart' && phase.value !== 'success');
const showTotalsBox = computed(() => (
  props.allowOrder
  && ['details', 'who', 'otp', 'club'].includes(phase.value)
));

const isValidBirthDate = (day, month, year = 0) => {
  const d = Number(day || 0);
  const m = Number(month || 0);
  const y = Number(year || 0);
  if (!y || d < 1 || m < 1 || m > 12) return false;
  return d <= jalaaliMonthLength(y, m);
};

const birthModel = computed({
  get: () => ({
    jy: Number(form.value.birthYear || 0) || 0,
    jm: Number(form.value.birthMonth || 0) || 0,
    jd: Number(form.value.birthDay || 0) || 0,
    birthYear: Number(form.value.birthYear || 0) || 0,
    birthMonth: Number(form.value.birthMonth || 0) || 0,
    birthDay: Number(form.value.birthDay || 0) || 0,
  }),
  set: (val) => {
    form.value.birthYear = Number(val?.jy || val?.birthYear || 0) || 0;
    form.value.birthMonth = Number(val?.jm || val?.birthMonth || 0) || 0;
    form.value.birthDay = Number(val?.jd || val?.birthDay || 0) || 0;
  },
});

const birthSummary = computed(() => {
  if (!isValidBirthDate(form.value.birthDay, form.value.birthMonth, form.value.birthYear)) return '';
  return formatJalaliDisplay(
    Number(form.value.birthYear || 0) || 0,
    Number(form.value.birthMonth || 0) || 0,
    Number(form.value.birthDay || 0) || 0,
  );
});

const onBirthChange = (payload = {}) => {
  form.value.birthYear = Number(payload.jy || payload.birthYear || 0) || 0;
  form.value.birthMonth = Number(payload.jm || payload.birthMonth || 0) || 0;
  form.value.birthDay = Number(payload.jd || payload.birthDay || 0) || 0;
  try {
    const prev = readGuestIdentity(menuBoot.restaurantId);
    saveGuestIdentity({
      name: String(form.value.name || '').trim() || prev.name || '',
      phone: normalizePhone(form.value.phoneNumber) || prev.phone || '',
      birthDay: form.value.birthDay,
      birthMonth: form.value.birthMonth,
      birthYear: form.value.birthYear,
      birthdateJalali: payload.birthdateJalali || prev.birthdateJalali || '',
      birthdateIso: payload.birthdateIso || prev.birthdateIso || '',
    }, menuBoot.restaurantId);
  } catch {
    // ignore storage errors
  }
};

const grandTotal = computed(() => Math.max(
  0,
  Number(props.subtotal || 0) + deliveryChargeAmount.value - Number(loyaltyDiscount.value || 0),
));
const isTransitioning = computed(() => redirecting.value);
const isOnTable = computed(() => form.value.orderingType === 'on-table');
const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(Number(n || 0));

const moneyToPoints = (amount) => {
  const redeemAmount = Number(loyaltySettings.value.redeem_amount || 0);
  const redeemPoints = Number(loyaltySettings.value.redeem_points || 0);
  if (amount <= 0 || redeemAmount <= 0 || redeemPoints <= 0) return 0;
  return Math.floor((amount / redeemAmount) * redeemPoints);
};

const pointsToMoney = (points) => {
  const redeemAmount = Number(loyaltySettings.value.redeem_amount || 0);
  const redeemPoints = Number(loyaltySettings.value.redeem_points || 0);
  if (points <= 0 || redeemAmount <= 0 || redeemPoints <= 0) return 0;
  return Math.floor((points / redeemPoints) * redeemAmount);
};

const maxRedeemablePoints = computed(() => {
  const balance = Number(walletPoints.value || 0);
  if (balance <= 0) return 0;
  const minPts = Number(loyaltySettings.value.min_redeem_points || 0);
  if (balance < minPts) return 0;
  const maxMoney = Math.floor(Number(props.subtotal || 0) * Number(loyaltySettings.value.max_redeem_percent || 0) / 100);
  const maxPts = moneyToPoints(maxMoney);
  return Math.max(0, Math.min(balance, maxPts));
});

const maxRedeemableMoney = computed(() => pointsToMoney(maxRedeemablePoints.value));
const canSuggestMaxPoints = computed(() => maxRedeemablePoints.value > 0);

const shouldShowClub = () => (
  loyaltyEnabled.value && (
    maxRedeemablePoints.value > 0
    || campaignDiscount.value > 0
    || hasActiveCoupons.value
  )
);

const seatingOptionLabel = (row) => {
  const base = row.label || row.code || String(row.id);
  if (row.selectable || isPrefillTable(row)) return base;
  if (row.tracks_occupancy === false) return base;
  return `${base} — اشغال`;
};

const loadSeatingTables = async () => {
  seatingError.value = '';
  if (!menuBoot.allowSeatingControl || !menuBoot.routes?.seatingTables) {
    seatingTables.value = [];
    return;
  }
  try {
    const response = await fetch(menuBoot.routes.seatingTables, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    const data = await response.json();
    if (!data?.success || !data.enabled) {
      seatingTables.value = [];
      return;
    }
    seatingTables.value = Array.isArray(data.tables) ? data.tables : [];
    if (form.value.tableId) {
      selectedTableKey.value = String(form.value.tableId);
      const current = seatingTables.value.find((row) => String(row.id) === String(form.value.tableId));
      if (current) {
        form.value.table = current.label || current.code;
        // Keep QR prefill even if marked occupied; only clear free-hand picks.
        if (!current.selectable && !fromQrTable.value && !isPrefillTable(current)) {
          seatingError.value = 'این میز الان اشغال است. میز دیگری انتخاب کنید.';
          selectedTableKey.value = '';
          form.value.tableId = null;
          form.value.table = '';
        }
      }
    } else if (menuBoot.lockedTableId) {
      selectedTableKey.value = String(menuBoot.lockedTableId);
      form.value.tableId = menuBoot.lockedTableId;
      const current = seatingTables.value.find((row) => String(row.id) === String(menuBoot.lockedTableId));
      if (current) {
        form.value.table = current.label || current.code;
      } else if (menuBoot.lockedTable) {
        form.value.table = menuBoot.lockedTable;
      }
    }
  } catch {
    seatingTables.value = [];
  }
};

const tableSelectOptions = computed(() => seatingTables.value.map((row) => ({
  value: String(row.id),
  label: seatingOptionLabel(row),
  disabled: !row.selectable && !isPrefillTable(row),
})));

const onTablePick = () => {
  seatingError.value = '';
  const row = seatingTables.value.find((item) => String(item.id) === String(selectedTableKey.value));
  if (!row) {
    form.value.tableId = null;
    form.value.table = '';
    return;
  }
  if (!row.selectable && !isPrefillTable(row)) {
    seatingError.value = 'این میز الان اشغال است و قابل انتخاب نیست.';
    selectedTableKey.value = form.value.tableId ? String(form.value.tableId) : '';
    return;
  }
  form.value.tableId = row.id;
  form.value.table = row.label || row.code;
};

const cartItemsForPreview = () => props.items.map((row) => ({
  id: row.item_id || row.id,
  price: Number(row.item_price || row.price || 0),
  quantity: Number(row.quantity || 1),
}));

const refreshLoyaltyPreview = async () => {
  const phone = normalizePhone(form.value.phoneNumber);
  if (!phone || !isValidPhone(phone)) {
    loyaltyDiscount.value = 0;
    loyaltyHint.value = '';
    return;
  }

  try {
    const res = await previewLoyalty({
      phoneNumber: phone,
      subtotal: props.subtotal,
      couponCode: form.value.couponCode,
      pointsToRedeem: form.value.pointsToRedeem || 0,
      referralCode: form.value.referralCode,
      cartItems: cartItemsForPreview(),
    });

    if (!res.success) {
      loyaltyHint.value = res.message || 'کد تخفیف قابل اعمال نیست';
      loyaltyDiscount.value = 0;
      return;
    }

    const preview = res.preview || {};
    loyaltyDiscount.value = Number(preview.total_discount || 0);
    campaignTitle.value = preview.campaign_title || '';
    campaignDiscount.value = Number(preview.campaign_discount || 0);
    const parts = [];
    if (preview.campaign_title) parts.push(`کمپین: ${preview.campaign_title}`);
    if (preview.coupon_code) parts.push(`کد ${preview.coupon_code}`);
    if (preview.points_to_redeem) parts.push(`${formatNumber(preview.points_to_redeem)} امتیاز`);
    loyaltyHint.value = parts.length ? parts.join(' | ') : '';
    if (typeof preview.points_balance === 'number') {
      walletPoints.value = preview.points_balance;
      walletLoaded.value = true;
    }
  } catch {
    loyaltyHint.value = '';
  }
};

const loadWalletAndPreview = async ({ manageLoading = true } = {}) => {
  const phone = normalizePhone(form.value.phoneNumber);
  if (!phone || !isValidPhone(phone)) {
    error.value = 'برای مشاهده کیف امتیاز، شماره موبایل معتبر وارد کنید';
    return;
  }

  if (manageLoading) loading.value = true;
  error.value = '';
  try {
    const wallet = await fetchWallet(phone, form.value.orderingType);
    if (wallet.require_otp) {
      phoneVerified.value = false;
      loyaltyHint.value = 'پس از تایید OTP کیف امتیاز نمایش داده می‌شود';
      loyaltyEnabled.value = false;
      clubStepAvailable.value = false;
      isLoyaltyMember.value = false;
      needsBirthFields.value = true;
      return;
    }
    loyaltyEnabled.value = wallet.enabled === true;
    hasActiveCoupons.value = Boolean(wallet.has_active_coupons);
    isLoyaltyMember.value = wallet.is_member === true;
    if (wallet.settings) {
      loyaltySettings.value = {
        min_redeem_points: Number(wallet.settings.min_redeem_points ?? 100),
        redeem_points: Number(wallet.settings.redeem_points ?? 100),
        redeem_amount: Number(wallet.settings.redeem_amount ?? 10000),
        max_redeem_percent: Number(wallet.settings.max_redeem_percent ?? 50),
      };
    }
    if (wallet.success) {
      walletLoaded.value = true;
      walletPoints.value = Number(wallet.customer?.points_balance || 0);
      walletTier.value = wallet.customer?.tier?.name || '';
      walletCustomerName.value = wallet.customer?.name || '';
      if (walletCustomerName.value) {
        form.value.name = walletCustomerName.value;
      }
    }
    needsBirthFields.value = !isLoyaltyMember.value;
    await refreshLoyaltyPreview();
    clubStepAvailable.value = shouldShowClub();
  } catch {
    error.value = 'خطا در دریافت کیف امتیاز';
    clubStepAvailable.value = false;
  } finally {
    if (manageLoading) loading.value = false;
  }
};

const applyMaxPoints = async () => {
  form.value.pointsToRedeem = maxRedeemablePoints.value;
  await refreshLoyaltyPreview();
};

const IRAN_MOBILE_PATTERN = /^(?:\+?98|0098|0)?9\d{9}$/;

const isValidPhone = (value) => IRAN_MOBILE_PATTERN.test(normalizePhone(value));

const currentTitle = computed(() => {
  if (phase.value === 'success') return successTitle;
  if (phase.value === 'cart') return 'سفارش من';
  return PHASE_META[phase.value]?.label || 'سفارش من';
});

const resolveRedirectUrl = (url) => {
  if (!url || typeof url !== 'string') return '';
  const trimmed = url.trim();
  if (!trimmed) return '';

  const pathOf = (value) => {
    if (!value) return '';
    try {
      return new URL(String(value), window.location.origin).pathname.replace(/\/+$/g, '');
    } catch {
      return '';
    }
  };

  const sitePath = pathOf(window.siteurl);
  const appPath = pathOf(window.APP_BASE_URL);

  const withSiteBase = (pathname, search = '', hash = '') => {
    if (!pathname) return '';
    if (sitePath && sitePath !== '/') {
      if (pathname === sitePath || pathname.startsWith(`${sitePath}/`)) {
        return `${pathname}${search}${hash}`;
      }
      if (appPath && appPath !== '/' && (pathname === appPath || pathname.startsWith(`${appPath}/`))) {
        const rest = pathname.slice(appPath.length) || '/';
        return `${sitePath}${rest}${search}${hash}`;
      }
      return `${sitePath}${pathname.startsWith('/') ? pathname : `/${pathname}`}${search}${hash}`;
    }
    return `${pathname}${search}${hash}`;
  };

  try {
    if (/^https?:\/\//i.test(trimmed)) {
      const parsed = new URL(trimmed);
      return withSiteBase(parsed.pathname, parsed.search, parsed.hash);
    }

    if (trimmed.startsWith('/')) {
      const parsed = new URL(trimmed, window.location.origin);
      return withSiteBase(parsed.pathname, parsed.search, parsed.hash);
    }

    const base = String(window.siteurl || window.APP_BASE_URL || window.location.href).replace(/\/+$/g, '');
    const parsed = new URL(trimmed, `${base}/`);
    return withSiteBase(parsed.pathname, parsed.search, parsed.hash);
  } catch {
    return trimmed;
  }
};

const beginRedirect = (url, target = 'payment', { immediate = false } = {}) => {
  const nextUrl = resolveRedirectUrl(url);
  if (!nextUrl) return false;
  paymentUrl.value = nextUrl;
  redirectTarget.value = target;
  redirecting.value = true;
  orderLocked.value = true;
  if (immediate) {
    window.location.assign(nextUrl);
    return true;
  }
  window.setTimeout(() => {
    window.location.assign(nextUrl);
  }, 1800);
  return true;
};

const howCanProceed = computed(() => {
  if (!props.items.length) return false;
  if (!form.value.orderingType) return false;
  if (!form.value.payVia) return false;
  if (isDelivery.value) {
    return Boolean(String(form.value.address || '').trim());
  }
  if (!isOnTable.value) return true;
  if (useSeatingPicker.value) {
    return Boolean(form.value.tableId && form.value.table);
  }
  return Boolean(String(form.value.table || '').trim());
});

const canProceed = computed(() => {
  if (phase.value === 'cart') return props.items.length > 0;
  if (phase.value === 'details') return howCanProceed.value;
  if (phase.value === 'who') {
    return Boolean(form.value.phoneNumber.trim())
      && isValidPhone(form.value.phoneNumber)
      && props.items.length > 0;
  }
  if (phase.value === 'otp') return otpCode.value.length === 6;
  if (phase.value === 'profile') {
    if (!form.value.name.trim() || !props.items.length) return false;
    if (!needsBirthFields.value) return true;
    return isValidBirthDate(form.value.birthDay, form.value.birthMonth, form.value.birthYear);
  }
  if (phase.value === 'club') return props.items.length > 0 && Boolean(form.value.payVia);
  return true;
});

const canGoBack = computed(() => (
  phase.value !== 'cart'
  && phase.value !== 'success'
  && phase.value !== 'otp'
  && !orderLocked.value
));

const hydrateGuestIdentity = () => {
  try {
    const guest = readGuestIdentity(menuBoot.restaurantId);
    if (!String(form.value.name || '').trim() && guest.name) {
      form.value.name = guest.name;
    }
    if (!String(form.value.phoneNumber || '').trim() && guest.phone) {
      form.value.phoneNumber = guest.phone;
    }
    if (!Number(form.value.birthDay || 0) && guest.birthDay) {
      form.value.birthDay = Number(guest.birthDay) || 0;
    }
    if (!Number(form.value.birthMonth || 0) && guest.birthMonth) {
      form.value.birthMonth = Number(guest.birthMonth) || 0;
    }
    if (!Number(form.value.birthYear || 0) && guest.birthYear) {
      form.value.birthYear = Number(guest.birthYear) || 0;
    }
  } catch {
    // ignore storage errors
  }
};

const persistGuestIdentity = () => {
  try {
    const name = String(form.value.name || '').trim();
    const phone = normalizePhone(form.value.phoneNumber);
    const birthDay = Number(form.value.birthDay || 0) || 0;
    const birthMonth = Number(form.value.birthMonth || 0) || 0;
    const birthYear = Number(form.value.birthYear || 0) || 0;
    if (!name && !phone && !birthDay && !birthMonth) return;
    const prev = readGuestIdentity(menuBoot.restaurantId);
    saveGuestIdentity({
      name: name || prev.name || '',
      phone: phone || prev.phone || '',
      birthDay: birthDay || prev.birthDay || 0,
      birthMonth: birthMonth || prev.birthMonth || 0,
      birthYear: birthYear || prev.birthYear || 0,
      birthdateJalali: prev.birthdateJalali || '',
      birthdateIso: prev.birthdateIso || '',
      jy: birthYear || prev.birthYear || 0,
      jm: birthMonth || prev.birthMonth || 0,
      jd: birthDay || prev.birthDay || 0,
    }, menuBoot.restaurantId);
  } catch {
    // ignore
  }
};

const draftStorageKey = () => {
  const id = menuBoot.restaurantId || menuBoot.postId || 'menu';
  return `mm-checkout-draft:${id}`;
};

const clearCheckoutDraft = () => {
  try {
    sessionStorage.removeItem(draftStorageKey());
  } catch {
    // ignore storage errors
  }
};

const saveCheckoutDraft = () => {
  if (suppressDraftSave || orderLocked.value || phase.value === 'success' || redirecting.value) {
    return;
  }
  if (!props.open && phase.value === 'cart') {
    return;
  }
  try {
    const phone = normalizePhone(form.value.phoneNumber);
    const payload = {
      v: DRAFT_VERSION,
      phase: phase.value,
      phoneVerified: phoneVerified.value,
      otpCode: phase.value === 'otp' ? otpCode.value : '',
      form: {
        orderingType: form.value.orderingType,
        payVia: form.value.payVia,
        name: form.value.name,
        phoneNumber: form.value.phoneNumber,
        birthDay: form.value.birthDay,
        birthMonth: form.value.birthMonth,
        birthYear: form.value.birthYear,
        table: form.value.table,
        tableId: form.value.tableId,
        message: form.value.message,
        address: form.value.address,
        deliveryLat: form.value.deliveryLat,
        deliveryLng: form.value.deliveryLng,
        couponCode: form.value.couponCode,
        pointsToRedeem: form.value.pointsToRedeem,
        referralCode: form.value.referralCode,
      },
      selectedTableKey: selectedTableKey.value,
      clubStepAvailable: clubStepAvailable.value,
      hasActiveCoupons: hasActiveCoupons.value,
      isLoyaltyMember: isLoyaltyMember.value,
      needsBirthFields: needsBirthFields.value,
      loyaltyEnabled: loyaltyEnabled.value,
      otpCooldownStartedAt: phone ? getOtpCooldownStartedAt(phone) : 0,
      savedAt: Date.now(),
    };
    sessionStorage.setItem(draftStorageKey(), JSON.stringify(payload));
  } catch {
    // ignore storage errors
  }
};

const restoreCheckoutDraft = () => {
  try {
    const raw = sessionStorage.getItem(draftStorageKey());
    if (!raw) return false;
    const data = JSON.parse(raw);
    if (!data || data.v !== DRAFT_VERSION) return false;
    if (Date.now() - Number(data.savedAt || 0) > 1000 * 60 * 45) {
      clearCheckoutDraft();
      return false;
    }
    const restoredPhase = data.phase;
    if (!restoredPhase || restoredPhase === 'success' || restoredPhase === 'cart') {
      return false;
    }

    if (data.form && typeof data.form === 'object') {
      Object.assign(form.value, data.form);
    }
    if (data.selectedTableKey) {
      selectedTableKey.value = String(data.selectedTableKey);
    }
    phoneVerified.value = Boolean(data.phoneVerified);
    clubStepAvailable.value = Boolean(data.clubStepAvailable);
    hasActiveCoupons.value = Boolean(data.hasActiveCoupons);
    isLoyaltyMember.value = Boolean(data.isLoyaltyMember);
    needsBirthFields.value = data.needsBirthFields !== false;
    loyaltyEnabled.value = Boolean(data.loyaltyEnabled);
    otpCode.value = restoredPhase === 'otp' ? String(data.otpCode || '') : '';

    const phone = normalizePhone(form.value.phoneNumber);
    if (phone && data.otpCooldownStartedAt) {
      restoreOtpCooldown(phone, data.otpCooldownStartedAt);
      const remaining = getOtpCooldownRemaining(phone);
      if (remaining > 0) {
        otpCooldown.value = remaining;
        startCooldownTimer();
      }
    }

    // If phone was already verified, never restore onto OTP again.
    if (phoneVerified.value && restoredPhase === 'otp') {
      phase.value = needsProfileStep() ? 'profile' : (clubStepAvailable.value ? 'club' : 'who');
    } else {
      phase.value = restoredPhase;
    }
    return true;
  } catch {
    return false;
  }
};

const resetCheckoutUi = () => {
  phase.value = 'cart';
  error.value = '';
  otpCode.value = '';
  phoneVerified.value = false;
  trustedPhone.value = '';
  paymentUrl.value = '';
  redirecting.value = false;
  orderLocked.value = false;
  redirectTarget.value = 'payment';
  walletLoaded.value = false;
  walletPoints.value = 0;
  walletTier.value = '';
  walletCustomerName.value = '';
  campaignTitle.value = '';
  campaignDiscount.value = 0;
  loyaltyDiscount.value = 0;
  loyaltyHint.value = '';
  loyaltyEnabled.value = false;
  clubStepAvailable.value = false;
  hasActiveCoupons.value = false;
  isLoyaltyMember.value = false;
  needsBirthFields.value = true;
  seatingError.value = '';
  form.value.name = '';
  form.value.birthDay = 0;
  form.value.birthMonth = 0;
  form.value.birthYear = 0;
  form.value.couponCode = '';
  form.value.pointsToRedeem = 0;
  form.value.referralCode = '';
  form.value.message = '';
  form.value.phoneNumber = '';
  if (menuBoot.lockedTable) form.value.table = menuBoot.lockedTable;
  if (menuBoot.lockedTableId) {
    form.value.tableId = menuBoot.lockedTableId;
    selectedTableKey.value = String(menuBoot.lockedTableId);
  }
  if (fromQrTable.value) {
    form.value.orderingType = 'on-table';
  } else if (orderingOptions.value.length) {
    form.value.orderingType = orderingOptions.value[0].value;
  }
  if (paymentOptions.value.length) form.value.payVia = paymentOptions.value[0].value;
};

const armCheckoutHistory = () => {
  if (historyArmed || typeof window === 'undefined') return;
  history.pushState({ [HISTORY_FLAG]: true }, '');
  historyArmed = true;
};

const disarmCheckoutHistory = () => {
  if (!historyArmed || typeof window === 'undefined') return;
  historyArmed = false;
  ignorePopstate = true;
  history.back();
  window.setTimeout(() => {
    ignorePopstate = false;
  }, 0);
};

const focusOtpInput = async () => {
  await nextTick();
  const el = otpInputRef.value;
  if (el && typeof el.focus === 'function') {
    el.focus();
    if (typeof el.select === 'function' && otpCode.value) {
      el.select();
    }
  }
};

useOtpAutofill(isOtpPhase, (code) => {
  otpCode.value = code;
});

const editPhoneNumber = () => {
  if (loading.value || orderLocked.value) return;
  phoneVerified.value = false;
  otpCode.value = '';
  error.value = '';
  goToPhase('who', { skipHistory: true });
};

const applyPhoneTrust = async () => {
  try {
    const trust = await fetchPhoneTrust();
    if (!trust?.success || !trust.verified || !trust.phone) {
      phoneVerified.value = false;
      trustedPhone.value = '';
      return false;
    }

    const phone = normalizePhone(trust.phone);
    trustedPhone.value = phone;

    const current = normalizePhone(form.value.phoneNumber);
    if (!current || current === phone) {
      form.value.phoneNumber = phone;
      phoneVerified.value = true;
    } else {
      // Draft has a different number — keep it and require OTP again.
      phoneVerified.value = false;
      return false;
    }

    if (phase.value === 'otp') {
      goToPhase('who', { skipHistory: true });
    }
    saveCheckoutDraft();
    return true;
  } catch {
    return false;
  }
};

const changeTrustedPhone = async () => {
  if (loading.value || orderLocked.value || redirecting.value) return;
  loading.value = true;
  error.value = '';
  try {
    await forgetPhoneTrust();
  } catch {
    // Still clear local trust so the guest can re-verify.
  } finally {
    trustedPhone.value = '';
    phoneVerified.value = false;
    otpCode.value = '';
    form.value.phoneNumber = '';
    loading.value = false;
    goToPhase('who', { skipHistory: true });
    saveCheckoutDraft();
  }
};

const orderSubmitLabel = () => (
  form.value.payVia === 'pay_online'
    ? (window.LANG_PAY_NOW || 'ثبت سفارش و پرداخت')
    : (window.LANG_SEND_ORDER || 'ثبت سفارش و ادامه')
);

const primaryLabel = computed(() => {
  if (loading.value) return 'لطفاً صبر کنید…';
  if (phase.value === 'cart' || phase.value === 'details' || phase.value === 'who') {
    return 'ادامه';
  }
  if (phase.value === 'otp') return 'تایید کد';
  if (phase.value === 'profile') {
    return clubStepAvailable.value ? 'ادامه' : orderSubmitLabel();
  }
  if (phase.value === 'club') {
    return orderSubmitLabel();
  }
  return 'ادامه';
});

const needsProfileStep = () => (
  !isLoyaltyMember.value || !String(form.value.name || '').trim()
);

const advanceAfterIdentity = async () => {
  if (needsProfileStep()) {
    goToPhase('profile');
    return;
  }
  if (clubStepAvailable.value) {
    goToPhase('club');
    return;
  }
  await submitOrder();
};

const advanceFromProfile = async () => {
  if (clubStepAvailable.value) {
    goToPhase('club');
    return;
  }
  await submitOrder();
};

const goToPhase = (next, { skipHistory = false } = {}) => {
  const prev = phase.value;
  phase.value = next;
  error.value = '';
  if (
    !skipHistory
    && props.open
    && next !== 'cart'
    && next !== 'success'
    && next !== prev
  ) {
    armCheckoutHistory();
  }
  if (next === 'otp') {
    void focusOtpInput();
  }
  saveCheckoutDraft();
};

const advanceFromCart = async () => {
  if (!props.allowOrder) return;
  await loadSeatingTables();
  if (detailsStepNeeded.value) {
    goToPhase('details');
    return;
  }
  goToPhase('who');
};

const onBack = () => {
  if (loading.value || orderLocked.value) return;
  error.value = '';
  if (phase.value === 'details') {
    goToPhase('cart', { skipHistory: true });
    return;
  }
  if (phase.value === 'who') {
    goToPhase(detailsStepNeeded.value ? 'details' : 'cart', { skipHistory: true });
    return;
  }
  if (phase.value === 'otp') {
    editPhoneNumber();
    return;
  }
  if (phase.value === 'profile') {
    // Skip OTP when phone is already verified — avoid accidental re-entry.
    goToPhase(phoneVerified.value ? 'who' : 'otp', { skipHistory: true });
    return;
  }
  if (phase.value === 'club') {
    if (needsProfileStep()) {
      goToPhase('profile', { skipHistory: true });
      return;
    }
    goToPhase(phoneVerified.value ? 'who' : 'otp', { skipHistory: true });
  }
};

const onHeadBack = () => {
  if (loading.value || orderLocked.value || redirecting.value) return;
  if (phase.value === 'cart' || phase.value === 'success') {
    close();
    return;
  }
  onBack();
};

const handleCheckoutPopState = () => {
  if (ignorePopstate || !props.open) {
    if (!props.open) historyArmed = false;
    return;
  }

  // Re-arm so another hardware back can step again while sheet stays open.
  historyArmed = false;
  if (phase.value === 'cart' || phase.value === 'success') {
    emit('close');
    return;
  }

  onBack();
  if (props.open) {
    armCheckoutHistory();
  }
};

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) {
      if (cooldownInterval) clearInterval(cooldownInterval);
      saveCheckoutDraft();
      disarmCheckoutHistory();
      return;
    }

    suppressDraftSave = true;
    const restored = !props.startAtCartOnOpen && restoreCheckoutDraft();
    if (!restored) {
      resetCheckoutUi();
    } else {
      error.value = '';
      paymentUrl.value = '';
      redirecting.value = false;
      orderLocked.value = false;
    }
    suppressDraftSave = false;

    armCheckoutHistory();
    void loadSeatingTables();
    hydrateGuestIdentity();
    void applyPhoneTrust();
    if (phase.value === 'otp') {
      void focusOtpInput();
    }
    saveCheckoutDraft();
  },
);

watch(phase, (next) => {
  if (next === 'details') {
    void loadSeatingTables();
  }
  if (next === 'otp') {
    void focusOtpInput();
  }
  saveCheckoutDraft();
});

watch(orderingOptions, (opts) => {
  if (opts.length && !opts.find((row) => row.value === form.value.orderingType)) {
    form.value.orderingType = opts[0].value;
  }
});

watch(
  () => [
    form.value.phoneNumber,
    form.value.orderingType,
    form.value.payVia,
    form.value.name,
    form.value.address,
    form.value.table,
    form.value.tableId,
  ],
  () => {
    if (props.open) {
      saveCheckoutDraft();
      persistGuestIdentity();
    }
  },
);

const close = () => {
  if (isTransitioning.value) return;
  saveCheckoutDraft();
  disarmCheckoutHistory();
  emit('close');
};

onMounted(() => {
  window.addEventListener('popstate', handleCheckoutPopState);
});

onUnmounted(() => {
  window.removeEventListener('popstate', handleCheckoutPopState);
  if (cooldownInterval) clearInterval(cooldownInterval);
});

const onQty = (index, quantity) => emit('update-qty', { index, quantity });

const sendOtpCode = async () => {
  error.value = '';
  loading.value = true;

  const remaining = getOtpCooldownRemaining(normalizePhone(form.value.phoneNumber));
  if (remaining > 0) {
    error.value = `لطفاً ${remaining} ثانیه صبر کنید و دوباره تلاش کنید`;
    otpCooldown.value = remaining;
    startCooldownTimer();
    loading.value = false;
    return;
  }

  try {
    const res = await sendOtp(normalizePhone(form.value.phoneNumber));
    if (!res.success) {
      error.value = res.message || 'ارسال پیامک ناموفق بود. دوباره تلاش کنید';
      if (res.cooldown) {
        otpCooldown.value = res.cooldown;
        startCooldownTimer();
      }
    } else {
      otpCooldown.value = 60;
      startCooldownTimer();
      saveCheckoutDraft();
    }
  } catch {
    error.value = 'ارسال پیامک ناموفق بود. اتصال اینترنت را بررسی کنید';
  } finally {
    loading.value = false;
  }
};

const startCooldownTimer = () => {
  if (cooldownInterval) clearInterval(cooldownInterval);
  cooldownInterval = setInterval(() => {
    otpCooldown.value--;
    if (otpCooldown.value <= 0) {
      clearInterval(cooldownInterval);
      cooldownInterval = null;
    }
  }, 1000);
};

const submitOrder = async () => {
  if (orderLocked.value || redirecting.value) return;
  loading.value = true;
  error.value = '';
  try {
    const phoneRaw = form.value.phoneNumber.trim();
    const payload = {
      items: JSON.stringify(props.items),
      name: form.value.name.trim(),
      orderingType: form.value.orderingType,
      table: form.value.table,
      tableId: form.value.tableId || null,
      phoneNumber: normalizePhone(phoneRaw),
      address: isDelivery.value ? String(form.value.address || '').trim() : '',
      deliveryLat: isDelivery.value ? form.value.deliveryLat : null,
      deliveryLng: isDelivery.value ? form.value.deliveryLng : null,
      message: form.value.message,
      payVia: form.value.payVia,
      couponCode: form.value.couponCode || '',
      pointsToRedeem: Number(form.value.pointsToRedeem || 0),
      referralCode: form.value.referralCode || '',
      birthDay: Number(form.value.birthDay || 0) || null,
      birthMonth: Number(form.value.birthMonth || 0) || null,
      birthYear: Number(form.value.birthYear || 0) || null,
    };

    const res = await sendOrder(payload);
    if (!res.success) {
      if (res.require_otp) {
        phoneVerified.value = false;
        goToPhase('otp');
        error.value = 'برای ثبت سفارش باید دوباره شماره را تایید کنید';
        await sendOtpCode();
        return;
      }
      error.value = res.message || 'خطا در ثبت سفارش';
      return;
    }

    clearCheckoutDraft();

    const redirectUrl = [
      res.redirect_url,
      res.invoice_url,
      typeof res.message === 'string' && /order\/status\//i.test(res.message) ? res.message : '',
      typeof res.message === 'string' && /^https?:\/\//i.test(res.message) ? res.message : '',
    ].find((value) => typeof value === 'string' && value.trim()) || '';

    const isFreeCheckout = res.pay_via === 'free' || res.free_checkout === true;
    const goesToGateway = form.value.payVia === 'pay_online' && !isFreeCheckout;

    if (redirectUrl) {
      beginRedirect(redirectUrl, goesToGateway ? 'payment' : 'invoice', {
        immediate: isFreeCheckout || !goesToGateway,
      });
      emit('success', res);
      return;
    }

    orderLocked.value = true;
    emit('success', res);
    phase.value = 'success';
    clearCheckoutDraft();
  } catch {
    error.value = 'خطا در ارتباط با سرور';
  } finally {
    loading.value = false;
  }
};

const submitWithoutLoyalty = async () => {
  form.value.couponCode = '';
  form.value.pointsToRedeem = 0;
  form.value.referralCode = '';
  loyaltyDiscount.value = 0;
  loyaltyHint.value = '';
  await submitOrder();
};

const onPrimary = async () => {
  error.value = '';
  if (phase.value === 'cart') {
    await advanceFromCart();
    return;
  }
  if (phase.value === 'details') {
    goToPhase('who');
    return;
  }
  if (phase.value === 'who') {
    const phone = normalizePhone(form.value.phoneNumber);
    if (!phone) {
      error.value = 'شماره همراه الزامی است';
      return;
    }

    if (phoneTrustedOnDevice.value) {
      loading.value = true;
      try {
        await loadWalletAndPreview({ manageLoading: false });
        await advanceAfterIdentity();
      } catch {
        error.value = 'خطا در دریافت اطلاعات باشگاه';
      } finally {
        loading.value = false;
      }
      return;
    }

    loading.value = true;
    phoneVerified.value = false;
    try {
      const otpRes = await sendOtp(phone);
      if (!otpRes.success) {
        error.value = otpRes.message || 'ارسال پیامک ناموفق بود. دوباره تلاش کنید';
        if (otpRes.cooldown) {
          otpCooldown.value = otpRes.cooldown;
          startCooldownTimer();
        }
        return;
      }
      goToPhase('otp');
      otpCooldown.value = 60;
      startCooldownTimer();
      void focusOtpInput();
    } catch {
      error.value = 'ارسال پیامک ناموفق بود. اتصال اینترنت را بررسی کنید';
    } finally {
      loading.value = false;
    }
    return;
  }
  if (phase.value === 'otp') {
    loading.value = true;
    try {
      const verifyRes = await verifyOtp(normalizePhone(form.value.phoneNumber), otpCode.value);
      if (!verifyRes.success) {
        const msg = verifyRes.message || '';
        if (/منقضی|expired|اعتبار/i.test(msg)) {
          error.value = 'کد منقضی شده است. ارسال مجدد را بزنید';
        } else if (/نامعتبر|invalid|غلط/i.test(msg)) {
          error.value = 'کد واردشده نادرست است';
        } else {
          error.value = msg || 'کد واردشده نادرست است';
        }
        otpCode.value = '';
        void focusOtpInput();
        return;
      }
      const verifiedPhone = normalizePhone(verifyRes.phone || form.value.phoneNumber);
      form.value.phoneNumber = verifiedPhone;
      trustedPhone.value = verifiedPhone;
      phoneVerified.value = true;
      otpCode.value = '';
      saveCheckoutDraft();
      await loadWalletAndPreview({ manageLoading: false });
    } catch {
      error.value = 'تایید کد ناموفق بود. دوباره تلاش کنید';
      return;
    } finally {
      loading.value = false;
    }
    await advanceAfterIdentity();
    return;
  }
  if (phase.value === 'profile') {
    await advanceFromProfile();
    return;
  }
  if (phase.value === 'club') {
    await refreshLoyaltyPreview();
    await submitOrder();
  }
};

watch(
  () => form.value.phoneNumber,
  (value) => {
    const phone = normalizePhone(value);
    const trusted = normalizePhone(trustedPhone.value);
    if (!trusted) return;
    if (phone && phone === trusted) {
      phoneVerified.value = true;
      return;
    }
    if (phone !== trusted) {
      phoneVerified.value = false;
    }
  },
);

watch(otpCode, (value) => {
  const digits = String(value || '').replace(/\D/g, '').slice(0, 6);
  if (digits !== value) {
    otpCode.value = digits;
    return;
  }
  if (
    phase.value === 'otp'
    && digits.length === 6
    && !loading.value
    && !orderLocked.value
    && !autoSubmittingOtp
  ) {
    autoSubmittingOtp = true;
    void onPrimary().finally(() => {
      autoSubmittingOtp = false;
    });
  }
});

const goPay = () => {
  if (paymentUrl.value) beginRedirect(paymentUrl.value, 'payment', { immediate: true });
};
</script>

<style scoped>
.mm-checkout-head {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  min-width: 0;
  flex: 1;
}
.mm-checkout-progress {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}
.mm-checkout-progress__dot {
  width: 0.45rem;
  height: 0.45rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--mm-text) 18%, transparent);
  transition: background 0.2s ease, transform 0.2s ease, width 0.2s ease;
}
.mm-checkout-progress__dot.is-done {
  background: color-mix(in srgb, var(--mm-accent) 55%, transparent);
}
.mm-checkout-progress__dot.is-active {
  width: 1rem;
  background: var(--mm-accent);
  transform: scale(1.05);
}
.mm-checkout-choices {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  margin-bottom: 0.35rem;
}
.mm-checkout-foot {
  display: flex;
  flex-direction:column;
  align-items: stretch;
  gap: 0.55rem;
}
.mm-checkout-foot .mm-cta-btn {
  flex: 1;
}
.mm-otp-edit-phone {
  appearance: none;
  border: none;
  background: none;
  padding: 0.35rem 0;
  margin: 0.15rem 0 0.65rem;
  color: var(--mm-accent, #0f766e);
  font: inherit;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
  text-decoration: underline;
  text-underline-offset: 0.18em;
}
.mm-otp-edit-phone:disabled {
  opacity: 0.5;
  cursor: default;
}
.mm-phone-trusted {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem 0.85rem;
  margin: 0.45rem 0 0;
  font-size: 0.86rem;
  color: color-mix(in srgb, var(--mm-text) 72%, transparent);
}
.mm-phone-trusted .mm-otp-edit-phone {
  margin: 0;
  padding: 0;
}
.mm-loyalty-box {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  margin-top: 0.1rem;
  padding: 0.7rem 0.75rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--mm-accent, #0f766e) 7%, var(--mm-bg-elevated, #fff));
  border: 1px solid color-mix(in srgb, var(--mm-accent, #0f766e) 16%, var(--mm-border, #e2e8f0));
}
.mm-loyalty-strip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  min-width: 0;
}
.mm-loyalty-strip__who {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  min-width: 0;
}
.mm-loyalty-strip__who strong {
  font-size: 0.88rem;
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.mm-loyalty-tier {
  flex-shrink: 0;
  padding: 0.1rem 0.4rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--mm-accent, #0f766e) 12%, transparent);
  color: var(--mm-accent, #0f766e);
  font-size: 0.68rem;
  font-weight: 700;
  line-height: 1.4;
}
.mm-loyalty-pts {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  flex-shrink: 0;
  line-height: 1.15;
}
.mm-loyalty-pts strong {
  font-size: 0.95rem;
  font-weight: 800;
  color: var(--mm-accent, #0f766e);
  font-variant-numeric: tabular-nums;
}
.mm-loyalty-pts small {
  font-size: 0.65rem;
  font-weight: 600;
  color: var(--mm-text-muted, #64748b);
}
.mm-loyalty-campaign {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.35rem 0.5rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--mm-bg-elevated, #fff) 70%, transparent);
  border: 1px solid color-mix(in srgb, var(--mm-accent, #0f766e) 10%, transparent);
  font-size: 0.78rem;
}
.mm-loyalty-campaign strong {
  font-weight: 700;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.mm-loyalty-campaign span {
  flex-shrink: 0;
  font-weight: 700;
  color: var(--mm-accent, #0f766e);
  font-variant-numeric: tabular-nums;
}
.mm-loyalty-field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}
.mm-loyalty-field__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.mm-loyalty-field__label {
  margin: 0;
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--mm-text-muted, #64748b);
}
.mm-loyalty-input {
  margin: 0 !important;
  min-height: 2.35rem;
  padding-block: 0.45rem;
}
.mm-loyalty-max {
  appearance: none;
  border: 0;
  background: none;
  padding: 0;
  margin: 0;
  color: var(--mm-accent, #0f766e);
  font: inherit;
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}
.mm-loyalty-max:disabled {
  opacity: 0.45;
  cursor: default;
}
.mm-loyalty-hint {
  margin: 0;
  font-size: 0.75rem;
  line-height: 1.45;
  color: var(--mm-text-muted, #64748b);
}
.mm-loyalty-skip {
  appearance: none;
  align-self: center;
  border: 0;
  background: none;
  padding: 0.15rem 0.25rem;
  margin: 0.1rem 0 0;
  color: var(--mm-text-muted, #64748b);
  font: inherit;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  text-decoration: underline;
  text-underline-offset: 0.16em;
}
.mm-loyalty-skip:disabled {
  opacity: 0.45;
  cursor: default;
}
.mm-form-hint {
  margin: 0.25rem 0 0.5rem;
  font-size: 0.78rem;
  color: #64748b;
}
.mm-form-hint.is-error {
  color: #dc2626;
}
.mm-input.is-locked {
  background: rgba(148, 163, 184, 0.15);
  cursor: default;
}
.mm-profile-intro {
  margin: 0 0 1rem;
  padding: 0.85rem 0.95rem;
  border-radius: 10px;
  background:
    linear-gradient(145deg, color-mix(in srgb, var(--mm-accent) 14%, transparent), transparent 70%),
    color-mix(in srgb, var(--mm-bg-elevated) 92%, var(--mm-accent));
  border: 1px solid color-mix(in srgb, var(--mm-accent) 22%, var(--mm-border));
}
.mm-profile-intro__title {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
  color: var(--mm-text);
}
.mm-profile-intro__copy {
  margin: 0.35rem 0 0;
  font-size: 0.82rem;
  line-height: 1.55;
  color: var(--mm-text-muted);
}

</style>
