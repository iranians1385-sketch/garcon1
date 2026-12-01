<template>
  <section class="filters">
    <header>
      <div>
        <span class="eyebrow">هدف‌گیری هوشمند</span>
        <h2>مخاطب مناسب را انتخاب کنید</h2>
      </div>
      <button v-if="activeCount" type="button" class="clear-btn" @click="clearAll">پاک‌کردن فیلترها</button>
    </header>

    <div class="filter-grid">
      <FilterGroup title="جنسیت" icon="bx-user">
        <FilterOption label="آقایان" :price="pricing.filter_gender" :active="modelValue.gender === 'male'" @click="toggle('gender','male')" />
        <FilterOption label="بانوان" :price="pricing.filter_gender" :active="modelValue.gender === 'female'" @click="toggle('gender','female')" />
      </FilterGroup>

      <FilterGroup title="سلیقه مکانی" icon="bx-map">
        <FilterOption label="کافه" :price="pricing.filter_venue_cafe" :active="modelValue.venue === 'cafe'" @click="toggle('venue','cafe')" />
        <FilterOption label="رستوران" :price="pricing.filter_venue_restaurant" :active="modelValue.venue === 'restaurant'" @click="toggle('venue','restaurant')" />
      </FilterGroup>

      <FilterGroup title="گرید مشتری" icon="bx-diamond">
        <FilterOption label="پرخرج" hint="بیش از ۱ میلیون در ماه" :price="pricing.filter_grade" :active="modelValue.grade === 'high'" @click="toggle('grade','high')" />
        <FilterOption label="کم‌خرج" hint="کمتر از ۱ میلیون در ماه" :price="pricing.filter_grade" :active="modelValue.grade === 'low'" @click="toggle('grade','low')" />
      </FilterGroup>

      <FilterGroup title="سلیقه زمانی" icon="bx-time-five">
        <FilterOption label="صبح تا عصر" :price="pricing.filter_time_day" :active="modelValue.time === 'day'" @click="toggle('time','day')" />
        <FilterOption label="عصر تا شب" :price="pricing.filter_time_night" :active="modelValue.time === 'night'" @click="toggle('time','night')" />
      </FilterGroup>
    </div>

    <button
      type="button"
      :class="['negative-filter', { active: modelValue.exclude_inactive }]"
      @click="toggleBoolean('exclude_inactive')"
    >
      <span class="check"><i class="bx bx-check"></i></span>
      <span><strong>عدم ارسال به مشتریان خاموش</strong><small>مشتریانی که طی یک ماه گذشته خریدی نداشته‌اند حذف شوند.</small></span>
      <em>+{{ formatNumber(pricing.filter_exclude_inactive) }} تومان</em>
    </button>
  </section>
</template>

<script setup>
import { computed, defineComponent, h } from 'vue';

const props = defineProps({
  modelValue: { type: Object, required: true },
  pricing: { type: Object, required: true },
});
const emit = defineEmits(['update:modelValue']);

const FilterGroup = defineComponent({
  props: { title: String, icon: String },
  setup(groupProps, { slots }) {
    return () => h('article', { class: 'filter-group' }, [
      h('h3', {}, [h('i', { class: ['bx', groupProps.icon] }), groupProps.title]),
      h('div', { class: 'filter-options' }, slots.default?.()),
    ]);
  },
});

const FilterOption = defineComponent({
  props: { label: String, hint: String, price: Number, active: Boolean },
  emits: ['click'],
  setup(optionProps, { emit: optionEmit }) {
    return () => h('button', {
      type: 'button',
      class: ['filter-option', { active: optionProps.active }],
      onClick: () => optionEmit('click'),
    }, [
      h('span', {}, [h('strong', {}, optionProps.label), optionProps.hint ? h('small', {}, optionProps.hint) : null]),
      h('em', {}, `+${formatNumber(optionProps.price)} ت`),
    ]);
  },
});

const activeCount = computed(() => Object.values(props.modelValue).filter(Boolean).length);
const update = (patch) => emit('update:modelValue', { ...props.modelValue, ...patch });
const toggle = (key, value) => update({ [key]: props.modelValue[key] === value ? null : value });
const toggleBoolean = (key) => update({ [key]: !props.modelValue[key] });
const clearAll = () => emit('update:modelValue', {
  gender: null,
  venue: null,
  grade: null,
  time: null,
  exclude_inactive: false,
});
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.filters { display:grid; gap:1rem; }
.filters > header { display:flex; align-items:end; justify-content:space-between; gap:1rem; }
.eyebrow { color:#e83d64; font-size:.75rem; font-weight:800; }
h2 { margin:.2rem 0 0; font-size:1.1rem; }
.clear-btn { border:0; background:transparent; color:#dc2626; font:inherit; font-size:.78rem; cursor:pointer; }
.filter-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
:deep(.filter-group) { padding:.9rem; border:1px solid var(--panel-border,#e2e8f0); border-radius: 10px; background:var(--panel-bg,#fff); }
:deep(.filter-group h3) { display:flex; align-items:center; gap:.4rem; margin:0 0 .65rem; font-size:.85rem; color:var(--text-main,#0f172a); }
:deep(.filter-group h3 i) { color:#e83d64; font-size:1.05rem; }
:deep(.filter-options) { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.45rem; }
:deep(.filter-option) { min-height:58px; display:flex; align-items:center; justify-content:space-between; gap:.35rem; padding:.55rem; border:1px solid var(--panel-border,#e2e8f0); border-radius: 10px; background:transparent; color:var(--text-main,#0f172a); text-align:right; font:inherit; cursor:pointer; transition:.18s ease; }
:deep(.filter-option:hover) { border-color:#e32652; transform:translateY(-1px); }
:deep(.filter-option.active) { border-color:#e32652; background:rgba(227,38,82,.1); box-shadow:inset 0 0 0 1px rgba(227,38,82,.1); }
:deep(.filter-option span) { display:grid; gap:.1rem; }
:deep(.filter-option strong) { font-size:.78rem; }
:deep(.filter-option small) { color:var(--text-muted,#64748b); font-size:.62rem; }
:deep(.filter-option em) { color:#7c3aed; font-size:.64rem; font-style:normal; white-space:nowrap; }
.negative-filter { display:grid; grid-template-columns:auto 1fr auto; align-items:center; gap:.7rem; width:100%; padding:.85rem; border:1px solid var(--panel-border,#e2e8f0); border-radius: 10px; background:var(--panel-bg,#fff); color:var(--text-main,#0f172a); text-align:right; font:inherit; cursor:pointer; }
.negative-filter.active { border-color:#8b5cf6; background:rgba(139,92,246,.08); }
.negative-filter .check { width:24px; height:24px; display:grid; place-items:center; border:1px solid #cbd5e1; border-radius: 10px; color:transparent; }
.negative-filter.active .check { background:#7c3aed; border-color:#7c3aed; color:#fff; }
.negative-filter > span:nth-child(2) { display:grid; gap:.15rem; }
.negative-filter strong { font-size:.82rem; }
.negative-filter small { color:var(--text-muted,#64748b); font-size:.7rem; }
.negative-filter em { color:#7c3aed; font-size:.7rem; font-style:normal; }
@media (max-width:760px) { .filter-grid { grid-template-columns:1fr; } }
@media (max-width:420px) { :deep(.filter-options) { grid-template-columns:1fr; } .negative-filter { grid-template-columns:auto 1fr; } .negative-filter em { grid-column:2; } }
</style>
