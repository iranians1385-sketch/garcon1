<template>
  <label class="ui-toggle">
    <input
      type="checkbox"
      :checked="modelValue"
      @change="$emit('update:modelValue', $event.target.checked)"
      class="ui-toggle-checkbox"
    />
    <span class="ui-toggle-slider"></span>
  </label>
</template>

<script>
export default {
  name: 'UiToggle',
  emits: ['update:modelValue'],
  props: {
    modelValue: {
      type: Boolean,
      default: false,
    },
  },
};
</script>

<style scoped>
.ui-toggle {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  cursor: pointer;
}

.ui-toggle-checkbox {
  display: none;
}

.ui-toggle-slider {
  width: 52px;
  height: 28px;
  background-color: #cbd5e1;
  border-radius: 10px;
  position: relative;
  transition: background-color 0.3s ease;
  flex-shrink: 0;
}

.ui-toggle-slider::after {
  content: '';
  position: absolute;
  width: 24px;
  height: 24px;
  background-color: #fff;
  border-radius: 50%;
  top: 2px;
  left: 2px;
  transition: left 0.3s ease;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.ui-toggle-checkbox:checked + .ui-toggle-slider {
  background-color: #22c55e;
}

.ui-toggle-checkbox:checked + .ui-toggle-slider::after {
  left: 26px;
}

.ui-toggle-label {
  color: var(--text-main, #0f172a);
  font-weight: 600;
  font-size: 0.9rem;
  user-select: none;
}

@media (prefers-reduced-motion: reduce) {
  .ui-toggle-slider,
  .ui-toggle-slider::after {
    transition: none;
  }
}
</style>
