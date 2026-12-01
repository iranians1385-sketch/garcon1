<template>
  <div class="mm-accordion" :class="{ 'is-open': open, 'has-image': !!subcategory.image }">
    <button
      type="button"
      class="mm-accordion__head"
      :aria-expanded="open"
      @click="open = !open"
    >
      <div v-if="subcategory.image" class="mm-accordion__media" aria-hidden="true">
        <img
          class="mm-accordion__media-img"
          :src="subcategory.image"
          alt=""
          loading="lazy"
          decoding="async"
        >
        <div class="mm-accordion__media-filter" />
      </div>
      <span class="mm-accordion__title">{{ subcategory.name }}</span>
      <span class="mm-accordion__meta">{{ subcategory.menus?.length || 0 }}</span>
      <ChevronDown size="18" class="mm-accordion__chevron" aria-hidden="true" />
    </button>

    <div v-show="open" class="mm-accordion__body">
      <ProductRow
        v-for="menu in subcategory.menus"
        :key="menu.id"
        :menu="menu"
        :allow-order="allowOrder"
        :format-price="formatPrice"
        @select="$emit('select', menu)"
        @add="$emit('add', menu)"
      />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { ChevronDown } from '@lucide/vue';
import ProductRow from './ProductRow.vue';

const props = defineProps({
  subcategory: { type: Object, required: true },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
  defaultOpen: { type: Boolean, default: false },
});

defineEmits(['select', 'add']);

const open = ref(props.defaultOpen);
</script>
