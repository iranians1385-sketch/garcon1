<template>
  <div class="hm-app" :dir="boot.direction || 'rtl'">
    <Transition name="hm-fade" mode="out-in">
      <section v-if="showWelcome" key="welcome" class="hm-welcome">
        <div
          class="hm-welcome__photo"
          :class="{ 'is-loaded': welcomeReady }"
          aria-hidden="true"
        >
          <div
            class="hm-welcome__photo-zoom"
            :style="welcomePhotoStyle"
          />
        </div>
        <div class="hm-welcome__shade" :class="{ 'is-loaded': welcomeReady }" aria-hidden="true" />
        <div class="hm-welcome__vignette" aria-hidden="true" />
        <div class="hm-welcome__grain" aria-hidden="true" />
        <div class="hm-welcome__glow" aria-hidden="true" />

        <div
          v-if="showLoader"
          ref="loaderEl"
          class="hm-loader"
          role="status"
          aria-live="polite"
          aria-label="در حال بارگذاری"
        >
          <span class="hm-loader__ring" aria-hidden="true" />
          <span class="hm-loader__label">هَـمِ</span>
        </div>

        <footer
          ref="welcomeFooter"
          class="hm-welcome__copy"
          :class="{ 'is-ready': welcomeReady }"
        >
          <div class="hm-welcome__copy-inner">
            <p class="hm-welcome__eyebrow">
              <span class="hm-welcome__eyebrow-dot" aria-hidden="true" />
              منوی دیجیتال
            </p>
            <h1 ref="titleEl" class="hm-welcome__title">
              هر آنچه داریم
            </h1>
            <p ref="subtitleEl" class="hm-welcome__subtitle">
              از کمک کردن، کمک گرفتن است.
            </p>
            <HameOrderButton ref="ctaEl" @enter="enterMenu" />
          </div>
        </footer>
      </section>

      <section v-else key="menu" class="hm-menu-shell">
        <div class="hm-sticky">
          <header class="hm-menu-head">
            <div class="hm-menu-head__brand">
              <strong>{{ restaurant?.title || boot.restaurantTitle || 'منو' }}</strong>
              <span>منوی دیجیتال</span>
            </div>
          </header>

          <label class="hm-search" for="hame-menu-search">
            <Search size="17" aria-hidden="true" />
            <input
              id="hame-menu-search"
              v-model="searchQuery"
              type="search"
              inputmode="search"
              autocomplete="off"
              placeholder="جستجو در منو..."
            >
          </label>

          <nav v-if="categoryChips.length > 1" class="hm-chips" aria-label="دسته‌بندی منو">
            <button
              type="button"
              class="hm-chip"
              :class="{ 'is-active': activeCategoryId === 'all' }"
              @click="activeCategoryId = 'all'"
            >
              همه
            </button>
            <button
              v-for="chip in categoryChips"
              :key="chip.id"
              type="button"
              class="hm-chip"
              :class="{ 'is-active': activeCategoryId === chip.id }"
              @click="activeCategoryId = chip.id"
            >
              {{ chip.name }}
            </button>
          </nav>
        </div>

        <main class="hm-menu">
          <div v-if="loading" class="hm-state">در حال بارگذاری منو…</div>
          <div v-else-if="loadError" class="hm-state">
            <p>{{ loadError }}</p>
            <button type="button" class="hm-outline-btn" @click="loadMenu">تلاش مجدد</button>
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

            <section v-if="visibleGroups.length" ref="itemsRoot" class="hm-items">
              <article
                v-for="group in visibleGroups"
                :key="group.id"
                class="hm-group"
              >
                <header v-if="showGroupTitles" class="hm-group-title">
                  <h2>{{ group.title }}</h2>
                  <span aria-hidden="true" />
                </header>
                <div class="hm-group__list">
                  <button
                    v-for="item in group.items"
                    :key="`${item.categoryId}-${item.id}`"
                    type="button"
                    class="hm-item"
                    :class="{
                      'hm-item--no-image': !item.image,
                      'hm-item--suggested': item.suggested,
                    }"
                    @click="openCustomizer(item.raw)"
                  >
                    <span v-if="item.image" class="hm-item__media">
                      <img
                        :src="item.image"
                        :alt="item.name"
                        loading="lazy"
                        decoding="async"
                      >
                    </span>
                    <span class="hm-item__body">
                      <span v-if="item.suggested" class="hm-item__badge">
                        {{ item.suggestion_title || 'پیشنهادی' }}
                      </span>
                      <strong>{{ item.name }}</strong>
                      <small v-if="item.description">{{ item.description }}</small>
                    </span>
                    <span class="hm-item__meta">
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

            <div v-else class="hm-state">
              {{ searchQuery || activeCategoryId !== 'all'
                ? 'نتیجه‌ای پیدا نشد.'
                : 'هنوز آیتمی برای نمایش وجود ندارد.' }}
            </div>
          </template>
        </main>
      </section>
    </Transition>

    <Teleport to="body">
      <Transition name="hm-slide-up">
        <button
          v-if="showCartBar"
          type="button"
          class="hm-cart-bar"
          @click="checkoutOpen = true"
        >
          <span class="hm-cart-bar__count">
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
import { getSuggestedMenus } from '../../composables/useMenuSearch';
import { menuItemMatchesQuery, normalizeSearchText } from '../../utils/menuItemSearch';
import ProductDetailModal from './ProductDetailModal.vue';
import HameOrderButton from './HameOrderButton.vue';
import CartDrawer from './CartDrawer.vue';
import SuggestedRail from './SuggestedRail.vue';

const boot = readMenuBoot();
const cart = useMenuCart(boot.restaurantId);

const welcomeBgUrl = window.__HAME_WELCOME__?.backgroundUrl || '';
const loading = ref(true);
const loadError = ref('');
const restaurant = ref(null);
const categories = ref([]);
const currency = ref({ sign: window.CURRENCY_SIGN || 'ت', position: 'before' });
const showWelcome = ref(true);
const showLoader = ref(true);
const welcomeReady = ref(false);
const bgLoaded = ref(false);
const activeCategoryId = ref('all');
const customizerOpen = ref(false);
const customizerMenu = ref(null);
const checkoutOpen = ref(false);
const searchQuery = ref('');
const itemsRoot = ref(null);
const welcomeFooter = ref(null);
const loaderEl = ref(null);
const titleEl = ref(null);
const subtitleEl = ref(null);
const ctaEl = ref(null);

let itemsAnimCtx = null;
let itemsAnimToken = 0;
let welcomeAnimCtx = null;

const welcomePhotoStyle = computed(() => (
  welcomeBgUrl ? { backgroundImage: `url("${welcomeBgUrl}")` } : {}
));

const { formatPrice } = useMenuPricing(currency);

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
  document.documentElement.classList.toggle('hm-welcome-lock', locked);
  document.body.classList.toggle('hm-welcome-lock', locked);
};

const shouldFlattenRoot = computed(() => {
  if (categories.value.length !== 1) return false;
  return (categories.value[0].subcategories || []).length > 0;
});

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

const suggestedItems = computed(() => getSuggestedMenus(categories.value || []));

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

const menuMatches = (menu, query) => (
  menuItemMatchesQuery(menu, query)
);

const includesSearch = (value, query) => normalizeSearchText(value).includes(query);

const normalizeSearch = normalizeSearchText;

const prefersReducedMotion = () => (
  typeof window !== 'undefined'
  && window.matchMedia('(prefers-reduced-motion: reduce)').matches
);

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

const LOADER_MIN_MS = 520;
const LOADER_MAX_MS = 1800;

const waitMs = (ms) => new Promise((resolve) => {
  setTimeout(resolve, ms);
});

const preloadWelcomeBg = () => {
  if (!welcomeBgUrl) {
    bgLoaded.value = true;
    return Promise.resolve();
  }

  return new Promise((resolve) => {
    const img = new Image();
    img.onload = () => {
      bgLoaded.value = true;
      resolve();
    };
    img.onerror = () => {
      bgLoaded.value = true;
      resolve();
    };
    img.src = welcomeBgUrl;
  });
};

const revealWelcome = async () => {
  if (welcomeReady.value) return;

  const loader = loaderEl.value;
  if (loader && !prefersReducedMotion()) {
    await gsap.to(loader, {
      autoAlpha: 0,
      y: -10,
      scale: 0.985,
      duration: 0.34,
      ease: 'power2.inOut',
    });
  }

  showLoader.value = false;
  welcomeReady.value = true;
  await nextTick();
  animateWelcomeCopy();
};

const startWelcomeSequence = async () => {
  await Promise.race([
    Promise.all([preloadWelcomeBg(), waitMs(LOADER_MIN_MS)]),
    waitMs(LOADER_MAX_MS),
  ]);
  await revealWelcome();
};

const animateWelcomeCopy = async () => {
  await nextTick();
  welcomeAnimCtx?.revert();
  welcomeAnimCtx = null;

  const title = titleEl.value;
  const subtitle = subtitleEl.value;
  const cta = ctaEl.value?.getRootEl?.() || ctaEl.value?.$el || ctaEl.value;
  const footer = welcomeFooter.value;

  if (!title || !subtitle || !cta || !footer) return;

  if (prefersReducedMotion()) {
    gsap.set([title, subtitle, cta], { clearProps: 'all' });
    return;
  }

  welcomeAnimCtx = gsap.context(() => {
    gsap.set([title, subtitle, cta], { autoAlpha: 0, y: 22 });
    gsap.set(subtitle, { y: 18 });
    gsap.set(cta, { y: 16, scale: 0.98 });

    gsap.timeline({ defaults: { ease: 'power3.out' } })
      .to(title, { autoAlpha: 1, y: 0, duration: 0.58 })
      .to(subtitle, { autoAlpha: 1, y: 0, duration: 0.5 }, '-=0.34')
      .to(cta, { autoAlpha: 1, y: 0, scale: 1, duration: 0.46 }, '-=0.28');
  }, footer);
};

const enterMenu = () => {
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

const animateMenuItems = async () => {
  const token = ++itemsAnimToken;
  await nextTick();
  if (token !== itemsAnimToken || !itemsRoot.value) return;

  itemsAnimCtx?.revert();
  itemsAnimCtx = null;

  const root = itemsRoot.value;
  const titles = root.querySelectorAll('.hm-group-title');
  const cards = root.querySelectorAll('.hm-item');
  if (!titles.length && !cards.length) return;

  if (prefersReducedMotion()) {
    gsap.set([...titles, ...cards], { clearProps: 'all' });
    return;
  }

  itemsAnimCtx = gsap.context(() => {
    gsap.set(titles, { autoAlpha: 0, y: 14 });
    gsap.set(cards, { autoAlpha: 0, y: 20, scale: 0.98 });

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
      duration: 0.44,
      stagger: { each: 0.04, amount: 0.65 },
    }, titles.length ? '-=0.16' : 0);
  }, root);
};

watch(showWelcome, (welcome) => {
  setWelcomeScrollLock(welcome);
  if (!welcome) {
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

onMounted(() => {
  setWelcomeScrollLock(showWelcome.value);
  startWelcomeSequence();
  loadMenu();
});

onUnmounted(() => {
  setWelcomeScrollLock(false);
  welcomeAnimCtx?.revert();
  itemsAnimCtx?.revert();
});
</script>
