<template>
  <div class="gz-app" :class="{ 'has-cart-bar': showCartBar }" :dir="boot.direction || 'rtl'">
    <div class="gz-app__stage">
    <Transition name="gz-fade" mode="out-in">
      <section v-if="showWelcome" key="welcome" class="gz-welcome">
        <div class="gz-paper-pattern" aria-hidden="true" />
        <div class="gz-lines" aria-hidden="true">
          <span />
          <span />
          <span />
        </div>

        <header class="gz-welcome__top">
          <span class="gz-dot" />
          <span>{{ restaurant?.title || 'Gozar' }}</span>
        </header>

        <main class="gz-welcome__main">
          <div class="gz-line gz-line--tall" aria-hidden="true" />
          <div class="gz-logo-wrap" :class="{ 'is-settled': logoSettled }">
            <span class="gz-logo-ring" aria-hidden="true" />
            <img
              v-if="gozarLogoUrl"
              :src="gozarLogoUrl"
              alt="Gozar"
              class="gz-logo"
              decoding="async"
              fetchpriority="high"
            >
            <span v-else class="gz-logo gz-logo--text">G</span>
          </div>
        </main>

        <footer class="gz-welcome__bottom">
          <div class="gz-line gz-line--short" aria-hidden="true" />
          <button type="button" class="gz-start-btn" @click="showWelcome = false">
            <span />
            شروع سفارش
          </button>
          <div class="gz-you-are-here">
            <span />
            شما در گذر هستید...
            <span />
          </div>
        </footer>
      </section>

      <section v-else key="menu" class="gz-menu-shell">
        <div class="gz-menu-bg" aria-hidden="true" />

        <MenuHeader
          class="gz-menu-head"
          :is-dark="isDark"
          :table-label="tableLabel"
          :menu-open="navOpen"
          @toggle-theme="toggleTheme"
          @open-menu="openNav('about')"
        />

        <main class="gz-menu">
          <div v-if="loading" class="gz-state-card">در حال بارگذاری منو...</div>
          <div v-else-if="loadError" class="gz-state-card">
            <p>{{ loadError }}</p>
            <button type="button" class="gz-outline-btn" @click="loadMenu">تلاش مجدد</button>
          </div>

          <template v-else>
            <section class="gz-search-card">
              <label class="gz-search-box" for="gozar-menu-search">
                <Search size="18" aria-hidden="true" />
                <input
                  id="gozar-menu-search"
                  v-model="searchQuery"
                  type="search"
                  inputmode="search"
                  autocomplete="off"
                  placeholder="جستجو در منو..."
                >
              </label>
            </section>

            <SuggestedRail
              v-if="suggestedItems.length && !searchQuery"
              :items="suggestedItems"
              :format-price="formatPrice"
              :allow-order="boot.allowOrder"
              variant="editorial"
              :total-menus="boot.totalMenus"
              @select="openCustomizer"
              @add="openCustomizer"
            />

            <section v-if="subcategoryCards.length" class="gz-subcat-grid">
              <article
                v-for="(sub, index) in subcategoryCards"
                :key="sub.id"
                class="gz-subcat"
                :class="{ 'is-open': isCategoryOpen(sub.id) }"
                :style="{ '--i': Math.min(index, 8) }"
              >
                <button
                  type="button"
                  class="gz-subcat__card"
                  :class="{ 'has-image': !!sub.image }"
                  :aria-expanded="isCategoryOpen(sub.id)"
                  @click="toggleCategory(sub.id)"
                >
                  <div v-if="sub.image" class="gz-subcat__bg" aria-hidden="true">
                    <img :src="sub.image" alt="" loading="lazy" decoding="async">
                    <div class="gz-subcat__bg-filter" />
                  </div>
                  <span v-else class="gz-subcat__accent" aria-hidden="true" />
                  <span class="gz-subcat__info">
                    <strong>{{ sub.name }}</strong>
                    <small>{{ toFa(sub.menus.length) }} آیتم</small>
                  </span>
                  <ChevronDown
                    class="gz-subcat__chevron"
                    :class="{ 'is-open': isCategoryOpen(sub.id) }"
                    size="18"
                  />
                </button>

                <div
                  class="gz-subcat__panel"
                  :class="{ 'is-open': isCategoryOpen(sub.id) }"
                >
                  <div class="gz-subcat__panel-inner">
                    <div class="gz-subcat__body">
                      <button
                        v-for="menu in sub.menus"
                        :key="menu.id"
                        type="button"
                        class="gz-menu-item"
                        :class="{
                          'gz-menu-item--no-image': !menu.image,
                          'gz-menu-item--suggested': menu.suggested,
                        }"
                        @click="openCustomizer(menu)"
                      >
                        <img
                          v-if="menu.image"
                          :src="menu.image"
                          :alt="menu.name"
                          loading="lazy"
                          decoding="async"
                        >
                        <span class="gz-menu-item__content">
                          <span v-if="menu.suggested" class="gz-menu-item__badge">
                            {{ menu.suggestion_title || 'پیشنهادی' }}
                          </span>
                          <strong>{{ menu.name }}</strong>
                          <small v-if="menu.description">{{ menu.description }}</small>
                        </span>
                        <span class="gz-menu-item__side">
                          <b>{{ formatPrice(menu.price) }}</b>
                          <em v-if="boot.allowOrder">افزودن</em>
                        </span>
                      </button>
                    </div>
                  </div>
                </div>
              </article>
            </section>

            <section v-else-if="directMenuItems.length" class="gz-items-list">
              <button
                v-for="menu in directMenuItems"
                :key="menu.id"
                type="button"
                class="gz-menu-item"
                :class="{
                  'gz-menu-item--no-image': !menu.image,
                  'gz-menu-item--suggested': menu.suggested,
                }"
                @click="openCustomizer(menu)"
              >
                <img
                  v-if="menu.image"
                  :src="menu.image"
                  :alt="menu.name"
                  loading="lazy"
                  decoding="async"
                >
                <span class="gz-menu-item__content">
                  <span v-if="menu.suggested" class="gz-menu-item__badge">
                    {{ menu.suggestion_title || 'پیشنهادی' }}
                  </span>
                  <strong>{{ menu.name }}</strong>
                  <small v-if="menu.description">{{ menu.description }}</small>
                </span>
                <span class="gz-menu-item__side">
                  <b>{{ formatPrice(menu.price) }}</b>
                  <em v-if="boot.allowOrder">افزودن</em>
                </span>
              </button>
            </section>

            <section v-else-if="fallbackCategories.length" class="gz-categories">
              <article
                v-for="(category, index) in fallbackCategories"
                :key="category.id"
                class="gz-category"
                :class="{ 'is-open': isCategoryOpen(category.id) }"
                :style="{ '--i': Math.min(index, 8) }"
              >
                <button
                  type="button"
                  class="gz-category__head"
                  :aria-expanded="isCategoryOpen(category.id)"
                  @click="toggleCategory(category.id)"
                >
                  <span>
                    <i />
                    {{ category.name }}
                  </span>
                  <ChevronDown :class="{ 'is-open': isCategoryOpen(category.id) }" size="18" />
                </button>

                <div
                  class="gz-category__panel"
                  :class="{ 'is-open': isCategoryOpen(category.id) }"
                >
                  <div class="gz-category__panel-inner">
                    <div class="gz-category__body">
                      <template v-for="section in menuSections(category)" :key="section.key">
                        <p v-if="section.title" class="gz-section-label">{{ section.title }}</p>
                        <button
                          v-for="menu in section.menus"
                          :key="menu.id"
                          type="button"
                          class="gz-menu-item"
                          :class="{
                            'gz-menu-item--no-image': !menu.image,
                            'gz-menu-item--suggested': menu.suggested,
                          }"
                          @click="openCustomizer(menu)"
                        >
                          <img
                            v-if="menu.image"
                            :src="menu.image"
                            :alt="menu.name"
                            loading="lazy"
                            decoding="async"
                          >
                          <span class="gz-menu-item__content">
                            <span v-if="menu.suggested" class="gz-menu-item__badge">
                              {{ menu.suggestion_title || 'پیشنهادی' }}
                            </span>
                            <strong>{{ menu.name }}</strong>
                            <small v-if="menu.description">{{ menu.description }}</small>
                          </span>
                          <span class="gz-menu-item__side">
                            <b>{{ formatPrice(menu.price) }}</b>
                            <em v-if="boot.allowOrder">افزودن</em>
                          </span>
                        </button>
                      </template>
                    </div>
                  </div>
                </div>
              </article>
            </section>

            <div v-if="!hasMenuContent" class="gz-state-card">
              {{ searchQuery ? 'نتیجه‌ای برای جستجوی شما پیدا نشد.' : 'هنوز آیتمی برای نمایش وجود ندارد.' }}
            </div>
          </template>
        </main>

      </section>
    </Transition>
    </div>

    <MenuDockFooter
      v-if="showDock"
      variant="gozar"
      :allow-order="boot.allowOrder"
      :allow-call-waiter="canCallWaiter"
      :count="cart.itemCount.value"
      :total="cart.subtotal.value"
      :format-price="formatPrice"
      empty-label="سبد خرید خالی است"
      @open-cart="checkoutOpen = true"
      @call-waiter="waiterOpen = true"
    />

    <MenuWaiterSheet
      :open="waiterOpen"
      :allow-call-waiter="canCallWaiter"
      :call-url="boot.routes?.callWaiter || ''"
      :reasons="boot.waiterCallReasons"
      :locked-table="boot.lockedTable"
      :locked-table-id="boot.lockedTableId"
      @close="waiterOpen = false"
    />

    <MenuNavSheet
      :open="navOpen"
      :restaurant="restaurant"
      :brand-logo-url="restaurant?.mainImage || boot.brandLogoUrl || ''"
      :initial-panel="navPanel"
      @close="navOpen = false"
    />

    <ProductDetailModal
      :open="customizerOpen"
      :menu="customizerMenu"
      :total-menus="boot.totalMenus"
      :format-price="formatPrice"
      @close="customizerOpen = false"
      @add="onAddToCart"
    />

    <CartDrawer
      :open="checkoutOpen"
      :start-at-cart-on-open="true"
      :items="cart.items.value"
      :subtotal="cart.subtotal.value"
      :format-price="formatPrice"
      :allow-order="boot.allowOrder"
      :allow-on-table="boot.allowOnTable"
      :allow-takeaway="boot.allowTakeaway"
      :allow-delivery="boot.allowDelivery"
      :delivery-charge="boot.deliveryCharge"
      :allow-online-payment="boot.allowOnlinePayment"
      @close="checkoutOpen = false"
      @update-qty="onCartQty"
      @remove="cart.removeAt"
      @success="onOrderSuccess"
    />

  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChevronDown, Search } from '@lucide/vue';
import { readMenuBoot, getApiBase } from '../../composables/useMenuBootstrap';
import { useMenuCart } from '../../composables/useMenuCart';
import { useMenuPricing } from '../../composables/useMenuPricing';
import { useMenuTheme } from '../../composables/useMenuTheme';
import ProductDetailModal from './ProductDetailModal.vue';
import CartDrawer from './CartDrawer.vue';
import MenuDockFooter from './MenuDockFooter.vue';
import MenuHeader from './MenuHeader.vue';
import MenuNavSheet from './MenuNavSheet.vue';
import MenuWaiterSheet from './MenuWaiterSheet.vue';
import SuggestedRail from './SuggestedRail.vue';
import { getSuggestedMenus } from '../../composables/useMenuSearch';
import { menuItemMatchesQuery, normalizeSearchText } from '../../utils/menuItemSearch';
import gozarLogo from './logo.webp';

const boot = readMenuBoot();
const cart = useMenuCart(boot.restaurantId);
const { isDark, toggleTheme } = useMenuTheme({ storageKey: 'gozar-theme' });

const loading = ref(true);
const loadError = ref('');
const restaurant = ref(null);
const categories = ref([]);
const currency = ref({ sign: window.CURRENCY_SIGN || 'ت', position: 'before' });
const showWelcome = ref(true);
const logoSettled = ref(false);
const openCategories = ref({});
const customizerOpen = ref(false);
const customizerMenu = ref(null);
const checkoutOpen = ref(false);
const navOpen = ref(false);
const navPanel = ref('about');
const waiterOpen = ref(false);
const canCallWaiter = computed(() => Boolean(boot.allowCallWaiter && boot.routes?.callWaiter));
const searchQuery = ref('');
const suggestedItems = computed(() => getSuggestedMenus(categories.value || []));

let logoSettleTimer = null;
let reducedMotionQuery = null;
let onMotionChange = null;
let onVisibilityChange = null;

const { formatPrice } = useMenuPricing(currency);

const normalizedSearch = computed(() => normalizeSearch(searchQuery.value));
const gozarLogoUrl = computed(() => gozarLogo);
const showCartBar = computed(() => (
  !showWelcome.value
  && boot.allowOrder
  && cart.itemCount.value > 0
  && !customizerOpen.value
  && !checkoutOpen.value
));
// Bottom dock (cart + call waiter), replaces the old floating cart button.
const showDock = computed(() => (
  !showWelcome.value
  && (boot.allowOrder || canCallWaiter.value)
  && !customizerOpen.value
  && !checkoutOpen.value
  && !waiterOpen.value
));
const tableLabel = computed(() => {
  if (!boot.tableLocked) return '';
  const raw = String(boot.lockedTable || boot.lockedTableId || '').trim();
  if (!raw) return '';
  return raw.startsWith('میز') ? raw : `میز ${raw}`;
});

const visibleCategories = computed(() =>
  categories.value
    .map((category) => filterCategory(category))
    .filter((category) => menuSections(category).some((section) => section.menus.length)),
);

const shouldFlattenRoot = computed(() => {
  if (categories.value.length !== 1) return false;
  return (categories.value[0].subcategories || []).length > 0;
});

const subcategoryCards = computed(() => {
  if (!shouldFlattenRoot.value) return [];

  const filtered = filterCategory(categories.value[0]);
  return (filtered.subcategories || [])
    .filter((sub) => sub.menus?.length)
    .map((sub) => ({
      id: sub.id,
      name: sub.name,
      image: sub.image || null,
      menus: sub.menus || [],
    }));
});

const directMenuItems = computed(() => {
  if (categories.value.length !== 1) return [];
  if ((categories.value[0].subcategories || []).length > 0) return [];

  const filtered = filterCategory(categories.value[0]);
  return filtered.menus || [];
});

const fallbackCategories = computed(() => (
  shouldFlattenRoot.value ? [] : visibleCategories.value
));

const hasMenuContent = computed(() => (
  subcategoryCards.value.length > 0
  || directMenuItems.value.length > 0
  || fallbackCategories.value.length > 0
));

const toFa = (value) => Number(value || 0).toLocaleString('fa-IR');

const menuSections = (category) => {
  const sections = [];
  (category.subcategories || []).forEach((sub) => {
    if (sub.menus?.length) {
      sections.push({ key: `sub-${sub.id}`, title: sub.name, menus: sub.menus });
    }
  });
  if (category.menus?.length) {
    sections.push({ key: `cat-${category.id}`, title: sections.length ? 'سایر آیتم‌ها' : '', menus: category.menus });
  }
  return sections;
};

const resolveFirstOpenCategoryId = (list) => {
  if (list.length === 1 && (list[0].subcategories || []).length) {
    return null;
  }

  const first = list.find((category) => menuSections(category).some((section) => section.menus.length));
  return first?.id ?? null;
};

const toggleCategory = (id) => {
  const willOpen = !openCategories.value[id];

  if (shouldFlattenRoot.value && willOpen) {
    openCategories.value = { [id]: true };
    return;
  }

  openCategories.value = { ...openCategories.value, [id]: willOpen };
};

const openNav = (panel = 'about') => {
  navPanel.value = panel;
  navOpen.value = true;
};

const isCategoryOpen = (id) => Boolean(normalizedSearch.value || openCategories.value[id]);

const filterCategory = (category) => {
  const query = normalizedSearch.value;
  if (!query) return category;

  const categoryMatches = includesSearch(category.name, query);
  const filterMenus = (menus = []) => (
    categoryMatches
      ? menus
      : menus.filter((menu) => menuMatches(menu, query))
  );

  const subcategories = (category.subcategories || [])
    .map((sub) => {
      const subMatches = includesSearch(sub.name, query);
      const menus = subMatches ? (sub.menus || []) : filterMenus(sub.menus || []);
      return { ...sub, menus };
    })
    .filter((sub) => sub.menus?.length);

  return {
    ...category,
    subcategories,
    menus: filterMenus(category.menus || []),
  };
};

const menuMatches = (menu, query) => (
  menuItemMatchesQuery(menu, query)
);

const includesSearch = (value, query) => normalizeSearchText(value).includes(query);

const normalizeSearch = normalizeSearchText;

const loadMenu = async () => {
  loading.value = true;
  loadError.value = '';
  try {
    const base = getApiBase();
    const response = await fetch(`${base}/api/menu/${encodeURIComponent(boot.slug)}`);
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    const result = await response.json();
    if (!result.success) throw new Error(result.message || 'خطا در دریافت منو');

    restaurant.value = result.data.restaurant;
    categories.value = result.data.categories || [];
    currency.value = result.data.currency || currency.value;

    const firstId = resolveFirstOpenCategoryId(categories.value);
    openCategories.value = firstId ? { [firstId]: true } : {};
  } catch (error) {
    loadError.value = error.message || 'خطا در بارگذاری منو';
  } finally {
    loading.value = false;
  }
};

const openCustomizer = (menu) => {
  if (!boot.allowOrder) return;
  if (document.activeElement instanceof HTMLElement) {
    document.activeElement.blur();
  }
  customizerMenu.value = menu;
  customizerOpen.value = true;
};

const onAddToCart = (line) => {
  cart.addLine(line);
  customizerOpen.value = false;
};

const onCartQty = ({ index, quantity }) => {
  cart.updateQuantity(index, quantity);
};

const onOrderSuccess = () => {
  cart.clear();
};

const scheduleLogoSettle = () => {
  if (logoSettleTimer) {
    window.clearTimeout(logoSettleTimer);
  }

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReduced) {
    logoSettled.value = true;
    return;
  }

  logoSettleTimer = window.setTimeout(() => {
    logoSettled.value = true;
    logoSettleTimer = null;
  }, 700);
};

const syncMotionPause = () => {
  document.documentElement.classList.toggle('gz-motion-paused', document.hidden);
};

onMounted(() => {
  scheduleLogoSettle();
  loadMenu();
  syncMotionPause();

  onVisibilityChange = syncMotionPause;
  document.addEventListener('visibilitychange', onVisibilityChange);

  if (typeof window.matchMedia === 'function') {
    reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    onMotionChange = () => {
      if (reducedMotionQuery.matches) {
        logoSettled.value = true;
      }
    };
    if (typeof reducedMotionQuery.addEventListener === 'function') {
      reducedMotionQuery.addEventListener('change', onMotionChange);
    } else if (typeof reducedMotionQuery.addListener === 'function') {
      reducedMotionQuery.addListener(onMotionChange);
    }
  }
});

onBeforeUnmount(() => {
  if (logoSettleTimer) {
    window.clearTimeout(logoSettleTimer);
    logoSettleTimer = null;
  }
  if (onVisibilityChange) {
    document.removeEventListener('visibilitychange', onVisibilityChange);
  }
  document.documentElement.classList.remove('gz-motion-paused');
  if (reducedMotionQuery && onMotionChange) {
    if (typeof reducedMotionQuery.removeEventListener === 'function') {
      reducedMotionQuery.removeEventListener('change', onMotionChange);
    } else if (typeof reducedMotionQuery.removeListener === 'function') {
      reducedMotionQuery.removeListener(onMotionChange);
    }
  }
});
</script>
