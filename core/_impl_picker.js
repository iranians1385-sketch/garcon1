const fs = require("fs");
const path = "C:/xampp/htdocs/garcon/core/resources/js/components/menu/JalaliBirthDatePicker.vue";

const content = `<template>
  <div class="mm-jcal" dir="rtl">
    <div class="mm-jcal__head">
      <span class="mm-jcal__label">{{ label }}</span>
      <span v-if="summary" class="mm-jcal__summary pelak">{{ summary }}</span>
    </div>

    <div class="mm-jcal__toolbar">
      <button type="button" class="mm-jcal__nav" aria-label="ماه قبل" @click="shiftMonth(-1)">
        ‹
      </button>
      <div class="mm-jcal__title">
        <button type="button" class="mm-jcal__pill" @click="mode = mode === 'year' ? 'day' : 'year'">
          {{ viewYear }}
        </button>
        <strong>{{ monthName }}</strong>
      </div>
      <button type="button" class="mm-jcal__nav" aria-label="ماه بعد" @click="shiftMonth(1)">
        ›
      </button>
    </div>

    <div v-if="mode === 'year'" class="mm-jcal__years" role="listbox" aria-label="سال تولد">
      <button
        v-for="y in yearOptions"
        :key="y"
        type="button"
        class="mm-jcal__year"
        :class="{ 'is-active': y === viewYear }"
        role="option"
        :aria-selected="y === viewYear"
        @click="pickYear(y)"
      >
        {{ y }}
      </button>
    </div>

    <template v-else>
      <div class="mm-jcal__weekdays" aria-hidden="true">
        <span v-for="d in weekdays" :key="d">{{ d }}</span>
      </div>
      <div class="mm-jcal__grid" role="listbox" aria-label="روز تولد">
        <button
          v-for="(cell, idx) in cells"
          :key="idx"
          type="button"
          class="mm-jcal__day"
          :class="{
            'is-empty': !cell.day,
            'is-active': cell.day && cell.day === modelDay && viewMonth === modelMonth && viewYear === modelYear,
            'is-today': cell.isToday,
          }"
          :disabled="!cell.day"
          role="option"
          :aria-selected="Boolean(cell.day && cell.day === modelDay && viewMonth === modelMonth && viewYear === modelYear)"
          @click="cell.day && pickDay(cell.day)"
        >
          <span v-if="cell.day">{{ cell.day }}</span>
        </button>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import {
  JALALI_MONTHS,
  JALALI_WEEKDAYS,
  formatJalaliDisplay,
  jalaaliMonthLength,
  jalaliToIsoDate,
  jalaliWeekdayIndex,
  toJalaali,
} from '../../utils/jalali';

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({ jy: 0, jm: 0, jd: 0 }),
  },
  label: { type: String, default: 'تاریخ تولد (شمسی)' },
  minYear: { type: Number, default: 1300 },
  maxYear: { type: Number, default: 0 },
});

const emit = defineEmits(['update:modelValue', 'change']);

const now = new Date();
const todayJ = toJalaali(now.getFullYear(), now.getMonth() + 1, now.getDate());
const resolvedMaxYear = computed(() => props.maxYear || todayJ.jy);

const modelYear = computed(() => Number(props.modelValue?.jy || 0) || 0);
const modelMonth = computed(() => Number(props.modelValue?.jm || 0) || 0);
const modelDay = computed(() => Number(props.modelValue?.jd || 0) || 0);

const defaultViewYear = Math.min(
  resolvedMaxYear.value,
  Math.max(props.minYear, modelYear.value || todayJ.jy - 25),
);
const viewYear = ref(defaultViewYear);
const viewMonth = ref(modelMonth.value || todayJ.jm);
const mode = ref('day');

watch(
  () => props.modelValue,
  (val) => {
    if (val?.jy) viewYear.value = Number(val.jy);
    if (val?.jm) viewMonth.value = Number(val.jm);
  },
  { deep: true },
);

const weekdays = JALALI_WEEKDAYS;

const monthName = computed(() => {
  const row = JALALI_MONTHS.find((m) => m.value === viewMonth.value);
  return row?.label || '';
});

const summary = computed(() => {
  if (!modelDay.value || !modelMonth.value) return '';
  return formatJalaliDisplay(modelYear.value, modelMonth.value, modelDay.value);
});

const yearOptions = computed(() => {
  const list = [];
  for (let y = resolvedMaxYear.value; y >= props.minYear; y -= 1) list.push(y);
  return list;
});

const cells = computed(() => {
  const len = jalaaliMonthLength(viewYear.value, viewMonth.value);
  const start = jalaliWeekdayIndex(viewYear.value, viewMonth.value, 1);
  const out = [];
  for (let i = 0; i < start; i += 1) out.push({ day: 0 });
  for (let d = 1; d <= len; d += 1) {
    out.push({
      day: d,
      isToday: viewYear.value === todayJ.jy && viewMonth.value === todayJ.jm && d === todayJ.jd,
    });
  }
  while (out.length % 7 !== 0) out.push({ day: 0 });
  return out;
});

const emitValue = (jy, jm, jd) => {
  const payload = {
    jy,
    jm,
    jd,
    birthYear: jy,
    birthMonth: jm,
    birthDay: jd,
    birthdateJalali: formatJalaliDisplay(jy, jm, jd),
    birthdateIso: jalaliToIsoDate(jy, jm, jd),
  };
  emit('update:modelValue', payload);
  emit('change', payload);
};

const pickDay = (day) => {
  emitValue(viewYear.value, viewMonth.value, day);
};

const pickYear = (y) => {
  viewYear.value = y;
  mode.value = 'day';
  if (modelDay.value && modelMonth.value) {
    const maxDay = jalaaliMonthLength(y, modelMonth.value);
    const jd = Math.min(modelDay.value, maxDay);
    emitValue(y, modelMonth.value, jd);
  }
};

const shiftMonth = (delta) => {
  let jm = viewMonth.value + delta;
  let jy = viewYear.value;
  if (jm < 1) {
    jm = 12;
    jy -= 1;
  } else if (jm > 12) {
    jm = 1;
    jy += 1;
  }
  if (jy < props.minYear || jy > resolvedMaxYear.value) return;
  viewMonth.value = jm;
  viewYear.value = jy;
  mode.value = 'day';
};
</script>
`;

fs.writeFileSync(path, content, "utf8");
console.log("wrote JalaliBirthDatePicker", Buffer.byteLength(content, "utf8"));
