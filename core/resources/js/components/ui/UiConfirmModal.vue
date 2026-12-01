<template>
  <Teleport to="body">
    <transition name="fade">
      <div
        v-if="modelValue"
        class="panel-modal-overlay panel-modal-overlay--center confirm-modal-overlay"
        :data-theme="theme"
        @click.self="handleCancel"
      >
        <transition name="pop">
          <div v-if="modelValue" class="confirm-modal" role="dialog" aria-modal="true" :aria-label="title">
            <div class="confirm-modal-icon" :class="{ danger, info: !danger }">
              <i :class="danger ? 'bx bx-trash' : 'bx bx-info-circle'"></i>
            </div>

            <h3 class="confirm-modal-title">{{ title }}</h3>
            <p v-if="message" class="confirm-modal-message">{{ message }}</p>

            <div class="confirm-modal-actions">
              <button type="button" class="btn cancel" @click="handleCancel">
                {{ cancelText }}
              </button>
              <button type="button" class="btn confirm" :class="{ danger }" @click="handleConfirm">
                {{ confirmText }}
              </button>
            </div>
          </div>
        </transition>
      </div>
    </transition>
  </Teleport>
</template>

<script>
import { toRef } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

export default {
  name: 'UiConfirmModal',
  props: {
    modelValue: {
      type: Boolean,
      default: false,
    },
    title: {
      type: String,
      default: 'تایید عملیات',
    },
    message: {
      type: String,
      default: '',
    },
    confirmText: {
      type: String,
      default: 'تایید',
    },
    cancelText: {
      type: String,
      default: 'انصراف',
    },
    danger: {
      type: Boolean,
      default: false,
    },
  },
  emits: ['update:modelValue', 'confirm', 'cancel'],
  setup(props) {
    const openRef = toRef(props, 'modelValue');
    useScrollLock(openRef);
    const { theme } = useAppTheme(openRef);
    return { theme };
  },
  methods: {
    close() {
      this.$emit('update:modelValue', false);
    },
    handleCancel() {
      this.$emit('cancel');
      this.close();
    },
    handleConfirm() {
      this.$emit('confirm');
      this.close();
    },
  },
};
</script>

<style scoped>
.confirm-modal-overlay {
  z-index: 1300;
  --cm-bg: #ffffff;
  --cm-border: #e8eef5;
  --cm-text: #0f172a;
  --cm-muted: #64748b;
  --cm-soft: #f8fafc;
  --cm-soft-hover: #f1f5f9;
  --cm-btn-border: #e2e8f0;
  --cm-shadow: 0 24px 64px rgba(2, 6, 23, 0.28);
  --panel-bg: #ffffff;
  --panel-border: #e2e8f0;
  --text-main: #0f172a;
  --text-muted: #64748b;
  --btn-soft-bg: #f8fafc;
  --btn-border: #e2e8f0;
  color-scheme: light;
}

.confirm-modal-overlay[data-theme='dark'] {
  --cm-bg: #141414;
  --cm-border: #2d2d2d;
  --cm-text: #efefef;
  --cm-muted: #b3b3b3;
  --cm-soft: #212121;
  --cm-soft-hover: #2a2a2a;
  --cm-btn-border: #404040;
  --cm-shadow: 0 24px 64px rgba(0, 0, 0, 0.45);
  --panel-bg: #141414;
  --panel-border: #2d2d2d;
  --text-main: #efefef;
  --text-muted: #b3b3b3;
  --btn-soft-bg: #212121;
  --btn-border: #404040;
  color-scheme: dark;
}

.confirm-modal {
  width: min(100%, 400px);
  max-height: min(90dvh, 640px);
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  background: var(--cm-bg);
  border: 1px solid var(--cm-border);
  border-radius: 14px;
  box-shadow: var(--cm-shadow);
  padding: 1.25rem 1.2rem 1.15rem;
  text-align: right;
  color: var(--cm-text);
}

.confirm-modal-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: inline-grid;
  place-items: center;
  background: rgba(239, 68, 68, 0.12);
  color: #dc2626;
  font-size: 1.35rem;
  margin-bottom: 0.75rem;
}

.confirm-modal-icon.info {
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-500, #e32652);
}

.confirm-modal-title {
  margin: 0;
  color: var(--cm-text);
  font-size: 1.05rem;
  font-weight: 800;
}

.confirm-modal-message {
  margin: 0.5rem 0 0;
  color: var(--cm-muted);
  line-height: 1.75;
  font-size: 0.88rem;
}

.confirm-modal-actions {
  margin-top: 1.15rem;
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
}

.btn {
  border: 1px solid var(--cm-btn-border);
  border-radius: 10px;
  padding: 0.55rem 1rem;
  font: inherit;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.12s ease, border-color 0.12s ease;
}

.btn.cancel {
  background: var(--cm-soft);
  color: var(--cm-text);
}

.btn.cancel:hover {
  background: var(--cm-soft-hover);
}

.btn.confirm {
  border-color: transparent;
  background: linear-gradient(135deg, var(--brand-600, #e83d64), var(--brand-500, #e32652));
  color: #fff;
  box-shadow: 0 6px 16px rgba(227, 38, 82, 0.25);
}

.btn.confirm.danger {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  box-shadow: 0 6px 16px rgba(220, 38, 38, 0.22);
}

.fade-enter-active {
  transition: opacity 0.28s ease;
}

.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.pop-enter-active {
  transition:
    transform 0.34s cubic-bezier(0.22, 1, 0.36, 1),
    opacity 0.28s ease;
}

.pop-leave-active {
  transition:
    transform 0.2s cubic-bezier(0.4, 0, 1, 1),
    opacity 0.18s ease;
}

.pop-enter-from,
.pop-leave-to {
  opacity: 0;
  transform: translateY(14px) scale(0.96);
}

@media (prefers-reduced-motion: reduce) {
  .fade-enter-active,
  .fade-leave-active,
  .pop-enter-active,
  .pop-leave-active {
    transition: none !important;
  }
}
</style>
