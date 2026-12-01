<template>
  <div class="mm-skeleton-cart" aria-hidden="true">
    <div v-for="n in count" :key="n" class="mm-skeleton-cart__row">
      <div class="mm-skeleton mm-skeleton-cart__title" />
      <div class="mm-skeleton mm-skeleton-cart__meta" />
      <div class="mm-skeleton mm-skeleton-cart__qty" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  count: { type: Number, default: 3 },
});
</script>
