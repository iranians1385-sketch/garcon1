<template>
  <div class="tm">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="tm-hero">
      <div class="tm-hero__copy">
        <span class="tm-kicker"><i class="bx bx-grid-alt"></i> چیدمان سالن</span>
        <h2>میزها</h2>
        <p>نام، ظرفیت و نوع اشغال را تنظیم کنید. مهمان‌ها فقط میزهای فعال را در منو می‌بینند.</p>
      </div>
      <div class="tm-stats">
        <div class="tm-stat">
          <span>همه</span>
          <strong>{{ flatTables.length }}</strong>
        </div>
        <div class="tm-stat tm-stat--exclusive">
          <span>اختصاصی</span>
          <strong>{{ modeCount('exclusive') }}</strong>
        </div>
        <div class="tm-stat tm-stat--shared">
          <span>اشتراکی</span>
          <strong>{{ modeCount('shared') }}</strong>
        </div>
        <div class="tm-stat tm-stat--free">
          <span>همیشه آزاد</span>
          <strong>{{ modeCount('always_free') }}</strong>
        </div>
      </div>
    </header>

    <div class="tm-layout">
      <section class="tm-composer">
        <div class="tm-composer__head">
          <div>
            <h3>{{ addMode === 'series' ? 'افزودن چند میز' : 'میز جدید' }}</h3>
            <p>{{ addMode === 'series' ? 'یک بازه بسازید؛ مثلاً میز ۱ تا ۱۲.' : 'یک میز با نام دلخواه اضافه کنید.' }}</p>
          </div>
        </div>

        <div class="tm-segment" role="tablist">
          <button type="button" :class="{ active: addMode === 'single' }" @click="addMode = 'single'">یک میز</button>
          <button type="button" :class="{ active: addMode === 'series' }" @click="addMode = 'series'">چند میز</button>
        </div>

        <form class="tm-form" @submit.prevent="submitTable">
          <label v-if="addMode === 'single'" class="tm-field">
            <span>نام میز</span>
            <UiInput
              v-model="form.code"
              :placeholder="labels.tableNameHint || 'مثلاً میز ۳، کنار پنجره'"
              maxlength="40"
              required
            />
          </label>

          <template v-else>
            <label class="tm-field">
              <span>پیشوند نام</span>
              <UiInput v-model="form.prefix" placeholder="میز" maxlength="24" />
            </label>
            <div class="tm-range">
              <label class="tm-field">
                <span>از</span>
                <UiInput v-model.number="form.from" type="number" min="1" max="200" />
              </label>
              <label class="tm-field">
                <span>تا</span>
                <UiInput v-model.number="form.to" type="number" min="1" max="200" />
              </label>
            </div>
            <p v-if="seriesPreview.length" class="tm-preview">
              {{ seriesPreviewText }}
            </p>
          </template>

          <div class="tm-field">
            <span>ظرفیت</span>
            <div class="tm-stepper">
              <button type="button" aria-label="کم کردن ظرفیت" :disabled="form.capacity <= 1" @click="bumpCapacity(-1)">
                <i class="bx bx-minus"></i>
              </button>
              <label class="tm-stepper__value">
                <input v-model.number="form.capacity" type="number" min="1" max="100" />
                <em>نفر</em>
              </label>
              <button type="button" aria-label="زیاد کردن ظرفیت" :disabled="form.capacity >= 100" @click="bumpCapacity(1)">
                <i class="bx bx-plus"></i>
              </button>
            </div>
          </div>

          <div class="tm-field">
            <span>نوع اشغال</span>
            <div class="tm-modes">
              <button
                v-for="mode in modes"
                :key="mode.value"
                type="button"
                class="tm-mode"
                :class="{ 'is-selected': form.occupancy_mode === mode.value }"
                :data-mode="mode.value"
                @click="form.occupancy_mode = mode.value"
              >
                <i :class="mode.icon"></i>
                <strong>{{ mode.label }}</strong>
                <small>{{ mode.hint }}</small>
              </button>
            </div>
          </div>

          <p v-if="formError" class="tm-error">{{ formError }}</p>

          <button type="submit" class="tm-submit" :disabled="saving || !canSubmit">
            <i :class="saving ? 'bx bx-loader-alt bx-spin' : 'bx bx-plus'"></i>
            {{ submitLabel }}
          </button>
        </form>
      </section>

      <section class="tm-directory">
        <div class="tm-toolbar">
          <label class="tm-search">
            <i class="bx bx-search"></i>
            <input v-model="query" type="search" placeholder="جستجوی نام میز" />
          </label>
          <div class="tm-filters">
            <button
              v-for="filter in filters"
              :key="filter.value"
              type="button"
              class="tm-chip"
              :class="{ active: modeFilter === filter.value }"
              @click="modeFilter = filter.value"
            >
              {{ filter.label }}
            </button>
          </div>
        </div>

        <div v-if="!flatTables.length" class="tm-empty">
          <span class="tm-empty__icon"><i class="bx bx-restaurant"></i></span>
          <h3>هنوز میزی ثبت نشده</h3>
          <p>اولین میز سالن را اضافه کنید تا مهمان‌ها هنگام سفارش، میزشان را انتخاب کنند.</p>
        </div>

        <div v-else-if="!visibleTables.length" class="tm-empty tm-empty--compact">
          <span class="tm-empty__icon"><i class="bx bx-search-alt"></i></span>
          <h3>میزی با این فیلتر نیست</h3>
          <button type="button" class="tm-text-btn" @click="clearFilters">پاک کردن جستجو</button>
        </div>

        <div v-else class="tm-grid">
          <article
            v-for="table in visibleTables"
            :key="table.id"
            class="tm-card"
            :class="{ 'is-off': !table.is_active }"
            :data-mode="table.occupancy_mode || 'exclusive'"
          >
            <header class="tm-card__top">
              <div class="tm-mark" :data-mode="table.occupancy_mode || 'exclusive'">
                <i :class="modeIcon(table.occupancy_mode)"></i>
              </div>
              <div class="tm-card__id">
                <strong>{{ table.code }}</strong>
                <span>{{ modeLabel(table.occupancy_mode) }}</span>
              </div>
              <span class="tm-status" :data-status="displayStatus(table)">{{ statusLabel(displayStatus(table)) }}</span>
            </header>

            <div class="tm-metrics">
              <span><i class="bx bx-user"></i> {{ table.capacity }} نفر</span>
              <span v-if="table.occupancy_mode === 'shared'">
                <i class="bx bx-group"></i> {{ table.seats_used || 0 }}/{{ table.capacity }} نشسته
              </span>
              <span v-if="table.open_orders_count">
                <i class="bx bx-receipt"></i> {{ table.open_orders_count }} سفارش باز
              </span>
              <span v-if="!table.is_active" class="tm-metrics__off">غیرفعال در منو</span>
            </div>

            <footer class="tm-card__foot">
              <label class="tm-active">
                <UiToggle
                  :model-value="Boolean(table.is_active)"
                  @update:model-value="setActive(table, $event)"
                />
                <span>{{ table.is_active ? 'فعال' : 'خاموش' }}</span>
              </label>
              <div class="tm-actions">
                <button type="button" class="tm-icon" title="QR میز" @click="$emit('show-qr', table)">
                  <i class="bx bx-qr"></i>
                </button>
                <button type="button" class="tm-icon" title="ویرایش" @click="openEditor(table)">
                  <i class="bx bx-edit-alt"></i>
                </button>
                <button type="button" class="tm-icon tm-icon--danger" title="حذف" @click="askRemove(table)">
                  <i class="bx bx-trash"></i>
                </button>
              </div>
            </footer>
          </article>
        </div>
      </section>
    </div>

    <UiModalOverlay v-model="editor.open" layout="drawer-start">
      <aside class="tm-drawer" dir="rtl" role="dialog" aria-modal="true" aria-label="ویرایش میز">
        <header class="tm-drawer__head">
          <div>
            <p class="tm-kicker">ویرایش</p>
            <h3>{{ editor.code || 'میز' }}</h3>
          </div>
          <button type="button" class="tm-icon" aria-label="بستن" @click="editor.open = false">
            <i class="bx bx-x"></i>
          </button>
        </header>

        <form class="tm-drawer__body" @submit.prevent="saveEditor">
          <label class="tm-field">
            <span>نام میز</span>
            <UiInput v-model="editor.code" maxlength="40" required />
          </label>

          <div class="tm-field">
            <span>ظرفیت</span>
            <div class="tm-stepper">
              <button type="button" aria-label="کم کردن ظرفیت" :disabled="editor.capacity <= 1" @click="editor.capacity = Math.max(1, editor.capacity - 1)">
                <i class="bx bx-minus"></i>
              </button>
              <label class="tm-stepper__value">
                <input v-model.number="editor.capacity" type="number" min="1" max="100" />
                <em>نفر</em>
              </label>
              <button type="button" aria-label="زیاد کردن ظرفیت" :disabled="editor.capacity >= 100" @click="editor.capacity = Math.min(100, editor.capacity + 1)">
                <i class="bx bx-plus"></i>
              </button>
            </div>
          </div>

          <div class="tm-field">
            <span>نوع اشغال</span>
            <div class="tm-modes">
              <button
                v-for="mode in modes"
                :key="`edit-${mode.value}`"
                type="button"
                class="tm-mode"
                :class="{ 'is-selected': editor.occupancy_mode === mode.value }"
                :data-mode="mode.value"
                @click="editor.occupancy_mode = mode.value"
              >
                <i :class="mode.icon"></i>
                <strong>{{ mode.label }}</strong>
                <small>{{ mode.hint }}</small>
              </button>
            </div>
          </div>

          <label class="tm-switch-row">
            <div>
              <strong>نمایش در منو</strong>
              <small>میز خاموش برای مهمان قابل انتخاب نیست.</small>
            </div>
            <UiToggle v-model="editor.is_active" />
          </label>

          <p v-if="editor.error" class="tm-error">{{ editor.error }}</p>

          <div class="tm-drawer__actions">
            <button type="button" class="tm-ghost" @click="editor.open = false">انصراف</button>
            <button type="submit" class="tm-submit" :disabled="editor.saving || !String(editor.code || '').trim()">
              {{ editor.saving ? 'در حال ذخیره…' : 'ذخیره تغییرات' }}
            </button>
          </div>
        </form>
      </aside>
    </UiModalOverlay>

    <UiConfirmModal
      v-model="confirm.open"
      title="حذف میز"
      :message="confirm.message"
      confirm-text="حذف"
      cancel-text="انصراف"
      danger
      @confirm="confirmRemove"
      @cancel="confirm.open = false"
    />
  </div>
</template>

<script>
import { computed, reactive, ref } from 'vue';
import axios from 'axios';
import UiInput from '../ui/UiInput.vue';
import UiToggle from '../ui/UiToggle.vue';
import UiModalOverlay from '../ui/UiModalOverlay.vue';
import UiConfirmModal from '../ui/UiConfirmModal.vue';
import UiToastStack from '../ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';

const MODES = [
  {
    value: 'exclusive',
    label: 'اختصاصی',
    hint: 'با اولین سفارش باز اشغال می‌شود.',
    icon: 'bx bx-user',
  },
  {
    value: 'shared',
    label: 'اشتراکی',
    hint: 'تا پر شدن ظرفیت قابل سفارش می‌ماند.',
    icon: 'bx bx-group',
  },
  {
    value: 'always_free',
    label: 'همیشه آزاد',
    hint: 'هرگز اشغال نمی‌شود؛ مثل جلوی در.',
    icon: 'bx bx-infinite',
  },
];

const FILTERS = [
  { value: 'all', label: 'همه' },
  { value: 'exclusive', label: 'اختصاصی' },
  { value: 'shared', label: 'اشتراکی' },
  { value: 'always_free', label: 'همیشه آزاد' },
];

const MAX_SERIES = 30;

export default {
  name: 'TableManager',
  components: {
    UiInput,
    UiToggle,
    UiModalOverlay,
    UiConfirmModal,
    UiToastStack,
  },
  props: {
    tables: { type: Array, default: () => [] },
    zones: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    storeUrl: { type: String, required: true },
  },
  emits: ['changed', 'show-qr'],
  setup(props, { emit }) {
    const saving = ref(false);
    const formError = ref('');
    const addMode = ref('single');
    const query = ref('');
    const modeFilter = ref('all');
    const { toasts, showToast, closeToast } = useToast();

    const form = reactive({
      code: '',
      prefix: 'میز',
      from: 1,
      to: 8,
      capacity: 4,
      occupancy_mode: 'exclusive',
    });

    const editor = reactive({
      open: false,
      id: null,
      code: '',
      capacity: 4,
      occupancy_mode: 'exclusive',
      is_active: true,
      saving: false,
      error: '',
    });

    const confirm = reactive({
      open: false,
      table: null,
      message: '',
    });

    const flatTables = computed(() => {
      if (Array.isArray(props.tables) && props.tables.length) {
        return props.tables;
      }
      return (props.zones || []).flatMap((zone) => zone.tables || []);
    });

    const takenCodes = computed(() => new Set(
      flatTables.value.map((table) => String(table.code || '').trim().toLowerCase()),
    ));

    const seriesNames = computed(() => {
      if (addMode.value !== 'series') return [];
      const from = Number(form.from);
      const to = Number(form.to);
      if (!Number.isInteger(from) || !Number.isInteger(to) || from < 1 || to < from) return [];
      const count = to - from + 1;
      if (count > MAX_SERIES) return [];
      const prefix = String(form.prefix || '').trim();
      return Array.from({ length: count }, (_, index) => {
        const n = from + index;
        return prefix ? `${prefix} ${n}` : String(n);
      });
    });

    const seriesPreview = computed(() => seriesNames.value);

    const seriesPreviewText = computed(() => {
      const names = seriesNames.value;
      if (!names.length) return '';
      if (names.length <= 4) return `${names.join('، ')} — ${names.length} میز`;
      return `${names.slice(0, 3).join('، ')} … ${names[names.length - 1]} — ${names.length} میز`;
    });

    const seriesInvalid = computed(() => {
      if (addMode.value !== 'series') return '';
      const from = Number(form.from);
      const to = Number(form.to);
      if (!Number.isInteger(from) || !Number.isInteger(to) || from < 1 || to < from) {
        return 'بازه شماره‌ها را درست وارد کنید.';
      }
      if (to - from + 1 > MAX_SERIES) {
        return `در هر سری حداکثر ${MAX_SERIES} میز می‌توان اضافه کرد.`;
      }
      const clashes = seriesNames.value.filter((name) => takenCodes.value.has(name.toLowerCase()));
      if (clashes.length) {
        return `این نام‌ها قبلاً ثبت شده‌اند: ${clashes.slice(0, 4).join('، ')}`;
      }
      return '';
    });

    const canSubmit = computed(() => {
      if (addMode.value === 'series') return !seriesInvalid.value && seriesNames.value.length > 0;
      return Boolean(String(form.code || '').trim());
    });

    const submitLabel = computed(() => {
      if (saving.value) return 'در حال افزودن…';
      if (addMode.value === 'series') {
        const count = seriesNames.value.length;
        return count ? `افزودن ${count} میز` : 'افزودن میزها';
      }
      return props.labels.addTable || 'افزودن میز';
    });

    const visibleTables = computed(() => {
      const q = query.value.trim().toLowerCase();
      return flatTables.value.filter((table) => {
        if (modeFilter.value !== 'all' && (table.occupancy_mode || 'exclusive') !== modeFilter.value) {
          return false;
        }
        if (!q) return true;
        return String(table.code || '').toLowerCase().includes(q);
      });
    });

    const statusLabel = (status) => {
      const map = {
        free: props.labels.free || 'آزاد',
        partial: 'نیمه‌پر',
        occupied: props.labels.occupied || 'اشغال',
        reserved: props.labels.reserved || 'رزرو',
        blocked: props.labels.blocked || 'مسدود',
        always_free: 'همیشه آزاد',
      };
      return map[status] || status || '—';
    };

    const modeLabel = (mode) => MODES.find((item) => item.value === mode)?.label || 'اختصاصی';
    const modeIcon = (mode) => MODES.find((item) => item.value === mode)?.icon || 'bx bx-user';
    const modeCount = (mode) => flatTables.value.filter((table) => (table.occupancy_mode || 'exclusive') === mode).length;

    const displayStatus = (table) => {
      if (table.occupancy_mode === 'always_free' || table.tracks_occupancy === false) return 'always_free';
      return table.status || 'free';
    };

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const headers = () => ({
      'X-CSRF-TOKEN': csrf(),
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    });
    const tableUrl = (tableId) => props.storeUrl.replace(/\/tables\/?$/, `/tables/${tableId}`);

    const apiError = (error, fallback) => {
      if (error.response?.status === 422 && error.response?.data?.errors?.code) {
        return 'این نام قبلاً برای میز دیگری ثبت شده است.';
      }
      const errors = error.response?.data?.errors;
      if (errors && typeof errors === 'object') {
        const first = Object.values(errors).flat()[0];
        if (first) return String(first);
      }
      return error.response?.data?.message || fallback;
    };

    const clampCapacity = (value) => {
      const n = Number(value);
      if (!Number.isFinite(n)) return 2;
      return Math.min(100, Math.max(1, Math.round(n)));
    };

    const bumpCapacity = (delta) => {
      form.capacity = clampCapacity((Number(form.capacity) || 1) + delta);
    };

    const createOne = async (code) => {
      await axios.post(props.storeUrl, {
        code,
        capacity: clampCapacity(form.capacity),
        occupancy_mode: form.occupancy_mode || 'exclusive',
      }, { headers: headers() });
    };

    const submitTable = async () => {
      formError.value = '';
      if (saving.value || !canSubmit.value) {
        formError.value = addMode.value === 'series' ? seriesInvalid.value : 'نام میز را وارد کنید.';
        return;
      }
      if (addMode.value === 'single' && takenCodes.value.has(String(form.code).trim().toLowerCase())) {
        formError.value = 'این نام قبلاً برای میز دیگری ثبت شده است.';
        return;
      }
      if (addMode.value === 'series' && seriesInvalid.value) {
        formError.value = seriesInvalid.value;
        return;
      }

      saving.value = true;
      try {
        if (addMode.value === 'series') {
          let created = 0;
          for (const code of seriesNames.value) {
            try {
              await createOne(code);
              created += 1;
            } catch (error) {
              emit('changed');
              formError.value = created
                ? `${created} میز اضافه شد. ادامه متوقف شد: ${apiError(error, 'خطا در افزودن')}`
                : apiError(error, 'خطا در افزودن میزها');
              return;
            }
          }
          form.from = Number(form.to) + 1;
          form.to = form.from + 7;
          showToast('success', `${created} میز اضافه شد.`);
        } else {
          await createOne(String(form.code).trim());
          form.code = '';
          showToast('success', 'میز اضافه شد.');
        }
        emit('changed');
      } catch (error) {
        formError.value = apiError(error, 'خطا در افزودن میز');
      } finally {
        saving.value = false;
      }
    };

    const openEditor = (table) => {
      editor.id = table.id;
      editor.code = table.code || '';
      editor.capacity = clampCapacity(table.capacity);
      editor.occupancy_mode = table.occupancy_mode || 'exclusive';
      editor.is_active = Boolean(table.is_active);
      editor.error = '';
      editor.saving = false;
      editor.open = true;
    };

    const saveEditor = async () => {
      if (!editor.id || editor.saving) return;
      const code = String(editor.code || '').trim();
      if (!code) {
        editor.error = 'نام میز را وارد کنید.';
        return;
      }
      editor.saving = true;
      editor.error = '';
      try {
        await axios.put(tableUrl(editor.id), {
          code,
          capacity: clampCapacity(editor.capacity),
          occupancy_mode: editor.occupancy_mode,
          is_active: Boolean(editor.is_active),
        }, { headers: headers() });
        editor.open = false;
        showToast('success', 'تغییرات میز ذخیره شد.');
        emit('changed');
      } catch (error) {
        editor.error = apiError(error, 'خطا در ذخیره میز');
      } finally {
        editor.saving = false;
      }
    };

    const setActive = async (table, isActive) => {
      try {
        await axios.put(tableUrl(table.id), { is_active: Boolean(isActive) }, { headers: headers() });
        showToast('success', isActive ? 'میز در منو فعال شد.' : 'میز از منو مخفی شد.');
        emit('changed');
      } catch (error) {
        showToast('error', apiError(error, 'خطا در تغییر وضعیت میز'));
      }
    };

    const askRemove = (table) => {
      confirm.table = table;
      confirm.message = `«${table.code}» حذف شود؟ این کار قابل بازگشت نیست.`;
      confirm.open = true;
    };

    const confirmRemove = async () => {
      const table = confirm.table;
      confirm.open = false;
      if (!table?.id) return;
      try {
        await axios.delete(tableUrl(table.id), { headers: headers() });
        showToast('success', 'میز حذف شد.');
        emit('changed');
      } catch (error) {
        showToast('error', apiError(error, 'خطا در حذف میز'));
      }
    };

    const clearFilters = () => {
      query.value = '';
      modeFilter.value = 'all';
    };

    return {
      form,
      saving,
      formError,
      addMode,
      query,
      modeFilter,
      editor,
      confirm,
      modes: MODES,
      filters: FILTERS,
      flatTables,
      visibleTables,
      seriesPreview,
      seriesPreviewText,
      canSubmit,
      submitLabel,
      toasts,
      closeToast,
      statusLabel,
      modeLabel,
      modeIcon,
      modeCount,
      displayStatus,
      bumpCapacity,
      submitTable,
      openEditor,
      saveEditor,
      setActive,
      askRemove,
      confirmRemove,
      clearFilters,
    };
  },
};
</script>

<style scoped>
.tm {
  display: grid;
  gap: 1rem;
}

.tm-hero {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  align-items: flex-end;
}

.tm-kicker {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0;
  color: #e32652;
}

.tm-hero__copy h2,
.tm-composer h3,
.tm-empty h3,
.tm-drawer h3 {
  margin: 0.15rem 0 0;
  color: var(--text-main, #1d1d1d);
}

.tm-hero__copy h2 {
  font-size: 1.2rem;
}

.tm-hero__copy p,
.tm-composer__head p {
  margin: 0.3rem 0 0;
  color: var(--text-muted, #585959);
  font-size: 0.82rem;
  line-height: 1.6;
  max-width: 36rem;
}

.tm-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(4.6rem, 1fr));
  gap: 0.45rem;
  min-width: min(100%, 22rem);
}

.tm-stat {
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.06));
  background: var(--panel-bg, #ffffff08);
  border-radius: 10px;
  padding: 0.55rem 0.7rem;
  display: grid;
  gap: 0.1rem;
}

.tm-stat span {
  font-size: 0.68rem;
  color: var(--text-muted, #585959);
}

.tm-stat strong {
  font-size: 1.05rem;
  color: var(--text-main, #1d1d1d);
}

.tm-stat--exclusive { border-color: rgba(51, 65, 85, 0.18); }
.tm-stat--shared { border-color: rgba(124, 58, 237, 0.28); }
.tm-stat--free { border-color: rgba(227, 38, 82, 0.28); }

.tm-layout {
  display: grid;
  gap: 1rem;
  align-items: start;
}

.tm-composer { order: 1; }
.tm-directory { order: 2; }

.tm-composer,
.tm-directory {
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.06));
  background: var(--panel-bg, #ffffff08);
  border-radius: 10px;
  padding: 1rem;
}

.tm-composer {
  display: grid;
  gap: 0.85rem;
}

.tm-segment {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.3rem;
  padding: 0.25rem;
  border-radius: 10px;
  background: var(--btn-soft-bg, #00000008);
  border: 1px solid var(--panel-border, transparent);
}

.tm-segment button,
.tm-chip,
.tm-ghost,
.tm-text-btn,
.tm-icon,
.tm-stepper button {
  font: inherit;
  cursor: pointer;
}

.tm-segment button {
  border: none;
  background: transparent;
  color: var(--text-muted, #585959);
  border-radius: 8px;
  padding: 0.45rem 0.6rem;
  font-size: 0.82rem;
  font-weight: 700;
}

.tm-segment button.active {
  background: var(--panel-bg, #fff);
  color: var(--text-main, #1d1d1d);
  box-shadow: inset 0 0 0 1px var(--panel-border, rgba(0, 0, 0, 0.06));
}

.tm-form,
.tm-drawer__body {
  display: grid;
  gap: 0.85rem;
}

.tm-field {
  display: grid;
  gap: 0.35rem;
}

.tm-field > span,
.tm-switch-row strong {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--text-main, #1d1d1d);
}

.tm-range {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.55rem;
}

.tm-stepper {
  display: grid;
  grid-template-columns: 40px 1fr 40px;
  gap: 0.4rem;
  align-items: center;
}

.tm-stepper button,
.tm-icon,
.tm-ghost {
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  background: var(--btn-soft-bg, #00000008);
  color: var(--text-main, #1d1d1d);
  border-radius: 10px;
}

.tm-stepper button {
  height: 40px;
  display: grid;
  place-items: center;
  font-size: 1.1rem;
}

.tm-stepper button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.tm-stepper__value {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  height: 40px;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  border-radius: 10px;
  background: var(--input-bg, transparent);
}

.tm-stepper__value input {
  width: 3.2rem;
  border: none;
  background: transparent;
  color: var(--text-main, #1d1d1d);
  font: inherit;
  font-weight: 800;
  text-align: center;
  font-size: 1rem;
}

.tm-stepper__value input::-webkit-outer-spin-button,
.tm-stepper__value input::-webkit-inner-spin-button {
  margin: 0;
  -webkit-appearance: none;
}

.tm-stepper__value em {
  font-style: normal;
  color: var(--text-muted, #585959);
  font-size: 0.78rem;
}

.tm-modes {
  display: grid;
  gap: 0.45rem;
}

.tm-mode {
  display: grid;
  grid-template-columns: 1.4rem 1fr;
  grid-template-rows: auto auto;
  column-gap: 0.55rem;
  align-items: center;
  text-align: right;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  background: transparent;
  color: var(--text-main, #1d1d1d);
  border-radius: 10px;
  padding: 0.6rem 0.7rem;
  cursor: pointer;
  font: inherit;
}

.tm-mode i {
  grid-row: 1 / span 2;
  font-size: 1.15rem;
  color: var(--text-muted, #585959);
}

.tm-mode strong {
  font-size: 0.82rem;
}

.tm-mode small {
  color: var(--text-muted, #585959);
  font-size: 0.72rem;
  line-height: 1.45;
}

.tm-mode.is-selected {
  border-color: rgba(227, 38, 82, 0.45);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  box-shadow: inset 0 0 0 1px rgba(227, 38, 82, 0.18);
}

.tm-mode.is-selected i,
.tm-mode[data-mode='always_free'].is-selected i {
  color: #e32652;
}

.tm-mode[data-mode='shared'].is-selected i {
  color: #7c3aed;
}

.tm-preview {
  margin: 0;
  padding: 0.55rem 0.7rem;
  border-radius: 10px;
  background: var(--btn-soft-bg, #00000008);
  color: var(--text-muted, #585959);
  font-size: 0.75rem;
  line-height: 1.55;
}

.tm-error {
  margin: 0;
  color: #dc2626;
  font-size: 0.78rem;
  line-height: 1.5;
}

.tm-submit {
  border: none;
  border-radius: 10px;
  padding: 0.7rem 0.9rem;
  font: inherit;
  font-weight: 800;
  color: #fff;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  background: linear-gradient(135deg, var(--brand-500, #e32652) 0%, var(--brand-700, #ef5a7c) 100%);
}

.tm-submit:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.tm-directory {
  display: grid;
  gap: 0.85rem;
  min-width: 0;
}

.tm-toolbar {
  display: grid;
  gap: 0.65rem;
}

.tm-search {
  position: relative;
  display: block;
}

.tm-search i {
  position: absolute;
  top: 50%;
  right: 0.75rem;
  transform: translateY(-50%);
  color: var(--text-muted, #585959);
  pointer-events: none;
}

.tm-search input {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  border-radius: 10px;
  background: var(--input-bg, transparent);
  color: var(--text-main, #1d1d1d);
  padding: 0.62rem 2.2rem 0.62rem 0.75rem;
  font: inherit;
}

.tm-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}

.tm-chip {
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  background: transparent;
  color: var(--text-muted, #585959);
  border-radius: 999px;
  padding: 0.28rem 0.7rem;
  font-size: 0.75rem;
  font-weight: 700;
}

.tm-chip.active {
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  border-color: rgba(227, 38, 82, 0.35);
  color: #e32652;
}

.tm-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 0.7rem;
}

.tm-card {
  display: grid;
  gap: 0.7rem;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  border-inline-start-width: 3px;
  border-radius: 10px;
  padding: 0.8rem;
  background: color-mix(in srgb, var(--panel-bg, #fff) 70%, transparent);
  min-width: 0;
}

.tm-card.is-off {
  opacity: 0.62;
}

.tm-card[data-mode='exclusive'] { border-inline-start-color: rgba(100, 116, 139, 0.55); }
.tm-card[data-mode='shared'] { border-inline-start-color: rgba(124, 58, 237, 0.8); }
.tm-card[data-mode='always_free'] { border-inline-start-color: rgba(227, 38, 82, 0.85); }

.tm-card__top,
.tm-card__foot,
.tm-switch-row,
.tm-drawer__head,
.tm-drawer__actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.55rem;
}

.tm-mark {
  width: 38px;
  height: 38px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: var(--btn-soft-bg, #00000008);
  color: var(--text-main, #1d1d1d);
  font-size: 1.15rem;
}

.tm-mark[data-mode='shared'] {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.12);
}

.tm-mark[data-mode='always_free'] {
  color: #e32652;
  background: rgba(227, 38, 82, 0.12);
}

.tm-card__id {
  min-width: 0;
  flex: 1;
  display: grid;
  gap: 0.05rem;
}

.tm-card__id strong {
  color: var(--text-main, #1d1d1d);
  font-size: 0.95rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.tm-card__id span {
  color: var(--text-muted, #585959);
  font-size: 0.72rem;
}

.tm-status {
  flex: 0 0 auto;
  font-size: 0.68rem;
  font-weight: 800;
  border-radius: 999px;
  padding: 0.18rem 0.5rem;
  background: var(--btn-soft-bg, #00000008);
  color: var(--text-main, #1d1d1d);
}

.tm-status[data-status='free'] { color: #15803d; background: rgba(34, 197, 94, 0.14); }
.tm-status[data-status='partial'] { color: #6d28d9; background: rgba(124, 58, 237, 0.14); }
.tm-status[data-status='occupied'] { color: #b91c1c; background: rgba(239, 68, 68, 0.14); }
.tm-status[data-status='reserved'] { color: #b45309; background: rgba(245, 158, 11, 0.16); }
.tm-status[data-status='blocked'] { color: var(--text-muted, #585959); }
.tm-status[data-status='always_free'] { color: #e32652; background: rgba(227, 38, 82, 0.12); }

.tm-metrics {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem 0.7rem;
  color: var(--text-muted, #585959);
  font-size: 0.75rem;
}

.tm-metrics span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

.tm-metrics__off {
  color: #b45309;
  font-weight: 700;
}

.tm-active {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  color: var(--text-muted, #585959);
  font-size: 0.72rem;
  font-weight: 700;
}

.tm-actions {
  display: flex;
  gap: 0.3rem;
}

.tm-icon {
  width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  font-size: 1.05rem;
}

.tm-icon--danger {
  color: #dc2626;
}

.tm-empty {
  display: grid;
  justify-items: center;
  text-align: center;
  gap: 0.35rem;
  padding: 2.2rem 1rem;
}

.tm-empty--compact {
  padding: 1.4rem 1rem;
}

.tm-empty__icon {
  width: 52px;
  height: 52px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: #e32652;
  font-size: 1.5rem;
  margin-bottom: 0.25rem;
}

.tm-empty p {
  margin: 0;
  max-width: 22rem;
  color: var(--text-muted, #585959);
  font-size: 0.82rem;
  line-height: 1.6;
}

.tm-text-btn,
.tm-ghost {
  padding: 0.55rem 0.8rem;
  font-size: 0.82rem;
  font-weight: 700;
}

.tm-text-btn {
  border: none;
  background: transparent;
  color: #e32652;
}

.tm-drawer {
  width: min(420px, 100%);
  height: 100%;
  background: var(--pmo-surface, #fff);
  color: var(--text-main, #1d1d1d);
  display: flex;
  flex-direction: column;
  box-shadow: var(--pmo-surface-shadow, none);
}

.tm-drawer__head,
.tm-drawer__actions {
  padding: 1rem 1.05rem;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
}

.tm-drawer__actions {
  border-bottom: none;
  border-top: 1px solid var(--panel-border, #e2e8f0);
  margin-top: auto;
}

.tm-drawer__body {
  padding: 1rem 1.05rem 1.2rem;
  overflow: auto;
}

.tm-drawer h3 {
  font-size: 1.05rem;
}

.tm-switch-row {
  padding: 0.7rem 0.75rem;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  border-radius: 10px;
}

.tm-switch-row small {
  display: block;
  margin-top: 0.15rem;
  color: var(--text-muted, #585959);
  font-size: 0.72rem;
}

.tm-ghost {
  background: transparent;
}

@media (min-width: 980px) {
  .tm-layout {
    grid-template-columns: minmax(0, 1fr) 320px;
  }

  .tm-directory { order: 1; }
  .tm-composer { order: 2; }
}

@media (max-width: 640px) {
  .tm-stats {
    grid-template-columns: 1fr 1fr;
    width: 100%;
  }

  .tm-card__foot {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
