<template>
  <LoyaltyShell
    ref="shellRef"
    :title="labels.coupons || 'کدهای تخفیف'"
    subtitle="ساخت، مدیریت و ارسال پیامکی کد تخفیف به مشتریان انتخابی"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    filter-route="loyalty.coupons"
  >
    <template #actions>
      <a v-if="restaurantId" :href="rechargeUrl" class="loyalty-cta-secondary">
        <i class="bx bx-wallet"></i>
        اعتبار {{ formatNumber(liveBalance) }}
      </a>
      <UiButton v-if="restaurantId" type="button" class="loyalty-cta" @click="openCreate">
        <i class="bx bx-plus"></i>
        ساخت کد تخفیف
      </UiButton>
    </template>

    <div v-if="restaurantId" class="loyalty-kpi-grid">
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--coupons"><i class="bx bx-purchase-tag"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">کل کدها</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(stats.total) }}</strong>
        </div>
      </UiCard>
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--active"><i class="bx bx-check-circle"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">فعال الان</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(stats.active) }}</strong>
        </div>
      </UiCard>
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--redeemed"><i class="bx bx-receipt"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">استفاده‌شده</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(stats.used) }}</strong>
        </div>
      </UiCard>
    </div>

    <UiCard v-if="!restaurantId" class="loyalty-table-card">
      <div class="loyalty-empty-state">
        <i class="bx bx-store"></i>
        <p>ابتدا مجموعه را انتخاب کنید.</p>
      </div>
    </UiCard>

    <UiCard v-else class="loyalty-table-card">
      <div class="coupon-list-head">
        <h3>کدهای مجموعه</h3>
        <UiInput v-model="search" placeholder="جستجوی کد یا عنوان..." class="coupon-search" />
      </div>

      <div v-if="filteredCoupons.length" class="coupon-list">
        <article
          v-for="c in filteredCoupons"
          :key="c.id"
          class="coupon-item"
          :class="{ 'coupon-item--off': !c.active || !c.is_valid_now }"
        >
          <div class="coupon-item__main">
            <div class="coupon-item__code-wrap">
              <button type="button" class="coupon-item__code" :title="'کپی ' + c.code" @click="copyCode(c.code)">
                {{ c.code }}
                <i class="bx bx-copy"></i>
              </button>
              <span v-if="c.title" class="coupon-item__title">{{ c.title }}</span>
            </div>
            <div class="coupon-item__meta">
              <span>{{ formatValue(c) }}</span>
              <span v-if="c.min_order">حداقل {{ formatNumber(c.min_order) }} ت</span>
              <span v-if="c.max_discount && c.type === 'percent'">سقف {{ formatNumber(c.max_discount) }} ت</span>
              <span>استفاده {{ formatNumber(c.used) }}{{ c.limit ? ` / ${formatNumber(c.limit)}` : '' }}</span>
              <span v-if="c.starts_at || c.ends_at">{{ validityLabel(c) }}</span>
            </div>
          </div>

          <div class="coupon-item__side">
            <span
              class="loyalty-status-chip"
              :class="c.active && c.is_valid_now ? 'loyalty-status-chip--active' : 'loyalty-status-chip--inactive'"
            >
              {{ statusText(c) }}
            </span>
            <UiToggle :model-value="!!c.active" @update:modelValue="(v) => toggleActive(c, v)" />
            <div class="coupon-item__actions">
              <UiButton type="button" ghost title="ارسال پیامک" @click="openSms(c)">
                <i class="bx bx-message-rounded-dots"></i>
              </UiButton>
              <UiButton type="button" ghost title="ویرایش" @click="startEdit(c)">
                <i class="bx bx-edit-alt"></i>
              </UiButton>
              <UiButton type="button" ghost title="حذف" @click="openDelete(c)">
                <i class="bx bx-trash"></i>
              </UiButton>
            </div>
          </div>
        </article>
      </div>

      <div v-else class="loyalty-empty-state">
        <i class="bx bx-purchase-tag"></i>
        <p v-if="search">نتیجه‌ای با این جستجو پیدا نشد.</p>
        <p v-else>هنوز کدی ساخته نشده. با دکمه «کد جدید» اولین کوپن را بسازید.</p>
        <UiButton v-if="!search" type="button" class="loyalty-cta" @click="openCreate">
          <i class="bx bx-plus"></i>
          ساخت کد تخفیف
        </UiButton>
      </div>
    </UiCard>

    <LoyaltyDrawer
      v-model="formModal.open"
      :chip="editingId ? 'ویرایش' : 'جدید'"
      :title="editingId ? 'ویرایش کد تخفیف' : 'کد تخفیف جدید'"
      subtitle="برای سفارش منوی دیجیتال؛ بعداً می‌توانید پیامک بفرستید."
      width="lg"
      @close="closeFormModal"
    >
      <div v-if="!editingId" class="coupon-templates">
        <button type="button" class="coupon-chip" @click="applyTemplate('welcome')">خوش‌آمد ۱۰٪</button>
        <button type="button" class="coupon-chip" @click="applyTemplate('flash')">فلش ۵۰ هزار</button>
        <button type="button" class="coupon-chip" @click="applyTemplate('vip')">VIP ۲۰٪</button>
      </div>

      <form id="coupon-form" class="loyalty-form-grid coupon-form" @submit.prevent="submitForm">
        <div class="loyalty-field loyalty-field--full">
          <label>عنوان داخلی (اختیاری)</label>
          <UiInput v-model="form.title" placeholder="مثلاً کمپین نوروز" />
        </div>
        <div class="loyalty-field">
          <label>کد</label>
          <div class="coupon-code-row">
            <UiInput v-model="form.code" placeholder="مثلاً NOWROUZ" dir="ltr" />
            <UiButton type="button" ghost @click="generateCode">
              <i class="bx bx-shuffle"></i>
            </UiButton>
          </div>
        </div>
        <div class="loyalty-field">
          <label>نوع</label>
          <UiSelect v-model="form.type">
            <option value="percent">درصدی</option>
            <option value="fixed">مبلغ ثابت</option>
          </UiSelect>
        </div>
        <div class="loyalty-field">
          <label>{{ form.type === 'percent' ? 'درصد تخفیف' : 'مبلغ تخفیف (تومان)' }}</label>
          <UiInput
            v-model.number="form.value"
            type="number"
            min="1"
            :max="form.type === 'percent' ? 100 : undefined"
            dir="ltr"
          />
        </div>
        <div v-if="form.type === 'percent'" class="loyalty-field">
          <label>سقف مبلغ تخفیف (تومان)</label>
          <UiInput v-model.number="form.max_discount" type="number" min="1" dir="ltr" placeholder="اختیاری" />
        </div>
        <div class="loyalty-field">
          <label>حداقل سفارش (تومان)</label>
          <UiInput v-model.number="form.min_order" type="number" min="0" dir="ltr" />
        </div>
        <div class="loyalty-field">
          <label>سقف کل استفاده</label>
          <UiInput v-model.number="form.limit" type="number" min="1" dir="ltr" placeholder="نامحدود" />
        </div>
        <div class="loyalty-field">
          <label>سقف هر مشتری</label>
          <UiInput v-model.number="form.per_customer_limit" type="number" min="1" dir="ltr" />
        </div>
        <div class="loyalty-field">
          <label>شروع اعتبار</label>
          <UiInput v-model="form.starts_at" type="date" dir="ltr" />
        </div>
        <div class="loyalty-field">
          <label>پایان اعتبار</label>
          <UiInput v-model="form.ends_at" type="date" dir="ltr" />
        </div>
        <div v-if="previewText" class="loyalty-preview coupon-preview loyalty-field--full">
          <strong>پیش‌نمایش:</strong> {{ previewText }}
        </div>
      </form>

      <template #footer>
        <UiButton type="button" ghost :disabled="processing" @click="closeFormModal">انصراف</UiButton>
        <UiButton type="submit" form="coupon-form" :disabled="processing">
          {{ editingId ? 'ذخیره تغییرات' : 'ایجاد کد' }}
        </UiButton>
      </template>
    </LoyaltyDrawer>

    <LoyaltyDrawer
      v-model="smsModal.open"
      chip="پیامک"
      :title="`ارسال کد ${smsModal.coupon?.code || ''}`"
      subtitle="مخاطب را انتخاب کنید؛ هزینه از اعتبار پیامکی کم می‌شود."
      width="lg"
      @close="closeSmsModal"
    >
      <form id="coupon-sms-form" class="sms-form" @submit.prevent="sendCouponSms">
        <div class="sms-audience-grid">
          <LoyaltyAudienceFields
            v-model:audience="smsForm.audience"
            v-model:audience-rules="smsForm.audience_rules"
            :tiers="tiers"
            :customers="customers"
            :settings-href="settingsUrl"
          />
        </div>

        <div class="loyalty-field">
          <label>متن پیامک</label>
          <textarea
            v-model="smsForm.sms_message"
            rows="4"
            class="loyalty-textarea"
            placeholder="سلام %name%، کد تخفیف شما: %code%"
          ></textarea>
          <div class="sms-cost-box" :class="{ warn: !hasEnoughCredit }">
            <div>
              <strong>{{ formatNumber(estimatedRecipients) }}</strong>
              <span>گیرنده</span>
            </div>
            <div>
              <strong>{{ formatNumber(estimatedCost) }}</strong>
              <span>پیامک مصرفی</span>
            </div>
            <div>
              <strong>{{ formatNumber(liveBalance) }}</strong>
              <span>موجودی</span>
            </div>
            <p class="sms-counter">{{ formatNumber(charCount) }} کاراکتر · حدود {{ formatNumber(segmentCount) }} پیامک برای هر نفر</p>
            <p class="loyalty-hint">متغیرها: %name% ، %code% ، %points% ، %referral%</p>
            <p v-if="!hasEnoughCredit" class="sms-credit-warn">
              اعتبار کافی نیست.
              <a :href="rechargeUrl">شارژ اعتبار پیامکی</a>
            </p>
          </div>
        </div>
      </form>

      <template #footer>
        <UiButton type="button" ghost :disabled="smsProcessing" @click="closeSmsModal">انصراف</UiButton>
        <UiButton
          type="submit"
          form="coupon-sms-form"
          :disabled="smsProcessing || !hasEnoughCredit || estimatedRecipients <= 0"
        >
          ارسال و کسر اعتبار
        </UiButton>
      </template>
    </LoyaltyDrawer>

    <UiConfirmModal
      v-model="confirm.open"
      title="حذف کد تخفیف"
      message="آیا از حذف این کوپن مطمئن هستید؟"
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
import { computed, reactive, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError } from '../../../composables/useFlashToast';
import LoyaltyAudienceFields from '../../../components/loyalty/LoyaltyAudienceFields.vue';
import LoyaltyDrawer from '../../../components/loyalty/LoyaltyDrawer.vue';
import LoyaltyShell from '../../../components/loyalty/LoyaltyShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiConfirmModal from '../../../components/ui/UiConfirmModal.vue';
import UiInput from '../../../components/ui/UiInput.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';
import UiToggle from '../../../components/ui/UiToggle.vue';
import { smsCharCount, smsSegmentsFor } from '../../../utils/smsSegments';

const props = defineProps({
  restaurants: Array,
  restaurantId: [Number, String, null],
  coupons: { type: Array, default: () => [] },
  tiers: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({ total: 0, active: 0, used: 0 }) },
  smsBalance: { type: Number, default: 0 },
  charsPerUnit: { type: Number, default: 64 },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const shellRef = ref(null);
const processing = ref(false);
const smsProcessing = ref(false);
const search = ref('');
const editingId = ref(null);

const emptyForm = () => ({
  restaurant_id: props.restaurantId,
  title: '',
  code: '',
  type: 'percent',
  value: 10,
  max_discount: null,
  min_order: 0,
  limit: null,
  per_customer_limit: 1,
  starts_at: '',
  ends_at: '',
  active: true,
});

const form = reactive(emptyForm());
const formModal = reactive({ open: false });
const confirm = reactive({ open: false, coupon: null });
const smsModal = reactive({ open: false, coupon: null });
const smsForm = reactive({
  audience: 'selected',
  audience_rules: { customer_ids: [] },
  sms_message: '',
});

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n || 0);
const formatValue = (c) => (c.type === 'percent' ? `${formatNumber(c.value)}٪` : `${formatNumber(c.value)} تومان`);

const liveBalance = computed(() => {
  const shared = page.props.value?.smsCredit?.balance;
  return shared !== undefined && shared !== null ? Number(shared) : Number(props.smsBalance || 0);
});
const rechargeUrl = computed(() => page.props.value?.smsCredit?.rechargeUrl || routeFn('sms-credit.index'));
const settingsUrl = computed(() => {
  const href = routeFn('loyalty.settings');
  if (!props.restaurantId) return href;
  if (String(href).includes('restaurant_id=')) return href;
  const join = String(href).includes('?') ? '&' : '?';
  return `${href}${join}restaurant_id=${props.restaurantId}`;
});

const filteredCoupons = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return props.coupons;
  return props.coupons.filter((c) =>
    String(c.code || '').toLowerCase().includes(q)
    || String(c.title || '').toLowerCase().includes(q),
  );
});

const previewText = computed(() => {
  if (!form.code && !form.value) return '';
  const code = (form.code || 'کد').toUpperCase();
  const valuePart = form.type === 'percent'
    ? `${formatNumber(form.value)}٪ تخفیف`
    : `${formatNumber(form.value)} تومان تخفیف`;
  const maxPart = form.type === 'percent' && form.max_discount
    ? ` (سقف ${formatNumber(form.max_discount)} تومان)`
    : '';
  const minPart = form.min_order > 0 ? `، حداقل سفارش ${formatNumber(form.min_order)} تومان` : '';
  const limitPart = form.limit ? `، سقف کل ${formatNumber(form.limit)} بار` : '';
  const datePart = form.starts_at || form.ends_at
    ? `، اعتبار ${form.starts_at || '…'} تا ${form.ends_at || '…'}`
    : '';
  return `${code}: ${valuePart}${maxPart}${minPart}${limitPart}${datePart}`;
});

const personalizedPreview = computed(() => {
  const code = smsModal.coupon?.code || 'CODE';
  return String(smsForm.sms_message || '')
    .replaceAll('%name%', 'مشتری')
    .replaceAll('%points%', '120')
    .replaceAll('%referral%', 'ABC')
    .replaceAll('%code%', code);
});

const charCount = computed(() => smsCharCount(personalizedPreview.value));
const segmentCount = computed(() => smsSegmentsFor(personalizedPreview.value, props.charsPerUnit));

const estimatedRecipients = computed(() => {
  const list = props.customers || [];
  const audience = smsForm.audience;
  const rules = smsForm.audience_rules || {};

  if (audience === 'selected') {
    return (rules.customer_ids || []).length;
  }
  if (audience === 'tier') {
    const ids = new Set((rules.tier_ids || []).map(Number));
    return list.filter((c) => ids.has(Number(c.tier_id))).length;
  }
  if (audience === 'recent' || audience === 'inactive') {
    const days = Number(rules.days) || 30;
    const cutoff = Date.now() - days * 86400000;
    return list.filter((c) => {
      const ts = c.last_order_at ? Date.parse(c.last_order_at) : 0;
      if (audience === 'recent') return ts >= cutoff;
      return !ts || ts < cutoff;
    }).length;
  }
  return list.length || 0;
});

const estimatedCost = computed(() => segmentCount.value * Number(estimatedRecipients.value || 0));
const hasEnoughCredit = computed(() => {
  if (liveBalance.value <= 0) return false;
  if (estimatedCost.value <= 0) return liveBalance.value > 0;
  return liveBalance.value >= estimatedCost.value;
});

const toast = (type, message) => shellRef.value?.showToast?.(type, message);

const statusText = (c) => {
  if (!c.active) return 'غیرفعال';
  if (!c.is_valid_now) return 'خارج از بازه';
  return 'فعال';
};

const validityLabel = (c) => {
  if (c.starts_at && c.ends_at) return `${c.starts_at} تا ${c.ends_at}`;
  if (c.starts_at) return `از ${c.starts_at}`;
  if (c.ends_at) return `تا ${c.ends_at}`;
  return '';
};

const resetForm = () => {
  editingId.value = null;
  Object.assign(form, emptyForm());
};

const closeFormModal = () => {
  formModal.open = false;
  resetForm();
};

const closeSmsModal = () => {
  smsModal.open = false;
  smsModal.coupon = null;
};

const openCreate = () => {
  resetForm();
  formModal.open = true;
};

const generateCode = () => {
  const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  let code = '';
  for (let i = 0; i < 8; i += 1) {
    code += alphabet[Math.floor(Math.random() * alphabet.length)];
  }
  form.code = code;
};

const applyTemplate = (key) => {
  const keepOpen = formModal.open;
  resetForm();
  formModal.open = keepOpen;
  if (key === 'welcome') {
    form.title = 'خوش‌آمدگویی';
    form.code = 'WELCOME10';
    form.type = 'percent';
    form.value = 10;
    form.max_discount = 50000;
    form.min_order = 150000;
    form.per_customer_limit = 1;
  } else if (key === 'flash') {
    form.title = 'تخفیف فلش';
    form.code = 'FLASH50';
    form.type = 'fixed';
    form.value = 50000;
    form.min_order = 200000;
    form.limit = 100;
    form.per_customer_limit = 1;
    const end = new Date();
    end.setDate(end.getDate() + 3);
    form.ends_at = end.toISOString().slice(0, 10);
  } else if (key === 'vip') {
    form.title = 'ویژه مشتریان وفادار';
    form.code = 'VIP20';
    form.type = 'percent';
    form.value = 20;
    form.max_discount = 150000;
    form.min_order = 300000;
    form.per_customer_limit = 2;
  }
};

const payloadFromForm = () => ({
  restaurant_id: props.restaurantId,
  title: form.title || null,
  code: form.code,
  type: form.type,
  value: form.value,
  max_discount: form.type === 'percent' ? (form.max_discount || null) : null,
  min_order: form.min_order || 0,
  limit: form.limit || null,
  per_customer_limit: form.per_customer_limit || 1,
  starts_at: form.starts_at || null,
  ends_at: form.ends_at || null,
  active: form.active,
});

const submitForm = () => {
  if (processing.value) return;
  if (!String(form.code || '').trim()) {
    toast('error', 'کد تخفیف را وارد کنید.');
    return;
  }
  processing.value = true;
  const payload = payloadFromForm();

  if (editingId.value) {
    Inertia.put(routeFn('loyalty.coupons.update', { coupon: editingId.value }), payload, {
      onSuccess: () => closeFormModal(),
      onError: (errors) => toast('error', firstFormError(errors) || 'به‌روزرسانی کوپن ناموفق بود.'),
      onFinish: () => { processing.value = false; },
    });
    return;
  }

  Inertia.post(routeFn('loyalty.coupons.store'), payload, {
    onSuccess: () => closeFormModal(),
    onError: (errors) => toast('error', firstFormError(errors) || 'ایجاد کوپن ناموفق بود.'),
    onFinish: () => { processing.value = false; },
  });
};

const startEdit = (coupon) => {
  editingId.value = coupon.id;
  Object.assign(form, {
    restaurant_id: props.restaurantId,
    title: coupon.title || '',
    code: coupon.code || '',
    type: coupon.type || 'percent',
    value: coupon.value,
    max_discount: coupon.max_discount,
    min_order: coupon.min_order || 0,
    limit: coupon.limit,
    per_customer_limit: coupon.per_customer_limit || 1,
    starts_at: coupon.starts_at || '',
    ends_at: coupon.ends_at || '',
    active: !!coupon.active,
  });
  formModal.open = true;
};

const toggleActive = (coupon, active) => {
  Inertia.put(routeFn('loyalty.coupons.update', { coupon: coupon.id }), {
    code: coupon.code,
    title: coupon.title,
    type: coupon.type,
    value: coupon.value,
    max_discount: coupon.max_discount,
    min_order: coupon.min_order,
    limit: coupon.limit,
    per_customer_limit: coupon.per_customer_limit,
    starts_at: coupon.starts_at,
    ends_at: coupon.ends_at,
    active,
  }, {
    onError: (errors) => toast('error', firstFormError(errors) || 'به‌روزرسانی کوپن ناموفق بود.'),
  });
};

const openDelete = (coupon) => {
  confirm.coupon = coupon;
  confirm.open = true;
};

const confirmDelete = () => {
  if (!confirm.coupon) return;
  Inertia.delete(routeFn('loyalty.coupons.destroy', { coupon: confirm.coupon.id }), {
    onError: (errors) => toast('error', firstFormError(errors) || 'حذف کوپن ناموفق بود.'),
  });
  confirm.coupon = null;
};

const copyCode = async (code) => {
  try {
    await navigator.clipboard.writeText(code);
    toast('success', 'کد کپی شد.');
  } catch {
    toast('error', 'کپی کد ناموفق بود.');
  }
};

const openSms = (coupon) => {
  smsModal.coupon = coupon;
  smsModal.open = true;
  smsForm.audience = props.customers.length ? 'selected' : 'all';
  smsForm.audience_rules = props.customers.length ? { customer_ids: [] } : {};
  smsForm.sms_message = `سلام %name%، کد تخفیف ویژه شما: %code%\nدر سفارش بعدی از منوی دیجیتال استفاده کنید.`;
};

const buildAudienceRules = () => {
  if (smsForm.audience === 'tier') {
    return { tier_ids: (smsForm.audience_rules?.tier_ids || []).map(Number) };
  }
  if (smsForm.audience === 'selected') {
    return { customer_ids: (smsForm.audience_rules?.customer_ids || []).map(Number) };
  }
  if (smsForm.audience === 'recent' || smsForm.audience === 'inactive') {
    return { days: Number(smsForm.audience_rules?.days) || 30 };
  }
  return {};
};

const sendCouponSms = () => {
  if (smsProcessing.value || !smsModal.coupon) return;

  if (smsForm.audience === 'selected' && !(smsForm.audience_rules?.customer_ids || []).length) {
    toast('error', 'حداقل یک مشتری را انتخاب کنید.');
    return;
  }
  if (smsForm.audience === 'tier' && !(smsForm.audience_rules?.tier_ids || []).length) {
    toast('error', 'حداقل یک سطح را انتخاب کنید.');
    return;
  }
  if (!hasEnoughCredit.value) {
    toast('error', 'اعتبار کافی نیست.');
    return;
  }
  if (estimatedRecipients.value <= 0) {
    toast('error', 'مخاطبی برای ارسال پیدا نشد.');
    return;
  }

  smsProcessing.value = true;
  Inertia.post(routeFn('loyalty.coupons.sms', { coupon: smsModal.coupon.id }), {
    sms_message: smsForm.sms_message,
    audience: smsForm.audience,
    audience_rules: buildAudienceRules(),
  }, {
    onSuccess: () => closeSmsModal(),
    onError: (errors) => toast('error', firstFormError(errors) || 'ارسال پیامک ناموفق بود.'),
    onFinish: () => { smsProcessing.value = false; },
  });
};

watch(() => props.restaurantId, () => {
  closeFormModal();
  closeSmsModal();
});
</script>

<style scoped>
.coupon-list-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem 1rem 0;
  flex-wrap: wrap;
}

.coupon-list-head h3 {
  margin: 0;
}

.coupon-search {
  max-width: 240px;
}

.coupon-list {
  display: grid;
  gap: 0;
  padding: 0.5rem 0;
}

.coupon-item {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem;
  border-bottom: 1px solid color-mix(in srgb, var(--panel-border, #e2e8f0) 80%, transparent);
}

.coupon-item:last-child {
  border-bottom: 0;
}

.coupon-item--off {
  opacity: 0.72;
}

.coupon-item__main {
  min-width: 0;
  display: grid;
  gap: 0.45rem;
}

.coupon-item__code-wrap {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0.55rem;
}

.coupon-item__code {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border: 0;
  background: transparent;
  color: var(--text-main, #0f172a);
  font-weight: 700;
  font-size: 1.05rem;
  letter-spacing: 0.04em;
  direction: ltr;
  cursor: pointer;
  padding: 0;
}

.coupon-item__code i {
  opacity: 0.55;
  font-size: 0.95rem;
}

.coupon-item__title {
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
}

.coupon-item__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem 0.85rem;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
}

.coupon-item__side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.55rem;
  flex-shrink: 0;
}

.coupon-item__actions {
  display: flex;
  gap: 0.15rem;
}

.coupon-modal-card {
  width: min(560px, 100%);
  max-height: min(90vh, 760px);
  overflow: auto;
  padding: 1.25rem !important;
  display: grid;
  gap: 0.9rem;
}

.coupon-modal-hint {
  margin: -0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
  line-height: 1.55;
}

.coupon-templates {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.coupon-chip {
  border: 1px solid color-mix(in srgb, var(--panel-border, #e2e8f0) 90%, transparent);
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 28%, transparent);
  color: var(--text-main, #0f172a);
  border-radius: 999px;
  padding: 0.35rem 0.75rem;
  font-size: 0.8rem;
  cursor: pointer;
}

.coupon-chip:hover {
  border-color: color-mix(in srgb, var(--brand-500, #0f766e) 40%, transparent);
}

.coupon-code-row {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 0.4rem;
  align-items: center;
}

.coupon-preview {
  margin: 0;
}

.sms-form {
  display: grid;
  gap: 0.85rem;
}

.sms-audience-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 160px), 1fr));
  gap: 0.75rem;
  align-items: end;
}

.sms-cost-box {
  margin-top: 0.55rem;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.55rem 0.75rem;
  padding: 0.85rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: rgba(248, 250, 252, 0.7);
}

.sms-cost-box.warn {
  border-color: rgba(245, 158, 11, 0.35);
  background: rgba(255, 251, 235, 0.75);
}

.sms-cost-box > div {
  display: grid;
  gap: 0.15rem;
}

.sms-cost-box strong {
  font-size: 1.1rem;
}

.sms-cost-box span,
.sms-counter,
.loyalty-hint {
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
}

.sms-counter,
.loyalty-hint,
.sms-credit-warn {
  grid-column: 1 / -1;
  margin: 0;
}

.sms-credit-warn {
  font-size: 0.88rem;
  color: #b45309;
}

.sms-credit-warn a {
  color: #e32652;
  margin-right: 0.35rem;
}

@media (max-width: 720px) {
  .coupon-item {
    flex-direction: column;
  }

  .coupon-item__side {
    align-items: flex-start;
    flex-direction: row;
    flex-wrap: wrap;
  }

  .coupon-search {
    max-width: none;
    width: 100%;
  }

  .sms-cost-box {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
