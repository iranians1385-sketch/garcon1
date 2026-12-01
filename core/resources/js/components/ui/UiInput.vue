<template>
  <input
    class="ui-input"
    :class="{ invalid, disabled }"
    v-bind="$attrs"
    :disabled="disabled"
    :value="modelValue"
    :autocomplete="resolvedAutocomplete"
    :readonly="blockAutofill || undefined"
    @focus="onFocus"
    @input="$emit('update:modelValue', $event.target.value)"
    @change="$emit('change', $event)"
  />
</template>

<script>
import { computed, ref } from 'vue';

export default {
  name: 'UiInput',
  inheritAttrs: false,
  emits: ['update:modelValue', 'change'],
  props: {
    modelValue: {
      type: [String, Number],
      default: '',
    },
    invalid: {
      type: Boolean,
      default: false,
    },
    disabled: {
      type: Boolean,
      default: false,
    },
    noAutofill: {
      type: Boolean,
      default: false,
    },
  },
  setup(props, { attrs }) {
    const blockAutofill = ref(props.noAutofill);

    const resolvedAutocomplete = computed(() => {
      if (props.noAutofill) return 'off';
      return attrs.autocomplete ?? undefined;
    });

    const onFocus = () => {
      if (blockAutofill.value) {
        blockAutofill.value = false;
      }
    };

    return {
      blockAutofill,
      resolvedAutocomplete,
      onFocus,
    };
  },
};
</script>

<style scoped>
.ui-input {
  border: 1px solid var(--panel-border, #cbd5e1);
  border-radius: 10px;
  background: transparent;
  color: var(--text-main, #0f172a);
  padding: 0.6rem 0.75rem;
  font: inherit;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.ui-input:-webkit-autofill,
.ui-input:-webkit-autofill:hover,
.ui-input:-webkit-autofill:focus,
.ui-input:-webkit-autofill:active {
  -webkit-box-shadow: 0 0 0 1000px var(--input-bg, var(--btn-bg, #ffffff)) inset !important;
  box-shadow: 0 0 0 1000px var(--input-bg, var(--btn-bg, #ffffff)) inset !important;
  -webkit-text-fill-color: var(--text-main, #0f172a) !important;
  caret-color: var(--text-main, #0f172a);
  transition: background-color 99999s ease-out 0s;
}

.ui-input.invalid {
  border-color: #ef4444;
}

.ui-input.disabled {
  opacity: 0.75;
  cursor: not-allowed;
}
</style>
