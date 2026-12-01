<template>
  <div class="mm-empty" :class="[`mm-empty--${variant}`]">
    <div class="mm-empty__icon" aria-hidden="true">
      <component :is="iconComponent" size="32" />
    </div>
    <h3 v-if="title" class="mm-empty__title">{{ title }}</h3>
    <p v-if="description" class="mm-empty__desc">{{ description }}</p>
    <button
      v-if="actionLabel"
      type="button"
      class="mm-cta-btn mm-cta-btn--primary mm-empty__action"
      @click="$emit('action')"
    >
      {{ actionLabel }}
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { UtensilsCrossed, ShoppingBag, Search, FolderOpen } from '@lucide/vue';

const props = defineProps({
  variant: { type: String, default: 'menu' },
  title: { type: String, default: '' },
  description: { type: String, default: '' },
  actionLabel: { type: String, default: '' },
});

defineEmits(['action']);

const iconMap = {
  menu: UtensilsCrossed,
  cart: ShoppingBag,
  search: Search,
  category: FolderOpen,
};

const iconComponent = computed(() => iconMap[props.variant] || UtensilsCrossed);
</script>
