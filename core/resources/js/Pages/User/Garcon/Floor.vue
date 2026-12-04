<template>
  <div class="g-shell">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <nav v-if="assistMode" class="g-assist-nav" aria-label="ناوبری همراهی">
      <a :href="routes.venues">مجموعه‌ها</a>
      <a :href="routes.floor" aria-current="page">پنل گارسون</a>
      <a :href="routes.orders">سفارش‌ها</a>
    </nav>

    <div
      v-if="pushBanner.visible"
      class="g-push-banner"
      role="alert"
      @click="openPushTarget"
    >
      <div class="g-push-icon"><i class="bx bx-bell"></i></div>
      <div class="g-push-body">
        <strong>{{ pushBanner.title }}</strong>
        <p>{{ pushBanner.body }}</p>
      </div>
      <button type="button" class="g-push-close" aria-label="بستن" @click.stop="dismissPushBanner">×</button>
    </div>

    <GarconTopBar
      :restaurant-name="restaurant.title"
      :user-name="userName"
      :theme="theme"
      :show-dashboard="canSeeDashboard"
      :show-new-order="!assistMode"
      :notifications-enabled="notificationsEnabled"
      :sound-enabled="soundEnabled"
      :keep-awake-enabled="keepAwakeEnabled"
      @logout="logout"
      @set-theme="setTheme"
      @new-order="quickOrderModalOpen = true"
      @toggle-notifications="toggleNotifications"
      @toggle-sound="toggleSoundNotification"
      @toggle-keep-awake="toggleKeepAwake"
    />

    <section v-if="showAlertSetupBanner" class="g-alert-setup">
      <div class="g-alert-setup-content">
        <i class="bx bx-error-circle"></i>
        <div>
          <strong>برای شنیدن صدای سفارش، اعلان‌ها را فعال کنید</strong>
          <p>روی دکمه بزنید تا دسترسی اعلان و پخش صدا فعال شود.</p>
        </div>
      </div>
      <button type="button" class="g-alert-setup-btn" :disabled="alertSetupLoading" @click="enableOrderAlerts">
        <i class="bx bx-bell"></i>
        {{ alertSetupLoading ? 'در حال فعال‌سازی...' : 'فعال‌سازی اعلان و صدا' }}
      </button>
    </section>

    <nav class="g-tabs" aria-label="نمای گارسون">
      <button
        type="button"
        class="tab"
        :class="{ active: activeView === 'orders' }"
        @click="activeView = 'orders'"
      >
        سفارش‌ها
        <em v-if="sortedOrders.length">{{ sortedOrders.length }}</em>
      </button>
      <button
        type="button"
        class="tab"
        :class="{ active: activeView === 'tables' }"
        @click="activeView = 'tables'"
      >
        میزها
        <em v-if="localTables.length">{{ localTables.length }}</em>
      </button>
    </nav>

    <main class="g-main">
      <div class="g-panel">
        <template v-if="activeView === 'orders'">
          <div class="g-search">
            <i class="bx bx-search"></i>
            <input
              ref="searchRef"
              v-model="searchQuery"
              type="search"
              :placeholder="assistMode ? 'جستجوی میز یا شماره سفارش…' : 'جستجو میز، مشتری…'"
            />
          </div>

          <div v-if="activeTableFilter" class="g-table-filter">
            <span>
              <i class="bx bx-table"></i>
              فقط میز {{ activeTableFilter.label }}
            </span>
            <button type="button" class="clear-filter" @click="clearTableFilter">
              همه سفارش‌ها
              <i class="bx bx-x"></i>
            </button>
          </div>

          <GarconFilterChips v-model="statusChip" :chips="filterChips" />

          <div v-if="!sortedOrders.length" class="empty">سفارشی برای نمایش نیست</div>

          <div v-else class="order-list">
            <GarconOrderCard
              v-for="order in sortedOrders"
              :key="order.id"
              :order="order"
              :elapsed="formatTimeElapsed(order.created_at)"
              :assist-mode="assistMode"
              @open="openOrderSheet"
              @edit="openEditModal"
              @cancel="requestCancelOrder"
            />
          </div>
        </template>

        <GarconTablesPanel
          v-else
          :tables="localTables"
          :summary="localSummary"
          @select-table="filterByTable"
        />
      </div>
    </main>

    <GarconOrderSheet
      :open="Boolean(sheetOrder)"
      :order="sheetOrder"
      :assist-mode="assistMode"
      :steps="sheetOrder ? journeySteps(sheetOrder) : []"
      :advancing="sheetOrder ? advancingOrderId === sheetOrder.id : false"
      :elapsed="sheetOrder ? formatTimeElapsed(sheetOrder.created_at) : ''"
      @close="closeOrderSheet"
      @advance="handleSheetAdvance"
      @edit="openEditFromSheet"
      @cancel="requestCancelFromSheet"
      @edit-tenders="openTenderEdit"
    />

    <WaiterCallsPanel
      v-if="!assistMode && waiterCalls.length"
      :calls="waiterCalls"
      :resolving-id="resolvingWaiterCallId"
      @resolve="handleResolveCall"
    />

    <VoiceAssistant
      v-if="!assistMode && voiceContextUrl"
      :context-url="voiceContextUrl"
      :current-order-id="voiceOrderId"
      @executed="onVoiceExecuted"
    />

    <Teleport to="body">
      <Transition name="g-confirm">
        <div
          v-if="cancelConfirmOpen"
          class="g-confirm-overlay"
          @click.self="closeCancelConfirm"
        >
          <div class="g-confirm" role="dialog" aria-modal="true" aria-labelledby="g-cancel-title">
            <div class="g-confirm-icon">
              <i class="bx bx-error-circle"></i>
            </div>
            <h3 id="g-cancel-title">لغو سفارش؟</h3>
            <p>این سفارش لغو می‌شود و دیگر در لیست فعال نمی‌ماند.</p>
            <div class="g-confirm-actions">
              <button type="button" class="btn ghost" @click="closeCancelConfirm">انصراف</button>
              <button type="button" class="btn danger" @click="confirmCancelOrder">لغو سفارش</button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <EditOrderModal
      v-if="!assistMode"
      :is-open="editOrderModalOpen"
      :order="editingOrder"
      :restaurant-id="restaurant.id"
      :menu-items="menuItems"
      :menu-items-url="menuItemsUrl"
      :delivery-charge="deliveryCharge"
      :currency-sign="postOptions.currency_sign"
      @close="closeEditModal"
      @updated="handleOrderEdited"
    />

    <QuickOrderModal
      v-if="!assistMode"
      :is-open="quickOrderModalOpen"
      :restaurant-id="restaurant.id"
      :create-url="createOrderUrl"
      :menu-items="menuItems"
      :menu-items-url="menuItemsUrl"
      :customer-suggest-url="customerSuggestUrl"
      :open-account-lookup-url="openAccountLookupUrl"
      :delivery-charge="deliveryCharge"
      :currency-sign="postOptions.currency_sign"
      :allow-seating-control="allowSeatingControl"
      :seating-tables="seatingTables"
      :service-fee-rate="Number(postOptions.service_fee_rate || 0)"
      @close="quickOrderModalOpen = false"
      @created="handleOrderCreated"
    />

    <OrderCounterPaymentModal
      v-if="!assistMode"
      :is-open="counterPaymentModalOpen"
      :order="counterPaymentOrder"
      :order-id="counterPaymentOrder?.id"
      :customer-name="counterPaymentOrder?.customer_name"
      :table-number="counterPaymentOrder?.table_number"
      :order-amount="getOrderBaseAmount(counterPaymentOrder)"
      :items="counterPaymentOrder?.items || []"
      :delivery-charge="counterPaymentOrder?.delivery_charge || 0"
      :currency-sign="postOptions.currency_sign"
      :confirm-label="counterPaymentConfirmLabel"
      :mode="counterPaymentMode"
      :initial-tenders="counterPaymentOrder?.payment?.tenders || []"
      :lookup-url="openAccountLookupUrl"
      @close="closeCounterPaymentModal"
      @confirm="handleCounterPaymentConfirmed"
    />
  </div>
</template>

<script>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import axios from 'axios';
import GarconLayout from '../../../Layouts/GarconLayout.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';
import GarconTopBar from '../../../components/garcon/GarconTopBar.vue';
import GarconFilterChips from '../../../components/garcon/GarconFilterChips.vue';
import GarconOrderCard from '../../../components/garcon/GarconOrderCard.vue';
import GarconOrderSheet from '../../../components/garcon/GarconOrderSheet.vue';
import GarconTablesPanel from '../../../components/garcon/GarconTablesPanel.vue';
import WaiterCallsPanel from '../../../components/waiter/WaiterCallsPanel.vue';
import { defineAsyncComponent } from 'vue';
// Separate chunk: the voice assistant never weighs on panel load (Vosk itself loads only on first mic use).
const VoiceAssistant = defineAsyncComponent(() => import('../../../components/voice/VoiceAssistant.vue'));
import EditOrderModal from '../../../components/order/EditOrderModal.vue';
import QuickOrderModal from '../../../components/order/QuickOrderModal.vue';
import OrderCounterPaymentModal from '../../../components/order/OrderCounterPaymentModal.vue';
import { useToast } from '../../../composables/useToast';
import { usePanelTheme } from '../../../composables/usePanelTheme';
import { useAppRoute } from '../../../composables/useAppRoute';
import { useWaiterCalls } from '../../../composables/useWaiterCalls';
import { useBrowserNotification } from '../../../composables/useBrowserNotification';
import { useNotificationSound } from '../../../composables/useNotificationSound';
import { useWakeLock } from '../../../composables/useWakeLock';
import { getNextJourneyStep, getJourneyStepsForOrder, buildOrderStatusUrl, buildOrderPaymentTendersUrl } from '../../../composables/useOrderJourney';

export default {
  name: 'GarconFloor',
  layout: GarconLayout,
  components: {
    UiToastStack,
    GarconTopBar,
    GarconFilterChips,
    GarconOrderCard,
    GarconOrderSheet,
    GarconTablesPanel,
    WaiterCallsPanel,
    VoiceAssistant,
    EditOrderModal,
    QuickOrderModal,
    OrderCounterPaymentModal,
  },
  props: {
    restaurant: { type: Object, required: true },
    order_journeys: { type: Object, default: () => ({}) },
    orders: { type: Array, default: () => [] },
    waiter_calls: { type: Array, default: () => [] },
    tables: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    menu_items: { type: Array, default: () => [] },
    delivery_charge: { type: Number, default: 0 },
    allow_seating_control: { type: Boolean, default: false },
    seating_tables: { type: Array, default: () => [] },
    postOptions: { type: Object, default: () => ({}) },
    routes: { type: Object, default: () => ({}) },
    assistMode: { type: Boolean, default: false },
    assistCanUpdateStatus: { type: Boolean, default: false },
  },
  setup(props) {
    const page = usePage();
    const { toasts, showToast, closeToast } = useToast();
    const { theme, setTheme } = usePanelTheme();
    const routeHelper = useAppRoute(() => page.props.value);
    const {
      waiterCalls,
      resolvingWaiterCallId,
      syncWaiterCalls,
      resolveWaiterCall,
      startPolling: startWaiterPolling,
      stopPolling: stopWaiterPolling,
    } = useWaiterCalls(() => page.props.value);
    const {
      showOrderNotification,
      init: initNotifications,
      canShowNotifications,
      needsPermission: needsNotificationPermission,
      ensurePermission: ensureNotificationPermission,
      permissionStatus: notificationPermissionStatus,
    } = useBrowserNotification();
    const {
      playNotificationSound,
      toggleSound,
      loadPreference: loadSoundPreference,
      isEnabled: soundEnabled,
      isUnlocked: soundUnlocked,
      unlockAudio,
      init: initSound,
      cleanup: cleanupSound,
    } = useNotificationSound();
    const {
      isEnabled: keepAwakeEnabled,
      toggle: toggleKeepAwakeLock,
      init: initWakeLock,
      cleanup: cleanupWakeLock,
    } = useWakeLock();

    const activeView = ref('orders');
    const searchQuery = ref('');
    const statusChip = ref('all');
    const tableFilterId = ref('');
    const advancingOrderId = ref(null);
    const searchRef = ref(null);
    const sheetOrderId = ref(null);
    const localOrders = ref([]);
    const localTables = ref([]);
    const localSummary = ref({});
    const menuItems = ref([]);
    const seatingTables = ref([]);
    const editOrderModalOpen = ref(false);
    const quickOrderModalOpen = ref(false);
    const editingOrder = ref(null);
    const counterPaymentModalOpen = ref(false);
    const counterPaymentMode = ref('settle');
    const counterPaymentOrder = ref(null);
    const pendingAdvanceAction = ref(null);
    const cancelConfirmOpen = ref(false);
    const pendingCancelOrder = ref(null);
    const notificationsEnabled = ref(true);
    const alertSetupDismissed = ref(localStorage.getItem('orders_alert_setup_dismissed') === '1');
    const alertSetupLoading = ref(false);
    const seenOrderIds = ref(new Set());
    const pushBanner = ref({
      visible: false,
      title: '',
      body: '',
      url: '',
    });
    let pollTimer = null;
    let clockTimer = null;
    let pushBannerTimer = null;
    const nowTick = ref(Date.now());
    const knownWaiterCallIds = new Set();
    let waiterCallsSeeded = false;

    const sharedProps = computed(() => {
      const p = page?.props;
      if (p && typeof p === 'object' && 'value' in p) return p.value || {};
      return p || {};
    });

    const userName = computed(() => sharedProps.value?.auth?.user?.name || 'گارسون');
    const userPermissions = computed(() => sharedProps.value?.auth?.user?.permissions || []);
    const userPermission = computed(() => sharedProps.value?.auth?.user?.permission || '');
    const canSeeDashboard = computed(() => {
      if (userPermissions.value.length) {
        return userPermissions.value.includes('dashboard.view');
      }
      return ['owner', 'accountant', 'receiver'].includes(userPermission.value);
    });
    const orderJourneys = computed(() => props.order_journeys || {});
    const deliveryCharge = computed(() => props.delivery_charge || 0);
    const postOptions = computed(() => props.postOptions || {});
    const allowSeatingControl = computed(() => Boolean(props.allow_seating_control));
    const menuItemsUrl = computed(() => {
      const url = props.routes?.orderMenuItems || routeHelper('venues.orderMenuItems', { restaurant: props.restaurant.id });
      return url === '#' ? '' : url;
    });
    const customerSuggestUrl = computed(() => {
      const url = props.routes?.orderCustomerSuggest || routeHelper('venues.orderCustomerSuggest', { restaurant: props.restaurant.id });
      return url === '#' ? '' : url;
    });
    const openAccountLookupUrl = computed(() => {
      const url = routeHelper('open-accounts.lookup');
      return url === '#' ? '' : url;
    });
    const createOrderUrl = computed(() => {
      const url = props.routes?.createOrder || routeHelper('venues.createOrder', { restaurant: props.restaurant.id });
      return url === '#' ? '' : url;
    });

    const showAlertSetupBanner = computed(() => {
      if (alertSetupDismissed.value) return false;
      return needsNotificationPermission.value || !soundUnlocked.value;
    });

    const isOrderCompleted = (order) => {
      if (!order) return false;
      if (order.is_journey_completed === true) return true;
      return order.status === 'completed' || order.status === 'cancelled';
    };

    const dismissPushBanner = () => {
      pushBanner.value.visible = false;
      if (pushBannerTimer) {
        window.clearTimeout(pushBannerTimer);
        pushBannerTimer = null;
      }
    };

    const showPushBanner = ({ title, body, url = '' } = {}) => {
      pushBanner.value = {
        visible: true,
        title: title || 'سفارش جدید',
        body: body || '',
        url: url || '',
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

    const orderAlertTitle = (order) => {
      const restaurant = order.restaurant_title || props.restaurant?.title || '';
      return restaurant ? `سفارش جدید · ${restaurant}` : 'سفارش جدید';
    };

    const orderAlertBody = (order) => {
      const parts = [
        order.customer_name ? `مشتری: ${order.customer_name}` : null,
        order.table_number || order.table_label ? `میز ${order.table_label || order.table_number}` : null,
        order.id ? `سفارش #${order.id}` : null,
      ].filter(Boolean);
      return parts.join(' · ') || 'یک سفارش جدید ثبت شد';
    };

    const notifyNewOrder = async (order) => {
      if (notificationsEnabled.value) {
        if (canShowNotifications.value) {
          await showOrderNotification(order.id, {
            type: order.type,
            customerName: order.customer_name,
            tableNumber: order.table_number || order.table_label,
            items: order.items || [],
          });
        } else if (needsNotificationPermission.value) {
          await ensureNotificationPermission();
        }
      }

      if (soundEnabled.value) {
        await playNotificationSound(order?.alert_sound, order?.alert_sound_url);
      }

      showPushBanner({
        title: orderAlertTitle(order),
        body: orderAlertBody(order),
      });
    };

    const enableOrderAlerts = async () => {
      alertSetupLoading.value = true;
      try {
        const audioReady = await unlockAudio();
        const notificationReady = await ensureNotificationPermission();

        if (soundEnabled.value && audioReady) {
          await playNotificationSound();
        }

        if (audioReady && (notificationReady || !needsNotificationPermission.value)) {
          alertSetupDismissed.value = true;
          localStorage.setItem('orders_alert_setup_dismissed', '1');
          showToast('success', 'اعلان و صدا فعال شد');
        } else if (notificationPermissionStatus.value === 'denied') {
          showToast('error', 'دسترسی اعلان مسدود است. از تنظیمات مرورگر آن را فعال کنید.');
        } else {
          showToast('warning', 'لطفاً دوباره تلاش کنید و اجازه اعلان را بدهید.');
        }
      } finally {
        alertSetupLoading.value = false;
      }
    };

    const toggleNotifications = async () => {
      const willEnable = !notificationsEnabled.value;
      notificationsEnabled.value = willEnable;
      localStorage.setItem('orders_notifications_enabled', willEnable ? '1' : '0');

      if (willEnable) {
        const granted = await ensureNotificationPermission();
        if (!granted && notificationPermissionStatus.value === 'denied') {
          showToast('error', 'دسترسی اعلان مسدود است. از تنظیمات مرورگر فعال کنید.');
        }
      }
    };

    const toggleSoundNotification = async () => {
      const willEnable = !soundEnabled.value;
      toggleSound();

      if (willEnable) {
        await unlockAudio();
        await playNotificationSound();
      }
    };

    const toggleKeepAwake = async () => {
      await toggleKeepAwakeLock();
      if (keepAwakeEnabled.value) {
        showToast('success', 'صفحه روشن می‌ماند و قفل نمی‌شود');
      } else {
        showToast('info', 'حالت روشن نگه‌داشتن صفحه غیرفعال شد');
      }
    };

    const handleEmployeePush = (event) => {
      const detail = event.detail || {};
      showPushBanner({
        title: detail.title,
        body: detail.body,
        url: detail.data?.url || '',
      });
    };

    const syncFromProps = () => {
      const activeOrders = JSON.parse(JSON.stringify(props.orders || [])).filter((o) => !isOrderCompleted(o));
      localOrders.value = activeOrders;
      seenOrderIds.value = new Set(activeOrders.map((order) => order.id));
      localTables.value = JSON.parse(JSON.stringify(props.tables || []));
      localSummary.value = { ...(props.summary || {}) };
      menuItems.value = JSON.parse(JSON.stringify(props.menu_items || []));
      seatingTables.value = JSON.parse(JSON.stringify(props.seating_tables || []));
      void syncWaiterCalls(props.waiter_calls || [], { notify: false });
    };

    const formatTimeElapsed = (createdAt) => {
      if (!createdAt) return '';
      void nowTick.value;
      const diff = Math.floor((Date.now() - new Date(createdAt)) / 1000);
      if (diff < 60) return 'الان';
      if (diff < 3600) return `${Math.floor(diff / 60)} دقیقه`;
      return `${Math.floor(diff / 3600)} ساعت`;
    };

    const matchesChip = (order, chip) => {
      if (chip === 'all') return true;
      if (chip === 'delayed') return Boolean(order.is_delayed || order.is_urgent);
      if (chip === 'ready') return order.status === 'ready' || order.status_group === 'ready';
      if (chip === 'payment') {
        return order.status === 'awaiting_payment'
          || String(order.status || '').includes('payment')
          || (!order.is_paid && order.payment_mode === 'on_table' && order.status === 'ready');
      }
      if (chip === 'preparing') {
        return ['pending', 'confirmed', 'preparing'].includes(order.status)
          || order.status_group === 'preparing'
          || order.status_group === 'pending';
      }
      return true;
    };

    const urgencyRank = (order) => {
      if (order.is_urgent || order.is_delayed) return 0;
      if (['pending', 'confirmed', 'preparing'].includes(order.status)) return 1;
      if (order.status === 'ready') return 2;
      if (order.status === 'awaiting_payment' || String(order.status || '').includes('payment')) return 3;
      return 4;
    };

    const filteredOrders = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      return localOrders.value.filter((order) => {
        if (isOrderCompleted(order)) return false;
        if (!matchesChip(order, statusChip.value)) return false;
        if (tableFilterId.value && Number(order.table_id) !== Number(tableFilterId.value)) return false;
        if (q) {
          const hay = `${order.search_text || ''} ${order.customer_name || ''} ${order.table_label || ''} ${order.table_number || ''} ${order.id}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    });

    const sortedOrders = computed(() => [...filteredOrders.value].sort((a, b) => {
      const rank = urgencyRank(a) - urgencyRank(b);
      if (rank !== 0) return rank;
      return new Date(a.created_at) - new Date(b.created_at);
    }));

    const sheetOrder = computed(() => {
      if (!sheetOrderId.value) return null;
      return localOrders.value.find((o) => o.id === sheetOrderId.value) || null;
    });

    const countForChip = (chip) => localOrders.value.filter((order) => !isOrderCompleted(order) && matchesChip(order, chip)).length;

    const filterChips = computed(() => [
      { id: 'all', label: 'همه', count: countForChip('all') },
      { id: 'preparing', label: 'آماده‌سازی', count: countForChip('preparing') },
      { id: 'ready', label: 'آماده', count: countForChip('ready') },
      { id: 'payment', label: 'پرداخت', count: countForChip('payment') },
      { id: 'delayed', label: 'تأخیر', count: countForChip('delayed') },
    ]);

    const journeySteps = (order) => {
      if (!props.assistMode) return getJourneyStepsForOrder(order, orderJourneys.value);
      if (!props.assistCanUpdateStatus) return [];

      const steps = [
        { step_key: 'pending', title: 'در انتظار تأیید' },
        { step_key: 'confirmed', title: 'تأیید سفارش' },
        { step_key: 'preparing', title: 'در حال آماده‌سازی' },
        { step_key: 'ready', title: 'آماده' },
        { step_key: 'completed', title: 'تکمیل شده' },
      ];
      return steps.some((step) => step.step_key === order?.status) ? steps : [];
    };

    const nextOrderAction = (order) => {
      if (isOrderCompleted(order)) return null;
      if (props.assistMode) {
        const transitions = {
          pending: ['confirmed', 'تأیید سفارش'],
          confirmed: ['preparing', 'شروع آماده‌سازی'],
          preparing: ['ready', 'آماده‌سازی انجام شد'],
          ready: ['completed', 'تکمیل سفارش'],
        };
        const next = transitions[order?.status];
        return next ? { status: next[0], label: next[1] } : null;
      }
      const nextStep = getNextJourneyStep(order, orderJourneys.value);
      if (!nextStep) return null;
      return { status: nextStep.step_key, label: nextStep.title || 'مرحله بعد' };
    };

    const getOrderBaseAmount = (order) => {
      if (!order) return 0;
      return Number(order.payment?.order_amount ?? order.price ?? 0);
    };

    const needsBillSplitReview = (order, targetStatus = null) => {
      if (!order || order.payment_mode !== 'on_table' || order.status !== 'awaiting_payment') return false;
      if (targetStatus && targetStatus === 'awaiting_payment') return false;
      return true;
    };

    const counterPaymentConfirmLabel = computed(() => {
      const label = pendingAdvanceAction.value?.label;
      return label ? `پرداخت — ${label}` : 'پرداخت انجام شد';
    });

    const openOrderSheet = (order) => {
      sheetOrderId.value = order?.id || null;
    };

    const closeOrderSheet = () => {
      sheetOrderId.value = null;
    };

    const updateLocalOrder = (orderId, changes) => {
      const index = localOrders.value.findIndex((item) => item.id === orderId);
      if (index !== -1) localOrders.value[index] = { ...localOrders.value[index], ...changes };
    };

    const removeCompletedOrder = (orderId) => {
      localOrders.value = localOrders.value.filter((item) => item.id !== orderId);
      if (sheetOrderId.value === orderId) sheetOrderId.value = null;
    };

    const applyOrderStatusUpdate = (orderId, changes) => {
      const existing = localOrders.value.find((item) => item.id === orderId);
      const merged = { ...(existing || {}), ...changes };
      if (isOrderCompleted(merged)) {
        removeCompletedOrder(orderId);
        showToast('success', 'تکمیل شد');
        return true;
      }
      updateLocalOrder(orderId, changes);
      return false;
    };

    const paymentPatch = (order, payment) => ({
      ...(order?.payment || {}),
      ...(payment || {}),
    });

    const performOrderAdvance = async (order, action, tenders = null, openAccount = null) => {
      if (!order?.id || !action?.status || advancingOrderId.value) return;
      if (props.assistMode && (!props.assistCanUpdateStatus || !order.routes?.status)) return;
      advancingOrderId.value = order.id;
      try {
        const payload = {};
        if (tenders) payload.tenders = tenders;
        if (openAccount) payload.open_account = openAccount;
        const response = props.assistMode
          ? await axios.put(order.routes?.status, { status: action.status })
          : await axios.post(buildOrderStatusUrl(order, action.status), payload);
        if (response.data?.success) {
          const moved = applyOrderStatusUpdate(order.id, {
            status: response.data.status,
            status_label: response.data.status_label,
            progress_percent: response.data.progress_percent,
            is_journey_completed: response.data.is_journey_completed,
            is_paid: response.data.is_paid,
            payment_gateway: response.data.payment_gateway,
            payment: paymentPatch(order, response.data.payment),
          });
          if (!moved) showToast('success', response.data.message || 'به‌روز شد');
        }
      } catch (error) {
        showToast('error', error.response?.data?.message || 'خطا');
      } finally {
        advancingOrderId.value = null;
      }
    };

    const openCounterPaymentModal = (order, action) => {
      counterPaymentMode.value = 'settle';
      counterPaymentOrder.value = order;
      pendingAdvanceAction.value = action;
      counterPaymentModalOpen.value = true;
    };

    const openTenderEdit = (order) => {
      counterPaymentMode.value = 'edit';
      counterPaymentOrder.value = order;
      pendingAdvanceAction.value = null;
      counterPaymentModalOpen.value = true;
    };

    const closeCounterPaymentModal = () => {
      counterPaymentModalOpen.value = false;
      counterPaymentMode.value = 'settle';
      counterPaymentOrder.value = null;
      pendingAdvanceAction.value = null;
    };

    const savePaymentTenders = async (order, tenders, openAccount = null) => {
      if (!order?.id) return;
      try {
        const payload = { tenders };
        if (openAccount) payload.open_account = openAccount;
        const response = await axios.post(buildOrderPaymentTendersUrl(order), payload);
        if (response.data?.success) {
          updateLocalOrder(order.id, {
            payment: paymentPatch(order, response.data.payment),
          });
          showToast('success', response.data.message || 'روش پرداخت ثبت شد');
        }
      } catch (error) {
        showToast('error', error.response?.data?.message || 'خطا در ثبت روش پرداخت');
      }
    };

    const handleCounterPaymentConfirmed = async (payload) => {
      const order = counterPaymentOrder.value;
      const action = pendingAdvanceAction.value;
      const mode = counterPaymentMode.value;
      const tenders = payload?.tenders || [];
      const openAccount = payload?.open_account || null;
      closeCounterPaymentModal();
      if (mode === 'edit') {
        await savePaymentTenders(order, tenders, openAccount);
        return;
      }
      if (order && action) await performOrderAdvance(order, action, tenders, openAccount);
    };

    const advanceOrder = async (order, actionFromFlow = null) => {
      const action = actionFromFlow?.status
        ? { status: actionFromFlow.status, label: actionFromFlow.label || actionFromFlow.status }
        : nextOrderAction(order);
      if (!action) {
        showToast('info', 'مرحله بعدی نیست');
        return;
      }
      if (!props.assistMode && needsBillSplitReview(order, action.status)) {
        openCounterPaymentModal(order, action);
        return;
      }
      await performOrderAdvance(order, action);
    };

    const handleSheetAdvance = (order, action) => advanceOrder(order, action);

    const openEditModal = (order) => {
      editingOrder.value = order;
      editOrderModalOpen.value = true;
    };

    const openEditFromSheet = (order) => {
      closeOrderSheet();
      openEditModal(order);
    };

    const closeEditModal = () => {
      editOrderModalOpen.value = false;
      editingOrder.value = null;
    };

    const handleOrderEdited = (payload) => {
      const data = payload?.order ? payload : (payload?.data || payload);
      if (data?.order) updateLocalOrder(data.order.id, data.order);
      else if (editingOrder.value?.id && data) updateLocalOrder(editingOrder.value.id, data);
      showToast('success', 'ویرایش شد');
      closeEditModal();
      refreshAll();
    };

    const handleOrderCreated = (response) => {
      const newOrder = response?.order || response?.data?.order;
      if (!newOrder) {
        showToast('error', response?.message || 'سفارش ثبت شد ولی در لیست نیامد');
        return;
      }

      const exists = localOrders.value.some((order) => Number(order.id) === Number(newOrder.id));
      if (!exists) {
        localOrders.value.unshift(newOrder);
      }
      seenOrderIds.value.add(Number(newOrder.id));
      quickOrderModalOpen.value = false;
      activeView.value = 'orders';
      sheetOrderId.value = newOrder.id;
      showToast('success', response?.message || 'سفارش جدید ثبت شد');
      void refreshAll({ notify: false });
    };

    const requestCancelOrder = (order) => {
      pendingCancelOrder.value = order;
      cancelConfirmOpen.value = true;
    };

    const requestCancelFromSheet = (order) => {
      requestCancelOrder(order);
    };

    const closeCancelConfirm = () => {
      cancelConfirmOpen.value = false;
      pendingCancelOrder.value = null;
    };

    const confirmCancelOrder = async () => {
      const order = pendingCancelOrder.value;
      closeCancelConfirm();
      if (!order) return;
      try {
        const url = order.routes?.delete || routeHelper('venues.deleteOrder', { order: order.id });
        const response = await axios.post(url);
        if (response.data?.success) {
          removeCompletedOrder(order.id);
          showToast('success', response.data.message || 'لغو شد');
        } else {
          showToast('error', response.data?.message || 'لغو نشد');
        }
      } catch (error) {
        showToast('error', error.response?.data?.message || 'خطا');
      }
    };

    const activeTableFilter = computed(() => {
      if (!tableFilterId.value) return null;
      const table = localTables.value.find((item) => String(item.id) === String(tableFilterId.value));
      if (table) {
        return {
          id: table.id,
          label: table.label || table.name || table.table_number || tableFilterId.value,
        };
      }
      return { id: tableFilterId.value, label: tableFilterId.value };
    });

    const filterByTable = (table) => {
      activeView.value = 'orders';
      tableFilterId.value = String(table.id);
      statusChip.value = 'all';
    };

    const clearTableFilter = () => {
      tableFilterId.value = '';
    };

    const handleResolveCall = async (call) => {
      const result = await resolveWaiterCall(call);
      if (result?.success) showToast('success', 'رسیدگی شد');
      else showToast('error', 'خطا');
    };

    const refreshAll = async ({ notify = true } = {}) => {
      try {
        const url = props.routes?.poll || routeHelper('garcon.floor', { restaurant: props.restaurant.id });
        const response = await axios.get(url, {
          headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        });
        if (!response.data?.success) return;

        const nextOrders = (response.data.orders || []).filter((o) => !isOrderCompleted(o));
        const existingOrderMap = new Map(localOrders.value.map((order) => [order.id, order]));

        for (const order of nextOrders) {
          const isNewOrder = !seenOrderIds.value.has(order.id);
          if (isNewOrder) {
            seenOrderIds.value.add(order.id);
            if (notify) {
              await notifyNewOrder(order);
            }
          }
          existingOrderMap.set(order.id, order);
        }

        localOrders.value = Array.from(existingOrderMap.values()).filter((o) => !isOrderCompleted(o));

        if (Array.isArray(response.data.tables)) localTables.value = response.data.tables;
        if (response.data.summary) localSummary.value = response.data.summary;
        if (Array.isArray(response.data.waiter_calls)) {
          await syncWaiterCalls(response.data.waiter_calls, { notify });
        }
        if (sheetOrderId.value && !localOrders.value.some((o) => o.id === sheetOrderId.value)) {
          sheetOrderId.value = null;
        }
      } catch (error) {
        // silent
      }
    };

    const logout = () => {
      window.dispatchEvent(new CustomEvent('garcon:realtime-stop'));
      const logoutUrl = routeHelper('logout');
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = logoutUrl === '#' ? '/logout' : logoutUrl;
      const tokenInput = document.createElement('input');
      tokenInput.type = 'hidden';
      tokenInput.name = '_token';
      tokenInput.value = csrfToken || '';
      form.appendChild(tokenInput);
      document.body.appendChild(form);
      form.submit();
    };

    const onKeydown = (event) => {
      const tag = String(event.target?.tagName || '').toLowerCase();
      const typing = tag === 'input' || tag === 'textarea' || event.target?.isContentEditable;
      if (event.key === '/' && !typing) {
        event.preventDefault();
        searchRef.value?.focus();
      }
      if (event.key === 'Escape') {
        if (cancelConfirmOpen.value) closeCancelConfirm();
        else if (sheetOrderId.value) closeOrderSheet();
        else if (activeView.value !== 'orders') activeView.value = 'orders';
      }
    };

    watch(waiterCalls, (calls = []) => {
      if (!Array.isArray(calls)) return;

      if (!waiterCallsSeeded) {
        calls.forEach((call) => {
          if (call?.id) knownWaiterCallIds.add(call.id);
        });
        waiterCallsSeeded = true;
        return;
      }

      calls.forEach((call) => {
        if (!call?.id || knownWaiterCallIds.has(call.id)) return;
        knownWaiterCallIds.add(call.id);
        showPushBanner({
          title: 'فراخوان گارسون',
          body: `میز ${call.table_no || call.table_number || ''}${call.reason_label ? ` · ${call.reason_label}` : ''}`,
        });
      });
    });

    onMounted(async () => {
      syncFromProps();
      initNotifications();
      initSound();
      loadSoundPreference();
      await initWakeLock();

      const savedNotifications = localStorage.getItem('orders_notifications_enabled');
      if (savedNotifications !== null) {
        notificationsEnabled.value = savedNotifications === '1';
      }

      if (soundUnlocked.value && !needsNotificationPermission.value) {
        alertSetupDismissed.value = true;
      }

      if (!props.assistMode) startWaiterPolling();
      await refreshAll({ notify: false });
      pollTimer = setInterval(() => { void refreshAll(); }, 8000);
      clockTimer = setInterval(() => { nowTick.value = Date.now(); }, 30000);
      document.addEventListener('keydown', onKeydown);
      window.addEventListener('employee:push', handleEmployeePush);
    });

    onBeforeUnmount(() => {
      stopWaiterPolling();
      if (pollTimer) clearInterval(pollTimer);
      if (clockTimer) clearInterval(clockTimer);
      dismissPushBanner();
      document.removeEventListener('keydown', onKeydown);
      window.removeEventListener('employee:push', handleEmployeePush);
      cleanupSound();
      void cleanupWakeLock();
    });

    // Voice assistant (lazy: nothing loads until the mic is used)
    const voiceContextUrl = computed(() => props.routes?.voiceContext || `${routeHelper('garcon.floor', { restaurant: props.restaurant.id })}/voice/context`);
    const voiceOrderId = computed(() => editingOrder.value?.id || sheetOrderId.value || null);
    const onVoiceExecuted = () => { refreshAll({ notify: false }); };

    return {
      voiceContextUrl,
      voiceOrderId,
      onVoiceExecuted,
      toasts,
      closeToast,
      activeView,
      searchQuery,
      statusChip,
      advancingOrderId,
      searchRef,
      sortedOrders,
      sheetOrder,
      filterChips,
      journeySteps,
      localTables,
      localSummary,
      waiterCalls,
      resolvingWaiterCallId,
      userName,
      theme,
      setTheme,
      canSeeDashboard,
      menuItems,
      menuItemsUrl,
      customerSuggestUrl,
      openAccountLookupUrl,
      createOrderUrl,
      deliveryCharge,
      postOptions,
      allowSeatingControl,
      seatingTables,
      editOrderModalOpen,
      quickOrderModalOpen,
      editingOrder,
      counterPaymentModalOpen,
      counterPaymentMode,
      counterPaymentOrder,
      openTenderEdit,
      counterPaymentConfirmLabel,
      cancelConfirmOpen,
      notificationsEnabled,
      soundEnabled,
      keepAwakeEnabled,
      showAlertSetupBanner,
      alertSetupLoading,
      pushBanner,
      formatTimeElapsed,
      getOrderBaseAmount,
      openOrderSheet,
      closeOrderSheet,
      handleSheetAdvance,
      openEditModal,
      openEditFromSheet,
      closeEditModal,
      handleOrderEdited,
      handleOrderCreated,
      requestCancelOrder,
      requestCancelFromSheet,
      closeCancelConfirm,
      confirmCancelOrder,
      activeTableFilter,
      filterByTable,
      clearTableFilter,
      handleResolveCall,
      handleCounterPaymentConfirmed,
      closeCounterPaymentModal,
      enableOrderAlerts,
      toggleNotifications,
      toggleSoundNotification,
      toggleKeepAwake,
      dismissPushBanner,
      openPushTarget,
      logout,
    };
  },
};
</script>

<style scoped>
.g-assist-nav {
  display: flex;
  gap: 0.5rem;
  padding: 0.55rem 1rem;
  overflow-x: auto;
  border-bottom: 1px solid var(--g-border);
  background: var(--g-bg-elevated);
}
.g-assist-nav a {
  flex: 0 0 auto;
  padding: 0.4rem 0.7rem;
  border-radius: 8px;
  color: var(--g-muted);
  text-decoration: none;
  font-size: 0.82rem;
}
.g-assist-nav a[aria-current='page'] {
  color: var(--g-text);
  background: var(--g-surface-hover);
}
.g-shell {
  /* Bound the shell to the viewport so .g-main becomes the scroller.
     Without a fixed height + min-height:0 on the flex child, Android
     WebView clips content and vertical scroll never starts. */
  height: 100dvh;
  max-height: 100dvh;
  min-height: 0;
  width: 100%;
  max-width: 100%;
  display: flex;
  flex-direction: column;
  background: var(--g-bg, #0d0d0f);
  color: var(--g-text);
  overflow: hidden;
  box-sizing: border-box;
}
.g-push-banner {
  position: fixed;
  top: 0.85rem;
  left: 50%;
  transform: translateX(-50%);
  z-index: 1400;
  width: min(92vw, 420px);
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  padding: 0.85rem 0.95rem;
  border-radius: 10px;
  border: 1px solid rgba(227, 38, 82, 0.35);
  background: var(--g-card);
  box-shadow: 0 18px 40px var(--g-shadow);
  cursor: pointer;
}
.g-push-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--g-accent-soft);
  color: var(--g-accent);
  flex-shrink: 0;
  font-size: 1.1rem;
}
.g-push-body {
  flex: 1;
  min-width: 0;
}
.g-push-body strong {
  display: block;
  font-size: 0.88rem;
  color: var(--g-text);
}
.g-push-body p {
  margin: 0.25rem 0 0;
  color: var(--g-muted);
  font-size: 0.8rem;
  line-height: 1.5;
}
.g-push-close {
  border: 0;
  background: transparent;
  color: var(--g-subtle);
  font-size: 1.2rem;
  line-height: 1;
  cursor: pointer;
  padding: 0 0.15rem;
}
.g-alert-setup {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  margin: 0.75rem 1.25rem ;
  padding: 0.85rem 1rem;
  border-radius: 10px;
  border: 1px solid rgba(251, 191, 36, 0.35);
  background: linear-gradient(135deg, rgba(251, 191, 36, 0.14), rgba(249, 115, 22, 0.08));
}
.g-alert-setup-content {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  min-width: 0;
}
.g-alert-setup-content i {
  color: #fbbf24;
  font-size: 1.2rem;
  margin-top: 0.1rem;
  flex-shrink: 0;
}
.g-alert-setup-content strong {
  display: block;
  font-size: 0.88rem;
  color: var(--g-text);
}
.g-alert-setup-content p {
  margin: 0.3rem 0 0;
  color: var(--g-muted);
  font-size: 0.78rem;
  line-height: 1.5;
}
.g-alert-setup-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.6rem 0.9rem;
  border: 0;
  border-radius: 10px;
  background: #d97706;
  color: #fff;
  font: inherit;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}
.g-alert-setup-btn:disabled {
  opacity: 0.7;
  cursor: wait;
}
.g-tabs {
  display: flex;
  width: 100%;
  border-bottom: 1px solid var(--g-border-soft);
  background: var(--g-bg-elevated);
}
.tab {
  flex: 1 1 50%;
  width: 50%;
  border: 0;
  background: transparent;
  color: var(--g-muted);
  padding: 0.85rem 0.75rem;
  font-size: 0.92rem;
  font-weight: 700;
  cursor: pointer;
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
}
.tab em {
  font-style: normal;
  min-width: 1.25rem;
  height: 1.25rem;
  padding: 0 0.35rem;
  border-radius: 10px;
  background: var(--g-surface-hover);
  color: var(--g-muted);
  font-size: 0.7rem;
  font-weight: 700;
  display: inline-grid;
  place-items: center;
}
.tab.active {
  color: var(--g-text);
}
.tab.active::after {
  content: '';
  position: absolute;
  right: 18%;
  left: 18%;
  bottom: 0;
  height: 2px;
  border-radius: 10px;
  background: var(--g-accent);
}
.tab.active em {
  background: var(--g-accent);
  color: #fff;
}
.g-main {
  flex: 1 1 auto;
  min-height: 0;
  overflow-x: hidden;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-y: contain;
  touch-action: pan-y;
  padding: 1rem 1.25rem 2.5rem;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}
.g-panel {
  width: min(760px, 100%);
  max-width: 100%;
  margin-inline: auto;
  box-sizing: border-box;
}
.g-search {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: var(--g-card);
  border: 1px solid var(--g-border-soft);
  border-radius: 10px;
  color: var(--g-subtle);
  padding: 0.55rem 0.85rem;
  margin-bottom: 0.65rem;
}
.g-search:focus-within {
  border-color: rgba(227, 38, 82, 0.45);
  box-shadow: 0 0 0 3px var(--g-accent-soft);
  color: var(--g-text);
}
.g-search input {
  flex: 1;
  border: 0;
  background: transparent;
  outline: none;
  font-size: 0.9rem;
  color: var(--g-text);
  min-width: 0;
}
.g-search input::placeholder {
  color: var(--g-subtle);
}
.g-table-filter {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  margin-bottom: 0.65rem;
  padding: 0.55rem 0.75rem;
  border-radius: 10px;
  border: 1px solid rgba(227, 38, 82, 0.35);
  background: var(--g-accent-soft);
  color: var(--g-text);
  font-size: 0.84rem;
}
.g-table-filter span {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  min-width: 0;
  font-weight: 600;
}
.g-table-filter span i {
  color: var(--g-accent);
  font-size: 1rem;
}
.clear-filter {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  border: 1px solid var(--g-border);
  background: var(--g-card);
  color: var(--g-text);
  border-radius: 10px;
  padding: 0.3rem 0.65rem;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}
.clear-filter:hover {
  border-color: rgba(227, 38, 82, 0.45);
  background: var(--g-surface-hover);
}
.order-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}
.empty {
  margin-top: 0.85rem;
  padding: 3.25rem 1.25rem;
  text-align: center;
  color: var(--g-subtle);
  border: 1px dashed var(--g-border);
  border-radius: 10px;
  background: var(--g-card);
}

.g-confirm-overlay {
  position: fixed;
  inset: 0;
  z-index: 1200;
  display: grid;
  place-items: center;
  padding: 1rem;
  background: rgba(0, 0, 0, 0.7);
  backdrop-filter: blur(3px);
}
.g-confirm {
  width: min(100%, 400px);
  background: var(--g-card);
  border: 1px solid var(--g-border);
  border-radius: 10px;
  padding: 1.15rem 1.2rem 1.1rem;
  box-shadow: 0 24px 60px var(--g-shadow);
  color: var(--g-text);
  font-family: 'BBC Reith Qalam', Vazirmatn, vazir, Tahoma, sans-serif;
}
.g-confirm-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: rgba(227, 38, 82, 0.16);
  color: #e32652;
  font-size: 1.35rem;
  margin-bottom: 0.55rem;
}
.g-confirm h3 {
  margin: 0;
  font-size: 1.05rem;
  color: var(--g-text);
}
.g-confirm p {
  margin: 0.45rem 0 0;
  color: var(--g-muted);
  font-size: 0.88rem;
  line-height: 1.7;
}
.g-confirm-actions {
  margin-top: 1rem;
  display: flex;
  justify-content: flex-end;
  gap: 0.45rem;
}
.btn {
  border-radius: 10px;
  padding: 0.55rem 0.9rem;
  font: inherit;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
}
.btn.ghost {
  border: 1px solid var(--g-border);
  background: var(--g-surface-hover);
  color: var(--g-text);
}
.btn.danger {
  border: 0;
  background: linear-gradient(135deg, #e32652, #b81d42);
  color: #fff;
}

.g-confirm-enter-active,
.g-confirm-leave-active {
  transition: opacity 0.18s ease;
}
.g-confirm-enter-from,
.g-confirm-leave-to {
  opacity: 0;
}

@media (max-width: 640px) {
  .g-main {
    padding: 0.85rem;
    padding-bottom: calc(2rem + env(safe-area-inset-bottom, 0px));
  }
  .g-panel {
    width: 100%;
    margin-inline: 0;
  }
  .order-list { gap: 0.55rem; }
  .g-alert-setup {
    margin: 0.65rem 0.85rem 0;
    flex-direction: column;
    align-items: stretch;
  }
  .g-alert-setup-btn {
    justify-content: center;
  }
}
</style>
