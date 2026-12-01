<template>
  <div class="admin-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="admin-head">
      <div><span>مرکز عملیات کمپین</span><h1>درخواست‌های افزایش فروش</h1><p>بریف مالک را بررسی کنید، تماس را ثبت کنید و نتیجه را نهایی کنید.</p></div>
      <div class="pending-metric"><small>در انتظار بررسی</small><strong>{{ formatNumber(pendingRequests) }}</strong></div>
    </header>

    <SalesBoostAdminNav active="requests" :pending-requests="pendingRequests" />

    <nav class="status-tabs">
      <Link v-for="item in statusTabs" :key="item.value" :href="statusHref(item.value)" :class="{ active: activeStatus === item.value }">{{ item.label }}</Link>
    </nav>

    <section v-if="requests.length" class="cards">
      <article v-for="row in requests" :key="row.id" class="request-card">
        <div class="identity">
          <span class="request-id">#{{ row.id }}</span>
          <div><strong>{{ row.user_name || 'مالک نامشخص' }}</strong><small>{{ row.restaurant || 'مجموعه نامشخص' }}</small></div>
        </div>
        <div class="campaign"><small>هدف کمپین</small><strong>{{ row.goal }}</strong><span>{{ row.created_at }}</span></div>
        <div class="numbers"><span><small>مخاطب</small><strong>{{ formatNumber(row.audience_count) }}</strong></span><span><small>برآورد</small><strong>{{ compactPrice(row.total_price) }}</strong></span></div>
        <em :class="['status', row.status]">{{ statusLabel(row.status) }}</em>
        <button type="button" class="view-btn" @click="openDetails(row)">مشاهده و بررسی</button>
      </article>
    </section>
    <div v-else class="empty"><i class="bx bx-inbox"></i><strong>درخواستی در این وضعیت نیست</strong></div>

    <Teleport to="body">
      <div v-if="selected" class="panel-modal-overlay panel-modal-overlay--center" @click.self="closeDetails">
        <section class="detail-modal" dir="rtl">
          <header><div><span>درخواست #{{ selected.id }}</span><h2>{{ selected.goal }}</h2></div><button type="button" @click="closeDetails">×</button></header>
          <div class="detail-body">
            <div class="summary-grid">
              <div><small>مالک</small><strong>{{ selected.user_name || '—' }}</strong><a v-if="selected.user_phone" :href="`tel:${selected.user_phone}`">{{ selected.user_phone }}</a></div>
              <div><small>مجموعه</small><strong>{{ selected.restaurant || '—' }}</strong></div>
              <div><small>زمان پیشنهادی</small><strong>{{ selected.preferred_send_at || 'تعیین نشده' }}</strong></div>
              <div><small>وضعیت</small><em :class="['status', selected.status]">{{ statusLabel(selected.status) }}</em></div>
            </div>

            <div class="message-box"><small>متن پیشنهادی پیامک</small><p>{{ selected.message_body }}</p></div>
            <div v-if="selected.include_link" class="message-box muted-box">
              <small>لینک پیامک</small>
              <p dir="ltr"><a :href="selected.message_link" target="_blank" rel="noopener">{{ selected.message_link }}</a></p>
              <span class="link-fee">هزینه لینک (هر پیامک): {{ formatNumber(selected.link_surcharge) }} تومان</span>
            </div>
            <div v-if="selected.notes" class="message-box muted-box"><small>یادداشت مالک</small><p>{{ selected.notes }}</p></div>

            <div class="filter-section"><small>فیلترهای انتخابی</small><div class="chips"><span v-for="label in filterLabels(selected.filters)" :key="label">{{ label }}</span><span v-if="!filterLabels(selected.filters).length">ارسال سراسری (بدون فیلتر)</span></div></div>

            <div class="price-grid">
              <div><small>مخاطب</small><strong>{{ formatNumber(selected.audience_count) }} نفر</strong></div>
              <div><small>نرخ هر نفر</small><strong>{{ formatNumber(selected.unit_price) }} تومان</strong></div>
              <div class="total"><small>مبلغ برآورد</small><strong>{{ formatNumber(selected.total_price) }} تومان</strong></div>
            </div>

            <label class="admin-note">یادداشت ادمین
              <textarea v-model="adminNote" rows="3" placeholder="نتیجه تماس یا دلیل تصمیم..."></textarea>
            </label>
          </div>
          <footer>
            <button type="button" class="action contacted" :disabled="processing" @click="updateStatus('contacted')"><i class="bx bx-phone"></i> تماس گرفته شد</button>
            <button type="button" class="action reject" :disabled="processing" @click="updateStatus('rejected')">رد درخواست</button>
            <button type="button" class="action approve" :disabled="processing" @click="updateStatus('approved')">تأیید درخواست</button>
          </footer>
        </section>
      </div>
    </Teleport>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AdminInertiaLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import SalesBoostAdminNav from '../../../components/salesBoost/SalesBoostAdminNav.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';

defineProps({
  requests: { type: Array, default: () => [] },
  activeStatus: { type: String, default: 'all' },
  pendingRequests: { type: Number, default: 0 },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);
const selected = ref(null);
const adminNote = ref('');
const processing = ref(false);
const statusTabs = [
  { value: 'all', label: 'همه' },
  { value: 'pending', label: 'در انتظار' },
  { value: 'contacted', label: 'تماس گرفته شده' },
  { value: 'approved', label: 'تأیید شده' },
  { value: 'rejected', label: 'رد شده' },
];

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
const compactPrice = (value) => `${formatNumber(value)} ت`;
const statusLabel = (status) => ({ pending: 'در انتظار', contacted: 'تماس گرفته شد', approved: 'تأیید شده', rejected: 'رد شده' }[status] || status);
const statusHref = (status) => status === 'all' ? route('admin.sales-boost.requests') : `${route('admin.sales-boost.requests')}?status=${status}`;
const filterLabels = (filters = {}) => {
  const labels = [];
  if (filters.gender) labels.push(filters.gender === 'male' ? 'آقایان' : 'بانوان');
  if (filters.venue) labels.push(filters.venue === 'cafe' ? 'علاقه‌مند به کافه' : 'علاقه‌مند به رستوران');
  if (filters.grade) labels.push(filters.grade === 'high' ? 'مشتری پرخرج' : 'مشتری کم‌خرج');
  if (filters.time) labels.push(filters.time === 'day' ? 'صبح تا عصر' : 'عصر تا شب');
  if (filters.exclude_inactive) labels.push('حذف مشتری خاموش');
  return labels;
};
const openDetails = (row) => { selected.value = row; adminNote.value = row.admin_note || ''; };
const closeDetails = () => { if (!processing.value) selected.value = null; };
const updateStatus = (status) => {
  if (!selected.value || processing.value) return;
  processing.value = true;
  Inertia.post(route('admin.sales-boost.requests.status', selected.value.id), {
    status,
    admin_note: adminNote.value,
  }, {
    preserveScroll: true,
    onSuccess: () => { selected.value = null; },
    onFinish: () => { processing.value = false; },
  });
};
</script>

<style scoped>
.admin-page { display:grid;gap:1rem;max-width:1180px;margin:0 auto }.admin-head { display:flex;justify-content:space-between;align-items:end;gap:1rem }.admin-head span { color:#0284c7;font-size:.72rem;font-weight:800 }.admin-head h1 { margin:.2rem 0;font-size:1.45rem }.admin-head p { margin:0;color:var(--text-muted,#64748b);font-size:.78rem }
.pending-metric { min-width:130px;padding:.7rem 1rem;border:1px solid #fde68a;border-radius:14px;background:#fffbeb }.pending-metric small,.pending-metric strong { display:block }.pending-metric small { color:#92400e;font-size:.65rem }.pending-metric strong { margin-top:.15rem;color:#b45309;font-size:1.5rem }
.status-tabs { display:flex;gap:.4rem;overflow-x:auto;padding-bottom:.1rem }.status-tabs a { padding:.42rem .7rem;border-radius:9px;color:var(--text-muted,#64748b);font-size:.72rem;text-decoration:none;white-space:nowrap }.status-tabs a.active { background:#0f172a;color:#fff }
.cards { display:grid;gap:.55rem }.request-card { display:grid;grid-template-columns:190px minmax(190px,1fr) auto auto auto;align-items:center;gap:1rem;padding:.85rem;border:1px solid var(--panel-border,#e2e8f0);border-radius:16px;background:var(--panel-bg,#fff) }.identity { display:flex;align-items:center;gap:.55rem }.request-id { width:38px;height:38px;display:grid;place-items:center;border-radius:10px;background:#f1f5f9;color:#475569;font-size:.67rem }.identity div,.campaign { display:grid;gap:.1rem }.identity strong,.campaign strong { font-size:.78rem }.identity small,.campaign small,.campaign span { color:var(--text-muted,#64748b);font-size:.62rem }
.numbers { display:flex;gap:.8rem }.numbers span { display:grid;gap:.1rem }.numbers small { color:var(--text-muted,#64748b);font-size:.58rem }.numbers strong { font-size:.72rem }.status { padding:.34rem .55rem;border-radius:999px;font-size:.62rem;font-style:normal;font-weight:800;white-space:nowrap }.status.pending { background:#fef3c7;color:#92400e }.status.contacted { background:#dbeafe;color:#1d4ed8 }.status.approved { background:#d1fae5;color:#047857 }.status.rejected { background:#fee2e2;color:#b91c1c }
.view-btn { padding:.45rem .65rem;border:1px solid #bae6fd;border-radius:9px;background:#f0f9ff;color:#0369a1;font:inherit;font-size:.68rem;font-weight:800;cursor:pointer }.empty { display:grid;justify-items:center;gap:.3rem;padding:3rem;border:1px dashed var(--panel-border,#e2e8f0);border-radius:18px;color:var(--text-muted,#64748b) }.empty i { font-size:2rem }
.detail-modal { width:min(720px,100%);max-height:92vh;display:grid;grid-template-rows:auto minmax(0,1fr) auto;overflow:hidden;border-radius:22px;background:var(--panel-bg,#fff);color:var(--text-main,#0f172a);box-shadow:0 30px 80px rgba(15,23,42,.35) }.detail-modal > header { display:flex;justify-content:space-between;align-items:start;padding:1rem 1.2rem;border-bottom:1px solid var(--panel-border,#e2e8f0) }.detail-modal header span { color:#0284c7;font-size:.68rem }.detail-modal h2 { margin:.2rem 0 0;font-size:1.05rem }.detail-modal header button { border:0;background:transparent;color:var(--text-muted,#64748b);font-size:1.6rem;cursor:pointer }
.detail-body { display:grid;gap:.85rem;overflow-y:auto;padding:1rem 1.2rem }.summary-grid { display:grid;grid-template-columns:repeat(4,1fr);gap:.55rem }.summary-grid > div,.price-grid > div { display:grid;gap:.2rem;padding:.65rem;border-radius:11px;background:#f8fafc }.summary-grid small,.price-grid small,.message-box small,.filter-section > small { color:#64748b;font-size:.62rem }.summary-grid strong { font-size:.72rem }.summary-grid a { color:#0284c7;font-size:.65rem;direction:ltr;text-align:right }.message-box { padding:.8rem;border:1px solid var(--panel-border,#e2e8f0);border-radius:12px }.message-box p { margin:.3rem 0 0;white-space:pre-wrap;font-size:.78rem;line-height:1.9 }.muted-box { background:#f8fafc }.link-fee { display:block;margin-top:.35rem;color:#0369a1;font-size:.65rem;font-style:normal }.filter-section { display:grid;gap:.4rem }.chips { display:flex;flex-wrap:wrap;gap:.35rem }.chips span { padding:.3rem .5rem;border-radius:999px;background:#ede9fe;color:#6d28d9;font-size:.65rem }
.price-grid { display:grid;grid-template-columns:1fr 1fr 1.3fr;gap:.55rem }.price-grid strong { font-size:.75rem }.price-grid .total { background:#ecfeff }.price-grid .total strong { color:#0369a1;font-size:.85rem }.admin-note { display:grid;gap:.35rem;font-size:.72rem;font-weight:800 }.admin-note textarea { padding:.65rem;border:1px solid var(--panel-border,#e2e8f0);border-radius:11px;background:var(--panel-bg,#fff);color:var(--text-main,#0f172a);font:inherit;resize:vertical }
.detail-modal > footer { display:flex;justify-content:flex-end;gap:.5rem;padding:.85rem 1.2rem;border-top:1px solid var(--panel-border,#e2e8f0) }.action { padding:.55rem .75rem;border:0;border-radius:10px;font:inherit;font-size:.7rem;font-weight:800;cursor:pointer }.action.contacted { margin-left:auto;background:#dbeafe;color:#1d4ed8 }.action.reject { background:#fee2e2;color:#b91c1c }.action.approve { background:#059669;color:#fff }.action:disabled { opacity:.5 }
@media(max-width:900px){.request-card{grid-template-columns:1fr auto auto}.campaign{grid-column:1}.numbers{grid-column:2}.view-btn{grid-column:3}.summary-grid{grid-template-columns:repeat(2,1fr)}}@media(max-width:580px){.admin-head{align-items:flex-start}.pending-metric{min-width:auto}.request-card{grid-template-columns:1fr auto}.campaign,.numbers{grid-column:1}.view-btn{grid-column:2;grid-row:1}.price-grid{grid-template-columns:1fr}.detail-modal>footer{display:grid;grid-template-columns:1fr 1fr}.action.contacted{grid-column:1/-1;margin:0}.summary-grid{grid-template-columns:1fr 1fr}}
</style>
