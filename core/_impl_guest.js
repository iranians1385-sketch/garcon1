const fs = require("fs");
const path = "C:/xampp/htdocs/garcon/core/resources/js/composables/useGuestIdentity.js";

const content = `import { ref, computed } from 'vue';
import { normalizeIranianMobile, isValidIranianMobile, sanitizePhoneInput } from '../utils/iranianPhone';
import { readMenuBoot } from './useMenuBootstrap';
import {
  formatJalaliDisplay,
  jalaliToIsoDate,
  JALALI_MONTHS,
} from '../utils/jalali';

const DRAFT_PREFIX = 'mm-guest-identity:';

function storageKey(restaurantId) {
  const id = restaurantId || readMenuBoot().restaurantId || 'menu';
  return \`\${DRAFT_PREFIX}\${id}\`;
}

function normalizeBirth(data = {}) {
  const birthDay = Number(data?.birthDay || data?.jd || 0) || 0;
  const birthMonth = Number(data?.birthMonth || data?.jm || 0) || 0;
  const birthYear = Number(data?.birthYear || data?.jy || 0) || 0;
  const birthdateJalali = String(
    data?.birthdateJalali
      || (birthDay && birthMonth ? formatJalaliDisplay(birthYear, birthMonth, birthDay) : '')
      || '',
  ).trim();
  const birthdateIso = String(
    data?.birthdateIso
      || (birthYear && birthDay && birthMonth ? jalaliToIsoDate(birthYear, birthMonth, birthDay) : '')
      || '',
  ).trim();

  return {
    birthDay,
    birthMonth,
    birthYear,
    birthdateJalali,
    birthdateIso,
  };
}

function emptyIdentity() {
  return {
    name: '',
    phone: '',
    birthDay: 0,
    birthMonth: 0,
    birthYear: 0,
    birthdateJalali: '',
    birthdateIso: '',
  };
}

function readRaw(restaurantId) {
  try {
    const raw = localStorage.getItem(storageKey(restaurantId));
    if (!raw) return emptyIdentity();
    const data = JSON.parse(raw);
    const birth = normalizeBirth(data);
    return {
      name: String(data?.name || '').trim(),
      phone: String(data?.phone || '').trim(),
      ...birth,
    };
  } catch {
    return emptyIdentity();
  }
}

function writeRaw(restaurantId, next = {}) {
  try {
    const birth = normalizeBirth(next);
    const payload = {
      name: String(next.name || '').trim(),
      phone: normalizeIranianMobile(next.phone) || String(next.phone || '').trim(),
      ...birth,
      updatedAt: Date.now(),
    };

    const hasAnything = Boolean(
      payload.name
      || payload.phone
      || payload.birthDay
      || payload.birthMonth
      || payload.birthYear,
    );

    if (!hasAnything) {
      localStorage.removeItem(storageKey(restaurantId));
      return emptyIdentity();
    }

    localStorage.setItem(storageKey(restaurantId), JSON.stringify(payload));
    return payload;
  } catch {
    return {
      name: String(next.name || '').trim(),
      phone: String(next.phone || '').trim(),
      ...normalizeBirth(next),
    };
  }
}

function isBirthComplete(data) {
  const day = Number(data?.birthDay || 0);
  const month = Number(data?.birthMonth || 0);
  return day >= 1 && day <= 31 && month >= 1 && month <= 12;
}

/**
 * Shared guest identity for menu profile sheet + order checkout.
 * Shape: { phone, name, birthDay, birthMonth, birthYear, birthdateJalali, birthdateIso }
 */
export function useGuestIdentity(restaurantId = null) {
  const bootId = restaurantId || readMenuBoot().restaurantId || null;
  const initial = readRaw(bootId);

  const name = ref(initial.name);
  const phone = ref(initial.phone);
  const birthDay = ref(initial.birthDay);
  const birthMonth = ref(initial.birthMonth);
  const birthYear = ref(initial.birthYear);
  const birthdateJalali = ref(initial.birthdateJalali);
  const birthdateIso = ref(initial.birthdateIso);

  const hasPhone = computed(() => isValidIranianMobile(phone.value));
  const hasName = computed(() => Boolean(String(name.value || '').trim()));
  const hasBirthdate = computed(() => isBirthComplete({
    birthDay: birthDay.value,
    birthMonth: birthMonth.value,
  }));
  const isProfileComplete = computed(() => hasPhone.value && hasName.value && hasBirthdate.value);
  /** @deprecated use isProfileComplete — kept for older callers */
  const hasIdentity = computed(() => isProfileComplete.value);
  const isPhoneValid = computed(() => isValidIranianMobile(phone.value));

  const birthSummary = computed(() => {
    if (birthdateJalali.value) return birthdateJalali.value;
    return formatJalaliDisplay(birthYear.value, birthMonth.value, birthDay.value);
  });

  const monthLabel = computed(() => {
    const row = JALALI_MONTHS.find((m) => m.value === Number(birthMonth.value));
    return row?.label || '';
  });

  const applyLocal = (data) => {
    name.value = data.name || '';
    phone.value = data.phone || '';
    birthDay.value = data.birthDay || 0;
    birthMonth.value = data.birthMonth || 0;
    birthYear.value = data.birthYear || 0;
    birthdateJalali.value = data.birthdateJalali || '';
    birthdateIso.value = data.birthdateIso || '';
  };

  const load = () => {
    const data = readRaw(bootId);
    applyLocal(data);
    return data;
  };

  const save = (next = {}) => {
    const payload = writeRaw(bootId, {
      name: next.name !== undefined ? next.name : name.value,
      phone: next.phone !== undefined ? next.phone : phone.value,
      birthDay: next.birthDay !== undefined ? next.birthDay : birthDay.value,
      birthMonth: next.birthMonth !== undefined ? next.birthMonth : birthMonth.value,
      birthYear: next.birthYear !== undefined ? next.birthYear : birthYear.value,
      birthdateJalali: next.birthdateJalali !== undefined ? next.birthdateJalali : birthdateJalali.value,
      birthdateIso: next.birthdateIso !== undefined ? next.birthdateIso : birthdateIso.value,
      jy: next.jy,
      jm: next.jm,
      jd: next.jd,
    });
    applyLocal(payload);
    return payload;
  };

  const setPhoneInput = (value) => {
    phone.value = sanitizePhoneInput(value);
  };

  const setBirthdate = ({ jy = 0, jm = 0, jd = 0 } = {}) => {
    birthYear.value = Number(jy) || 0;
    birthMonth.value = Number(jm) || 0;
    birthDay.value = Number(jd) || 0;
    birthdateJalali.value = formatJalaliDisplay(birthYear.value, birthMonth.value, birthDay.value);
    birthdateIso.value = jalaliToIsoDate(birthYear.value, birthMonth.value, birthDay.value);
  };

  const clear = () => {
    try {
      localStorage.removeItem(storageKey(bootId));
    } catch {
      /* ignore */
    }
    applyLocal(emptyIdentity());
  };

  return {
    name,
    phone,
    birthDay,
    birthMonth,
    birthYear,
    birthdateJalali,
    birthdateIso,
    birthSummary,
    monthLabel,
    hasPhone,
    hasName,
    hasBirthdate,
    isProfileComplete,
    hasIdentity,
    isPhoneValid,
    load,
    save,
    setPhoneInput,
    setBirthdate,
    clear,
  };
}

export function readGuestIdentity(restaurantId = null) {
  return readRaw(restaurantId);
}

export function saveGuestIdentity(data, restaurantId = null) {
  return writeRaw(restaurantId, data || {});
}

export function isGuestProfileComplete(data) {
  return Boolean(
    isValidIranianMobile(data?.phone)
    && String(data?.name || '').trim()
    && isBirthComplete(data),
  );
}
`;

fs.writeFileSync(path, content, "utf8");
console.log("wrote useGuestIdentity", Buffer.byteLength(content, "utf8"));
