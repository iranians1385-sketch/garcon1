<script setup>
import ProductDetailModal from './ProductDetailModal.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  menu: { type: Object, default: null },
  totalMenus: { type: Object, default: () => ({}) },
  formatPrice: { type: Function, required: true },
});

const emit = defineEmits(['close', 'add']);
</script>

<template>
  <ProductDetailModal
    :open="open"
    :menu="menu"
    :total-menus="totalMenus"
    :format-price="formatPrice"
    @close="emit('close')"
    @add="emit('add', $event)"
  />
</template>
