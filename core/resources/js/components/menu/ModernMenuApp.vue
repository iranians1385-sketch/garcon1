<template>
  <OrderLayout
    :direction="boot.direction"
    :brand-title="restaurant?.title || boot.restaurantTitle || ' '"
    :show-chrome="!loading && !loadError && step !== 'welcome'"
    :show-steps="false"
    :loading="loading"
    :error="loadError"
    :is-dark="isDark"
    :has-cart="boot.allowOrder && cart.itemCount.value > 0"
    @toggle-theme="toggleTheme"
    @retry="loadMenu"
  >
    <template #chrome>
      <MenuHeader
        :is-dark="isDark"
        :table-label="tableLabel"
        :menu-open="navOpen"
        @toggle-theme="toggleTheme"
        @open-menu="openNav('about')"
      />
    </template>

    <Transition name="mm-step" mode="out-in">
      <MenuWelcomeStep
        v-if="step === 'welcome'"
        key="welcome"
        :restaurant="restaurant"
        :labels="labels"
        :showcase-count="categories.length"
        :allow-order="boot.allowOrder"
        :is-dark="isDark"
        :logo-url="themeLogoUrl"
        @toggle-theme="toggleTheme"
      />
      <MenuBrowseStep
        v-else-if="step === 'browse'"
        key="browse"
        :restaurant-name="restaurant?.title || ''"
        :categories="categories"
        :active-category-id="activeCategoryId"
        :menu-profile="menuProfile"
        :search-query="search.query.value"
        :search-active="search.isActive.value"
        :matched-items="search.matchedItems.value"
        :allow-order="boot.allowOrder"
        :format-price="formatPrice"
        suggestions-variant="editorial"
        @update:search-query="search.query.value = $event"
        @update:active-category-id="activeCategoryId = $event"
        @select="openCustomizer"
        @add="openCustomizer"
      />
    </Transition>

    <div
      v-if="step === 'welcome'"
      class="mm-cta-bar mm-cta-bar--welcome"
    >
      <div class="mm-cta-bar__inner">
        <button type="button" class="mm-cta-btn mm-cta-btn--primary" @click="onStartOrder">
          {{ labels.start }}
        </button>
      </div>
    </div>

    <MenuDockFooter
      v-if="step === 'browse'"
      :allow-order="boot.allowOrder"
      :allow-call-waiter="canCallWaiter"
      :count="cart.itemCount.value"
      :total="cart.subtotal.value"
      :format-price="formatPrice"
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
      :brand-logo-url="themeLogoUrl"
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

    <MenuThemeEditor
      v-if="boot.paletteEditor && boot.paletteSaveUrl"
      :palette="boot.themePalette"
      :save-url="boot.paletteSaveUrl"
      :return-url="boot.paletteReturnUrl"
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
  </OrderLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { readMenuBoot, getApiBase } from '../../composables/useMenuBootstrap';
import { useMenuCart } from '../../composables/useMenuCart';
import { useMenuPricing } from '../../composables/useMenuPricing';
import { useMenuTheme } from '../../composables/useMenuTheme';
import { useMenuSearch } from '../../composables/useMenuSearch';
import OrderLayout from './OrderLayout.vue';
import MenuHeader from './MenuHeader.vue';
import MenuNavSheet from './MenuNavSheet.vue';
import MenuWelcomeStep from './MenuWelcomeStep.vue';
import MenuBrowseStep from './MenuBrowseStep.vue';
import MenuWaiterSheet from './MenuWaiterSheet.vue';
import MenuDockFooter from './MenuDockFooter.vue';
import ProductDetailModal from './ProductDetailModal.vue';
import CartDrawer from './CartDrawer.vue';
import MenuThemeEditor from './MenuThemeEditor.vue';

const boot = readMenuBoot();
const cart = useMenuCart(boot.restaurantId);
const { isDark, toggleTheme } = useMenuTheme();

const loading = ref(true);
const loadError = ref(null);
const restaurant = ref(null);
const categories = ref([]);
const menuProfile = ref({
  business_type: null,
  customer_dashboard_label: 'دسته‌بندی',
  customer_skip_dashboard: false,
});
const currency = ref({ sign: window.CURRENCY_SIGN || '', position: 'before' });
const step = ref('welcome');
const activeCategoryId = ref(null);
const customizerOpen = ref(false);
const customizerMenu = ref(null);
const checkoutOpen = ref(false);
const navOpen = ref(false);
const waiterOpen = ref(false);

/** Hand + sheet when restaurant enabled call-waiter AND route is present. */
const canCallWaiter = computed(() => Boolean(boot.allowCallWaiter && boot.routes?.callWaiter));
const navPanel = ref('about');

const { formatPrice } = useMenuPricing(currency);
const search = useMenuSearch(categories);

const labels = computed(() => ({
  loading: 'در حال بارگذاری منو…',
  dashboard: menuProfile.value.customer_dashboard_label || 'دسته‌بندی',
  hours: 'ساعات کاری',
  address: 'آدرس',
  phone: 'تماس',
  items: 'قلم',
  viewOrder: 'سبد سفارش',
  start: 'شروع سفارش',
}));

const themeLogoUrl = computed(() => (
  isDark.value
    ? (boot.brandLogoDarkUrl || restaurant.value?.mainImage || boot.brandLogoUrl || '')
    : (restaurant.value?.mainImage || boot.brandLogoUrl || '')
));

const tableLabel = computed(() => {
  if (!boot.tableLocked) return '';
  const name = boot.lockedTable ? String(boot.lockedTable).trim() : '';
  const fallback = boot.lockedTableId != null ? String(boot.lockedTableId).trim() : '';
  const raw = name || fallback;
  if (!raw) return '';
  return raw.startsWith('میز') ? raw : `میز ${raw}`;
});

const openNav = (panel = 'about') => {
  navPanel.value = panel;
  navOpen.value = true;
};

const loadMenu = async () => {
  loading.value = true;
  loadError.value = null;
  try {
    const base = getApiBase();
    const response = await fetch(`${base}/api/menu/${encodeURIComponent(boot.slug)}`);
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    const result = await response.json();
    if (!result.success) throw new Error(result.message || 'خطا در دریافت منو');

    restaurant.value = result.data.restaurant;
    categories.value = result.data.categories || [];
    menuProfile.value = result.data.menu_profile || menuProfile.value;
    currency.value = result.data.currency || currency.value;
  } catch (err) {
    loadError.value = err.message || 'خطا در بارگذاری';
  } finally {
    loading.value = false;
  }
};

const onStartOrder = () => {
  search.clear();
  activeCategoryId.value = categories.value[0]?.id ?? null;
  step.value = 'browse';
};

const openCustomizer = (menu) => {
  if (!boot.allowOrder) return;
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

onMounted(() => {
  loadMenu();
});
</script>
