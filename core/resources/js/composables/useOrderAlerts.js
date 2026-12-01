import { ref } from 'vue';
import axios from 'axios';
import { useAppRoute } from './useAppRoute';
import { useBrowserNotification } from './useBrowserNotification';
import { useNotificationSound } from './useNotificationSound';

const activeOrders = ref([]);
const seenOrderIds = new Set();
const listeners = new Set();
let pollInterval = null;
let activeConsumers = 0;
let alertHelpers = null;

const orderTitle = (order) => {
  const restaurant = order.restaurant_title || order.restaurant?.title || '';
  return restaurant ? `سفارش جدید · ${restaurant}` : 'سفارش جدید';
};

const orderBody = (order) => {
  const parts = [
    order.customer_name ? `مشتری: ${order.customer_name}` : null,
    order.table_number ? `میز ${order.table_number}` : null,
    order.id ? `سفارش #${order.id}` : null,
  ].filter(Boolean);

  return parts.join(' · ') || 'یک سفارش جدید ثبت شد';
};

const notifyOrder = async (order) => {
  listeners.forEach((listener) => {
    try {
      listener(order);
    } catch (error) {
      // keep polling even if one UI listener fails
    }
  });

  if (!alertHelpers) {
    return;
  }

  const { canShowNotifications, showOrderNotification, soundEnabled, playNotificationSound } = alertHelpers;

  if (canShowNotifications?.value) {
    await showOrderNotification(order.id, {
      type: order.type,
      customerName: order.customer_name,
      tableNumber: order.table_number,
      items: order.items || [],
    });
  }

  if (soundEnabled?.value) {
    await playNotificationSound(order.alert_sound, order.alert_sound_url);
  }
};

const syncOrders = async (orders = [], { notify = true } = {}) => {
  const nextOrders = Array.isArray(orders) ? orders : [];

  for (const order of nextOrders) {
    if (!order?.id || seenOrderIds.has(order.id)) {
      continue;
    }

    seenOrderIds.add(order.id);
    if (notify) {
      await notifyOrder(order);
    }
  }

  activeOrders.value = nextOrders;
};

const pollOrderAlerts = async (routeHelper, options = {}) => {
  try {
    const url = routeHelper('venues.pendingOrderAlerts');
    if (!url || url === '#') {
      return;
    }

    const response = await axios.get(url, {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.data?.success) {
      await syncOrders(response.data.orders, options);
    }
  } catch (error) {
    // polling is optional; native push can still deliver alerts
  }
};

export function useOrderAlerts(getSharedProps) {
  const routeHelper = useAppRoute(getSharedProps);

  if (!alertHelpers) {
    const {
      showOrderNotification,
      init: initNotifications,
      canShowNotifications,
    } = useBrowserNotification();
    const {
      playNotificationSound,
      isEnabled: soundEnabled,
      init: initSound,
      loadPreference,
    } = useNotificationSound();

    alertHelpers = {
      showOrderNotification,
      initNotifications,
      canShowNotifications,
      playNotificationSound,
      soundEnabled,
      initSound,
      loadPreference,
    };
  }

  const startPolling = (options = {}) => {
    activeConsumers += 1;

    if (typeof options.onNewOrder === 'function') {
      listeners.add(options.onNewOrder);
    }

    if (pollInterval) {
      return;
    }

    alertHelpers.initNotifications();
    alertHelpers.initSound();
    alertHelpers.loadPreference();
    void pollOrderAlerts(routeHelper, { notify: false });
    pollInterval = setInterval(() => {
      void pollOrderAlerts(routeHelper);
    }, 10000);
  };

  const stopPolling = (options = {}) => {
    if (typeof options.onNewOrder === 'function') {
      listeners.delete(options.onNewOrder);
    }

    activeConsumers = Math.max(0, activeConsumers - 1);
    if (activeConsumers === 0 && pollInterval) {
      clearInterval(pollInterval);
      pollInterval = null;
    }
  };

  return {
    activeOrders,
    startPolling,
    stopPolling,
    pollOrderAlerts: () => pollOrderAlerts(routeHelper),
    orderTitle,
    orderBody,
  };
}
