import { ref, onMounted, onBeforeUnmount } from 'vue';
import axios from 'axios';

export function useSeatingBoard(getBoardDataUrl, initialZones = [], initialSummary = {}, initialTables = []) {
  const zones = ref(Array.isArray(initialZones) ? [...initialZones] : []);
  const tables = ref(Array.isArray(initialTables) ? [...initialTables] : []);
  const summary = ref({ ...(initialSummary || {}) });
  const loading = ref(false);
  let pollInterval = null;

  const resolveUrl = () => {
    if (typeof getBoardDataUrl === 'function') {
      return getBoardDataUrl();
    }
    return getBoardDataUrl;
  };

  const applyBoard = (payload) => {
    if (Array.isArray(payload?.zones)) {
      zones.value = payload.zones;
    }
    if (Array.isArray(payload?.tables)) {
      tables.value = payload.tables;
    } else if (Array.isArray(payload?.zones)) {
      tables.value = payload.zones.flatMap((zone) => zone.tables || []);
    }
    if (payload?.summary) {
      summary.value = payload.summary;
    }
  };

  const refresh = async () => {
    const boardDataUrl = resolveUrl();
    if (!boardDataUrl) return;
    try {
      loading.value = true;
      const response = await axios.get(boardDataUrl, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
      });
      if (response.data?.success) {
        applyBoard(response.data);
      }
    } catch (error) {
      // polling is optional
    } finally {
      loading.value = false;
    }
  };

  const startPolling = (ms = 10000) => {
    if (pollInterval) return;
    void refresh();
    pollInterval = setInterval(() => {
      void refresh();
    }, ms);
  };

  const stopPolling = () => {
    if (pollInterval) {
      clearInterval(pollInterval);
      pollInterval = null;
    }
  };

  onMounted(() => {
    if (resolveUrl()) {
      startPolling();
    }
  });

  onBeforeUnmount(() => {
    stopPolling();
  });

  return {
    zones,
    tables,
    summary,
    loading,
    refresh,
    applyBoard,
    startPolling,
    stopPolling,
  };
}
