/**
 * Variant + add-on resolution for the voice assistant, delegated to the panel's own
 * `useMenuVariants` composable so pricing, defaults, combo validity and the order payload are
 * byte-for-byte what QuickOrderModal produces:
 *   { menu_id, quantity, extras:[ids], variants: comboId|null, variant_text: 'گروه: گزینه، …', unit_price }
 *
 * Data model (menu_variant_options / menu_variants / menu_extra_groups / menu_extras):
 *  - every variant group is single-choice; the panel pre-selects `default_option_index`.
 *    A group WITHOUT a valid default is treated as required → the assistant asks for it.
 *  - add-ons (extras) are optional multi-select; the schema has no min/max/required columns,
 *    so `extra_groups[].min/max/required` are honoured only if a future API sends them.
 */
import { ref } from 'vue';
import { useMenuVariants } from '../composables/useMenuVariants.js';

export const groupsOf = (menu) => (Array.isArray(menu?.variant_options) ? menu.variant_options : []);
const optionsOf = (g) => (Array.isArray(g?.options) ? g.options : Object.values(g?.options || {}));

export function hasValidDefault(group) {
  const raw = group?.default_option_index;
  if (raw === null || raw === undefined || raw === '') return false;
  const i = Number(raw);
  return Number.isInteger(i) && i >= 0 && i < optionsOf(group).length;
}

function extraSections(menu) {
  const extras = Array.isArray(menu?.extras) ? menu.extras.filter((e) => e && e.active !== false && e.active !== 0 && e.active !== '0') : [];
  if (!extras.length) return [];
  const groups = Array.isArray(menu?.extra_groups) ? menu.extra_groups : [];
  const sections = groups.map((g) => ({
    id: g.id, title: g.title,
    min: Number(g.min_select ?? g.min ?? (g.required ? 1 : 0)) || 0,
    max: Number(g.max_select ?? g.max ?? 0) || 0,
    items: extras.filter((e) => Number(e.extra_group_id) === Number(g.id)),
  })).filter((s) => s.items.length);
  const ungrouped = extras.filter((e) => !e.extra_group_id || !groups.some((g) => Number(g.id) === Number(e.extra_group_id)));
  if (ungrouped.length) sections.push({ id: 'other', title: sections.length ? 'سایر اضافات' : 'افزودنی‌ها', min: 0, max: 0, items: ungrouped });
  return sections;
}

/**
 * @param menu   context menu entry (panel shape)
 * @param picks  { [groupId]: optionIndex } explicitly chosen (speech or chips)
 * @param extras array of extra ids
 */
export function resolveConfig(menu, { picks = {}, extras = [] } = {}) {
  const groups = groupsOf(menu);
  const v = useMenuVariants(ref(menu.id), ref({ [menu.id]: menu }));
  v.reset(Number(menu.price || 0), true); // panel behaviour: defaults pre-selected
  const conflicts = [];
  Object.keys(picks).sort((a, b) => Number(a) - Number(b)).forEach((gid) => {
    const idx = Number(picks[gid]);
    const g = groups.find((x) => String(x.id) === String(gid));
    if (!g || !(idx >= 0 && idx < optionsOf(g).length)) return;
    if (v.isOptionEnabled(gid, idx)) v.selectOption(gid, idx); else conflicts.push(String(gid));
  });
  const selection = { ...v.selectedRadio.value };
  const missing = groups.filter((g) => !hasValidDefault(g) && picks[g.id] === undefined && picks[String(g.id)] === undefined).map((g) => String(g.id));

  const variantText = groups.length ? Object.entries(selection).map(([gid, idx]) => {
    const g = groups.find((x) => String(x.id) === String(gid));
    const label = g ? optionsOf(g)[idx] : null;
    return label ? `${g.title}: ${label}` : null;
  }).filter(Boolean).join('، ') : '';

  const sections = extraSections(menu);
  const allExtras = sections.flatMap((s) => s.items);
  const chosenExtras = allExtras.filter((e) => extras.map(Number).includes(Number(e.id)));
  // honour max per group when the API provides it (keep the last chosen)
  const extraViolations = [];
  sections.forEach((s) => {
    const n = chosenExtras.filter((e) => s.items.includes(e)).length;
    if (s.max && n > s.max) extraViolations.push({ id: s.id, title: s.title, rule: 'max', limit: s.max });
    if (s.min && n < s.min) extraViolations.push({ id: s.id, title: s.title, rule: 'min', limit: s.min });
  });
  const extrasTotal = chosenExtras.reduce((sum, e) => sum + Number(e.price || 0), 0);
  const basePrice = groups.length ? Number(v.unitPrice.value || 0) : Number(menu.price || 0);
  const nonAdditive = v.pricingMode.value !== 'additive';
  const invalid = Boolean(groups.length && nonAdditive && !v.selectedVariantId.value);

  const groupsView = groups.map((g) => ({
    id: String(g.id),
    title: g.title,
    required: !hasValidDefault(g),
    missing: missing.includes(String(g.id)),
    said: picks[g.id] !== undefined || picks[String(g.id)] !== undefined,
    conflict: conflicts.includes(String(g.id)),
    selected: missing.includes(String(g.id)) ? null : (selection[String(g.id)] ?? null),
    options: optionsOf(g).map((label, idx) => ({
      idx, label,
      delta: Number(v.getPriceDiffForOption(g.id, idx) || 0),
      enabled: v.isOptionEnabled(g.id, idx),
      isDefault: hasValidDefault(g) && Number(g.default_option_index) === idx,
    })),
  }));

  return {
    selection,
    variantId: v.selectedVariantId.value || null,
    variantText,
    basePrice,
    extrasTotal,
    unitPrice: basePrice + extrasTotal,
    extras: chosenExtras.map((e) => Number(e.id)),
    extrasLabel: chosenExtras.map((e) => e.title).join('، '),
    missing,
    conflicts,
    invalid,
    extraViolations,
    groupsView,
    extrasView: sections.map((s) => ({ ...s, items: s.items.map((e) => ({ id: Number(e.id), title: e.title, price: Number(e.price || 0), selected: chosenExtras.includes(e) })) })),
    complete: !missing.length && !invalid && !extraViolations.length,
  };
}

/** Line payload identical to QuickOrderModal.submit(). */
export function linePayload(menuId, qty, config) {
  return {
    menu_id: menuId,
    quantity: Math.max(1, Math.min(99, Number(qty) || 1)),
    extras: config?.extras || [],
    variants: config?.variantId || null,
    variant_text: config?.variantText || null,
    unit_price: config ? config.unitPrice : undefined,
  };
}
