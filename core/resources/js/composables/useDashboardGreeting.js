import { computed } from 'vue';
import { JALALI_MONTHS, toJalaali } from '../utils/jalali';

export function getTimeGreeting(date = new Date()) {
  const hour = date.getHours();
  if (hour >= 5 && hour < 12) return 'صبح بخیر';
  if (hour >= 12 && hour < 17) return 'ظهر بخیر';
  if (hour >= 17 && hour < 21) return 'عصر بخیر';
  return 'شب بخیر';
}

export function getTodayJalaliLabel(date = new Date()) {
  const jalali = toJalaali(date.getFullYear(), date.getMonth() + 1, date.getDate());
  const month = JALALI_MONTHS.find((m) => m.value === jalali.jm)?.label || '';
  return `${jalali.jd.toLocaleString('fa-IR')} ${month} ${jalali.jy.toLocaleString('fa-IR')}`;
}

export function formatSmsBalance(value) {
  return Number(value || 0).toLocaleString('fa-IR');
}

export function useDashboardGreeting() {
  const timeGreeting = computed(() => getTimeGreeting());
  const todayLabel = computed(() => getTodayJalaliLabel());

  return {
    timeGreeting,
    todayLabel,
    formatSmsBalance,
  };
}
