<template>
  <div class="mm-screen mm-screen--dashboard">
    <header class="mm-screen-head">
      <h2 class="mm-screen__title">{{ labels.dashboard || 'دسته‌بندی' }}</h2>
      <p class="mm-screen-head__hint">دسته مورد نظر را انتخاب کنید</p>
    </header>

    <MenuSearchBar
      :model-value="searchQuery"
      placeholder="جستجو در دسته‌ها و آیتم‌ها…"
      @update:model-value="$emit('update:searchQuery', $event)"
    />

    <div v-if="searchActive && matchedItems.length" class="mm-search-results">
      <p class="mm-search-results__label">نتایج آیتم</p>
      <ProductRow
        v-for="{ menu, categoryName, subcategoryName } in matchedItems"
        :key="`search-${menu.id}-${categoryName}`"
        :menu="menu"
        :allow-order="allowOrder"
        :format-price="formatPrice"
        @select="$emit('select-item', menu)"
        @add="$emit('add', menu)"
      />
    </div>

    <div class="mm-dash-list">
      <DashboardCategoryCard
        v-for="category in visibleCategories"
        :key="category.id"
        :category="category"
        @select="$emit('select', category)"
      />
    </div>

    <EmptyState
      v-if="!visibleCategories.length && !matchedItems.length"
      variant="search"
      title="نتیجه‌ای یافت نشد"
      description="عبارت دیگری جستجو کنید."
    />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import MenuSearchBar from './MenuSearchBar.vue';
import DashboardCategoryCard from './DashboardCategoryCard.vue';
import ProductRow from './ProductRow.vue';
import EmptyState from './EmptyState.vue';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  labels: { type: Object, default: () => ({}) },
  searchQuery: { type: String, default: '' },
  searchActive: { type: Boolean, default: false },
  matchedCategories: { type: Array, default: () => [] },
  matchedItems: { type: Array, default: () => [] },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
});

defineEmits(['select', 'select-item', 'add', 'update:searchQuery']);

const visibleCategories = computed(() =>
  props.searchActive ? props.matchedCategories : props.categories,
);
</script>
