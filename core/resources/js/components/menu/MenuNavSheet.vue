<template>
  <Teleport to="body">
    <Transition name="mm-sheet-fade">
      <div
        v-if="open"
        class="mm-sheet-overlay mm-nav-sheet-overlay"
        @click.self="close"
      >
        <section
          class="mm-sheet mm-nav-sheet"
          role="dialog"
          aria-modal="true"
          :aria-label="panelTitle"
          @keydown.esc.prevent="close"
        >
          <div class="mm-sheet__handle" aria-hidden="true" />

          <header class="mm-nav-sheet__head">
            <div class="mm-nav-sheet__tabs" role="tablist">
              <button
                type="button"
                role="tab"
                class="mm-nav-sheet__tab"
                :class="{ 'is-active': panel === 'about' }"
                :aria-selected="panel === 'about'"
                @click="panel = 'about'"
              >
                درباره ما
              </button>
              <button
                type="button"
                role="tab"
                class="mm-nav-sheet__tab"
                :class="{ 'is-active': panel === 'profile' }"
                :aria-selected="panel === 'profile'"
                @click="panel = 'profile'"
              >
                {{ tabProfileLabel }}
              </button>
            </div>
            <button
              type="button"
              class="mm-icon-btn mm-nav-sheet__close"
              aria-label="بستن"
              @click="close"
            >
              <X size="18" aria-hidden="true" />
            </button>
          </header>

          <div class="mm-nav-sheet__body">
            <div v-if="panel === 'about'" class="mm-nav-about">
              <div v-if="restaurant?.title" class="mm-nav-about__brand">
                <div v-if="logoUrl" class="mm-nav-about__logo">
                  <img :src="logoUrl" :alt="restaurant.title" loading="lazy" decoding="async">
                </div>
                <div>
                  <h3 class="mm-nav-about__title">{{ restaurant.title }}</h3>
                  <p v-if="restaurant.subTitle" class="mm-nav-about__subtitle">
                    {{ restaurant.subTitle }}
                  </p>
                </div>
              </div>

              <dl v-if="aboutRows.length" class="mm-nav-about__list">
                <div
                  v-for="row in aboutRows"
                  :key="row.key"
                  class="mm-nav-about__row"
                >
                  <dt>{{ row.label }}</dt>
                  <dd>
                    <a
                      v-if="row.href"
                      :href="row.href"
                      :dir="row.ltr ? 'ltr' : undefined"
                      class="mm-nav-about__link"
                    >{{ row.value }}</a>
                    <span v-else :dir="row.ltr ? 'ltr' : undefined">{{ row.value }}</span>
                  </dd>
                </div>
              </dl>
              <p v-else class="mm-nav-sheet__empty">اطلاعات بیشتری ثبت نشده است.</p>
            </div>

            <div v-else class="mm-nav-profile">
              <!-- Summary -->
              <template v-if="loginStep === 'done'">
                <div class="mm-nav-profile__card">
                  <p class="mm-nav-profile__label">هویت شما برای ثبت سفارش ذخیره شده است</p>
                  <strong class="mm-nav-profile__name">{{ draftName || 'مهمان' }}</strong>
                  <div class="mm-nav-profile__details">
                    <div class="mm-nav-profile__detail-row">
                      <span class="mm-nav-profile__detail-label">شماره همراه</span>
                      <strong class="mm-nav-profile__phone" dir="ltr">{{ draftPhone }}</strong>
                    </div>
                    <div v-if="birthSummary" class="mm-nav-profile__detail-row">
                      <span class="mm-nav-profile__detail-label">تاریخ تولد</span>
                      <strong class="mm-nav-profile__birth">{{ birthSummary }}</strong>
                    </div>
                  </div>
                </div>
                <div class="mm-profile-dashboard" aria-live="polite">
                  <p v-if="profileLoading" class="mm-profile-dashboard__state">
                    در حال دریافت سوابق و امتیازها…
                  </p>
                  <div v-else-if="profileError" class="mm-profile-dashboard__state is-error">
                    <span>{{ profileError }}</span>
                    <button type="button" class="mm-profile-dashboard__retry" @click="loadCustomerProfile">
                      تلاش دوباره
                    </button>
                  </div>
                  <template v-else-if="customerProfile">
                    <section class="mm-profile-points">
                      <div class="mm-profile-points__top">
                        <div>
                          <span class="mm-profile-points__eyebrow">باشگاه مشتریان</span>
                          <strong>{{ customerProfile.customer ? (customerProfile.customer.tier?.name || 'عضو باشگاه') : 'هنوز عضو باشگاه نیستید' }}</strong>
                        </div>
                        <span class="mm-profile-points__icon" aria-hidden="true">✦</span>
                      </div>
                      <div class="mm-profile-points__balance">
                        <strong>{{ toFa(customerProfile.customer?.points_balance || 0) }}</strong>
                        <span>امتیاز قابل استفاده</span>
                      </div>
                      <div class="mm-profile-points__stats">
                        <span>سفارش‌ها <strong>{{ toFa(customerProfile.customer?.lifetime_orders || customerProfile.orders.length) }}</strong></span>
                        <span>مجموع خرید <strong>{{ formatPrice(customerProfile.customer?.lifetime_spend || 0) }}</strong></span>
                      </div>
                    </section>

                    <section class="mm-profile-history">
                      <header class="mm-profile-history__head">
                        <h4>تاریخچه فعالیت</h4>
                        <span>{{ toFa(profileHistory.length) }} فعالیت اخیر</span>
                      </header>
                      <p v-if="!profileHistory.length" class="mm-profile-dashboard__empty">
                        هنوز فعالیتی با این شماره در این مجموعه ثبت نشده است.
                      </p>
                      <template v-for="activity in profileHistory" :key="activity.key">
                        <article v-if="activity.kind === 'order'" class="mm-profile-order">
                          <div class="mm-profile-order__top">
                            <span class="mm-profile-order__date">{{ formatProfileDate(activity.created_at) }}</span>
                            <span class="mm-profile-order__status" :class="`is-${activity.status}`">
                              {{ orderStatusLabel(activity.status) }}
                            </span>
                          </div>
                          <div class="mm-profile-order__items">
                            <span v-for="(item, index) in activity.items" :key="`${activity.id}-${index}`">
                              {{ item.name }}<small v-if="item.variant"> · {{ item.variant }}</small><small v-if="item.quantity > 1"> × {{ toFa(item.quantity) }}</small>
                            </span>
                          </div>
                          <div v-if="activity.point_events.length" class="mm-profile-order__points">
                            <span
                              v-for="(entry, index) in activity.point_events"
                              :key="`${activity.id}-point-${index}`"
                              :class="{ 'is-debit': entry.type === 'debit' }"
                              dir="ltr"
                            >
                              {{ entry.type === 'debit' ? '−' : '+' }}{{ toFa(Math.abs(entry.points)) }} امتیاز
                            </span>
                          </div>
                          <div class="mm-profile-order__bottom">
                            <span>{{ orderTypeLabel(activity.type) }}</span>
                            <strong>{{ formatPrice(activity.price) }}</strong>
                          </div>
                        </article>

                        <article
                          v-else
                          class="mm-profile-points-history__row"
                        >
                          <div>
                            <strong>{{ pointReasonLabel(activity.reason) }}</strong>
                            <span>{{ formatProfileDate(activity.created_at) }}</span>
                          </div>
                          <b :class="{ 'is-debit': activity.type === 'debit' }" dir="ltr">
                            {{ activity.type === 'debit' ? '−' : '+' }}{{ toFa(Math.abs(activity.points)) }}
                          </b>
                        </article>
                      </template>
                    </section>
                  </template>
                </div>
                <div class="mm-nav-profile__actions">
                  <button type="button" class="mm-cta-btn mm-cta-btn--secondary" @click="startEditProfile">
                    ویرایش
                  </button>
                  <button type="button" class="mm-cta-btn mm-cta-btn--primary" @click="close">
                    بستن
                  </button>
                </div>
              </template>

              <!-- Step 1: phone -->
              <form v-else-if="loginStep === 'phone'" class="mm-nav-profile__form" @submit.prevent="submitPhone">
                <p class="mm-nav-profile__label">
                  شماره موبایل خود را وارد کنید تا کد تأیید برایتان پیامک شود.
                </p>

                <label class="mm-form-label" for="mm-nav-phone">موبایل</label>
                <input
                  id="mm-nav-phone"
                  ref="phoneInputRef"
                  :value="draftPhone"
                  type="tel"
                  class="mm-input"
                  inputmode="tel"
                  autocomplete="tel"
                  dir="ltr"
                  placeholder="09xxxxxxxxx"
                  maxlength="14"
                  required
                  :disabled="loading"
                  @input="onPhoneInput"
                >

                <p v-if="formError" class="mm-nav-sheet__error">{{ formError }}</p>

                <div class="mm-nav-profile__actions">
                  <button
                    type="submit"
                    class="mm-cta-btn mm-cta-btn--primary"
                    :class="{ 'is-loading': loading }"
                    :disabled="loading"
                    :aria-busy="loading ? 'true' : 'false'"
                  >
                    <span v-if="loading" class="mm-cta-btn__spinner" aria-hidden="true" />
                    {{ loading ? 'در حال ارسال…' : 'دریافت کد تأیید' }}
                  </button>
                </div>
              </form>

              <!-- Step 2: OTP -->
              <form v-else-if="loginStep === 'otp'" class="mm-nav-profile__form" @submit.prevent="submitOtp">
                <p class="mm-nav-profile__label">
                  کد ۶ رقمی ارسال‌شده به
                  <strong dir="ltr">{{ draftPhone }}</strong>
                  را وارد کنید.
                </p>

                <label class="mm-form-label" for="mm-nav-otp">کد تأیید</label>
                <input
                  id="mm-nav-otp"
                  ref="otpInputRef"
                  v-model="otpCode"
                  type="text"
                  class="mm-input mm-nav-otp-input"
                  inputmode="numeric"
                  autocomplete="one-time-code"
                  maxlength="6"
                  dir="ltr"
                  placeholder="------"
                  required
                  :disabled="loading"
                  @input="onOtpInput"
                >

                <div class="mm-nav-otp-meta">
                  <button
                    type="button"
                    class="mm-otp-edit-phone"
                    :disabled="loading"
                    @click="backToPhone"
                  >
                    تغییر شماره
                  </button>
                  <button
                    type="button"
                    class="mm-otp-edit-phone"
                    :disabled="loading || otpCooldown > 0"
                    @click="resendOtp"
                  >
                    {{ otpCooldown > 0 ? `ارسال مجدد (${otpCooldown})` : 'ارسال مجدد' }}
                  </button>
                </div>

                <p v-if="formError" class="mm-nav-sheet__error">{{ formError }}</p>

                <div class="mm-nav-profile__actions">
                  <button
                    type="submit"
                    class="mm-cta-btn mm-cta-btn--primary"
                    :class="{ 'is-loading': loading }"
                    :disabled="loading || otpCode.length < 6"
                    :aria-busy="loading ? 'true' : 'false'"
                  >
                    <span v-if="loading" class="mm-cta-btn__spinner" aria-hidden="true" />
                    {{ loading ? 'در حال بررسی…' : 'تأیید و ادامه' }}
                  </button>
                </div>
              </form>

              <!-- Step 3: name + birthdate -->
              <form v-else class="mm-nav-profile__form" @submit.prevent="submitDetails">
                <p class="mm-nav-profile__label">
                  برای تکمیل پروفایل، نام و تاریخ تولد شمسی را وارد کنید.
                </p>

                <label class="mm-form-label" for="mm-nav-name">نام</label>
                <input
                  id="mm-nav-name"
                  v-model.trim="draftName"
                  type="text"
                  class="mm-input"
                  autocomplete="name"
                  maxlength="80"
                  required
                  :disabled="loading"
                  placeholder="مثلاً سارا محمدی"
                >

                <JalaliBirthDatePicker v-model="birthModel" :disabled="loading" />

                <p v-if="formError" class="mm-nav-sheet__error">{{ formError }}</p>

                <div class="mm-nav-profile__actions">
                  <button
                    v-if="canCancelDetails"
                    type="button"
                    class="mm-cta-btn mm-cta-btn--secondary"
                    :disabled="loading"
                    @click="cancelDetailsEdit"
                  >
                    انصراف
                  </button>
                  <button type="submit" class="mm-cta-btn mm-cta-btn--primary" :disabled="loading">
                    ذخیره
                  </button>
                </div>
              </form>
            </div>
          </div>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { X } from '@lucide/vue';
import { useGuestIdentity, isGuestProfileComplete } from '../../composables/useGuestIdentity';
import { useOrderApi } from '../../composables/useOrderApi';
import { isValidIranianMobile, normalizeIranianMobile, sanitizePhoneInput } from '../../utils/iranianPhone';
import { useScrollLock } from '../../composables/useScrollLock';
import { useOtpAutofill } from '../../utils/otpAutofill.js';
import { formatJalaliDisplay } from '../../utils/jalali';
import JalaliBirthDatePicker from './JalaliBirthDatePicker.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  restaurant: { type: Object, default: null },
  brandLogoUrl: { type: String, default: '' },
  initialPanel: { type: String, default: 'about' },
});

const emit = defineEmits(['close', 'saved']);

/** @typedef {'phone'|'otp'|'details'|'done'} LoginStep */

const panel = ref('about');
const loginStep = ref(/** @type {LoginStep} */ ('phone'));
const formError = ref('');
const loading = ref(false);
const draftName = ref('');
const draftPhone = ref('');
const otpCode = ref('');
const phoneVerified = ref(false);
const customerProfile = ref(null);
const profileLoading = ref(false);
const profileError = ref('');
const otpCooldown = ref(0);
const phoneInputRef = ref(null);
const otpInputRef = ref(null);
const editingDetailsFromDone = ref(false);

const birthModel = ref({ jy: 0, jm: 0, jd: 0 });

const guest = useGuestIdentity(props.restaurant?.id || null);
const {
  sendOtp,
  verifyOtp,
  getOtpCooldownRemaining,
  fetchPhoneTrust,
  fetchWallet,
  fetchCustomerProfile: fetchProfile,
} = useOrderApi();

const openRef = computed(() => props.open);
useScrollLock(openRef);

const isOtpStep = computed(() => loginStep.value === 'otp');
useOtpAutofill(isOtpStep, (code) => {
  otpCode.value = code;
  if (code.length >= 6) void submitOtp();
});

let cooldownInterval = null;

const birthSummary = computed(() => {
  const { jy, jm, jd } = birthModel.value || {};
  if (!jm || !jd) return guest.birthSummary?.value || '';
  return formatJalaliDisplay(jy, jm, jd);
});

const toFa = (value) => Number(value || 0).toLocaleString('fa-IR');
const formatPrice = (value) => {
  const formatted = toFa(value);
  const sign = window.CURRENCY_SIGN || 'ت';
  return window.CURRENCY_LEFT == 1 ? `${sign} ${formatted}` : `${formatted} ${sign}`;
};
const formatProfileDate = (value) => {
  if (!value) return 'تاریخ نامشخص';
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'تاریخ نامشخص'
    : date.toLocaleString('fa-IR-u-ca-persian', { dateStyle: 'medium', timeStyle: 'short' });
};
const orderStatusLabel = (status) => ({
  unpaid: 'در انتظار پرداخت',
  pending: 'در انتظار تأیید',
  awaiting_payment: 'در انتظار پرداخت',
  confirmed: 'تأیید شده',
  preparing: 'در حال آماده‌سازی',
  ready: 'آماده تحویل',
  completed: 'تکمیل شده',
  cancelled: 'لغو شده',
}[status] || 'ثبت شده');
const orderTypeLabel = (type) => ({
  'on-table': 'سفارش داخل مجموعه',
  takeaway: 'بیرون‌بر',
  delivery: 'ارسال به آدرس',
}[type] || 'سفارش');
const pointReasonLabel = (reason) => ({
  order_earn: 'امتیاز خرید',
  redeem: 'استفاده از امتیاز',
  manual: 'اصلاح امتیاز',
  referral: 'پاداش دعوت از دوستان',
  birthday: 'هدیه تولد',
}[reason] || 'تغییر امتیاز');

const loadCustomerProfile = async (phone = draftPhone.value) => {
  if (!phone) return;
  profileLoading.value = true;
  profileError.value = '';
  try {
    const result = await fetchProfile(phone);
    if (!result?.success) {
      throw new Error(result?.message || 'دریافت سوابق مشتری ناموفق بود.');
    }
    customerProfile.value = result;
  } catch (error) {
    customerProfile.value = null;
    profileError.value = error?.message || 'دریافت سوابق مشتری ناموفق بود.';
  } finally {
    profileLoading.value = false;
  }
};

const profileHistory = computed(() => {
  if (!customerProfile.value) return [];

  const orders = Array.isArray(customerProfile.value.orders)
    ? customerProfile.value.orders
    : [];
  const ledgers = Array.isArray(customerProfile.value.points_history)
    ? customerProfile.value.points_history
    : [];
  const orderIds = new Set(orders.map((order) => Number(order.id)));
  const activities = [];

  for (const order of orders) {
    let pointEvents = ledgers.filter(
      (entry) => Number(entry.order_id) === Number(order.id),
    );

    if (!pointEvents.length) {
      if (Number(order.points_earned || 0) > 0) {
        pointEvents = [{
          type: 'credit',
          points: Number(order.points_earned),
          reason: 'order_earn',
        }];
      }
      if (Number(order.points_redeemed || 0) > 0) {
        pointEvents.push({
          type: 'debit',
          points: Number(order.points_redeemed),
          reason: 'redeem',
        });
      }
    }

    activities.push({
      kind: 'order',
      key: `order-${order.id}`,
      id: order.id,
      type: order.type,
      status: order.status,
      price: order.price,
      items: order.items || [],
      point_events: pointEvents,
      created_at: order.created_at,
    });
  }

  for (const entry of ledgers) {
    if (entry.order_id && orderIds.has(Number(entry.order_id))) continue;
    activities.push({
      kind: 'point',
      key: `point-${entry.order_id || 'none'}-${entry.created_at || entry.reason}-${entry.points}`,
      ...entry,
    });
  }

  return activities.sort((a, b) => {
    const left = Date.parse(a.created_at || '') || 0;
    const right = Date.parse(b.created_at || '') || 0;
    return right - left;
  });
});

const profileComplete = computed(() => isGuestProfileComplete({
  name: draftName.value,
  phone: draftPhone.value,
  birthDay: birthModel.value?.jd,
  birthMonth: birthModel.value?.jm,
}));

const tabProfileLabel = computed(() => (profileComplete.value && phoneVerified.value ? 'پروفایل' : 'ورود'));
const panelTitle = computed(() => (panel.value === 'profile' ? 'ورود / پروفایل' : 'درباره ما'));
const canCancelDetails = computed(() => editingDetailsFromDone.value);

const isUsableImage = (url) => {
  if (!url || typeof url !== 'string') return false;
  const trimmed = url.trim();
  if (!trimmed) return false;
  if (/\/(logo|cover)\/?$/i.test(trimmed)) return false;
  if (/default\.png(?:\?|$)/i.test(trimmed)) return false;
  return true;
};

const logoUrl = computed(() => {
  const url = props.brandLogoUrl || props.restaurant?.mainImage;
  return isUsableImage(url) ? url : '';
});

const aboutRows = computed(() => {
  const r = props.restaurant || {};
  const rows = [];
  if (r.address) {
    rows.push({ key: 'address', label: 'آدرس', value: r.address });
  }
  if (r.phone) {
    const tel = String(r.phone).replace(/\s+/g, '');
    rows.push({
      key: 'phone',
      label: 'تلفن',
      value: r.phone,
      href: tel ? `tel:${tel}` : '',
      ltr: true,
    });
  }
  if (r.mobile) {
    const tel = String(r.mobile).replace(/\s+/g, '');
    rows.push({
      key: 'mobile',
      label: 'موبایل',
      value: r.mobile,
      href: tel ? `tel:${tel}` : '',
      ltr: true,
    });
  }
  if (r.timing) {
    rows.push({ key: 'timing', label: 'ساعات کاری', value: r.timing });
  }
  return rows;
});

const clearCooldownTimer = () => {
  if (cooldownInterval) {
    clearInterval(cooldownInterval);
    cooldownInterval = null;
  }
};

const startCooldownTimer = () => {
  clearCooldownTimer();
  cooldownInterval = setInterval(() => {
    otpCooldown.value -= 1;
    if (otpCooldown.value <= 0) {
      otpCooldown.value = 0;
      clearCooldownTimer();
    }
  }, 1000);
};

const syncDraftFromGuest = () => {
  guest.load();
  draftName.value = guest.name.value;
  draftPhone.value = guest.phone.value;
  birthModel.value = {
    jy: guest.birthYear.value || 0,
    jm: guest.birthMonth.value || 0,
    jd: guest.birthDay.value || 0,
  };
};

const persistCurrent = (extra = {}) => {
  const saved = guest.save({
    name: draftName.value,
    phone: draftPhone.value,
    birthYear: birthModel.value?.jy || 0,
    birthMonth: birthModel.value?.jm || 0,
    birthDay: birthModel.value?.jd || 0,
    jy: birthModel.value?.jy || 0,
    jm: birthModel.value?.jm || 0,
    jd: birthModel.value?.jd || 0,
    ...extra,
  });
  emit('saved', saved);
  return saved;
};

const resolveStepAfterVerify = async () => {
  // Prefer wallet profile when available (loyalty member may already have name).
  try {
    const phone = normalizeIranianMobile(draftPhone.value);
    if (phone) {
      const wallet = await fetchWallet(phone);
      const walletName = wallet?.customer?.name || '';
      if (walletName && !draftName.value.trim()) {
        draftName.value = walletName;
      }
      const hasBirthOnWallet = Boolean(wallet?.customer?.birth_day || wallet?.customer?.birthDay);
      if (hasBirthOnWallet && !birthModel.value?.jd) {
        birthModel.value = {
          jy: Number(wallet?.customer?.birth_year || wallet?.customer?.birthYear || 0) || 0,
          jm: Number(wallet?.customer?.birth_month || wallet?.customer?.birthMonth || 0) || 0,
          jd: Number(wallet?.customer?.birth_day || wallet?.customer?.birthDay || 0) || 0,
        };
      }
    }
  } catch {
    /* ignore wallet errors for login UX */
  }

  await loadCustomerProfile(draftPhone.value);
  persistCurrent();

  if (!draftName.value.trim() || !birthModel.value?.jm || !birthModel.value?.jd) {
    editingDetailsFromDone.value = false;
    loginStep.value = 'details';
    return;
  }

  loginStep.value = 'done';
};

const hydrate = async () => {
  formError.value = '';
  otpCode.value = '';
  loading.value = false;
  editingDetailsFromDone.value = false;
  customerProfile.value = null;
  profileError.value = '';
  syncDraftFromGuest();

  try {
    const trust = await fetchPhoneTrust();
    if (trust?.success && trust.verified && trust.phone) {
      const trusted = normalizeIranianMobile(trust.phone) || String(trust.phone);
      draftPhone.value = trusted;
      phoneVerified.value = true;
      persistCurrent({ phone: trusted });

      if (isGuestProfileComplete({
        name: draftName.value,
        phone: trusted,
        birthDay: birthModel.value?.jd,
        birthMonth: birthModel.value?.jm,
      })) {
        loginStep.value = 'done';
      } else {
        loginStep.value = 'details';
      }
      await loadCustomerProfile(trusted);
      return;
    }
  } catch {
    /* ignore */
  }

  phoneVerified.value = false;
  if (draftPhone.value && isValidIranianMobile(draftPhone.value) && profileComplete.value) {
    // Saved locally but not trusted on device — require OTP again.
    loginStep.value = 'phone';
  } else {
    loginStep.value = 'phone';
  }
};

const close = () => emit('close');

const onPhoneInput = (event) => {
  draftPhone.value = sanitizePhoneInput(event.target.value);
};

const onOtpInput = () => {
  otpCode.value = String(otpCode.value || '').replace(/\D/g, '').slice(0, 6);
};

const backToPhone = () => {
  formError.value = '';
  otpCode.value = '';
  phoneVerified.value = false;
  loginStep.value = 'phone';
};

const startEditProfile = () => {
  editingDetailsFromDone.value = true;
  formError.value = '';
  loginStep.value = 'details';
};

const cancelDetailsEdit = () => {
  syncDraftFromGuest();
  editingDetailsFromDone.value = false;
  formError.value = '';
  loginStep.value = 'done';
};

const submitPhone = async () => {
  if (loading.value) return;
  formError.value = '';
  if (!isValidIranianMobile(draftPhone.value)) {
    formError.value = 'شماره موبایل معتبر نیست.';
    return;
  }

  const phone = normalizeIranianMobile(draftPhone.value);
  draftPhone.value = phone;
  loading.value = true;

  const remaining = getOtpCooldownRemaining(phone);
  if (remaining > 0) {
    formError.value = `لطفاً ${remaining} ثانیه صبر کنید و دوباره تلاش کنید`;
    otpCooldown.value = remaining;
    startCooldownTimer();
    loading.value = false;
    loginStep.value = 'otp';
    await nextTick();
    otpInputRef.value?.focus?.();
    return;
  }

  try {
    const res = await sendOtp(phone);
    if (!res.success) {
      formError.value = res.message || 'ارسال پیامک ناموفق بود. دوباره تلاش کنید';
      if (res.cooldown) {
        otpCooldown.value = res.cooldown;
        startCooldownTimer();
        loginStep.value = 'otp';
      }
      return;
    }

    guest.save({ phone, name: draftName.value });
    otpCooldown.value = 60;
    startCooldownTimer();
    loginStep.value = 'otp';
    otpCode.value = '';
    await nextTick();
    otpInputRef.value?.focus?.();
  } catch {
    formError.value = 'ارسال پیامک ناموفق بود. اتصال اینترنت را بررسی کنید';
  } finally {
    loading.value = false;
  }
};

const resendOtp = async () => {
  if (loading.value || otpCooldown.value > 0) return;
  await submitPhone();
};

const submitOtp = async () => {
  if (loading.value) return;
  formError.value = '';
  const phone = normalizeIranianMobile(draftPhone.value);
  const code = String(otpCode.value || '').replace(/\D/g, '');
  if (!phone || code.length < 6) {
    formError.value = 'کد تأیید را کامل وارد کنید.';
    return;
  }

  loading.value = true;
  try {
    const verifyRes = await verifyOtp(phone, code);
    if (!verifyRes.success) {
      const msg = verifyRes.message || '';
      if (/منقضی|expired|اعتبار/i.test(msg)) {
        formError.value = 'کد منقضی شده است. ارسال مجدد را بزنید';
      } else if (/نامعتبر|invalid|غلط/i.test(msg)) {
        formError.value = 'کد واردشده نادرست است';
      } else {
        formError.value = msg || 'کد واردشده نادرست است';
      }
      otpCode.value = '';
      await nextTick();
      otpInputRef.value?.focus?.();
      return;
    }

    const verifiedPhone = normalizeIranianMobile(verifyRes.phone || phone) || phone;
    draftPhone.value = verifiedPhone;
    phoneVerified.value = true;
    otpCode.value = '';
    persistCurrent({ phone: verifiedPhone });
    await resolveStepAfterVerify();
  } catch {
    formError.value = 'بررسی کد ناموفق بود. دوباره تلاش کنید';
  } finally {
    loading.value = false;
  }
};

const submitDetails = () => {
  formError.value = '';
  if (!draftName.value.trim()) {
    formError.value = 'نام را وارد کنید.';
    return;
  }
  if (!birthModel.value?.jm || !birthModel.value?.jd) {
    formError.value = 'تاریخ تولد شمسی را از تقویم انتخاب کنید.';
    return;
  }
  if (!birthModel.value?.jy) {
    formError.value = 'سال تولد را انتخاب کنید.';
    return;
  }
  if (!phoneVerified.value) {
    formError.value = 'ابتدا شماره موبایل را با پیامک تأیید کنید.';
    loginStep.value = 'phone';
    return;
  }

  const saved = persistCurrent();
  editingDetailsFromDone.value = false;
  loginStep.value = 'done';
  emit('saved', saved);
};

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) {
      clearCooldownTimer();
      return;
    }
    panel.value = props.initialPanel === 'profile' ? 'profile' : 'about';
    void hydrate();
  },
);
</script>
<style scoped>
.mm-cta-btn--primary:disabled,
.mm-cta-btn--primary[disabled],
.mm-cta-btn--primary.is-disabled,
.mm-cta-btn--primary.is-loading {
  opacity: 0.55;
  color: #fff;
  background: var(--mm-accent);
  border-color: transparent;
  box-shadow: none;
}
.mm-cta-btn__spinner {
  width: 1.05rem;
  height: 1.05rem;
  border-radius: 50%;
  border: 2px solid color-mix(in srgb, currentColor 28%, transparent);
  border-top-color: currentColor;
  animation: mm-cta-spin 0.7s linear infinite;
  flex-shrink: 0;
}
@keyframes mm-cta-spin {
  to { transform: rotate(360deg); }
}
.mm-nav-about__logo img {
  object-fit: contain;
}
.mm-profile-dashboard {
  display: grid;
  gap: .85rem;
  margin-bottom: 1rem;
}
.mm-profile-dashboard__state,
.mm-profile-dashboard__empty {
  display: grid;
  gap: .65rem;
  margin: 0;
  padding: .9rem;
  border: 1px solid var(--mm-border);
  border-radius: var(--mm-radius-sm);
  color: var(--mm-text-muted);
  font-size: .82rem;
  line-height: 1.7;
  background: var(--mm-surface);
}
.mm-profile-dashboard__state.is-error {
  color: var(--mm-danger, #b4534b);
}
.mm-profile-dashboard__retry {
  justify-self: start;
  border: 0;
  padding: 0;
  color: var(--mm-accent);
  font: inherit;
  font-weight: 800;
  background: transparent;
  cursor: pointer;
}
.mm-profile-points {
  display: grid;
  gap: .9rem;
  padding: 1rem;
  border: 1px solid color-mix(in srgb, var(--mm-accent) 24%, var(--mm-border));
  border-radius: var(--mm-radius);
  background: linear-gradient(140deg, color-mix(in srgb, var(--mm-accent) 15%, var(--mm-surface)), var(--mm-surface));
}
.mm-profile-points__top,
.mm-profile-points__stats,
.mm-profile-points__stats span,
.mm-profile-order__top,
.mm-profile-order__bottom,
.mm-profile-history__head,
.mm-profile-points-history__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .65rem;
}
.mm-profile-points__top > div {
  display: grid;
  gap: .2rem;
}
.mm-profile-points__eyebrow,
.mm-profile-points__stats,
.mm-profile-order__date,
.mm-profile-order__bottom > span,
.mm-profile-history__head > span,
.mm-profile-points-history__row span {
  color: var(--mm-text-muted);
  font-size: .72rem;
}
.mm-profile-points__top strong {
  font-size: .9rem;
  font-weight: 900;
}
.mm-profile-points__icon {
  display: grid;
  place-items: center;
  width: 2.4rem;
  height: 2.4rem;
  border-radius: .85rem;
  color: var(--mm-accent);
  background: color-mix(in srgb, var(--mm-accent) 14%, transparent);
  font-size: 1.35rem;
}
.mm-profile-points__balance {
  display: grid;
  gap: .1rem;
}
.mm-profile-points__balance strong {
  color: var(--mm-accent);
  font-size: 1.8rem;
  font-weight: 950;
  line-height: 1.2;
}
.mm-profile-points__balance span {
  color: var(--mm-text-muted);
  font-size: .75rem;
}
.mm-profile-points__stats {
  justify-content: flex-start;
  gap: 1rem;
  padding-top: .75rem;
  border-top: 1px solid var(--mm-border);
}
.mm-profile-points__stats span {
  gap: .35rem;
}
.mm-profile-points__stats strong {
  color: var(--mm-text);
  font-size: .75rem;
}
.mm-profile-history,
.mm-profile-points-history {
  display: grid;
  gap: .6rem;
}
.mm-profile-history__head h4,
.mm-profile-points-history h4 {
  margin: 0;
  font-size: .9rem;
  font-weight: 900;
}
.mm-profile-order {
  display: grid;
  gap: .55rem;
  padding: .8rem;
  border: 1px solid var(--mm-border);
  border-radius: var(--mm-radius-sm);
  background: var(--mm-surface);
}
.mm-profile-order__top {
  align-items: flex-start;
}
.mm-profile-order__status {
  padding: .2rem .55rem;
  border-radius: 999px;
  color: var(--mm-accent);
  background: color-mix(in srgb, var(--mm-accent) 13%, transparent);
  font-size: .68rem;
  font-weight: 800;
}
.mm-profile-order__status.is-cancelled {
  color: var(--mm-danger, #b4534b);
  background: color-mix(in srgb, var(--mm-danger, #b4534b) 12%, transparent);
}
.mm-profile-order__items {
  display: flex;
  flex-wrap: wrap;
  gap: .25rem .7rem;
  color: var(--mm-text);
  font-size: .78rem;
  font-weight: 700;
  line-height: 1.65;
}
.mm-profile-order__items small {
  color: var(--mm-text-muted);
  font-size: .72rem;
}
.mm-profile-order__bottom {
  padding-top: .5rem;
  border-top: 1px solid var(--mm-border);
}
.mm-profile-order__bottom strong {
  font-size: .82rem;
}
.mm-profile-order__points {
  display: flex;
  flex-wrap: wrap;
  gap: .35rem;
  padding-top: .1rem;
}
.mm-profile-order__points span {
  padding: .22rem .48rem;
  border-radius: 999px;
  color: var(--mm-accent);
  background: color-mix(in srgb, var(--mm-accent) 13%, transparent);
  font-size: .68rem;
  font-weight: 900;
}
.mm-profile-order__points span.is-debit {
  color: var(--mm-text-muted);
  background: color-mix(in srgb, var(--mm-text-muted) 12%, transparent);
}
.mm-profile-points-history__row {
  padding: .65rem .75rem;
  border: 1px solid var(--mm-border);
  border-radius: .85rem;
  background: var(--mm-surface);
}
.mm-profile-points-history__row > div {
  display: grid;
  gap: .15rem;
}
.mm-profile-points-history__row strong {
  font-size: .78rem;
}
.mm-profile-points-history__row b {
  color: var(--mm-accent);
  font-size: .84rem;
}
.mm-profile-points-history__row b.is-debit {
  color: var(--mm-text-muted);
}
</style>
