<template>
  <form class="gva-field" @submit.prevent="submit">
    <p class="gva-field__hint">با شماره همراه، مشتری باشگاه پیدا یا ثبت می‌شود و در صورت فعال بودن باشگاه، امتیاز سفارش برایش محاسبه می‌شود. ثبت اطلاعات اختیاری است.</p>
    <div class="gva-field__grid">
      <div v-for="f in fields" :key="f.key" class="gva-field__col">
        <label :for="`gva-cf-${f.key}`" class="gva-field__label">{{ f.label }}</label>
        <div class="gva-field__wrap">
          <div class="gva-field__box" :class="{ 'is-phone': f.key === 'phone', 'is-bad': tried && !answer }">
            <Phone v-if="f.key === 'phone'" class="gva-ic gva-field__ic" /><UserRound v-else class="gva-ic gva-field__ic" />
            <input
              :id="`gva-cf-${f.key}`" :ref="(el) => (inputs[f.key] = el)" v-model="form[f.key]" type="text" autocomplete="off"
              :dir="f.key === 'phone' ? 'ltr' : 'auto'" :inputmode="f.key === 'phone' ? 'tel' : 'text'" :placeholder="f.ph"
              aria-autocomplete="list" :aria-expanded="open === f.key && items.length > 0" enterkeyhint="done"
              @input="onQuery(f.key)" @focus="onFocus(f.key)" @blur="onBlur" @keydown="onKeydown($event, f.key)"
            >
            <LoaderCircle v-if="loading && active === f.key" class="gva-ic gva-spin gva-field__ic" />
          </div>
          <Transition name="gva-sug">
            <ul v-if="open === f.key && items.length" class="gva-sug" role="listbox">
              <li
                v-for="(c, i) in items" :key="`${c.id}-${c.phone}-${i}`" role="option" :aria-selected="index === i"
                class="gva-sug__item" :class="{ 'is-active': index === i }" @mousedown.prevent="pick(c)" @mouseenter="index = i"
              >
                <span class="gva-sug__av">{{ (c.name || '؟').charAt(0) }}</span>
                <strong>{{ c.name || 'بدون نام' }}</strong>
                <small v-if="c.points != null" class="gva-sug__pts">{{ fa(c.points) }} امتیاز</small>
                <span v-if="c.phone" dir="ltr" class="gva-sug__phone">{{ fa(c.phone) }}</span>
              </li>
            </ul>
          </Transition>
        </div>
      </div>
    </div>
    <div class="gva-field__row">
      <button type="submit" class="gva-btn gva-btn--primary" :disabled="busy || !answer"><Check class="gva-ic" /> {{ answer?.loyalty ? 'ثبت مشتری باشگاه' : 'ثبت' }}</button>
      <button v-if="skippable" type="button" class="gva-btn gva-btn--ghost" :disabled="busy" @click="$emit('skip')">رد کن</button>
    </div>
  </form>
</template>

<script setup>
/**
 * Customer name/phone input for the voice assistant — same behaviour as the manual add-order (QuickOrderModal) customer
 * fields: live loyalty-customer search by name or phone (debounced 220ms, ≥2 chars, stale responses dropped),
 * suggestion list with ↑/↓/Enter/Esc, pick existing or submit a new customer; Persian/Arabic digits normalised.
 */
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Check, LoaderCircle, Phone, UserRound } from '@lucide/vue';
import { buildCustomerAnswer, toAsciiDigits } from '../../voice/choices.js';
import { faDigits } from '../../voice/text.js';

const props = defineProps({ lookup: { type: Function, required: true }, busy: Boolean, skippable: { type: Boolean, default: true } });
const emit = defineEmits(['answer', 'skip']);
const fa = (n) => faDigits(n);
const fields = [{ key: 'name', label: 'نام', ph: 'اختیاری' }, { key: 'phone', label: 'شماره همراه', ph: '09...' }];
const form = reactive({ name: '', phone: '' });
const inputs = {};
const items = ref([]); const open = ref(null); const active = ref(null); const index = ref(0); const loading = ref(false); const tried = ref(false);
let timer = null; let blurTimer = null; let seq = 0; let locked = false; let picked = null;
const q = (k) => toAsciiDigits(form[k]).trim();
const answer = computed(() => picked || buildCustomerAnswer(form, items.value));

async function fetchNow(k) {
  const query = q(k);
  if (locked || query.length < 2) { items.value = []; open.value = null; return; }
  const my = ++seq; loading.value = true; active.value = k;
  try {
    const rows = await props.lookup(k === 'phone' ? query.replace(/\D/g, '') : query);
    if (my !== seq) return;
    items.value = rows || []; index.value = 0; open.value = items.value.length ? k : null;
  } finally { if (my === seq) loading.value = false; }
}
function onQuery(k) {
  locked = false; picked = null;
  if (k === 'phone') form.phone = toAsciiDigits(form.phone).replace(/[^\d+\s-]/g, '');
  clearTimeout(timer);
  if (q(k).length < 2) { items.value = []; open.value = null; return; }
  timer = setTimeout(() => fetchNow(k), 220);
}
function onFocus(k) { clearTimeout(blurTimer); if (!locked && q(k).length >= 2) { if (items.value.length) open.value = k; else fetchNow(k); } }
function onBlur() { blurTimer = setTimeout(() => { open.value = null; }, 120); }
function pick(c) {
  if (!c) return;
  form.name = c.name || form.name; form.phone = c.phone || form.phone;
  picked = { name: c.name || '', phone: c.phone || '', loyalty: true, id: c.id ?? null, points: c.points ?? null };
  locked = true; open.value = null; items.value = [];
  emit('answer', picked);
}
function onKeydown(e, k) {
  const isOpen = open.value === k && items.value.length > 0;
  if (e.key === 'Escape' && isOpen) { e.preventDefault(); e.stopPropagation(); open.value = null; return; }
  if (!isOpen) { if (e.key === 'Enter') { e.preventDefault(); submit(); } return; }
  if (e.key === 'ArrowDown') { e.preventDefault(); index.value = (index.value + 1) % items.value.length; }
  else if (e.key === 'ArrowUp') { e.preventDefault(); index.value = (index.value - 1 + items.value.length) % items.value.length; }
  else if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); pick(items.value[index.value]); }
}
function submit() {
  tried.value = true;
  if (props.busy || !answer.value) return;
  emit('answer', answer.value);
}
defineExpose({ focus: () => inputs.name?.focus({ preventScroll: true }) });
onBeforeUnmount(() => { clearTimeout(timer); clearTimeout(blurTimer); });
</script>