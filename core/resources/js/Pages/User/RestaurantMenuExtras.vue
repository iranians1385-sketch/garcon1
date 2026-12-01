<template>
  <div class="extras-page">
    <section class="head">
      <div class="head-copy">
        <h1>{{ menu.name }}</h1>
        <p>{{ restaurant.title }}</p>
        <div class="head-badges">
          <span class="badge badge--info">{{ labels.manageMenuSetup }}</span>
        </div>
      </div>
      <UiButton ghost type="button" @click="goBack"><span>{{ labels.back }}</span><i class="bx bx-arrow-back"></i></UiButton>
    </section>

    <section class="guide-card">
      <div class="guide-copy">
        <strong>{{ labels.howItWorks }}</strong>
        <p>{{ labels.pageIntro }}</p>
      </div>
      <div class="guide-steps">
        <span>{{ labels.stepVariantOptions }}</span>
        <span>{{ labels.stepVariants }}</span>
        <span>{{ labels.stepExtras }}</span>
      </div>
    </section>

    <section class="grid">
      <UiCard class="box">
        <header class="box-head">
          <div>
            <h3>{{ labels.variantOptions }}</h3>
            <p class="box-note">{{ labels.variantOptionsHelp }}</p>
          </div>
          <UiButton type="button" @click="addVariantOption" :disabled="modalSubmitting"><i class="bx bx-plus"></i><span>{{ labels.addVariantOption }}</span></UiButton>
        </header>
        <div class="list">
          <div v-for="item in localVariantOptions" :key="`vo-${item.id}`" class="row" :class="{ 'is-busy': isBusy('vo', item.id) }" draggable="true" @dragstart="onDragStart('vo', item.id)" @dragover.prevent @drop="onDrop('vo', item.id)">
            <div class="main">
              <div class="row-top">
                <strong class="item-title">{{ item.title }}</strong>
                <label class="toggle">
                  <input class="toggle-input" :checked="!!item.active" type="checkbox" :disabled="isBusy('vo', item.id)" @change="toggleVariantOptionAvailability(item, $event.target.checked)" />
                  <span class="toggle-track"><span class="toggle-thumb"></span></span>
                  <span class="toggle-label">{{ labels.available }}</span>
                </label>
              </div>
              <div class="detail-grid">
                <div class="detail-item detail-item--full">
                  <span class="detail-label">{{ labels.variantOptionValuesLabel }}</span>
                  <div class="value-chips">
                    <span v-for="(val, idx) in (item.options || optionsFromText(item.optionsText))" :key="`${item.id}-${idx}`" class="value-chip">{{ val }}<em v-if="showOptionPrices && getOptionPrice(item.id, idx) !== null" class="value-chip__price">{{ formatOptionPriceDisplay(item, getOptionPrice(item.id, idx)) }}</em></span>
                  </div>
                </div>
              </div>
            </div>
            <div class="actions">
              <button type="button" class="action-btn action-btn--edit" :disabled="isBusy('vo', item.id)" @click="editVariantOption(item)">
                <i class="bx bx-edit"></i>
                <span>{{ editLabel }}</span>
              </button>
              <button type="button" class="action-btn action-btn--delete" :disabled="isBusy('vo', item.id)" @click="deleteVariantOption(item.id)">
                <i class="bx bx-trash"></i>
                <span>{{ labels.delete }}</span>
              </button>
            </div>
          </div>
          <p v-if="!localVariantOptions.length" class="empty">{{ labels.noItems }}</p>
        </div>
      </UiCard>

      <UiCard class="box">
        <header class="box-head">
          <div>
            <h3>{{ labels.variants }}</h3>
            <p class="box-note">{{ labels.variantsHelp }}</p>
          </div>
          <UiButton type="button" @click="addVariant" :disabled="!localVariantOptions.length || modalSubmitting"><i class="bx bx-plus"></i><span>{{ labels.addVariant }}</span></UiButton>
        </header>
        <div class="list">
          <div v-for="item in localVariants" :key="`v-${item.id}`" class="row" :class="{ 'is-busy': isBusy('v', item.id) }" draggable="true" @dragstart="onDragStart('v', item.id)" @dragover.prevent @drop="onDrop('v', item.id)">
            <div class="main">
              <div class="row-top">
                <strong class="item-title">{{ labels.variants }}</strong>
                <label class="toggle">
                  <input class="toggle-input" :checked="!!item.active" type="checkbox" :disabled="isBusy('v', item.id)" @change="toggleVariantAvailability(item, $event.target.checked)" />
                  <span class="toggle-track"><span class="toggle-thumb"></span></span>
                  <span class="toggle-label">{{ labels.available }}</span>
                </label>
              </div>
              <div class="summary-list">
                <span class="summary-chip summary-chip--price">{{ labels.variantPriceLabel }}: +{{ item.price }} تومان</span>
              </div>
              <div class="detail-grid">
                <div v-for="op in localVariantOptions" :key="`v-${item.id}-op-${op.id}`" class="detail-item">
                  <span class="detail-label">{{ op.title }}</span>
                  <span class="detail-value">{{ variantValueLabel(op, item.options?.[op.id]) }}</span>
                </div>
              </div>
            </div>
            <div class="actions">
              <button type="button" class="action-btn action-btn--edit" :disabled="isBusy('v', item.id)" @click="editVariant(item)">
                <i class="bx bx-edit"></i>
                <span>{{ editLabel }}</span>
              </button>
              <button type="button" class="action-btn action-btn--delete" :disabled="isBusy('v', item.id)" @click="deleteVariant(item.id)">
                <i class="bx bx-trash"></i>
                <span>{{ labels.delete }}</span>
              </button>
            </div>
          </div>
          <p v-if="!localVariants.length" class="empty">{{ localVariantOptions.length ? labels.noItems : labels.pleaseCreateVariantOptionFirst }}</p>
        </div>
      </UiCard>

      <UiCard class="box">
        <header class="box-head">
          <div>
            <h3>{{ labels.extras }}</h3>
            <p class="box-note">{{ labels.extrasHelp }}</p>
          </div>
          <UiButton type="button" @click="addExtra" :disabled="modalSubmitting"><i class="bx bx-plus"></i><span>{{ labels.addExtra }}</span></UiButton>
        </header>
        <div class="list">
          <div v-for="item in localExtras" :key="`e-${item.id}`" class="row" :class="{ 'is-busy': isBusy('e', item.id) }" draggable="true" @dragstart="onDragStart('e', item.id)" @dragover.prevent @drop="onDrop('e', item.id)">
            <div class="main">
              <div class="row-top">
                <strong class="item-title">{{ item.title }}</strong>
                <label class="toggle">
                  <input class="toggle-input" :checked="!!item.active" type="checkbox" :disabled="isBusy('e', item.id)" @change="toggleExtraAvailability(item, $event.target.checked)" />
                  <span class="toggle-track"><span class="toggle-thumb"></span></span>
                  <span class="toggle-label">{{ labels.available }}</span>
                </label>
              </div>
              <div class="detail-grid">
                <div class="detail-item">
                  <span class="detail-label">{{ labels.extraPriceLabel }}</span>
                  <span class="detail-value">{{ item.price }} تومان</span>
                </div>
              </div>
            </div>
            <div class="actions">
              <button type="button" class="action-btn action-btn--edit" :disabled="isBusy('e', item.id)" @click="editExtra(item)">
                <i class="bx bx-edit"></i>
                <span>{{ editLabel }}</span>
              </button>
              <button type="button" class="action-btn action-btn--delete" :disabled="isBusy('e', item.id)" @click="deleteExtra(item.id)">
                <i class="bx bx-trash"></i>
                <span>{{ labels.delete }}</span>
              </button>
            </div>
          </div>
          <p v-if="!localExtras.length" class="empty">{{ labels.noItems }}</p>
        </div>
      </UiCard>
    </section>

    <UiModalOverlay :model-value="modal.open" layout="scroll" @update:model-value="onModalOverlayChange">
        <UiCard class="modal-card">
          <h3 class="modal-title">{{ modalTitle }}</h3>
          <form class="modal-form" @submit.prevent.stop="submitModal">
            <template v-if="modal.type === 'vo'">
              <label class="field">
                <span class="field-label">{{ labels.variantOptionTitleLabel }}</span>
                <UiInput v-model="newVariantOption.title" :placeholder="labels.variantOptionTitlePlaceholder" required />
                <small class="field-help">{{ labels.variantOptionTitleHelp }}</small>
              </label>
              <div class="field">
                <span class="field-label">{{ labels.variantOptionValuesLabel }}</span>
                <label class="switch toggle-switch avail-row" :class="{ 'is-on': useTotalPriceInput }">
                  <div class="price-type-copy">
                    <span class="toggle-label">{{ labels.variantOptionUseTotalPrice || 'ورود قیمت کل' }}</span>
                    <small class="field-help">{{ labels.variantOptionUseTotalPriceHelp || 'مناسب مجموعه‌ها — قیمت نهایی را بزنید؛ اختلاف با قیمت پایه خودکار محاسبه می‌شود.' }}</small>
                  </div>
                  <input v-model="useTotalPriceInput" class="toggle-input" type="checkbox" role="switch" :aria-checked="useTotalPriceInput" />
                  <span class="toggle-track"><span class="toggle-thumb"></span></span>
                </label>
                <small class="field-help">{{ useTotalPriceInput ? (labels.optionTotalPriceHelp || labels.optionDeltaPriceHelp) : (labels.optionDeltaPriceHelp || labels.variantOptionBuilderHelp) }}</small>
                <div class="option-builder">
                  <div v-for="(entry, idx) in optionEntries" :key="`opt-${idx}`" class="option-row">
                    <UiInput v-model="entry.label" :placeholder="labels.optionNamePlaceholder" />
                    <div v-if="showOptionPrices" class="price-field price-field--compact">
                      <UiInput v-model="entry.price" type="number" step="0.01" :placeholder="useTotalPriceInput ? (labels.optionTotalPricePlaceholder || labels.optionPricePlaceholder) : (labels.optionDeltaPricePlaceholder || labels.optionPricePlaceholder)" />
                      <span>{{ useTotalPriceInput ? (labels.tomman || 'تومان') : `+${labels.tomman || 'تومان'}` }}</span>
                    </div>
                    <button type="button" class="row-remove" :disabled="optionEntries.length <= 1" @click="removeOptionEntry(idx)">
                      <i class="bx bx-x"></i>
                    </button>
                  </div>
                  <button type="button" class="row-add" @click="addOptionEntry">
                    <i class="bx bx-plus"></i>
                    <span>{{ labels.addOptionRow }}</span>
                  </button>
                </div>
              </div>
              <label class="switch toggle-switch avail-row" :class="{ 'is-on': newVariantOption.active }">
                <span class="toggle-label">{{ labels.available }}</span>
                <input v-model="newVariantOption.active" class="toggle-input" type="checkbox" role="switch" :aria-checked="newVariantOption.active" />
                <span class="toggle-track"><span class="toggle-thumb"></span></span>
              </label>
            </template>
            <template v-else-if="modal.type === 'v'">
              <div class="field">
                <span class="field-label">{{ labels.variantPriceLabel }}</span>
                <div class="price-field">
                  <UiInput v-model="newVariant.price" type="number" step="0.01" :placeholder="labels.variantPricePlaceholder" required />
                  <span>+تومان</span>
                </div>
                <small class="field-help">{{ labels.variantPriceHelp }}</small>
              </div>
              <label v-for="option in localVariantOptions" :key="`new-v-${option.id}`" class="field">
                <span class="field-label">{{ option.title }}</span>
                <UiSelect v-model="newVariant.options[option.id]">
                  
                  <option v-for="(value, index) in optionsFromText(option.optionsText)" :key="`new-v-${option.id}-${index}`" :value="index">{{ option.title }}: {{ value }}</option>
                </UiSelect>
                <small class="field-help">{{ labels.variantSelectionHelp }}</small>
              </label>
              <label class="switch"><input v-model="newVariant.active" type="checkbox" /> {{ labels.available }}</label>
            </template>
            <template v-else-if="modal.type === 'e'">
              <label class="field">
                <span class="field-label">{{ labels.extraTitleLabel }}</span>
                <UiInput v-model="newExtra.title" :placeholder="labels.extraTitlePlaceholder" required />
                <small class="field-help">{{ labels.extraTitleHelp }}</small>
              </label>
              <div class="field">
                <span class="field-label">{{ labels.extraPriceLabel }}</span>
                <div class="price-field">
                  <UiInput v-model="newExtra.price" type="number" step="0.01" :placeholder="labels.extraPricePlaceholder" required />
                  <span>تومان</span>
                </div>
                <small class="field-help">{{ labels.extraPriceHelp }}</small>
              </div>
              <label class="switch"><input v-model="newExtra.active" type="checkbox" /> {{ labels.available }}</label>
            </template>
            <p v-if="errorText" class="error">{{ errorText }}</p>
            <div class="modal-actions">
              <UiButton type="submit" :disabled="modalSubmitting">
                <i v-if="modalSubmitting" class="bx bx-loader-alt spin"></i>
                <span>{{ modalSubmitting ? labels.saving : labels.save }}</span>
              </UiButton>
              <UiButton ghost type="button" :disabled="modalSubmitting" @click="closeModal">انصراف</UiButton>
            </div>
          </form>
        </UiCard>
    </UiModalOverlay>

    <UiToastStack :toasts="toasts" @close="removeToast" />
  </div>
</template>

<script>
import axios from 'axios';
import { computed, reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import UiModalOverlay from '../../components/ui/UiModalOverlay.vue';

export default {
  name: 'RestaurantMenuExtras',
  layout: AppLayout,
  components: { UiButton, UiCard, UiInput, UiSelect, UiToastStack, UiModalOverlay },
  setup() {
    const page = usePage();
    const restaurant = computed(() => page.props.value?.restaurant || {});
    const menu = computed(() => page.props.value?.menu || {});
    const labels = computed(() => page.props.value?.labels || {});
    const csrf = computed(() => page.props.value?.csrf_token || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
    const sharedProps = computed(() => page.props.value || {});

    const localVariantOptions = ref((page.props.value?.variantOptions || []).map((item) => ({ ...item, optionsText: (item.options || []).join(', ') })));
    const localVariants = ref((page.props.value?.variants || []).map((item) => ({ ...item, options: item.options || {} })));
    const localExtras = ref(page.props.value?.extras || []);

    const toasts = ref([]);
    const timers = new Map();
    const dragging = ref({ type: '', id: null });
    const modal = reactive({ open: false, type: '', mode: 'create', id: null });
    const loadingState = reactive({ modal: false, items: {} });
    const errorText = ref('');
    const newVariantOption = reactive({ title: '', active: true });
    const newVariant = reactive({ price: '', options: {}, active: true });
    const newExtra = reactive({ title: '', price: '', active: true });
    const optionEntries = ref([{ label: '', price: '' }]);
    const useTotalPriceInput = ref(false);
    const menuBasePrice = computed(() => Number(menu.value?.price || 0));
    const isSingleOptionGroup = computed(() => localVariantOptions.value.length <= 1);
    const showOptionPrices = computed(() => isSingleOptionGroup.value);

    const route = (name, params = {}, absolute = true) => {
      if (typeof globalThis.route === 'function') {
        try { const resolved = globalThis.route(name, params, absolute); if (resolved && resolved !== '#') return resolved; } catch (error) {}
      }
      const ziggy = sharedProps.value?.ziggy || {};
      const routeDef = ziggy?.routes?.[name];
      if (routeDef) {
        let uri = String(routeDef.uri || '');
        const vals = params && typeof params === 'object' ? Object.values(params) : [params];
        vals.forEach((value) => {
          if (value !== null && value !== undefined && value !== '') uri = uri.replace(/\{[^}]+\??\}/, encodeURIComponent(String(value)));
        });
        const base = String(ziggy.url || window.location.origin).replace(/\/+$/g, '');
        return `${base}/${uri.replace(/^\/+/g, '')}`;
      }
      const cleanPath = String(window.location.pathname || '').replace(/\/+$/g, '');
      const match = cleanPath.match(/^(.*)\/venues\/\d+\/menu\/\d+\/extras(?:\/.*)?$/);
      const basePrefix = match && match[1] ? match[1] : '';
      const objectParams = typeof params === 'object' && params !== null ? params : {};
      const restaurantId = restaurant.value?.id || objectParams.restaurant || '';
      const menuId = menu.value?.id || objectParams.menu || '';
      const localMap = {
        'venues.menu': `${basePrefix}/venues/${restaurantId}/menu`,
        'venues.menuItemExtras': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras`,
        'venues.menuAddVariantOption': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/add-variant-option`,
        'venues.menuUpdateVariantOption': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/update-variant-option`,
        'venues.menuDeleteVariantOption': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/delete-variant-option`,
        'venues.menuReorderVariantOption': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/reorder-variant-option`,
        'venues.menuAddVariant': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/add-variant`,
        'venues.menuUpdateVariant': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/update-variant`,
        'venues.menuDeleteVariant': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/delete-variant`,
        'venues.menuReorderVariant': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/reorder-variant`,
        'venues.menuAddExtra': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/add-extra`,
        'venues.menuUpdateExtra': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/update-extra`,
        'venues.menuDeleteExtra': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/delete-extra`,
        'venues.menuReorderExtra': `${basePrefix}/venues/${restaurantId}/menu/${menuId}/extras/reorder-extra`,
      };
      return localMap[name] || '#';
    };

    const config = () => ({ headers: { 'X-CSRF-TOKEN': csrf.value, Accept: 'application/json' } });
    const goBack = () => Inertia.visit(route('venues.menu', restaurant.value.id));
    const optionsFromText = (text) => String(text || '').split(',').map((item) => item.trim()).filter(Boolean);
    const getOptionLabels = (item) => item.options || optionsFromText(item.optionsText);
    const formatOptionPriceDisplay = (item, delta) => {
      if (delta === null || delta === undefined) return '';
      if (item?.price_input_mode === 'total') {
        const total = menuBasePrice.value + Number(delta);
        return ` (${new Intl.NumberFormat('fa-IR').format(total)} تومان)`;
      }
      const amount = Number(delta);
      if (amount === 0) return ' (۰)';
      return ` (+${new Intl.NumberFormat('fa-IR').format(amount)} تومان)`;
    };
    const deltaToDisplayPrice = (delta, useTotal) => {
      const amount = Number(delta ?? 0);
      if (useTotal) return Math.max(0, menuBasePrice.value + amount);
      return amount;
    };
    const getOptionPrice = (groupId, index) => {
      if (!showOptionPrices.value) return null;
      const variant = localVariants.value.find((v) => {
        const opts = v.options || {};
        return Object.keys(opts).length === 1 && String(opts[groupId]) === String(index);
      });
      return variant?.price ?? null;
    };
    const defaultOptionEntry = () => ({ label: '', price: '0' });
    const resetOptionEntries = () => {
      optionEntries.value = [defaultOptionEntry()];
      useTotalPriceInput.value = false;
    };
    const addOptionEntry = () => { optionEntries.value = [...optionEntries.value, defaultOptionEntry()]; };
    const removeOptionEntry = (index) => {
      if (optionEntries.value.length <= 1) return;
      optionEntries.value = optionEntries.value.filter((_, idx) => idx !== index);
    };
    const buildOptionEntriesPayload = () => optionEntries.value
      .map((entry) => ({
        label: String(entry.label || '').trim(),
        price: entry.price === '' || entry.price === null || entry.price === undefined ? null : Number(entry.price),
      }))
      .filter((entry) => entry.label);
    const entriesToOptionsText = (entries) => entries.map((entry) => entry.label).join(', ');
    const modalSubmitting = computed(() => loadingState.modal);
    const editLabel = computed(() => labels.value.edit || 'ویرایش');
    const modalTitle = computed(() => {
      if (modal.type === 'vo') return modal.mode === 'edit' ? `${editLabel.value} ${labels.value.variantOptions || ''}`.trim() : labels.value.addVariantOption;
      if (modal.type === 'v') return modal.mode === 'edit' ? `${editLabel.value} ${labels.value.variants || ''}`.trim() : labels.value.addVariant;
      if (modal.type === 'e') return modal.mode === 'edit' ? `${editLabel.value} ${labels.value.extras || ''}`.trim() : labels.value.addExtra;
      return '';
    });
    const variantValueLabel = (option, selectedIndex) => {
      const values = optionsFromText(option?.optionsText);
      const index = Number(selectedIndex);
      return values[index] || values[0] || '-';
    };
    const pushToast = (message, type = 'success') => {
      const id = Date.now() + Math.random();
      toasts.value = [...toasts.value, { id, message, type, duration: 2500 }];
      const timer = setTimeout(() => removeToast(id), 2500);
      timers.set(id, timer);
    };
    const removeToast = (id) => {
      const timer = timers.get(id);
      if (timer) clearTimeout(timer);
      timers.delete(id);
      toasts.value = toasts.value.filter((item) => item.id !== id);
    };
    const itemKey = (type, id) => `${type}-${id}`;
    const setBusy = (type, id, value) => {
      loadingState.items[itemKey(type, id)] = value;
    };
    const isBusy = (type, id) => !!loadingState.items[itemKey(type, id)];
    const onDragStart = (type, id) => { dragging.value = { type, id }; };
    const reorderById = (list, draggedId, targetId) => {
      const cloned = [...list];
      const from = cloned.findIndex((item) => item.id === draggedId);
      const to = cloned.findIndex((item) => item.id === targetId);
      if (from < 0 || to < 0 || from === to) return list;
      const [moved] = cloned.splice(from, 1);
      cloned.splice(to, 0, moved);
      return cloned;
    };

    const onDrop = async (type, targetId) => {
      if (dragging.value.type !== type || !dragging.value.id || dragging.value.id === targetId) return;
      try {
        if (type === 'vo') {
          localVariantOptions.value = reorderById(localVariantOptions.value, dragging.value.id, targetId);
          await axios.post(route('venues.menuReorderVariantOption', { restaurant: restaurant.value.id, menu: menu.value.id }), { position: localVariantOptions.value.map((item) => item.id) }, config());
        }
        if (type === 'v') {
          localVariants.value = reorderById(localVariants.value, dragging.value.id, targetId);
          await axios.post(route('venues.menuReorderVariant', { restaurant: restaurant.value.id, menu: menu.value.id }), { position: localVariants.value.map((item) => item.id) }, config());
        }
        if (type === 'e') {
          localExtras.value = reorderById(localExtras.value, dragging.value.id, targetId);
          await axios.post(route('venues.menuReorderExtra', { restaurant: restaurant.value.id, menu: menu.value.id }), { position: localExtras.value.map((item) => item.id) }, config());
        }
        pushToast(labels.value.updatedSuccessfully || 'Updated Successfully');
      } catch (error) {
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      }
      dragging.value = { type: '', id: null };
    };

    const openModal = (type, mode = 'create', item = null) => {
      errorText.value = '';
      modal.type = type;
      modal.mode = mode;
      modal.id = item?.id || null;
      modal.open = true;
      newVariantOption.title = '';
      newVariantOption.active = true;
      resetOptionEntries();
      newVariant.price = '0';
      newVariant.active = true;
      newVariant.options = {};
      localVariantOptions.value.forEach((item) => { newVariant.options[item.id] = 0; });
      newExtra.title = '';
      newExtra.price = '';
      newExtra.active = true;
      if (type === 'vo' && item) {
        newVariantOption.title = item.title || '';
        newVariantOption.active = !!item.active;
        useTotalPriceInput.value = item.price_input_mode === 'total';
        const labelsList = getOptionLabels(item);
        optionEntries.value = labelsList.length
          ? labelsList.map((label, idx) => ({
            label,
            price: deltaToDisplayPrice(getOptionPrice(item.id, idx) ?? 0, useTotalPriceInput.value),
          }))
          : [defaultOptionEntry()];
      }
      if (type === 'v' && item) {
        newVariant.price = item.price ?? '0';
        newVariant.active = !!item.active;
        localVariantOptions.value.forEach((option) => {
          newVariant.options[option.id] = item.options?.[option.id] ?? 0;
        });
      }
      if (type === 'e' && item) {
        newExtra.title = item.title || '';
        newExtra.price = item.price ?? '';
        newExtra.active = !!item.active;
      }
    };
    const closeModal = (force = false) => {
      if (modalSubmitting.value && !force) return;
      modal.open = false;
      modal.mode = 'create';
      modal.id = null;
      errorText.value = '';
    };
    const onModalOverlayChange = (open) => { if (!open) closeModal(); };
    const addVariantOption = () => openModal('vo');
    const editVariantOption = (item) => openModal('vo', 'edit', item);
    const toggleVariantOptionAvailability = async (item, active) => {
      const previous = !!item.active;
      item.active = active;
      setBusy('vo', item.id, true);
      try {
        await axios.post(route('venues.menuUpdateVariantOption', { restaurant: restaurant.value.id, menu: menu.value.id }), {
          id: item.id,
          title: item.title,
          options: item.optionsText,
          option_entries: getOptionLabels(item).map((label, idx) => ({ label, price: getOptionPrice(item.id, idx) })),
          active: active ? 1 : 0,
        }, config());
        pushToast(labels.value.updatedSuccessfully || 'Updated Successfully');
      } catch (error) {
        item.active = previous;
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      } finally {
        setBusy('vo', item.id, false);
      }
    };
    const deleteVariantOption = async (id) => {
      setBusy('vo', id, true);
      try {
        await axios.post(route('venues.menuDeleteVariantOption', { restaurant: restaurant.value.id, menu: menu.value.id }), { id }, config());
        localVariantOptions.value = localVariantOptions.value.filter((item) => item.id !== id);
        localVariants.value = localVariants.value.filter((item) => !Object.prototype.hasOwnProperty.call(item.options || {}, id));
        pushToast(labels.value.deletedSuccessfully || 'Deleted Successfully');
      } catch (error) {
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      } finally {
        setBusy('vo', id, false);
      }
    };
    const addVariant = () => openModal('v');
    const editVariant = (item) => openModal('v', 'edit', item);
    const toggleVariantAvailability = async (item, active) => {
      const previous = !!item.active;
      item.active = active;
      setBusy('v', item.id, true);
      try {
        await axios.post(route('venues.menuUpdateVariant', { restaurant: restaurant.value.id, menu: menu.value.id }), { id: item.id, options: item.options, price: item.price, active: active ? 1 : 0 }, config());
        pushToast(labels.value.updatedSuccessfully || 'Updated Successfully');
      } catch (error) {
        item.active = previous;
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      } finally {
        setBusy('v', item.id, false);
      }
    };
    const deleteVariant = async (id) => {
      setBusy('v', id, true);
      try {
        await axios.post(route('venues.menuDeleteVariant', { restaurant: restaurant.value.id, menu: menu.value.id }), { id }, config());
        localVariants.value = localVariants.value.filter((item) => item.id !== id);
        pushToast(labels.value.deletedSuccessfully || 'Deleted Successfully');
      } catch (error) {
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      } finally {
        setBusy('v', id, false);
      }
    };
    const addExtra = () => openModal('e');
    const editExtra = (item) => openModal('e', 'edit', item);
    const toggleExtraAvailability = async (item, active) => {
      const previous = !!item.active;
      item.active = active;
      setBusy('e', item.id, true);
      try {
        await axios.post(route('venues.menuUpdateExtra', { restaurant: restaurant.value.id, menu: menu.value.id }), { id: item.id, title: item.title, price: item.price, active: active ? 1 : 0 }, config());
        pushToast(labels.value.updatedSuccessfully || 'Updated Successfully');
      } catch (error) {
        item.active = previous;
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      } finally {
        setBusy('e', item.id, false);
      }
    };
    const deleteExtra = async (id) => {
      setBusy('e', id, true);
      try {
        await axios.post(route('venues.menuDeleteExtra', { restaurant: restaurant.value.id, menu: menu.value.id }), { id }, config());
        localExtras.value = localExtras.value.filter((item) => item.id !== id);
        pushToast(labels.value.deletedSuccessfully || 'Deleted Successfully');
      } catch (error) {
        pushToast(error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error', 'error');
      } finally {
        setBusy('e', id, false);
      }
    };

    const submitModal = async (event) => {
      if (event?.preventDefault) event.preventDefault();
      if (event?.stopPropagation) event.stopPropagation();
      if (loadingState.modal) return;
      errorText.value = '';
      try {
        loadingState.modal = true;
        if (modal.type === 'vo') {
          const entries = buildOptionEntriesPayload();
          if (!entries.length) {
            errorText.value = labels.value.atLeastOneOptionRequired || labels.value.variantOptionValuesHelp;
            return;
          }
          const response = await axios.post(
            route(modal.mode === 'edit' ? 'venues.menuUpdateVariantOption' : 'venues.menuAddVariantOption', { restaurant: restaurant.value.id, menu: menu.value.id }),
            {
              id: modal.id,
              title: newVariantOption.title,
              options: entriesToOptionsText(entries),
              option_entries: entries,
              price_input_mode: useTotalPriceInput.value ? 'total' : 'delta',
              active: newVariantOption.active ? 1 : 0,
            },
            config(),
          );
          if (response?.data?.item) {
            const normalized = { ...response.data.item, optionsText: (response.data.item.options || []).join(', ') };
            localVariantOptions.value = modal.mode === 'edit'
              ? localVariantOptions.value.map((item) => (item.id === modal.id ? { ...item, ...normalized } : item))
              : [...localVariantOptions.value, normalized];
          } else if (modal.mode === 'edit') {
            localVariantOptions.value = localVariantOptions.value.map((item) => (item.id === modal.id ? { ...item, title: newVariantOption.title, options: entries.map((entry) => entry.label), optionsText: entriesToOptionsText(entries), active: newVariantOption.active } : item));
          }
          if (response?.data?.variants) {
            localVariants.value = (response.data.variants || []).map((item) => ({ ...item, options: item.options || {} }));
          }
        } else if (modal.type === 'v') {
          const response = await axios.post(
            route(modal.mode === 'edit' ? 'venues.menuUpdateVariant' : 'venues.menuAddVariant', { restaurant: restaurant.value.id, menu: menu.value.id }),
            { id: modal.id, options: newVariant.options, price: newVariant.price, active: newVariant.active ? 1 : 0 },
            config(),
          );
          if (response?.data?.item) {
            const normalized = { ...response.data.item, options: response.data.item.options || {} };
            localVariants.value = modal.mode === 'edit'
              ? localVariants.value.map((item) => (item.id === modal.id ? { ...item, ...normalized } : item))
              : [...localVariants.value, normalized];
          } else if (modal.mode === 'edit') {
            localVariants.value = localVariants.value.map((item) => (item.id === modal.id ? { ...item, options: { ...newVariant.options }, price: newVariant.price, active: newVariant.active } : item));
          }
        } else if (modal.type === 'e') {
          const response = await axios.post(
            route(modal.mode === 'edit' ? 'venues.menuUpdateExtra' : 'venues.menuAddExtra', { restaurant: restaurant.value.id, menu: menu.value.id }),
            { id: modal.id, title: newExtra.title, price: newExtra.price, active: newExtra.active ? 1 : 0 },
            config(),
          );
          if (response?.data?.item) {
            localExtras.value = modal.mode === 'edit'
              ? localExtras.value.map((item) => (item.id === modal.id ? { ...item, ...response.data.item } : item))
              : [...localExtras.value, response.data.item];
          } else if (modal.mode === 'edit') {
            localExtras.value = localExtras.value.map((item) => (item.id === modal.id ? { ...item, title: newExtra.title, price: newExtra.price, active: newExtra.active } : item));
          }
        }
        loadingState.modal = false;
        closeModal(true);
        pushToast(labels.value.savedSuccessfully || 'Saved Successfully');
      } catch (error) {
        errorText.value = error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected Error';
      } finally {
        loadingState.modal = false;
      }
    };

    return { restaurant, menu, labels, localVariantOptions, localVariants, localExtras, toasts, removeToast, goBack, addVariantOption, editVariantOption, toggleVariantOptionAvailability, deleteVariantOption, addVariant, editVariant, toggleVariantAvailability, deleteVariant, addExtra, editExtra, toggleExtraAvailability, deleteExtra, onDragStart, onDrop, optionsFromText, getOptionLabels, modal, modalTitle, newVariantOption, newVariant, newExtra, optionEntries, showOptionPrices, useTotalPriceInput, formatOptionPriceDisplay, addOptionEntry, removeOptionEntry, closeModal, onModalOverlayChange, submitModal, errorText, modalSubmitting, isBusy, editLabel, variantValueLabel };
  },
};
</script>

<style scoped>
.field{display:grid;gap:.35rem}.field--compact{gap:.3rem}.field-label{font-size:.84rem;font-weight:800;color:var(--text-main,#0f172a)}.field-sub-label{font-size:.78rem;font-weight:700;color:var(--text-muted,#64748b)}.field-help{font-size:.77rem;line-height:1.65;color:var(--text-muted,#64748b)}.price-type-copy{display:grid;gap:.2rem;min-width:0;flex:1}.value-chip__price{font-style:normal;font-weight:600;margin-inline-start:.25rem;opacity:.85}.summary-list{display:flex;gap:.4rem;flex-wrap:wrap}.summary-chip{display:inline-flex;align-items:center;padding:.28rem .55rem;border-radius: 10px;background:rgba(227,38,82,.08);color:#e32652;font-size:.75rem;font-weight:700}.summary-chip--price{background:rgba(15,23,42,.06);color:var(--text-main,#0f172a)}.item-title{font-size:.92rem;color:var(--text-main,#0f172a);line-height:1.6}.row-top{display:flex;align-items:center;justify-content:space-between;gap:.8rem}.detail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.45rem}.detail-item{display:grid;gap:.18rem;padding:.45rem .55rem;border-radius: 10px;background:rgba(148,163,184,.08)}.detail-label{font-size:.72rem;font-weight:800;color:var(--text-muted,#64748b)}.detail-value{font-size:.82rem;color:var(--text-main,#0f172a);line-height:1.7;word-break:break-word}.toggle{display:inline-flex;align-items:center;gap:.45rem;cursor:pointer;white-space:nowrap}.toggle-input{position:absolute;opacity:0;pointer-events:none}.toggle-track{position:relative;display:inline-flex;width:44px;height:24px;border-radius: 10px;background:#cbd5e1;transition:background .2s ease}.toggle-thumb{position:absolute;top:3px;inset-inline-start:calc(100% - 21px);width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(15,23,42,.25);transition:inset-inline-start .2s ease}.toggle-input:checked + .toggle-track{background:#22c55e}.toggle-input:checked + .toggle-track .toggle-thumb{inset-inline-start:3px}.toggle-input:disabled + .toggle-track{opacity:.6}.toggle-switch{display:inline-flex;align-items:center;gap:.45rem;cursor:pointer}.avail-row{display:flex;align-items:center;justify-content:space-between;width:100%;padding:.65rem .75rem;border-radius: 10px;border:1px solid var(--panel-border,#dbe5f2);background:var(--btn-soft-bg,#f8fafc)}.avail-row.is-on{border-color:rgba(34,197,94,.4);background:rgba(240,253,244,.85)}.toggle-label{font-size:.84rem;font-weight:700;color:var(--text-main,#0f172a)}.value-chips{display:flex;flex-wrap:wrap;gap:.3rem}.value-chip{display:inline-flex;padding:.18rem .5rem;border-radius: 10px;background:rgba(227,38,82,.1);color:#e32652;font-size:.72rem;font-weight:700}.detail-item--full{grid-column:1/-1}.option-builder{display:grid;gap:.45rem;margin-top:.25rem}.option-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.4rem;align-items:start}.option-row:has(.price-field--compact){grid-template-columns:minmax(0,1fr) minmax(120px,.9fr) auto}.row-remove{width:36px;height:36px;border-radius: 10px;border:1px solid var(--panel-border,#dbe5f2);background:var(--panel-bg,#fff);color:var(--text-muted,#64748b);cursor:pointer;display:grid;place-items:center}.row-remove:disabled{opacity:.35;cursor:not-allowed}.row-add{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;padding:.5rem .75rem;border-radius: 10px;border:1px dashed var(--panel-border,#dbe5f2);background:transparent;color:#e32652;font:inherit;font-size:.8rem;font-weight:700;cursor:pointer}.price-field--compact{min-width:0}
.extras-page{display:grid;gap:1rem}.box{padding:1.5rem !important}.head{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;background:radial-gradient(circle at 80% 10%,rgba(227,38,82,.2),transparent 40%),radial-gradient(circle at 20% 100%,rgba(34,197,94,.15),transparent 35%),var(--panel-bg,#fff);border-radius: 10px;padding:1.1rem 1.15rem}.head-copy{display:grid;gap:.45rem}.head h1{margin:0;font-size:1.15rem}.head p{margin:0;color:var(--text-muted,#64748b)}.head-badges,.guide-steps{display:flex;gap:.45rem;flex-wrap:wrap}.badge{display:inline-flex;align-items:center;padding:.3rem .65rem;border-radius: 10px;background:rgba(15,23,42,.06);color:var(--text-muted,#475569);font-size:.78rem;font-weight:700}.badge--info{background:rgba(227,38,82,.14);color:#e32652}.guide-card{display:grid;gap:.8rem;padding:1rem 1.1rem;border:1px solid rgba(227,38,82,.12);border-radius: 10px;background:linear-gradient(130deg,rgba(248,250,252,.52),rgba(227,38,82,.3))}.guide-copy{display:grid;gap:.3rem}.guide-copy strong{font-size:.96rem}.guide-copy p{margin:0;color:var(--text-muted,#64748b);line-height:1.7}.guide-steps span{padding:.45rem .7rem;border-radius: 10px;background:#fff;border:1px solid rgba(148,163,184,.25);font-size:.82rem;font-weight:700;color:#0f172a}.grid{display:grid;gap:1rem}.box{display:grid;gap:.8rem;padding:.2rem}.box-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.8rem}.box-head h3{margin:0 0 .2rem}.box-note{margin:0;color:var(--text-muted,#64748b);font-size:.84rem;line-height:1.6}.list{display:grid;gap:.65rem}.row{display:flex;align-items:flex-start;gap:.9rem;justify-content:space-between;border:1px solid var(--panel-border,#dbe5f2);border-radius: 10px;padding:.8rem;background:linear-gradient(180deg,rgba(255,255,255,.96),rgba(248,250,252,.98));box-shadow:0 8px 22px rgba(15,23,42,.05)}.row.is-busy{opacity:.78}.main{display:grid;gap:.55rem;flex:1;min-width:0}.actions{display:flex;gap:.45rem;align-items:center;flex-wrap:wrap}.action-btn{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;min-width:44px;height:36px;padding:0 .75rem;border-radius: 10px;border:1px solid transparent;font:inherit;font-weight:700;cursor:pointer;transition:transform .15s ease,box-shadow .2s ease,opacity .2s ease}.action-btn:hover{transform:translateY(-1px)}.action-btn:disabled{cursor:wait;opacity:.7;transform:none;box-shadow:none}.action-btn--edit{background:linear-gradient(135deg,#e83d64,#e32652);color:#fff;box-shadow:0 8px 18px rgba(227,38,82,.22)}.action-btn--delete{background:#fff5f5;border-color:#fecaca;color:#b91c1c}.switch{font-size:.82rem}.price-field{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:.45rem}.price-field span{color:#e83d64;font-size:.82rem;white-space:nowrap}.empty{margin:0;color:var(--text-muted,#64748b);font-size:.84rem;line-height:1.7;padding:.2rem 0}.modal-overlay{position:fixed;inset:0;background:linear-gradient(130deg,rgba(248,250,252,.52),rgba(227,38,82,.30));backdrop-filter:blur(7px) saturate(112%);-webkit-backdrop-filter:blur(7px) saturate(112%);z-index:1100;display:grid;place-items:center;padding:1rem}.modal-card{width:min(100%,500px);display:grid;gap:.7rem;background:color-mix(in srgb,var(--panel-bg,#fff) 92%,#fff);border:1px solid rgba(255,255,255,.65);box-shadow:0 16px 38px rgba(15,23,42,.12)}.modal-title{color:var(--text-main, #1D1D1D);margin:0 auto}.modal-form{display:grid;gap:.55rem}.modal-actions{display:flex;justify-content:flex-end;gap:.4rem}.error{margin:0;color:#b91c1c;font-size:.82rem}.spin{animation:spin .9s linear infinite}.fade-enter-active,.fade-leave-active{transition:opacity .18s ease}.fade-enter-from,.fade-leave-to{opacity:0}.app-shell[data-theme='dark'] .badge{background:rgba(148,163,184,.14);color:#cbd5e1}.app-shell[data-theme='dark'] .badge--info{background:rgba(227,38,82,.18);color:#f2a3b5}.app-shell[data-theme='dark'] .guide-card{background:linear-gradient(140deg,rgba(15,23,42,.38),rgba(30,41,59,.3));border-color:rgba(242,163,181,.16)}.app-shell[data-theme='dark'] .guide-copy p,.app-shell[data-theme='dark'] .box-note,.app-shell[data-theme='dark'] .empty,.app-shell[data-theme='dark'] .field-help,.app-shell[data-theme='dark'] .field-sub-label,.app-shell[data-theme='dark'] .detail-label{color:#94a3b8}.app-shell[data-theme='dark'] .guide-steps span{background:linear-gradient(140deg,rgba(15,23,42,.38),rgba(30,41,59,.3));border-color:#334155;color:#e2e8f0}.app-shell[data-theme='dark'] .row{background:linear-gradient(180deg,rgba(128, 128, 128, 0.07),rgba(15,23,42,.03));box-shadow:0 12px 30px rgba(0,0,0,.22)}.app-shell[data-theme='dark'] .detail-item{background:rgba(148,163,184,.08)}.app-shell[data-theme='dark'] .action-btn--delete{background:rgba(127,29,29,.2);border-color:rgba(248,113,113,.28);color:#fca5a5}.app-shell[data-theme='dark'] .summary-chip{background:rgba(227,38,82,.16);color:#f2a3b5}.app-shell[data-theme='dark'] .summary-chip--price{background:rgba(148,163,184,.14);color:#e2e8f0}.app-shell[data-theme='dark'] .toggle-track{background:#475569}.app-shell[data-theme='dark'] .toggle-input:checked + .toggle-track{background:#22c55e}.app-shell[data-theme='dark'] .modal-overlay{background:linear-gradient(140deg,rgba(15,23,42,.38),rgba(30,41,59,.30));backdrop-filter:blur(7px) saturate(108%);-webkit-backdrop-filter:blur(7px) saturate(108%)}.app-shell[data-theme='dark'] .modal-card{background:color-mix(in srgb,var(--panel-bg,#0f172a) 101%,#334155);border-color:rgba(148,163,184,.42);box-shadow:0 20px 46px rgba(0,0,0,.34)}.app-shell[data-theme='dark'] .price-field span,.app-shell[data-theme='dark'] .item-title,.app-shell[data-theme='dark'] .detail-value,.app-shell[data-theme='dark'] .toggle-label{color:rgba(227, 38, 82, 0.25)}@keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}@media (max-width:720px){.head,.box-head{grid-template-columns:minmax(0,1fr);display:grid}.row{display:grid;grid-template-columns:minmax(0,1fr)}.row-top{display:grid;gap:.55rem}.actions{justify-content:stretch}.action-btn{flex:1}.guide-steps{display:grid;grid-template-columns:1fr}}
</style>
