<template>
  <div class="orders-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section v-if="showAlertSetupBanner" class="alert-setup-banner">
      <div class="alert-setup-content">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div>
          <strong>برای شنیدن صدای سفارش، اعلان‌ها را فعال کنید</strong>
          <p>روی دکمه زیر بزنید تا دسترسی اعلان و پخش صدا فعال شود. بدون این مرحله، مرورگر روی سرور اجازه پخش صدا نمی‌دهد.</p>
        </div>
      </div>
      <button type="button" class="alert-setup-btn" :disabled="alertSetupLoading" @click="enableOrderAlerts">
        <i class="fa-solid fa-bell"></i>
        {{ alertSetupLoading ? 'در حال فعال‌سازی...' : 'فعال‌سازی اعلان و صدا' }}
      </button>
    </section>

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
      @manual-refund-required="openManualRefundModal"
    />

    <OrderManualChargeModal
      v-if="!assistMode"
      :is-open="manualChargeModalOpen"
      :order-id="manualChargeInfo?.orderId"
      :customer-name="manualChargeInfo?.customerName"
      :phone-number="manualChargeInfo?.phoneNumber"
      :old-order-amount="manualChargeInfo?.oldOrderAmount"
      :new-order-amount="manualChargeInfo?.newOrderAmount"
      :charge-payable-toman="manualChargeInfo?.chargePayableToman"
      :sms-sent="manualChargeInfo?.smsSent !== false"
      :currency-sign="postOptions.currency_sign"
      @close="closeManualChargeModal"
    />

    <OrderManualRefundModal
      v-if="!assistMode"
      :is-open="manualRefundModalOpen"
      :order-id="manualRefundInfo?.orderId"
      :customer-name="manualRefundInfo?.customerName"
      :phone-number="manualRefundInfo?.phoneNumber"
      :refund-toman="manualRefundInfo?.refundToman"
      :title="manualRefundInfo?.title"
      :message="manualRefundInfo?.message"
      :currency-sign="postOptions.currency_sign"
      @close="closeManualRefundModal"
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

    <!-- Header -->
    <section class="orders-topbar">
      <div class="topbar-identity">
        <span class="topbar-eyebrow">{{ restaurant.title }}</span>
        <div class="topbar-title-row">
          <h1>{{ labels.orders }}</h1>
          <span class="topbar-stat" :title="`${displayOrders.length} سفارش نمایش داده شده از ${totalOrdersCount}`">
            <i class="fa-solid fa-inbox"></i>
            <strong>{{ displayOrders.length }}</strong>
            <span class="stat-sep">/</span>
            <span>{{ totalOrdersCount }}</span>
          </span>
        </div>
      </div>

      <div class="topbar-actions">
        <div class="topbar-toggles" role="group" aria-label="تنظیمات صفحه">
          <button
            type="button"
            class="toggle-btn"
            :class="{ on: notificationsEnabled }"
            @click="toggleNotifications"
            :title="notificationsEnabled ? 'غیرفعال کردن اطلاع‌رسانی' : 'فعال کردن اطلاع‌رسانی'"
          >
            <i :class="['fa-solid', notificationsEnabled ? 'fa-bell' : 'fa-bell-slash']"></i>
          </button>
          <button
            type="button"
            class="toggle-btn"
            :class="{ on: soundEnabled }"
            @click="toggleSoundNotification"
            :title="soundEnabled ? 'خاموش کردن صدا' : 'روشن کردن صدا'"
          >
            <i :class="['fa-solid', soundEnabled ? 'fa-volume-high' : 'fa-volume-mute']"></i>
          </button>
          <button
            type="button"
            class="toggle-btn"
            :class="{ on: keepAwakeEnabled }"
            @click="toggleKeepAwake"
            :title="keepAwakeEnabled ? 'غیرفعال کردن روشن نگه داشتن صفحه' : 'روشن نگه داشتن صفحه (جلوگیری از قفل شدن)'"
          >
            <i :class="['fa-solid', keepAwakeEnabled ? 'fa-sun' : 'fa-moon']"></i>
          </button>
        </div>

        <div class="topbar-cta">
          <UiButton v-if="!assistMode" type="button" ghost class="history-btn" @click="goToHistory">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>تاریخچه</span>
          </UiButton>
          <UiButton v-if="!assistMode" type="button" class="new-order-btn" @click="quickOrderModalOpen = true">
            <i class="fa-solid fa-plus"></i>
            <span>سفارش جدید</span>
          </UiButton>
        </div>
      </div>
    </section>

    <!-- Toolbar -->
    <section class="orders-toolbar">
      <div class="toolbar-main">
        <div class="search-wrap">
          <i class="fa-solid fa-search"></i>
          <UiInput v-model="searchQuery" :placeholder="assistMode ? 'جستجوی شماره سفارش یا میز...' : 'جستجو: شماره، نام، تلفن...'" class="search-input" />
        </div>
        <div class="toolbar-selects">
          <UiSelect v-model="typeFilterSelect" class="toolbar-select">
            <option value="">همه انواع</option>
            <option value="on-table">میز</option>
            <option value="takeaway">بیرون بر</option>
            <option value="delivery">تحویل</option>
          </UiSelect>
          <UiSelect v-model="sortBy" class="toolbar-select">
            <option value="latest">جدیدترین</option>
            <option value="oldest">قدیمی‌ترین</option>
            <option value="urgent">فوری‌ترین</option>
            <option value="waiting_time">بیشترین انتظار</option>
          </UiSelect>
          <button v-if="!assistMode" type="button" class="filter-toggle" :class="{ active: advancedFiltersOpen || hasAdvancedFilters }" @click="advancedFiltersOpen = !advancedFiltersOpen">
            <i class="fa-solid fa-sliders"></i>
            فیلترهای بیشتر
            <span v-if="hasAdvancedFilters" class="filter-dot"></span>
          </button>
        </div>
      </div>

      <div class="status-pills">
        <button
          v-for="pill in statusPills"
          :key="pill.key"
          type="button"
          :class="['status-pill', pill.key, { active: statusFilter === pill.key }]"
          @click="statusFilter = pill.key"
        >
          <i v-if="pill.icon" :class="pill.icon"></i>
          {{ pill.label }} ({{ pill.count }})
        </button>
      </div>

      <transition name="slide-fade">
        <div v-if="advancedFiltersOpen && !assistMode" class="advanced-filters">
          <div class="advanced-grid">
            <div class="filter-field">
              <label>رستوران</label>
              <UiSelect v-model="selectedRestaurantId" @change="changeRestaurant">
                <option v-for="item in accessibleRestaurants" :key="item.id" :value="item.id">
                  {{ item.title }}
                </option>
              </UiSelect>
            </div>
            <div class="filter-field">
              <label>روش پرداخت</label>
              <UiSelect v-model="paymentModeFilter">
                <option value="">همه</option>
                <option value="gateway">پرداخت آنلاین</option>
                <option value="on_table">پرداخت در محل</option>
              </UiSelect>
            </div>
            <div class="filter-field">
              <label>شماره میز</label>
              <UiInput v-model="tableNumberFilter" type="text" placeholder="مثال: 5 یا A-3" />
            </div>
            <div class="filter-field">
              <label>بازه زمانی</label>
              <UiSelect v-model="timeRangeFilter">
                <option value="">همه</option>
                <option value="today">امروز</option>
                <option value="last_hour">آخرین ساعت</option>
                <option value="last_24h">آخرین 24 ساعت</option>
                <option value="this_week">این هفته</option>
              </UiSelect>
            </div>
          </div>
          <button v-if="hasActiveFilters" type="button" class="clear-filters" @click="clearAllFilters">
            <i class="fa-solid fa-times"></i> پاک کردن همه فیلترها
          </button>
        </div>
      </transition>
    </section>

    <!-- Orders List -->
    <section class="orders-list-section">
      <div v-if="displayOrders.length" class="orders-list">
        <article
          v-for="order in displayOrders"
          :key="order.id"
          :class="['order-row', {
            'is-urgent': order.is_urgent,
            'is-delayed': order.is_delayed,
            'is-delivery': order.type === 'delivery',
          }]"
          @click="openOrder(order)"
        >
          <div class="row-primary">
            <span class="order-id">#{{ order.id }}</span>
            <span class="status-tag" :data-status="order.status">{{ order.status_label }}</span>
            <span class="type-tag" :data-type="order.type">{{ getOrderTypeLabel(order.type) }}</span>
            <span v-if="order.table_label || order.table_number" class="meta-tag">میز {{ order.table_label || order.table_number }}</span>
            <span v-if="!assistMode && getPaymentModeLabel(order)" class="meta-tag">{{ getPaymentModeLabel(order) }}</span>
            <span v-if="order.is_urgent" class="flag-tag urgent"><i class="fa-solid fa-fire"></i> فوری</span>
            <span v-if="order.is_delayed" class="flag-tag delayed"><i class="fa-solid fa-clock"></i> تأخیر</span>
          </div>

          <div class="row-secondary">
            <span class="customer-name">{{ assistMode ? `سفارش #${order.id}` : (order.customer_name || 'بدون نام') }}</span>
            <span class="sep">·</span>
            <span class="items-info">{{ order.items.length }} آیتم</span>
            <span class="sep">·</span>
            <span class="time-info" :class="getWaitClass(order)">{{ formatTimeElapsed(order.created_at) }}</span>
          </div>

          <div v-if="order.items?.length" class="row-items">
            <div v-for="item in order.items" :key="item.id" class="row-item-line">
              <span class="row-item-name">{{ item.menu?.name }} ×{{ item.quantity }}</span>
              <span v-if="item.variant_title" class="row-item-meta">{{ item.variant_title }}</span>
              <span
                v-for="extra in item.extras || []"
                :key="`${item.id}-extra-${extra.id || extra.title}`"
                class="row-item-meta"
              >+ {{ extra.title }}</span>
            </div>
          </div>

          <div class="row-end" @click.stop>
            <span v-if="!assistMode" class="price">{{ order.price_formatted }}</span>
            <div class="row-actions">
              <button
                v-if="nextOrderAction(order) && (!assistMode || assistCanUpdateStatus)"
                type="button"
                class="action-primary"
                title="مرحله بعد"
                @click="advanceOrder(order)"
              >
                {{ nextOrderAction(order).label }}
              </button>
              <button
                v-if="!assistMode && order.status === 'ready'"
                type="button"
                class="action-icon"
                title="تماس با مشتری"
                @click="callCustomer(order)"
              >
                <i class="fa-solid fa-phone"></i>
              </button>
              <button
                v-if="!assistMode && canEditOrder(order)"
                type="button"
                class="action-icon"
                title="ویرایش"
                @click="openEditModal(order)"
              >
                <i class="fa-solid fa-pen"></i>
              </button>
              <button type="button" class="action-icon" title="جزئیات" @click="openOrder(order)">
                <i class="fa-solid fa-eye"></i>
              </button>
              <button v-if="!assistMode" type="button" class="action-icon danger" title="حذف" @click="deleteOrder(order)">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </div>
        </article>
      </div>

      <div v-else class="empty-state">
        <i class="fa-solid fa-inbox"></i>
        <p>سفارشی با این فیلترها یافت نشد</p>
        <button v-if="hasActiveFilters" type="button" class="clear-filters" @click="clearAllFilters">
          پاک کردن فیلترها
        </button>
      </div>
    </section>

    <!-- Drawer -->
    <Teleport to="body">
      <transition name="drawer-fade">
        <div v-if="drawerOpen" class="panel-modal-overlay panel-modal-overlay--drawer-end order-drawer-backdrop" :data-theme="drawerTheme" @click.self="closeDrawer">
        <aside class="order-drawer">
          <div class="drawer-header">
            <div>
              <h3>سفارش #{{ selectedOrder?.id }}</h3>
              <div class="drawer-meta">
                <span class="status-tag" :data-status="selectedOrder?.status">{{ selectedOrder?.status_label }}</span>
                <span class="type-tag" :data-type="selectedOrder?.type">{{ getOrderTypeLabel(selectedOrder?.type) }}</span>
                <span v-if="!assistMode && getPaymentModeLabel(selectedOrder)" class="meta-tag">{{ getPaymentModeLabel(selectedOrder) }}</span>
              </div>
            </div>
            <button type="button" class="drawer-close" @click="closeDrawer">×</button>
          </div>

          <div v-if="selectedOrder" class="drawer-content">
            <div class="drawer-section drawer-journey">
              <h4><i class="fa-solid fa-road"></i> مسیر و تغییر وضعیت</h4>
              <OrderJourneyPanel
                v-if="!assistMode"
                :order="selectedOrder"
                :order-journeys="orderJourneys"
                @updated="handleOrderUpdated"
                @payment-settle="handlePaymentSettle"
              />
            </div>

            <div v-if="!assistMode" class="drawer-section">
              <h4><i class="fa-solid fa-user"></i> مشتری</h4>
              <div class="drawer-details">
                <div v-if="selectedOrder.customer_name" class="detail-row">
                  <span class="detail-label">نام</span>
                  <span class="detail-value">{{ selectedOrder.customer_name }}</span>
                </div>
                <div v-if="selectedOrder.phone_number" class="detail-row">
                  <span class="detail-label">تلفن</span>
                  <span class="detail-value">{{ selectedOrder.phone_number }}</span>
                </div>
                <div v-if="selectedOrder.table_number" class="detail-row">
                  <span class="detail-label">میز</span>
                  <span class="detail-value">{{ selectedOrder.table_number }}</span>
                </div>
                <div v-if="selectedOrder.address" class="detail-row">
                  <span class="detail-label">آدرس</span>
                  <span class="detail-value">{{ selectedOrder.address }}</span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">زمان</span>
                  <span class="detail-value">{{ selectedOrder.created_at_formatted }}</span>
                </div>
              </div>
            </div>

            <div class="drawer-section">
              <h4><i class="fa-solid fa-box"></i> محصولات ({{ selectedOrder.items?.length || 0 }})</h4>
              <ul class="items-list">
                <li v-for="item in selectedOrder.items" :key="item.id" class="item-row">
                  <div class="item-main">
                    <strong>{{ item.menu?.name }}</strong>
                    <span class="item-qty">×{{ item.quantity }}</span>
                    <span v-if="!assistMode && item.line_total_formatted" class="item-price">{{ item.line_total_formatted }}</span>
                  </div>
                  <div v-if="item.variant_title" class="item-variant">
                    <i class="fa-solid fa-sliders"></i> {{ item.variant_title }}
                  </div>
                  <div
                    v-for="extra in item.extras || []"
                    :key="`${item.id}-extra-${extra.id || extra.title}`"
                    class="item-extra"
                  >
                    <i class="fa-solid fa-plus"></i> {{ extra.title }}
                  </div>
                </li>
              </ul>
            </div>

            <div v-if="!assistMode" class="drawer-section total-section">
              <div v-if="showPaymentBreakdown(selectedOrder)" class="total-breakdown">
                <div class="total-row subtotal-row">
                  <span>مبلغ سفارش</span>
                  <span>{{ getOrderAmountFormatted(selectedOrder) }}</span>
                </div>
                <div class="total-row fee-row">
                  <span>کارمزد ({{ getServiceFeePercentLabel(selectedOrder) }})</span>
                  <span>{{ getServiceFeeFormatted(selectedOrder) }}</span>
                </div>
              </div>
              <div class="total-row">
                <span>{{ showPaymentBreakdown(selectedOrder) ? 'قابل دریافت' : 'جمع کل' }}</span>
                <span class="total-amount">{{ selectedOrder.price_formatted }}</span>
              </div>
              <div v-if="selectedOrder.payment?.tender_label" class="total-row tender-row">
                <span>نحوه دریافت</span>
                <span>{{ selectedOrder.payment.tender_label }}</span>
              </div>
            </div>
          </div>

          <div v-if="selectedOrder" class="drawer-actions">
            <button
              v-if="!assistMode"
              type="button"
              class="action-invoice full"
              @click="printInvoice(selectedOrder)"
            >
              <i class="fa-solid fa-print"></i>رسید
            </button>
            <button
              v-if="!assistMode && canEditOrder(selectedOrder)"
              type="button"
              class="action-primary full"
              @click="openEditModal(selectedOrder)"
            >
              <i class="fa-solid fa-pen"></i> ویرایش سفارش
            </button>
            <button
              v-if="!assistMode && selectedOrder.payment?.can_edit_tenders"
              type="button"
              class="action-secondary full"
              @click="openTenderEdit(selectedOrder)"
            >
              <i class="fa-solid fa-money-bill-wave"></i> اصلاح روش پرداخت
            </button>
            <button
              v-if="!assistMode && selectedOrder.status === 'ready'"
              type="button"
              class="action-secondary full"
              @click="callCustomer(selectedOrder)"
            >
              <i class="fa-solid fa-phone"></i> تماس با مشتری
            </button>
            <button v-if="!assistMode" type="button" class="action-danger full" @click="deleteOrder(selectedOrder)">
              <i class="fa-solid fa-trash"></i> حذف سفارش
            </button>
          </div>
        </aside>
        </div>
      </transition>
    </Teleport>

    <VoiceAssistant
      v-if="!assistMode && voiceContextUrl"
      :context-url="voiceContextUrl"
      :current-order-id="voiceOrderId"
      @executed="onVoiceExecuted"
    />

  </div>
</template>

<script>
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { defineAsyncComponent } from 'vue';
// Separate chunk: the voice assistant never weighs on panel load (Vosk itself loads only on first mic use).
const VoiceAssistant = defineAsyncComponent(() => import('../../components/voice/VoiceAssistant.vue'));
import OrderJourneyPanel from '../../components/order/OrderJourneyPanel.vue';
import QuickOrderModal from '../../components/order/QuickOrderModal.vue';
import EditOrderModal from '../../components/order/EditOrderModal.vue';
import OrderManualChargeModal from '../../components/order/OrderManualChargeModal.vue';
import OrderManualRefundModal from '../../components/order/OrderManualRefundModal.vue';
import OrderCounterPaymentModal from '../../components/order/OrderCounterPaymentModal.vue';
import { formatFeePercentLabel, gatewayPayableToman } from '../../composables/useOrderPayment';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { useAppTheme } from '../../composables/useAppTheme';
import { useBrowserNotification } from '../../composables/useBrowserNotification';
import { useNotificationSound } from '../../composables/useNotificationSound';
import { useWakeLock } from '../../composables/useWakeLock';
import {
  getNextJourneyStep,
  buildOrderStatusUrl,
  buildOrderPaymentTendersUrl,
} from '../../composables/useOrderJourney';

export default {
  name: 'UserOrders',
  layout: AppLayout,
  components: {
    UiButton,
    UiInput,
    UiSelect,
    UiToastStack,
    VoiceAssistant,
    OrderJourneyPanel,
    QuickOrderModal,
    EditOrderModal,
    OrderManualChargeModal,
    OrderManualRefundModal,
    OrderCounterPaymentModal,
  },
  setup() {
    const page = usePage();
    const restaurant = computed(() => page.props.value?.restaurant || {});
    const postOptions = computed(() => page.props.value?.postOptions || {});
    const menuItems = computed(() => page.props.value?.menu_items || []);
    const deliveryCharge = computed(() => Number(page.props.value?.delivery_charge || 0));
    const allowSeatingControl = computed(() => Boolean(page.props.value?.allow_seating_control));
    const seatingTables = computed(() => page.props.value?.seating_tables || []);
    const accessibleRestaurants = computed(() => page.props.value?.accessible_restaurants || []);
    const orderJourneys = computed(() => page.props.value?.order_journeys || {});
    const assistMode = computed(() => page.props.value?.assistMode === true);
    const assistCanUpdateStatus = computed(() => page.props.value?.assistCanUpdateStatus === true);
    const panelRoutes = computed(() => page.props.value?.panelRoutes || {});
    const { toasts, showToast, closeToast } = useToast();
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

    const selectedRestaurantId = ref(restaurant.value.id || null);
    const typeFilterSelect = ref('');
    const paymentModeFilter = ref('');
    const tableNumberFilter = ref('');
    const tableIdFilterRef = ref('');
    const timeRangeFilter = ref('');
    const searchQuery = ref('');
    const sortBy = ref('latest');
    const statusFilter = ref('all');
    const advancedFiltersOpen = ref(false);

    const drawerOpen = ref(false);
    const { theme: drawerTheme } = useAppTheme(drawerOpen);
    const selectedOrder = ref(null);
    const quickOrderModalOpen = ref(false);
    const editOrderModalOpen = ref(false);
    const editingOrder = ref(null);
    const manualChargeModalOpen = ref(false);
    const manualChargeInfo = ref(null);
    const manualRefundModalOpen = ref(false);
    const manualRefundInfo = ref(null);
    const counterPaymentModalOpen = ref(false);
    const counterPaymentMode = ref('settle');
    const counterPaymentOrder = ref(null);
    const pendingAdvanceAction = ref(null);
    const notificationsEnabled = ref(true);
    const alertSetupDismissed = ref(localStorage.getItem('orders_alert_setup_dismissed') === '1');
    const alertSetupLoading = ref(false);

    const showAlertSetupBanner = computed(() => {
      if (alertSetupDismissed.value) return false;
      return needsNotificationPermission.value || !soundUnlocked.value;
    });

    const notifyNewOrder = async (order) => {
      if (notificationsEnabled.value) {
        if (canShowNotifications.value) {
          await showOrderNotification(order.id, {
            type: order.type,
            customerName: order.customer_name,
            tableNumber: order.table_number,
            items: order.items,
          });
        } else if (needsNotificationPermission.value) {
          await ensureNotificationPermission();
        }
      }

      if (soundEnabled.value) {
        await playNotificationSound(order?.alert_sound, order?.alert_sound_url);
      }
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

    const toggleKeepAwake = async () => {
      await toggleKeepAwakeLock();
      if (keepAwakeEnabled.value) {
        showToast('success', 'صفحه روشن می‌ماند و قفل نمی‌شود');
      } else {
        showToast('info', 'حالت روشن نگه‌داشتن صفحه غیرفعال شد');
      }
    };

    const isOrderCompleted = (order) => {
      if (!order) return false;
      if (order.is_journey_completed === true) return true;
      return order.status === 'completed' || order.status === 'cancelled';
    };

    const localOrders = ref([]);
    const seenOrderIds = ref(new Set());
    let pollInterval = null;

    const labels = computed(() => page.props.value?.labels || {});

    const routeHelper = useAppRoute(() => page.props.value);

    const menuItemsUrl = computed(() => {
      if (!restaurant.value?.id) return '';
      const url = routeHelper('venues.orderMenuItems', { restaurant: restaurant.value.id });
      return url === '#' ? '' : url;
    });

    const customerSuggestUrl = computed(() => {
      if (!restaurant.value?.id) return '';
      const url = routeHelper('venues.orderCustomerSuggest', { restaurant: restaurant.value.id });
      return url === '#' ? '' : url;
    });

    const openAccountLookupUrl = computed(() => {
      const url = routeHelper('open-accounts.lookup');
      return url === '#' ? '' : url;
    });

    const createOrderUrl = computed(() => {
      if (!restaurant.value?.id) return '';
      const url = routeHelper('venues.createOrder', { restaurant: restaurant.value.id });
      return url === '#' ? '' : url;
    });

    const getOrderTypeLabel = (type) => {
      const typeLabels = {
        'on-table': 'میز',
        'takeaway': 'بیرون بر',
        'delivery': 'تحویل',
      };
      return typeLabels[type] || type;
    };

    const formatTimeElapsed = (createdAt) => {
      if (!createdAt) return '';
      const now = new Date();
      const created = new Date(createdAt);
      const diff = Math.floor((now - created) / 1000);

      if (diff < 60) return 'همین الآن';
      if (diff < 3600) return `${Math.floor(diff / 60)} دقیقه`;
      if (diff < 86400) return `${Math.floor(diff / 3600)} ساعت`;
      return `${Math.floor(diff / 86400)} روز`;
    };

    const getWaitClass = (order) => {
      if (!order?.created_at) return '';
      const diffMin = Math.floor((Date.now() - new Date(order.created_at)) / 60000);
      if (order.is_delayed || diffMin >= 45) return 'wait-critical';
      if (diffMin >= 20) return 'wait-warning';
      return '';
    };

    const syncOrdersFromProps = (orders = []) => {
      const activeOrders = JSON.parse(JSON.stringify(orders || []))
        .filter((order) => !isOrderCompleted(order));
      localOrders.value = activeOrders;
      seenOrderIds.value = new Set(activeOrders.map((order) => order.id));
    };

    const filteredOrders = computed(() => {
      return localOrders.value.filter((order) => {
        if (typeFilterSelect.value && order.type !== typeFilterSelect.value) {
          return false;
        }

        if (paymentModeFilter.value && order.payment_mode !== paymentModeFilter.value) {
          return false;
        }

        if (tableNumberFilter.value) {
          const filter = String(tableNumberFilter.value).trim().toLowerCase();
          const tableIdFilter = tableIdFilterRef.value;
          const matchesId = tableIdFilter && Number(order.table_id) === Number(tableIdFilter);
          const matchesNumber = String(order.table_number ?? '').toLowerCase() === filter;
          const matchesLabel = String(order.table_label ?? '').toLowerCase() === filter;
          if (!matchesId && !matchesNumber && !matchesLabel) {
            return false;
          }
        }

        if (timeRangeFilter.value) {
          const now = new Date();
          const created = new Date(order.created_at);
          const diffHours = (now - created) / (1000 * 60 * 60);

          if (timeRangeFilter.value === 'today') {
            if (created.getDate() !== now.getDate()) return false;
          } else if (timeRangeFilter.value === 'last_hour') {
            if (diffHours > 1) return false;
          } else if (timeRangeFilter.value === 'last_24h') {
            if (diffHours > 24) return false;
          } else if (timeRangeFilter.value === 'this_week') {
            const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
            if (created < weekAgo) return false;
          }
        }

        if (searchQuery.value) {
          const q = searchQuery.value.toLowerCase();
          const matchesId = String(order.id).includes(q);
          const matchesCustomer = order.customer_name?.toLowerCase().includes(q) || false;
          const matchesPhone = order.phone_number?.includes(q) || false;
          if (!matchesId && !matchesCustomer && !matchesPhone) {
            return false;
          }
        }

        return true;
      });
    });

    const prioritizedOrders = computed(() => {
      const orders = [...filteredOrders.value];

      if (sortBy.value === 'oldest') {
        orders.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
      } else if (sortBy.value === 'urgent') {
        orders.sort((a, b) => {
          if (a.is_urgent !== b.is_urgent) return b.is_urgent ? 1 : -1;
          return new Date(a.created_at) - new Date(b.created_at);
        });
      } else if (sortBy.value === 'waiting_time') {
        orders.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
      } else {
        orders.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
      }

      return orders;
    });

    const displayOrders = computed(() => {
      if (statusFilter.value === 'urgent') {
        return prioritizedOrders.value.filter((o) => o.is_urgent);
      }
      if (statusFilter.value !== 'all') {
        return prioritizedOrders.value.filter((o) => o.status === statusFilter.value);
      }
      return prioritizedOrders.value;
    });

    const countByStatus = (status) => filteredOrders.value.filter((o) => o.status === status).length;

    const statusPills = computed(() => [
      { key: 'all', label: 'همه', icon: null, count: filteredOrders.value.length },
      { key: 'urgent', label: 'فوری', icon: 'fa-solid fa-fire', count: filteredOrders.value.filter((o) => o.is_urgent).length },
      { key: 'awaiting_payment', label: 'در انتظار پرداخت', icon: 'fa-solid fa-money-bill-wave', count: countByStatus('awaiting_payment') },
      { key: 'pending', label: 'انتظار', icon: 'fa-solid fa-hourglass-start', count: countByStatus('pending') },
      { key: 'confirmed', label: 'تایید', icon: 'fa-solid fa-check', count: countByStatus('confirmed') },
      { key: 'preparing', label: 'آماده‌سازی', icon: 'fa-solid fa-fire-burner', count: countByStatus('preparing') },
      { key: 'ready', label: 'آماده', icon: 'fa-solid fa-box-open', count: countByStatus('ready') },
    ]);

    const totalOrdersCount = computed(() => localOrders.value.length);

    const hasAdvancedFilters = computed(() => {
      return paymentModeFilter.value || tableNumberFilter.value || timeRangeFilter.value;
    });

    const hasActiveFilters = computed(() => {
      return typeFilterSelect.value || hasAdvancedFilters.value || searchQuery.value || statusFilter.value !== 'all';
    });

    const nextOrderAction = (order) => {
      if (isOrderCompleted(order)) return null;
      if (assistMode.value) {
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
      return {
        status: nextStep.step_key,
        label: nextStep.title || nextStep.step_key,
        notify_on_enter: nextStep.notify_on_enter,
      };
    };

    const getPaymentModeLabel = (order) => {
      if (!order) return '';
      const type = order.type;
      if (type === 'on-table' || type === 'takeaway') {
        const mode = order.payment_mode || 'gateway';
        return mode === 'gateway' ? 'آنلاین' : 'در محل';
      }
      return '';
    };

    const getOrderBaseAmount = (order) => {
      if (!order) return 0;
      return Number(order.payment?.order_amount ?? order.price ?? 0);
    };

    const getOrderAmountFormatted = (order) => {
      if (!order) return '';
      return order.payment?.order_amount_formatted || order.order_amount_formatted || order.price_formatted;
    };

    const getServiceFeeFormatted = (order) => {
      if (!order) return '';
      return order.payment?.service_fee_formatted || '';
    };

    const getServiceFeePercentLabel = (order) => formatFeePercentLabel(order?.payment?.service_fee_rate);

    const showPaymentBreakdown = (order) => {
      if (!order) return false;
      return order.payment_mode === 'on_table' || Boolean(order.payment?.service_fee_toman);
    };

    const needsBillSplitReview = (order, targetStatus = null) => {
      if (!order || order.payment_mode !== 'on_table' || order.status !== 'awaiting_payment') {
        return false;
      }
      if (targetStatus && targetStatus === 'awaiting_payment') {
        return false;
      }
      return true;
    };

    const counterPaymentConfirmLabel = computed(() => {
      const label = pendingAdvanceAction.value?.label;
      return label ? `پرداخت انجام شد — ${label}` : 'پرداخت انجام شد — مرحله بعد';
    });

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

    const paymentPatch = (order, payment) => ({
      ...(order?.payment || {}),
      ...(payment || {}),
    });

    const performOrderAdvance = async (order, action, tenders = null, openAccount = null) => {
      if (!order || !action) return;

      try {
        const url = buildOrderStatusUrl(order, action.status);
        if (assistMode.value) {
          const response = await axios.put(order.routes?.status || url, { status: action.status });
          if (response.data?.success) {
            const movedToHistory = applyOrderStatusUpdate(order.id, {
              status: response.data.status,
              status_label: response.data.status_label,
              is_journey_completed: response.data.is_journey_completed,
            });
            if (!movedToHistory) showToast('success', response.data.message || 'وضعیت به‌روز شد');
          }
          return;
        }
        const payload = {
          send_sms: Boolean(action.notify_on_enter && order.phone_number),
        };
        if (tenders) payload.tenders = tenders;
        if (openAccount) payload.open_account = openAccount;
        const response = await axios.post(url, payload);
        if (response.data?.success) {
          const movedToHistory = applyOrderStatusUpdate(order.id, {
            status: response.data.status,
            status_label: response.data.status_label,
            progress_percent: response.data.progress_percent,
            is_journey_completed: response.data.is_journey_completed,
            is_paid: response.data.is_paid,
            payment_gateway: response.data.payment_gateway,
            payment: paymentPatch(order, response.data.payment),
          });
          if (!movedToHistory) {
            showToast('success', response.data.message || 'وضعیت با موفقیت به‌روز شد');
          }
          if (soundEnabled.value) {
            playNotificationSound();
          }
        }
      } catch (error) {
        showToast('error', error.response?.data?.message || 'خطا در به‌روزرسانی وضعیت');
      }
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

      if (order && action) {
        await performOrderAdvance(order, action, tenders, openAccount);
      }
    };

    const handlePaymentSettle = ({ action }) => {
      const order = selectedOrder.value;
      if (!order || !action) return;

      if (needsBillSplitReview(order, action.status)) {
        openCounterPaymentModal(order, action);
        return;
      }

      performOrderAdvance(order, action);
    };

    const removeCompletedOrder = (orderId) => {
      localOrders.value = localOrders.value.filter((item) => item.id !== orderId);
      if (selectedOrder.value?.id === orderId) {
        closeDrawer();
      }
    };

    const applyOrderStatusUpdate = (orderId, changes) => {
      const existing = localOrders.value.find((item) => item.id === orderId);
      const merged = { ...(existing || {}), ...changes };
      if (isOrderCompleted(merged)) {
        removeCompletedOrder(orderId);
        showToast('success', 'سفارش تکمیل شد و به تاریخچه منتقل شد');
        return true;
      }
      updateLocalOrder(orderId, changes);
      return false;
    };

    const updateLocalOrder = (orderId, changes) => {
      const index = localOrders.value.findIndex((item) => item.id === orderId);
      if (index !== -1) {
        localOrders.value[index] = { ...localOrders.value[index], ...changes };
      }
      if (selectedOrder.value?.id === orderId) {
        selectedOrder.value = { ...selectedOrder.value, ...changes };
      }
    };

    const removeLocalOrder = (orderId) => {
      localOrders.value = localOrders.value.filter((item) => item.id !== orderId);
      if (selectedOrder.value?.id === orderId) {
        closeDrawer();
      }
    };

    const handleOrderUpdated = (response) => {
      const data = response?.order ? response : (response?.data || response);
      const orderId = selectedOrder.value?.id;
      if (!orderId) return;

      const changes = {};
      if (data.status) changes.status = data.status;
      if (data.status_label) changes.status_label = data.status_label;
      if (data.progress_percent !== undefined) changes.progress_percent = data.progress_percent;
      if (data.is_journey_completed !== undefined) changes.is_journey_completed = data.is_journey_completed;
      if (data.is_paid !== undefined) changes.is_paid = data.is_paid;
      if (data.payment_gateway !== undefined) changes.payment_gateway = data.payment_gateway;
      if (data.payment) {
        changes.payment = paymentPatch(selectedOrder.value, data.payment);
      }
      if (data.order) Object.assign(changes, data.order);

      if (Object.keys(changes).length) {
        const movedToHistory = applyOrderStatusUpdate(orderId, changes);
        if (!movedToHistory) {
          showToast('success', data.message || 'وضعیت با موفقیت به‌روز شد');
        }

        if (soundEnabled.value) {
          playNotificationSound();
        }
      }
    };

    const advanceOrder = async (order) => {
      const action = nextOrderAction(order);
      if (!action) return;

      if (needsBillSplitReview(order, action.status)) {
        openCounterPaymentModal(order, action);
        return;
      }

      await performOrderAdvance(order, action);
    };

    const canEditOrder = (order) => order && !isOrderCompleted(order);

    const openEditModal = (order) => {
      editingOrder.value = order;
      editOrderModalOpen.value = true;
    };

    const closeEditModal = () => {
      editOrderModalOpen.value = false;
      editingOrder.value = null;
    };

    const handleOrderEdited = (response) => {
      const updatedOrder = response?.order;
      if (!updatedOrder) return;

      updateLocalOrder(updatedOrder.id, updatedOrder);

      const adjustment = response?.payment_adjustment;
      if (adjustment?.action === 'manual_charge') {
        manualChargeInfo.value = {
          orderId: updatedOrder.id,
          customerName: updatedOrder.customer_name,
          phoneNumber: updatedOrder.phone_number,
          oldOrderAmount: adjustment.old_order_amount,
          newOrderAmount: adjustment.new_order_amount,
          chargePayableToman: adjustment.charge_payable_toman,
          smsSent: adjustment.sms_sent,
        };
        manualChargeModalOpen.value = true;
      }

      showToast('success', response.message || 'سفارش با موفقیت ویرایش شد');
    };

    const closeManualChargeModal = () => {
      manualChargeModalOpen.value = false;
      manualChargeInfo.value = null;
    };

    const normalizeManualRefundInfo = (payload = {}) => ({
      orderId: payload.order_id || payload.orderId || selectedOrder.value?.id || editingOrder.value?.id,
      customerName: payload.customer_name || payload.customerName || selectedOrder.value?.customer_name || editingOrder.value?.customer_name || '',
      phoneNumber: payload.phone_number || payload.phoneNumber || selectedOrder.value?.phone_number || editingOrder.value?.phone_number || '',
      refundToman: Number(payload.refund_toman || payload.refundToman || 0),
      title: payload.title || 'استرداد خودکار انجام نشد',
      message: payload.message || '',
    });

    const openManualRefundModal = (payload) => {
      manualRefundInfo.value = normalizeManualRefundInfo(payload);
      manualRefundModalOpen.value = true;
    };

    const closeManualRefundModal = () => {
      manualRefundModalOpen.value = false;
      manualRefundInfo.value = null;
    };

    const handleOrderCreated = async (response) => {
      const newOrder = response.order || response.data?.order;
      if (!newOrder) {
        showToast('error', response.message || 'سفارش ثبت شد ولی در لیست نیامد');
        return;
      }

      const exists = localOrders.value.some((order) => Number(order.id) === Number(newOrder.id));
      if (!exists) {
        localOrders.value.unshift(newOrder);
      }
      seenOrderIds.value.add(Number(newOrder.id));
      selectedOrder.value = newOrder;
      drawerOpen.value = true;
      showToast('success', response.message || 'سفارش جدید ثبت شد');
    };

    const deleteOrder = async (order) => {
      if (!order) return;

      let confirmMessage = 'آیا مطمئن هستید؟';
      if (order.payment?.is_online_paid) {
        const payable = order.payment.paid_payable
          || gatewayPayableToman(
            order.payment.paid_amount || order.price || 0,
            order.payment?.service_fee_rate
          );
        confirmMessage = `این سفارش آنلاین پرداخت شده است.\n\nمبلغ ${Number(payable).toLocaleString('fa-IR')} تومان  به حساب مشتری بازگردانده می‌شود.\n\nآیا از حذف مطمئن هستید؟`;
      }

      if (!confirm(confirmMessage)) return;
      try {
        const url = order.routes?.delete || routeHelper('venues.deleteOrder', { order: order.id });
        const response = await axios.post(url);
        if (response.data.success) {
          if (response.data.refund_manual_required) {
            openManualRefundModal(response.data.refund_manual_required);
          }
          showToast('success', response.data.message || 'سفارش لغو شد');
          removeLocalOrder(order.id);
        }
      } catch (error) {
        const manualRefund = error.response?.data?.refund_manual_required;
        if (manualRefund) {
          openManualRefundModal(manualRefund);
          return;
        }
        showToast('error', error.response?.data?.message || error.message || 'خطای شبکه');
      }
    };

    const callCustomer = async (order) => {
      if (!order) return;
      try {
        const url = order.routes?.call || routeHelper('venues.callCustomer', { order: order.id });
        const response = await axios.post(url);
        if (response.data.success) {
          showToast('success', response.data.message || 'تماس با مشتری ارسال شد');
          updateLocalOrder(order.id, { last_voice_call_at: response.data.last_call_at });
        }
      } catch (error) {
        showToast('error', error.response?.data?.message || 'خطای شبکه');
      }
    };

    const setDrawerBodyLock = (locked) => {
      document.body.style.overflow = locked ? 'hidden' : '';
    };

    const openOrder = (order) => {
      selectedOrder.value = order;
      drawerOpen.value = true;
      setDrawerBodyLock(true);
    };

    const closeDrawer = () => {
      drawerOpen.value = false;
      selectedOrder.value = null;
      setDrawerBodyLock(false);
    };

    const printInvoice = (order) => {
      const url = order?.invoice_url || order?.routes?.invoice;
      if (!url) {
        return;
      }
      window.open(url, '_blank', 'noopener,noreferrer');
    };

    const clearAllFilters = () => {
      typeFilterSelect.value = '';
      paymentModeFilter.value = '';
      tableNumberFilter.value = '';
      tableIdFilterRef.value = '';
      timeRangeFilter.value = '';
      searchQuery.value = '';
      sortBy.value = 'latest';
      statusFilter.value = 'all';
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

    const changeRestaurant = () => {
      if (!selectedRestaurantId.value || selectedRestaurantId.value === restaurant.value.id) return;
      const url = assistMode.value
        ? panelRoutes.value.orders
        : routeHelper('venues.orders', { restaurant: selectedRestaurantId.value });
      Inertia.visit(url, { preserveScroll: true });
    };

    const reloadPage = () => {
      Inertia.reload({ preserveState: true, preserveScroll: true });
    };

    const goToHistory = () => {
      if (assistMode.value) return;
      const url = routeHelper('venues.ordersHistory', { restaurant: restaurant.value.id });
      Inertia.visit(url);
    };

    const pollForNewOrders = async ({ notify = true } = {}) => {
      try {
        const ordersUrl = assistMode.value
          ? panelRoutes.value.orders
          : routeHelper('venues.orders', { restaurant: restaurant.value.id });
        const response = await axios.get(ordersUrl, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (response.data.orders) {
          const newOrders = response.data.orders.filter((order) => !isOrderCompleted(order));
          const existingOrderMap = new Map(localOrders.value.map(order => [order.id, order]));

          for (const newOrder of newOrders) {
            const isNewOrder = !seenOrderIds.value.has(newOrder.id);

            if (isNewOrder) {
              seenOrderIds.value.add(newOrder.id);
              if (notify) {
                await notifyNewOrder(newOrder);
              }
            }

            existingOrderMap.set(newOrder.id, newOrder);
          }

          localOrders.value = Array.from(existingOrderMap.values())
            .filter((order) => !isOrderCompleted(order));
        }

      } catch (error) {
        // polling is optional
      }
    };

    onMounted(async () => {
      initNotifications();
      initSound();
      loadSoundPreference();
      await initWakeLock();

      try {
        const params = new URLSearchParams(window.location.search || '');
        const tableParam = params.get('table');
        const tableIdParam = params.get('table_id');
        if (tableParam) {
          tableNumberFilter.value = tableParam;
          advancedFiltersOpen.value = true;
        }
        if (tableIdParam) {
          tableIdFilterRef.value = tableIdParam;
          advancedFiltersOpen.value = true;
        }
      } catch (error) {
        // ignore
      }

      const savedNotifications = localStorage.getItem('orders_notifications_enabled');
      if (savedNotifications !== null) {
        notificationsEnabled.value = savedNotifications === '1';
      }

      if (soundUnlocked.value && !needsNotificationPermission.value) {
        alertSetupDismissed.value = true;
      }

      await pollForNewOrders({ notify: false });
      pollInterval = setInterval(pollForNewOrders, 10000);
    });

    onUnmounted(() => {
      if (pollInterval) {
        clearInterval(pollInterval);
      }
      setDrawerBodyLock(false);
      cleanupSound();
      void cleanupWakeLock();
    });

    watch(selectedRestaurantId, (value) => {
      if (value && value !== restaurant.value.id) {
        changeRestaurant();
      }
    });

    watch(
      () => page.props.value?.orders,
      (orders) => syncOrdersFromProps(orders),
      { immediate: true }
    );

    // Voice assistant (lazy: nothing loads until the mic is used)
    const voiceContextUrl = computed(() => (
      !assistMode.value && restaurant.value?.id
        ? `${routeHelper('garcon.floor', { restaurant: restaurant.value.id })}/voice/context`
        : ''
    ));
    const voiceOrderId = computed(() => editingOrder.value?.id || selectedOrder.value?.id || null);
    const onVoiceExecuted = () => { pollForNewOrders({ notify: false }); };

    return {
      voiceContextUrl,
      voiceOrderId,
      onVoiceExecuted,
      restaurant,
      assistMode,
      assistCanUpdateStatus,
      postOptions,
      menuItems,
      deliveryCharge,
      menuItemsUrl,
      customerSuggestUrl,
      openAccountLookupUrl,
      createOrderUrl,
      allowSeatingControl,
      seatingTables,
      accessibleRestaurants,
      selectedRestaurantId,
      typeFilterSelect,
      paymentModeFilter,
      tableNumberFilter,
      tableIdFilterRef,
      timeRangeFilter,
      searchQuery,
      sortBy,
      statusFilter,
      advancedFiltersOpen,
      drawerOpen,
      drawerTheme,
      selectedOrder,
      quickOrderModalOpen,
      editOrderModalOpen,
      editingOrder,
      notificationsEnabled,
      soundEnabled,
      keepAwakeEnabled,
      showAlertSetupBanner,
      alertSetupLoading,
      enableOrderAlerts,
      toggleKeepAwake,
      labels,
      toasts,
      closeToast,
      displayOrders,
      statusPills,
      totalOrdersCount,
      hasAdvancedFilters,
      hasActiveFilters,
      orderJourneys,
      getOrderTypeLabel,
      formatTimeElapsed,
      getWaitClass,
      nextOrderAction,
      getPaymentModeLabel,
      openOrder,
      closeDrawer,
      printInvoice,
      handleOrderUpdated,
      advanceOrder,
      handleOrderCreated,
      canEditOrder,
      openEditModal,
      closeEditModal,
      handleOrderEdited,
      manualChargeModalOpen,
      manualChargeInfo,
      closeManualChargeModal,
      manualRefundModalOpen,
      manualRefundInfo,
      openManualRefundModal,
      closeManualRefundModal,
      counterPaymentModalOpen,
      counterPaymentOrder,
      counterPaymentMode,
      counterPaymentConfirmLabel,
      openTenderEdit,
      openCounterPaymentModal,
      closeCounterPaymentModal,
      handleCounterPaymentConfirmed,
      handlePaymentSettle,
      performOrderAdvance,
      getOrderBaseAmount,
      getOrderAmountFormatted,
      getServiceFeeFormatted,
      getServiceFeePercentLabel,
      showPaymentBreakdown,
      deleteOrder,
      callCustomer,
      toggleNotifications,
      toggleSoundNotification,
      clearAllFilters,
      reloadPage,
      goToHistory,
      changeRestaurant,
    };
  },
};
</script>

<style scoped>
.orders-page {
  --order-divider: var(--panel-border, #e2e8f0);
  --order-row-hover: var(--nav-hover, #f1f5f9);
  --order-danger: #dc2626;
  --order-warning: #d97706;
  --order-success: #16a34a;
  --status-pending-bg: rgba(249, 115, 22, 0.12);
  --status-pending-fg: #ea580c;
  --status-confirmed-bg: rgba(227, 38, 82, 0.12);
  --status-confirmed-fg: var(--brand-600, #e83d64);
  --status-preparing-bg: rgba(245, 158, 11, 0.12);
  --status-preparing-fg: #d97706;
  --status-ready-bg: rgba(22, 163, 74, 0.12);
  --status-ready-fg: #15803d;
  --status-completed-bg: rgba(100, 116, 139, 0.12);
  --status-completed-fg: var(--text-muted, #64748b);
  --type-on-table-bg: rgba(227, 38, 82, 0.1);
  --type-on-table-fg: var(--brand-600, #e83d64);
  --type-takeaway-bg: rgba(249, 115, 22, 0.1);
  --type-takeaway-fg: #ea580c;
  --type-delivery-bg: rgba(22, 163, 74, 0.1);
  --type-delivery-fg: #15803d;
  --urgent-bg: rgba(220, 38, 38, 0.1);
  --urgent-fg: #dc2626;
  --delayed-bg: rgba(217, 119, 6, 0.1);
  --delayed-fg: #d97706;
  display: grid;
  gap: 1rem;
  color: var(--text-main, #0f172a);
}

/* Header */
.orders-topbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1.25rem;
  padding: 0.25rem 0 0.75rem;
}

.topbar-identity {
  min-width: 0;
}

.topbar-eyebrow {
  display: block;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-muted, #64748b);
  margin-bottom: 0.2rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.topbar-title-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.topbar-title-row h1 {
  margin: 0;
  font-size: 1.65rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.topbar-stat {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.3rem 0.7rem;
  border-radius: 10px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-600, #e83d64);
  font-size: 0.8rem;
  font-weight: 600;
  white-space: nowrap;
}

.topbar-stat i {
  font-size: 0.72rem;
  opacity: 0.85;
}

.topbar-stat strong {
  font-weight: 800;
}

.topbar-stat .stat-sep {
  opacity: 0.45;
  font-weight: 400;
}

.topbar-actions {
  display: flex;
  align-items: left;
  gap: 0.75rem;
  flex-shrink: 0;
}

.topbar-toggles {
  display: inline-flex;
  gap: 0.25rem;
  align-items: center;
  padding: 3px;
  border-radius: 10px;
  background: var(--btn-soft-bg, #f1f5f9);
  border: 1px solid var(--panel-border, #e2e8f0);
}

.toggle-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: none;
  background: transparent;
  color: var(--text-muted, #64748b);
  border-radius: 10px;
  cursor: pointer;
  transition: color 0.15s, background 0.15s, box-shadow 0.15s;
}

.toggle-btn:hover {
  color: var(--text-main, #0f172a);
}

.toggle-btn.on {
  background: var(--panel-bg, #ffffff);
  color: var(--brand-600, #e83d64);
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
}

.topbar-cta {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.topbar-cta :deep(.ui-button) {
  width: auto;
  white-space: nowrap;
}

.topbar-cta :deep(.new-order-btn) {
  font-weight: 700;
}

.alert-setup-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-radius: 10px;
  border: 1px solid rgba(217, 119, 6, 0.35);
  background: linear-gradient(135deg, rgba(251, 191, 36, 0.14), rgba(249, 115, 22, 0.08));
}

.alert-setup-content {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  color: var(--text-main, #0f172a);
}

.alert-setup-content i {
  color: var(--order-warning, #d97706);
  font-size: 1.2rem;
  margin-top: 0.15rem;
}

.alert-setup-content p {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.85rem;
  line-height: 1.5;
}

.alert-setup-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.65rem 1rem;
  border: none;
  border-radius: 10px;
  background: var(--order-warning, #d97706);
  color: #fff;
  font-weight: 700;
  font-size: 0.85rem;
  cursor: pointer;
  white-space: nowrap;
}

.alert-setup-btn:disabled {
  opacity: 0.7;
  cursor: wait;
}

/* Toolbar */
.orders-toolbar {
  background: var(--panel-bg, #ffffff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 1rem 1.25rem;
  display: grid;
  gap: 0.85rem;
}

.toolbar-main {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
  align-items: center;
}

.search-wrap {
  position: relative;
  flex: 1;
  min-width: 200px;
}

.search-wrap i {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted, #64748b);
  font-size: 0.85rem;
  pointer-events: none;
}

.search-input {
  padding-right: 2.25rem !important;
}

.toolbar-selects {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  align-items: center;
}

.toolbar-select {
  min-width: 130px;
}

.filter-toggle {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.55rem 0.85rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
  border-radius: 10px;
  cursor: pointer;
  font-size: 0.85rem;
  font-weight: 600;
  transition: all 0.15s;
  position: relative;
}

.filter-toggle:hover,
.filter-toggle.active {
  border-color: var(--brand-500, #e32652);
  color: var(--brand-600, #e83d64);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
}

.filter-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--brand-500, #e32652);
  position: absolute;
  top: 6px;
  left: 6px;
}

.status-pills {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: transparent;
  color: var(--text-muted, #64748b);
  border-radius: 10px;
  cursor: pointer;
  font-size: 0.8rem;
  font-weight: 600;
  transition: all 0.15s;
  white-space: nowrap;
}

.status-pill:hover {
  color: var(--text-main, #0f172a);
  border-color: var(--brand-500, #e32652);
}

.status-pill.active {
  background: var(--brand-500, #e32652);
  border-color: var(--brand-500, #e32652);
  color: #fff;
}

.status-pill.urgent.active {
  background: var(--order-danger, #dc2626);
  border-color: var(--order-danger, #dc2626);
}

.advanced-filters {
  padding-top: 0.85rem;
  border-top: 1px solid var(--order-divider);
  display: grid;
  gap: 0.75rem;
}

.advanced-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.75rem;
}

.filter-field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.filter-field label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-muted, #64748b);
}

.clear-filters {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  border: none;
  background: transparent;
  color: var(--order-danger, #dc2626);
  cursor: pointer;
  font-size: 0.85rem;
  font-weight: 600;
  width: fit-content;
}

.clear-filters:hover {
  text-decoration: underline;
}

/* Orders List */
.orders-list-section {
  background: var(--panel-bg, #ffffff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  overflow: hidden;
}

.orders-list {
  display: flex;
  flex-direction: column;
}

.order-row {
  display: grid;
  grid-template-columns: 1fr auto;
  grid-template-rows: auto auto;
  gap: 0.25rem 1.5rem;
  padding: 0.85rem 1.25rem;
  border-bottom: 1px solid var(--order-divider);
  cursor: pointer;
  transition: background 0.12s;
  align-items: center;
}

.order-row:last-child {
  border-bottom: none;
}

.order-row:hover {
  background: var(--order-row-hover);
}

.order-row.is-urgent {
  border-right: 3px solid var(--urgent-fg);
}

.order-row.is-delayed:not(.is-urgent) {
  border-right: 3px solid var(--delayed-fg);
}

.order-row.is-delivery {
  border-right: 3px solid #3b82f6;
  background: rgba(59, 130, 246, 0.06);
}

.order-row.is-delivery:hover {
  background: rgba(59, 130, 246, 0.1);
}

.row-primary {
  grid-column: 1;
  grid-row: 1;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.row-items {
  display: grid;
  gap: 0.25rem;
  margin-top: 0.45rem;
}

.row-item-line {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0.35rem 0.55rem;
  font-size: 0.8rem;
  color: var(--text-main, #0f172a);
}

.row-item-name {
  font-weight: 600;
}

.row-item-meta {
  color: var(--text-muted, #64748b);
}

.row-secondary {
  grid-column: 1;
  grid-row: 2;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.85rem;
  color: var(--text-muted, #64748b);
  flex-wrap: wrap;
}

.row-end {
  grid-column: 2;
  grid-row: 1 / 3;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.order-id {
  font-weight: 700;
  font-size: 0.95rem;
  color: var(--text-main, #0f172a);
}

.status-tag,
.type-tag,
.meta-tag,
.flag-tag {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.15rem 0.5rem;
  border-radius: 10px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.status-tag[data-status="pending"] { background: var(--status-pending-bg); color: var(--status-pending-fg); }
.status-tag[data-status="awaiting_payment"] { background: rgba(22, 163, 74, 0.12); color: #15803d; }
.status-tag[data-status="confirmed"] { background: var(--status-confirmed-bg); color: var(--status-confirmed-fg); }
.status-tag[data-status="preparing"] { background: var(--status-preparing-bg); color: var(--status-preparing-fg); }
.status-tag[data-status="ready"] { background: var(--status-ready-bg); color: var(--status-ready-fg); }
.status-tag[data-status="completed"] { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.status-tag[data-status="cancelled"] { background: rgba(239, 68, 68, 0.12); color: #b91c1c; }

.type-tag[data-type="on-table"] { background: var(--type-on-table-bg); color: var(--type-on-table-fg); }
.type-tag[data-type="takeaway"] { background: var(--type-takeaway-bg); color: var(--type-takeaway-fg); }
.type-tag[data-type="delivery"] { background: var(--type-delivery-bg); color: var(--type-delivery-fg); }

.meta-tag {
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-muted, #64748b);
  border: 1px solid var(--order-divider);
}

.flag-tag.urgent { background: var(--urgent-bg); color: var(--urgent-fg); }
.flag-tag.delayed { background: var(--delayed-bg); color: var(--delayed-fg); }

.customer-name {
  font-weight: 600;
  color: var(--text-main, #0f172a);
}

.sep {
  opacity: 0.4;
}

.time-info.wait-warning { color: var(--order-warning, #d97706); font-weight: 600; }
.time-info.wait-critical { color: var(--order-danger, #dc2626); font-weight: 700; }

.price {
  font-weight: 700;
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
  white-space: nowrap;
}

.row-actions {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.action-primary {
  padding: 0.45rem 0.85rem;
  border: none;
  border-radius: 10px;
  background: var(--brand-500, #e32652);
  color: #fff;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
  transition: background 0.15s;
}

.action-primary:hover {
  background: var(--brand-600, #e83d64);
}

.action-primary.full {
  width: 100%;
  padding: 0.65rem 1rem;
  font-size: 0.875rem;
}

.action-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: transparent;
  color: var(--text-muted, #64748b);
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.15s;
}

.action-icon:hover {
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
}

.action-icon.danger:hover {
  background: var(--urgent-bg);
  color: var(--order-danger, #dc2626);
  border-color: var(--order-danger, #dc2626);
}

.total-breakdown {
  display: grid;
  gap: 0.35rem;
  margin-bottom: 0.5rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px dashed var(--order-divider);
}

.total-breakdown .total-row {
  font-size: 0.85rem;
  font-weight: 500;
  color: var(--text-muted, #64748b);
}

.total-breakdown .fee-row span:last-child {
  color: #d97706;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  padding: 3rem 1.5rem;
  color: var(--text-muted, #64748b);
  text-align: center;
}

.empty-state i {
  font-size: 2rem;
  opacity: 0.4;
}

/* Drawer */
.order-drawer-backdrop {
  overscroll-behavior: contain;
}

.order-drawer {
  width: min(420px, 100%);
  height: 100%;
  max-height: 100dvh;
  background: var(--panel-bg, #ffffff);
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-inline-end: 1px solid var(--panel-border, #e2e8f0);
  box-shadow: var(--shadow-strong, -4px 0 20px rgba(0, 0, 0, 0.1));
}

.drawer-header {
  position: relative;
  flex-shrink: 0;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--order-divider);
  background: color-mix(in srgb, var(--panel-bg, #ffffff) 92%, var(--btn-soft-bg, #f8fafc));
}

.drawer-header h3 {
  margin: 0 0 0.5rem;
  font-size: 1.15rem;
}

.drawer-meta {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.drawer-close {
  position: absolute;
  top: 1rem;
  left: 1rem;
  border: none;
  background: transparent;
  font-size: 1.6rem;
  line-height: 1;
  cursor: pointer;
  color: var(--text-muted, #64748b);
}

.drawer-close:hover {
  color: var(--order-danger, #dc2626);
}

.drawer-content {
  flex: 1;
  min-height: 0;
  overflow-x: hidden;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  scroll-behavior: smooth;
  scrollbar-gutter: stable;
  scrollbar-width: thin;
  scrollbar-color: color-mix(in srgb, var(--text-muted, #64748b) 38%, transparent) transparent;
  padding: 1.25rem 1.5rem;
  display: grid;
  gap: 1.25rem;
  align-content: start;
}

.drawer-content::-webkit-scrollbar {
  width: 6px;
}

.drawer-content::-webkit-scrollbar-track {
  background: transparent;
}

.drawer-content::-webkit-scrollbar-thumb {
  background: color-mix(in srgb, var(--text-muted, #64748b) 35%, transparent);
  border-radius: 10px;
}

.drawer-content::-webkit-scrollbar-thumb:hover {
  background: color-mix(in srgb, var(--text-muted, #64748b) 55%, transparent);
}

.drawer-section {
  padding: 0.85rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--btn-soft-bg, #f8fafc) 55%, transparent);
  border: 1px solid var(--order-divider);
}

.drawer-section.total-section {
  background: color-mix(in srgb, var(--brand-500, #e32652) 6%, var(--panel-bg, #ffffff));
  border-color: color-mix(in srgb, var(--brand-500, #e32652) 18%, var(--order-divider));
}

.drawer-section h4 {
  margin: 0 0 0.65rem;
  font-size: 0.9rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  color: var(--text-main, #0f172a);
}

.drawer-details {
  display: grid;
  gap: 0.5rem;
}

.detail-row {
  display: grid;
  grid-template-columns: 70px 1fr;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.detail-label {
  color: var(--text-muted, #64748b);
  font-weight: 600;
}

.detail-value {
  color: var(--text-main, #0f172a);
  word-break: break-word;
}

.items-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.5rem;
}

.item-row {
  padding: 0.65rem 0;
  border-bottom: 1px solid var(--order-divider);
  font-size: 0.875rem;
}

.item-row:last-child {
  border-bottom: none;
}

.item-main {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  align-items: flex-start;
}

.item-price {
  font-weight: 700;
  color: var(--brand-600, #e83d64);
  white-space: nowrap;
  font-size: 0.82rem;
}

.item-qty {
  color: var(--text-muted, #64748b);
  font-weight: 600;
}

.item-variant,
.item-extra {
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
  margin-top: 0.2rem;
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: 600;
}

.total-amount {
  font-size: 1.1rem;
  color: var(--brand-600, #e83d64);
}

.tender-row {
  margin-top: 0.45rem;
  font-size: 0.85rem;
  font-weight: 500;
  color: var(--text-muted, #64748b);
}

.drawer-actions {
  flex-shrink: 0;
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--order-divider);
  background: color-mix(in srgb, var(--panel-bg, #ffffff) 92%, var(--btn-soft-bg, #f8fafc));
  display: grid;
  gap: 0.5rem;
}

.action-secondary {
  padding: 0.65rem 1rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  width: 100%;
}

.action-secondary:hover {
  background: var(--nav-hover, #f1f5f9);
}

.action-invoice {
  padding: 0.65rem 1rem;
  border: 1px solid rgba(29, 78, 216, 0.25);
  background: rgba(29, 78, 216, 0.08);
  color: var(--brand-600, #e83d64);
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  width: 100%;
}

.action-invoice:hover {
  background: rgba(29, 78, 216, 0.14);
}

.action-danger {
  padding: 0.65rem 1rem;
  border: none;
  background: var(--urgent-bg);
  color: var(--order-danger, #dc2626);
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  width: 100%;
}

.action-danger:hover {
  background: rgba(220, 38, 38, 0.18);
}

/* Transitions */
.slide-fade-enter-active,
.slide-fade-leave-active {
  transition: all 0.2s ease;
}

.slide-fade-enter-from,
.slide-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

.drawer-fade-enter-active,
.drawer-fade-leave-active {
  transition: opacity 0.25s ease;
}

.drawer-fade-enter-active .order-drawer,
.drawer-fade-leave-active .order-drawer {
  transition: transform 0.32s cubic-bezier(0.32, 0.72, 0, 1);
}

.drawer-fade-enter-from,
.drawer-fade-leave-to {
  opacity: 0;
}

.drawer-fade-enter-from .order-drawer,
.drawer-fade-leave-to .order-drawer {
  transform: translateX(-100%);
}

/* Dark mode */
.app-shell[data-theme='dark'] .orders-page {
  --order-divider: var(--panel-border, #2c2f37);
  --order-row-hover: var(--nav-hover, #1b1d24);
  --order-danger: #f87171;
  --order-warning: #fbbf24;
  --order-success: #4ade80;
  --status-pending-bg: rgba(249, 115, 22, 0.18);
  --status-pending-fg: #fb923c;
  --status-confirmed-bg: rgba(227, 38, 82, 0.15);
  --status-confirmed-fg: #f2a3b5;
  --status-preparing-bg: rgba(251, 191, 36, 0.15);
  --status-preparing-fg: #fbbf24;
  --status-ready-bg: rgba(74, 222, 128, 0.15);
  --status-ready-fg: #4ade80;
  --status-completed-bg: rgba(148, 163, 184, 0.12);
  --status-completed-fg: #94a3b8;
  --type-on-table-bg: rgba(227, 38, 82, 0.12);
  --type-on-table-fg: #f2a3b5;
  --type-takeaway-bg: rgba(251, 146, 60, 0.12);
  --type-takeaway-fg: #fb923c;
  --type-delivery-bg: rgba(74, 222, 128, 0.12);
  --type-delivery-fg: #4ade80;
  --urgent-bg: rgba(248, 113, 113, 0.12);
  --urgent-fg: #f87171;
  --delayed-bg: rgba(251, 191, 36, 0.12);
  --delayed-fg: #fbbf24;
}

.app-shell[data-theme='dark'] .order-drawer {
  box-shadow: 8px 0 36px rgba(0, 0, 0, 0.45);
}

.app-shell[data-theme='dark'] .drawer-header,
.app-shell[data-theme='dark'] .drawer-actions {
  background: color-mix(in srgb, var(--panel-bg) 90%, #000);
}

.app-shell[data-theme='dark'] .drawer-section {
  background: var(--btn-soft-bg);
  border-color: var(--panel-border);
}

.app-shell[data-theme='dark'] .drawer-section.total-section {
  background: color-mix(in srgb, var(--brand-500) 10%, var(--panel-bg));
  border-color: color-mix(in srgb, var(--brand-500) 22%, var(--panel-border));
}

.app-shell[data-theme='dark'] .drawer-content {
  scrollbar-color: color-mix(in srgb, var(--text-muted) 48%, transparent) transparent;
}

.app-shell[data-theme='dark'] .drawer-content::-webkit-scrollbar-thumb {
  background: color-mix(in srgb, var(--text-muted) 42%, transparent);
}

.app-shell[data-theme='dark'] .drawer-content::-webkit-scrollbar-thumb:hover {
  background: color-mix(in srgb, var(--text-muted) 62%, transparent);
}

.app-shell[data-theme='dark'] .action-invoice {
  background: var(--brand-soft);
  border-color: color-mix(in srgb, var(--brand-500) 35%, transparent);
  color: var(--brand-500);
}

.app-shell[data-theme='dark'] .action-invoice:hover {
  background: color-mix(in srgb, var(--brand-500) 24%, transparent);
}

.app-shell[data-theme='dark'] .action-secondary {
  background: var(--btn-soft-bg);
  border-color: var(--btn-border);
  color: var(--text-main);
}

.app-shell[data-theme='dark'] .action-secondary:hover {
  background: var(--nav-hover);
}

.app-shell[data-theme='dark'] .action-danger:hover {
  background: rgba(248, 113, 113, 0.18);
}

.app-shell[data-theme='dark'] .total-breakdown .fee-row span:last-child {
  color: var(--order-warning);
}

.app-shell[data-theme='dark'] .item-price,
.app-shell[data-theme='dark'] .total-amount {
  color: var(--brand-500);
}

/* Responsive */
@media (max-width: 768px) {
  .alert-setup-banner {
    flex-direction: column;
    align-items: stretch;
  }

  .alert-setup-btn {
    justify-content: center;
  }

  .orders-topbar {
    flex-direction: column;
    align-items: stretch;
    padding: 0;
    gap: 1rem;
  }

  .topbar-title-row h1 {
    font-size: 1.4rem;
  }

  .topbar-actions {
    width: 100%;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.65rem;
  }

  .topbar-cta {
    flex: 1;
    justify-content: flex-end;
    min-width: 0;
  }

  .topbar-cta :deep(.history-btn span) {
    display: none;
  }

  .toolbar-main {
    flex-direction: column;
    align-items: stretch;
  }

  .toolbar-selects {
    flex-direction: column;
  }

  .toolbar-select {
    width: 100%;
  }

  .order-row {
    grid-template-columns: 1fr;
    grid-template-rows: auto auto auto;
    gap: 0.5rem;
  }

  .row-end {
    grid-column: 1;
    grid-row: 3;
    justify-content: space-between;
    width: 100%;
  }

  .order-drawer {
    width: 100%;
  }
}
</style>
