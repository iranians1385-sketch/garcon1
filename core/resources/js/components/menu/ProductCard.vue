<template>
  <article
    class="mm-product-card mm-product-card--coffee"
    :class="{ 'mm-product-card--no-media': !hasImage }"
    role="button"
    tabindex="0"
    @click="$emit('select', menu)"
    @keydown.enter.prevent="$emit('select', menu)"
    @keydown.space.prevent="$emit('select', menu)"
  >
    <div v-if="hasImage" class="mm-product-card__media">
      <MenuImage
        :src="menu.image"
        :alt="menu.name || ''"
        variant="card"
        img-class="mm-product-card__img"
        @error="imageBroken = true"
      />
    </div>

    <div class="mm-product-card__body">
      <h3 class="mm-product-card__name">{{ menu.name }}</h3>
      <p v-if="subtitle" class="mm-product-card__desc">{{ subtitle }}</p>

      <div class="mm-product-card__foot">
        <span v-if="shouldShowPrice" class="mm-product-card__price pelak">{{ formatPrice(menu.price) }}</span>
        <span v-else class="mm-product-card__price mm-product-card__price--spacer" aria-hidden="true" />
        <button
          v-if="allowOrder"
          type="button"
          class="mm-product-card__add"
          :class="{ 'is-pulsing': justAdded }"
          :aria-label="addLabel"
          @click.stop="onAdd"
        >
          <Plus size="18" aria-hidden="true" />
        </button>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Plus } from '@lucide/vue';
import MenuImage from './MenuImage.vue';
import { menuHasCardVariants } from '../../composables/useMenuVariants';

const props = defineProps({
  menu: { type: Object, required: true },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
  index: { type: Number, default: 0 },
  totalMenus: { type: Object, default: () => ({}) },
  hidePriceIfVariants: { type: Boolean, default: false },
});

const emit = defineEmits(['select', 'add']);

const justAdded = ref(false);
const imageBroken = ref(false);

watch(
  () => props.menu?.image,
  () => {
    imageBroken.value = false;
  },
);

const hasImage = computed(() => Boolean(props.menu?.image) && !imageBroken.value);

const shouldShowPrice = computed(() => (
  !props.hidePriceIfVariants || !menuHasCardVariants(props.menu?.id, props.totalMenus)
));

const subtitle = computed(() => {
  const desc = String(props.menu?.description || '').trim();
  if (desc) return desc;
  if (props.menu?.suggestion_title) return String(props.menu.suggestion_title);
  return '';
});

const addLabel = window.LANG_ADD || 'افزودن';

const onAdd = () => {
  emit('add', props.menu);
  justAdded.value = true;
  window.setTimeout(() => {
    justAdded.value = false;
  }, 420);
};
</script>
