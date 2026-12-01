<template>
  <Teleport to="body">
    <Transition name="mm-sheet-fade">
      <div v-if="open" class="mm-sheet-overlay" @click.self="close">
        <div class="mm-sheet mm-sheet--customizer" role="dialog" aria-modal="true">
          <div class="mm-sheet__handle" aria-hidden="true" />

          <header class="mm-sheet__head">
            <div class="mm-sheet__head-copy">
              <p class="mm-sheet__eyebrow">جزئیات محصول</p>
              <h3>{{ menu?.name }}</h3>
            </div>
            <button
              type="button"
              class="mm-sheet__close mm-product-detail__close"
              aria-label="بستن جزئیات محصول"
              title="بستن"
              @click="close"
            >
              <X size="18" stroke-width="2.2" aria-hidden="true" />
            </button>
          </header>

          <div class="mm-sheet__body">
            <div v-if="hasHeroImage" class="mm-modal-hero">
              <MenuImage
                :src="menu.image"
                :alt="menu.name || ''"
                variant="hero"
                loading="eager"
                img-class="mm-modal-hero__img"
                @error="heroBroken = true"
              />
              <div class="mm-modal-hero__veil" aria-hidden="true" />
            </div>

            <div v-if="menu?.description" class="mm-modal-summary">
              <p class="mm-dish__desc mm-modal-desc">{{ menu.description }}</p>
            </div>

            <template v-if="hasComboVariants">
              <div v-for="group in variantOptions" :key="group.id" class="section mm-config-block">
                <p class="mm-form-label">
                  {{ group.title }}
                  <span class="mm-required">*</span>
                  <span class="mm-label-hint mm-label-hint--required">الزامی</span>
                </p>
                <button
                  v-for="(label, optionKey) in group.options"
                  :key="`${group.id}-${optionKey}`"
                  type="button"
                  class="mm-option"
                  :class="{
                    'is-selected': Number(selectedRadio[String(group.id)]) === Number(optionKey),
                    'is-disabled': !isOptionEnabled(group.id, optionKey),
                  }"
                  @click="selectOption(group.id, optionKey)"
                >
                  <span class="mm-option__label">
                    {{ label }}
                    <span
                      v-if="isDefaultOption(group, optionKey) && Number(selectedRadio[String(group.id)]) === Number(optionKey)"
                      class="mm-option__default"
                    >پیش‌فرض</span>
                  </span>
                  <span
                    v-if="showAbsoluteVariantPrices || getPriceDiffForOption(group.id, optionKey) > 0"
                    class="mm-option__price"
                  >
                    {{ formatPrice(optionDisplayPrice(group.id, optionKey)) }}
                  </span>
                </button>
              </div>
            </template>

            <template v-else-if="menu?.variants?.length">
              <div v-for="variant in menu.variants" :key="variant.id" class="section mm-config-block">
                <p class="mm-form-label">
                  {{ variant.name }}
                  <span v-if="variant.is_required" class="mm-required">*</span>
                </p>
                <button
                  v-for="option in variant.options"
                  :key="option.id"
                  type="button"
                  class="mm-option"
                  :class="{ 'is-selected': simpleVariants[variant.id] === option.id }"
                  @click="simpleVariants[variant.id] = option.id"
                >
                  <span class="mm-option__label">{{ option.name }}</span>
                  <span
                    v-if="showAbsoluteVariantPrices || option.price > 0"
                    class="mm-option__price"
                  >
                    {{ formatPrice(simpleOptionDisplayPrice(option)) }}
                  </span>
                </button>
              </div>
            </template>

            <template v-for="section in groupedExtraSections" :key="`extra-section-${section.id}`">
              <div v-if="section.items.length" class="section mm-config-block">
                <p class="mm-form-label">
                  {{ section.title }}
                  <span class="mm-label-hint">اختیاری</span>
                </p>
                <button
                  v-for="extra in section.items"
                  :key="extra.id"
                  type="button"
                  class="mm-option"
                  :class="{ 'is-selected': pickedExtras.includes(extra.id) }"
                  @click="toggleExtra(extra.id)"
                >
                  <span class="mm-option__label">{{ extra.title || extra.name }}</span>
                  <span class="mm-option__price">+{{ formatPrice(extra.price) }}</span>
                </button>
              </div>
            </template>

            <div class="mm-config-block">
              <label class="mm-form-label">{{ noteLabel }}</label>
              <textarea v-model="note" class="mm-textarea" rows="2" :placeholder="notePlaceholder" />
            </div>
          </div>

          <footer class="mm-sheet__foot">
            <div class="mm-customizer-foot">
              <QuantityStepper v-model="qty" :min="1" />
              <button
                type="button"
                class="mm-cta-btn mm-cta-btn--inline mm-cta-btn--primary"
                :class="{ 'is-adding': adding }"
                :disabled="!canAdd"
                @click="confirmAdd"
              >
                {{ addLabel }} — {{ formatPrice(lineTotal) }}
              </button>
            </div>
            <p v-if="error" class="mm-msg-error">{{ error }}</p>
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, toRef, onMounted, onBeforeUnmount } from 'vue';
import { X } from '@lucide/vue';
import { useMenuVariants } from '../../composables/useMenuVariants';
import { useScrollLock } from '../../composables/useScrollLock';
import QuantityStepper from './QuantityStepper.vue';
import MenuImage from './MenuImage.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  menu: { type: Object, default: null },
  totalMenus: { type: Object, default: () => ({}) },
  formatPrice: { type: Function, required: true },
  /** Qahvechi: show base+delta on each option (including 0), not just +delta. */
  showAbsoluteVariantPrices: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'add']);

useScrollLock(toRef(props, 'open'));

const qty = ref(1);
const note = ref('');
const error = ref('');
const adding = ref(false);
const pickedExtras = ref([]);
const simpleVariants = ref({});
const heroBroken = ref(false);

const hasHeroImage = computed(() => Boolean(props.menu?.image) && !heroBroken.value);

const menuId = computed(() => props.menu?.id ?? null);
const totalMenusRef = computed(() => props.totalMenus || {});
const {
  variantOptions,
  extrasCatalog,
  extraGroupsCatalog,
  isAdditivePricing,
  selectedRadio,
  selectedVariantId,
  unitPrice,
  hasVariants,
  selectOption,
  isOptionEnabled,
  getPriceDiffForOption,
  isDefaultOption,
  reset: resetVariants,
} = useMenuVariants(menuId, totalMenusRef);

const hasComboVariants = computed(() => hasVariants.value);
const extrasTitle = 'اضافات';

const baseMenuPrice = computed(() => {
  const id = props.menu?.id;
  const fromTotal = id != null
    ? (props.totalMenus?.[id]?.price ?? props.totalMenus?.[String(id)]?.price)
    : null;
  const raw = fromTotal ?? props.menu?.price ?? 0;
  return Number(raw) || 0;
});

const optionDisplayPrice = (groupId, optionKey) => {
  const diff = Number(getPriceDiffForOption(groupId, optionKey) || 0);
  if (props.showAbsoluteVariantPrices) {
    return baseMenuPrice.value + Math.max(0, diff);
  }
  return Math.max(0, diff);
};

const simpleOptionDisplayPrice = (option) => {
  const diff = Number(option?.price || 0);
  if (props.showAbsoluteVariantPrices) {
    return baseMenuPrice.value + Math.max(0, diff);
  }
  return Math.max(0, diff);
};

const displayExtras = computed(() => {
  if (extrasCatalog.value?.length) return extrasCatalog.value;
  return props.menu?.extras || [];
});

const groupedExtraSections = computed(() => {
  const groups = extraGroupsCatalog.value || [];
  const extras = displayExtras.value || [];
  const sections = groups.map((group) => ({
    id: group.id,
    title: group.title,
    items: extras.filter((extra) => Number(extra.extra_group_id) === Number(group.id)),
  })).filter((section) => section.items.length);

  const ungrouped = extras.filter((extra) => !extra.extra_group_id);
  if (ungrouped.length) {
    sections.push({
      id: 'other',
      title: 'سایر اضافات',
      items: ungrouped,
    });
  }

  if (!sections.length && extras.length) {
    return [{ id: 'all', title: extrasTitle, items: extras }];
  }

  return sections;
});

const simpleExtrasPrice = computed(() => {
  let sum = 0;
  (props.menu?.extras || []).forEach((extra) => {
    if (pickedExtras.value.includes(extra.id)) sum += Number(extra.price);
  });
  return sum;
});

const comboExtrasPrice = computed(() => {
  let sum = 0;
  extrasCatalog.value.forEach((extra) => {
    if (pickedExtras.value.includes(extra.id)) sum += Number(extra.price);
  });
  return sum;
});

const simpleVariantPrice = computed(() => {
  let sum = 0;
  (props.menu?.variants || []).forEach((variant) => {
    const optionId = simpleVariants.value[variant.id];
    const option = variant.options?.find((row) => row.id === optionId);
    if (option) sum += Number(option.price);
  });
  return sum;
});

const selectedVariantText = computed(() => {
  if (!props.menu) return '';

  if (hasComboVariants.value) {
    return Object.entries(selectedRadio.value)
      .map(([groupId, optionKey]) => {
        const group = variantOptions.value.find((item) => String(item.id) === String(groupId));
        if (!group) return null;
        const label = group.options?.[optionKey];
        return label ? `${group.title}: ${label}` : null;
      })
      .filter(Boolean)
      .join('، ');
  }

  return (props.menu.variants || [])
    .map((variant) => {
      const optionId = simpleVariants.value[variant.id];
      const option = variant.options?.find((row) => row.id === optionId);
      return option ? `${variant.name}: ${option.name}` : null;
    })
    .filter(Boolean)
    .join('، ');
});

const unitAmount = computed(() => {
  if (hasComboVariants.value) return Number(unitPrice.value) + comboExtrasPrice.value;
  return Number(props.menu?.price || 0) + simpleVariantPrice.value + simpleExtrasPrice.value;
});

const lineTotal = computed(() => unitAmount.value * qty.value);

const canAdd = computed(() => {
  if (!props.menu) return false;
  if (hasComboVariants.value) {
    if (isAdditivePricing.value) {
      return variantOptions.value.every((group) => selectedRadio.value[String(group.id)] !== undefined);
    }
    if (!selectedVariantId.value && variantOptions.value.length) return false;
    return true;
  }
  if (!hasComboVariants.value && props.menu.variants?.length) {
    return props.menu.variants.every((variant) => {
      if (!variant.is_required) return true;
      return Boolean(simpleVariants.value[variant.id]);
    });
  }
  return true;
});

const noteLabel = 'یادداشت (اختیاری)';
const notePlaceholder = 'مثلاً بدون پیاز…';
const addLabel = window.LANG_ADD_TO_CART || 'افزودن به سبد';

const toggleExtra = (id) => {
  const index = pickedExtras.value.indexOf(id);
  if (index === -1) pickedExtras.value.push(id);
  else pickedExtras.value.splice(index, 1);
};

const close = () => emit('close');

const confirmAdd = () => {
  error.value = '';
  if (!canAdd.value) {
    error.value = 'لطفاً گزینه‌های الزامی را انتخاب کنید';
    return;
  }

  adding.value = true;

  const extras = [];
  displayExtras.value.forEach((extra) => {
    if (!pickedExtras.value.includes(extra.id)) return;
    extras.push({
      id: extra.id,
      name: extra.title || extra.name,
      price: Number(extra.price),
    });
  });

  emit('add', {
    id: props.menu.id,
    item_name: props.menu.name,
    item_price: unitAmount.value,
    extras,
    variants: hasComboVariants.value ? (selectedVariantId.value || null) : null,
    variant_text: selectedVariantText.value || null,
    quantity: qty.value,
    message: note.value.trim(),
  });

  window.setTimeout(() => {
    adding.value = false;
    close();
  }, 280);
};

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;
    qty.value = 1;
    note.value = '';
    error.value = '';
    adding.value = false;
    pickedExtras.value = [];
    simpleVariants.value = {};
    heroBroken.value = false;
    resetVariants(Number(props.menu?.price || 0));
    (props.menu?.variants || []).forEach((variant) => {
      const firstOption = variant.options?.[0];
      if (firstOption) {
        simpleVariants.value[variant.id] = firstOption.id;
      }
    });
  },
);

const onKeyDown = (event) => {
  if (event.key === 'Escape' && props.open) close();
};

onMounted(() => document.addEventListener('keydown', onKeyDown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeyDown));
</script>
