<template>
  <div class="loyalty-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="loyalty-hero">
      <div>
        <h1>{{ title }}</h1>
        <p v-if="subtitle" class="subtitle">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="loyalty-hero-actions">
        <slot name="actions" />
      </div>
    </section>

    <LoyaltyNav
      v-if="showNav"
      :restaurant-id="restaurantId"
      :labels="labels"
    />

    <UiCard v-if="showRestaurantFilter" class="loyalty-filter-card">
      <div class="loyalty-filter-block">
        <label>{{ labels.restaurant || 'مجموعه' }}</label>
        <UiSelect :model-value="selectedRestaurantId" @update:modelValue="onRestaurantChange">
          <option v-for="r in restaurants" :key="r.id" :value="String(r.id)">{{ r.title }}</option>
        </UiSelect>
      </div>
    </UiCard>

    <slot />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { useToast } from '../../composables/useToast';
import { useFlashToast } from '../../composables/useFlashToast';
import LoyaltyNav from './LoyaltyNav.vue';
import UiCard from '../ui/UiCard.vue';
import UiSelect from '../ui/UiSelect.vue';
import UiToastStack from '../ui/UiToastStack.vue';
import './loyalty-shared.css';

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  restaurants: { type: Array, default: () => [] },
  restaurantId: { type: [Number, String, null], default: null },
  labels: { type: Object, default: () => ({}) },
  filterRoute: { type: String, default: '' },
  showNav: { type: Boolean, default: true },
  showRestaurantFilter: { type: Boolean, default: true },
  filterExtra: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['restaurant-change']);

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const assistMode = computed(() => page.props.value?.assistMode === true);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const selectedRestaurantId = ref(props.restaurantId ? String(props.restaurantId) : '');

watch(
  () => props.restaurantId,
  (value) => {
    selectedRestaurantId.value = value ? String(value) : '';
  },
);

const showRestaurantFilter = computed(
  () => props.showRestaurantFilter && (props.restaurants?.length || 0) > 1,
);

const onRestaurantChange = (value) => {
  selectedRestaurantId.value = String(value || '');
  emit('restaurant-change', selectedRestaurantId.value);

  if (!props.filterRoute) return;

  const filterUrl = assistMode.value
    ? routeFn('people.assist.loyalty.dashboard', { restaurant: props.restaurantId })
    : routeFn(props.filterRoute);

  Inertia.get(
    filterUrl,
    {
      restaurant_id: selectedRestaurantId.value,
      ...props.filterExtra,
    },
    { preserveState: true, preserveScroll: true, replace: true },
  );
};

defineExpose({ showToast, selectedRestaurantId });
</script>
