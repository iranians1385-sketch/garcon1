/**
 * useBrowserNotification - Browser notifications for new orders
 */

import { ref, computed } from 'vue';
import { resolveAssetUrl } from './useAssetUrl';

export function useBrowserNotification() {
  const permissionStatus = ref('default');
  const isSupported = ref(typeof Notification !== 'undefined');

  const defaultIcon = () => {
    const favicon = document.querySelector('link[rel="icon"], link[rel="shortcut icon"]')?.href;
    return favicon || '';
  };

  const checkPermission = () => {
    if (!isSupported.value) return;
    permissionStatus.value = Notification.permission || 'default';
  };

  const requestPermission = async () => {
    if (!isSupported.value) {
      console.warn('Browser notifications not supported');
      return false;
    }

    try {
      const permission = await Notification.requestPermission();
      permissionStatus.value = permission;
      return permission === 'granted';
    } catch (error) {
      console.warn('Error requesting notification permission:', error);
      return false;
    }
  };

  const ensurePermission = async () => {
    checkPermission();
    if (permissionStatus.value === 'granted') return true;
    if (permissionStatus.value === 'denied') return false;
    return requestPermission();
  };

  const showNotification = async (options = {}) => {
    if (!isSupported.value) return null;

    if (permissionStatus.value === 'default') {
      const granted = await requestPermission();
      if (!granted) return null;
    }

    if (permissionStatus.value !== 'granted') return null;

    const {
      title = 'Notification',
      body = '',
      icon = defaultIcon(),
      tag = 'restaurant-order',
      badge = defaultIcon(),
      requireInteraction = false,
      silent = false,
      actions = [],
      data = {},
    } = options;

    try {
      const notification = new Notification(title, {
        body,
        icon,
        badge,
        tag,
        requireInteraction,
        silent,
        actions,
        data,
      });

      notification.onclick = () => {
        window.focus();
        notification.close();
        if (options.onClick) {
          options.onClick();
        }
      };

      return notification;
    } catch (error) {
      console.warn('Error showing notification:', error);
      return null;
    }
  };

  const showOrderNotification = async (orderId, options = {}) => {
    const {
      type = 'on-table',
      tableNumber = '',
      customerName = '',
      items = [],
    } = options;

    let title = 'سفارش جدید';
    let body = `سفارش #${orderId}`;

    if (type === 'on-table' && tableNumber) {
      body += ` - میز ${tableNumber}`;
    }

    if (customerName) {
      body += ` - ${customerName}`;
    }

    if (items.length > 0) {
      body += ` (${items.length} محصول)`;
    }

    return showNotification({
      title,
      body,
      tag: `order-${orderId}`,
      requireInteraction: true,
      silent: false,
      icon: defaultIcon(),
      ...options,
    });
  };

  const showStatusUpdateNotification = async (orderId, status, options = {}) => {
    const statusLabels = {
      confirmed: 'تایید شد',
      preparing: 'در حال تهیه',
      ready: 'آماده است',
      completed: 'تکمیل شد',
      pending: 'در انتظار',
    };

    const title = statusLabels[status] || 'تغییر وضعیت سفارش';
    const body = `سفارش #${orderId} - ${title}`;

    return showNotification({
      title,
      body,
      tag: `order-${orderId}`,
      ...options,
    });
  };

  const init = () => {
    checkPermission();
  };

  const canShowNotifications = computed(() => {
    return isSupported.value && permissionStatus.value === 'granted';
  });

  const needsPermission = computed(() => {
    return isSupported.value && permissionStatus.value !== 'granted';
  });

  return {
    isSupported,
    permissionStatus,
    canShowNotifications,
    needsPermission,
    checkPermission,
    requestPermission,
    ensurePermission,
    showNotification,
    showOrderNotification,
    showStatusUpdateNotification,
    init,
  };
}
