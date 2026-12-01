<template>
  <div class="smart-datetime">
    <div class="selection-banner" :class="{ filled: hasSelection, expert: mode === 'expert' }">
      <i :class="mode === 'expert' ? 'bx bx-user-voice' : 'bx bx-calendar-check'"></i>
      <div>
        <strong>{{ bannerTitle }}</strong>
        <small>{{ bannerSubtitle }}</small>
      </div>
      <button v-if="hasSelection || mode === 'expert'" type="button" class="clear-btn" @click="clearSelection">پاک</button>
    </div>

    <section class="block">
      <header class="block-head">
        <span>پیشنهاد هوشمند</span>
        <small>بر اساس بهترین زمان‌های ارسال پیامک</small>
      </header>
      <div class="preset-row">
        <button
          v-for="preset in smartPresets"
          :key="preset.id"
          type="button"
          class="preset-card"
          :class="{ active: activePresetId === preset.id, featured: preset.featured }"
          @click="applyPreset(preset)"
        >
          <span v-if="preset.featured" class="preset-badge">پیشنهاد</span>
          <strong>{{ preset.label }}</strong>
          <small>{{ preset.sub }}</small>
        </button>
      </div>
    </section>

    <template v-if="mode === 'custom'">
      <section class="block">
        <header class="block-head">
          <span>انتخاب روز</span>
          <small>{{ formatFa(viewMonth.jm) }} {{ formatFa(viewMonth.jy) }}</small>
        </header>
        <div class="day-scroll">
          <button
            v-for="day in upcomingDays"
            :key="day.key"
            type="button"
            class="day-card"
            :class="{
              active: isSameDay(day, selectedDay),
              today: day.isToday,
              weekend: day.isWeekend,
            }"
            @click="selectDay(day)"
          >
            <em>{{ day.relative }}</em>
            <strong>{{ formatFa(day.jd) }}</strong>
            <small>{{ day.weekday }}</small>
          </button>
        </div>
      </section>

      <section v-if="selectedDay" class="block">
        <header class="block-head">
          <span>انتخاب ساعت</span>
          <small>ساعات پر بازده برای رستوران و کافه</small>
        </header>
        <div class="time-grid">
          <button
            v-for="slot in availableSlots"
            :key="slot.key"
            type="button"
            class="time-slot"
            :class="{
              active: isSameSlot(slot),
              recommended: slot.recommended,
              disabled: slot.disabled,
            }"
            :disabled="slot.disabled"
            @click="selectSlot(slot)"
          >
            <span v-if="slot.recommended" class="slot-badge">⭐</span>
            <strong>{{ slot.label }}</strong>
            <small>{{ slot.period }}</small>
            <em v-if="slot.hint">{{ slot.hint }}</em>
          </button>
        </div>
      </section>

      <details class="more-dates">
        <summary><i class="bx bx-calendar"></i> تاریخ‌های دورتر</summary>
        <div class="more-body">
          <div class="month-nav">
            <button type="button" aria-label="ماه قبل" :disabled="!canPrevMonth" @click="shiftMonth(-1)">
              <i class="bx bx-chevron-right"></i>
            </button>
            <span>{{ monthLabel }}</span>
            <button type="button" aria-label="ماه بعد" @click="shiftMonth(1)">
              <i class="bx bx-chevron-left"></i>
            </button>
          </div>
          <div class="calendar-grid">
            <span v-for="name in weekdayHeaders" :key="name" class="weekday">{{ name }}</span>
            <span v-for="blank in calendarBlanks" :key="'b-' + blank" class="blank"></span>
            <button
              v-for="day in calendarDays"
              :key="day.key"
              type="button"
              class="cal-day"
              :class="{
                active: selectedDay && isSameDay(day, selectedDay),
                disabled: day.disabled,
                today: day.isToday,
              }"
              :disabled="day.disabled"
              @click="selectDay(day)"
            >
              {{ formatFa(day.jd) }}
            </button>
          </div>
        </div>
      </details>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import {
  JALALI_MONTHS,
  jalaaliMonthLength,
  pad2,
  parseIsoLocal,
  toGregorian,
  toIsoLocal,
  toJalaali,
} from '../../utils/jalali';

const props = defineProps({
  modelValue: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const WEEKDAY_HEADERS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
const WEEKDAY_NAMES = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه', 'شنبه'];
const TIME_SLOTS = [
  { hour: 10, minute: 0, period: 'صبح', hint: 'شروع روز', recommended: false },
  { hour: 12, minute: 30, period: 'ناهار', hint: 'بیشترین بازده', recommended: true },
  { hour: 17, minute: 0, period: 'عصر', hint: 'قبل از شام', recommended: false },
  { hour: 19, minute: 0, period: 'شام', hint: 'ساعت شلوغ', recommended: true },
  { hour: 20, minute: 30, period: 'شب', hint: 'پیشنهاد ویژه', recommended: true },
  { hour: 21, minute: 30, period: 'شب', hint: 'یادآوری', recommended: false },
];

const mode = ref('custom');
const activePresetId = ref('');
const selectedDay = ref(null);
const selectedHour = ref(null);
const selectedMinute = ref(null);

const now = () => {
  const d = new Date();
  d.setSeconds(0, 0);
  return d;
};

const todayJ = toJalaali(now().getFullYear(), now().getMonth() + 1, now().getDate());
const viewMonth = ref({ jy: todayJ.jy, jm: todayJ.jm });

const formatFa = (value) => Number(value).toLocaleString('fa-IR');

const makeDay = (date, offset = 0) => {
  const j = toJalaali(date.getFullYear(), date.getMonth() + 1, date.getDate());
  const weekday = WEEKDAY_NAMES[date.getDay()];
  let relative = weekday;
  if (offset === 0) relative = 'امروز';
  else if (offset === 1) relative = 'فردا';
  else if (offset === 2) relative = 'پس‌فردا';

  return {
    key: `${j.jy}-${j.jm}-${j.jd}`,
    jy: j.jy,
    jm: j.jm,
    jd: j.jd,
    date,
    offset,
    weekday,
    relative,
    isToday: offset === 0,
    isWeekend: date.getDay() === 5,
    monthLabel: JALALI_MONTHS.find((m) => m.value === j.jm)?.label || '',
  };
};

const addDays = (base, count) => {
  const d = new Date(base);
  d.setDate(d.getDate() + count);
  d.setHours(12, 0, 0, 0);
  return d;
};

const dayTimestamp = (day, hour, minute) => {
  if (!day) return null;
  try {
    const { gy, gm, gd } = toGregorian(day.jy, day.jm, day.jd);
    return new Date(gy, gm - 1, gd, hour, minute, 0, 0).getTime();
  } catch {
    return null;
  }
};

const minTimestamp = () => now().getTime();

const isDayPast = (day) => {
  const ts = dayTimestamp(day, 23, 59);
  return ts !== null && ts < minTimestamp();
};

const isSameDay = (a, b) => a && b && a.key === b.key;

const isSameSlot = (slot) => (
  selectedHour.value === slot.hour
  && selectedMinute.value === slot.minute
);

const hasSelection = computed(() => Boolean(
  mode.value === 'custom'
  && selectedDay.value
  && selectedHour.value !== null
  && selectedMinute.value !== null,
));

const monthLabel = computed(() => {
  const month = JALALI_MONTHS.find((m) => m.value === viewMonth.value.jm);
  return `${month?.label || ''} ${formatFa(viewMonth.value.jy)}`;
});

const upcomingDays = computed(() => {
  const base = now();
  base.setHours(12, 0, 0, 0);
  return Array.from({ length: 14 }, (_, i) => makeDay(addDays(base, i), i))
    .filter((day) => !isDayPast(day));
});

const calendarDays = computed(() => {
  const { jy, jm } = viewMonth.value;
  const length = jalaaliMonthLength(jy, jm);
  const days = [];

  for (let jd = 1; jd <= length; jd += 1) {
    const { gy, gm, gd } = toGregorian(jy, jm, jd);
    const date = new Date(gy, gm - 1, gd, 12, 0, 0, 0);
    const day = makeDay(date, -1);
    day.disabled = isDayPast(day);
    days.push(day);
  }

  return days;
});

const calendarBlanks = computed(() => {
  if (!calendarDays.value.length) return 0;
  const { gy, gm, gd } = toGregorian(viewMonth.value.jy, viewMonth.value.jm, 1);
  const first = new Date(gy, gm - 1, gd).getDay();
  return (first + 1) % 7;
});

const weekdayHeaders = WEEKDAY_HEADERS;

const canPrevMonth = computed(() => {
  const { jy, jm } = viewMonth.value;
  return jy > todayJ.jy || (jy === todayJ.jy && jm > todayJ.jm);
});

const availableSlots = computed(() => TIME_SLOTS.map((slot) => {
  const ts = dayTimestamp(selectedDay.value, slot.hour, slot.minute);
  const disabled = ts === null || ts < minTimestamp();
  return {
    ...slot,
    key: `${slot.hour}-${slot.minute}`,
    label: `${formatFa(pad2(slot.hour))}:${formatFa(pad2(slot.minute))}`,
    disabled,
  };
}));

const buildPreset = (id, label, sub, dayOffset, hour, minute, featured = false) => {
  const date = addDays(now(), dayOffset);
  const day = makeDay(date, dayOffset);
  const ts = dayTimestamp(day, hour, minute);
  if (ts === null || ts < minTimestamp()) return null;
  return {
    id,
    label,
    sub,
    featured,
    day,
    hour,
    minute,
  };
};

const smartPresets = computed(() => {
  const items = [];
  const hour = now().getHours();

  if (hour < 19) {
    const tonight = buildPreset('tonight', 'امشب', '۲۰:۳۰ · اوج شب', 0, 20, 30, hour >= 17);
    if (tonight) items.push(tonight);
  }

  const tomorrowLunch = buildPreset('tomorrow_lunch', 'فردا', '۱۲:۳۰ · ناهار', 1, 12, 30, true);
  if (tomorrowLunch) items.push(tomorrowLunch);

  const tomorrowDinner = buildPreset('tomorrow_dinner', 'فردا', '۲۰:۳۰ · شام', 1, 20, 30, false);
  if (tomorrowDinner) items.push(tomorrowDinner);

  const dayAfter = buildPreset('day_after', 'پس‌فردا', '۱۹:۰۰ · قبل شام', 2, 19, 0, false);
  if (dayAfter) items.push(dayAfter);

  let fridayOffset = null;
  for (let i = 0; i <= 13; i += 1) {
    const d = addDays(now(), i);
    if (d.getDay() === 5) {
      fridayOffset = i;
      break;
    }
  }
  if (fridayOffset !== null && fridayOffset > 0) {
    const friday = buildPreset('friday_noon', 'جمعه', '۱۲:۳۰ · ظهر آخر هفته', fridayOffset, 12, 30, fridayOffset <= 3);
    if (friday) items.push(friday);
  }

  items.push({
    id: 'expert',
    label: 'انعطاف با کارشناس',
    sub: 'زمان را بعداً هماهنگ کنیم',
    featured: false,
    expert: true,
  });

  return items;
});

const bannerTitle = computed(() => {
  if (mode.value === 'expert') return 'زمان با کارشناس هماهنگ می‌شود';
  if (!hasSelection.value) return 'زمان ارسال را انتخاب کنید';
  const month = JALALI_MONTHS.find((m) => m.value === selectedDay.value.jm)?.label || '';
  return `${selectedDay.value.relative} · ${formatFa(selectedDay.value.jd)} ${month}`;
});

const bannerSubtitle = computed(() => {
  if (mode.value === 'expert') return 'می‌توانید در یادداشت محدودیت زمانی بنویسید';
  if (!hasSelection.value) return 'پیشنهاد هوشمند را بزنید یا روز و ساعت را خودتان انتخاب کنید';
  const slot = TIME_SLOTS.find((s) => s.hour === selectedHour.value && s.minute === selectedMinute.value);
  return `${formatFa(pad2(selectedHour.value))}:${formatFa(pad2(selectedMinute.value))} · ${slot?.period || 'ساعت انتخابی'}`;
});

const emitValue = () => {
  if (mode.value === 'expert') {
    emit('update:modelValue', '');
    return;
  }
  if (!selectedDay.value || selectedHour.value === null || selectedMinute.value === null) {
    emit('update:modelValue', '');
    return;
  }
  const ts = dayTimestamp(selectedDay.value, selectedHour.value, selectedMinute.value);
  if (!ts || ts < minTimestamp()) {
    emit('update:modelValue', '');
    return;
  }
  const { gy, gm, gd } = toGregorian(selectedDay.value.jy, selectedDay.value.jm, selectedDay.value.jd);
  emit('update:modelValue', toIsoLocal(gy, gm, gd, selectedHour.value, selectedMinute.value));
};

const applyPreset = (preset) => {
  activePresetId.value = preset.id;
  if (preset.expert) {
    mode.value = 'expert';
    selectedDay.value = null;
    selectedHour.value = null;
    selectedMinute.value = null;
    emitValue();
    return;
  }
  mode.value = 'custom';
  selectedDay.value = preset.day;
  selectedHour.value = preset.hour;
  selectedMinute.value = preset.minute;
  viewMonth.value = { jy: preset.day.jy, jm: preset.day.jm };
  emitValue();
};

const selectDay = (day) => {
  if (day.disabled || isDayPast(day)) return;
  mode.value = 'custom';
  activePresetId.value = '';
  selectedDay.value = day;
  viewMonth.value = { jy: day.jy, jm: day.jm };
  if (selectedHour.value === null) {
    const firstOpen = availableSlots.value.find((slot) => !slot.disabled);
    if (firstOpen) {
      selectedHour.value = firstOpen.hour;
      selectedMinute.value = firstOpen.minute;
    }
  } else {
    const current = availableSlots.value.find(
      (slot) => slot.hour === selectedHour.value && slot.minute === selectedMinute.value,
    );
    if (!current || current.disabled) {
      const firstOpen = availableSlots.value.find((slot) => !slot.disabled);
      selectedHour.value = firstOpen?.hour ?? null;
      selectedMinute.value = firstOpen?.minute ?? null;
    }
  }
  emitValue();
};

const selectSlot = (slot) => {
  if (slot.disabled) return;
  mode.value = 'custom';
  activePresetId.value = '';
  selectedHour.value = slot.hour;
  selectedMinute.value = slot.minute;
  emitValue();
};

const clearSelection = () => {
  mode.value = 'custom';
  activePresetId.value = '';
  selectedDay.value = null;
  selectedHour.value = null;
  selectedMinute.value = null;
  emitValue();
};

const shiftMonth = (step) => {
  let { jy, jm } = viewMonth.value;
  jm += step;
  if (jm > 12) {
    jm = 1;
    jy += 1;
  } else if (jm < 1) {
    jm = 12;
    jy -= 1;
  }
  if (jy < todayJ.jy || (jy === todayJ.jy && jm < todayJ.jm)) {
    viewMonth.value = { jy: todayJ.jy, jm: todayJ.jm };
    return;
  }
  viewMonth.value = { jy, jm };
};

const loadFromModel = (value) => {
  if (!value) {
    clearSelection();
    return;
  }
  const parsed = parseIsoLocal(value);
  if (!parsed) return;
  const jalali = toJalaali(parsed.gy, parsed.gm, parsed.gd);
  const date = new Date(parsed.gy, parsed.gm - 1, parsed.gd, 12, 0, 0, 0);
  const offset = Math.round((date.setHours(0, 0, 0, 0) - now().setHours(0, 0, 0, 0)) / 86400000);
  mode.value = 'custom';
  activePresetId.value = '';
  selectedDay.value = makeDay(new Date(parsed.gy, parsed.gm - 1, parsed.gd, 12, 0, 0, 0), offset);
  selectedHour.value = parsed.hour;
  selectedMinute.value = parsed.minute;
  viewMonth.value = { jy: jalali.jy, jm: jalali.jm };
};

watch(() => props.modelValue, (value) => {
  if (!value && mode.value === 'expert') return;
  if (!value) {
    if (!selectedDay.value && activePresetId.value !== 'expert') return;
    if (mode.value === 'expert') return;
    clearSelection();
    return;
  }
  const parsed = parseIsoLocal(value);
  if (!parsed) return;
  if (selectedDay.value && selectedHour.value !== null && selectedMinute.value !== null) {
    const { gy, gm, gd } = toGregorian(selectedDay.value.jy, selectedDay.value.jm, selectedDay.value.jd);
    const current = toIsoLocal(gy, gm, gd, selectedHour.value, selectedMinute.value);
    if (current === value) return;
  }
  loadFromModel(value);
}, { immediate: true });
</script>

<style scoped>
.smart-datetime {
  display: grid;
  gap: 0.85rem;
}

.selection-banner {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 0.65rem;
  padding: 0.75rem 0.85rem;
  border: 1px dashed var(--btn-border, #cbd5e1);
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-muted, #64748b);
}

.selection-banner i {
  font-size: 1.35rem;
}

.selection-banner div {
  display: grid;
  gap: 0.1rem;
}

.selection-banner strong {
  font-size: 0.78rem;
  color: inherit;
}

.selection-banner small {
  font-size: 0.65rem;
  line-height: 1.6;
}

.selection-banner.filled {
  border-style: solid;
  border-color: #f2a3b5;
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.12), rgba(227, 38, 82, 0.04));
  color: #e32652;
}

.selection-banner.expert {
  border-color: #c4b5fd;
  background: linear-gradient(135deg, #ede9fe, #f5f3ff);
  color: #6d28d9;
}

.app-shell[data-theme='dark'] .selection-banner.filled {
  border-color: rgba(242, 163, 181, 0.4);
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.16), rgba(168, 26, 60, 0.1));
  color: #f2a3b5;
}

.app-shell[data-theme='dark'] .selection-banner.expert {
  border-color: rgba(167, 139, 250, 0.4);
  background: linear-gradient(135deg, rgba(139, 92, 246, 0.18), rgba(167, 139, 250, 0.1));
  color: #c4b5fd;
}

.clear-btn {
  border: 0;
  background: color-mix(in srgb, var(--panel-bg, #fff) 65%, transparent);
  color: inherit;
  font: inherit;
  font-size: 0.62rem;
  font-weight: 800;
  padding: 0.35rem 0.55rem;
  border-radius: 10px;
  cursor: pointer;
}

.block {
  display: grid;
  gap: 0.55rem;
}

.block-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.5rem;
}

.block-head span {
  font-size: 0.72rem;
  font-weight: 800;
  color: var(--text-main, #0f172a);
}

.block-head small {
  color: var(--text-muted, #64748b);
  font-size: 0.62rem;
}

.preset-row {
  display: flex;
  gap: 0.45rem;
  overflow-x: auto;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
  padding-bottom: 0.15rem;
}

.preset-row::-webkit-scrollbar {
  display: none;
}

.preset-card {
  position: relative;
  flex: 0 0 auto;
  scroll-snap-align: start;
  min-width: 118px;
  display: grid;
  gap: 0.12rem;
  padding: 0.65rem 0.7rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  text-align: right;
  font: inherit;
  cursor: pointer;
  transition: 0.15s ease;
}

.preset-card strong {
  font-size: 0.74rem;
}

.preset-card small {
  color: var(--text-muted, #64748b);
  font-size: 0.6rem;
  line-height: 1.5;
}

.preset-card.active {
  border-color: #e83d64;
  background: rgba(227, 38, 82, 0.12);
  box-shadow: 0 8px 18px rgba(201, 31, 71, 0.12);
}

.preset-card.featured:not(.active) {
  border-color: #f2a3b5;
}

.app-shell[data-theme='dark'] .preset-card.active {
  background: rgba(227, 38, 82, 0.18);
  box-shadow: none;
}

.preset-badge {
  position: absolute;
  top: -0.35rem;
  left: 0.55rem;
  padding: 0.12rem 0.4rem;
  border-radius: 10px;
  background: #e83d64;
  color: #fff;
  font-size: 0.52rem;
  font-weight: 800;
}

.day-scroll {
  display: flex;
  gap: 0.4rem;
  overflow-x: auto;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
  padding-bottom: 0.1rem;
}

.day-scroll::-webkit-scrollbar {
  display: none;
}

.day-card {
  flex: 0 0 auto;
  scroll-snap-align: start;
  width: 68px;
  display: grid;
  gap: 0.08rem;
  justify-items: center;
  padding: 0.55rem 0.35rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  font: inherit;
  cursor: pointer;
  transition: 0.15s ease;
}

.day-card em {
  font-style: normal;
  font-size: 0.58rem;
  font-weight: 800;
  color: var(--text-muted, #64748b);
}

.day-card strong {
  font-size: 1rem;
}

.day-card small {
  font-size: 0.58rem;
  color: var(--text-muted, #64748b);
}

.day-card.today {
  border-color: #fdba74;
  background: #fff7ed;
}

.day-card.weekend small {
  color: #7c3aed;
}

.day-card.active {
  border-color: #e83d64;
  background: rgba(227, 38, 82, 0.12);
  box-shadow: 0 6px 16px rgba(201, 31, 71, 0.14);
}

.app-shell[data-theme='dark'] .day-card.today {
  background: rgba(251, 146, 60, 0.16);
}

.app-shell[data-theme='dark'] .day-card.active {
  background: rgba(227, 38, 82, 0.18);
  box-shadow: none;
}

.time-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.45rem;
}

.time-slot {
  position: relative;
  display: grid;
  gap: 0.08rem;
  padding: 0.65rem 0.55rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  text-align: center;
  font: inherit;
  cursor: pointer;
  transition: 0.15s ease;
}

.time-slot strong {
  font-size: 0.82rem;
}

.time-slot small {
  font-size: 0.62rem;
  color: var(--text-muted, #64748b);
}

.time-slot em {
  font-style: normal;
  font-size: 0.55rem;
  color: #e83d64;
  font-weight: 700;
}

.time-slot.recommended:not(.active) {
  border-color: #f2a3b5;
  background: #f8fbff;
}

.time-slot.active {
  border-color: #e83d64;
  background: rgba(227, 38, 82, 0.12);
}

.time-slot.disabled {
  opacity: 0.38;
  cursor: not-allowed;
}

.app-shell[data-theme='dark'] .time-slot.recommended:not(.active) {
  background: rgba(227, 38, 82, 0.08);
}

.app-shell[data-theme='dark'] .time-slot.active {
  background: rgba(227, 38, 82, 0.18);
}

.app-shell[data-theme='dark'] .time-slot em {
  color: #f2a3b5;
}

.slot-badge {
  position: absolute;
  top: 0.35rem;
  left: 0.4rem;
  font-size: 0.62rem;
}

.more-dates {
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  overflow: hidden;
}

.more-dates summary {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.7rem 0.85rem;
  cursor: pointer;
  font-size: 0.72rem;
  font-weight: 800;
  color: var(--text-muted, #475569);
  list-style: none;
}

.more-dates summary::-webkit-details-marker {
  display: none;
}

.more-body {
  display: grid;
  gap: 0.65rem;
  padding: 0 0.85rem 0.85rem;
}

.month-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.month-nav button {
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 10px;
  background: var(--nav-hover, #f1f5f9);
  color: var(--text-muted, #475569);
  cursor: pointer;
}

.month-nav button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.month-nav span {
  font-size: 0.76rem;
  font-weight: 800;
  color: var(--text-main, #0f172a);
}

.calendar-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 0.3rem;
}

.weekday,
.blank,
.cal-day {
  display: grid;
  place-items: center;
  min-height: 34px;
  font-size: 0.68rem;
}

.weekday {
  color: var(--text-muted, #94a3b8);
  font-weight: 800;
}

.cal-day {
  border: 1px solid transparent;
  border-radius: 10px;
  background: transparent;
  color: var(--text-main, #0f172a);
  font: inherit;
  font-weight: 800;
  cursor: pointer;
}

.cal-day.today {
  background: #fff7ed;
  border-color: #fdba74;
}

.cal-day.active {
  background: rgba(227, 38, 82, 0.12);
  border-color: #e83d64;
  color: #e32652;
}

.cal-day.disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.app-shell[data-theme='dark'] .cal-day.today {
  background: rgba(251, 146, 60, 0.16);
}

.app-shell[data-theme='dark'] .cal-day.active {
  background: rgba(227, 38, 82, 0.18);
  color: #f2a3b5;
}

@media (max-width: 560px) {
  .time-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
