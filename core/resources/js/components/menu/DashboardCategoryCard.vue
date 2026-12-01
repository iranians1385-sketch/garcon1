<template>
  <button type="button" class="mm-dash-card" @click="$emit('select', category)">
    <div class="mm-dash-card__media">
      <img
        v-if="category.image"
        class="mm-dash-card__img"
        :src="category.image"
        :alt="category.name"
        loading="lazy"
        decoding="async"
      >
      <div v-else class="mm-dash-card__placeholder">{{ initial }}</div>
      <div class="mm-dash-card__filter" aria-hidden="true" />
    </div>
    <div class="mm-dash-card__foot">
      <span class="mm-dash-card__name">{{ category.name }}</span>
      <ChevronLeft size="18" class="mm-dash-card__arrow" aria-hidden="true" />
    </div>
  </button>
</template>

<script setup>
import { computed } from 'vue';
import { ChevronLeft } from '@lucide/vue';

const props = defineProps({
  category: { type: Object, required: true },
});

defineEmits(['select']);

const initial = computed(() => (props.category.name || '').trim().slice(0, 1));
</script>
