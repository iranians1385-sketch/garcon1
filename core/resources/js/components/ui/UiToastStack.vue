<template>
  <div class="settings-toast-stack" aria-live="polite" aria-atomic="true">
    <transition-group name="toast-list">
      <div
        v-for="toast in toasts"
        :key="toast.id"
        class="settings-toast"
        :class="`settings-toast--${toast.type}`"
      >
        <div class="settings-toast__head">
          <div class="settings-toast__content">
            <i :class="toastIcon(toast.type)" aria-hidden="true"></i>
            <span>{{ toast.message }}</span>
          </div>
          <button type="button" class="settings-toast__close" @click="$emit('close', toast.id)" aria-label="بستن">
            <i class="bx bx-x"></i>
          </button>
        </div>
        <div class="settings-toast__bar">
          <span :style="{ animationDuration: `${toast.duration}ms` }"></span>
        </div>
      </div>
    </transition-group>
  </div>
</template>

<script>
const TOAST_ICONS = {
  success: 'bx bx-check-circle',
  error: 'bx bx-error-circle',
  warning: 'bx bx-error',
  info: 'bx bx-info-circle',
};

export default {
  name: 'UiToastStack',
  props: {
    toasts: {
      type: Array,
      default: () => [],
    },
  },
  emits: ['close'],
  methods: {
    toastIcon(type) {
      return TOAST_ICONS[type] || TOAST_ICONS.info;
    },
  },
};
</script>

<style scoped>
.settings-toast-stack {
  position: fixed;
  top: 1rem;
  right: 1rem;
  z-index: 1000;
  display: grid;
  gap: .6rem;
  width: min(92vw, 360px);
}
.settings-toast {
  overflow: hidden;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, .28);
  backdrop-filter: blur(14px) saturate(130%);
  -webkit-backdrop-filter: blur(14px) saturate(130%);
  background: color-mix(in srgb, var(--panel-bg, #fff) 70%, transparent);
  box-shadow: 0 14px 34px rgba(15, 23, 42, .18);
}
.settings-toast__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: .5rem;
  padding: .75rem .85rem .65rem;
}
.settings-toast__content {
  display: inline-flex;
  align-items: center;
  gap: .45rem;
  font-size: .9rem;
  line-height: 1.45;
}
.settings-toast__close {
  border: 0;
  background: transparent;
  color: currentColor;
  opacity: .7;
  cursor: pointer;
  padding: .1rem;
  display: inline-flex;
}
.settings-toast__close:hover { opacity: 1; }
.settings-toast__bar {
  height: 3px;
  background: rgba(15, 23, 42, .08);
}
.settings-toast__bar span {
  display: block;
  height: 100%;
  width: 100%;
  transform-origin: right;
  animation-name: toast-progress;
  animation-timing-function: linear;
  animation-fill-mode: forwards;
}
.settings-toast--success .settings-toast__bar span { background: #22c55e; }
.settings-toast--error .settings-toast__bar span { background: #ef4444; }
.settings-toast--warning .settings-toast__bar span { background: #f59e0b; }
.settings-toast--info .settings-toast__bar span { background: #38bdf8; }
.settings-toast--success {
  border-color: rgba(34, 197, 94, .25);
  color: #166534;
}
.settings-toast--error {
  border-color: rgba(239, 68, 68, .25);
  color: #991b1b;
}
.settings-toast--warning {
  border-color: rgba(245, 158, 11, .28);
  color: #92400e;
}
.settings-toast--info {
  border-color: rgba(56, 189, 248, .28);
  color: #075985;
}

.toast-list-enter-active, .toast-list-leave-active {
  transition: all .22s ease;
}
.toast-list-enter-from, .toast-list-leave-to {
  opacity: 0;
  transform: translateY(-8px) scale(.98);
}
@keyframes toast-progress {
  from { transform: scaleX(1); }
  to { transform: scaleX(0); }
}
</style>

<!--
  Theme overrides must stay unscoped.
  Vue scoped + `:global(parent) .child` was compiling to `parent { ... }`
  and dropping `.child`, so dark/Garcon tokens never reached the toast.
-->
<style>
html[data-theme='dark'] .settings-toast,
.app-shell[data-theme='dark'] .settings-toast,
.garcon-root[data-theme='dark'] .settings-toast {
  border-color: rgba(148, 163, 184, .28);
  background: color-mix(in srgb, var(--panel-bg, var(--g-card, #18181b)) 78%, transparent);
  box-shadow: 0 16px 40px rgba(0, 0, 0, .45);
  color: rgba(255, 255, 255, .88);
}
html[data-theme='dark'] .settings-toast__bar,
.app-shell[data-theme='dark'] .settings-toast__bar,
.garcon-root[data-theme='dark'] .settings-toast__bar {
  background: rgba(148, 163, 184, .2);
}
html[data-theme='dark'] .settings-toast--success,
.app-shell[data-theme='dark'] .settings-toast--success,
.garcon-root[data-theme='dark'] .settings-toast--success {
  border-color: rgba(34, 197, 94, .35);
  color: #86efac;
}
html[data-theme='dark'] .settings-toast--error,
.app-shell[data-theme='dark'] .settings-toast--error,
.garcon-root[data-theme='dark'] .settings-toast--error {
  border-color: rgba(248, 113, 113, .35);
  color: #fca5a5;
}
html[data-theme='dark'] .settings-toast--warning,
.app-shell[data-theme='dark'] .settings-toast--warning,
.garcon-root[data-theme='dark'] .settings-toast--warning {
  border-color: rgba(251, 191, 36, .35);
  color: #fbbf24;
}
html[data-theme='dark'] .settings-toast--info,
.app-shell[data-theme='dark'] .settings-toast--info,
.garcon-root[data-theme='dark'] .settings-toast--info {
  border-color: rgba(56, 189, 248, .35);
  color: #7dd3fc;
}

html[data-garcon='1'] .settings-toast-stack,
.garcon-root .settings-toast-stack {
  top: 0.85rem;
  left: 50%;
  right: auto;
  transform: translateX(-50%);
  z-index: 1500;
  width: min(92vw, 420px);
}
html[data-garcon='1'] .settings-toast,
.garcon-root .settings-toast {
  border-radius: var(--g-radius-sm, 10px);
  background: linear-gradient(135deg, #1a1216, var(--g-card, #18181b));
  border-color: var(--g-border, #2e2e36);
  box-shadow: 0 18px 40px rgba(0, 0, 0, .5);
  color: var(--g-text, #fff);
  font-family: var(--g-font, inherit);
  backdrop-filter: none;
  -webkit-backdrop-filter: none;
}
html[data-garcon='1'] .settings-toast__content,
.garcon-root .settings-toast__content {
  font-size: 0.88rem;
  color: inherit;
}
html[data-garcon='1'] .settings-toast__close,
.garcon-root .settings-toast__close {
  color: rgba(255, 255, 255, .45);
  opacity: 1;
}
html[data-garcon='1'] .settings-toast__close:hover,
.garcon-root .settings-toast__close:hover {
  color: rgba(255, 255, 255, .85);
}
html[data-garcon='1'] .settings-toast__bar,
.garcon-root .settings-toast__bar {
  background: rgba(255, 255, 255, .08);
}
html[data-garcon='1'] .settings-toast--success,
.garcon-root .settings-toast--success {
  border-color: rgba(34, 197, 94, .4);
  color: var(--g-green, #22c55e);
  background: linear-gradient(135deg, rgba(34, 197, 94, .14), var(--g-card, #18181b));
}
html[data-garcon='1'] .settings-toast--error,
.garcon-root .settings-toast--error {
  border-color: rgba(248, 113, 113, .4);
  color: var(--g-red, #f87171);
  background: linear-gradient(135deg, rgba(248, 113, 113, .14), var(--g-card, #18181b));
}
html[data-garcon='1'] .settings-toast--warning,
.garcon-root .settings-toast--warning {
  border-color: rgba(251, 191, 36, .4);
  color: var(--g-amber, #fbbf24);
  background: linear-gradient(135deg, rgba(251, 191, 36, .14), var(--g-card, #18181b));
}
html[data-garcon='1'] .settings-toast--info,
.garcon-root .settings-toast--info {
  border-color: rgba(227, 38, 82, .4);
  color: #fda4af;
  background: linear-gradient(135deg, rgba(227, 38, 82, .16), var(--g-card, #18181b));
}
html[data-garcon='1'] .settings-toast--info .settings-toast__bar span,
.garcon-root .settings-toast--info .settings-toast__bar span {
  background: var(--g-accent, #e32652);
}
html[data-garcon='1'] .toast-list-enter-from,
html[data-garcon='1'] .toast-list-leave-to,
.garcon-root .toast-list-enter-from,
.garcon-root .toast-list-leave-to {
  transform: translateY(-10px) scale(.98);
}
</style>
