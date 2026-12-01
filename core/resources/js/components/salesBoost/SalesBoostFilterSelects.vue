<template>
  <section class="filter-selects">
    <header>
      <div>
        <span class="eyebrow">هدف‌گیری هوشمند</span>
        <h3>فیلتر مخاطبان</h3>
        <p>بدون انتخاب، ارسال سراسری است. هر فیلتر هزینه هر پیامک را کمی افزایش می‌دهد.</p>
      </div>
      <button v-if="activeCount" type="button" class="clear-btn" @click="clearAll">پاک‌کردن</button>
    </header>

    <div class="select-grid">
      <label>
        <span>جنسیت <em v-if="pricing.filter_gender">(+{{ formatNumber(pricing.filter_gender) }} ت)</em></span>
        <UiSelect :model-value="modelValue.gender" :options="genderOptions" placeholder="همه · بدون فیلتر" @update:model-value="patch('gender', $event)" />
      </label>

      <label>
        <span>سلیقه مکانی</span>
        <UiSelect :model-value="modelValue.venue" :options="venueOptions" placeholder="همه · بدون فیلتر" @update:model-value="patch('venue', $event)" />
      </label>

      <label>
        <span>گرید مشتری <em v-if="pricing.filter_grade">(+{{ formatNumber(pricing.filter_grade) }} ت)</em></span>
        <UiSelect :model-value="modelValue.grade" :options="gradeOptions" placeholder="همه · بدون فیلتر" @update:model-value="patch('grade', $event)" />
      </label>

      <label>
        <span>سلیقه زمانی</span>
        <UiSelect :model-value="modelValue.time" :options="timeOptions" placeholder="همه · بدون فیلتر" @update:model-value="patch('time', $event)" />
      </label>
    </div>

    <button
      type="button"
      :class="['exclude-toggle', { active: modelValue.exclude_inactive }]"
      @click="patch('exclude_inactive', !modelValue.exclude_inactive)"
    >
      <span class="check"><i class="bx bx-check"></i></span>
      <span class="copy">
        <strong>حذف مشتریان خاموش</strong>
        <small>کسانی که یک ماه گذشته خریدی نداشته‌اند</small>
      </span>
      <em>+{{ formatNumber(pricing.filter_exclude_inactive) }} ت</em>
    </button>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import UiSelect from '../ui/UiSelect.vue';

const props = defineProps({
  modelValue: { type: Object, required: true },
  pricing: { type: Object, required: true },
});

const emit = defineEmits(['update:modelValue']);

const activeCount = computed(() => Object.values(props.modelValue).filter(Boolean).length);

const patch = (key, value) => {
  emit('update:modelValue', { ...props.modelValue, [key]: value });
};

const genderOptions = computed(() => [
  { value: '', label: 'همه · بدون فیلتر' },
  { value: 'male', label: `آقایان (+${formatNumber(props.pricing.filter_gender)} ت)` },
  { value: 'female', label: `بانوان (+${formatNumber(props.pricing.filter_gender)} ت)` },
]);

const venueOptions = computed(() => [
  { value: '', label: 'همه · بدون فیلتر' },
  { value: 'cafe', label: `کافه (+${formatNumber(props.pricing.filter_venue_cafe)} ت)` },
  { value: 'restaurant', label: `رستوران (+${formatNumber(props.pricing.filter_venue_restaurant)} ت)` },
]);

const gradeOptions = computed(() => [
  { value: '', label: 'همه · بدون فیلتر' },
  { value: 'high', label: `پرخرج · بیش از ۱M (+${formatNumber(props.pricing.filter_grade)} ت)` },
  { value: 'low', label: `کم‌خرج · کمتر از ۱M (+${formatNumber(props.pricing.filter_grade)} ت)` },
]);

const timeOptions = computed(() => [
  { value: '', label: 'همه · بدون فیلتر' },
  { value: 'day', label: `صبح تا عصر (+${formatNumber(props.pricing.filter_time_day)} ت)` },
  { value: 'night', label: `عصر تا شب (+${formatNumber(props.pricing.filter_time_night)} ت)` },
]);

const clearAll = () => {
  emit('update:modelValue', {
    gender: '',
    venue: '',
    grade: '',
    time: '',
    exclude_inactive: false,
  });
};

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.filter-selects {
  display: grid;
  gap: 1rem;
}

header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.eyebrow {
  color: #e83d64;
  font-size: 0.72rem;
  font-weight: 800;
}

h3 {
  margin: 0.15rem 0 0;
  font-size: 1rem;
}

header p {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.7rem;
  line-height: 1.7;
}

.clear-btn {
  border: 0;
  background: transparent;
  color: #dc2626;
  font: inherit;
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}

.select-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}

label {
  display: grid;
  gap: 0.4rem;
}

label > span {
  font-size: 0.74rem;
  font-weight: 800;
  color: var(--text-main, #0f172a);
}

label em {
  color: #7c3aed;
  font-style: normal;
  font-weight: 600;
  font-size: 0.65rem;
}

.exclude-toggle {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 0.7rem;
  width: 100%;
  padding: 0.85rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  text-align: right;
  font: inherit;
  cursor: pointer;
  transition: border-color 0.18s ease, background 0.18s ease;
}

.exclude-toggle.active {
  border-color: #8b5cf6;
  background: rgba(139, 92, 246, 0.06);
}

.exclude-toggle .check {
  width: 24px;
  height: 24px;
  display: grid;
  place-items: center;
  border: 1px solid var(--btn-border, #cbd5e1);
  border-radius: 10px;
  color: transparent;
}

.exclude-toggle.active .check {
  background: #7c3aed;
  border-color: #7c3aed;
  color: #fff;
}

.copy {
  display: grid;
  gap: 0.12rem;
}

.copy strong {
  font-size: 0.78rem;
}

.copy small {
  color: var(--text-muted, #64748b);
  font-size: 0.66rem;
}

.exclude-toggle em {
  color: #7c3aed;
  font-size: 0.68rem;
  font-style: normal;
  white-space: nowrap;
}

.app-shell[data-theme='dark'] .exclude-toggle.active {
  background: rgba(139, 92, 246, 0.14);
}

@media (max-width: 600px) {
  .select-grid {
    grid-template-columns: 1fr;
  }
}
</style>
