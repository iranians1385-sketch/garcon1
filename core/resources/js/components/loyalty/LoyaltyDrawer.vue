<template>
  <Teleport to="body">
    <Transition name="loyalty-drawer">
      <div
        v-if="modelValue"
        class="panel-modal-overlay panel-modal-overlay--drawer-start loyalty-drawer-backdrop"
        :data-theme="theme"
        @click.self="onBackdrop"
      >
        <aside class="loyalty-drawer" :class="widthClass" role="dialog" aria-modal="true" :aria-label="title">
          <header class="loyalty-drawer__head">
            <div class="loyalty-drawer__titles">
              <p v-if="chip" class="loyalty-drawer__chip">{{ chip }}</p>
              <h3>{{ title }}</h3>
              <p v-if="subtitle" class="loyalty-drawer__subtitle">{{ subtitle }}</p>
            </div>
            <button type="button" class="loyalty-drawer__close" aria-label="بستن" @click="close">
              <i class="bx bx-x"></i>
            </button>
          </header>

          <div class="loyalty-drawer__body">
            <slot />
          </div>

          <footer v-if="$slots.footer" class="loyalty-drawer__foot">
            <slot name="footer" />
          </footer>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, toRef } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  chip: { type: String, default: '' },
  width: { type: String, default: 'md' },
  dismissible: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue', 'close']);

const openRef = toRef(props, 'modelValue');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const widthClass = computed(() => {
  if (props.width === 'sm' || props.width === 'lg') return `loyalty-drawer--${props.width}`;
  return 'loyalty-drawer--md';
});

const close = () => {
  emit('update:modelValue', false);
  emit('close');
};

const onBackdrop = () => {
  if (props.dismissible) close();
};
</script>

<style scoped>
.loyalty-drawer-backdrop {
  --d-bg: #ffffff;
  --d-border: #e8eef5;
  --d-line: #eef2f6;
  --d-text: #0f172a;
  --d-label: #334155;
  --d-muted: #64748b;
  --d-soft: #f1f5f9;
  --d-shadow: 18px 0 56px rgba(15, 23, 42, 0.16);
  --panel-bg: #ffffff;
  --panel-border: #e2e8f0;
  --text-main: #0f172a;
  --text-muted: #64748b;
  --input-bg: #ffffff;
  --btn-soft-bg: #f8fafc;
  --btn-border: #e2e8f0;
  --dropdown-bg: #ffffff;
  color-scheme: light;
}

.loyalty-drawer-backdrop[data-theme='dark'] {
  --d-bg: #141414;
  --d-border: #2d2d2d;
  --d-line: #2d2d2d;
  --d-text: #efefef;
  --d-label: #eaeaea;
  --d-muted: #b3b3b3;
  --d-soft: #212121;
  --d-shadow: 18px 0 56px rgba(0, 0, 0, 0.45);
  --panel-bg: #141414;
  --panel-border: #2d2d2d;
  --text-main: #efefef;
  --text-muted: #b3b3b3;
  --input-bg: #141414;
  --btn-soft-bg: #212121;
  --btn-border: #404040;
  --dropdown-bg: #1a1a1a;
  color-scheme: dark;
}

.loyalty-drawer {
  direction: rtl;
  height: 100%;
  max-height: 100dvh;
  background: var(--d-bg);
  color: var(--d-text);
  border-inline-end: 1px solid var(--d-border);
  display: grid;
  grid-template-rows: auto minmax(0, 1fr) auto;
  overflow: hidden;
  box-shadow: var(--d-shadow);
  will-change: transform;
}

.loyalty-drawer--sm { width: min(380px, 100%); }
.loyalty-drawer--md { width: min(460px, 100%); }
.loyalty-drawer--lg { width: min(560px, 100%); }

.loyalty-drawer__head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 1.15rem 1.2rem 1.05rem;
  border-bottom: 1px solid var(--d-line);
  background:
    radial-gradient(circle at 100% 0%, rgba(227, 38, 82, 0.1), transparent 44%),
    radial-gradient(circle at 0% 100%, rgba(15, 118, 110, 0.06), transparent 38%),
    var(--d-bg);
  flex-shrink: 0;
}

.loyalty-drawer__titles {
  min-width: 0;
}

.loyalty-drawer__chip {
  margin: 0 0 0.35rem;
  display: inline-flex;
  align-items: center;
  padding: 0.18rem 0.55rem;
  border-radius: 8px;
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.01em;
  color: var(--brand-500, #e32652);
  background: rgba(227, 38, 82, 0.12);
}

.loyalty-drawer__head h3 {
  margin: 0;
  font-size: 1.12rem;
  font-weight: 800;
  color: var(--d-text);
  line-height: 1.35;
}

.loyalty-drawer__subtitle {
  margin: 0.4rem 0 0;
  color: var(--d-muted);
  font-size: 0.86rem;
  line-height: 1.55;
}

.loyalty-drawer__close {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  border: none;
  border-radius: 10px;
  background: var(--d-soft);
  color: var(--d-muted);
  font-size: 1.25rem;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.loyalty-drawer__close:hover {
  background: rgba(227, 38, 82, 0.1);
  color: var(--brand-500, #e32652);
}

.loyalty-drawer__close:active {
  transform: scale(0.96);
}

.loyalty-drawer__body {
  padding: 1.15rem 1.2rem;
  display: grid;
  gap: 0.95rem;
  align-content: start;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  min-height: 0;
  background: var(--d-bg);
}

.loyalty-drawer__foot {
  display: flex;
  justify-content: stretch;
  gap: 0.55rem;
  padding: 0.95rem 1.2rem calc(0.95rem + env(safe-area-inset-bottom, 0px));
  border-top: 1px solid var(--d-line);
  background: color-mix(in srgb, var(--d-bg) 92%, transparent);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  flex-shrink: 0;
}

.loyalty-drawer__foot :deep(.ui-button) {
  flex: 1;
  width: auto;
  min-height: 2.7rem;
}

.loyalty-drawer-enter-active,
.loyalty-drawer-leave-active {
  transition: opacity 0.28s ease;
}

.loyalty-drawer-enter-active .loyalty-drawer {
  transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1);
}

.loyalty-drawer-leave-active .loyalty-drawer {
  transition: transform 0.26s cubic-bezier(0.4, 0, 1, 1);
}

.loyalty-drawer-enter-from,
.loyalty-drawer-leave-to {
  opacity: 0;
}

.loyalty-drawer-enter-from .loyalty-drawer,
.loyalty-drawer-leave-to .loyalty-drawer {
  transform: translateX(-104%);
}

@media (max-width: 560px) {
  .loyalty-drawer--sm,
  .loyalty-drawer--md,
  .loyalty-drawer--lg {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .loyalty-drawer-enter-active,
  .loyalty-drawer-leave-active,
  .loyalty-drawer-enter-active .loyalty-drawer,
  .loyalty-drawer-leave-active .loyalty-drawer {
    transition: none !important;
  }
}
</style>
