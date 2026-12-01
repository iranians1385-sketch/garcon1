<template>
  <CartBar
    :count="count"
    :total="total"
    :format-price="formatPrice"
    :item-label="itemLabel"
    :view-label="viewLabel"
    @open="$emit('open')"
  />
</template>

<script setup>
import CartBar from './CartBar.vue';

defineProps({
  count: { type: Number, default: 0 },
  total: { type: Number, default: 0 },
  formatPrice: { type: Function, required: true },
  itemLabel: { type: String, default: 'قلم' },
  viewLabel: { type: String, default: 'مشاهده سفارش' },
});

defineEmits(['open']);
</script>
