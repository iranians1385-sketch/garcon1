<template>
  <div class="mm-product-grid" :class="{ 'mm-product-grid--catalog': catalogMode }">
    <template v-for="section in sections" :key="section.id">
      <section
        v-if="section.menus.length"
        class="mm-product-grid__section"
        :data-category-id="section.categoryId"
        :id="section.anchorId"
      >
        <header
          v-if="section.title && showSectionTitles"
          class="mm-product-grid__head mm-stagger-item"
          style="--i: 0"
        >
          <h3 class="mm-product-grid__title">{{ section.title }}</h3>
          <span class="mm-product-grid__count">{{ section.menus.length }} آیتم</span>
        </header>

        <div class="mm-product-grid__items">
          <ProductCard
            v-for="(menu, idx) in section.menus"
            :key="menu.id"
            :menu="menu"
            :index="idx + 1"
            :allow-order="allowOrder"
            :format-price="formatPrice"
            :total-menus="totalMenus"
            :hide-price-if-variants="hidePriceIfVariants"
            @select="$emit('select', $event)"
            @add="$emit('add', $event)"
          />
        </div>
      </section>
    </template>

    <EmptyState
      v-if="!sections.length || !hasAnyMenus"
      variant="menu"
      title="هنوز آیتمی نیست"
      description="در این دسته هنوز آیتمی ثبت نشده است. دسته دیگری را امتحان کنید."
      :action-label="showBackAction ? 'بازگشت به دسته‌ها' : ''"
      @action="$emit('back')"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import ProductCard from './ProductCard.vue';
import EmptyState from './EmptyState.vue';

const props = defineProps({
  category: { type: Object, default: null },
  categories: { type: Array, default: () => [] },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
  showBackAction: { type: Boolean, default: true },
  catalogMode: { type: Boolean, default: false },
  showSectionTitles: { type: Boolean, default: true },
  totalMenus: { type: Object, default: () => ({}) },
  hidePriceIfVariants: { type: Boolean, default: false },
});

defineEmits(['select', 'add', 'back']);

const collectMenus = (cat) => {
  const menus = [];
  (cat?.subcategories || []).forEach((sub) => {
    (sub.menus || []).forEach((menu) => menus.push(menu));
  });
  (cat?.menus || []).forEach((menu) => menus.push(menu));
  return menus;
};

const sections = computed(() => {
  if (props.catalogMode) {
    return (props.categories || [])
      .map((cat) => {
        const menus = collectMenus(cat);
        return {
          id: `cat-${cat.id}`,
          categoryId: cat.id,
          anchorId: `mm-cat-${cat.id}`,
          title: cat.name,
          menus,
        };
      })
      .filter((section) => section.menus.length);
  }

  const cat = props.category;
  if (!cat) return [];

  const list = [];

  (cat.subcategories || []).forEach((sub) => {
    if (sub.menus?.length) {
      list.push({
        id: `sub-${sub.id}`,
        categoryId: cat.id,
        anchorId: `mm-sub-${sub.id}`,
        title: sub.name,
        menus: sub.menus,
      });
    }
  });

  if (cat.menus?.length) {
    list.push({
      id: `cat-${cat.id}`,
      categoryId: cat.id,
      anchorId: `mm-cat-${cat.id}`,
      title: list.length ? 'پیشنهادهای این دسته' : null,
      menus: cat.menus,
    });
  }

  return list;
});

const hasAnyMenus = computed(() =>
  sections.value.some((section) => section.menus.length > 0),
);
</script>
