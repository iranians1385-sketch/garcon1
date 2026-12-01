<template>
  <div class="boost-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <SalesBoostActionStrip />

    <SalesBoostSolutionCards
      :create-url="route('sales-boost.create')"
      :has-restaurant="restaurants.length > 0"
      @request-content="sheetOpen = true"
    />

    <section class="history">
      <header>
        <div><span>پیگیری درخواست‌ها</span><h2>درخواست‌های اخیر</h2></div>
      </header>

      <div v-if="requests.length" class="request-list">
        <article v-for="row in requests" :key="row.id" class="request-card">
          <div class="request-main">
            <div class="request-id">#{{ row.id }}</div>
            <div>
              <strong>{{ row.goal }}</strong>
              <span>{{ row.restaurant || 'مجموعه نامشخص' }} · {{ row.created_at }}</span>
            </div>
          </div>
          <em :class="['solution-badge', row.solution_type]">{{ row.solution_label }}</em>
          <div class="request-stats">
            <template v-if="row.solution_type === 'content_production'">
              <span class="note"><small>توضیحات</small>{{ row.notes || '—' }}</span>
            </template>
            <template v-else>
              <span><small>مخاطب</small>{{ formatNumber(row.audience_count) }}</span>
              <span><small>برآورد</small>{{ formatNumber(row.total_price) }} ت</span>
            </template>
          </div>
          <em :class="['status', row.status]">{{ statusLabel(row.status) }}</em>
        </article>
      </div>
      <div v-else class="empty-state">
        <i class="bx bx-rocket"></i>
        <strong>هنوز درخواستی ثبت نکرده‌اید</strong>
        <p>یکی از راه‌حل‌های بالا را انتخاب کنید تا شروع کنیم.</p>
      </div>
    </section>

    <ContentProductionSheet
      v-model="sheetOpen"
      :restaurants="restaurants"
      :processing="processing"
      :errors="contentErrors"
      @submit="submitContentRequest"
    />
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import ContentProductionSheet from '../../../components/salesBoost/ContentProductionSheet.vue';
import SalesBoostActionStrip from '../../../components/salesBoost/SalesBoostActionStrip.vue';
import SalesBoostSolutionCards from '../../../components/salesBoost/SalesBoostSolutionCards.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';

defineProps({
  requests: { type: Array, default: () => [] },
  restaurants: { type: Array, default: () => [] },
  pricing: { type: Object, default: () => ({}) },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const sheetOpen = ref(false);
const processing = ref(false);
const contentErrors = ref({});

const submitContentRequest = (payload) => {
  if (processing.value) return;
  processing.value = true;
  contentErrors.value = {};
  Inertia.post(route('sales-boost.content.store'), payload, {
    preserveScroll: true,
    onSuccess: () => { sheetOpen.value = false; },
    onError: (errors) => {
      contentErrors.value = errors;
      showToast('error', firstFormError(errors) || 'ثبت درخواست ناموفق بود.');
    },
    onFinish: () => { processing.value = false; },
  });
};

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
const statusLabel = (status) => ({
  pending: 'در انتظار بررسی',
  contacted: 'تماس گرفته شد',
  approved: 'تأیید شده',
  rejected: 'رد شده',
}[status] || status);
</script>

<style scoped>
.boost-page { display:grid; gap:1.2rem; max-width:1180px; margin:0 auto; }
.history { padding:1.2rem; border:1px solid var(--panel-border,#e2e8f0); border-radius: 10px; background:var(--panel-bg,#fff); }
.history > header { display:flex; justify-content:space-between; align-items:end; margin-bottom:.8rem; }
.history header span { color:#e83d64; font-size:.7rem; font-weight:800; }
.history h2 { margin:.15rem 0 0; font-size:1.15rem; color:var(--text-main,#0f172a); }
.request-list { display:grid; gap:.55rem; }
.request-card { display:grid; grid-template-columns:minmax(210px,1fr) auto minmax(0,auto) auto; align-items:center; gap:1rem; padding:.8rem; border:1px solid var(--panel-border,#e2e8f0); border-radius: 10px; }
.request-main { display:flex; align-items:center; gap:.7rem; }
.request-main > div:last-child { display:grid; gap:.15rem; }
.request-main strong { font-size:.82rem; color:var(--text-main,#0f172a); }
.request-main span { color:var(--text-muted,#64748b); font-size:.68rem; }
.request-id { width:38px; height:38px; display:grid; place-items:center; flex:0 0 auto; border-radius: 10px; background:var(--nav-hover,#f1f5f9); color:var(--text-muted,#475569); font-size:.7rem; }
.solution-badge { padding:.35rem .55rem; border-radius: 10px; font-size:.64rem; font-style:normal; font-weight:800; white-space:nowrap; }
.solution-badge.sms_campaign { background:rgba(227, 38, 82, 0.12); color:#e32652; }
.solution-badge.content_production { background:#ede9fe; color:#6d28d9; }
.request-stats { display:flex; gap:1rem; min-width:0; }
.request-stats span { display:grid; gap:.1rem; font-size:.78rem; font-weight:800; color:var(--text-main,#0f172a); }
.request-stats small { color:var(--text-muted,#64748b); font-size:.62rem; font-weight:400; }
.request-stats .note { max-width:320px; overflow:hidden; font-weight:400; font-size:.72rem; line-height:1.6; text-overflow:ellipsis; white-space:nowrap; }
.status { padding:.35rem .55rem; border-radius: 10px; font-size:.65rem; font-style:normal; font-weight:800; white-space:nowrap; }
.status.pending { background:#fef3c7;color:#92400e }.status.contacted { background:rgba(227, 38, 82, 0.12);color:#e83d64 }.status.approved { background:#d1fae5;color:#047857 }.status.rejected { background:#fee2e2;color:#b91c1c }
.empty-state { display:grid; justify-items:center; padding:2rem; color:var(--text-muted,#64748b); text-align:center; }
.empty-state i { font-size:2rem;color:#e32652 }.empty-state p { margin:.2rem 0;font-size:.78rem }
@media (max-width:900px) { .request-card { grid-template-columns:1fr auto }.solution-badge { grid-column:2;grid-row:1;justify-self:end }.request-stats { grid-column:1;grid-row:2 }.status { grid-column:2;grid-row:2;justify-self:end } }
@media (max-width:520px) { .request-card { grid-template-columns:1fr }.solution-badge,.request-stats,.status { grid-column:1;grid-row:auto;justify-self:start }.request-stats .note { max-width:100% } }

.app-shell[data-theme='dark'] .solution-badge.sms_campaign { background:rgba(227,38,82,.18); color:#f2a3b5; }
.app-shell[data-theme='dark'] .solution-badge.content_production { background:rgba(139,92,246,.22); color:#c4b5fd; }
.app-shell[data-theme='dark'] .status.pending { background:rgba(245,158,11,.18); color:#fbbf24; }
.app-shell[data-theme='dark'] .status.contacted { background:rgba(227,38,82,.2); color:#f2a3b5; }
.app-shell[data-theme='dark'] .status.approved { background:rgba(16,185,129,.2); color:#6ee7b7; }
.app-shell[data-theme='dark'] .status.rejected { background:rgba(239,68,68,.2); color:#fca5a5; }
</style>
