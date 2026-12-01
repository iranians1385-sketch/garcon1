<template>
  <Teleport to="body">
    <Transition name="mm-drawer">
      <div v-if="open" class="panel-modal-overlay panel-modal-overlay--drawer-start drawer-backdrop" :data-theme="theme" @click.self="$emit('close')">
        <aside class="drawer" role="dialog" aria-modal="true">
          <header class="drawer__head">
            <div class="drawer__titles">
              <p class="drawer__chip">{{ mode === 'edit' ? 'ویرایش' : 'جدید' }}</p>
              <h3>{{ mode === 'edit' ? titleEdit : titleCreate }}</h3>
              <p class="drawer__hint">زیرمجموعه منو داخل {{ parentLabel }} انتخاب‌شده</p>
            </div>
            <button type="button" class="icon-btn" aria-label="بستن" @click="$emit('close')">
              <i class="bx bx-x"></i>
            </button>
          </header>

          <form class="drawer__body" @submit.prevent="$emit('submit')">
            <label class="field">
              <span>نام زیردسته</span>
              <UiInput v-model="local.name" required autofocus placeholder="مثلاً: نوشیدنی گرم" />
            </label>

            <label class="field">
              <span>{{ parentLabel }}</span>
              <UiSelect v-model="local.parent" required>
                <option value="" disabled>انتخاب کنید</option>
                <option v-for="opt in parentOptions" :key="opt.id" :value="String(opt.id)">{{ opt.name }}</option>
              </UiSelect>
            </label>

            <div class="field">
              <span>تصویر <small>(اختیاری)</small></span>
              <MenuImageUpload
                v-model="local.image"
                :preview="previewUrl"
                title="تصویر زیردسته"
                hint="بکشید و رها کنید یا کلیک کنید · JPG, PNG, WEBP"
                @clear="onClearImage"
              />
            </div>

            <footer class="drawer__foot">
              <UiButton type="button" ghost @click="$emit('close')">انصراف</UiButton>
              <UiButton type="submit" :disabled="loading || !local.name.trim() || !local.parent">
                {{ loading ? 'در حال ذخیره…' : 'ذخیره' }}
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
import MenuImageUpload from './MenuImageUpload.vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  open: Boolean,
  mode: { type: String, default: 'create' },
  data: { type: Object, default: () => ({}) },
  parentOptions: { type: Array, default: () => [] },
  loading: Boolean,
  titleCreate: { type: String, default: 'زیردسته جدید' },
  titleEdit: { type: String, default: 'ویرایش زیردسته' },
  parentLabel: { type: String, default: 'دسته والد' },
});

defineEmits(['close', 'submit']);

const openRef = toRef(props, 'open');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const local = reactive({ name: '', parent: '', image: null, imagePreview: '' });

const previewUrl = computed(() => {
  if (local.image instanceof File) return '';
  return local.imagePreview || props.data?.imagePreview || '';
});

watch(() => props.data, (value) => {
  local.name = value?.name || '';
  local.parent = value?.parent ? String(value.parent) : '';
  local.image = value?.image || null;
  local.imagePreview = value?.imagePreview || '';
}, { immediate: true, deep: true });

watch(local, () => {
  props.data.name = local.name;
  props.data.parent = local.parent;
  props.data.image = local.image;
  props.data.imagePreview = local.imagePreview;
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
  --d-soft: #f1f5f9;
  --d-overlay: rgba(15, 23, 42, 0.42);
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
  color: var(--d-text);
  font-size: 1.08rem;
  font-weight: 800;
}

.drawer__hint {
  margin: 0.3rem 0 0;
  font-size: 0.76rem;
  color: var(--d-muted);
  line-height: 1.45;
}

.drawer__body {
  padding: 1.15rem;
  display: grid;
  gap: 1rem;
  align-content: start;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  min-height: 0;
  background: var(--d-bg);
}

.drawer__foot {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding-top: 0.85rem;
  margin-top: 0.25rem;
  border-top: 1px solid var(--d-line);
  background: var(--d-bg);
  position: sticky;
  bottom: 0;
}

.field { display: grid; gap: 0.4rem; }
.field span { font-weight: 700; font-size: 0.86rem; color: var(--d-label) !important; }
.field span small { font-weight: 400; color: var(--d-muted) !important; }

.icon-btn {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  border: none;
  border-radius: 10px;
  background: var(--d-soft);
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

/* Soft enter/leave */
.mm-drawer-enter-active,
.mm-drawer-leave-active {
  transition: opacity 0.28s ease;
}

.mm-drawer-enter-active .drawer,
.mm-drawer-leave-active .drawer {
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
