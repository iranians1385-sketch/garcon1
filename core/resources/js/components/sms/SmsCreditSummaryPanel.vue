<template>
  <aside class="summary">
    <div class="summary-title"><i class="bx bx-receipt"></i><div><span>خلاصه انتخاب</span><strong>{{ pack ? pack.name : 'هنوز پلنی انتخاب نشده' }}</strong></div></div>

    <template v-if="pack">
      <div class="balance-flow">
        <span><small>موجودی فعلی</small><strong>{{ formatNumber(balance) }}</strong></span>
        <i class="bx bx-left-arrow-alt"></i>
        <span class="next"><small>پس از تأیید</small><strong>{{ formatNumber(balance + Number(pack.sms_count)) }}</strong></span>
      </div>
      <dl>
        <div><dt>اعتبار افزوده‌شده</dt><dd>{{ formatNumber(pack.sms_count) }} پیامک</dd></div>
        <div><dt>قیمت هر پیامک</dt><dd>{{ formatNumber(unitPrice) }} تومان</dd></div>
        <div v-if="saving"><dt>صرفه‌جویی سالانه</dt><dd class="saving">{{ formatNumber(saving) }}٪</dd></div>
        <div class="total"><dt>مبلغ درخواست</dt><dd>{{ formatNumber(pack.price) }} تومان</dd></div>
      </dl>
    </template>
    <div v-else class="placeholder"><i class="bx bx-pointer"></i><p>یکی از پلن‌ها را انتخاب کنید تا خلاصه و موجودی نهایی را ببینید.</p></div>

    <button type="button" class="submit" :disabled="!pack || pending" @click="$emit('continue')">
      <template v-if="pending"><i class="bx bx-time-five"></i> در انتظار بررسی</template>
      <template v-else><span>ادامه و ثبت درخواست</span><i class="bx bx-left-arrow-alt"></i></template>
    </button>
    <div class="secure"><i class="bx bx-check-shield"></i><span><strong>بدون پرداخت آنلاین</strong><small>پس از ثبت، پشتیبانی برای هماهنگی اقدام می‌کند.</small></span></div>
    <a :href="loyaltyUrl" class="loyalty-link"><i class="bx bx-message-rounded-detail"></i> رفتن به ارسال پیامک باشگاه</a>
  </aside>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  pack: { type: Object, default: null },
  balance: { type: Number, default: 0 },
  packages: { type: Array, default: () => [] },
  pending: { type: Boolean, default: false },
  loyaltyUrl: { type: String, default: '/loyalty/sms' },
});
defineEmits(['continue']);

const unit = (pack) => Math.round(Number(pack?.price || 0) / Math.max(1, Number(pack?.sms_count || 0)));
const unitPrice = computed(() => unit(props.pack));
const saving = computed(() => {
  if (props.pack?.interval !== 'annual') return 0;
  const monthly = props.packages.find((item) => item.interval === 'monthly' && item.name === props.pack.name);
  if (!monthly || unit(monthly) <= unit(props.pack)) return 0;
  return Math.round(((unit(monthly) - unit(props.pack)) / unit(monthly)) * 100);
});
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.summary{position:sticky;top:1rem;display:grid;gap:1rem;padding:1.15rem;border:1px solid var(--panel-border,#e2e8f0);border-radius: 10px;background:var(--panel-bg,#fff);box-shadow:var(--shadow-soft,0 12px 35px rgba(15,23,42,.06))}
.summary-title{display:flex;align-items:center;gap:.6rem}.summary-title>i{width:38px;height:38px;display:grid;place-items:center;border-radius: 10px;background:rgba(227, 38, 82, 0.12);color:#e32652;font-size:1.25rem}.summary-title>div{display:grid;gap:.1rem}.summary-title span{color:#e83d64;font-size:.64rem}.summary-title strong{font-size:.82rem;color:var(--text-main,#0f172a)}
.balance-flow{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:.35rem;padding:.75rem;border-radius: 10px;background:var(--btn-soft-bg,#f8fafc)}.balance-flow>span{display:grid;gap:.12rem}.balance-flow small{color:var(--text-muted,#64748b);font-size:.58rem}.balance-flow strong{font-size:1rem;color:var(--text-main,#0f172a)}.balance-flow>i{color:var(--text-muted,#94a3b8)}.balance-flow .next{color:#047857}
dl{display:grid;gap:.7rem;margin:0}dl div{display:flex;justify-content:space-between;gap:.5rem;font-size:.72rem}dt{color:var(--text-muted,#64748b)}dd{margin:0;font-weight:800;color:var(--text-main,#0f172a)}.saving{color:#047857}.total{padding-top:.75rem;border-top:1px dashed var(--btn-border,#cbd5e1)}.total dd{font-size:.9rem;color:#e32652}
.placeholder{display:grid;justify-items:center;gap:.4rem;padding:1rem;border-radius: 10px;background:var(--btn-soft-bg,#f8fafc);color:var(--text-muted,#94a3b8);text-align:center}.placeholder i{font-size:1.5rem}.placeholder p{margin:0;font-size:.68rem;line-height:1.7}
.submit{display:flex;align-items:center;justify-content:center;gap:.45rem;width:100%;padding:.75rem;border:0;border-radius: 10px;background:linear-gradient(135deg,#e83d64,#e32652);color:#fff;font:inherit;font-size:.78rem;font-weight:800;cursor:pointer;box-shadow:0 8px 18px rgba(201,31,71,.2)}.submit:disabled{background:var(--btn-border,#cbd5e1);box-shadow:none;cursor:not-allowed;color:var(--text-muted,#64748b)}
.secure{display:flex;align-items:center;gap:.55rem;padding:.65rem;border-radius: 10px;background:#f0fdf4;color:#166534}.secure>i{font-size:1.25rem}.secure span{display:grid}.secure strong{font-size:.65rem}.secure small{font-size:.56rem;line-height:1.5}.loyalty-link{display:flex;align-items:center;justify-content:center;gap:.35rem;color:#e32652;font-size:.68rem;text-decoration:none}
@media(max-width:920px){.summary{position:static}}

.app-shell[data-theme='dark'] .summary-title>i{background:rgba(227,38,82,.18);color:#f2a3b5}
.app-shell[data-theme='dark'] .summary-title span{color:#f2a3b5}
.app-shell[data-theme='dark'] .balance-flow{background:rgba(255,255,255,.04)}
.app-shell[data-theme='dark'] .balance-flow .next{color:#6ee7b7}
.app-shell[data-theme='dark'] .saving{color:#6ee7b7}
.app-shell[data-theme='dark'] .total dd{color:#f2a3b5}
.app-shell[data-theme='dark'] .submit:disabled{background:#2f3440;color:#64748b}
.app-shell[data-theme='dark'] .secure{background:rgba(16,185,129,.12);color:#6ee7b7}
.app-shell[data-theme='dark'] .secure small{color:#86efac}
.app-shell[data-theme='dark'] .loyalty-link{color:#f2a3b5}
</style>
