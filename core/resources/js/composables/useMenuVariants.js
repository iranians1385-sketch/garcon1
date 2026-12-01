import { ref, computed, watch } from 'vue';

/**
 * Whether a browse/card item has combo variant options in TOTAL_MENUS.
 * List API items do not include variant_options — look up by id.
 */
export function menuHasCardVariants(menuId, totalMenus) {
  if (menuId == null) return false;
  const menus = totalMenus && typeof totalMenus === 'object' && 'value' in totalMenus
    ? totalMenus.value
    : totalMenus;
  const meta = menus?.[menuId] || menus?.[String(menuId)] || null;
  return Boolean(meta?.variant_options?.length);
}

/**
 * Combo-variant picker backed by TOTAL_MENUS (same shape as legacy script.js).
 */
export function useMenuVariants(menuId, totalMenus) {
  const resolve = (source) => (source && typeof source === 'object' && 'value' in source ? source.value : source);

  const menuMeta = computed(() => {
    const menus = resolve(totalMenus) || {};
    const id = resolve(menuId);
    return menus[id] || null;
  });
  const variantOptions = computed(() => menuMeta.value?.variant_options || []);
  const comboVariants = computed(() => menuMeta.value?.variants || []);
  const extrasCatalog = computed(() => menuMeta.value?.extras || []);
  const extraGroupsCatalog = computed(() => menuMeta.value?.extra_groups || []);

  /** True when at least one option carries a non-zero additive delta. */
  const hasConfiguredOptionPrices = computed(() => variantOptions.value.some((group) => {
    const prices = group.option_prices || [];
    return prices.some((value) => value !== null && value !== undefined && Number(value) !== 0);
  }));

  /** Older single-group absolute rows can be converted to additive deltas. */
  const canDeriveOptionPrices = computed(() => variantOptions.value.some((group) => (
    comboVariants.value.some((row) => {
      const opts = row.options || {};
      const keys = Object.keys(opts);
      return keys.length === 1 && String(keys[0]) === String(group.id);
    })
  )));

  /**
   * multi-group pricing:
   * - additive: base + per-option deltas (option_prices), including 0 deltas
   * - combo: lookup absolute price from the combination row
   * A 0 delta must never collapse other groups' surcharges.
   */
  const pricingMode = computed(() => {
    const groupCount = variantOptions.value.length;
    if (groupCount <= 1) return 'single';

    if (hasConfiguredOptionPrices.value || canDeriveOptionPrices.value) {
      return 'additive';
    }

    const stored = menuMeta.value?.variant_pricing_mode;
    if (stored === 'combo' && comboVariants.value.length) return 'combo';
    if (comboVariants.value.length) return 'combo';
    return 'additive';
  });

  const isAdditivePricing = computed(() => pricingMode.value === 'additive' && variantOptions.value.length > 0);

  const selectedRadio = ref({});
  const selectedVariantId = ref(null);
  const unitPrice = ref(0);

  const sortedVariantGroups = () => [...variantOptions.value].sort((a, b) => {
    const posA = Number(a.position ?? a.id);
    const posB = Number(b.position ?? b.id);
    return posA - posB || Number(a.id) - Number(b.id);
  });

  const normalizeOptionKey = (optionKey) => {
    const num = Number(optionKey);
    return Number.isNaN(num) ? optionKey : num;
  };

  const baseMenuPrice = () => Number(menuMeta.value?.price || 0);

  /**
   * Variant row price is an additive delta over the product base price.
   * 0 (or less) means nothing is added.
   */
  const resolveVariantPrice = (variantPrice) => {
    const price = Number(variantPrice);
    const delta = Number.isFinite(price) && price > 0 ? price : 0;
    return baseMenuPrice() + delta;
  };

  /**
   * Prefer stored option_prices; if a group only has single-row
   * variants, derive deltas from those rows (prices stored as deltas).
   */
  const effectiveOptionPrices = (group) => {
    const stored = Array.isArray(group?.option_prices) ? group.option_prices : [];
    if (stored.some((value) => value !== null && value !== undefined && Number(value) !== 0)) {
      return stored;
    }

    const options = group?.options || [];
    const count = Array.isArray(options) ? options.length : Object.keys(options).length;
    if (!count || !group?.id) return stored;

    const derived = [];
    let found = false;

    for (let index = 0; index < count; index += 1) {
      const variant = comboVariants.value.find((row) => {
        const opts = row.options || {};
        const keys = Object.keys(opts);
        return keys.length === 1
          && String(keys[0]) === String(group.id)
          && String(opts[keys[0]]) === String(index);
      });

      if (!variant) {
        derived[index] = Number(stored[index] ?? 0) || 0;
        continue;
      }

      found = true;
      const delta = Number(variant.price);
      derived[index] = Number.isFinite(delta) && delta > 0 ? delta : 0;
    }

    return found ? derived : stored;
  };

  const optionDelta = (group, optionKey) => {
    const deltas = effectiveOptionPrices(group);
    const key = normalizeOptionKey(optionKey);
    const raw = deltas[key] ?? deltas[String(key)] ?? 0;
    return Number(raw) || 0;
  };

  const setGroupSelection = (groupId, optionKey) => {
    selectedRadio.value = {
      ...selectedRadio.value,
      [String(groupId)]: normalizeOptionKey(optionKey),
    };
  };

  const rebuildVariant = () => {
    if (isAdditivePricing.value) {
      let price = baseMenuPrice();
      Object.entries(selectedRadio.value).forEach(([groupId, optionKey]) => {
        const group = variantOptions.value.find((item) => String(item.id) === String(groupId));
        if (!group) return;
        price += optionDelta(group, optionKey);
      });
      selectedVariantId.value = null;
      unitPrice.value = price;
      return;
    }

    let key = '';
    Object.keys(selectedRadio.value)
      .sort((a, b) => Number(a) - Number(b))
      .forEach((optionId) => {
        const optionKey = selectedRadio.value[optionId];
        if (optionKey !== undefined && optionKey !== null) {
          key += `${optionId}-${optionKey}-`;
        }
      });

    const found = comboVariants.value.find((variant) => {
      let variantKey = '';
      Object.entries(variant.options || {}).forEach(([optionId, optionKey]) => {
        variantKey += `${optionId}-${optionKey}-`;
      });
      return variantKey === key;
    });

    selectedVariantId.value = found?.id ?? null;
    unitPrice.value = found ? resolveVariantPrice(found.price) : baseMenuPrice();
  };

  const clearDownstreamSelections = (groupId) => {
    Object.keys(selectedRadio.value).forEach((id) => {
      if (Number(id) > Number(groupId)) {
        delete selectedRadio.value[id];
      }
    });
  };

  const restoreDownstreamDefaults = (fromGroupId) => {
    sortedVariantGroups().forEach((group) => {
      if (Number(group.id) <= Number(fromGroupId)) return;
      const optionKey = pickDefaultOptionKey(group);
      if (optionKey === null) return;
      setGroupSelection(group.id, optionKey);
    });
  };

  const selectOption = (optionGroupId, optionKey) => {
    const groupId = String(optionGroupId);
    const hadDownstream = Object.keys(selectedRadio.value).some((id) => Number(id) > Number(groupId));

    setGroupSelection(groupId, optionKey);
    clearDownstreamSelections(groupId);

    if (hadDownstream) {
      restoreDownstreamDefaults(groupId);
    }

    rebuildVariant();
  };

  const isOptionEnabled = (optionGroupId, optionKey) => {
    if (isAdditivePricing.value) return true;

    const groupIdStr = String(optionGroupId);
    const optionKeyStr = String(normalizeOptionKey(optionKey));

    return comboVariants.value.some((variant) => {
      const opts = variant.options || {};
      const variantChoice = opts[groupIdStr] ?? opts[optionGroupId];
      if (String(variantChoice) !== optionKeyStr) return false;

      return Object.entries(selectedRadio.value).every(([selectedGroupId, selectedOptionKey]) => {
        if (Number(selectedGroupId) >= Number(optionGroupId)) return true;
        const upstreamChoice = opts[selectedGroupId] ?? opts[Number(selectedGroupId)];
        return String(upstreamChoice) === String(selectedOptionKey);
      });
    });
  };

  const getPriceDiffForOption = (optionGroupId, optionKey) => {
    if (isAdditivePricing.value) {
      const group = variantOptions.value.find((item) => String(item.id) === String(optionGroupId));
      return optionDelta(group, optionKey);
    }

    const groupIdStr = String(optionGroupId);
    const optionKeyStr = String(optionKey);

    const variantsWithOption = comboVariants.value.filter((variant) => {
      const options = variant.options || {};
      return String(options[groupIdStr]) === optionKeyStr;
    });

    if (!variantsWithOption.length) return 0;

    /* Badge: cheapest delta among matching combos; 0 → no surcharge badge. */
    const minPrice = Math.min(...variantsWithOption.map((v) => Number(v.price)));
    if (!(minPrice > 0)) return 0;
    return minPrice;
  };

  const hasVariants = computed(() => variantOptions.value.length > 0);

  const pickDefaultOptionKey = (group) => {
    const options = group.options || [];
    const preferred = Number(group.default_option_index ?? 0);
    if (options.length && isOptionEnabled(group.id, preferred)) {
      return preferred;
    }
    for (let index = 0; index < options.length; index += 1) {
      if (isOptionEnabled(group.id, index)) return index;
    }
    return options.length ? 0 : null;
  };

  const applyDefaultSelections = () => {
    if (!variantOptions.value.length) return;

    selectedRadio.value = {};
    sortedVariantGroups().forEach((group) => {
      const optionKey = pickDefaultOptionKey(group);
      if (optionKey === null) return;
      setGroupSelection(group.id, optionKey);
    });
    rebuildVariant();
  };

  const isDefaultOption = (group, optionKey) => {
    const preferred = Number(group.default_option_index ?? 0);
    return Number(optionKey) === preferred;
  };

  const reset = (basePrice = 0, withDefaults = true) => {
    selectedRadio.value = {};
    selectedVariantId.value = null;
    unitPrice.value = Number(basePrice);
    if (withDefaults && variantOptions.value.length) {
      applyDefaultSelections();
    }
  };

  watch(comboVariants, () => {
    if (Object.keys(selectedRadio.value).length) {
      rebuildVariant();
    }
  }, { immediate: true });

  return {
    variantOptions,
    extrasCatalog,
    extraGroupsCatalog,
    pricingMode,
    isAdditivePricing,
    selectedRadio,
    selectedVariantId,
    unitPrice,
    hasVariants,
    selectOption,
    isOptionEnabled,
    getPriceDiffForOption,
    isDefaultOption,
    applyDefaultSelections,
    reset,
    rebuildVariant,
  };
}
