<template>
  <section class="plans-panel">
    <header class="panel-head">
      <div><span>انتخاب بسته</span><h2>پلن متناسب با مصرف شما</h2></div>
      <div class="tabs" role="tablist">
        <button type="button" :class="{ active: interval === 'monthly' }" @click="interval = 'monthly'">ماهانه</button>
        <button type="button" :class="{ active: interval === 'annual' }" @click="interval = 'annual'">
          سالانه <small v-if="bestAnnualSaving">تا {{ formatNumber(bestAnnualSaving) }}٪ به‌صرفه‌تر</small>
        </button>
      </div>
    </header>

    <div v-if="visiblePackages.length" class="plan-grid">
      <button
        v-for="pack in visiblePackages"
        :key="pack.id"
        type="button"
        class="plan-card"
        :class="{ selected: selectedId === pack.id, featured: displayRecommendedId === pack.id, pending: isPending(pack.id) }"
        :disabled="isPending(pack.id)"
        @click="$emit('select', pack)"
      >
        <div class="plan-top">
          <span class="radio"><i v-if="selectedId === pack.id" class="bx bx-check"></i></span>
          <div><strong>{{ pack.name }}</strong><small>{{ pack.description || fallbackDescription(pack) }}</small></div>
          <em v-if="pack.badge || displayRecommendedId === pack.id">{{ pack.badge || 'پیشنهاد هوشمند' }}</em>
        </div>
        <div class="plan-price"><strong>{{ formatNumber(pack.price) }}</strong><span>تومان</span></div>
        <div class="plan-meta">
          <span><i class="bx bx-message-square-dots"></i><b>{{ formatNumber(pack.sms_count) }}</b> پیامک</span>
          <span><i class="bx bx-purchase-tag-alt"></i><b>{{ formatNumber(unitPrice(pack)) }}</b> تومان / پیامک</span>
          <span v-if="savingFor(pack)"><i class="bx bx-trending-down"></i><b>{{ formatNumber(savingFor(pack)) }}٪</b> صرفه‌جویی</span>
        </div>
        <span v-if="isPending(pack.id)" class="pending-label"><i class="bx bx-time-five"></i> درخواست این پلن در انتظار بررسی است</span>
      </button>
    </div>
    <div v-else class="empty">برای این دوره پلن فعالی وجود ندارد.</div>

    <SmsCreditCapacityCalc :package="selectedPackage" :chars-per-unit="charsPerUnit" />
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import SmsCreditCapacityCalc from './SmsCreditCapacityCalc.vue';

const props = defineProps({
  packages: { type: Array, default: () => [] },
  selectedId: { type: Number, default: null },
  recommendedId: { type: Number, default: null },
  pendingIds: { type: Array, default: () => [] },
  charsPerUnit: { type: Number, default: 64 },
  initialInterval: { type: String, default: 'monthly' },
});
const emit = defineEmits(['select']);

const interval = ref(props.initialInterval);
const visiblePackages = computed(() => props.packages.filter((pack) => pack.interval === interval.value));
const selectedPackage = computed(() => props.packages.find((pack) => Number(pack.id) === Number(props.selectedId)) || null);
const unitPrice = (pack) => Math.round(Number(pack.price || 0) / Math.max(1, Number(pack.sms_count || 0)));
const displayRecommendedId = computed(() => {
  if (visiblePackages.value.some((pack) => Number(pack.id) === Number(props.recommendedId))) return props.recommendedId;
  const available = visiblePackages.value.filter((pack) => !isPending(pack.id));
  return available.find((pack) => pack.badge)?.id
    ?? [...available].sort((a, b) => unitPrice(a) - unitPrice(b))[0]?.id
    ?? null;
});
const monthlyMatch = (pack) => props.packages.find((item) => item.interval === 'monthly' && item.name === pack.name);
const savingFor = (pack) => {
  if (pack.interval !== 'annual') return 0;
  const monthly = monthlyMatch(pack);
  if (!monthly || unitPrice(monthly) <= unitPrice(pack)) return 0;
  return Math.round(((unitPrice(monthly) - unitPrice(pack)) / unitPrice(monthly)) * 100);
};
const bestAnnualSaving = computed(() => Math.max(0, ...props.packages.map(savingFor)));
const isPending = (id) => props.pendingIds.some((item) => Number(item) === Number(id));
const fallbackDescription = (pack) => pack.interval === 'annual'
  ? 'برای مصرف پیوسته با بهترین قیمت هر پیامک'
  : 'شارژ منعطف برای مدیریت ماهانه ارسال‌ها';
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

watch(selectedPackage, (pack) => {
  if (pack?.interval) interval.value = pack.interval;
});
watch(interval, () => {
  if (selectedPackage.value?.interval === interval.value) return;
  const next = visiblePackages.value.find((pack) => Number(pack.id) === Number(displayRecommendedId.value))
    || visiblePackages.value.find((pack) => !isPending(pack.id));
  if (next) emit('select', next);
});
</script>

<style scoped>
.plans-panel {
  display: grid;
  gap: 1rem;
  width: 100%;
  min-width: 0;
  padding: 1.2rem;
  border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.48));
  border-radius: 10px;
  background: var(--panel-bg, #00000008);
  backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  -webkit-backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  box-shadow: none;
  box-sizing: border-box;
}

.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  width: 100%;
  min-width: 0;
}

.panel-head > div:first-child {
  display: grid;
  gap: 0.15rem;
  min-width: 0;
  flex: 1 1 auto;
}

.panel-head > div:first-child span {
  color: var(--text-muted, #585959);
  font-size: 0.7rem;
  font-weight: 800;
}

h2 {
  margin: 0;
  font-size: 1.15rem;
  color: var(--text-main, #1D1D1D);
}

.tabs {
  display: inline-flex;
  flex: 0 0 auto;
  gap: 0.18rem;
  padding: 0.2rem;
  border-radius: 10px;
  background: var(--btn-soft-bg, #00000008);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
}

.tabs button {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.48rem 0.8rem;
  border: 0;
  border-radius: 10px;
  background: transparent;
  color: var(--text-muted, #64748b);
  font: inherit;
  font-size: 0.75rem;
  cursor: pointer;
}

.tabs button.active {
  background: #00000008;
  color: var(--text-main, #0f172a);
  box-shadow: none;
}

.tabs small {
  padding: 0.12rem 0.3rem;
  border-radius: 10px;
  background: #dcfce7;
  color: #047857;
  font-size: 0.55rem;
}

.plan-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.7rem;
  width: 100%;
  min-width: 0;
}

.plan-card {
  display: grid;
  gap: 0.8rem;
  width: 100%;
  min-width: 0;
  padding: 1rem;
  text-align: start;
  border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.48));
  border-radius: 10px;
  background: #ffffff08;
  backdrop-filter: blur(12px) saturate(1.15);
  -webkit-backdrop-filter: blur(12px) saturate(1.15);
  color: inherit;
  font: inherit;
  cursor: pointer;
  transition: 0.18s ease;
  box-shadow: none;
  box-sizing: border-box;
}

.plan-card:hover:not(:disabled) {
  border-color: rgba(255, 255, 255, 0.65);
  background: #0000000d;
}

.plan-card.selected {
  border: 2px solid var(--brand-500, #e32652);
  background: #ff000008.plan-card;
  box-shadow: none;
}

.plan-card.featured:not(.selected) {
  border-color: var(--panel-border, rgba(255, 255, 255, 0.48));
}

.plan-card.pending {
  opacity: 0.65;
  cursor: not-allowed;
}

.plan-top {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: start;
  gap: 0.55rem;
  width: 100%;
}

.radio {
  width: 20px;
  height: 20px;
  display: grid;
  place-items: center;
  border: 2px solid var(--btn-border, rgba(255, 255, 255, 0.38));
  border-radius: 50%;
  color: #fff;
}

.selected .radio {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-500, #e32652);
}

.plan-top > div {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.plan-top strong {
  font-size: 0.83rem;
  color: var(--text-main, #1D1D1D);
}

.plan-top small {
  color: var(--text-muted, #585959);
  font-size: 0.62rem;
  line-height: 1.6;
}

.plan-top em {
  padding: 0.18rem 0.4rem;
  border-radius: 10px;
  background: #00000008;
  color: var(--text-muted, #585959);
  font-size: 0.56rem;
  font-style: normal;
  font-weight: 800;
  white-space: nowrap;
}

.plan-price {
  display: flex;
  align-items: baseline;
  gap: 0.3rem;
  width: 100%;
}

.plan-price strong {
  font-size: 1.35rem;
  color: var(--text-main, #1D1D1D);
}

.plan-price span {
  color: var(--text-muted, #585959);
  font-size: 0.68rem;
}

.plan-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  width: 100%;
}

.plan-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
  color: var(--text-muted, #585959);
  font-size: 0.62rem;
}

.plan-meta i {
  color: var(--text-muted, #585959);
}

.plan-meta b {
  color: inherit;
}

.pending-label {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  color: #b45309;
  font-size: 0.64rem;
}

.empty {
  padding: 2rem;
  color: var(--text-muted, #585959);
  text-align: center;
}

@media (max-width: 680px) {
  .plans-panel {
    padding: 1rem;
  }

  .panel-head {
    align-items: stretch;
    flex-direction: column;
  }

  .tabs {
    align-self: stretch;
    display: flex;
    width: 100%;
  }

  .tabs button {
    flex: 1;
    justify-content: center;
  }

  .plan-grid {
    grid-template-columns: 1fr;
  }
}

.app-shell[data-theme='dark'] .panel-head > div:first-child span {
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .tabs {
  background: rgba(255, 255, 255, 0.06);
}

.app-shell[data-theme='dark'] .tabs button.active {
  background: #252830;
  box-shadow: none;
  color: #6ee7b7;
}

.app-shell[data-theme='dark'] .plan-card {
  background: #ffffff08;
}

.app-shell[data-theme='dark'] .plan-card:hover:not(:disabled) {
  border-color: rgba(255, 255, 255, 0.18);
  background: #ffffff0d;
}

.app-shell[data-theme='dark'] .plan-card.selected {
  border-color: var(--brand-500, #e32652);
  background: #ffffff08;
  box-shadow: none;
}

.app-shell[data-theme='dark'] .plan-top em {
  background: #ffffff08;
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .plan-meta i {
  color: var(--text-muted, #B3B3B3);
}

.app-shell[data-theme='dark'] .pending-label {
  color: #fbbf24;
}
</style>
