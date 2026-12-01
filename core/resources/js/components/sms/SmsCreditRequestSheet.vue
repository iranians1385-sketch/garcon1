<template>
  <Teleport to="body">
    <transition name="sheet-fade">
      <div v-if="modelValue" class="panel-modal-overlay panel-modal-overlay--sheet sheet-overlay" :data-theme="theme" @click.self="close">
      <section class="request-sheet" role="dialog" aria-modal="true" aria-label="ثبت درخواست شارژ">
        <header>
          <div><span>مرحله نهایی</span><h2>بررسی و ثبت درخواست</h2></div>
          <button type="button" aria-label="بستن" @click="close"><i class="bx bx-x"></i></button>
        </header>

        <div v-if="pack" class="sheet-body">
          <div class="package-summary">
            <div class="package-icon"><i class="bx bx-message-square-add"></i></div>
            <div><small>{{ pack.interval === 'annual' ? 'پلن سالانه' : 'پلن ماهانه' }}</small><strong>{{ pack.name }}</strong><span>{{ formatNumber(pack.sms_count) }} پیامک</span></div>
            <strong>{{ formatNumber(pack.price) }} <small>تومان</small></strong>
          </div>

          <div class="projection">
            <span><small>موجودی اکنون</small><strong>{{ formatNumber(balance) }}</strong></span>
            <i class="bx bx-plus"></i>
            <span><small>اعتبار پلن</small><strong>{{ formatNumber(pack.sms_count) }}</strong></span>
            <i class="bx bx-left-arrow-alt"></i>
            <span class="final"><small>موجودی پس از تأیید</small><strong>{{ formatNumber(balance + Number(pack.sms_count)) }}</strong></span>
          </div>

          <div class="timeline">
            <article><span><i class="bx bx-check"></i></span><div><strong>ثبت درخواست</strong><small>درخواست شما همین حالا برای پشتیبانی ارسال می‌شود.</small></div></article>
            <article><span>۲</span><div><strong>بررسی و هماهنگی</strong><small>پشتیبانی معمولاً در کمتر از ۲۴ ساعت درخواست را بررسی می‌کند.</small></div></article>
            <article><span>۳</span><div><strong>افزایش اعتبار</strong><small>پس از تأیید، اعتبار به‌صورت خودکار به حساب اضافه می‌شود.</small></div></article>
          </div>

          <label>
            <span>یادداشت برای پشتیبانی <small>اختیاری</small></span>
            <textarea v-model="note" rows="3" maxlength="500" placeholder="اگر زمان تماس یا توضیح خاصی دارید، اینجا بنویسید."></textarea>
            <small>{{ formatNumber(note.length) }} / ۵۰۰</small>
          </label>
        </div>

        <footer>
          <div><i class="bx bx-phone-call"></i><span><strong>مرحله بعد: بررسی توسط پشتیبانی</strong><small>این ثبت به معنی پرداخت نیست و برای هماهنگی با شما اقدام می‌شود.</small></span></div>
          <button type="button" :disabled="processing" @click="$emit('submit', note.trim())">
            {{ processing ? 'در حال ثبت...' : 'ثبت نهایی درخواست' }}
            <i v-if="!processing" class="bx bx-left-arrow-alt"></i>
          </button>
        </footer>
      </section>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { ref, toRef, watch } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  pack: { type: Object, default: null },
  balance: { type: Number, default: 0 },
  processing: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue', 'submit']);
const openRef = toRef(props, 'modelValue');
const { theme } = useAppTheme(openRef);
const note = ref('');
const close = () => {
  if (!props.processing) emit('update:modelValue', false);
};
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
watch(() => props.modelValue, (open) => {
  if (open) note.value = '';
});
</script>

<style scoped>
.request-sheet{width:min(760px,100%);max-height:calc(100vh - 2rem);overflow:auto;border-radius: 10px;background:var(--panel-bg,#fff);box-shadow:0 30px 80px rgba(15,23,42,.3);color:var(--text-main,#0f172a)}
header{position:sticky;top:0;z-index:2;display:flex;align-items:center;justify-content:space-between;padding:1rem 1.2rem;border-bottom:1px solid var(--panel-border,#e2e8f0);background:var(--panel-bg,#fff)}header>div{display:grid;gap:.1rem}header span{color:#e83d64;font-size:.65rem;font-weight:800}h2{margin:0;font-size:1.15rem;color:var(--text-main,#0f172a)}header button{width:34px;height:34px;border:0;border-radius: 10px;background:var(--nav-hover,#f1f5f9);color:var(--text-muted,#475569);font-size:1.25rem;cursor:pointer}
.sheet-body{display:grid;gap:1rem;padding:1.2rem}.package-summary{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:.7rem;padding:1rem;border-radius: 10px;background:linear-gradient(135deg,rgba(227, 38, 82, 0.12),rgba(227, 38, 82, 0.04))}.package-icon{width:44px;height:44px;display:grid;place-items:center;border-radius: 10px;background:#e32652;color:#fff;font-size:1.3rem}.package-summary>div:nth-child(2){display:grid;gap:.12rem}.package-summary small{color:var(--text-muted,#64748b);font-size:.6rem}.package-summary strong{font-size:.85rem;color:var(--text-main,#0f172a)}.package-summary span{color:#e32652;font-size:.65rem}.package-summary>strong{font-size:1rem}
.projection{display:grid;grid-template-columns:1fr auto 1fr auto 1.2fr;align-items:center;gap:.45rem;padding:.8rem;border:1px solid var(--panel-border,#e2e8f0);border-radius: 10px;background:var(--btn-soft-bg,transparent)}.projection span{display:grid;gap:.1rem}.projection small{color:var(--text-muted,#64748b);font-size:.58rem}.projection strong{font-size:.85rem;color:var(--text-main,#0f172a)}.projection>i{color:var(--text-muted,#94a3b8)}.projection .final{padding:.55rem;border-radius: 10px;background:#ecfdf5;color:#047857}
.timeline{display:grid;gap:0}.timeline article{position:relative;display:flex;gap:.7rem;padding-bottom:1rem}.timeline article:not(:last-child):before{content:"";position:absolute;right:15px;top:31px;bottom:0;width:1px;background:rgba(227, 38, 82, 0.25)}.timeline article>span{position:relative;z-index:1;width:31px;height:31px;display:grid;place-items:center;flex:0 0 auto;border-radius: 10px;background:rgba(227, 38, 82, 0.12);color:#e32652;font-size:.7rem;font-weight:900}.timeline article:first-child>span{background:#dcfce7;color:#047857}.timeline article div{display:grid;gap:.12rem}.timeline strong{font-size:.75rem;color:var(--text-main,#0f172a)}.timeline small{color:var(--text-muted,#64748b);font-size:.64rem;line-height:1.6}
label{display:grid;gap:.4rem}label>span{font-size:.72rem;font-weight:800;color:var(--text-main,#0f172a)}label>span small{color:var(--text-muted,#94a3b8);font-weight:400}textarea{width:100%;box-sizing:border-box;resize:vertical;padding:.7rem;border:1px solid var(--btn-border,#cbd5e1);border-radius: 10px;background:var(--input-bg,transparent);color:inherit;font:inherit;font-size:.75rem;line-height:1.8;outline:none}textarea:focus{border-color:#e32652;box-shadow:0 0 0 3px rgba(242,163,181,.12)}label>small{justify-self:end;color:var(--text-muted,#94a3b8);font-size:.6rem}
footer{position:sticky;bottom:0;display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.2rem;border-top:1px solid var(--panel-border,#e2e8f0);background:var(--panel-bg,#fff)}footer>div{display:flex;align-items:center;gap:.55rem}footer>div>i{font-size:1.4rem;color:#e83d64}footer span{display:grid}footer strong{font-size:.7rem;color:var(--text-main,#0f172a)}footer small{color:var(--text-muted,#64748b);font-size:.58rem;line-height:1.5}footer button{display:flex;align-items:center;justify-content:center;gap:.35rem;padding:.7rem 1rem;border:0;border-radius: 10px;background:#e32652;color:#fff;font:inherit;font-size:.72rem;font-weight:800;cursor:pointer}footer button:disabled{opacity:.6;cursor:not-allowed}
.sheet-fade-enter-active,.sheet-fade-leave-active{transition:.2s}.sheet-fade-enter-from,.sheet-fade-leave-to{opacity:0}.sheet-fade-enter-active .request-sheet,.sheet-fade-leave-active .request-sheet{transition:transform .2s}.sheet-fade-enter-from .request-sheet,.sheet-fade-leave-to .request-sheet{transform:translateY(30px)}
@media(max-width:600px){.panel-modal-overlay--sheet{padding:0}.request-sheet{max-height:100vh;border-radius: 10px 10px 0 10px 10px 10px 10px 10px;flex-direction:column}footer button{width:100%}}

.sheet-overlay[data-theme='dark'] header span{color:#f2a3b5}
.sheet-overlay[data-theme='dark'] header button{background:rgba(255,255,255,.08);color:#cbd5e1}
.sheet-overlay[data-theme='dark'] .package-summary{background:linear-gradient(135deg,rgba(227,38,82,.18),rgba(168,26,60,.1))}
.sheet-overlay[data-theme='dark'] .package-summary span{color:#f2a3b5}
.sheet-overlay[data-theme='dark'] .projection .final{background:rgba(16,185,129,.16);color:#6ee7b7}
.sheet-overlay[data-theme='dark'] .timeline article:not(:last-child):before{background:rgba(242,163,181,.35)}
.sheet-overlay[data-theme='dark'] .timeline article>span{background:rgba(227,38,82,.18);color:#f2a3b5}
.sheet-overlay[data-theme='dark'] .timeline article:first-child>span{background:rgba(16,185,129,.2);color:#6ee7b7}
.sheet-overlay[data-theme='dark'] footer>div>i{color:#f2a3b5}
</style>
