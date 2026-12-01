<template>
  <div class="kh-app" :class="{ 'has-cart-bar': showCartBar }" :dir="boot.direction || 'rtl'">
    <div class="kh-app__stage">
      <Transition name="kh-fade" mode="out-in">
        <section v-if="showWelcome" key="welcome" class="kh-welcome">
          <div class="kh-paper-pattern" aria-hidden="true" />
          <div class="kh-lines" aria-hidden="true">
            <span />
            <span />
            <span />
          </div>

          <header class="kh-welcome__top" aria-hidden="true">
            <span class="kh-dot" />
          </header>

          <main class="kh-welcome__main">
            <div class="kh-line kh-line--tall" aria-hidden="true" />
            <div class="kh-logo-wrap" :class="{ 'is-settled': logoSettled }">
              <span class="kh-logo-ring" aria-hidden="true" />
              <img
                v-if="brandLogoUrl"
                :src="brandLogoUrl"
                :alt="restaurantTitle || 'کهن'"
                class="kh-logo"
                decoding="async"
                fetchpriority="high"
              >
              <span v-else class="kh-logo kh-logo--text">{{ restaurantInitial }}</span>
            </div>
            <p class="kh-welcome__brand">{{ restaurantTitle || 'کهن' }}</p>
          </main>

          <footer class="kh-welcome__bottom">
            <div class="kh-line kh-line--short" aria-hidden="true" />
            <button type="button" class="kh-start-btn" @click="showWelcome = false">
              <span />
              شروع سفارش
            </button>
            <div class="kh-you-are-here">
              <span />
              خرم آن لغمه که مردم بخورند و بسپارند به یار
              <span />
            </div>
          </footer>
        </section>

        <section v-else key="menu" class="kh-menu-shell">
          <div class="kh-menu-bg" aria-hidden="true" />

          <header class="kh-menu-head">
            <div class="kh-menu-head__label">
              <span class="kh-dot kh-dot--orange" />
              <span>منو</span>
            </div>
            <div class="kh-menu-head__actions">
              <button
                v-if="boot.allowCallWaiter"
                type="button"
                class="kh-waiter-trigger"
                @click="openWaiterSheet"
              >
                <Bell size="15" aria-hidden="true" />
                گارسون
              </button>
            </div>
          </header>

          <main class="kh-menu">
            <div v-if="loading" class="kh-state-card">در حال بارگذاری منو...</div>
            <div v-else-if="loadError" class="kh-state-card">
              <p>{{ loadError }}</p>
              <button type="button" class="kh-outline-btn" @click="loadMenu">تلاش مجدد</button>
            </div>

            <template v-else>
              <section class="kh-search-card">
                <label class="kh-search-box" for="kohan-menu-search">
                  <Search size="18" aria-hidden="true" />
                  <input
                    id="kohan-menu-search"
                    v-model="searchQuery"
                    type="search"
                    inputmode="search"
                    autocomplete="off"
                    placeholder="جستجو در منو..."
                  >
                </label>
              </section>

              <section v-if="subcategoryCards.length" class="kh-subcat-grid">
                <article
                  v-for="(sub, index) in subcategoryCards"
                  :key="sub.id"
                  class="kh-subcat"
                  :class="{ 'is-open': isCategoryOpen(sub.id) }"
                  :style="{ '--i': Math.min(index, 8) }"
                >
                  <button
                    type="button"
                    class="kh-subcat__card"
                    :class="{ 'has-image': !!sub.image }"
                    :aria-expanded="isCategoryOpen(sub.id)"
                    @click="toggleCategory(sub.id)"
                  >
                    <div v-if="sub.image" class="kh-subcat__bg" aria-hidden="true">
                      <img :src="sub.image" alt="" loading="lazy" decoding="async">
                      <div class="kh-subcat__bg-filter" />
                    </div>
                    <span v-else class="kh-subcat__accent" aria-hidden="true" />
                    <span class="kh-subcat__info">
                      <strong>{{ sub.name }}</strong>
                      <small>{{ toFa(sub.menus.length) }} آیتم</small>
                    </span>
                    <ChevronDown
                      class="kh-subcat__chevron"
                      :class="{ 'is-open': isCategoryOpen(sub.id) }"
                      size="18"
                    />
                  </button>

                  <div class="kh-subcat__panel" :class="{ 'is-open': isCategoryOpen(sub.id) }">
                    <div class="kh-subcat__panel-inner">
                      <div class="kh-subcat__body">
                        <button
                          v-for="menu in sub.menus"
                          :key="menu.id"
                          type="button"
                          class="kh-menu-item"
                          :class="{ 'kh-menu-item--no-image': !menu.image }"
                          @click="openCustomizer(menu)"
                        >
                          <img
                            v-if="menu.image"
                            :src="menu.image"
                            :alt="menu.name"
                            loading="lazy"
                            decoding="async"
                          >
                          <span class="kh-menu-item__content">
                            <strong>{{ menu.name }}</strong>
                            <small v-if="menu.description">{{ menu.description }}</small>
                          </span>
                          <span class="kh-menu-item__side">
                            <b>{{ formatPrice(menu.price) }}</b>
                            <em v-if="boot.allowOrder">افزودن</em>
                          </span>
                        </button>
                      </div>
                    </div>
                  </div>
                </article>
              </section>

              <section v-else-if="rootCategoryCards.length" class="kh-root-grid">
                <article
                  v-for="(category, index) in rootCategoryCards"
                  :key="category.id"
                  class="kh-root-card"
                  :style="{ '--i': Math.min(index, 10) }"
                >
                  <button
                    type="button"
                    class="kh-root-card__btn"
                    :aria-expanded="isCategoryOpen(category.id)"
                    @click="toggleCategory(category.id)"
                  >
                    <span>
                      <strong>{{ category.name }}</strong>
                      <small>{{ toFa(countMenus(category)) }} آیتم</small>
                    </span>
                    <ChevronDown
                      :class="{ 'is-open': isCategoryOpen(category.id) }"
                      size="18"
                    />
                  </button>

                  <div
                    class="kh-root-card__panel"
                    :class="{ 'is-open': isCategoryOpen(category.id) }"
                  >
                    <div class="kh-root-card__panel-inner">
                      <div class="kh-root-card__body">
                        <template v-for="section in menuSections(category)" :key="section.key">
                          <p v-if="section.title" class="kh-section-label">{{ section.title }}</p>
                          <button
                            v-for="menu in section.menus"
                            :key="menu.id"
                            type="button"
                            class="kh-menu-item"
                            :class="{ 'kh-menu-item--no-image': !menu.image }"
                            @click="openCustomizer(menu)"
                          >
                            <img
                              v-if="menu.image"
                              :src="menu.image"
                              :alt="menu.name"
                              loading="lazy"
                              decoding="async"
                            >
                            <span class="kh-menu-item__content">
                              <strong>{{ menu.name }}</strong>
                              <small v-if="menu.description">{{ menu.description }}</small>
                            </span>
                            <span class="kh-menu-item__side">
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

              <section v-else-if="directMenuItems.length" class="kh-items-list">
                <button
                  v-for="menu in directMenuItems"
                  :key="menu.id"
                  type="button"
                  class="kh-menu-item"
                  :class="{ 'kh-menu-item--no-image': !menu.image }"
                  @click="openCustomizer(menu)"
                >
                  <img
                    v-if="menu.image"
                    :src="menu.image"
                    :alt="menu.name"
                    loading="lazy"
                    decoding="async"
                  >
                  <span class="kh-menu-item__content">
                    <strong>{{ menu.name }}</strong>
                    <small v-if="menu.description">{{ menu.description }}</small>
                  </span>
                  <span class="kh-menu-item__side">
                    <b>{{ formatPrice(menu.price) }}</b>
                    <em v-if="boot.allowOrder">افزودن</em>
                  </span>
                </button>
              </section>

              <div v-if="!hasMenuContent" class="kh-state-card">
                {{ searchQuery ? 'نتیجه‌ای برای جستجوی شما پیدا نشد.' : 'هنوز آیتمی برای نمایش وجود ندارد.' }}
              </div>
            </template>
          </main>
        </section>
      </Transition>
    </div>

    <Transition name="kh-slide-up">
      <button
        v-if="showCartBar"
        type="button"
        class="kh-cart-float"
        @click="checkoutOpen = true"
      >
        <span>
          <ShoppingBag size="20" />
          <i>{{ toFa(cart.itemCount.value) }}</i>
        </span>
        <strong>سبد خرید</strong>
        <em>{{ formatPrice(cart.subtotal.value) }}</em>
      </button>
    </Transition>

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

    <Transition name="kh-sheet">
      <div
        v-if="waiterOpen"
        class="kh-waiter-overlay"
        @click.self="waiterOpen = false"
      >
        <div class="kh-waiter-sheet" role="dialog" aria-labelledby="kh-waiter-title">
          <header>
            <div>
              <p>نیاز به کمک دارید؟</p>
              <h3 id="kh-waiter-title">فراخوان گارسون</h3>
            </div>
            <button type="button" aria-label="بستن" @click="waiterOpen = false">×</button>
          </header>

          <label class="kh-form-label">دلیل درخواست</label>
          <div class="kh-reason-grid">
            <button
              v-for="(reason, key) in waiterReasons"
              :key="key"
              type="button"
              class="kh-reason-card"
              :class="{ 'is-selected': waiterReason === key }"
              @click="waiterReason = key"
            >
              <strong>{{ reason.label }}</strong>
              <small>{{ reason.description }}</small>
            </button>
          </div>

          <template v-if="tableLocked">
            <span class="kh-form-label">میز شما</span>
            <p class="kh-table-locked">میز شما: <strong>{{ lockedTableLabel }}</strong></p>
          </template>
          <template v-else-if="!seatingLoaded">
            <span class="kh-form-label">میز شما</span>
            <p class="kh-field-hint">در حال بارگذاری میزها…</p>
          </template>
          <template v-else-if="useSeatingPicker">
            <label class="kh-form-label" for="kh-waiter-table">میز شما</label>
            <select
              id="kh-waiter-table"
              v-model="waiterTableId"
              class="kh-input kh-select"
            >
              <option value="" disabled>میز را انتخاب کنید</option>
              <option
                v-for="row in seatingTables"
                :key="row.id"
                :value="String(row.id)"
              >
                {{ seatingLabel(row) }}
              </option>
            </select>
            <p class="kh-field-hint">از میزهای ثبت‌شده انتخاب کنید.</p>
          </template>
          <template v-else>
            <label class="kh-form-label" for="kh-waiter-table">شماره میز</label>
            <input
              id="kh-waiter-table"
              v-model="waiterTable"
              class="kh-input"
              type="text"
              inputmode="numeric"
              placeholder="مثلاً ۱۲"
            >
          </template>

          <label class="kh-form-label" for="kh-waiter-note">توضیح (اختیاری)</label>
          <textarea
            id="kh-waiter-note"
            v-model="waiterNote"
            class="kh-textarea"
            rows="3"
            maxlength="500"
            placeholder="مثلاً لطفاً آب و دستمال بیاورید..."
          />

          <p v-if="waiterMessage" class="kh-waiter-message" :class="{ 'is-error': waiterError }">
            {{ waiterMessage }}
          </p>

          <button
            type="button"
            class="kh-start-btn kh-submit-btn"
            :disabled="waiterSubmitting"
            @click="submitWaiterCall"
          >
            {{ waiterSubmitting ? 'در حال ارسال...' : 'ارسال درخواست' }}
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Bell, ChevronDown, Search, ShoppingBag } from '@lucide/vue';
import { readMenuBoot, getApiBase } from '../../composables/useMenuBootstrap';
import { useMenuBrandLogo } from '../../composables/useMenuBrandLogo';
import { useMenuSeatingTables } from '../../composables/useMenuSeatingTables';
import { useMenuCart } from '../../composables/useMenuCart';
import { useMenuPricing } from '../../composables/useMenuPricing';
import { useOrderApi } from '../../composables/useOrderApi';
import { menuItemMatchesQuery, normalizeSearchText } from '../../utils/menuItemSearch';
import ProductDetailModal from './ProductDetailModal.vue';
import CartDrawer from './CartDrawer.vue';

const boot = readMenuBoot();
const cart = useMenuCart(boot.restaurantId);
const { postForm } = useOrderApi();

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
const searchQuery = ref('');

const {
  tables: seatingTables,
  loaded: seatingLoaded,
  usePicker: useSeatingPicker,
  load: loadSeating,
  labelOf: seatingLabel,
} = useMenuSeatingTables();

const waiterOpen = ref(false);
const waiterReason = ref('help_order');
const waiterTable = ref(boot.lockedTable || '');
const waiterTableId = ref('');
const waiterNote = ref('');
const waiterSubmitting = ref(false);
const waiterMessage = ref('');
const waiterError = ref(false);

let logoSettleTimer = null;
let reducedMotionQuery = null;
let onMotionChange = null;
let onVisibilityChange = null;

const { formatPrice } = useMenuPricing(currency);

const normalizedSearch = computed(() => normalizeSearch(searchQuery.value));
const brandLogoUrl = useMenuBrandLogo(boot);
const restaurantTitle = computed(() => String(boot.restaurantTitle || '').trim());
const restaurantInitial = computed(() => (restaurantTitle.value || 'کهن').charAt(0));
const waiterReasons = computed(() => boot.waiterCallReasons || {});
const tableLocked = computed(() => Boolean(boot.lockedTable || boot.lockedTableId));
const selectedSeatingTable = computed(() => seatingTables.value.find(
  (row) => String(row.id) === String(waiterTableId.value),
) || null);
const lockedTableLabel = computed(() => {
  if (boot.lockedTableId != null && String(boot.lockedTableId).trim() !== '') {
    const matched = seatingTables.value.find((row) => String(row.id) === String(boot.lockedTableId));
    if (matched) return seatingLabel(matched);
  }
  return String(boot.lockedTable || boot.lockedTableId || '—');
});

const showCartBar = computed(() => (
  !showWelcome.value
  && boot.allowOrder
  && cart.itemCount.value > 0
  && !customizerOpen.value
  && !checkoutOpen.value
  && !waiterOpen.value
));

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
  const cards = (filtered.subcategories || [])
    .filter((sub) => sub.menus?.length)
    .map((sub) => ({
      id: sub.id,
      name: sub.name,
      image: sub.image || null,
      menus: sub.menus || [],
    }));

  // Items attached directly to the root category (not a subcategory)
  if (filtered.menus?.length) {
    cards.push({
      id: filtered.id,
      name: cards.length ? 'سایر آیتم‌ها' : (filtered.name || 'منو'),
      image: null,
      menus: filtered.menus,
    });
  }

  return cards;
});

const directMenuItems = computed(() => {
  if (categories.value.length !== 1) return [];
  // Prefer subcategoryCards when the single root has children (includes root-level menus)
  if ((categories.value[0].subcategories || []).length > 0) return [];

  const filtered = filterCategory(categories.value[0]);
  return filtered.menus || [];
});

const rootCategoryCards = computed(() => (
  shouldFlattenRoot.value ? [] : visibleCategories.value
));

const hasMenuContent = computed(() => (
  subcategoryCards.value.length > 0
  || directMenuItems.value.length > 0
  || rootCategoryCards.value.length > 0
));

const toFa = (value) => Number(value || 0).toLocaleString('fa-IR');

const countMenus = (category) => menuSections(category)
  .reduce((sum, section) => sum + (section.menus?.length || 0), 0);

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
  if (list.length > 1) return null;
  if (list.length === 1 && (list[0].subcategories || []).length) {
    return null;
  }
  const first = list.find((category) => menuSections(category).some((section) => section.menus.length));
  return first?.id ?? null;
};

const toggleCategory = (id) => {
  const willOpen = !openCategories.value[id];
  if (willOpen && (shouldFlattenRoot.value || visibleCategories.value.length > 1)) {
    openCategories.value = { [id]: true };
    return;
  }
  openCategories.value = { ...openCategories.value, [id]: willOpen };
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

const applyDefaultTableSelection = () => {
  if (boot.lockedTableId != null && String(boot.lockedTableId).trim() !== '') {
    const matched = seatingTables.value.find((row) => String(row.id) === String(boot.lockedTableId));
    if (matched) {
      waiterTableId.value = String(matched.id);
      return;
    }
  }
  if (!waiterTableId.value && seatingTables.value.length === 1) {
    waiterTableId.value = String(seatingTables.value[0].id);
  }
};

const openWaiterSheet = async () => {
  waiterMessage.value = '';
  waiterError.value = false;
  if (boot.lockedTable) waiterTable.value = boot.lockedTable;
  await loadSeating();
  applyDefaultTableSelection();
  waiterOpen.value = true;
};

const submitWaiterCall = async () => {
  if (!boot.routes?.callWaiter) return;
  if (!waiterReason.value) {
    waiterError.value = true;
    waiterMessage.value = 'لطفاً دلیل درخواست را انتخاب کنید.';
    return;
  }
  if (!tableLocked.value && useSeatingPicker.value && !selectedSeatingTable.value) {
    waiterError.value = true;
    waiterMessage.value = 'لطفاً میز را انتخاب کنید.';
    return;
  }
  if (!tableLocked.value && !useSeatingPicker.value && !String(waiterTable.value || '').trim()) {
    waiterError.value = true;
    waiterMessage.value = 'شماره میز را وارد کنید.';
    return;
  }

  waiterSubmitting.value = true;
  waiterMessage.value = '';
  waiterError.value = false;

  try {
    const picked = selectedSeatingTable.value;
    const data = await postForm(boot.routes.callWaiter, {
      reason: waiterReason.value,
      note: waiterNote.value,
      table: tableLocked.value
        ? (lockedTableLabel.value || boot.lockedTable || '')
        : (useSeatingPicker.value ? seatingLabel(picked) : waiterTable.value),
      table_id: tableLocked.value
        ? (boot.lockedTableId || '')
        : (useSeatingPicker.value ? (picked?.id || '') : ''),
      source: 'menu',
    });

    if (!data?.success) {
      waiterError.value = true;
      waiterMessage.value = data?.message || 'ارسال درخواست ناموفق بود.';
      return;
    }

    waiterMessage.value = data.message || 'گارسون به زودی سر میز شما می‌آید.';
    waiterNote.value = '';
    window.setTimeout(() => {
      waiterOpen.value = false;
      waiterMessage.value = '';
    }, 1600);
  } catch (error) {
    waiterError.value = true;
    waiterMessage.value = error.message || 'خطا در ارسال درخواست.';
  } finally {
    waiterSubmitting.value = false;
  }
};

const scheduleLogoSettle = () => {
  if (logoSettleTimer) window.clearTimeout(logoSettleTimer);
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
  document.documentElement.classList.toggle('kh-motion-paused', document.hidden);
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
      if (reducedMotionQuery.matches) logoSettled.value = true;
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
  document.documentElement.classList.remove('kh-motion-paused');
  if (reducedMotionQuery && onMotionChange) {
    if (typeof reducedMotionQuery.removeEventListener === 'function') {
      reducedMotionQuery.removeEventListener('change', onMotionChange);
    } else if (typeof reducedMotionQuery.removeListener === 'function') {
      reducedMotionQuery.removeListener(onMotionChange);
    }
  }
});
</script>
