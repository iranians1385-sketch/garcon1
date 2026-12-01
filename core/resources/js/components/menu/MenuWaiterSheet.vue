<template>
  <Teleport to="body">
    <Transition name="mm-sheet-fade">
      <div
        v-if="open"
        class="mm-sheet-overlay mm-waiter-overlay"
        @click.self="close"
      >
        <section
          class="mm-sheet mm-waiter-sheet"
          role="dialog"
          aria-modal="true"
          aria-labelledby="mm-waiter-title"
          @keydown.esc.prevent="close"
        >
          <div class="mm-sheet__handle" aria-hidden="true" />

          <header class="mm-waiter-sheet__head">
            <div class="mm-waiter-sheet__intro">
              <h3 id="mm-waiter-title">به چیزی نیاز دارید ؟</h3>
              <p class="mm-waiter-sheet__subtitle">
                درخواست شما فوراً به کارکنان می‌رسد.
              </p>
            </div>
            <button type="button" class="mm-icon-btn" aria-label="بستن" @click="close">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <div class="mm-waiter-sheet__body">
            <div v-if="showTablePicker" class="mm-waiter-field mm-waiter-field--table-first">
              <label class="mm-waiter-sheet__label" for="mm-waiter-table">میز شما</label>
              <MenuSelect
                id="mm-waiter-table"
                v-model="selectedTableId"
                :options="waiterTableOptions"
                placeholder="میز را انتخاب کنید"
                :invalid="!!tableError"
                @change="onTableInput"
              />
              <p class="mm-waiter-field-hint">از میزهای ثبت‌شده انتخاب کنید.</p>
              <p
                v-if="tableError"
                id="mm-waiter-table-error"
                class="mm-waiter-field-error"
                role="alert"
              >
                {{ tableError }}
              </p>
            </div>
            <div v-else-if="showTableInput" class="mm-waiter-field mm-waiter-field--table-first">
              <label class="mm-waiter-sheet__label" for="mm-waiter-table">شماره میز</label>
              <input
                id="mm-waiter-table"
                v-model="tableNumber"
                class="mm-input mm-waiter-input"
                :class="{ 'is-invalid': !!tableError }"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                placeholder="مثلاً ۱۲"
                maxlength="6"
                :aria-invalid="tableError ? 'true' : 'false'"
                :aria-describedby="tableError ? 'mm-waiter-table-error' : undefined"
                @input="onTableInput"
              >
              <p
                v-if="tableError"
                id="mm-waiter-table-error"
                class="mm-waiter-field-error"
                role="alert"
              >
                {{ tableError }}
              </p>
            </div>
            <div v-else-if="showTableLoading" class="mm-waiter-field mm-waiter-field--table-first">
              <span class="mm-waiter-sheet__label">میز شما</span>
              <p class="mm-waiter-field-hint">در حال بارگذاری میزها…</p>
            </div>
            <div v-else class="mm-waiter-table-locked mm-waiter-table-locked--known">
              <span class="mm-waiter-sheet__label">شماره میز</span>
              <p class="mm-waiter-table-locked__value">
                میز شما: <strong>{{ displayTableLabel }}</strong>
                <small>از QR / میز شناخته‌شده</small>
              </p>
            </div>

            <p class="mm-waiter-sheet__label">دلیل درخواست</p>
            <div class="mm-waiter-reasons">
              <button
                v-for="(reason, key) in reasonEntries"
                :key="key"
                type="button"
                class="mm-waiter-reason"
                :class="{ 'is-selected': selectedReason === key }"
                @click="selectedReason = key"
              >
                <span class="mm-waiter-reason__radio" aria-hidden="true" />
                <span class="mm-waiter-reason__copy">
                  <strong>{{ reason.label }}</strong>
                  <small v-if="reason.description">{{ reason.description }}</small>
                </span>
              </button>
            </div>

            <div class="mm-waiter-field">
              <label class="mm-waiter-sheet__label" for="mm-waiter-note">توضیح (اختیاری)</label>
              <textarea
                id="mm-waiter-note"
                v-model="note"
                class="mm-textarea mm-waiter-textarea"
                rows="2"
                maxlength="500"
                placeholder="مثلاً لطفاً آب و دستمال بیاورید…"
              />
            </div>

            <p v-if="message" class="mm-waiter-message" :class="{ 'is-error': isError, 'is-success': !isError }">
              {{ message }}
            </p>
          </div>

<footer class="mm-waiter-sheet__foot">
            <button
              type="button"
              class="mm-cta-btn mm-cta-btn--primary mm-waiter-submit"
              :disabled="submitting"
              @click="submit"
            >
              {{ submitting ? 'در حال ارسال…' : 'ارسال درخواست' }}
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue';
import { X } from '@lucide/vue';
import MenuSelect from './MenuSelect.vue';
import { useOrderApi } from '../../composables/useOrderApi';
import { useMenuSeatingTables } from '../../composables/useMenuSeatingTables';
import { useScrollLock } from '../../composables/useScrollLock';
import { toEnglishDigits } from '../../utils/iranianPhone';

const props = defineProps({
  open: { type: Boolean, default: false },
  allowCallWaiter: { type: Boolean, default: false },
  callUrl: { type: String, default: '' },
  reasons: { type: Object, default: () => ({}) },
  lockedTable: { type: String, default: '' },
  lockedTableId: { type: [Number, String], default: null },
});

const emit = defineEmits(['close']);

const { postForm } = useOrderApi();
const { tables: seatingTables, loaded: seatingLoaded, usePicker, load: loadSeating, labelOf } = useMenuSeatingTables();
const openRef = computed(() => props.open && props.allowCallWaiter);
useScrollLock(openRef);

const selectedReason = ref('help_order');
const resolveLockedTableLabel = () => {
  const name = props.lockedTable != null ? String(props.lockedTable).trim() : '';
  if (name) return name;
  if (props.lockedTableId != null && String(props.lockedTableId).trim() !== '') {
    return String(props.lockedTableId);
  }
  return '';
};

const tableNumber = ref(resolveLockedTableLabel());
const selectedTableId = ref('');
const note = ref('');
const submitting = ref(false);
const message = ref('');
const isError = ref(false);
const tableError = ref('');

const tableLocked = computed(() => Boolean(
  (props.lockedTable != null && String(props.lockedTable).trim() !== '')
  || (props.lockedTableId != null && String(props.lockedTableId).trim() !== ''),
));

const showTablePicker = computed(() => !tableLocked.value && seatingLoaded.value && usePicker.value);
const showTableInput = computed(() => !tableLocked.value && seatingLoaded.value && !usePicker.value);
const showTableLoading = computed(() => !tableLocked.value && !seatingLoaded.value);

const selectedTable = computed(() => seatingTables.value.find(
  (row) => String(row.id) === String(selectedTableId.value),
) || null);

const seatingLabel = (row) => labelOf(row);

const waiterTableOptions = computed(() => seatingTables.value.map((row) => ({
  value: String(row.id),
  label: seatingLabel(row),
})));

/** Label shown when table came from QR / menu boot / header chip context. */
const displayTableLabel = computed(() => {
  if (props.lockedTableId != null && String(props.lockedTableId).trim() !== '') {
    const matched = seatingTables.value.find((row) => String(row.id) === String(props.lockedTableId));
    if (matched) return labelOf(matched);
  }
  const raw = resolveLockedTableLabel() || String(tableNumber.value || '').trim();
  if (!raw) return '—';
  return raw;
});

const reasonEntries = computed(() => {
  const src = props.reasons && typeof props.reasons === 'object' ? props.reasons : {};
  const keys = Object.keys(src);
  if (!keys.length) {
    return {
      help_order: { label: 'کمک برای سفارش', description: 'برای انتخاب یا ثبت سفارش کمک می‌خواهم' },
      bill: { label: 'درخواست صورت‌حساب', description: 'لطفاً صورت‌حساب را بیاورید' },
      other: { label: 'سایر', description: 'درخواست دیگر' },
    };
  }
  return src;
});

const applyDefaultTableSelection = () => {
  if (props.lockedTableId != null && String(props.lockedTableId).trim() !== '') {
    const matched = seatingTables.value.find((row) => String(row.id) === String(props.lockedTableId));
    if (matched) {
      selectedTableId.value = String(matched.id);
      return;
    }
  }
  if (!selectedTableId.value && seatingTables.value.length === 1) {
    selectedTableId.value = String(seatingTables.value[0].id);
  }
};

watch(
  () => props.open,
  async (isOpen) => {
    if (!isOpen) return;
    await loadSeating();
    const locked = resolveLockedTableLabel();
    if (locked) {
      tableNumber.value = locked;
    } else if (!tableNumber.value) {
      tableNumber.value = '';
    }
    applyDefaultTableSelection();
    message.value = '';
    isError.value = false;
    tableError.value = '';
    const keys = Object.keys(reasonEntries.value);
    if (keys.length && !reasonEntries.value[selectedReason.value]) {
      selectedReason.value = keys[0];
    }
    if (showTableInput.value) {
      await nextTick();
      document.getElementById('mm-waiter-table')?.focus?.();
    }
  },
);

watch(
  () => [props.lockedTable, props.lockedTableId],
  () => {
    const locked = resolveLockedTableLabel();
    if (locked) tableNumber.value = locked;
  },
);

const close = () => emit('close');

const onTableInput = () => {
  if (tableError.value) tableError.value = '';
};

const normalizeTableInput = (value) => toEnglishDigits(String(value ?? ''))
  .replace(/[^0-9]/g, '')
  .trim();

const validateTableNumber = () => {
  if (tableLocked.value) {
    tableError.value = '';
    return true;
  }

  if (!seatingLoaded.value) {
    tableError.value = 'میزها هنوز بارگذاری نشده‌اند.';
    return false;
  }

  if (usePicker.value) {
    if (!selectedTable.value) {
      tableError.value = 'لطفاً میز را انتخاب کنید.';
      return false;
    }
    tableError.value = '';
    return true;
  }

  const raw = normalizeTableInput(tableNumber.value);
  if (!raw) {
    tableError.value = 'لطفاً شماره میز را وارد کنید.';
    return false;
  }

  if (!/^\d{1,6}$/.test(raw)) {
    tableError.value = 'شماره میز معتبر نیست. فقط عدد وارد کنید.';
    return false;
  }

  const n = Number(raw);
  if (!Number.isFinite(n) || n < 1) {
    tableError.value = 'شماره میز باید حداقل ۱ باشد.';
    return false;
  }

  tableNumber.value = String(n);
  tableError.value = '';
  return true;
};

const focusTableField = async () => {
  await nextTick();
  document.getElementById('mm-waiter-table')?.focus?.();
};

const submit = async () => {
  if (!props.callUrl || submitting.value) return;

  if (!selectedReason.value) {
    isError.value = true;
    message.value = 'لطفاً دلیل درخواست را انتخاب کنید.';
    return;
  }

  if (!validateTableNumber()) {
    await focusTableField();
    return;
  }

  submitting.value = true;
  message.value = '';
  isError.value = false;

  try {
    const picked = selectedTable.value;
    const normalizedTable = tableLocked.value
      ? (displayTableLabel.value || tableNumber.value || resolveLockedTableLabel() || '')
      : (usePicker.value
        ? (labelOf(picked) || '')
        : normalizeTableInput(tableNumber.value));
    const tableId = tableLocked.value
      ? (props.lockedTableId || '')
      : (usePicker.value ? (picked?.id || '') : (props.lockedTableId || ''));

    const data = await postForm(props.callUrl, {
      reason: selectedReason.value,
      note: note.value,
      table: normalizedTable,
      table_id: tableId,
    });

    if (!data?.success) {
      isError.value = true;
      message.value = String(data?.message || 'ارسال درخواست ناموفق بود.').replace(/<br\s*\/?>/gi, ' ');
      return;
    }

    message.value = data.message || 'گارسون به زودی سر میز شما می‌آید.';
    note.value = '';
    tableError.value = '';
    window.setTimeout(() => {
      close();
      message.value = '';
    }, 1600);
  } catch (error) {
    isError.value = true;
    message.value = error.message || 'خطا در ارسال درخواست.';
  } finally {
    submitting.value = false;
  }
};
</script>
