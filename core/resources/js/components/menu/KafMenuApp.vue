<template>
  <div class="kf-app" :dir="boot.direction || 'rtl'">
    <Transition name="kf-fade" mode="out-in">
      <section v-if="showWelcome" key="welcome" class="kf-welcome" :class="{ 'is-fallback': !heroReady }">
        <div v-if="!heroReady && !heroError" class="kf-welcome__loader">
          <div class="kf-welcome__loader-glow" aria-hidden="true" />
          <div class="kf-welcome__loader-orb" aria-hidden="true">
            <span class="kf-welcome__loader-ring kf-welcome__loader-ring--outer" />
            <span class="kf-welcome__loader-ring kf-welcome__loader-ring--mid" />
            <span class="kf-welcome__loader-core" />
          </div>
          <p class="kf-welcome__loader-eyebrow">Café Experience</p>
          <p class="kf-welcome__loader-text">در حال آماده‌سازی</p>
          <div
            class="kf-welcome__loader-bar"
            role="progressbar"
            :aria-valuenow="heroProgressPercent"
            aria-valuemin="0"
            aria-valuemax="100"
          >
            <span class="kf-welcome__loader-bar-fill" :style="{ width: `${heroProgressPercent}%` }" />
          </div>
          <p class="kf-welcome__loader-pct">{{ toFa(heroProgressPercent) }}٪</p>
        </div>

        <template v-else>
          <div class="kf-welcome__stage">
            <KafHeroLoop
              v-if="heroReady"
              :images="heroImages"
              :current-frame="heroFrame"
            />
            <div class="kf-welcome__veil" aria-hidden="true" />
            <div class="kf-welcome__grain" aria-hidden="true" />
          </div>

          <header class="kf-welcome__top">
            <span class="kf-mark" aria-hidden="true" />
            <span>{{ restaurant?.title || 'کاف' }}</span>
          </header>

          <main class="kf-welcome__main">
            <p class="kf-welcome__eyebrow">Café Experience</p>
            <p class="kf-welcome__tagline">جایی برای طعم، آرامش و سفارش</p>
          </main>

          <footer class="kf-welcome__bottom">
            <button type="button" class="kf-start-btn" @click="enterMenu">
              <span class="kf-start-btn__glow" aria-hidden="true" />
              <span class="kf-start-btn__dot" aria-hidden="true" />
              شروع سفارش
            </button>
            <p class="kf-welcome__hint">
              <span aria-hidden="true" />
              خوش آمدید
              <span aria-hidden="true" />
            </p>
          </footer>
        </template>
      </section>

      <section v-else key="menu" class="kf-menu-shell">
        <div class="kf-sticky">
          <header class="kf-menu-head">
            <strong>{{ restaurant?.title || 'کاف' }}</strong>
            <span class="kf-menu-head__label">منو</span>
          </header>

          <label class="kf-search" for="kaf-menu-search">
            <Search size="17" aria-hidden="true" />
            <input
              id="kaf-menu-search"
              v-model="searchQuery"
              type="search"
              inputmode="search"
              autocomplete="off"
              placeholder="جستجو…"
            >
          </label>

          <nav v-if="categoryChips.length > 1" class="kf-chips" aria-label="دسته‌بندی منو">
            <button
              type="button"
              class="kf-chip"
              :class="{ 'is-active': activeCategoryId === 'all' }"
              @click="activeCategoryId = 'all'"
            >
              همه
            </button>
            <button
              v-for="chip in categoryChips"
              :key="chip.id"
              type="button"
              class="kf-chip"
              :class="{ 'is-active': activeCategoryId === chip.id }"
              @click="activeCategoryId = chip.id"
            >
              {{ chip.name }}
            </button>
          </nav>
        </div>

        <main class="kf-menu">
          <div v-if="loading" class="kf-state">در حال بارگذاری منو…</div>
          <div v-else-if="loadError" class="kf-state">
            <p>{{ loadError }}</p>
            <button type="button" class="kf-outline-btn" @click="loadMenu">تلاش مجدد</button>
          </div>

          <template v-else>
            <SuggestedRail
              v-if="suggestedItems.length && !normalizedSearch"
              :items="suggestedItems"
              :format-price="formatPrice"
              :allow-order="boot.allowOrder"
              @select="openCustomizer"
              @add="openCustomizer"
            />
            <section v-if="visibleGroups.length" ref="itemsRoot" class="kf-items">
              <article
                v-for="group in visibleGroups"
                :key="group.id"
                class="kf-group"
              >
                <header v-if="showGroupTitles" class="kf-group-title">
                  <span class="kf-group-title__bar" aria-hidden="true" />
                  <h2>{{ group.title }}</h2>
                </header>
                <div class="kf-group__list">
                  <button
                    v-for="item in group.items"
                    :key="`${item.categoryId}-${item.id}`"
                    type="button"
                    class="kf-item"
                    :class="{
                      'kf-item--no-image': !item.image,
                      'kf-item--suggested': item.suggested,
                    }"
                    @click="openCustomizer(item.raw)"
                  >
                    <span v-if="item.image" class="kf-item__media">
                      <img
                        :src="item.image"
                        :alt="item.name"
                        loading="lazy"
                        decoding="async"
                      >
                    </span>
                    <span class="kf-item__body">
                      <span v-if="item.suggested" class="kf-item__badge">
                        {{ item.suggestion_title || 'پیشنهادی' }}
                      </span>
                      <strong>{{ item.name }}</strong>
                      <small v-if="item.description">{{ item.description }}</small>
                    </span>
                    <span class="kf-item__meta">
                      <b>{{ formatPrice(item.price) }}</b>
                      <em v-if="boot.allowOrder">
                        <Plus size="14" aria-hidden="true" />
                        افزودن
                      </em>
                    </span>
                  </button>
                </div>
              </article>
            </section>

            <div v-else class="kf-state">
              {{ searchQuery || activeCategoryId !== 'all'
                ? 'نتیجه‌ای پیدا نشد.'
                : 'هنوز آیتمی برای نمایش وجود ندارد.' }}
            </div>
          </template>
        </main>
      </section>
    </Transition>

    <Teleport to="body">
      <Transition name="kf-slide-up">
        <button
          v-if="showCartBar"
          type="button"
          class="kf-cart-bar"
          @click="checkoutOpen = true"
        >
          <span class="kf-cart-bar__count">
            <ShoppingBag size="18" aria-hidden="true" />
            {{ toFa(cart.itemCount.value) }}
          </span>
          <strong>مشاهده سبد</strong>
          <em>{{ formatPrice(cart.subtotal.value) }}</em>
        </button>
      </Transition>
    </Teleport>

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
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import gsap from 'gsap';
import { Plus, Search, ShoppingBag } from '@lucide/vue';
import { readMenuBoot, getApiBase } from '../../composables/useMenuBootstrap';
import { useMenuCart } from '../../composables/useMenuCart';
import { useMenuPricing } from '../../composables/useMenuPricing';
import { useKafHeroFrames } from '../../composables/useKafHeroFrames';
import KafHeroLoop from './KafHeroLoop.vue';
import ProductDetailModal from './ProductDetailModal.vue';
import CartDrawer from './CartDrawer.vue';
import SuggestedRail from './SuggestedRail.vue';
import { getSuggestedMenus } from '../../composables/useMenuSearch';
import { menuItemMatchesQuery, normalizeSearchText } from '../../utils/menuItemSearch';

const boot = readMenuBoot();
const cart = useMenuCart(boot.restaurantId);

const loading = ref(true);
const loadError = ref('');
const restaurant = ref(null);
const categories = ref([]);
const currency = ref({ sign: window.CURRENCY_SIGN || 'ت', position: 'before' });
const showWelcome = ref(true);
const activeCategoryId = ref('all');
const customizerOpen = ref(false);
const customizerMenu = ref(null);
const checkoutOpen = ref(false);
const searchQuery = ref('');
const itemsRoot = ref(null);

let itemsAnimCtx = null;
let itemsAnimToken = 0;

const {
  images: heroImages,
  loaded: heroReady,
  progress: heroProgress,
  error: heroError,
  currentFrame: heroFrame,
  preload: preloadHero,
  startPlayback: startHeroPlayback,
  stopLoop: stopHeroLoop,
} = useKafHeroFrames();

const { formatPrice } = useMenuPricing(currency);

const heroProgressPercent = computed(() => Math.round(heroProgress.value * 100));
const normalizedSearch = computed(() => normalizeSearch(searchQuery.value));
const showCartBar = computed(() => (
  !showWelcome.value
  && boot.allowOrder
  && cart.itemCount.value > 0
  && !customizerOpen.value
  && !checkoutOpen.value
));

const setWelcomeScrollLock = (locked) => {
  if (typeof document === 'undefined') return;
  document.documentElement.classList.toggle('kf-welcome-lock', locked);
  document.body.classList.toggle('kf-welcome-lock', locked);
};

const shouldFlattenRoot = computed(() => {
  if (categories.value.length !== 1) return false;
  return (categories.value[0].subcategories || []).length > 0;
});

/** Flat category chips — subcats when single root with children, else top-level cats */
const categoryChips = computed(() => {
  if (shouldFlattenRoot.value) {
    return (categories.value[0].subcategories || [])
      .filter((sub) => (sub.menus || []).length > 0)
      .map((sub) => ({ id: String(sub.id), name: sub.name }));
  }

  return categories.value
    .filter((cat) => {
      const hasDirect = (cat.menus || []).length > 0;
      const hasSub = (cat.subcategories || []).some((s) => (s.menus || []).length > 0);
      return hasDirect || hasSub;
    })
    .map((cat) => ({ id: String(cat.id), name: cat.name }));
});

/** All menu items flattened with category metadata */
const allItems = computed(() => {
  const items = [];

  if (shouldFlattenRoot.value) {
    (categories.value[0].subcategories || []).forEach((sub) => {
      (sub.menus || []).forEach((menu) => {
        items.push(toFlatItem(menu, sub.id, sub.name));
      });
    });
    (categories.value[0].menus || []).forEach((menu) => {
      items.push(toFlatItem(menu, categories.value[0].id, categories.value[0].name));
    });
    return items;
  }

  categories.value.forEach((category) => {
    (category.subcategories || []).forEach((sub) => {
      (sub.menus || []).forEach((menu) => {
        items.push(toFlatItem(menu, category.id, sub.name));
      });
    });
    (category.menus || []).forEach((menu) => {
      items.push(toFlatItem(menu, category.id, category.name));
    });
  });

  return items;
});

const visibleItems = computed(() => {
  const query = normalizedSearch.value;
  const chip = activeCategoryId.value;

  return allItems.value.filter((item) => {
    if (chip !== 'all' && String(item.categoryId) !== String(chip)) return false;
    if (!query) return true;
    return menuMatches(item, query) || includesSearch(item.categoryName, query);
  });
});

const visibleGroups = computed(() => {
  const groups = [];
  const indexByKey = new Map();

  visibleItems.value.forEach((item) => {
    const key = `${item.categoryId}::${item.categoryName}`;
    let group = indexByKey.get(key);
    if (!group) {
      group = {
        id: key,
        title: item.categoryName || 'منو',
        items: [],
      };
      indexByKey.set(key, group);
      groups.push(group);
    }
    group.items.push(item);
  });

  return groups;
});

const showGroupTitles = computed(() => (
  activeCategoryId.value === 'all' && visibleGroups.value.length > 1
));

const toFa = (value) => Number(value || 0).toLocaleString('fa-IR');

const toFlatItem = (menu, categoryId, categoryName) => ({
  id: menu.id,
  name: menu.name,
  description: menu.description || '',
  price: menu.price,
  image: menu.image || null,
  suggested: Boolean(menu.suggested),
  suggestion_title: menu.suggestion_title || '',
  categoryId: String(categoryId),
  categoryName: categoryName || '',
  raw: menu,
});

const suggestedItems = computed(() => getSuggestedMenus(categories.value || []));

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
    activeCategoryId.value = 'all';
  } catch (error) {
    loadError.value = error.message || 'خطا در بارگذاری منو';
  } finally {
    loading.value = false;
  }
};

const enterMenu = () => {
  stopHeroLoop();
  showWelcome.value = false;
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

const itemsSignature = computed(() => (
  visibleGroups.value
    .map((group) => `${group.id}:${group.items.map((item) => item.id).join(',')}`)
    .join('|')
));

watch(heroReady, (ready) => {
  if (ready && showWelcome.value) {
    startHeroPlayback();
  }
});

watch(showWelcome, (welcome) => {
  setWelcomeScrollLock(welcome);
  if (!welcome) {
    stopHeroLoop();
    animateMenuItems();
  }
}, { immediate: true });

watch(
  [itemsSignature, loading],
  () => {
    if (!showWelcome.value && !loading.value) {
      animateMenuItems();
    }
  },
);

const prefersReducedMotion = () => (
  typeof window !== 'undefined'
  && window.matchMedia('(prefers-reduced-motion: reduce)').matches
);

const animateMenuItems = async () => {
  const token = ++itemsAnimToken;
  await nextTick();
  if (token !== itemsAnimToken || !itemsRoot.value) return;

  itemsAnimCtx?.revert();
  itemsAnimCtx = null;

  const root = itemsRoot.value;
  const titles = root.querySelectorAll('.kf-group-title');
  const cards = root.querySelectorAll('.kf-item');
  if (!titles.length && !cards.length) return;

  if (prefersReducedMotion()) {
    gsap.set([...titles, ...cards], { clearProps: 'all' });
    return;
  }

  itemsAnimCtx = gsap.context(() => {
    gsap.set(titles, { autoAlpha: 0, y: 14 });
    gsap.set(cards, { autoAlpha: 0, y: 22, scale: 0.975 });

    const tl = gsap.timeline({ defaults: { ease: 'power2.out' } });
    if (titles.length) {
      tl.to(titles, {
        autoAlpha: 1,
        y: 0,
        duration: 0.38,
        stagger: 0.07,
      });
    }
    tl.to(cards, {
      autoAlpha: 1,
      y: 0,
      scale: 1,
      duration: 0.48,
      stagger: { each: 0.045, amount: 0.7 },
    }, titles.length ? '-=0.18' : 0);
  }, root);
};

onMounted(() => {
  setWelcomeScrollLock(showWelcome.value);
  preloadHero();
  loadMenu();
});

onUnmounted(() => {
  setWelcomeScrollLock(false);
  stopHeroLoop();
  itemsAnimCtx?.revert();
  itemsAnimCtx = null;
});
</script>
