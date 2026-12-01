<template>
  <section class="capacity">
    <div class="capacity-head">
      <div><span>محاسبه هوشمند ظرفیت</span><strong>این پلن برای چند مخاطب کافی است؟</strong></div>
      <i class="bx bx-calculator"></i>
    </div>
    <textarea v-model="sample" rows="3" maxlength="300" placeholder="یک متن نمونه پیامک بنویسید..."></textarea>
    <div class="capacity-stats">
      <span><strong>{{ formatNumber(charCount) }}</strong><small>کاراکتر</small></span>
      <span><strong>{{ formatNumber(segmentCount) }}</strong><small>اعتبار برای هر نفر</small></span>
      <span class="highlight"><strong>{{ formatNumber(audienceCapacity) }}</strong><small>مخاطب با این پلن</small></span>
    </div>
    <p>هر {{ formatNumber(charsPerUnit) }} کاراکتر، یک واحد از اعتبار پیامکی شما مصرف می‌کند.</p>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue';
import { smsCharCount, smsSegmentsFor } from '../../utils/smsSegments';

const props = defineProps({
  package: { type: Object, default: null },
  charsPerUnit: { type: Number, default: 64 },
});

const sample = ref('سلام %name% عزیز، پیشنهاد ویژه این هفته باشگاه مشتریان را از دست ندهید.');
const charCount = computed(() => smsCharCount(sample.value));
const segmentCount = computed(() => smsSegmentsFor(sample.value, props.charsPerUnit));
const audienceCapacity = computed(() => {
  if (!props.package || !segmentCount.value) return 0;
  return Math.floor(Number(props.package.sms_count || 0) / segmentCount.value);
});
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.capacity {
  display: grid;
  gap: 0.75rem;
  padding: 1rem;
  border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.48));
  border-radius: 10px;
  background: var(--panel-bg, #00000008);
  backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  -webkit-backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  box-shadow: none;
}

.capacity-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.capacity-head > div {
  display: grid;
  gap: 0.14rem;
}

.capacity-head span {
  color: var(--text-muted, #585959);
  font-size: 0.68rem;
  font-weight: 800;
}

.capacity-head strong {
  font-size: 0.85rem;
  color: var(--text-main, #1D1D1D);
}

.capacity-head i {
  font-size: 1.5rem;
  color: var(--text-muted, #585959);
}

textarea {
  width: 100%;
  box-sizing: border-box;
  resize: vertical;
  padding: 0.7rem;
  border: 1px solid var(--btn-border, #CDCCCC);
  border-radius: 10px;
  background: var(--input-bg, var(--panel-bg, #FEFEFE));
  color: inherit;
  font: inherit;
  font-size: 0.78rem;
  line-height: 1.8;
  outline: none;
}

textarea:focus {
  border-color: var(--brand-500, #e32652);
  box-shadow: none;
}

.capacity-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.45rem;
}

.capacity-stats span {
  display: grid;
  gap: 0.1rem;
  padding: 0.55rem;
  border-radius: 10px;
  background: #ffffff1a;
  border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.4));
  backdrop-filter: blur(10px) saturate(1.15);
  -webkit-backdrop-filter: blur(10px) saturate(1.15);
}

.capacity-stats strong {
  font-size: 0.9rem;
  color: var(--text-main, #1D1D1D);
}

.capacity-stats small {
  color: var(--text-muted, #585959);
  font-size: 0.6rem;
}

.capacity-stats .highlight {
  border-color: var(--brand-500, #e32652);
  background: #fef6f6;
  box-shadow: none;
}

.capacity-stats .highlight strong {
  color: var(--brand-500, #e32652);
}

.capacity-stats .highlight small {
  color: var(--text-muted, #585959);
}

p {
  margin: 0;
  color: var(--text-muted, #585959);
  font-size: 0.65rem;
}

@media (max-width: 480px) {
  .capacity-stats {
    grid-template-columns: 1fr 1fr;
  }

  .capacity-stats .highlight {
    grid-column: 1 / -1;
  }
}

.app-shell[data-theme='dark'] .capacity {
  border-color: var(--panel-border, rgba(255, 255, 255, 0.12));
  background: var(--panel-bg, #ffffff08);
}

.app-shell[data-theme='dark'] .capacity-head span,
.app-shell[data-theme='dark'] .capacity-head i {
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .capacity-stats span {
  background: #ffffff08;
  border-color: var(--panel-border, rgba(255, 255, 255, 0.12));
}

.app-shell[data-theme='dark'] .capacity-stats .highlight {
  border-color: var(--brand-500, #e32652);
  background: #ffffff08;
  box-shadow: none;
}

.app-shell[data-theme='dark'] .capacity-stats .highlight strong {
  color: var(--brand-500, #e32652);
}
</style>
