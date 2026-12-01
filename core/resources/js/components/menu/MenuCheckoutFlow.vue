<script setup>
import CartDrawer from './CartDrawer.vue';

defineProps({
  open: { type: Boolean, default: false },
  items: { type: Array, default: () => [] },
  subtotal: { type: Number, default: 0 },
  formatPrice: { type: Function, required: true },
  allowOrder: { type: Boolean, default: true },
  allowOnTable: { type: Boolean, default: false },
  allowTakeaway: { type: Boolean, default: false },
  allowOnlinePayment: { type: Boolean, default: false },
});

defineEmits(['close', 'update-qty', 'remove', 'success']);
</script>

<template>
  <CartDrawer
    v-bind="$props"
    @close="$emit('close')"
    @update-qty="$emit('update-qty', $event)"
    @remove="$emit('remove', $event)"
    @success="$emit('success', $event)"
  />
</template>
