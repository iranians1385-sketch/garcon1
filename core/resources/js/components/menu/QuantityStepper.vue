<template>
  <div
    class="mm-qty mm-qty--stepper"
    :class="{ 'is-min': modelValue <= min, 'is-animating': animating }"
    role="group"
    :aria-label="ariaLabel"
  >
    <button
      type="button"
      class="mm-qty__btn"
      :disabled="modelValue <= min || disabled"
      :aria-label="decreaseLabel"
      @click="decrease"
    >
      <Minus size="18" aria-hidden="true" />
    </button>
    <span class="mm-qty__value" :key="modelValue">{{ modelValue }}</span>
    <button
      type="button"
      class="mm-qty__btn mm-qty__btn--plus"
      :disabled="disabled || (max !== null && modelValue >= max)"
      :aria-label="increaseLabel"
      @click="increase"
    >
      <Plus size="18" aria-hidden="true" />
    </button>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { Minus, Plus } from '@lucide/vue';

const props = defineProps({
  modelValue: { type: Number, default: 1 },
  min: { type: Number, default: 1 },
  max: { type: Number, default: null },
  disabled: { type: Boolean, default: false },
  ariaLabel: { type: String, default: 'تعداد' },
  decreaseLabel: { type: String, default: 'کاهش' },
  increaseLabel: { type: String, default: 'افزایش' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const animating = ref(false);

const pulse = () => {
  animating.value = true;
  window.setTimeout(() => {
    animating.value = false;
  }, 180);
};

const decrease = () => {
  if (props.modelValue <= props.min) return;
  const next = props.modelValue - 1;
  emit('update:modelValue', next);
  emit('change', next);
  pulse();
};

const increase = () => {
  if (props.max !== null && props.modelValue >= props.max) return;
  const next = props.modelValue + 1;
  emit('update:modelValue', next);
  emit('change', next);
  pulse();
};
</script>
