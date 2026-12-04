<template>
  <div class="inventory-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="inventory-hero">
      <div>
        <h1>{{ title }}</h1>
        <p v-if="subtitle" class="subtitle">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="inventory-hero-actions">
        <slot name="actions" />
      </div>
    </section>

    <InventoryNav
      v-if="showNav && restaurantId"
      :restaurant-id="restaurantId"
      :labels="labels"
      :permissions="permissions"
    />

    <UiCard v-if="showRestaurantFilter" class="inventory-filter-card">
      <div class="inventory-filter-block">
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
import InventoryNav from './InventoryNav.vue';
import UiCard from '../ui/UiCard.vue';
import UiSelect from '../ui/UiSelect.vue';
import UiToastStack from '../ui/UiToastStack.vue';
import './inventory-shared.css';

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  restaurants: { type: Array, default: () => [] },
  restaurantId: { type: [Number, String, null], default: null },
  labels: { type: Object, default: () => ({}) },
  permissions: { type: Object, default: () => ({}) },
  filterRoute: { type: String, default: 'inventory.index' },
  showNav: { type: Boolean, default: true },
  showRestaurantFilter: { type: Boolean, default: true },
});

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
  if (!selectedRestaurantId.value) return;

  const filterUrl = assistMode.value
    ? routeFn(`people.assist.${props.filterRoute}`, { restaurant: selectedRestaurantId.value })
    : routeFn(props.filterRoute, { restaurant: selectedRestaurantId.value });

  Inertia.get(
    filterUrl,
    {},
    { preserveState: false, preserveScroll: true },
  );
};

defineExpose({ showToast, selectedRestaurantId });
</script>
