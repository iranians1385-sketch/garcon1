<template>
  <div class="sms-credit-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />
    <div class="service-line-notice" role="status">
      <i class="bx bx-gift" aria-hidden="true"></i>
      <span>
        <strong>خط خدماتی رند برای شما رایگان است</strong>
        <small>هزینه‌ای بابت خط ارسال دریافت نمی‌شود؛ فقط بابت تعداد پیامک‌های ارسالی اعتبار مصرف می‌شود.</small>
      </span>
    </div>
    <SmsCreditSteps />

    <div class="recharge-layout">
      <SmsCreditPlanGrid
        :packages="packages"
        :selected-id="selectedPackage?.id"
        :recommended-id="recommendedId"
        :pending-ids="pendingIds"
        :chars-per-unit="charsPerUnit"
        :initial-interval="initialInterval"
        @select="selectPackage"
      />
      <SmsCreditSummaryPanel
        :pack="selectedPackage"
        :balance="liveBalance"
        :packages="packages"
        :pending="isSelectedPending"
        :loyalty-url="route('loyalty.sms')"
        @continue="openRequestSheet"
      />
    </div>

    <SmsCreditHistory :requests="requests" :ledger="ledger" />
    <SmsCreditRequestSheet
      v-model="sheetOpen"
      :pack="selectedPackage"
      :balance="liveBalance"
      :processing="processing"
      @submit="submitRequest"
    />
  </div>
</template>

<script>
import AppLayout from '../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';
import { useToast } from '../../composables/useToast';
import SmsCreditHistory from '../../components/sms/SmsCreditHistory.vue';
import SmsCreditPlanGrid from '../../components/sms/SmsCreditPlanGrid.vue';
import SmsCreditRequestSheet from '../../components/sms/SmsCreditRequestSheet.vue';
import SmsCreditSteps from '../../components/sms/SmsCreditSteps.vue';
import SmsCreditSummaryPanel from '../../components/sms/SmsCreditSummaryPanel.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';

const props = defineProps({
  balance: { type: Number, default: 0 },
  charsPerUnit: { type: Number, default: 64 },
  threshold: { type: Number, default: 400 },
  packages: { type: Array, default: () => [] },
  requests: { type: Array, default: () => [] },
  ledger: { type: Array, default: () => [] },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const sharedCredit = computed(() => page.props.value?.smsCredit || {});
const liveBalance = computed(() => {
  const shared = sharedCredit.value.balance;
  return shared !== undefined && shared !== null ? Number(shared) : Number(props.balance || 0);
});
const isLow = computed(() => sharedCredit.value.low ?? (liveBalance.value > 0 && liveBalance.value <= props.threshold));
const isDepleted = computed(() => sharedCredit.value.depleted ?? liveBalance.value <= 0);
const pendingRequests = computed(() => props.requests.filter((row) => row.status === 'pending'));
const pendingIds = computed(() => pendingRequests.value.map((row) => Number(row.package_id)));

const unitPrice = (pack) => Math.round(Number(pack?.price || 0) / Math.max(1, Number(pack?.sms_count || 0)));
const initialInterval = computed(() => (
  (isDepleted.value || isLow.value) && props.packages.some((pack) => pack.interval === 'annual')
    ? 'annual'
    : (props.packages.some((pack) => pack.interval === 'monthly') ? 'monthly' : 'annual')
));
const initialCandidates = computed(() => props.packages.filter(
  (pack) => pack.interval === initialInterval.value && !pendingIds.value.includes(Number(pack.id)),
));
const recommendedId = computed(() => {
  const candidates = initialCandidates.value.length ? initialCandidates.value : props.packages;
  const badged = candidates.find((pack) => pack.badge);
  return badged?.id ?? [...candidates].sort((a, b) => unitPrice(a) - unitPrice(b))[0]?.id ?? null;
});
const selectedPackage = ref(
  props.packages.find((pack) => Number(pack.id) === Number(recommendedId.value))
  || props.packages.find((pack) => !pendingIds.value.includes(Number(pack.id)))
  || null,
);
const isSelectedPending = computed(() => selectedPackage.value && pendingIds.value.includes(Number(selectedPackage.value.id)));
const sheetOpen = ref(false);
const processing = ref(false);

const selectPackage = (pack) => { selectedPackage.value = pack; };
const openRequestSheet = () => {
  if (!selectedPackage.value || isSelectedPending.value) return;
  sheetOpen.value = true;
};
const submitRequest = (userNote) => {
  if (!selectedPackage.value || processing.value) return;
  processing.value = true;
  Inertia.post(route('sms-credit.request'), {
    package_id: selectedPackage.value.id,
    user_note: userNote || null,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      sheetOpen.value = false;
      showToast('success', 'درخواست شارژ ثبت شد و برای پشتیبانی ارسال شد.');
    },
    onError: (errors) => showToast('error', firstFormError(errors) || 'ثبت درخواست ناموفق بود.'),
    onFinish: () => { processing.value = false; },
  });
};
</script>

<style scoped>
.sms-credit-page{display:grid;gap:1rem;width:100%;max-width:1180px;margin:0 auto;min-width:0;box-sizing:border-box}
.service-line-notice{display:flex;align-items:flex-start;gap:.65rem;padding:.85rem 1rem;border:1px solid #bbf7d0;border-radius:10px;background:linear-gradient(135deg,rgba(240,253,244,.95),rgba(220,252,231,.55));color:#166534;min-width:0;box-sizing:border-box}
.service-line-notice>i{flex:0 0 auto;font-size:1.35rem;margin-top:.05rem}
.service-line-notice span{display:grid;gap:.18rem;min-width:0}
.service-line-notice strong{font-size:.78rem;line-height:1.6}
.service-line-notice small{color:#15803d;font-size:.64rem;line-height:1.7}
.recharge-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,315px);align-items:start;gap:1rem;width:100%;min-width:0}
.recharge-layout > *{min-width:0;width:100%}
@media(max-width:920px){.recharge-layout{grid-template-columns:1fr}}
@media(max-width:680px){.sms-credit-page{gap:.85rem}.service-line-notice{padding:.75rem .85rem}}

.app-shell[data-theme='dark'] .service-line-notice{
  border-color:rgba(52,211,153,.35);
  background:linear-gradient(135deg,rgba(16,185,129,.16),rgba(6,95,70,.12));
  color:#6ee7b7;
}
.app-shell[data-theme='dark'] .service-line-notice small{color:#86efac}
</style>
