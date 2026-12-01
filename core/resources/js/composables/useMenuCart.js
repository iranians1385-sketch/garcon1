import { ref, computed, watch } from 'vue';

function cartFingerprint(item) {
  return JSON.stringify({
    id: item.id,
    variants: item.variants ?? null,
    extras: (item.extras || []).map((e) => e.id).sort(),
  });
}

function readStorage(storageKey) {
  try {
    const raw = localStorage.getItem(storageKey);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
}

export function useMenuCart(restaurantId) {
  const scope = restaurantId
    ? String(restaurantId)
    : `${window.location.origin}${window.location.pathname}`;
  const storageKey = `quickqr_order:${scope}`;
  const items = ref(readStorage(storageKey));

  watch(
    items,
    (value) => {
      localStorage.setItem(storageKey, JSON.stringify(value));
    },
    { deep: true },
  );

  const itemCount = computed(() =>
    items.value.reduce((sum, row) => sum + Number(row.quantity || 0), 0),
  );

  const subtotal = computed(() =>
    items.value.reduce(
      (sum, row) => sum + Number(row.item_price) * Number(row.quantity),
      0,
    ),
  );

  const addLine = (line) => {
    const key = cartFingerprint(line);
    const index = items.value.findIndex((row) => cartFingerprint(row) === key);

    if (index === -1) {
      items.value.push({ ...line, item_key: key });
      return;
    }

    items.value[index].quantity = Number(items.value[index].quantity) + Number(line.quantity || 1);
  };

  const updateQuantity = (index, quantity) => {
    const qty = Number(quantity);
    if (qty <= 0) {
      items.value.splice(index, 1);
      return;
    }
    items.value[index].quantity = qty;
  };

  const removeAt = (index) => {
    items.value.splice(index, 1);
  };

  const clear = () => {
    items.value = [];
    localStorage.setItem(storageKey, '[]');
  };

  return {
    items,
    itemCount,
    subtotal,
    addLine,
    updateQuantity,
    removeAt,
    clear,
  };
}
