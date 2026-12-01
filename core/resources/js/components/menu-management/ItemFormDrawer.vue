<template>
  <Teleport to="body">
    <Transition name="mm-drawer">
      <div v-if="open" class="panel-modal-overlay panel-modal-overlay--drawer-start drawer-backdrop" :data-theme="theme" @click.self="$emit('close')">
        <aside class="drawer" role="dialog" aria-modal="true">
          <header class="drawer__head">
            <div class="drawer__titles">
              <p class="drawer__chip">{{ mode === 'edit' ? 'ویرایش' : 'جدید' }}</p>
              <h3>{{ mode === 'edit' ? 'ویرایش آیتم' : 'آیتم جدید' }}</h3>
            </div>
            <button type="button" class="icon-btn" aria-label="بستن" @click="$emit('close')">
              <i class="bx bx-x"></i>
            </button>
          </header>

          <form class="drawer__body" @submit.prevent="$emit('submit')">
            <section class="d-section">
              <h4 class="d-section__title"><i class="bx bx-info-circle"></i>اطلاعات اصلی</h4>

              <label class="field">
                <span>نام آیتم</span>
                <UiInput v-model="local.name" required autofocus placeholder="مثلاً: کاپوچینو" />
              </label>

              <label class="field">
                <span>قیمت</span>
                <div class="price-input">
                  <UiInput v-model="local.price" type="number" min="0" inputmode="numeric" required placeholder="۰" dir="ltr" />
                  <em class="price-input__unit">تومان</em>
                </div>
                <small v-if="pricePreview" class="field__hint">{{ pricePreview }} تومان</small>
              </label>

              <label v-if="mode === 'edit'" class="field">
                <span>دسته‌بندی</span>
                <UiSelect v-model="local.category_id" required class="category-select">
                  <option v-for="opt in categoryOptions" :key="opt.id" :value="String(opt.id)">{{ opt.path }}</option>
                </UiSelect>
                <small v-if="selectedCategoryPath" class="field__hint field__hint--path" :title="selectedCategoryPath">
                  <i class="bx bx-folder"></i>{{ selectedCategoryPath }}
                </small>
              </label>

              <label class="field">
                <span>توضیحات <small>(اختیاری)</small></span>
                <textarea v-model="local.description" class="ui-textarea" rows="3" maxlength="500" placeholder="توضیح کوتاه برای مشتری"></textarea>
                <small class="field__hint field__hint--end">{{ toFa((local.description || '').length) }} / ۵۰۰</small>
              </label>
            </section>

            <section class="d-section">
              <h4 class="d-section__title"><i class="bx bx-image"></i>تصویر <small>(اختیاری)</small></h4>
              <MenuImageUpload
                v-model="local.image"
                :preview="previewUrl"
                title="تصویر آیتم"
                @clear="onClearImage"
              />
            </section>

            <section class="d-section">
              <h4 class="d-section__title"><i class="bx bx-slider-alt"></i>نمایش در منو</h4>
              <div class="toggles">
                <label class="toggle-row" :class="{ 'is-on': local.active }">
                  <span class="toggle-row__icon"><i :class="local.active ? 'bx bx-show' : 'bx bx-hide'"></i></span>
                  <div class="toggle-row__copy"><strong>فعال</strong><small>{{ local.active ? 'در منوی مشتری نمایش داده می‌شود' : 'فعلاً از منوی مشتری مخفی است' }}</small></div>
                  <UiToggle v-model="local.active" />
                </label>
                <label class="toggle-row toggle-row--star" :class="{ 'is-on': local.suggested }">
                  <span class="toggle-row__icon"><i :class="local.suggested ? 'bx bxs-star' : 'bx bx-star'"></i></span>
                  <div class="toggle-row__copy"><strong>پیشنهادی (ویژه)</strong><small>در بخش «پیشنهادهای ویژه» بالای منو نمایش داده می‌شود</small></div>
                  <UiToggle v-model="local.suggested" />
                </label>
              </div>

              <label v-if="local.suggested" class="field">
                <span>برچسب پیشنهاد <small>(اختیاری)</small></span>
                <UiInput v-model="local.suggestion_title" maxlength="40" placeholder="مثلاً: پیشنهاد سرآشپز" />
              </label>
            </section>

            <footer class="drawer__foot">
              <UiButton type="button" ghost @click="$emit('close')">انصراف</UiButton>
              <UiButton type="submit" :disabled="loading || !local.name.trim()">
                {{ loading ? 'در حال ذخیره…' : 'ذخیره تغییرات' }}
              </UiButton>
            </footer>
          </form>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, reactive, toRef, watch } from 'vue';
import UiButton from '../ui/UiButton.vue';
import UiInput from '../ui/UiInput.vue';
import UiSelect from '../ui/UiSelect.vue';
import UiToggle from '../ui/UiToggle.vue';
import MenuImageUpload from './MenuImageUpload.vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  open: Boolean,
  mode: { type: String, default: 'create' },
  data: { type: Object, default: () => ({}) },
  categoryOptions: { type: Array, default: () => [] },
  loading: Boolean,
});

defineEmits(['close', 'submit']);

const openRef = toRef(props, 'open');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const local = reactive({
  name: '', price: '', category_id: '', description: '', active: true,
  suggested: false, suggestion_title: '', image: null, imagePreview: '',
});

const toFa = (n) => Number(n || 0).toLocaleString('fa-IR');

const pricePreview = computed(() => {
  const n = Number(local.price);
  return local.price !== '' && Number.isFinite(n) && n > 0 ? toFa(n) : '';
});

const selectedCategoryPath = computed(() => {
  const opt = (props.categoryOptions || []).find((o) => String(o.id) === String(local.category_id));
  return opt?.path || '';
});

const previewUrl = computed(() => {
  if (local.image instanceof File) return '';
  return local.imagePreview || props.data?.imagePreview || '';
});

watch(() => props.data, (value) => {
  local.name = value?.name || '';
  local.price = value?.price ?? '';
  local.category_id = value?.category_id ? String(value.category_id) : '';
  local.description = value?.description || '';
  local.active = value?.active !== false;
  local.suggested = Boolean(value?.suggested);
  local.suggestion_title = value?.suggestion_title || '';
  local.image = value?.image || null;
  local.imagePreview = value?.imagePreview || '';
}, { immediate: true, deep: true });

watch(local, () => {
  Object.assign(props.data, { ...local });
}, { deep: true });

const onClearImage = () => {
  local.image = null;
  local.imagePreview = '';
  if (props.data) props.data.imagePreview = '';
};
</script>

<style scoped>
.drawer-backdrop {
  --d-bg: #ffffff;
  --d-border: #e8eef5;
  --d-line: #eef2f6;
  --d-text: #0f172a;
  --d-label: #334155;
  --d-muted: #94a3b8;
  --d-soft: #f8fafc;
  --d-btn: #f1f5f9;
  --d-input-border: #e2e8f0;
  --d-shadow: 18px 0 56px rgba(15, 23, 42, 0.14);
  --panel-bg: #ffffff;
  --panel-border: #e2e8f0;
  --text-main: #0f172a;
  --text-muted: #64748b;
  --input-bg: #ffffff;
  --dropdown-bg: #ffffff;
  --btn-bg: #f1f5f9;
  --btn-soft-bg: #f8fafc;
  --btn-border: #e2e8f0;
  --nav-hover: #f1f5f9;
  color-scheme: light;
}

.drawer-backdrop[data-theme='dark'] {
  --d-bg: #141414;
  --d-border: #2d2d2d;
  --d-line: #2d2d2d;
  --d-text: #efefef;
  --d-label: #eaeaea;
  --d-muted: #b3b3b3;
  --d-soft: #212121;
  --d-btn: #212121;
  --d-input-border: #404040;
  --d-overlay: rgba(0, 0, 0, 0.65);
  --d-shadow: 18px 0 56px rgba(0, 0, 0, 0.45);
  --panel-bg: #141414;
  --panel-border: #2d2d2d;
  --text-main: #efefef;
  --text-muted: #b3b3b3;
  --input-bg: #141414;
  --dropdown-bg: #1a1a1a;
  --btn-bg: #212121;
  --btn-soft-bg: #212121;
  --btn-border: #404040;
  --nav-hover: #2a2a2a;
  color-scheme: dark;
}

.drawer {
  direction: rtl;
  width: min(440px, 100%);
  height: 100%;
  max-height: 100dvh;
  background: var(--d-bg);
  color: var(--d-text);
  border-inline-end: 1px solid var(--d-border);
  display: grid;
  grid-template-rows: auto minmax(0, 1fr);
  overflow: hidden;
  box-shadow: var(--d-shadow);
  will-change: transform;
}

.drawer__head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 1.1rem 1.15rem 1rem;
  border-bottom: 1px solid var(--d-line);
  background:
    radial-gradient(circle at 100% 0%, rgba(227, 38, 82, 0.08), transparent 42%),
    var(--d-bg);
  flex-shrink: 0;
}

.drawer__titles { min-width: 0; }

.drawer__chip {
  margin: 0 0 0.3rem;
  display: inline-block;
  padding: 0.12rem 0.5rem;
  border-radius: 8px;
  font-size: 0.68rem;
  font-weight: 800;
  color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
}

.drawer__head h3 {
  margin: 0;
  font-size: 1.08rem;
  font-weight: 800;
  color: var(--d-text);
}

.drawer__body {
  padding: 1rem;
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 0.8rem;
  align-content: start;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  min-height: 0;
  background: var(--d-bg);
}

.d-section {
  display: grid;
  gap: 0.85rem;
  min-width: 0;
  padding: 0.95rem;
  border: 1px solid var(--d-line);
  border-radius: 14px;
  background: var(--d-bg);
}

.d-section__title {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
  font-weight: 800;
  color: var(--d-muted);
  letter-spacing: 0;
}

.d-section__title i {
  font-size: 1rem;
  color: var(--brand-500, #e32652);
}

.d-section__title small { font-weight: 400; }

.field__hint {
  font-size: 0.72rem;
  color: var(--d-muted);
  line-height: 1.5;
}

.field__hint--end { text-align: left; }

.field__hint--path {
  display: flex;
  align-items: flex-start;
  gap: 0.3rem;
  overflow-wrap: anywhere;
  word-break: break-word;
}

.field__hint--path i { margin-top: 0.15rem; flex-shrink: 0; }

.price-input {
  position: relative;
  min-width: 0;
}

.price-input :deep(.ui-input) {
  width: 100%;
  padding-left: 4.4rem !important;
  padding-right: 0.85rem !important;
  font-size: 1rem;
  font-weight: 700;
  text-align: left;
}

.price-input__unit {
  position: absolute;
  left: 0.45rem;
  top: 50%;
  transform: translateY(-50%);
  padding: 0.2rem 0.55rem;
  border-radius: 8px;
  font-style: normal;
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--d-muted);
  background: var(--d-soft);
  pointer-events: none;
}

.field,
.category-select,
.category-select :deep(.ui-select__control) {
  min-width: 0;
  max-width: 100%;
}

.category-select :deep(.ui-select__control) { width: 100%; }

.category-select :deep(.ui-select__value) {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  text-align: right;
}
.field { display: grid; gap: 0.4rem; }
.field span { font-weight: 700; font-size: 0.86rem; color: var(--d-label) !important; }
.field span small { font-weight: 400; color: var(--d-muted) !important; }

.ui-textarea {
  border: 1px solid var(--d-input-border);
  border-radius: 12px;
  padding: 0.65rem;
  font-family: inherit;
  resize: vertical;
  background: var(--d-bg);
  color: var(--d-text);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.ui-textarea::placeholder {
  color: var(--d-muted);
  opacity: 0.8;
}

.ui-textarea:focus {
  outline: none;
  border-color: var(--brand-500, #e32652);
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.12);
}

.toggles { display: grid; gap: 0.5rem; }

.toggle-row {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding: 0.75rem 0.8rem;
  border-radius: 12px;
  border: 1px solid var(--d-line);
  background: var(--d-soft);
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease;
}

.toggle-row__icon {
  width: 34px;
  height: 34px;
  flex-shrink: 0;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: 1.05rem;
  color: var(--d-muted);
  background: var(--d-btn);
  transition: color 0.2s ease, background 0.2s ease;
}

.toggle-row__copy { flex: 1 1 auto; min-width: 0; }

.toggle-row.is-on {
  border-color: color-mix(in srgb, var(--brand-500, #e32652) 30%, var(--d-line));
}

.toggle-row.is-on .toggle-row__icon {
  color: var(--brand-500, #e32652);
  background: color-mix(in srgb, var(--brand-500, #e32652) 12%, transparent);
}

.toggle-row--star.is-on {
  border-color: rgba(245, 158, 11, 0.45);
  background: color-mix(in srgb, #f59e0b 9%, var(--d-soft));
}

.toggle-row--star.is-on .toggle-row__icon {
  color: #f59e0b;
  background: rgba(245, 158, 11, 0.16);
}

.toggle-row strong { display: block; font-size: 0.86rem; color: var(--d-text); }
.toggle-row small { display: block; font-size: 0.74rem; color: var(--d-muted); line-height: 1.5; }
.drawer__foot {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding-top: 0.85rem;
  margin-top: 0.25rem;
  border-top: 1px solid var(--d-line);
  background: var(--d-bg);
  position: sticky;
  bottom: -1rem;
  margin-inline: -1rem;
  margin-bottom: -1rem;
  padding: 0.85rem 1rem calc(0.85rem + env(safe-area-inset-bottom));
  z-index: 2;
}

.drawer__foot :deep(.ui-button) { min-width: 6.5rem; }

@media (max-width: 420px) {
  .drawer__foot :deep(.ui-button) { flex: 1; }
}

.icon-btn {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  border: none;
  border-radius: 10px;
  background: var(--d-btn);
  color: var(--d-muted);
  font-size: 1.2rem;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.icon-btn:hover {
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
  color: var(--brand-500, #e32652);
}

.icon-btn:active { transform: scale(0.96); }

.mm-drawer-enter-active,
.mm-drawer-leave-active {
  transition: opacity 0.28s ease;
}

.mm-drawer-enter-active .drawer {
  transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1);
}

.mm-drawer-leave-active .drawer {
  transition: transform 0.26s cubic-bezier(0.4, 0, 1, 1);
}

.mm-drawer-enter-from,
.mm-drawer-leave-to {
  opacity: 0;
}

.mm-drawer-enter-from .drawer,
.mm-drawer-leave-to .drawer {
  transform: translateX(-104%);
}

@media (prefers-reduced-motion: reduce) {
  .mm-drawer-enter-active,
  .mm-drawer-leave-active,
  .mm-drawer-enter-active .drawer,
  .mm-drawer-leave-active .drawer {
    transition: none !important;
  }
}
</style>
