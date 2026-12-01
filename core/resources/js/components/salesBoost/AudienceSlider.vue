<template>
  <section class="audience-card">
    <div class="audience-head">
      <div>
        <span class="eyebrow">اندازه کمپین</span>
        <strong>{{ formatNumber(modelValue) }} مخاطب</strong>
      </div>
      <span :class="['mode-pill', { targeted }]">{{ targeted ? 'ارسال هدفمند' : 'ارسال سراسری' }}</span>
    </div>

    <input
      class="audience-range"
      type="range"
      :min="safeMinimum"
      :max="safeMaximum"
      :step="step"
      :value="modelValue"
      :style="{ '--progress': progress + '%' }"
      @input="$emit('update:modelValue', Number($event.target.value))"
    >

    <div class="range-labels">
      <span>کف {{ formatNumber(safeMinimum) }}</span>
      <span>سقف {{ formatNumber(safeMaximum) }}</span>
    </div>

    <div class="pool-detail">
      <span><i class="bx bx-group"></i> {{ formatNumber(globalPool) }} مخاطب باشگاه سراسری</span>
      <span><i class="bx bx-store"></i> {{ formatNumber(localAudience) }} مشتری این مجموعه</span>
      <strong>{{ formatNumber(availableAudience) }} نفر در دسترس</strong>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: Number, required: true },
  minimum: { type: Number, required: true },
  maximum: { type: Number, required: true },
  availableAudience: { type: Number, default: 0 },
  globalPool: { type: Number, default: 0 },
  localAudience: { type: Number, default: 0 },
  targeted: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const safeMinimum = computed(() => Math.max(1, Number(props.minimum || 1)));
const safeMaximum = computed(() => Math.max(safeMinimum.value, Number(props.maximum || safeMinimum.value)));
const step = computed(() => safeMaximum.value - safeMinimum.value > 3000 ? 100 : 10);
const progress = computed(() => {
  const span = safeMaximum.value - safeMinimum.value;
  if (!span) return 100;
  return Math.min(100, Math.max(0, ((props.modelValue - safeMinimum.value) / span) * 100));
});
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.audience-card { padding: 1.2rem; border: 1px solid var(--panel-border,#e2e8f0); border-radius: 10px; background: linear-gradient(145deg,rgba(227,38,82,.09),rgba(168,26,60,.04)); }
.audience-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; }
.audience-head > div { display:grid; gap:.25rem; }
.eyebrow { color:var(--text-muted,#64748b); font-size:.78rem; }
.audience-head strong { font-size:1.55rem; color:var(--text-main,#0f172a); }
.mode-pill { padding:.35rem .65rem; border-radius: 10px; background:rgba(227, 38, 82, 0.12); color:#e32652; font-size:.75rem; font-weight:800; }
.mode-pill.targeted { background:#ede9fe; color:#6d28d9; }
.audience-range { width:100%; height:8px; margin:1.25rem 0 .5rem; border-radius: 10px; appearance:none; direction:ltr; background:linear-gradient(90deg,#e32652 var(--progress),var(--brand-soft,rgba(227, 38, 82, 0.12)) var(--progress)); cursor:pointer; }
.audience-range::-webkit-slider-thumb { appearance:none; width:25px; height:25px; border-radius:50%; background:var(--panel-bg,#fff); border:7px solid #e83d64; box-shadow:0 3px 12px rgba(201,31,71,.28); }
.audience-range::-moz-range-thumb { width:12px; height:12px; border-radius:50%; background:var(--panel-bg,#fff); border:7px solid #e83d64; box-shadow:0 3px 12px rgba(201,31,71,.28); }
.range-labels { display:flex; justify-content:space-between; color:var(--text-muted,#64748b); font-size:.75rem; }
.pool-detail { display:flex; flex-wrap:wrap; gap:.55rem 1rem; margin-top:1rem; padding-top:.85rem; border-top:1px dashed rgba(100,116,139,.25); font-size:.78rem; color:var(--text-muted,#64748b); }
.pool-detail span,.pool-detail strong { display:inline-flex; align-items:center; gap:.3rem; }
.pool-detail strong { margin-right:auto; color:#e32652; }
@media (max-width:600px) { .audience-head { align-items:flex-start; } .pool-detail { display:grid; } .pool-detail strong { margin:0; } }

.app-shell[data-theme='dark'] .audience-card { background: linear-gradient(145deg,rgba(227,38,82,.14),rgba(168,26,60,.08)); }
.app-shell[data-theme='dark'] .mode-pill { background:rgba(227,38,82,.18); color:#f2a3b5; }
.app-shell[data-theme='dark'] .mode-pill.targeted { background:rgba(139,92,246,.22); color:#c4b5fd; }
.app-shell[data-theme='dark'] .pool-detail strong { color:#f2a3b5; }
</style>
