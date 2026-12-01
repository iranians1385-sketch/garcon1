<template>
  <article class="mm-product-row">
    <button
      type="button"
      class="mm-product-row__main"
      @click="$emit('select', menu)"
    >
      <div v-if="hasImage" class="mm-product-row__media">
        <MenuImage
          :src="menu.image"
          :alt="menu.name || ''"
          variant="row"
          @error="imageBroken = true"
        />
      </div>
      <div class="mm-product-row__info">
        <div class="mm-product-row__title">
          <h3 class="mm-product-row__name">{{ menu.name }}</h3>
          <span v-if="menu.suggested" class="mm-product-row__badge">
            {{ menu.suggestion_title || 'پیشنهادی' }}
          </span>
        </div>
        <span class="mm-product-row__price pelak">{{ formatPrice(menu.price) }}</span>
      </div>
    </button>

    <button
      v-if="allowOrder"
      type="button"
      class="mm-product-row__add"
      :aria-label="addLabel"
      @click.stop="$emit('add', menu)"
    >
      <Plus size="18" aria-hidden="true" />
    </button>
  </article>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Plus } from '@lucide/vue';
import MenuImage from './MenuImage.vue';

const props = defineProps({
  menu: { type: Object, required: true },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
});

defineEmits(['select', 'add']);

const hasImage = computed(() => Boolean(props.menu.image));
const addLabel = window.LANG_ADD || 'افزودن';
</script>
