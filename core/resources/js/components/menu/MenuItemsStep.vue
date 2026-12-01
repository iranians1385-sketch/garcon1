<template>
  <div class="mm-screen mm-screen--order">
    <header v-if="showBack" class="mm-order-head">
      <button type="button" class="mm-icon-btn" aria-label="بازگشت" @click="$emit('back')">
        <ArrowRight size="18" aria-hidden="true" />
      </button>
      <h2 class="mm-order-head__title">{{ headerTitle }}</h2>
    </header>

    <MenuSearchBar
      :model-value="searchQuery"
      placeholder="جستجو در منو…"
      @update:model-value="$emit('update:searchQuery', $event)"
    />

    <!-- Global search results -->
    <div v-if="searchActive" class="mm-order-content">
      <section v-if="matchedItems.length" class="mm-order-section">
        <p class="mm-order-section__label">نتایج جستجو</p>
        <ProductRow
          v-for="{ menu } in matchedItems"
          :key="`g-${menu.id}`"
          :menu="menu"
          :allow-order="allowOrder"
          :format-price="formatPrice"
          @select="$emit('select', menu)"
          @add="$emit('add', menu)"
        />
      </section>
      <EmptyState
        v-else
        variant="search"
        title="آیتمی پیدا نشد"
        description="کلمه دیگری امتحان کنید."
      />
    </div>

    <!-- Normal menu -->
    <div v-else class="mm-order-content">
      <SuggestedRail
        v-if="suggestedItems.length"
        :items="suggestedItems"
        :format-price="formatPrice"
        :allow-order="allowOrder"
        @select="$emit('select', $event)"
        @add="$emit('add', $event)"
      />

      <SubcategoryAccordion
        v-for="sub in visibleSubcategories"
        :key="sub.id"
        :subcategory="sub"
        :allow-order="allowOrder"
        :format-price="formatPrice"
        :default-open="false"
        @select="$emit('select', $event)"
        @add="$emit('add', $event)"
      />

      <section v-if="displayCategory?.menus?.length" class="mm-order-section">
        <p v-if="hasSubcategories" class="mm-order-section__label">سایر آیتم‌ها</p>
        <ProductRow
          v-for="menu in displayCategory.menus"
          :key="menu.id"
          :menu="menu"
          :allow-order="allowOrder"
          :format-price="formatPrice"
          @select="$emit('select', menu)"
          @add="$emit('add', menu)"
        />
      </section>

      <EmptyState
        v-if="!hasAnyMenus"
        variant="menu"
        title="آیتمی وجود ندارد"
        description="در این بخش هنوز آیتمی ثبت نشده."
        :action-label="showBack ? 'بازگشت' : ''"
        @action="$emit('back')"
      />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { ArrowRight } from '@lucide/vue';
import MenuSearchBar from './MenuSearchBar.vue';
import SubcategoryAccordion from './SubcategoryAccordion.vue';
import ProductRow from './ProductRow.vue';
import EmptyState from './EmptyState.vue';
import SuggestedRail from './SuggestedRail.vue';
import { getSuggestedMenus } from '../../composables/useMenuSearch';

const props = defineProps({
  category: { type: Object, default: null },
  categories: { type: Array, default: () => [] },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
  searchQuery: { type: String, default: '' },
  searchActive: { type: Boolean, default: false },
  matchedItems: { type: Array, default: () => [] },
  filterCategory: { type: Function, default: null },
  showBack: { type: Boolean, default: true },
  singleCategoryMode: { type: Boolean, default: false },
});

defineEmits(['back', 'add', 'select', 'update:searchQuery']);

const suggestedItems = computed(() => {
  if (props.category) {
    return getSuggestedMenus([props.category]);
  }
  return getSuggestedMenus(props.categories || []);
});

const displayCategory = computed(() => {
  if (!props.category) return null;
  if (props.filterCategory) return props.filterCategory(props.category);
  return props.category;
});

const visibleSubcategories = computed(() =>
  (displayCategory.value?.subcategories || []).filter((sub) => sub.menus?.length),
);

const hasSubcategories = computed(() => visibleSubcategories.value.length > 0);

const hasAnyMenus = computed(() => {
  const cat = displayCategory.value;
  if (!cat) return false;
  const direct = cat.menus?.length || 0;
  const fromSubs = (cat.subcategories || []).reduce(
    (sum, sub) => sum + (sub.menus?.length || 0),
    0,
  );
  return direct + fromSubs > 0;
});

const headerTitle = computed(() => {
  if (props.singleCategoryMode) return 'منو';
  return props.category?.name || 'منو';
});
</script>
