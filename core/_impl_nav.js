const fs = require("fs");
const path = "C:/xampp/htdocs/garcon/core/resources/js/components/menu/MenuNavSheet.vue";

const content = `<template>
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
                  <span class="mm-nav-profile__phone" dir="ltr">{{ draftPhone }}</span>
                  <span v-if="birthSummary" class="mm-nav-profile__birth">{{ birthSummary }}</span>
                  <span v-if="phoneVerified" class="mm-nav-profile__badge">تأییدشده با پیامک</span>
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
                  <button type="submit" class="mm-cta-btn mm-cta-btn--primary" :disabled="loading">
                    {{ loading ? 'در حال ارسال…' : 'ارسال کد تأیید' }}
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
                    {{ otpCooldown > 0 ? \`ارسال مجدد (\${otpCooldown})\` : 'ارسال مجدد' }}
                  </button>
                </div>

                <p v-if="formError" class="mm-nav-sheet__error">{{ formError }}</p>

                <div class="mm-nav-profile__actions">
                  <button type="submit" class="mm-cta-btn mm-cta-btn--primary" :disabled="loading || otpCode.length < 6">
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

                <JalaliBirthDatePicker v-model="birthModel" />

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
  if (/\\/(logo|cover)\\/?$/i.test(trimmed)) return false;
  if (/default\\.png(?:\\?|$)/i.test(trimmed)) return false;
  return true;
};

const logoUrl = computed(() => {
  const url = props.restaurant?.mainImage;
  return isUsableImage(url) ? url : '';
});

const aboutRows = computed(() => {
  const r = props.restaurant || {};
  const rows = [];
  if (r.address) {
    rows.push({ key: 'address', label: 'آدرس', value: r.address });
  }
  if (r.phone) {
    const tel = String(r.phone).replace(/\\s+/g, '');
    rows.push({
      key: 'phone',
      label: 'تلفن',
      value: r.phone,
      href: tel ? \`tel:\${tel}\` : '',
      ltr: true,
    });
  }
  if (r.mobile) {
    const tel = String(r.mobile).replace(/\\s+/g, '');
    rows.push({
      key: 'mobile',
      label: 'موبایل',
      value: r.mobile,
      href: tel ? \`tel:\${tel}\` : '',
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
  otpCode.value = String(otpCode.value || '').replace(/\\D/g, '').slice(0, 6);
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
    formError.value = \`لطفاً \${remaining} ثانیه صبر کنید و دوباره تلاش کنید\`;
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
  if (otpCooldown.value > 0) return;
  await submitPhone();
};

const submitOtp = async () => {
  formError.value = '';
  const phone = normalizeIranianMobile(draftPhone.value);
  const code = String(otpCode.value || '').replace(/\\D/g, '');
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
`;

fs.writeFileSync(path, content, "utf8");
console.log("wrote MenuNavSheet", Buffer.byteLength(content, "utf8"));
