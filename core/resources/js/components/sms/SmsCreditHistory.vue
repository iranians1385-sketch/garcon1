<template>
  <section class="history">
    <header>
      <div><span>گزارش شفاف</span><h2>تاریخچه اعتبار پیامکی</h2></div>
      <div class="tabs">
        <button type="button" :class="{ active: tab === 'requests' }" @click="tab = 'requests'">درخواست‌های شارژ</button>
        <button type="button" :class="{ active: tab === 'ledger' }" @click="tab = 'ledger'">گردش اعتبار</button>
      </div>
    </header>

    <div v-if="tab === 'requests' && requests.length" class="list">
      <article v-for="row in visibleRequests" :key="row.id" class="request-row">
        <span class="row-icon"><i class="bx bx-wallet-alt"></i></span>
        <div class="row-main"><strong>{{ row.package_name }}</strong><small>#{{ row.id }} · {{ row.created_at }}</small></div>
        <div class="stats"><span><small>تعداد</small>{{ formatNumber(row.sms_count) }}</span><span><small>مبلغ</small>{{ formatNumber(row.price) }} ت</span></div>
        <em :class="['status', row.status]">{{ statusLabel(row.status) }}</em>
      </article>
      <button v-if="requests.length > limit" type="button" class="more" @click="limit += 8">نمایش موارد بیشتر</button>
    </div>
    <div v-else-if="tab === 'ledger' && ledger.length" class="list">
      <article v-for="row in visibleLedger" :key="row.id" class="ledger-row">
        <span class="row-icon" :class="row.delta >= 0 ? 'credit' : 'debit'"><i :class="row.delta >= 0 ? 'bx bx-plus' : 'bx bx-minus'"></i></span>
        <div class="row-main"><strong>{{ reasonLabel(row.reason) }}</strong><small>{{ row.created_at }}<template v-if="row.chars"> · {{ formatNumber(row.chars) }} کاراکتر</template></small></div>
        <strong :class="['delta', row.delta >= 0 ? 'credit' : 'debit']">{{ row.delta >= 0 ? '+' : '' }}{{ formatNumber(row.delta) }}</strong>
        <span class="after"><small>مانده</small>{{ formatNumber(row.balance_after) }}</span>
      </article>
      <button v-if="ledger.length > limit" type="button" class="more" @click="limit += 8">نمایش موارد بیشتر</button>
    </div>
    <div v-else class="empty">
      <i :class="tab === 'requests' ? 'bx bx-receipt' : 'bx bx-transfer-alt'"></i>
      <strong>{{ tab === 'requests' ? 'هنوز درخواست شارژی ثبت نشده' : 'هنوز گردش اعتباری وجود ندارد' }}</strong>
      <p>{{ tab === 'requests' ? 'پس از انتخاب پلن، درخواست‌های شما اینجا نمایش داده می‌شوند.' : 'افزایش و مصرف اعتبار پیامکی را اینجا خواهید دید.' }}</p>
    </div>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
  requests: { type: Array, default: () => [] },
  ledger: { type: Array, default: () => [] },
});
const tab = ref('requests');
const limit = ref(8);
const visibleRequests = computed(() => props.requests.slice(0, limit.value));
const visibleLedger = computed(() => props.ledger.slice(0, limit.value));
watch(tab, () => { limit.value = 8; });
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
const statusLabel = (status) => ({ pending: 'در انتظار بررسی', approved: 'تأیید شده', rejected: 'رد شده' }[status] || status);
const reasonLabel = (reason) => ({
  send: 'مصرف ارسال پیامک',
  charge: 'افزایش اعتبار',
  charge_request: 'شارژ تأییدشده',
  admin_adjust: 'اصلاح موجودی توسط مدیر',
  otp: 'پیامک ورود رایگان',
}[reason] || 'تغییر اعتبار');
</script>

<style scoped>
.history{display:grid;gap:1rem;padding:1.2rem;border:1px solid var(--panel-border,#e2e8f0);border-radius: 10px;background:var(--panel-bg,#fff)}
header{display:flex;align-items:end;justify-content:space-between;gap:1rem}header>div:first-child{display:grid;gap:.12rem}header>div:first-child span{color:#e83d64;font-size:.68rem;font-weight:800}h2{margin:0;font-size:1.1rem;color:var(--text-main,#0f172a)}.tabs{display:inline-flex;padding:.18rem;border-radius: 10px;background:var(--nav-hover,#f1f5f9)}.tabs button{padding:.42rem .7rem;border:0;border-radius: 10px;background:transparent;color:var(--text-muted,#64748b);font:inherit;font-size:.68rem;cursor:pointer}.tabs button.active{background:var(--panel-bg,#fff);color:var(--text-main,#0f172a);box-shadow:0 2px 8px rgba(15,23,42,.07)}
.list{display:grid;gap:.5rem}.request-row,.ledger-row{display:grid;grid-template-columns:auto minmax(180px,1fr) auto auto;align-items:center;gap:.8rem;padding:.75rem;border:1px solid var(--panel-border,#e2e8f0);border-radius: 10px;background:var(--btn-soft-bg,transparent)}.row-icon{width:38px;height:38px;display:grid;place-items:center;border-radius: 10px;background:rgba(227, 38, 82, 0.12);color:#e32652;font-size:1.15rem}.row-icon.credit{background:#dcfce7;color:#047857}.row-icon.debit{background:#fee2e2;color:#b91c1c}.row-main{display:grid;gap:.15rem}.row-main strong{font-size:.76rem;color:var(--text-main,#0f172a)}.row-main small{color:var(--text-muted,#64748b);font-size:.62rem}.stats{display:flex;gap:1rem}.stats span,.after{display:grid;gap:.1rem;font-size:.7rem;font-weight:800;color:var(--text-main,#0f172a)}.stats small,.after small{color:var(--text-muted,#64748b);font-size:.55rem;font-weight:400}.status{padding:.3rem .5rem;border-radius: 10px;font-size:.6rem;font-style:normal;font-weight:800;white-space:nowrap}.status.pending{background:#fef3c7;color:#92400e}.status.approved{background:#dcfce7;color:#047857}.status.rejected{background:#fee2e2;color:#b91c1c}.delta{min-width:70px;text-align:left;font-size:.78rem}.delta.credit{color:#047857}.delta.debit{color:#b91c1c}.more{justify-self:center;padding:.45rem .8rem;border:1px solid rgba(227, 38, 82, 0.25);border-radius: 10px;background:rgba(227, 38, 82, 0.06);color:#e32652;font:inherit;font-size:.66rem;cursor:pointer}
.empty{display:grid;justify-items:center;gap:.35rem;padding:2rem;color:var(--text-muted,#64748b);text-align:center}.empty i{font-size:2rem;color:#e32652}.empty strong{font-size:.78rem;color:var(--text-main,#0f172a)}.empty p{margin:0;font-size:.66rem}
@media(max-width:700px){header{align-items:stretch;flex-direction:column}.tabs button{flex:1}.request-row,.ledger-row{grid-template-columns:auto 1fr}.stats,.delta{grid-column:2}.status,.after{grid-column:2;justify-self:start}}

.app-shell[data-theme='dark'] header>div:first-child span{color:#f2a3b5}
.app-shell[data-theme='dark'] .tabs{background:rgba(255,255,255,.06)}
.app-shell[data-theme='dark'] .tabs button.active{background:#252830;box-shadow:0 2px 8px rgba(0,0,0,.35)}
.app-shell[data-theme='dark'] .request-row,
.app-shell[data-theme='dark'] .ledger-row{background:rgba(255,255,255,.03)}
.app-shell[data-theme='dark'] .row-icon{background:rgba(227,38,82,.18);color:#f2a3b5}
.app-shell[data-theme='dark'] .row-icon.credit{background:rgba(16,185,129,.2);color:#6ee7b7}
.app-shell[data-theme='dark'] .row-icon.debit{background:rgba(239,68,68,.2);color:#fca5a5}
.app-shell[data-theme='dark'] .status.pending{background:rgba(245,158,11,.18);color:#fbbf24}
.app-shell[data-theme='dark'] .status.approved{background:rgba(16,185,129,.2);color:#6ee7b7}
.app-shell[data-theme='dark'] .status.rejected{background:rgba(239,68,68,.2);color:#fca5a5}
.app-shell[data-theme='dark'] .delta.credit{color:#6ee7b7}
.app-shell[data-theme='dark'] .delta.debit{color:#fca5a5}
.app-shell[data-theme='dark'] .more{border-color:rgba(242,163,181,.35);background:rgba(227,38,82,.14);color:#f2a3b5}
</style>
