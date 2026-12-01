import { ref } from 'vue';
import axios from 'axios';
import { useAppRoute } from './useAppRoute';
import { useNotificationSound } from './useNotificationSound';

const waiterCalls = ref([]);
const allowCallWaiter = ref(false);
const resolvingWaiterCallId = ref(null);
const seenWaiterCallIds = new Set();
let pollInterval = null;
let activeConsumers = 0;
let soundHelpers = null;

const syncWaiterCalls = async (calls = [], { notify = true } = {}) => {
  const nextCalls = Array.isArray(calls) ? calls : [];

  if (soundHelpers && notify) {
    const { soundEnabled, playWaiterCallSound } = soundHelpers;

    for (const call of nextCalls) {
      if (!seenWaiterCallIds.has(call.id)) {
        seenWaiterCallIds.add(call.id);
        if (soundEnabled?.value) {
          await playWaiterCallSound(call.alert_sound, call.alert_sound_url);
        }
      }
    }
  } else {
    nextCalls.forEach((call) => {
      if (call?.id) {
        seenWaiterCallIds.add(call.id);
      }
    });
  }

  waiterCalls.value = nextCalls;
};

const pollWaiterCalls = async (routeHelper) => {
  try {
    const url = routeHelper('venues.pendingWaiterCalls');
    if (!url || url === '#') {
      return;
    }

    const response = await axios.get(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });

    if (!response.data?.success) {
      return;
    }

    allowCallWaiter.value = Boolean(response.data.allow_call_waiter);
    if (allowCallWaiter.value && Array.isArray(response.data.waiter_calls)) {
      await syncWaiterCalls(response.data.waiter_calls);
    } else {
      waiterCalls.value = [];
    }
  } catch (error) {
    // polling is optional
  }
};

export function useWaiterCalls(getSharedProps) {
  const routeHelper = useAppRoute(getSharedProps);

  if (!soundHelpers) {
    const { playWaiterCallSound, isEnabled: soundEnabled, init: initSound, loadPreference } = useNotificationSound();
    soundHelpers = { playWaiterCallSound, soundEnabled, initSound, loadPreference };
  }

  const resolveWaiterCall = async (call) => {
    if (!call?.id || resolvingWaiterCallId.value) {
      return { success: false };
    }

    resolvingWaiterCallId.value = call.id;
    try {
      const url = call.routes?.resolve || routeHelper('venues.resolveWaiterCall', { waiterCall: call.id });
      const response = await axios.post(url);
      if (response.data?.success) {
        waiterCalls.value = waiterCalls.value.filter((item) => item.id !== call.id);
      }
      return response.data || { success: false };
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'خطا در ثبت پیگیری',
      };
    } finally {
      resolvingWaiterCallId.value = null;
    }
  };

  const startPolling = () => {
    activeConsumers += 1;
    if (pollInterval) {
      return;
    }

    soundHelpers.initSound();
    soundHelpers.loadPreference();
    void pollWaiterCalls(routeHelper);
    pollInterval = setInterval(() => {
      void pollWaiterCalls(routeHelper);
    }, 10000);
  };

  const stopPolling = () => {
    activeConsumers = Math.max(0, activeConsumers - 1);
    if (activeConsumers === 0 && pollInterval) {
      clearInterval(pollInterval);
      pollInterval = null;
    }
  };

  const seedFromPage = (calls = [], enabled = false) => {
    if (!Array.isArray(calls) || !calls.length) {
      return;
    }

    allowCallWaiter.value = Boolean(enabled);
    calls.forEach((call) => seenWaiterCallIds.add(call.id));
    if (!waiterCalls.value.length) {
      waiterCalls.value = calls;
    }
  };

  return {
    waiterCalls,
    allowCallWaiter,
    resolvingWaiterCallId,
    resolveWaiterCall,
    syncWaiterCalls,
    startPolling,
    stopPolling,
    seedFromPage,
    pollWaiterCalls: () => pollWaiterCalls(routeHelper),
  };
}
