<template>
  <LoyaltyShell
    ref="shellRef"
    :title="labels.sms || 'پیامک گروهی'"
    subtitle="ارسال هدفمند به اعضای باشگاه با کسر از اعتبار پیامکی"
    :restaurants="restaurants"
    :restaurant-id="restaurantId"
    :labels="labels"
    filter-route="loyalty.sms"
  >
    <template #actions>
      <a v-if="restaurantId" :href="rechargeUrl" class="loyalty-cta-secondary">
        <i class="bx bx-wallet"></i>
        موجودی {{ formatNumber(liveBalance) }}
      </a>
      <UiButton v-if="restaurantId" type="button" class="loyalty-cta" @click="openCompose">
        <i class="bx bx-send"></i>
        ارسال پیامک گروهی
      </UiButton>
    </template>

    <div v-if="restaurantId" class="loyalty-kpi-grid">
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--customers"><i class="bx bx-group"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">اعضای باشگاه</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(stats.members) }}</strong>
        </div>
      </UiCard>
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--active"><i class="bx bx-check-circle"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">ارسال‌شده</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(stats.sent) }}</strong>
        </div>
      </UiCard>
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--redeemed"><i class="bx bx-error-circle"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">ناموفق</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(stats.failed) }}</strong>
        </div>
      </UiCard>
      <UiCard class="loyalty-kpi-card">
        <div class="loyalty-kpi-icon loyalty-kpi-icon--issued"><i class="bx bx-wallet"></i></div>
        <div class="loyalty-kpi-content">
          <span class="loyalty-kpi-label">اعتبار پیامک</span>
          <strong class="loyalty-kpi-value">{{ formatNumber(liveBalance) }}</strong>
        </div>
      </UiCard>
    </div>

    <UiCard v-if="!restaurantId" class="loyalty-table-card">
      <div class="loyalty-empty-state">
        <i class="bx bx-store"></i>
        <p>ابتدا مجموعه را انتخاب کنید.</p>
      </div>
    </UiCard>

    <template v-else>
      <div class="sms-layout">
        <UiCard class="loyalty-table-card sms-panel">
          <div class="sms-panel__head">
            <div>
              <h3>آخرین ارسال‌ها</h3>
              <p class="sms-panel__hint">وضعیت واقعی هر پیامک پس از ارسال</p>
            </div>
            <div class="sms-status-filters">
              <button
                v-for="opt in statusFilters"
                :key="opt.value"
                type="button"
                class="sms-filter-chip"
                :class="{ active: logFilter === opt.value }"
                @click="logFilter = opt.value"
              >
                {{ opt.label }}
              </button>
            </div>
          </div>

          <div v-if="filteredLogs.length" class="sms-log-list">
            <article v-for="log in filteredLogs" :key="log.id" class="sms-log-item">
              <div class="sms-log-item__top">
                <span class="mono sms-log-item__phone">{{ log.phone }}</span>
                <span class="loyalty-status-chip" :class="statusClass(log.status)">
                  {{ statusLabel(log.status) }}
                </span>
              </div>
              <p class="sms-log-item__msg">{{ log.message }}</p>
              <div class="sms-log-item__meta">
                <span>{{ log.created_at || '—' }}</span>
                <span v-if="log.error" class="sms-log-item__error">{{ log.error }}</span>
              </div>
            </article>
          </div>

          <div v-else class="loyalty-empty-state">
            <i class="bx bx-message-detail"></i>
            <p v-if="logFilter !== 'all'">ارسالی با این وضعیت نیست.</p>
            <p v-else>هنوز پیامکی ارسال نشده. با «ارسال جدید» شروع کنید.</p>
            <UiButton v-if="logFilter === 'all'" type="button" class="loyalty-cta" @click="openCompose">
              <i class="bx bx-send"></i>
              ارسال پیامک گروهی
            </UiButton>
          </div>
        </UiCard>

        <UiCard class="loyalty-section-card sms-side">
          <h3>کمپین‌های اخیر</h3>
          <p class="sms-panel__hint">هر ارسال گروهی به‌عنوان یک کمپین ثبت می‌شود.</p>

          <div v-if="campaigns.length" class="sms-campaign-list">
            <div v-for="c in campaigns" :key="c.id" class="sms-campaign-item">
              <div class="sms-campaign-item__title">{{ c.title }}</div>
              <div class="sms-campaign-item__meta">
                <span>{{ audienceLabel(c.audience) }}</span>
                <span>{{ c.sms_sent_at || c.created_at || '—' }}</span>
              </div>
            </div>
          </div>
          <div v-else class="sms-side-empty">
            هنوز کمپین پیامکی ثبت نشده است.
          </div>

          <a :href="rechargeUrl" class="loyalty-cta-secondary sms-recharge-cta">
            <i class="bx bx-plus-circle"></i>
            شارژ اعتبار پیامکی
          </a>
        </UiCard>
      </div>
    </template>

    <LoyaltyDrawer
      v-model="compose.open"
      chip="ارسال"
      title="ارسال پیامک گروهی"
      subtitle="مخاطب را دقیق انتخاب کنید؛ فقط برای گیرنده‌های واقعی از اعتبار کم می‌شود."
      width="lg"
      @close="closeCompose"
    >
      <form id="loyalty-sms-form" class="sms-compose" @submit.prevent="requestSend">
        <div class="loyalty-field">
          <label>عنوان داخلی</label>
          <UiInput v-model="form.title" placeholder="مثلاً یادآوری امتیاز هفته" />
        </div>

        <div class="sms-templates">
          <button type="button" class="coupon-chip" @click="applyTemplate('points')">یادآوری امتیاز</button>
          <button type="button" class="coupon-chip" @click="applyTemplate('invite')">دعوت به سفارش</button>
          <button type="button" class="coupon-chip" @click="applyTemplate('thanks')">تشکر از خرید</button>
        </div>

        <div class="sms-audience-block">
          <LoyaltyAudienceFields
            v-model:audience="form.audience"
            v-model:audience-rules="form.audience_rules"
            :tiers="tiers"
            :customers="customers"
            :settings-href="settingsUrl"
          />
        </div>

        <div class="loyalty-field">
          <label>متن پیامک</label>
          <textarea
            ref="messageRef"
            v-model="form.sms_message"
            rows="5"
            class="loyalty-textarea"
            maxlength="500"
            placeholder="سلام %name%، موجودی امتیاز شما %points% است."
          ></textarea>
          <div class="sms-var-row">
            <button v-for="token in tokens" :key="token" type="button" class="sms-var-chip" @click="insertToken(token)">
              {{ token }}
            </button>
          </div>
        </div>

        <div class="sms-cost-box" :class="{ warn: !hasEnoughCredit, ready: hasEnoughCredit && estimatedRecipients > 0 }">
          <div>
            <strong>{{ formatNumber(estimatedRecipients) }}</strong>
            <span>گیرنده</span>
          </div>
          <div>
            <strong>{{ formatNumber(segmentCount) }}</strong>
            <span>پیامک / نفر</span>
          </div>
          <div>
            <strong>{{ formatNumber(estimatedCost) }}</strong>
            <span>هزینه کل</span>
          </div>
          <div>
            <strong>{{ formatNumber(liveBalance) }}</strong>
            <span>موجودی</span>
          </div>
          <p class="sms-counter">
            {{ formatNumber(charCount) }} کاراکتر
            <span v-if="estimatedRecipients <= 0"> · مخاطبی انتخاب نشده</span>
            <span v-else-if="!hasEnoughCredit"> · اعتبار کافی نیست</span>
            <span v-else> · آماده ارسال</span>
          </p>
          <p v-if="!hasEnoughCredit" class="sms-credit-warn">
            <a :href="rechargeUrl">شارژ اعتبار پیامکی</a>
          </p>
          <p v-if="messagePreview" class="sms-preview-line">
            <strong>نمونه:</strong> {{ messagePreview }}
          </p>
        </div>
      </form>

      <template #footer>
        <UiButton type="button" ghost :disabled="processing" @click="closeCompose">انصراف</UiButton>
        <UiButton type="submit" form="loyalty-sms-form" :disabled="processing || !canSubmit">
          ارسال و کسر اعتبار
        </UiButton>
      </template>
    </LoyaltyDrawer>

    <UiConfirmModal
      v-model="confirmSend.open"
      title="تأیید ارسال گروهی"
      :message="confirmSend.message"
      confirm-text="ارسال شود"
      cancel-text="انصراف"
      @confirm="doSend"
    />
  </LoyaltyShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, nextTick, reactive, ref } from 'vue';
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
import { smsCharCount, smsSegmentsFor } from '../../../utils/smsSegments';

const props = defineProps({
  restaurants: Array,
  restaurantId: [Number, String, null],
  logs: { type: Array, default: () => [] },
  campaigns: { type: Array, default: () => [] },
  tiers: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({ members: 0, sent: 0, failed: 0, pending: 0, campaigns: 0 }) },
  smsBalance: { type: Number, default: 0 },
  charsPerUnit: { type: Number, default: 64 },
  audienceCount: { type: Number, default: 0 },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const shellRef = ref(null);
const messageRef = ref(null);
const processing = ref(false);
const logFilter = ref('all');
const compose = reactive({ open: false });
const confirmSend = reactive({ open: false, message: '' });

const tokens = ['%name%', '%points%', '%referral%'];

const statusFilters = [
  { value: 'all', label: 'همه' },
  { value: 'sent', label: 'موفق' },
  { value: 'failed', label: 'ناموفق' },
  { value: 'pending', label: 'در صف' },
];

const settingsUrl = computed(() => {
  const href = routeFn('loyalty.settings');
  if (!props.restaurantId) return href;
  if (String(href).includes('restaurant_id=')) return href;
  const join = String(href).includes('?') ? '&' : '?';
  return `${href}${join}restaurant_id=${props.restaurantId}`;
});

const liveBalance = computed(() => {
  const shared = page.props.value?.smsCredit?.balance;
  return shared !== undefined && shared !== null ? Number(shared) : Number(props.smsBalance || 0);
});
const rechargeUrl = computed(() => page.props.value?.smsCredit?.rechargeUrl || routeFn('sms-credit.index'));

const defaultMessage = 'سلام %name%، موجودی امتیاز شما %points% است.';

const form = reactive({
  restaurant_id: props.restaurantId,
  title: '',
  audience: 'selected',
  audience_rules: { customer_ids: [] },
  sms_message: defaultMessage,
});

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

const filteredLogs = computed(() => {
  if (logFilter.value === 'all') return props.logs;
  if (logFilter.value === 'pending') {
    return props.logs.filter((l) => l.status === 'pending' || l.status === 'queued');
  }
  return props.logs.filter((l) => l.status === logFilter.value);
});

const personalizedPreview = computed(() => String(form.sms_message || '')
  .replaceAll('%name%', 'علی')
  .replaceAll('%points%', '120')
  .replaceAll('%referral%', 'ABC12'));

const charCount = computed(() => smsCharCount(form.sms_message));
const segmentCount = computed(() => smsSegmentsFor(personalizedPreview.value, props.charsPerUnit));
const messagePreview = computed(() => {
  const text = personalizedPreview.value.trim();
  if (!text) return '';
  return text.length > 90 ? `${text.slice(0, 90)}…` : text;
});

const estimatedRecipients = computed(() => {
  const list = props.customers || [];
  const audience = form.audience;
  const rules = form.audience_rules || {};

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
  return Number(props.audienceCount || list.length || 0);
});

const estimatedCost = computed(() => segmentCount.value * Number(estimatedRecipients.value || 0));
const hasEnoughCredit = computed(() => {
  if (liveBalance.value <= 0) return false;
  if (estimatedCost.value <= 0) return liveBalance.value > 0;
  return liveBalance.value >= estimatedCost.value;
});

const canSubmit = computed(() => (
  hasEnoughCredit.value
  && estimatedRecipients.value > 0
  && String(form.title || '').trim()
  && String(form.sms_message || '').trim()
));

const statusLabel = (status) => ({
  queued: 'در صف',
  sent: 'ارسال‌شده',
  failed: 'ناموفق',
  pending: 'در انتظار',
}[status] || status);

const statusClass = (status) => {
  if (status === 'sent' || status === 'success') return 'loyalty-status-chip--active';
  if (status === 'failed') return 'loyalty-status-chip--failed';
  return 'loyalty-status-chip--queued';
};

const audienceLabel = (audience) => ({
  all: 'همه',
  selected: 'افراد انتخابی',
  tier: 'بر اساس سطح',
  recent: 'خرید اخیر',
  inactive: 'غیرفعال',
}[audience] || audience);

const resetForm = () => {
  form.restaurant_id = props.restaurantId;
  form.title = '';
  form.audience = props.customers.length ? 'selected' : 'all';
  form.audience_rules = props.customers.length ? { customer_ids: [] } : {};
  form.sms_message = defaultMessage;
};

const openCompose = () => {
  resetForm();
  compose.open = true;
};

const closeCompose = () => {
  compose.open = false;
};

const applyTemplate = (key) => {
  if (key === 'points') {
    form.title = 'یادآوری امتیاز';
    form.sms_message = 'سلام %name%، موجودی امتیاز شما %points% است. با سفارش بعدی می‌توانید امتیازتان را استفاده کنید.';
  } else if (key === 'invite') {
    form.title = 'دعوت به سفارش';
    form.sms_message = 'سلام %name%، منتظر دیدنتان هستیم. همین حالا از منوی دیجیتال سفارش دهید.';
  } else if (key === 'thanks') {
    form.title = 'تشکر از خرید';
    form.sms_message = 'سلام %name%، از خریدتان ممنونیم. امتیاز فعلی شما %points% است.';
  }
};

const insertToken = async (token) => {
  const el = messageRef.value;
  const current = String(form.sms_message || '');
  if (!el || typeof el.selectionStart !== 'number') {
    form.sms_message = `${current}${token}`;
    return;
  }
  const start = el.selectionStart;
  const end = el.selectionEnd;
  form.sms_message = `${current.slice(0, start)}${token}${current.slice(end)}`;
  await nextTick();
  const pos = start + token.length;
  el.focus();
  el.setSelectionRange(pos, pos);
};

const buildAudienceRules = () => {
  if (form.audience === 'tier') {
    return { tier_ids: (form.audience_rules?.tier_ids || []).map(Number) };
  }
  if (form.audience === 'selected') {
    return { customer_ids: (form.audience_rules?.customer_ids || []).map(Number) };
  }
  if (form.audience === 'recent' || form.audience === 'inactive') {
    return { days: Number(form.audience_rules?.days) || 30 };
  }
  return {};
};

const validateBeforeSend = () => {
  if (!String(form.title || '').trim()) {
    shellRef.value?.showToast?.('error', 'عنوان داخلی را وارد کنید.');
    return false;
  }
  if (!String(form.sms_message || '').trim()) {
    shellRef.value?.showToast?.('error', 'متن پیامک را وارد کنید.');
    return false;
  }
  if (!hasEnoughCredit.value) {
    shellRef.value?.showToast?.('error', 'اعتبار کافی نیست.');
    return false;
  }
  if (form.audience === 'tier' && !(form.audience_rules?.tier_ids || []).length) {
    shellRef.value?.showToast?.('error', 'حداقل یک سطح را انتخاب کنید.');
    return false;
  }
  if (form.audience === 'selected' && !(form.audience_rules?.customer_ids || []).length) {
    shellRef.value?.showToast?.('error', 'حداقل یک مشتری را انتخاب کنید.');
    return false;
  }
  if (estimatedRecipients.value <= 0) {
    shellRef.value?.showToast?.('error', 'مخاطبی برای ارسال پیدا نشد.');
    return false;
  }
  return true;
};

const requestSend = () => {
  if (processing.value || !validateBeforeSend()) return;

  if (estimatedRecipients.value >= 20) {
    confirmSend.message = `این پیام برای ${formatNumber(estimatedRecipients.value)} نفر ارسال و حدود ${formatNumber(estimatedCost.value)} پیامک از اعتبار کم می‌شود. ادامه می‌دهید؟`;
    confirmSend.open = true;
    return;
  }

  doSend();
};

const doSend = () => {
  if (processing.value || !validateBeforeSend()) return;

  processing.value = true;
  Inertia.post(routeFn('loyalty.sms.send'), {
    restaurant_id: props.restaurantId,
    title: form.title,
    sms_message: form.sms_message,
    audience: form.audience,
    audience_rules: buildAudienceRules(),
  }, {
    onSuccess: () => {
      closeCompose();
      resetForm();
    },
    onError: (errors) => shellRef.value?.showToast?.('error', firstFormError(errors) || 'ارسال پیامک ناموفق بود.'),
    onFinish: () => { processing.value = false; },
  });
};
</script>

<style scoped>
.sms-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.7fr) minmax(240px, 0.9fr);
  gap: 1rem;
  align-items: start;
}

.sms-panel__head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.85rem;
  padding: 1rem 1rem 0;
  flex-wrap: wrap;
}

.sms-panel__head h3,
.sms-side h3 {
  margin: 0;
}

.sms-panel__hint {
  margin: 0.3rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.84rem;
  line-height: 1.5;
}

.sms-status-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}

.sms-filter-chip,
.coupon-chip,
.sms-var-chip {
  border: 1px solid color-mix(in srgb, var(--panel-border, #e2e8f0) 90%, transparent);
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 28%, transparent);
  color: var(--text-main, #0f172a);
  border-radius: 999px;
  padding: 0.35rem 0.75rem;
  font-size: 0.8rem;
  cursor: pointer;
}

.sms-filter-chip.active {
  background: color-mix(in srgb, var(--brand-500, #0f766e) 14%, transparent);
  border-color: color-mix(in srgb, var(--brand-500, #0f766e) 40%, transparent);
  color: var(--brand-700, #0f766e);
  font-weight: 600;
}

.sms-log-list {
  display: grid;
  gap: 0;
  padding: 0.4rem 0 0.6rem;
}

.sms-log-item {
  display: grid;
  gap: 0.4rem;
  padding: 0.95rem 1rem;
  border-bottom: 1px solid color-mix(in srgb, var(--panel-border, #e2e8f0) 80%, transparent);
}

.sms-log-item:last-child {
  border-bottom: 0;
}

.sms-log-item__top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.sms-log-item__phone {
  font-weight: 700;
  color: var(--text-main, #0f172a);
}

.sms-log-item__msg {
  margin: 0;
  color: var(--text-main, #0f172a);
  font-size: 0.9rem;
  line-height: 1.55;
  overflow-wrap: anywhere;
}

.sms-log-item__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem 0.85rem;
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
}

.sms-log-item__error {
  color: #b91c1c;
}

.sms-side {
  display: grid;
  gap: 0.75rem;
}

.sms-campaign-list {
  display: grid;
  gap: 0.55rem;
}

.sms-campaign-item {
  padding: 0.75rem 0.85rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 22%, transparent);
}

.sms-campaign-item__title {
  font-weight: 600;
  color: var(--text-main, #0f172a);
  overflow-wrap: anywhere;
}

.sms-campaign-item__meta {
  margin-top: 0.35rem;
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  flex-wrap: wrap;
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
}

.sms-side-empty {
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
  line-height: 1.55;
}

.sms-recharge-cta {
  width: 100% !important;
  justify-content: center;
}

.sms-compose {
  display: grid;
  gap: 0.85rem;
}

.sms-templates,
.sms-var-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.sms-audience-block {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.75rem;
}

.sms-cost-box {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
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

.sms-cost-box.ready {
  border-color: color-mix(in srgb, var(--brand-500, #0f766e) 35%, transparent);
  background: color-mix(in srgb, var(--brand-500, #0f766e) 8%, transparent);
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
.sms-preview-line {
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
}

.sms-counter,
.sms-credit-warn,
.sms-preview-line {
  grid-column: 1 / -1;
  margin: 0;
}

.sms-credit-warn {
  font-size: 0.88rem;
  color: #b45309;
}

.sms-credit-warn a {
  color: #e32652;
}

.sms-preview-line strong {
  color: var(--text-main, #0f172a);
}

@media (min-width: 900px) {
  .sms-cost-box {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}

@media (max-width: 960px) {
  .sms-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .sms-cost-box {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
