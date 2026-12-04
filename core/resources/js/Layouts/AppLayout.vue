<template>
  <div class="app-shell" dir="rtl" :data-theme="theme" :class="{ 'has-sms-banner': showSmsLowBanner || showSmsCreditBanner, 'assist-owner-mode': assistMode }">
    <svg class="glass-surface__filter" aria-hidden="true" focusable="false">
      <defs>
        <filter id="app-glass-filter" x="-8%" y="-8%" width="116%" height="116%" color-interpolation-filters="sRGB">
          <feTurbulence type="fractalNoise" baseFrequency="0.01 0.01" numOctaves="2" seed="3" result="noise" />
          <feGaussianBlur in="noise" stdDeviation="1.6" result="softNoise" />
          <feDisplacementMap in="SourceGraphic" in2="softNoise" scale="18" xChannelSelector="R" yChannelSelector="G" />
        </filter>
      </defs>
    </svg>

    <header class="app-header">
      <div class="header-brand">
        <img v-if="!logoFailed" class="brand-logo" :src="brandLogoUrl" alt="Garcon" @error="onLogoError" />
        <div v-else class="brand-logo-fallback">G</div>
      </div>

      <div class="header-actions">
        <div
          ref="profileMenuRef"
          class="profile-hub"
          :class="{
            open: isProfileOpen,
            'has-sms': !assistMode && canSeeSmsCredit && smsCredit,
            low: !assistMode && canSeeSmsCredit && smsCredit?.low,
            empty: !assistMode && canSeeSmsCredit && smsCredit?.depleted,
          }"
        >
          <Link
            v-if="!assistMode && canSeeSmsCredit && smsCredit"
            :href="route('sms-credit.index')"
            class="profile-hub-sms"
            :title="smsCredit.depleted ? 'اعتبار پیامکی تمام شده' : (smsCredit.low ? 'موجودی پیامک کم است' : 'اعتبار پیامکی')"
          >
            <span class="profile-hub-sms-icon" aria-hidden="true">
              <i class="bx bx-message-detail"></i>
            </span>
            <span class="profile-hub-sms-copy">
              <strong>{{ formatSmsBalance(smsCredit.balance) }}</strong>
              <small>پیامک</small>
            </span>
          </Link>

          <button
            type="button"
            class="profile-hub-trigger"
            :class="{ open: isProfileOpen }"
            :aria-expanded="isProfileOpen"
            aria-haspopup="true"
            aria-label="منوی حساب کاربری"
            @click.stop="isProfileOpen = !isProfileOpen"
          >
            <i class="bx bx-chevron-down profile-hub-chevron"></i>
            <span class="profile-hub-avatar-wrap">
              <img
                v-if="!profileImageFailed"
                class="profile-hub-avatar profile-hub-avatar-image"
                :src="profileImageUrl"
                :alt="userName"
                @error="onProfileImageError"
              />
              <span v-else class="profile-hub-avatar">{{ userInitials }}</span>
              <span
                v-if="!assistMode && canSeeSmsCredit && smsCredit && (smsCredit.low || smsCredit.depleted)"
                class="profile-hub-status-dot"
                aria-hidden="true"
              ></span>
            </span>
          </button>

          <Transition name="profile-drop">
            <div v-if="isProfileOpen" class="profile-dropdown">
              <div class="profile-dropdown-head">
                <span class="profile-avatar-wrap">
                  <img
                    v-if="!profileImageFailed"
                    class="profile-avatar small profile-avatar-image"
                    :src="profileImageUrl"
                    :alt="userName"
                    @error="onProfileImageError"
                  />
                  <span v-else class="profile-avatar small">{{ userInitials }}</span>
                </span>
                <div class="profile-dropdown-identity">
                  <strong>{{ userName }}</strong>
                </div>
              </div>

              <div class="profile-dropdown-widgets">
                <Link
                  v-if="!assistMode && canSeeSmsCredit && smsCredit"
                  :href="route('sms-credit.index')"
                  class="profile-widget profile-widget--sms"
                  :class="{ empty: smsCredit.depleted, low: smsCredit.low }"
                  @click="isProfileOpen = false"
                >
                  <span class="profile-widget-icon"><i class="bx bx-message-detail"></i></span>
                  <span class="profile-widget-copy">
                    <span class="profile-widget-label">اعتبار پیامکی</span>
                    <strong>{{ formatSmsBalance(smsCredit.balance) }}</strong>
                  </span>
                </Link>

                <div class="profile-theme-row">
                  <span class="profile-theme-label">تم نمایش</span>
                  <div class="theme-segment" role="group" aria-label="انتخاب تم">
                    <button
                      type="button"
                      class="theme-segment-btn"
                      :class="{ active: theme === 'light' }"
                      aria-label="لایت مود"
                      title="روشن"
                      @click="setTheme('light')"
                    >
                      <i class="bx bx-sun"></i>
                    </button>
                    <button
                      type="button"
                      class="theme-segment-btn"
                      :class="{ active: theme === 'dark' }"
                      aria-label="دارک مود"
                      title="تاریک"
                      @click="setTheme('dark')"
                    >
                      <i class="bx bx-moon"></i>
                    </button>
                  </div>
                </div>
              </div>

              <div class="profile-dropdown-divider"></div>

              <nav class="profile-dropdown-menu" aria-label="منوی پروفایل">
                <Link v-if="!assistMode" :href="route('settings')" @click="isProfileOpen = false">
                  <span class="profile-menu-icon"><i class="bx bx-cog"></i></span>
                  <span>تنظیمات</span>
                </Link>
                <a
                  v-else
                  href="#"
                  @click.prevent="notifyAssistAccessDenied('تنظیمات حساب')"
                >
                  <span class="profile-menu-icon"><i class="bx bx-cog"></i></span>
                  <span>تنظیمات حساب</span>
                  <i class="bx bx-lock-alt" aria-hidden="true"></i>
                </a>
                <Link v-if="!assistMode && !isNativeApp" :href="route('app.download')" @click="isProfileOpen = false">
                  <span class="profile-menu-icon"><i class="bx bx-mobile-alt"></i></span>
                  <span>دانلود اپ موبایل</span>
                </Link>
                <a :href="route('logout')" class="profile-menu-logout" @click.prevent="logout">
                  <span class="profile-menu-icon"><i class="bx bx-log-out"></i></span>
                  <span>خروج از حساب</span>
                </a>
              </nav>
            </div>
          </Transition>
        </div>
      </div>
    </header>

    <nav v-if="!assistMode" class="top-nav" aria-label="ناوبری اصلی">
      <div ref="topNavTrackRef" class="top-nav__track">
      <Link
        v-if="canSeeDashboard"
        :href="route('dashboard')"
        :class="{ active: isNavActive('dashboard') }"
      >
        <i class="bx bx-home-alt"></i>
        <span>داشبورد</span>
      </Link>
      <Link
        v-if="canSeeRestaurants"
        :href="route('venues.index')"
        :class="{ active: isNavActive('venues') }"
      >
        <i class="bx bx-store-alt"></i>
        <span>مجموعه‌ها</span>
      </Link>
      <Link
        v-if="canSeeGarcon"
        :href="route('garcon.floor')"
        :class="{ active: isNavActive('garcon') }"
      >
        <i class="bx bx-restaurant"></i>
        <span>پنل گارسون</span>
      </Link>
      <Link
        v-if="canSeeOrders && !isWaiterUser"
        :href="route('venues.orders')"
        :class="{ active: isNavActive('orders') }"
      >
        <i class="bx bx-receipt"></i>
        <span>سفارش‌ها</span>
      </Link>
      <Link
        v-if="canSeeOpenAccounts"
        :href="route('open-accounts.index')"
        :class="{ active: isNavActive('openAccounts') }"
      >
        <i class="bx bx-book-open"></i>
        <span>حساب‌های باز</span>
      </Link>
      <Link
        v-if="canSeeTransactions"
        :href="route('transactions')"
        :class="{ active: isNavActive('transactions') }"
      >
        <i class="bx bx-wallet"></i>
        <span>تراکنش‌ها</span>
      </Link>
      <Link
        v-if="canSeeSalesBoost"
        :href="route('sales-boost.index')"
        :class="{ active: isNavActive('salesBoost') }"
      >
        <i class="bx bx-rocket"></i>
        <span>افزایش فروش</span>
      </Link>
      <Link
        v-if="canSeeReports"
        :href="route('reports.sales')"
        :class="{ active: isNavActive('reports') }"
      >
        <i class="bx bx-line-chart"></i>
        <span>گزارش فروش</span>
      </Link>
      <Link
        v-if="canSeeLoyalty"
        :href="route('loyalty.dashboard')"
        :class="{ active: isNavActive('loyalty') }"
      >
        <i class="bx bx-trophy"></i>
        <span>باشگاه مشتریان</span>
      </Link>
      <Link
        v-if="canSeeSmsCredit"
        :href="route('sms-credit.index')"
        :class="{ active: isNavActive('smsCredit') }"
      >
        <i class="bx bx-message-detail"></i>
        <span>اعتبار پیامکی</span>
      </Link>
      <Link
        v-if="canSeeInventory"
        :href="route('inventory.select')"
        :class="{ active: isNavActive('inventory') }"
      >
        <i class="bx bx-package"></i>
        <span>انبارداری</span>
      </Link>
      <Link
        v-if="canSeeAccountants"
        :href="route('accountants.index')"
        :class="{ active: isNavActive('accountants') }"
      >
        <i class="bx bx-group"></i>
        <span>مدیریت دسترسی</span>
      </Link>
      </div>
    </nav>

    <nav v-else class="top-nav assist-top-nav" aria-label="ناوبری پنل مالک با دسترسی همراهی">
      <div ref="topNavTrackRef" class="top-nav__track">
        <template v-for="item in assistNavItems" :key="item.key">
          <Link
            v-if="!item.locked"
            :href="item.href"
            :class="{ active: isAssistNavActive(item.key) }"
          >
            <i :class="item.icon" aria-hidden="true"></i>
            <span>{{ item.label }}</span>
          </Link>
          <button
            v-else
            type="button"
            class="assist-nav-button"
            :title="`دسترسی محدود: ${item.label}`"
            @click="notifyAssistAccessDenied(item.label)"
          >
            <i :class="item.icon" aria-hidden="true"></i>
            <span>{{ item.label }}</span>
            <i class="bx bx-lock-alt assist-nav-lock" aria-hidden="true"></i>
          </button>
        </template>
      </div>
    </nav>

    <Transition name="assist-notice">
      <div v-if="assistAccessNotice" class="assist-access-notice" role="alert" aria-live="assertive">
        <i class="bx bx-shield-x" aria-hidden="true"></i>
        <span>{{ assistAccessNotice }}</span>
        <button type="button" aria-label="بستن اعلان دسترسی" @click="clearAssistAccessNotice">
          <i class="bx bx-x" aria-hidden="true"></i>
        </button>
      </div>
    </Transition>

    <div class="app-body">
      <main class="app-main">
        <Transition name="page-fade" mode="out-in">
          <div :key="pageTransitionKey" class="app-page-frame">
            <slot />
          </div>
        </Transition>
      </main>
    </div>

    <WaiterCallsPanel
      v-if="!assistMode && allowCallWaiter && waiterCalls.length"
      :calls="waiterCalls"
      :resolving-id="resolvingWaiterCallId"
      @resolve="handleResolveWaiterCall"
    />

    <Link
      v-if="!assistMode && showVenueSetupBanner && venueSetupReminder?.href"
      :href="venueSetupReminder.href"
      class="sms-credit-banner venue-setup-banner"
      role="status"
    >
      <i class="bx bx-rocket sms-credit-banner-icon" aria-hidden="true"></i>
      <div class="sms-credit-banner-copy">
        <strong>
          {{ venueSetupReminder.next_title
            ? `گام بعدی «${venueSetupReminder.title}»: ${venueSetupReminder.next_title}`
            : `راه‌اندازی «${venueSetupReminder.title}» را ادامه دهید` }}
        </strong>
        <p>
          {{ venueSetupReminder.summary
            || `${formatSmsBalance(venueSetupReminder.percent)}٪ تکمیل شده` }}
          <template v-if="venueSetupReminder.cta"> — {{ venueSetupReminder.cta }}</template>
        </p>
      </div>
      <i class="bx bx-chevron-left sms-credit-banner-chevron" aria-hidden="true"></i>
      <button type="button" class="sms-credit-banner-close" aria-label="بستن" @click.prevent.stop="dismissVenueSetupBanner">×</button>
    </Link>

    <Link
      v-if="!assistMode && showSmsLowBanner && smsCreditRechargeUrl"
      :href="smsCreditRechargeUrl"
      class="sms-credit-banner sms-credit-banner--low"
      role="status"
    >
      <i class="bx bx-message-detail sms-credit-banner-icon" aria-hidden="true"></i>
      <div class="sms-credit-banner-copy">
        <strong>موجودی پیامک کم است</strong>
        <p>{{ formatSmsBalance(smsCredit?.balance) }} پیامک باقی مانده — برای شارژ اینجا بزنید.</p>
      </div>
      <i class="bx bx-chevron-left sms-credit-banner-chevron" aria-hidden="true"></i>
      <button type="button" class="sms-credit-banner-close" aria-label="بستن" @click.prevent.stop="dismissSmsLowBanner">×</button>
    </Link>

    <Link
      v-if="!assistMode && showSmsCreditBanner && smsCreditRechargeUrl"
      :href="smsCreditRechargeUrl"
      class="sms-credit-banner"
      role="status"
    >
      <i class="bx bx-message-detail sms-credit-banner-icon" aria-hidden="true"></i>
      <div class="sms-credit-banner-copy">
        <strong>اعتبار پیامکی تمام شده</strong>
        <p>پیامک باشگاه مشتریان ارسال نمی‌شود — برای درخواست شارژ اینجا بزنید.</p>
      </div>
      <i class="bx bx-chevron-left sms-credit-banner-chevron" aria-hidden="true"></i>
      <button type="button" class="sms-credit-banner-close" aria-label="بستن" @click.prevent.stop="dismissSmsCreditBanner">×</button>
    </Link>

    <div
      v-if="!assistMode && pushBanner.visible"
      class="push-banner"
      role="alert"
      @click="openPushTarget"
    >
      <div class="push-banner-icon">🔔</div>
      <div class="push-banner-body">
        <strong>{{ pushBanner.title }}</strong>
        <p>{{ pushBanner.body }}</p>
      </div>
      <button type="button" class="push-banner-close" aria-label="بستن" @click.stop="dismissPushBanner">×</button>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import WaiterCallsPanel from '../components/waiter/WaiterCallsPanel.vue';
import { useOrderAlerts } from '../composables/useOrderAlerts';
import { useWaiterCalls } from '../composables/useWaiterCalls';
import { useAppRoute } from '../composables/useAppRoute';

const page = usePage();
const isProfileOpen = ref(false);
const profileMenuRef = ref(null);
const topNavTrackRef = ref(null);
const logoFailed = ref(false);
const logoCandidateIndex = ref(0);
const profileImageFailed = ref(false);
const profileImageCandidateIndex = ref(0);
const theme = ref('light');
const isNativeApp = ref(false);
const pushBanner = ref({
  visible: false,
  title: '',
  body: '',
  url: '',
});
const smsCreditBannerDismissed = ref(false);
const smsLowBannerDismissed = ref(false);
const venueSetupBannerDismissed = ref(false);
const pollingEnabled = ref(false);
let pushBannerTimer = null;
const appVersion = '1.1.6';
const trimSlashes = (value = '') => String(value).replace(/^\/+|\/+$/g, '');
const joinUrl = (base, path) => {
  const normalizedBase = String(base || '').replace(/\/+$/g, '');
  const normalizedPath = String(path || '').replace(/^\/+/g, '');
  if (!normalizedBase) return `/${normalizedPath}`;
  if (!normalizedPath) return normalizedBase;
  return `${normalizedBase}/${normalizedPath}`;
};

const sharedProps = computed(() => {
  const props = page?.props;
  if (props && typeof props === 'object' && 'value' in props) {
    return props.value || {};
  }
  return props || {};
});

const route = useAppRoute(() => sharedProps.value);
const assistMode = computed(() => sharedProps.value?.assistMode === true);
const assistContext = computed(() => {
  const props = sharedProps.value || {};
  if (props.assistContext) return props.assistContext;

  return {
    cafe: props.cafe || {},
    ownerName: props.ownerName || '',
    prName: props.prName || '',
    restaurantId: props.cafe?.id,
    sessionExpiresAt: props.sessionExpiresAt || null,
    permissions: props.permissions || [],
  };
});
const assistPermissions = computed(() => (
  assistContext.value.permissions || sharedProps.value?.permissions || []
));
const hasAssistPermission = (permission) => assistPermissions.value.includes(permission);
const assistPanelHref = (panel) => {
  const restaurantId = assistContext.value.restaurantId || assistContext.value.cafe?.id;
  if (!restaurantId) return '#';
  return route(`people.assist.panel.${panel}`, { restaurant: restaurantId });
};
const assistNavItems = computed(() => {
  const canSeeOrders = hasAssistPermission('assist.orders.view');
  const canSeeLoyalty = hasAssistPermission('assist.loyalty.view');
  const canSeeInventory = hasAssistPermission('assist.inventory.view') || hasAssistPermission('assist.inventory.manage');
  const canManageStaffRoles = hasAssistPermission('assist.access.roles.manage.limited');
  const restaurantId = assistContext.value.restaurantId || assistContext.value.cafe?.id;

  return [
    { key: 'dashboard', label: 'داشبورد', icon: 'bx bx-home-alt', href: route('dashboard') },
    { key: 'venues', label: 'مجموعه‌ها', icon: 'bx bx-store-alt', href: assistPanelHref('venues') },
    { key: 'garcon', label: 'پنل گارسون', icon: 'bx bx-restaurant', href: assistPanelHref('garcon'), locked: !canSeeOrders },
    { key: 'orders', label: 'سفارش‌ها', icon: 'bx bx-receipt', href: assistPanelHref('orders'), locked: !canSeeOrders },
    { key: 'openAccounts', label: 'حساب‌های باز', icon: 'bx bx-book-open', locked: true },
    { key: 'transactions', label: 'تراکنش‌ها', icon: 'bx bx-wallet', locked: true },
    { key: 'salesBoost', label: 'افزایش فروش', icon: 'bx bx-rocket', locked: true },
    { key: 'reports', label: 'گزارش فروش', icon: 'bx bx-line-chart', locked: true },
    {
      key: 'loyalty',
      label: 'باشگاه مشتریان',
      icon: 'bx bx-trophy',
      href: route('people.assist.loyalty.dashboard', { restaurant: restaurantId }),
      locked: !canSeeLoyalty,
    },
    { key: 'smsCredit', label: 'اعتبار پیامکی', icon: 'bx bx-message-detail', locked: true },
    {
      key: 'inventory',
      label: 'انبارداری',
      icon: 'bx bx-package',
      href: route('people.assist.inventory.index', { restaurant: restaurantId }),
      locked: !canSeeInventory,
    },
    {
      key: 'accountants',
      label: 'مدیریت دسترسی',
      icon: 'bx bx-group',
      href: route('people.assist.access.index', { restaurant: restaurantId }),
      locked: !canManageStaffRoles,
    },
  ];
});
const assistAccessNotice = ref('');
let assistAccessNoticeTimer = null;
const showAssistAccessNotice = (message) => {
  assistAccessNotice.value = message;
  clearTimeout(assistAccessNoticeTimer);
  assistAccessNoticeTimer = setTimeout(() => {
    assistAccessNotice.value = '';
  }, 6000);
};
const notifyAssistAccessDenied = (label) => {
  showAssistAccessNotice(`دسترسی به «${label}» در حالت همراهی محدود است.`);
};
const clearAssistAccessNotice = () => {
  clearTimeout(assistAccessNoticeTimer);
  assistAccessNotice.value = '';
};
const isAssistNavActive = (key) => {
  if (key === 'dashboard') return isNavActive('dashboard');
  if (typeof window === 'undefined') return false;
  const section = new URLSearchParams(window.location.search).get('section');
  const path = window.location.pathname;
  if (key === 'venues') {
    return path.includes('/panel/venues') || isNavActive('venues') || (path.includes('/people/assist/') && (!section || section === 'overview'));
  }
  if (key === 'orders') return path.includes('/panel/orders') || section === 'orders';
  if (key === 'garcon') return path.includes('/panel/garcon') || section === 'tables';
  if (key === 'loyalty') return path.includes('/loyalty');
  if (key === 'inventory') return path.includes('/inventory');
  if (key === 'accountants') return path.includes('/access');
  return false;
};

watch(
  () => sharedProps.value?.flash?.error,
  (message) => {
    if (assistMode.value && typeof message === 'string' && message) {
      showAssistAccessNotice(message);
    }
  },
  { immediate: true }
);

const {
  waiterCalls,
  allowCallWaiter,
  resolvingWaiterCallId,
  resolveWaiterCall,
  startPolling: startWaiterPolling,
  stopPolling: stopWaiterPolling,
} = useWaiterCalls(() => sharedProps.value);

const {
  startPolling: startOrderPolling,
  stopPolling: stopOrderPolling,
  orderTitle,
  orderBody,
} = useOrderAlerts(() => sharedProps.value);
const appBaseUrl = computed(() => {
  const siteUrl = globalThis.siteurl || '';
  if (siteUrl) return String(siteUrl).replace(/\/+$/g, '');
  const ziggyBase = sharedProps.value?.ziggy?.url || '';
  if (ziggyBase) return String(ziggyBase).replace(/\/+$/g, '');
  return window.location.origin;
});
const assetUrl = (path) => {
  const base = appBaseUrl.value;
  const basePath = trimSlashes(new URL(base, window.location.origin).pathname);
  const normalizedPath = String(path || '').replace(/^\/+/g, '');
  if (!basePath) return joinUrl(base, normalizedPath);
  if (normalizedPath.startsWith(`${basePath}/`)) return joinUrl(window.location.origin, normalizedPath);
  return joinUrl(base, normalizedPath);
};

const userName = computed(() => sharedProps.value?.auth?.user?.name || 'کاربر');
const userPermission = computed(() => sharedProps.value?.auth?.user?.permission || '');
const userPermissions = computed(() => sharedProps.value?.auth?.user?.permissions || []);
const legacyPermissionMap = {
  owner: [
    'dashboard.view',
    'restaurants.manage',
    'restaurants.view',
    'restaurants.create',
    'restaurants.edit',
    'restaurants.delete',
    'restaurants.qr.manage',
    'restaurants.journeys.manage',
    'menu.manage',
    'menu.view',
    'menu.category.manage',
    'menu.category.sort',
    'menu.item.manage',
    'menu.item.sort',
    'menu.options.manage',
    'menu.options.sort',
    'menu.image.manage',
    'menu.image.sort',
    'orders.view',
    'orders.history.view',
    'orders.manage',
    'orders.edit',
    'orders.status.manage',
    'orders.delete',
    'orders.call_customer',
    'orders.waiter_calls.manage',
    'transactions.view',
    'settlements.manage',
    'settlements.view',
    'settlements.create',
    'settlements.approve',
    'settlements.delete',
    'reports.sales.view',
    'staff.manage',
    'staff.users.manage',
    'staff.roles.manage',
    'salary.manage',
    'salary.employee',
    'inventory.manage',
    'inventory.view',
    'inventory.ingredients.manage',
    'inventory.stock.manage',
    'inventory.report.view',
    'subscription.manage',
    'sms_credit.manage',
    'sales_boost.manage',
    'loyalty.view',
    'loyalty.manage',
    'loyalty.campaigns',
    'loyalty.sms',
  ],
  accountant: [
    'dashboard.view',
    'transactions.view',
    'settlements.manage',
    'settlements.view',
    'settlements.create',
    'settlements.approve',
    'settlements.delete',
    'reports.sales.view',
    'salary.employee',
  ],
  receiver: [
    'menu.manage',
    'menu.view',
    'menu.category.manage',
    'menu.category.sort',
    'menu.item.manage',
    'menu.item.sort',
    'menu.options.manage',
    'menu.options.sort',
    'menu.image.manage',
    'menu.image.sort',
    'orders.view',
    'orders.history.view',
    'orders.manage',
    'orders.edit',
    'orders.status.manage',
    'orders.delete',
    'orders.call_customer',
    'orders.waiter_calls.manage',
    'salary.employee',
  ],
  waiter: [
    'orders.view',
    'orders.edit',
    'orders.status.manage',
    'orders.call_customer',
    'orders.waiter_calls.manage',
    'salary.employee',
  ],
};
const effectivePermissions = computed(() => {
  if (userPermissions.value.length) return userPermissions.value;
  return legacyPermissionMap[userPermission.value] || [];
});
const can = (permission) => effectivePermissions.value.includes(permission);
const canAny = (permissions) => permissions.some((permission) => can(permission));

const canSeeDashboard = computed(() => can('dashboard.view'));
const canSeeRestaurants = computed(() => canAny([
  'restaurants.manage',
  'restaurants.view',
  'restaurants.create',
  'restaurants.edit',
  'restaurants.delete',
  'restaurants.qr.manage',
  'restaurants.journeys.manage',
  'menu.manage',
  'menu.view',
]));
const isWaiterUser = computed(() => userPermission.value === 'waiter');
const canSeeGarcon = computed(() => canAny([
  'orders.view',
  'orders.status.manage',
  'orders.waiter_calls.manage',
]));
const canSeeOrders = computed(() => canAny([
  'orders.view',
  'orders.history.view',
  'orders.manage',
  'orders.edit',
  'orders.status.manage',
  'orders.delete',
  'orders.call_customer',
  'orders.waiter_calls.manage',
]));
const canSeeOpenAccounts = computed(() => canAny([
  'orders.view',
  'orders.manage',
  'orders.status.manage',
]));
const canSeeTransactions = computed(() => can('transactions.view'));
const canSeeSalesBoost = computed(() => can('sales_boost.manage'));
const canSeeReports = computed(() => can('reports.sales.view'));
const canSeeLoyalty = computed(() => canAny(['loyalty.view', 'loyalty.manage', 'loyalty.campaigns', 'loyalty.sms']));
const canSeeSmsCredit = computed(() => can('sms_credit.manage'));
const canSeeInventory = computed(() => canAny([
  'inventory.manage',
  'inventory.view',
  'inventory.ingredients.manage',
  'inventory.stock.manage',
  'inventory.report.view',
]));
const canSeeAccountants = computed(() => canAny(['staff.manage', 'staff.users.manage', 'staff.roles.manage']));
const smsCredit = computed(() => sharedProps.value?.smsCredit || null);
const venueSetupReminder = computed(() => sharedProps.value?.venueSetupReminder || null);
const smsCreditRechargeUrl = computed(() => smsCredit.value?.rechargeUrl || route('sms-credit.index'));
const formatSmsBalance = (value) => Number(value || 0).toLocaleString('fa-IR');
const showSmsCreditBanner = computed(() => {
  if (assistMode.value || !smsCredit.value?.depleted || !canSeeSmsCredit.value || smsCreditBannerDismissed.value) {
    return false;
  }
  return !isNavActive('smsCredit');
});
const showSmsLowBanner = computed(() => {
  if (assistMode.value || !smsCredit.value?.low || !canSeeSmsCredit.value || smsLowBannerDismissed.value) {
    return false;
  }
  return !isNavActive('smsCredit');
});
const showVenueSetupBanner = computed(() => {
  if (!venueSetupReminder.value || venueSetupBannerDismissed.value) {
    return false;
  }
  return !navPath.value.includes('/setup');
});
const dismissVenueSetupBanner = () => {
  venueSetupBannerDismissed.value = true;
  try {
    localStorage.setItem('venue-setup-reminder-dismissed', String(venueSetupReminder.value?.id || '1'));
  } catch (error) {
    // ignore
  }
};
const dismissSmsCreditBanner = () => {
  smsCreditBannerDismissed.value = true;
  try {
    localStorage.setItem('sms-credit-depleted-dismissed', '1');
  } catch (error) {
    // ignore
  }
};
const dismissSmsLowBanner = () => {
  smsLowBannerDismissed.value = true;
  try {
    localStorage.setItem('sms-credit-low-dismissed', '1');
  } catch (error) {
    // ignore
  }
};
const userInitials = computed(() => {
  const normalized = userName.value.trim();
  if (!normalized) return 'CB';
  return normalized.slice(0, 1).toUpperCase();
});
const profileImageName = computed(() => sharedProps.value?.auth?.user?.image || '');
const profileImageCandidates = computed(() => {
  const imageUrl = sharedProps.value?.auth?.user?.image_url || '';
  const defaultImageUrl = sharedProps.value?.auth?.user?.default_image_url || assetUrl('storage/profile/default_user.png');
  const image = profileImageName.value;
  const candidates = [];
  if (imageUrl) {
    candidates.push(imageUrl);
  }
  if (image) {
    if (image.startsWith('http://') || image.startsWith('https://') || image.startsWith('/')) {
      candidates.push(image.startsWith('/') ? assetUrl(image) : image);
    } else {
      candidates.push(assetUrl(`storage/profile/${image}`));
    }
  }
  candidates.push(defaultImageUrl);
  return candidates;
});
const profileImageUrl = computed(() => {
  return profileImageCandidates.value[profileImageCandidateIndex.value] || '';
});
const logoCandidates = computed(() => {
  const settings = sharedProps.value?.settings || {};
  const explicitLogoUrl = settings.site_admin_logo_url || settings.site_logo_url || settings.site_favicon_url || '';
  const logo = settings.site_admin_logo || settings.site_logo || settings.site_favicon || '';
  if (explicitLogoUrl) {
    return [
      explicitLogoUrl,
      assetUrl(`storage/logo/${logo}`),
      assetUrl(`storage/settings/${logo}`),
      assetUrl(`storage/${logo}`),
      assetUrl('assets/global/img/default/default-image.jpg'),
    ];
  }
  if (!logo) return [assetUrl('assets/global/img/default/default-image.jpg')];

  return [
    assetUrl(`storage/logo/${logo}`),
    assetUrl(`storage/settings/${logo}`),
    assetUrl(`storage/${logo}`),
    logo.startsWith('http://') || logo.startsWith('https://') ? logo : assetUrl(logo),
    assetUrl('assets/global/img/default/default-image.jpg'),
  ];
});

const brandLogoUrl = computed(() => {
  return logoCandidates.value[logoCandidateIndex.value] || assetUrl('assets/global/img/default/default-image.jpg');
});

const currentRouteName = computed(() => {
  return sharedProps.value?.ziggy?.route?.name || '';
});

const currentPath = computed(() => {
  const rawUrl = page.url?.value ?? page.url ?? window.location.pathname ?? '';
  return String(rawUrl).split('?')[0];
});

/** App install path (e.g. "garcon") so nav matchers don't treat the folder as the waiter panel. */
const appBasePath = computed(() => {
  try {
    return trimSlashes(new URL(appBaseUrl.value, window.location.origin).pathname);
  } catch (error) {
    return '';
  }
});

/** Path relative to the app root (strips subdirectory + optional locale). */
const navPath = computed(() => {
  let path = currentPath.value || '/';
  if (!path.startsWith('/')) {
    path = `/${path}`;
  }

  const base = appBasePath.value;
  if (base) {
    const prefix = `/${base}`;
    if (path === prefix) {
      path = '/';
    } else if (path.startsWith(`${prefix}/`)) {
      path = path.slice(prefix.length) || '/';
    }
  }

  // Drop a leading locale segment like /fa/... so /fa/garcon matches the panel route.
  path = path.replace(/^\/(?:fa|en|ar|tr)(?=\/|$)/i, '') || '/';
  return path.startsWith('/') ? path : `/${path}`;
});

const pageTransitionKey = computed(() => {
  const component = page.component?.value ?? page.component ?? '';
  const rawUrl = page.url?.value ?? page.url ?? window.location.pathname ?? '';
  return `${component}:${rawUrl}`;
});

const navMatchers = {
  dashboard: {
    routes: ['dashboard'],
    path: /^\/dashboard(?:\/|$)/,
  },
  venues: {
    routes: ['venues.index', 'venues.create'],
    routePrefix: 'venues.',
    excludeRoutes: ['venues.orders'],
    path: /^\/venues(?:\/|$)/,
  },
  orders: {
    routes: ['venues.orders', 'venues.ordersHistory'],
    path: /^\/orders(?:\/|$)/,
  },
  openAccounts: {
    routes: ['open-accounts.index', 'open-accounts.lookup', 'open-accounts.settle'],
    routePrefix: 'open-accounts.',
    path: /^\/open-accounts(?:\/|$)/,
  },
  garcon: {
    routes: ['garcon.floor', 'garcon.feed'],
    routePrefix: 'garcon.',
    // /garcon, /garcon/{id}, /garcon/{id}/feed — not /garcon/dashboard (install folder).
    path: /(?:^|\/)garcon(?:\/\d+(?:\/feed)?)?\/?$/,
  },
  transactions: {
    routes: ['transactions'],
    path: /^\/transactions(?:\/|$)/,
  },
  salesBoost: {
    routes: ['sales-boost.index', 'sales-boost.create', 'sales-boost.store'],
    routePrefix: 'sales-boost.',
    path: /^\/sales-boost(?:\/|$)/,
  },
  salary: {
    routes: ['salary.index', 'salary.pay'],
    path: /^\/salary(?:\/|$)/,
  },
  salaryEmployee: {
    routes: ['salary.employee', 'salary.settlement.request'],
    path: /^\/salary\/employee(?:\/|$)/,
  },
  reports: {
    routes: ['reports.sales', 'reports.sales.export'],
    routePrefix: 'reports.',
    path: /^\/reports\/sales(?:\/|$)/,
  },
  loyalty: {
    routes: [
      'loyalty.dashboard',
      'loyalty.customers',
      'loyalty.customers.show',
      'loyalty.settings',
      'loyalty.coupons',
      'loyalty.campaigns',
      'loyalty.sms',
    ],
    routePrefix: 'loyalty.',
    path: /^\/loyalty(?:\/|$)/,
  },
  smsCredit: {
    routes: ['sms-credit.index', 'sms-credit.request'],
    routePrefix: 'sms-credit.',
    path: /^\/sms-credit(?:\/|$)/,
  },
  inventory: {
    routes: [
      'inventory.select',
      'inventory.index',
      'inventory.report',
      'inventory.manageMenuIngredients',
    ],
    routePrefix: 'inventory.',
    path: /^\/(?:inventory|restaurant\/\d+\/inventory)(?:\/|$)/,
  },
  accountants: {
    routes: ['accountants.index', 'accountants.create', 'accountants.edit', 'roles.index', 'roles.create', 'roles.edit'],
    routePrefix: 'accountants.',
    path: /^\/(?:accountants|roles)(?:\/|$)/,
  },
};

const isNavActive = (key) => {
  const matcher = navMatchers[key];
  if (!matcher) {
    return false;
  }

  const routeName = currentRouteName.value;
  const path = navPath.value;

  if (routeName) {
    if (matcher.routes?.includes(routeName)) {
      return true;
    }

    if (matcher.routePrefix && routeName.startsWith(matcher.routePrefix)) {
      const excluded = matcher.excludeRoutes?.some((name) => routeName === name || routeName.startsWith(`${name}.`));
      if (!excluded) {
        return true;
      }
    }

    // Named route is known but belongs to another section — don't fall through to path.
    return false;
  }

  return matcher.path.test(path);
};

const submitNativeLogout = (logoutUrl) => {
  const isInvalidUrl = !logoutUrl || logoutUrl === '#' || String(logoutUrl).endsWith('#');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = isInvalidUrl ? '/logout' : logoutUrl;

  const tokenInput = document.createElement('input');
  tokenInput.type = 'hidden';
  tokenInput.name = '_token';
  tokenInput.value = csrfToken || '';
  form.appendChild(tokenInput);

  document.body.appendChild(form);
  form.submit();
};

const logout = () => {
  isProfileOpen.value = false;
  window.dispatchEvent(new CustomEvent('garcon:realtime-stop'));
  submitNativeLogout(route('logout'));
};

const onLogoError = () => {
  const next = logoCandidateIndex.value + 1;
  if (next < logoCandidates.value.length) {
    logoCandidateIndex.value = next;
    return;
  }
  logoFailed.value = true;
};

const onProfileImageError = () => {
  const next = profileImageCandidateIndex.value + 1;
  if (next < profileImageCandidates.value.length) {
    profileImageCandidateIndex.value = next;
    return;
  }
  profileImageFailed.value = true;
};

const handleDocumentClick = (event) => {
  if (!isProfileOpen.value) return;
  const root = profileMenuRef.value;
  if (root && !root.contains(event.target)) {
    isProfileOpen.value = false;
  }
};

const handleResolveWaiterCall = async (call) => {
  await resolveWaiterCall(call);
};

const handleNewOrderAlert = (order) => {
  showPushBanner({
    title: orderTitle(order),
    body: orderBody(order),
    url: order.restaurant_id ? route('venues.orders', { restaurant: order.restaurant_id }) : route('venues.orders'),
    data: {
      type: 'new_order',
      order_id: order.id,
      restaurant_id: order.restaurant_id,
    },
  });
};

const dismissPushBanner = () => {
  pushBanner.value.visible = false;
  if (pushBannerTimer) {
    window.clearTimeout(pushBannerTimer);
    pushBannerTimer = null;
  }
};

const showPushBanner = ({ title, body, url = '', data = {} }) => {
  const sender = data.restaurant_name || data.sender_name || '';
  const displayTitle = sender ? `${title}` : (title || 'سفارش جدید');
  const displayBody = body || '';

  pushBanner.value = {
    visible: true,
    title: displayTitle,
    body: displayBody,
    url: url || data.url || '',
  };

  if (pushBannerTimer) {
    window.clearTimeout(pushBannerTimer);
  }

  pushBannerTimer = window.setTimeout(() => {
    dismissPushBanner();
  }, 8000);
};

const openPushTarget = () => {
  const url = pushBanner.value.url;
  dismissPushBanner();
  if (url) {
    window.location.href = url;
  }
};

const handleEmployeePush = (event) => {
  const detail = event.detail || {};
  showPushBanner({
    title: detail.title,
    body: detail.body,
    url: detail.data?.url || '',
    data: detail.data || {},
  });
};

const knownWaiterCallIds = new Set();
let waiterCallsSeeded = false;

watch(waiterCalls, (calls = []) => {
  if (!Array.isArray(calls)) {
    return;
  }

  if (!waiterCallsSeeded) {
    calls.forEach((call) => knownWaiterCallIds.add(call.id));
    waiterCallsSeeded = true;
    return;
  }

  calls.forEach((call) => {
    if (!call?.id || knownWaiterCallIds.has(call.id)) {
      return;
    }

    knownWaiterCallIds.add(call.id);
    showPushBanner({
      title: 'فراخوان گارسون',
      body: `میز ${call.table_no}${call.reason_label ? ` · ${call.reason_label}` : ''}`,
      url: call.restaurant_id ? route('venues.orders', { restaurant: call.restaurant_id }) : route('venues.orders'),
      data: {
        type: 'waiter_call',
        waiter_call_id: call.id,
        restaurant_id: call.restaurant_id,
      },
    });
  });
});

const scrollActiveNavIntoView = () => {
  const track = topNavTrackRef.value;
  if (!track) return;
  const active = track.querySelector('a.active');
  if (active) {
    active.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
  }
};

watch(() => smsCredit.value?.depleted, (depleted) => {
  if (!depleted) {
    smsCreditBannerDismissed.value = false;
    try {
      localStorage.removeItem('sms-credit-depleted-dismissed');
    } catch (error) {
      // ignore
    }
  }
});

watch(() => smsCredit.value?.low, (low) => {
  if (!low) {
    smsLowBannerDismissed.value = false;
    try {
      localStorage.removeItem('sms-credit-low-dismissed');
    } catch (error) {
      // ignore
    }
  }
});

watch(() => page.url?.value ?? page.url, () => {
  nextTick(scrollActiveNavIntoView);
});

onMounted(() => {
  try {
    smsCreditBannerDismissed.value = localStorage.getItem('sms-credit-depleted-dismissed') === '1';
    smsLowBannerDismissed.value = localStorage.getItem('sms-credit-low-dismissed') === '1';
    const dismissedVenueId = localStorage.getItem('venue-setup-reminder-dismissed');
    if (dismissedVenueId && venueSetupReminder.value?.id) {
      venueSetupBannerDismissed.value = String(venueSetupReminder.value.id) === dismissedVenueId;
    }
  } catch (error) {
    smsCreditBannerDismissed.value = false;
    smsLowBannerDismissed.value = false;
  }
  const neutralizeLegacyLayout = () => {
    const root = document.documentElement;
    const body = document.body;
    root.classList.add('layout-without-menu');
    body.classList.add('layout-without-menu');
    root.classList.remove(
      'layout-menu-fixed',
      'layout-menu-fixed-offcanvas',
      'layout-menu-expanded',
      'layout-menu-offcanvas',
      'mm-opening',
      'mm-opened',
      'mm-blocking',
    );
    body.querySelectorAll('#layout-menu, .layout-menu, .dashboard-sidebar').forEach((node) => {
      node.remove();
    });
  };
  neutralizeLegacyLayout();
  window.setTimeout(neutralizeLegacyLayout, 0);
  window.setTimeout(neutralizeLegacyLayout, 300);

  const isCapacitorShell = document.body.classList.contains('capacitor-app')
    || document.documentElement.classList.contains('capacitor-app');
  const savedTheme = localStorage.getItem('app-theme');
  const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  theme.value = savedTheme || (isCapacitorShell ? 'light' : (prefersDark ? 'dark' : 'light'));
  document.documentElement.setAttribute('data-theme', theme.value);
  window.dispatchEvent(new CustomEvent('app-theme-change', { detail: { theme: theme.value } }));
  document.addEventListener('click', handleDocumentClick);
  if (!assistMode.value) {
    window.addEventListener('employee:push', handleEmployeePush);
    startWaiterPolling();
    startOrderPolling({ onNewOrder: handleNewOrderAlert });
    pollingEnabled.value = true;
  }

  const detectNativeApp = () => {
    isNativeApp.value = document.body.classList.contains('capacitor-app')
      || document.documentElement.classList.contains('capacitor-app');
  };
  detectNativeApp();
  window.setTimeout(detectNativeApp, 800);
  nextTick(scrollActiveNavIntoView);
});

onBeforeUnmount(() => {
  clearTimeout(assistAccessNoticeTimer);
  document.removeEventListener('click', handleDocumentClick);
  window.removeEventListener('employee:push', handleEmployeePush);
  dismissPushBanner();
  if (pollingEnabled.value) {
    stopWaiterPolling();
    stopOrderPolling({ onNewOrder: handleNewOrderAlert });
  }
});

const applyTheme = (nextTheme) => {
  theme.value = nextTheme;
  document.documentElement.setAttribute('data-theme', theme.value);
  localStorage.setItem('app-theme', theme.value);
  window.dispatchEvent(new CustomEvent('app-theme-change', { detail: { theme: theme.value } }));
};

const toggleTheme = () => {
  applyTheme(theme.value === 'dark' ? 'light' : 'dark');
};

const setTheme = (nextTheme) => {
  if (theme.value === nextTheme) return;
  applyTheme(nextTheme);
};
</script>

<script>
export default {
  name: 'AppLayout',
  components: {
    WaiterCallsPanel,
  },
};
</script>

<style scoped>
.app-shell {
  --bg-main: #FEFEFE;
  --panel-bg: #ffffff08;
  --panel-border: rgba(0, 0, 0, 0.06);
  --text-main: #1D1D1D;
  --text-muted: #585959;
  --nav-link: #303030;
  --nav-hover: #00000008;
  --btn-bg: #00000008;
  --btn-soft-bg: #ff7a7a08;
  --input-bg: #ffffff;
  --btn-border: rgba(0, 0, 0, 0.08);
  --dropdown-bg: #ffffff;
  --dropdown-head: #f5f5f5;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-700: #ef5a7c;
  --brand-soft: rgba(227, 38, 82, 0.12);
  --accent-500: #7c3aed;
  --accent-600: #6d28d9;
  --accent-soft: rgba(139, 92, 246, 0.12);
  --ring-soft: rgba(227, 38, 82, 0.2);
  --glass-frost: #ffffff08;
  --glass-saturation: 1.28;
  --glass-filter: blur(18px) saturate(var(--glass-saturation));
  --glass-inset: none;
  --shadow-soft: none;
  --shadow-strong: none;
  width: 100%;
  max-width: 100%;
  min-width: 0;
  min-height: 100vh;
  padding: 1rem 1.25rem;
  box-sizing: border-box;
  overflow-x: hidden;
  color: var(--text-main);
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 1rem;
}

.glass-surface__filter {
  pointer-events: none;
  opacity: 0;
  z-index: -1;
  width: 0;
  height: 0;
  position: absolute;
  overflow: hidden;
}

/* Liquid-glass surfaces used across the panel */
.app-shell :deep(.ui-card),
.app-shell :deep(.plans-panel),
.app-shell :deep(.capacity),
.app-shell :deep(.history-panel),
.app-shell :deep(.summary-panel) {
  background: var(--panel-bg);
  border-color: var(--panel-border);
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  box-shadow: none;
}

/* Override classic Blade theme heading blue (var(--text-main, #1D1D1D)) */
.app-shell :deep(h1),
.app-shell :deep(h2),
.app-shell :deep(h3),
.app-shell :deep(h4),
.app-shell :deep(h5),
.app-shell :deep(h6),
.app-shell :deep(.h1),
.app-shell :deep(.h2),
.app-shell :deep(.h3),
.app-shell :deep(.h4),
.app-shell :deep(.h5),
.app-shell :deep(.h6) {
  color: var(--text-main);
}

.app-shell[data-theme='dark'] {
  --bg-main: #0C0C0C;
  --panel-bg: #ffffff08;
  --panel-border: rgba(255, 255, 255, 0.12);
  --text-main: #EFEFEF;
  --text-muted: #B3B3B3;
  --nav-link: #EAEAEA;
  --nav-hover: #ffffff08;
  --btn-bg: #ffffff08;
  --btn-soft-bg: #ffffff08;
  --input-bg: #141414;
  --btn-border: rgba(255, 255, 255, 0.14);
  --dropdown-bg: #1a1a1a;
  --dropdown-head: #242424;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-700: #ef5a7c;
  --brand-soft: rgba(227, 38, 82, 0.22);
  --accent-500: #8b5cf6;
  --accent-600: #7c3aed;
  --accent-soft: rgba(139, 92, 246, 0.18);
  --ring-soft: rgba(227, 38, 82, 0.3);
  --glass-frost: #ffffff08;
  --glass-saturation: 1.2;
  --glass-filter: blur(20px) saturate(var(--glass-saturation));
  --glass-inset: none;
  --shadow-soft: none;
  --shadow-strong: none;
}

.app-shell[data-theme='dark'] .top-nav {
  background: var(--glass-frost);
  border-color: rgba(255, 255, 255, 0.1);
  box-shadow: none;
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
}

.app-shell[data-theme='dark'] .top-nav__track {
  scrollbar-color: rgba(227, 38, 82, 0.35) transparent;
}

.app-shell[data-theme='dark'] .top-nav__track::-webkit-scrollbar-thumb {
  background: rgba(227, 38, 82, 0.35);
}

.app-header {
  direction: ltr;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  min-height: 52px;
  padding: 0.5rem 0.85rem;
  background: var(--glass-frost, #00000008);
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  border-radius: 10px;
  border: 1px solid var(--panel-border);
  box-shadow: none;
  position: relative;
  z-index: 40;
}

.app-shell[data-theme='dark'] .app-header {
  background: var(--glass-frost, #ffffff08);
  border-color: rgba(255, 255, 255, 0.1);
  box-shadow: none;
}

.header-brand {
  direction: rtl;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  min-width: 0;
  transition: opacity 0.18s ease;
}

.header-brand:hover {
  opacity: 0.88;
}

.header-actions {
  direction: rtl;
  display: flex;
  align-items: center;
  flex-shrink: 0;
}

.profile-hub {
  position: relative;
  direction: ltr;
  display: inline-flex;
  align-items: stretch;
  border-radius: 10px;
  border: 1px solid var(--panel-border);
  background: var(--glass-frost, #00000008);
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  box-shadow: none;
  overflow: visible;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.app-shell[data-theme='dark'] .profile-hub {
  background: var(--glass-frost, #ffffff08);
  box-shadow: none;
}

.profile-hub.open {
  border-color: var(--brand-500);
  box-shadow: none;
}

.profile-hub.low {
  border-color: rgba(227, 38, 82, 0.35);
}

.profile-hub.empty {
  border-color: rgba(227, 38, 82, 0.5);
}

.profile-hub-sms {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.42rem 0.85rem 0.42rem 0.72rem;
  text-decoration: none;
  color: inherit;
  border-right: 1px solid var(--panel-border);
  border-radius: 10px 0 0 10px;
  transition: background 0.18s ease;
}

.profile-hub-sms:hover {
  background: rgba(227, 38, 82, 0.06);
}

.app-shell[data-theme='dark'] .profile-hub-sms:hover {
  background: rgba(227, 38, 82, 0.1);
}

.profile-hub.low .profile-hub-sms {
  background: rgba(227, 38, 82, 0.06);
}

.profile-hub.empty .profile-hub-sms {
  background: rgba(227, 38, 82, 0.1);
}

.app-shell[data-theme='dark'] .profile-hub.low .profile-hub-sms {
  background: rgba(227, 38, 82, 0.12);
}

.app-shell[data-theme='dark'] .profile-hub.empty .profile-hub-sms {
  background: rgba(227, 38, 82, 0.18);
}

.profile-hub-sms-icon {
  width: 30px;
  height: 30px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft);
  color: var(--brand-500);
  font-size: 1rem;
}

.profile-hub.low .profile-hub-sms-icon {
  background: rgba(227, 38, 82, 0.14);
  color: var(--brand-500);
}

.profile-hub.empty .profile-hub-sms-icon {
  background: rgba(227, 38, 82, 0.18);
  color: var(--brand-500);
}

.profile-hub-sms-copy {
  display: grid;
  gap: 0.08rem;
  line-height: 1.05;
  min-width: 0;
}

.profile-hub-sms-copy strong {
  font-size: 0.88rem;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.01em;
}

.profile-hub-sms-copy small {
  font-size: 0.64rem;
  font-weight: 600;
  color: var(--text-muted);
}

.profile-hub-trigger {
  border: 0;
  background: transparent;
  color: var(--text-main);
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.55rem 0.35rem 0.45rem;
  cursor: pointer;
  font-family: inherit;
  border-radius: 0 10px 10px 0;
  transition: background 0.18s ease;
}

.profile-hub:not(.has-sms) .profile-hub-trigger {
  padding: 0.4rem 0.62rem 0.4rem 0.55rem;
  border-radius: 10px;
}

.profile-hub-trigger:hover {
  background: rgba(29, 29, 29, 0.04);
}

.app-shell[data-theme='dark'] .profile-hub-trigger:hover {
  background: rgba(255, 255, 255, 0.05);
}

.profile-hub-trigger.open .profile-hub-chevron {
  transform: rotate(180deg);
  color: var(--brand-600);
}

.profile-hub-avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.profile-hub-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  background: linear-gradient(145deg, var(--brand-500) 0%, var(--brand-700) 100%);
  border: 2px solid var(--bg-main, #FEFEFE);
  box-shadow: none;
}

.profile-hub-avatar-image {
  object-fit: cover;
  background: var(--nav-hover);
}

.profile-hub-status-dot {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: var(--brand-500);
  border: 2px solid var(--bg-main, #FEFEFE);
  box-shadow: none;
}

.profile-hub.empty .profile-hub-status-dot {
  background: var(--brand-600);
}

.profile-hub-chevron {
  color: var(--text-muted);
  font-size: 0.92rem;
  transition: transform 0.18s ease, color 0.18s ease;
}

.brand-logo {
  width: 40px;
  height: 40px;
  object-fit: contain;
  border-radius: 10px;
}

.brand-logo-fallback {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  color: #fff;
  font-size: 0.76rem;
  font-weight: 700;
  background: linear-gradient(135deg, var(--brand-500) 0%, var(--brand-700) 100%);
}

.brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
}

.brand-text strong {
  font-size: 0.98rem;
}

.brand-text small {
  font-size: 0.72rem;
  color: var(--text-muted);
}

.top-nav {
  position: sticky;
  top: 0.75rem;
  z-index: 35;
  width: 100%;
  max-width: 100%;
  min-width: 0;
  overflow: hidden;
  background: var(--glass-frost, #00000008);
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  border: 1px solid var(--panel-border);
  box-shadow: none;
  border-radius: 10px;
}

.top-nav__track {
  display: flex;
  align-items: center;
  justify-content: safe center;
  gap: 0.35rem;
  width: 100%;
  min-width: 0;
  padding: 0.45rem 0.5rem;
  overflow-x: auto;
  overflow-y: hidden;
  overscroll-behavior-x: contain;
  overscroll-behavior-y: none;
  scroll-behavior: smooth;
  scroll-snap-type: x proximity;
  scroll-padding-inline: 0.5rem;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
  scrollbar-color: rgba(227, 38, 82, 0.35) transparent;
}

.top-nav__track::-webkit-scrollbar {
  height: 2px;
}

.top-nav__track::-webkit-scrollbar-track {
  margin-inline: 0.5rem;
  background: transparent;
}

.top-nav__track::-webkit-scrollbar-thumb {
  background: rgba(227, 38, 82, 0.35);
  border-radius: 10px;
}

.top-nav a {
  position: relative;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 0.38rem;
  border-radius: 10px;
  padding: 0.42rem 0.78rem;
  text-decoration: none;
  color: var(--nav-link);
  font-size: 0.84rem;
  font-weight: 600;
  white-space: nowrap;
  scroll-snap-align: center;
  transition: color 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
}

.top-nav a i {
  font-size: 1.02rem;
  opacity: 0.92;
}

.top-nav a:hover {
  background: var(--nav-hover);
  color: var(--text-main);
}

.top-nav a.active {
  background: linear-gradient(135deg, var(--brand-500) 0%, var(--brand-700) 100%);
  color: #ffffff;
  box-shadow: none;
}

.top-nav a.active i {
  opacity: 1;
}

.assist-nav-button {
  position: relative;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 0.38rem;
  border: 0;
  border-radius: 10px;
  padding: 0.42rem 0.78rem;
  background: transparent;
  color: var(--nav-link);
  font: inherit;
  font-size: 0.84rem;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
  scroll-snap-align: center;
  transition: color 0.18s ease, background 0.18s ease;
}

.assist-nav-button > i:first-child {
  font-size: 1.02rem;
}

.assist-nav-button:hover {
  background: var(--nav-hover);
  color: var(--text-main);
}

.assist-nav-lock {
  color: var(--text-muted);
  font-size: 0.9rem;
}

.assist-access-notice {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  width: min(1440px, calc(100% - 2rem));
  box-sizing: border-box;
  margin: 0.75rem auto;
  padding: 0.75rem 1rem;
  border: 1px solid rgba(227, 38, 82, 0.28);
  border-radius: 10px;
  background: color-mix(in srgb, #e32652 10%, var(--panel-bg, #fff));
  color: var(--text-main);
  font-size: 0.88rem;
}

.assist-access-notice > i {
  flex: 0 0 auto;
  color: #e32652;
  font-size: 1.15rem;
}

.assist-access-notice > span {
  flex: 1;
}

.assist-access-notice button {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
  font-size: 1.1rem;
}

.assist-access-notice button:hover {
  background: var(--nav-hover);
}

.assist-notice-enter-active,
.assist-notice-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.assist-notice-enter-from,
.assist-notice-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

.profile-avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.profile-avatar {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  color: var(--text-muted);
  font-size: 0.72rem;
  font-weight: 700;
  background: var(--nav-hover);
  border: 1px solid var(--panel-border);
}

.profile-avatar-image {
  object-fit: cover;
  border: 1px solid var(--panel-border);
  background: var(--nav-hover);
}

.profile-avatar.small {
  width: 38px;
  height: 38px;
  border-radius: 10px;
}

.profile-drop-enter-active,
.profile-drop-leave-active {
  transition: opacity 0.18s ease, transform 0.22s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.profile-drop-enter-from,
.profile-drop-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.98);
}

.profile-dropdown {
  position: absolute;
  right: 0;
  left: auto;
  top: calc(100% + 0.55rem);
  width: min(300px, calc(100vw - 2rem));
  border-radius: 10px;
  background: var(--dropdown-bg);
  backdrop-filter: none;
  -webkit-backdrop-filter: none;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  border: 1px solid var(--panel-border);
  overflow: hidden;
  z-index: 60;
}

.app-shell[data-theme='dark'] .profile-dropdown {
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
}

.profile-dropdown-head {
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: flex-start;
  gap: 0.65rem;
  padding: 0.8rem 0.85rem;
  background: var(--dropdown-head);
  border-bottom: 1px solid var(--panel-border);
}

.profile-dropdown-identity {
  min-width: 0;
  flex: 1;
  text-align: right;
}

.profile-dropdown-head strong {
  display: block;
  font-size: 0.92rem;
}

.profile-dropdown-widgets {
  display: grid;
  gap: 0.45rem;
  padding: 0.65rem 0.75rem 0.55rem;
}

.profile-theme-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.45rem 0.55rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border);
  background: var(--btn-soft-bg);
}

.profile-theme-label {
  color: var(--text-muted);
  font-size: 0.74rem;
  font-weight: 600;
  white-space: nowrap;
}

.theme-segment {
  display: inline-flex;
  align-items: center;
  gap: 0.15rem;
  padding: 0.12rem;
  border-radius: 10px;
  background: var(--panel-bg);
  border: 1px solid var(--panel-border);
  flex-shrink: 0;
}

.theme-segment-btn {
  border: none;
  background: transparent;
  color: var(--text-muted);
  font-family: inherit;
  border-radius: 10px;
  width: 28px;
  height: 26px;
  display: inline-grid;
  place-items: center;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease;
}

.theme-segment-btn i {
  font-size: 0.9rem;
  line-height: 1;
}

.theme-segment-btn.active {
  background: var(--nav-hover);
  color: var(--text-main);
  border: 1px solid var(--panel-border);
  box-shadow: none;
}

.app-shell[data-theme='dark'] .theme-segment-btn.active {
  background: var(--btn-soft-bg);
}

.profile-widget {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.58rem 0.62rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border);
  background: var(--btn-soft-bg);
  text-decoration: none;
  color: inherit;
  transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}

.profile-widget--sms:hover {
  transform: translateY(-1px);
  border-color: var(--brand-500);
  box-shadow: none;
}

.profile-widget--sms.low {
  border-color: rgba(227, 38, 82, 0.35);
  background: rgba(227, 38, 82, 0.06);
}

.profile-widget--sms.empty {
  border-color: rgba(227, 38, 82, 0.5);
  background: rgba(227, 38, 82, 0.1);
}

.app-shell[data-theme='dark'] .profile-widget--sms.low {
  background: rgba(227, 38, 82, 0.12);
}

.app-shell[data-theme='dark'] .profile-widget--sms.empty {
  background: rgba(227, 38, 82, 0.18);
}

.profile-widget-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft);
  color: var(--brand-500);
  font-size: 1rem;
  box-shadow: none;
}

.profile-widget-copy strong {
  font-size: 0.88rem;
  font-weight: 700;
}

.profile-widget-copy {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 0.12rem;
}

.profile-widget-label {
  color: var(--text-muted);
  font-size: 0.7rem;
  font-weight: 600;
}

.profile-dropdown-divider {
  height: 1px;
  margin: 0 0.85rem;
  background: var(--panel-border);
}

.profile-dropdown-menu {
  display: grid;
  padding: 0.45rem;
}

.profile-dropdown-menu a {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.62rem 0.7rem;
  border-radius: 10px;
  color: var(--text-main);
  text-decoration: none;
  font-size: 0.86rem;
  font-weight: 600;
  transition: background 0.16s ease, color 0.16s ease;
}

.profile-dropdown-menu a:hover {
  background: var(--nav-hover);
}

.profile-menu-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--btn-soft-bg);
  color: var(--brand-600);
  font-size: 1.05rem;
}

.profile-menu-logout {
  color: #dc2626 !important;
}

.profile-menu-logout .profile-menu-icon {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.08);
}

.app-shell[data-theme='dark'] .profile-menu-logout {
  color: #f87171 !important;
}

.app-shell[data-theme='dark'] .profile-menu-logout .profile-menu-icon {
  color: #f87171;
  background: rgba(248, 113, 113, 0.12);
}

.app-body {
  min-height: calc(100vh - 96px);
  min-width: 0;
  max-width: 100%;
}

.app-main {
  background: transparent;
  min-width: 0;
  max-width: 100%;
}

.app-page-frame {
  min-width: 0;
  max-width: 100%;
}

.page-fade-enter-active,
.page-fade-leave-active {
  transition: opacity 0.16s ease;
}

.page-fade-enter-from,
.page-fade-leave-to {
  opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
  .page-fade-enter-active,
  .page-fade-leave-active {
    transition: none;
  }

  .page-fade-enter-from,
  .page-fade-leave-to {
    transform: none;
  }
}

@media (max-width: 1024px) {
  .top-nav {
    top: 0.6rem;
  }

  .top-nav__track {
    justify-content: flex-start;
    scrollbar-width: thin;
    -ms-overflow-style: auto;
    /* Allow vertical page scroll to continue when the gesture starts on the nav. */
    touch-action: pan-x pan-y;
  }

  .top-nav__track::-webkit-scrollbar {
    display: block;
    height: 2px;
  }

  .profile-hub-sms:hover {
    background: transparent;
  }
}

@media (max-width: 640px) {
  .app-shell {
    padding: 0.75rem;
  }

  .app-header {
    padding: 0.45rem 0.65rem;
    min-height: 48px;
    gap: 0.65rem;
  }

  .brand-text strong {
    font-size: 0.92rem;
  }

  .brand-logo,
  .brand-logo-fallback {
    width: 36px;
    height: 36px;
  }

  .profile-hub-sms {
    padding: 0.35rem 0.65rem 0.35rem 0.55rem;
    gap: 0.35rem;
  }

  .profile-hub-sms-copy small {
    display: none;
  }

  .profile-hub-sms-copy strong {
    font-size: 0.8rem;
  }

  .profile-hub-sms-icon {
    width: 26px;
    height: 26px;
    font-size: 0.88rem;
  }

  .profile-hub-avatar {
    width: 30px;
    height: 30px;
  }

  .profile-hub-trigger {
    padding: 0.3rem 0.42rem 0.3rem 0.38rem;
    gap: 0.25rem;
  }

  .profile-dropdown {
    width: min(280px, calc(100vw - 1.5rem));
  }

  .top-nav a {
    padding: 0.38rem 0.62rem;
    font-size: 0.8rem;
  }

  .top-nav {
    top: 0.45rem;
  }
}

.app-main :deep(.dashboard-page),
.app-main :deep(.dashboard-app-root) {
  margin: 0;
}

.sms-credit-banner--low {
  border-color: rgba(227, 38, 82, 0.28);
  background: rgba(227, 38, 82, 0.06);
}

.venue-setup-banner {
  border-color: rgba(227, 38, 82, 0.25);
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.06), rgba(227, 38, 82, 0.04));
}

.venue-setup-banner .sms-credit-banner-copy strong {
  color: var(--brand-500, #e32652);
}

.venue-setup-banner .sms-credit-banner-copy p {
  color: var(--text-muted, #585959);
}

.nav-pending-badge {
  min-width: 1.1rem;
  height: 1.1rem;
  padding: 0 0.3rem;
  border-radius: 10px;
  background: var(--brand-500, #e32652);
  color: #fff;
  font-size: 0.68rem;
  line-height: 1.1rem;
}

.app-shell.has-sms-banner .app-main {
  padding-bottom: calc(5.5rem + env(safe-area-inset-bottom, 0px));
}

.sms-credit-banner {
  position: fixed;
  bottom: calc(env(safe-area-inset-bottom, 0px) + 1rem);
  left: 50%;
  transform: translateX(-50%);
  z-index: 30;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  width: min(calc(100% - 2rem), 40rem);
  padding: 0.8rem 0.95rem;
  border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.48));
  background: var(--panel-bg, #00000008);
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  border-radius: 10px;
  box-shadow: none;
  cursor: pointer;
  text-decoration: none;
  color: inherit;
  transition: box-shadow 0.15s ease, transform 0.15s ease;
}

.sms-credit-banner:hover {
  box-shadow: none;
}

.sms-credit-banner:active {
  transform: translateX(-50%) scale(0.99);
}

.sms-credit-banner-icon {
  flex-shrink: 0;
  font-size: 1.35rem;
  color: var(--text-muted, #585959);
}

.sms-credit-banner--low .sms-credit-banner-icon {
  color: var(--brand-500, #e32652);
}

.sms-credit-banner-chevron {
  flex-shrink: 0;
  font-size: 1.25rem;
  color: var(--text-muted, #585959);
  opacity: 0.7;
}

.sms-credit-banner-copy {
  flex: 1;
  min-width: 0;
}

.sms-credit-banner-copy strong {
  display: block;
  font-size: 0.9rem;
}

.sms-credit-banner p {
  margin: 0.15rem 0 0;
  font-size: 0.82rem;
  color: var(--text-muted, #585959);
  line-height: 1.45;
}

.sms-credit-banner-close {
  flex-shrink: 0;
  border: 0;
  background: transparent;
  font-size: 1.2rem;
  line-height: 1;
  cursor: pointer;
  color: var(--text-muted, #585959);
}
</style>
