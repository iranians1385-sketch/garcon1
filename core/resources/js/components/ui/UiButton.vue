<template>
  <button class="ui-button" :class="{ ghost }" v-bind="$attrs">
    <slot />
  </button>
</template>

<script>
export default {
  name: 'UiButton',
  props: {
    ghost: {
      type: Boolean,
      default: false,
    },
  },
};
</script>

<style scoped>
.modal-actions .ui-button {
  width: 100%;
}

.ui-button {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.15rem;
  border: 1px solid transparent;
  border-radius: 10px;
  color: #fff;
  padding: 0.65rem 0.9rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.2s ease, filter 0.2s ease;
  background: linear-gradient(135deg, var(--brand-500, #e32652) 0%, var(--brand-700, #ef5a7c) 100%);
  box-shadow: none;
}

.ui-button:hover {
  transform: translateY(-1px);
  filter: saturate(1.05);
  box-shadow: none;
}

.ui-button:disabled {
  opacity: 0.65;
  cursor: wait;
  transform: none;
  box-shadow: none;
}

.ui-button.ghost {
  background: var(--btn-soft-bg, #00000008);
  border: 1px solid var(--btn-border, rgba(0, 0, 0, 0.08));
  color: var(--text-main, #1D1D1D);
  font-weight: 600;
  align-items: center;
  box-shadow: none;
  backdrop-filter: var(--glass-filter, blur(14px) saturate(1.2));
  -webkit-backdrop-filter: var(--glass-filter, blur(14px) saturate(1.2));
}

.app-shell[data-theme='dark'] .ui-button.ghost,
:global(html[data-theme='dark']) .ui-button.ghost {
  background: var(--btn-soft-bg, #ffffff08);
  border-color: var(--panel-border, rgba(255, 255, 255, 0.12));
  color: var(--text-main, #EFEFEF);
}
</style>
