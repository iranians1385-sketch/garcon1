<script setup>
import ProductRow from './ProductRow.vue';

defineProps({
  menu: { type: Object, required: true },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
});

defineEmits(['add', 'select']);
</script>

<template>
  <ProductRow
    :menu="menu"
    :allow-order="allowOrder"
    :format-price="formatPrice"
    @add="$emit('add', $event)"
    @select="$emit('select', $event)"
  />
</template>
