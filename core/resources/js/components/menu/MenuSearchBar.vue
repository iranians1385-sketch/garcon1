<template>
  <div class="mm-search">
    <Search size="18" class="mm-search__icon" aria-hidden="true" />
    <input
      :value="modelValue"
      type="search"
      class="mm-search__input"
      :placeholder="placeholder"
      autocomplete="off"
      enterkeyhint="search"
      @input="$emit('update:modelValue', $event.target.value)"
    >
    <button
      v-if="modelValue"
      type="button"
      class="mm-search__clear"
      aria-label="پاک کردن"
      @click="$emit('update:modelValue', '')"
    >
      <X size="16" aria-hidden="true" />
    </button>
  </div>
</template>

<script setup>
import { Search, X } from '@lucide/vue';

defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'جستجو در منو…' },
});

defineEmits(['update:modelValue']);
</script>
