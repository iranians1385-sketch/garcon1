<template>
  <Teleport to="body">
    <Transition name="mm-drawer">
      <div v-if="open" class="panel-modal-overlay panel-modal-overlay--drawer-start drawer-backdrop" :data-theme="theme" @click.self="$emit('close')">
        <aside class="drawer" role="dialog" aria-modal="true">
          <header class="drawer__head">
            <div class="drawer__titles">
              <p class="drawer__chip">{{ mode === 'edit' ? 'ویرایش' : 'جدید' }}</p>
              <h3>{{ mode === 'edit' ? titleEdit : titleCreate }}</h3>
            </div>
            <button type="button" class="icon-btn" aria-label="بستن" @click="$emit('close')">
              <i class="bx bx-x"></i>
            </button>
          </header>
          <form class="drawer__body" @submit.prevent="$emit('submit')">
            <label class="field">
              <span>نام</span>
              <UiInput v-model="local.name" required autofocus />
            </label>
            <label class="field">
              <span>توضیحات <small>(اختیاری)</small></span>
              <textarea v-model="local.description" class="ui-textarea" rows="2" placeholder="مثلاً: نوشیدنی‌های گرم"></textarea>
            </label>
            <div class="field">
              <span>تصویر <small>(اختیاری)</small></span>
              <MenuImageUpload
                v-model="local.image"
                :preview="previewUrl"
                title="تصویر دسته"
                @clear="onClearImage"
              />
            </div>
            <label class="toggle-row">
              <UiToggle v-model="local.active" />
              <span>نمایش در منوی مشتری</span>
            </label>
            <footer class="drawer__foot">
              <UiButton type="button" ghost @click="$emit('close')">انصراف</UiButton>
              <UiButton type="submit" :disabled="loading || !local.name.trim()">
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
import UiToggle from '../ui/UiToggle.vue';
import MenuImageUpload from './MenuImageUpload.vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  open: Boolean,
  mode: { type: String, default: 'create' },
  data: { type: Object, default: () => ({}) },
  loading: Boolean,
  titleCreate: { type: String, default: 'دسته جدید' },
  titleEdit: { type: String, default: 'ویرایش دسته' },
});

defineEmits(['close', 'submit']);

const openRef = toRef(props, 'open');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const local = reactive({ name: '', description: '', image: null, imagePreview: '', active: true });

const previewUrl = computed(() => {
  if (local.image instanceof File) return '';
  return local.imagePreview || props.data?.imagePreview || '';
});

watch(() => props.data, (value) => {
  local.name = value?.name || '';
  local.description = value?.description || '';
  local.image = value?.image || null;
  local.imagePreview = value?.imagePreview || '';
  local.active = value?.active !== false && value?.active !== '0';
}, { immediate: true, deep: true });

watch(local, () => {
  props.data.name = local.name;
  props.data.description = local.description;
  props.data.image = local.image;
  props.data.imagePreview = local.imagePreview;
  props.data.active = local.active;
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
  --d-input-border: #e2e8f0;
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
  width: min(420px, 100%);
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

.ui-textarea {
  border: 1px solid var(--d-input-border);
  border-radius: 12px;
  padding: 0.65rem 0.75rem;
  font-family: inherit;
  resize: vertical;
  background: var(--d-bg);
  color: var(--d-text);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.ui-textarea:focus {
  outline: none;
  border-color: var(--brand-500, #e32652);
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.12);
}

.toggle-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.7rem 0.8rem;
  border-radius: 12px;
  background: var(--d-soft);
  color: var(--d-label);
}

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
