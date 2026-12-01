import { computed, ref } from 'vue';
import { readMenuBoot } from './useMenuBootstrap';

export function useMenuSeatingTables() {
  const boot = readMenuBoot();
  const tables = ref([]);
  const loaded = ref(!boot.allowSeatingControl);

  const usePicker = computed(() => Boolean(boot.allowSeatingControl && tables.value.length));

  const labelOf = (row) => {
    if (!row) return '';
    return String(row.label || row.code || row.id || '').trim();
  };

  const load = async () => {
    if (!boot.allowSeatingControl || !boot.routes?.seatingTables) {
      tables.value = [];
      loaded.value = true;
      return;
    }

    try {
      const response = await fetch(boot.routes.seatingTables, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });
      const data = await response.json();
      tables.value = data?.success && data.enabled && Array.isArray(data.tables)
        ? data.tables
        : [];
    } catch {
      tables.value = [];
    } finally {
      loaded.value = true;
    }
  };

  return { boot, tables, loaded, usePicker, load, labelOf };
}
