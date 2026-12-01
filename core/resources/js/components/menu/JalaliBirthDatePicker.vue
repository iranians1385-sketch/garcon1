<template>
  <div class="mm-jbirth" dir="rtl">
    <button
      type="button"
      class="mm-jbirth__field"
      :class="{ 'is-open': open, 'has-value': Boolean(summary) }"
      :aria-expanded="open ? 'true' : 'false'"
      :aria-controls="sheetId"
      :disabled="disabled"
      @click="toggleOpen"
    >
      <span class="mm-jbirth__field-text">
        <span class="mm-jbirth__field-label">{{ label }}</span>
        <span class="mm-jbirth__field-value" :class="{ 'is-placeholder': !summary }">
          {{ summary || placeholder }}
        </span>
      </span>
      <span class="mm-jbirth__chev" aria-hidden="true">{{ open ? '▴' : '▾' }}</span>
    </button>

    <Teleport to="body">
      <div
        v-if="open"
        class="mm-jbirth-overlay"
        @click.self="close"
      >
        <div
          :id="sheetId"
          class="mm-jbirth-sheet"
          role="dialog"
          aria-modal="true"
          :aria-label="label"
        >
          <div class="mm-jbirth-sheet__grab" aria-hidden="true" />
          <header class="mm-jbirth-sheet__head">
            <div>
              <h3 class="mm-jbirth-sheet__title">{{ label }}</h3>
              <p v-if="draftSummary" class="mm-jbirth-sheet__preview pelak">{{ draftSummary }}</p>
            </div>
            <button
              type="button"
              class="mm-jbirth-sheet__close"
              :aria-label="closeLabel"
              @click="close"
            >
              ×
            </button>
          </header>

          <div class="mm-jbirth-sheet__hint">{{ hint }}</div>

          <div class="mm-jbirth-cols" role="group" :aria-label="label">
            <div class="mm-jbirth-col">
              <div class="mm-jbirth-col__label">{{ yearLabel }}</div>
              <div
                ref="yearListRef"
                class="mm-jbirth-col__list"
                role="listbox"
                :aria-label="yearLabel"
              >
                <button
                  v-for="y in yearOptions"
                  :key="'y-' + y"
                  type="button"
                  class="mm-jbirth-opt"
                  :class="{ 'is-active': draftYear === y }"
                  role="option"
                  :aria-selected="draftYear === y"
                  :data-active="draftYear === y ? '1' : null"
                  @click="pickYear(y)"
                >
                  {{ y }}
                </button>
              </div>
            </div>

            <div class="mm-jbirth-col">
              <div class="mm-jbirth-col__label">{{ monthLabel }}</div>
              <div class="mm-jbirth-col__list" role="listbox" :aria-label="monthLabel">
                <button
                  v-for="m in months"
                  :key="'m-' + m.value"
                  type="button"
                  class="mm-jbirth-opt"
                  :class="{ 'is-active': draftMonth === m.value }"
                  role="option"
                  :aria-selected="draftMonth === m.value"
                  @click="pickMonth(m.value)"
                >
                  {{ m.label }}
                </button>
              </div>
            </div>

            <div class="mm-jbirth-col">
              <div class="mm-jbirth-col__label">{{ dayLabel }}</div>
              <div class="mm-jbirth-col__list" role="listbox" :aria-label="dayLabel">
                <button
                  v-for="d in dayOptions"
                  :key="'d-' + d"
                  type="button"
                  class="mm-jbirth-opt"
                  :class="{ 'is-active': draftDay === d }"
                  role="option"
                  :aria-selected="draftDay === d"
                  @click="pickDay(d)"
                >
                  {{ d }}
                </button>
              </div>
            </div>
          </div>

          <div class="mm-jbirth-sheet__actions">
            <button type="button" class="mm-cta-btn mm-cta-btn--secondary" @click="close">
              {{ cancelLabel }}
            </button>
            <button
              type="button"
              class="mm-cta-btn mm-cta-btn--primary"
              :disabled="!draftComplete"
              @click="confirm"
            >
              {{ confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import {
  JALALI_MONTHS,
  formatJalaliDisplay,
  jalaaliMonthLength,
  jalaliToIsoDate,
  toJalaali,
} from '../../utils/jalali';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({ jy: 0, jm: 0, jd: 0 }),
  },
  label: { type: String, default: 'تاریخ تولد (شمسی)' },
  placeholder: { type: String, default: 'تاریخ تولد' },
  hint: {
    type: String,
    default: 'سال، ماه و روز را انتخاب کنید',
  },
  yearLabel: { type: String, default: 'سال' },
  monthLabel: { type: String, default: 'ماه' },
  dayLabel: { type: String, default: 'روز' },
  confirmLabel: { type: String, default: 'تأیید' },
  cancelLabel: { type: String, default: 'انصراف' },
  closeLabel: { type: String, default: 'بستن' },
  minYear: { type: Number, default: 1300 },
  maxYear: { type: Number, default: 0 },
  disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'change']);

const sheetId = 'mm-jbirth-sheet-' + Math.random().toString(36).slice(2, 9);
const open = ref(false);
const yearListRef = ref(null);

const now = new Date();
const todayJ = toJalaali(now.getFullYear(), now.getMonth() + 1, now.getDate());
const resolvedMaxYear = computed(() => props.maxYear || todayJ.jy);

const modelYear = computed(() => Number(props.modelValue?.jy || props.modelValue?.birthYear || 0) || 0);
const modelMonth = computed(() => Number(props.modelValue?.jm || props.modelValue?.birthMonth || 0) || 0);
const modelDay = computed(() => Number(props.modelValue?.jd || props.modelValue?.birthDay || 0) || 0);

const draftYear = ref(0);
const draftMonth = ref(0);
const draftDay = ref(0);

const months = JALALI_MONTHS;

useScrollLock(open);

const summary = computed(() => {
  if (!modelDay.value || !modelMonth.value) return '';
  return formatJalaliDisplay(modelYear.value, modelMonth.value, modelDay.value);
});

const draftSummary = computed(() => {
  if (!draftDay.value || !draftMonth.value) return '';
  return formatJalaliDisplay(draftYear.value, draftMonth.value, draftDay.value);
});

const yearOptions = computed(() => {
  const list = [];
  for (let y = resolvedMaxYear.value; y >= props.minYear; y -= 1) list.push(y);
  return list;
});

const dayOptions = computed(() => {
  if (!draftYear.value || !draftMonth.value) {
    return Array.from({ length: 31 }, (_, i) => i + 1);
  }
  const total = jalaaliMonthLength(draftYear.value, draftMonth.value);
  return Array.from({ length: total }, (_, i) => i + 1);
});

const draftComplete = computed(() => {
  if (!draftYear.value || !draftMonth.value || !draftDay.value) return false;
  const max = jalaaliMonthLength(draftYear.value, draftMonth.value);
  return draftDay.value >= 1 && draftDay.value <= max;
});

const clampDay = () => {
  if (!draftYear.value || !draftMonth.value || !draftDay.value) return;
  const max = jalaaliMonthLength(draftYear.value, draftMonth.value);
  if (draftDay.value > max) draftDay.value = max;
};

const initDraft = () => {
  const fallbackYear = Math.min(
    resolvedMaxYear.value,
    Math.max(props.minYear, modelYear.value || todayJ.jy - 25),
  );
  draftYear.value = modelYear.value || fallbackYear;
  draftMonth.value = modelMonth.value || todayJ.jm;
  draftDay.value = modelDay.value || 0;
  clampDay();
};

const scrollActiveYearIntoView = async () => {
  await nextTick();
  const root = yearListRef.value;
  if (!root) return;
  const active = root.querySelector('[data-active="1"]');
  if (active && typeof active.scrollIntoView === 'function') {
    active.scrollIntoView({ block: 'center' });
  }
};

const toggleOpen = () => {
  if (props.disabled) return;
  if (open.value) {
    close();
    return;
  }
  initDraft();
  open.value = true;
  void scrollActiveYearIntoView();
};

const close = () => {
  open.value = false;
};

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

const pickYear = (y) => {
  draftYear.value = y;
  clampDay();
};

const pickMonth = (m) => {
  draftMonth.value = m;
  clampDay();
};

const pickDay = (d) => {
  draftDay.value = d;
};

const confirm = () => {
  if (!draftComplete.value) return;
  emitValue(draftYear.value, draftMonth.value, draftDay.value);
  close();
};

const onKeydown = (event) => {
  if (event.key === 'Escape' && open.value) {
    event.preventDefault();
    close();
  }
};

watch(open, (isOpen) => {
  if (isOpen) document.addEventListener('keydown', onKeydown);
  else document.removeEventListener('keydown', onKeydown);
});

onUnmounted(() => {
  document.removeEventListener('keydown', onKeydown);
});
</script>
