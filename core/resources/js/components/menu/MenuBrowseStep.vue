<template>
  <div class="mm-screen mm-screen--browse" ref="rootRef">
    <header class="mm-browse-greeting mm-stagger-item" style="--i: 0">
      <p class="mm-browse-greeting__line">
        <template v-if="restaurantName">{{ restaurantName }} اینجاست؛</template>
        <template v-else>منو اینجاست؛</template>
      </p>
      <h2 class="mm-browse-greeting__ask">چی میل دارید؟</h2>
    </header>

    <MenuSearchBar
      class="mm-browse-search mm-stagger-item"
      style="--i: 1"
      :model-value="searchQuery"
      :placeholder="searchPlaceholder"
      @update:model-value="$emit('update:searchQuery', $event)"
    />

    <div v-if="searchActive" class="mm-browse-content">
      <section v-if="matchedItems.length" class="mm-browse-section">
        <p class="mm-browse-section__label">نتایج جستجو</p>
        <div class="mm-product-grid__items">
          <ProductCard
            v-for="({ menu }, idx) in matchedItems"
            :key="`search-${menu.id}`"
            :menu="menu"
            :index="idx + 1"
            :allow-order="allowOrder"
            :format-price="formatPrice"
            :total-menus="totalMenus"
            :hide-price-if-variants="hidePriceIfVariants"
            @select="$emit('select', menu)"
            @add="$emit('add', menu)"
          />
        </div>
      </section>
      <EmptyState
        v-else
        variant="search"
        title="آیتمی پیدا نشد"
        description="نام دیگری بنویسید یا از دسته‌ها انتخاب کنید."
      />
    </div>

    <div v-else class="mm-browse-content">
      <SuggestedRail
        v-if="suggestedItems.length"
        class="mm-stagger-item mm-suggested--coffee"
        style="--i: 2"
        :items="suggestedItems"
        :format-price="formatPrice"
        :allow-order="allowOrder"
        :variant="suggestionsVariant"
        :total-menus="totalMenus"
        :hide-price-if-variants="hidePriceIfVariants"
        title="پیشنهادهای ویژه"
        :subtitle="suggestionsVariant === 'editorial' ? '' : 'انتخاب‌های برجسته این منو'"
        @select="$emit('select', $event)"
        @add="$emit('add', $event)"
      />

      <div
        v-if="showTabs"
        ref="catsSentinelRef"
        class="mm-browse-cats-sentinel"
        aria-hidden="true"
      />
      <div
        v-if="showTabs"
        class="mm-browse-cats-sticky mm-stagger-item"
        :class="{ 'is-stuck': catsStuck }"
        style="--i: 3"
      >
        <p class="mm-browse-cats-sticky__label">دسته‌بندی‌ها</p>
        <CategoryTabs
          :categories="visibleCategories"
          :active-id="activeCategoryId"
          @select="onSelectCategory"
        />
      </div>

      <ProductGrid
        class="mm-stagger-item"
        style="--i: 4"
        ref="gridRef"
        :categories="visibleCategories"
        :catalog-mode="true"
        :show-section-titles="showTabs"
        :allow-order="allowOrder"
        :format-price="formatPrice"
        :total-menus="totalMenus"
        :hide-price-if-variants="hidePriceIfVariants"
        :show-back-action="false"
        @select="$emit('select', $event)"
        @add="$emit('add', $event)"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import MenuSearchBar from './MenuSearchBar.vue';
import CategoryTabs from './CategoryTabs.vue';
import ProductGrid from './ProductGrid.vue';
import ProductCard from './ProductCard.vue';
import SuggestedRail from './SuggestedRail.vue';
import EmptyState from './EmptyState.vue';
import { getSuggestedMenus } from '../../composables/useMenuSearch';

const props = defineProps({
  restaurantName: { type: String, default: '' },
  categories: { type: Array, default: () => [] },
  activeCategoryId: { type: [Number, String], default: null },
  menuProfile: { type: Object, default: () => ({}) },
  allowOrder: { type: Boolean, default: false },
  formatPrice: { type: Function, required: true },
  searchQuery: { type: String, default: '' },
  searchActive: { type: Boolean, default: false },
  matchedItems: { type: Array, default: () => [] },
  suggestionsVariant: { type: String, default: 'compact' },
  totalMenus: { type: Object, default: () => ({}) },
  hidePriceIfVariants: { type: Boolean, default: false },
});

const emit = defineEmits([
  'select',
  'add',
  'update:searchQuery',
  'update:activeCategoryId',
]);

const rootRef = ref(null);
const gridRef = ref(null);
const catsSentinelRef = ref(null);
const catsStuck = ref(false);
const suppressSpy = ref(false);
let observer = null;
let stuckObserver = null;
let spyTimer = null;

const visibleCategories = computed(() =>
  (props.categories || []).filter((cat) => {
    const direct = cat.menus?.length || 0;
    const fromSubs = (cat.subcategories || []).reduce(
      (sum, sub) => sum + (sub.menus?.length || 0),
      0,
    );
    return direct + fromSubs > 0;
  }),
);

const showTabs = computed(() => visibleCategories.value.length > 1);

const suggestedItems = computed(() => getSuggestedMenus(props.categories));

const searchPlaceholder = computed(() => 'جستجو در منو…');

const SPY_SUPPRESS_MS = 1000;
const SPY_EMIT_MS = 120;

const pageScrollBehavior = () =>
  (typeof window !== 'undefined' && window.matchMedia?.('(max-width: 768px)').matches)
    ? 'auto'
    : 'smooth';

let spyEmitTimer = null;
let pendingSpyId = null;

const scheduleSpyEmit = (nextId) => {
  pendingSpyId = nextId;
  if (spyEmitTimer !== null) return;
  spyEmitTimer = window.setTimeout(() => {
    spyEmitTimer = null;
    const id = pendingSpyId;
    pendingSpyId = null;
    if (id == null || String(id) === String(props.activeCategoryId)) return;
    emit('update:activeCategoryId', id);
  }, SPY_EMIT_MS);
};

const onSelectCategory = (category) => {
  // Deliberate chip click: update active state + scroll catalog to that section.
  // Suppress scroll-spy so IO callbacks during the smooth scroll do not fight us.
  emit('update:activeCategoryId', category.id);
  suppressSpy.value = true;
  nextTick(() => {
    const el = document.getElementById(`mm-cat-${category.id}`);
    if (el) {
      // Intentional page scroll only — scroll-spy path must never do this.
      el.scrollIntoView({ behavior: pageScrollBehavior(), block: 'start' });
    }
    window.clearTimeout(spyTimer);
    spyTimer = window.setTimeout(() => {
      suppressSpy.value = false;
    }, SPY_SUPPRESS_MS);
  });
};

const teardownObserver = () => {
  if (observer) {
    observer.disconnect();
    observer = null;
  }
};

const teardownStuckObserver = () => {
  if (stuckObserver) {
    stuckObserver.disconnect();
    stuckObserver = null;
  }
  catsStuck.value = false;
};

const setupStuckObserver = async () => {
  teardownStuckObserver();
  if (props.searchActive || !showTabs.value) return;
  await nextTick();

  const sentinel = catsSentinelRef.value;
  if (!sentinel || typeof IntersectionObserver === 'undefined') return;

  const stickyEl = sentinel.nextElementSibling;
  const stickyTop = stickyEl ? Number.parseFloat(getComputedStyle(stickyEl).top) || 0 : 0;

  stuckObserver = new IntersectionObserver(
    ([entry]) => {
      if (!entry) return;
      catsStuck.value = !entry.isIntersecting;
    },
    {
      root: null,
      // Sentinel leaves the shrunk viewport exactly when the bar reaches sticky top.
      rootMargin: `-${Math.max(stickyTop, 0) + 1}px 0px 0px 0px`,
      threshold: [0, 1],
    },
  );

  stuckObserver.observe(sentinel);
};

const setupObserver = async () => {
  teardownObserver();
  if (props.searchActive || !showTabs.value) return;
  await nextTick();

  const sections = Array.from(document.querySelectorAll('.mm-screen--browse [data-category-id]'));
  if (!sections.length || typeof IntersectionObserver === 'undefined') return;

  const ratios = new Map();

  observer = new IntersectionObserver(
    (entries) => {
      if (suppressSpy.value) return;
      entries.forEach((entry) => {
        const id = entry.target.getAttribute('data-category-id');
        if (!id) return;
        ratios.set(id, entry.isIntersecting ? entry.intersectionRatio : 0);
      });

      let bestId = null;
      let bestRatio = 0;
      ratios.forEach((ratio, id) => {
        if (ratio > bestRatio) {
          bestRatio = ratio;
          bestId = id;
        }
      });

      if (!bestId || bestRatio <= 0) return;
      const numeric = Number(bestId);
      const nextId = Number.isNaN(numeric) ? bestId : numeric;
      scheduleSpyEmit(nextId);
    },
    {
      root: null,
      rootMargin: '-28% 0px -52% 0px',
      threshold: [0.08, 0.2, 0.35, 0.5, 0.7],
    },
  );

  sections.forEach((section) => observer.observe(section));
};

watch(
  () => [props.searchActive, visibleCategories.value.map((c) => c.id).join(',')],
  () => {
    setupObserver();
    setupStuckObserver();
  },
);

onMounted(() => {
  setupObserver();
  setupStuckObserver();
});

onUnmounted(() => {
  teardownObserver();
  teardownStuckObserver();
  window.clearTimeout(spyTimer);
  window.clearTimeout(spyEmitTimer);
  spyEmitTimer = null;
  pendingSpyId = null;
});
</script>
