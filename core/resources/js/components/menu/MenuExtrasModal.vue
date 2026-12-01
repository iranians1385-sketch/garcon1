<template>
  <Teleport to="body">
    <Transition name="mem-fade">
      <div v-if="open" class="panel-modal-overlay panel-modal-overlay--sheet mem-overlay" dir="rtl" :data-theme="theme" @click.self="close">
        <Transition name="mem-slide">
          <div v-if="open" class="mem-sheet" role="dialog" aria-modal="true" :aria-label="menuName">
            <header class="mem-head">
              <div class="mem-head__copy">
                <span class="mem-head__eyebrow">{{ labels.manageMenuSetup || 'تنظیمات منو' }}</span>
                <h2 class="mem-head__title">{{ menuName }}</h2>
              </div>
              <button type="button" class="mem-close" aria-label="بستن" @click="close">
                <i class="bx bx-x"></i>
              </button>
            </header>

            <nav class="mem-tabs">
              <button type="button" class="mem-tab" :class="{ 'is-active': activeTab === 'variants' }" @click="activeTab = 'variants'">
                {{ labels.tabVariants || labels.variants || 'متغیرها' }}
              </button>
              <button type="button" class="mem-tab" :class="{ 'is-active': activeTab === 'extras' }" @click="activeTab = 'extras'">
                {{ labels.tabExtras || labels.extras || 'اضافات' }}
              </button>
            </nav>

            <div class="mem-body">
              <div v-if="loading && !hasContent" class="mem-loading">
                <i class="bx bx-loader-alt mem-spin"></i>
                <span>{{ labels.loading || 'در حال بارگذاری…' }}</span>
              </div>

              <template v-else>
                <p v-if="refreshing" class="mem-refresh-hint">
                  <i class="bx bx-loader-alt mem-spin"></i>
                  <span>{{ labels.loading || 'در حال بروزرسانی…' }}</span>
                </p>
                <section v-show="activeTab === 'variants'" class="mem-section mem-section--required">
                  <div class="mem-section__head">
                    <div class="mem-section__title-wrap">
                      <h3 class="mem-section__title">{{ labels.requiredVariants || labels.variants || 'متغیرها' }}</h3>
                      <span class="mem-badge mem-badge--required">{{ labels.requiredBadge || 'الزامی' }}</span>
                    </div>
                    <button type="button" class="mem-section__add" :disabled="modalSubmitting" @click="openFormModal('vo')">
                      <i class="bx bx-plus"></i>
                      <span>{{ labels.addVariantOption }}</span>
                    </button>
                  </div>
                  <p class="mem-hint">{{ labels.requiredVariantsHelp || labels.variantOptionsHelp }}</p>

                  <div class="mem-list">
                    <article
                      v-for="item in localVariantOptions"
                      :key="`vo-${item.id}`"
                      class="mem-card"
                      :class="{ 'is-busy': isBusy('vo', item.id) }"
                      draggable="true"
                      @dragstart="onDragStart('vo', item.id)"
                      @dragover.prevent
                      @drop="onDrop('vo', item.id)"
                    >
                      <div class="mem-card__drag"><i class="bx bx-menu"></i></div>
                      <div class="mem-card__main mem-card__main--variant">
                        <strong class="mem-card__title">{{ item.title }}</strong>
                        <div class="mem-card__status">
                          <div class="mem-toggle-wrap" :class="{ 'is-on': !!item.active }">
                            <span class="mem-toggle-label">{{ item.active ? labels.available : labels.notAvailable }}</span>
                            <label class="mem-toggle">
                              <input
                                class="mem-toggle__input"
                                type="checkbox"
                                role="switch"
                                :aria-checked="!!item.active"
                                :checked="!!item.active"
                                :disabled="isBusy('vo', item.id)"
                                @change="toggleVariantOptionAvailability(item, $event.target.checked)"
                              />
                              <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                            </label>
                          </div>
                        </div>
                        <div class="mem-chips">
                          <span
                            v-for="(val, idx) in getOptionLabels(item)"
                            :key="idx"
                            class="mem-chip"
                            :class="{
                              'mem-chip--priced': showOptionPrices && getOptionPrice(item.id, idx) !== null,
                              'mem-chip--default': Number(item.default_option_index ?? 0) === idx,
                            }"
                          >
                            {{ val }}
                            <em v-if="Number(item.default_option_index ?? 0) === idx">{{ labels.defaultOptionLabel || 'پیش‌فرض' }}</em>
                            <em v-if="showOptionPrices && getOptionPrice(item.id, idx) !== null">{{ formatOptionPriceDisplay(item, getOptionPrice(item.id, idx)) }}</em>
                          </span>
                        </div>
                      </div>
                      <div class="mem-card__actions">
                        <button type="button" class="mem-icon-btn" :disabled="isBusy('vo', item.id)" @click="editVariantOption(item)">
                          <i class="bx bx-edit-alt"></i>
                        </button>
                        <button type="button" class="mem-icon-btn mem-icon-btn--danger" :disabled="isBusy('vo', item.id)" @click="deleteVariantOption(item.id)">
                          <i class="bx bx-trash"></i>
                        </button>
                      </div>
                    </article>
                    <div v-if="!localVariantOptions.length" class="mem-empty">
                      <i class="bx bx-list-ul"></i>
                      <p>{{ labels.noItems }}</p>
                      <small>{{ labels.variantOptionsHelp }}</small>
                    </div>
                  </div>
                </section>

                <section v-show="activeTab === 'extras'" class="mem-section mem-section--optional">
                  <div class="mem-section__head">
                    <div class="mem-section__title-wrap">
                      <h3 class="mem-section__title">{{ labels.optionalExtras || labels.extras || 'اضافات' }}</h3>
                      <span class="mem-badge mem-badge--optional">{{ labels.optionalBadge || 'اختیاری' }}</span>
                    </div>
                    <div class="mem-section__actions">
                      <button type="button" class="mem-section__add mem-section__add--ghost" :disabled="modalSubmitting" @click="openExtraGroupForm()">
                        <i class="bx bx-folder-plus"></i>
                        <span>{{ labels.addExtraGroup || 'افزودن گروه' }}</span>
                      </button>
                      <button type="button" class="mem-section__add" :disabled="modalSubmitting" @click="openFormModal('e')">
                        <i class="bx bx-plus"></i>
                        <span>{{ labels.addExtra }}</span>
                      </button>
                    </div>
                  </div>
                  <p class="mem-hint">{{ labels.optionalExtrasHelp || labels.extrasHelp }}</p>

                  <div v-for="group in localExtraGroups" :key="`eg-${group.id}`" class="mem-extra-group">
                    <div class="mem-extra-group__head">
                      <strong>{{ group.title }}</strong>
                      <div class="mem-extra-group__actions">
                        <button type="button" class="mem-icon-btn" @click="openExtraGroupForm(group)"><i class="bx bx-edit-alt"></i></button>
                        <button type="button" class="mem-icon-btn mem-icon-btn--danger" @click="deleteExtraGroup(group.id)"><i class="bx bx-trash"></i></button>
                        <button type="button" class="mem-section__add mem-section__add--compact" @click="openFormModal('e', 'create', null, group.id)">
                          <i class="bx bx-plus"></i>
                          <span>{{ labels.addExtraToGroup || 'افزودن' }}</span>
                        </button>
                      </div>
                    </div>
                    <div class="mem-list">
                      <article
                        v-for="item in extrasForGroup(group.id)"
                        :key="`e-${item.id}`"
                        class="mem-card mem-card--extra"
                        :class="{ 'is-busy': isBusy('e', item.id) }"
                        draggable="true"
                        @dragstart="onDragStart('e', item.id)"
                        @dragover.prevent
                        @drop="onDrop('e', item.id)"
                      >
                        <div class="mem-card__drag"><i class="bx bx-menu"></i></div>
                        <div class="mem-card__main">
                          <div class="mem-card__top">
                            <strong>{{ item.title }}</strong>
                            <div class="mem-toggle-wrap" :class="{ 'is-on': !!item.active }">
                              <span class="mem-toggle-label">{{ item.active ? labels.available : labels.notAvailable }}</span>
                              <label class="mem-toggle">
                                <input
                                  class="mem-toggle__input"
                                  type="checkbox"
                                  role="switch"
                                  :checked="!!item.active"
                                  :disabled="isBusy('e', item.id)"
                                  @change="toggleExtraAvailability(item, $event.target.checked)"
                                />
                                <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                              </label>
                            </div>
                          </div>
                          <div class="mem-inline-price">
                            <UiInput
                              :model-value="String(item.price ?? '')"
                              type="number"
                              step="0.01"
                              :placeholder="labels.extraPricePlaceholder"
                              :disabled="isBusy('e', item.id)"
                              @change="updateExtraPriceInline(item, $event.target.value)"
                            />
                            <span>{{ labels.tomman || 'تومان' }}</span>
                          </div>
                        </div>
                        <div class="mem-card__actions">
                          <button type="button" class="mem-icon-btn" :disabled="isBusy('e', item.id)" @click="editExtra(item)">
                            <i class="bx bx-edit-alt"></i>
                          </button>
                          <button type="button" class="mem-icon-btn mem-icon-btn--danger" :disabled="isBusy('e', item.id)" @click="deleteExtra(item.id)">
                            <i class="bx bx-trash"></i>
                          </button>
                        </div>
                      </article>
                      <div v-if="!extrasForGroup(group.id).length" class="mem-empty mem-empty--compact">
                        <p>{{ labels.noItems }}</p>
                      </div>
                    </div>
                  </div>

                  <div v-if="ungroupedExtras.length || !localExtraGroups.length" class="mem-extra-group">
                    <div class="mem-extra-group__head">
                      <strong>{{ labels.otherExtras || 'سایر اضافات' }}</strong>
                      <button v-if="!localExtraGroups.length" type="button" class="mem-section__add mem-section__add--compact" @click="openFormModal('e')">
                        <i class="bx bx-plus"></i>
                        <span>{{ labels.addExtra }}</span>
                      </button>
                    </div>
                    <div class="mem-list">
                      <article
                        v-for="item in ungroupedExtras"
                        :key="`e-${item.id}`"
                        class="mem-card mem-card--extra"
                        :class="{ 'is-busy': isBusy('e', item.id) }"
                        draggable="true"
                        @dragstart="onDragStart('e', item.id)"
                        @dragover.prevent
                        @drop="onDrop('e', item.id)"
                      >
                        <div class="mem-card__drag"><i class="bx bx-menu"></i></div>
                        <div class="mem-card__main">
                          <div class="mem-card__top">
                            <strong>{{ item.title }}</strong>
                            <div class="mem-toggle-wrap" :class="{ 'is-on': !!item.active }">
                              <span class="mem-toggle-label">{{ item.active ? labels.available : labels.notAvailable }}</span>
                              <label class="mem-toggle">
                                <input
                                  class="mem-toggle__input"
                                  type="checkbox"
                                  role="switch"
                                  :checked="!!item.active"
                                  :disabled="isBusy('e', item.id)"
                                  @change="toggleExtraAvailability(item, $event.target.checked)"
                                />
                                <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                              </label>
                            </div>
                          </div>
                          <div class="mem-inline-price">
                            <UiInput
                              :model-value="String(item.price ?? '')"
                              type="number"
                              step="0.01"
                              :placeholder="labels.extraPricePlaceholder"
                              :disabled="isBusy('e', item.id)"
                              @change="updateExtraPriceInline(item, $event.target.value)"
                            />
                            <span>{{ labels.tomman || 'تومان' }}</span>
                          </div>
                        </div>
                        <div class="mem-card__actions">
                          <button type="button" class="mem-icon-btn" :disabled="isBusy('e', item.id)" @click="editExtra(item)">
                            <i class="bx bx-edit-alt"></i>
                          </button>
                          <button type="button" class="mem-icon-btn mem-icon-btn--danger" :disabled="isBusy('e', item.id)" @click="deleteExtra(item.id)">
                            <i class="bx bx-trash"></i>
                          </button>
                        </div>
                      </article>
                      <div v-if="!ungroupedExtras.length && localExtraGroups.length" class="mem-empty mem-empty--compact">
                        <p>{{ labels.noItems }}</p>
                      </div>
                    </div>
                  </div>
                </section>
              </template>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>

    <Transition name="mem-fade">
      <div v-if="formModal.open" class="panel-modal-overlay panel-modal-overlay--center mem-form-overlay" dir="rtl" :data-theme="theme" @click.self="closeFormModal">
        <Transition name="mem-pop">
          <div v-if="formModal.open" class="mem-form-card">
            <h3 class="mem-form-title">{{ formModalTitle }}</h3>
            <form class="mem-form" @submit.prevent="submitFormModal">
              <template v-if="formModal.type === 'vo'">
                <label class="mem-field">
                  <span>{{ labels.variantOptionTitleLabel }}</span>
                  <UiInput v-model="newVariantOption.title" :placeholder="labels.variantOptionTitlePlaceholder" required />
                  <small>{{ labels.variantOptionTitleHelp }}</small>
                </label>
                <div class="mem-field">
                  <span>{{ labels.variantOptionValuesLabel }}</span>
                  <label class="mem-avail-row mem-avail-row--compact" :class="{ 'is-on': useTotalPriceInput }">
                    <div class="mem-price-type-copy">
                      <span class="mem-avail-row__label">{{ labels.variantOptionUseTotalPrice || 'ورود قیمت کل' }}</span>
                      <small>{{ labels.variantOptionUseTotalPriceHelp || 'مناسب مجموعه‌ها — قیمت نهایی را بزنید؛ اختلاف با قیمت پایه خودکار محاسبه می‌شود.' }}</small>
                    </div>
                    <input v-model="useTotalPriceInput" type="checkbox" class="mem-toggle__input" role="switch" :aria-checked="useTotalPriceInput" />
                    <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                  </label>
                  <small>{{ useTotalPriceInput ? (labels.optionTotalPriceHelp || 'قیمت نهایی این گزینه را وارد کنید؛ مبلغ اضافه نسبت به قیمت پایه خودکار محاسبه می‌شود.') : (labels.optionDeltaPriceHelp || 'مبلغ اضافه بر قیمت پایه (۰ یعنی بدون تغییر)') }}</small>
                  <div class="mem-option-builder">
                    <div v-for="(entry, idx) in optionEntries" :key="`opt-${idx}`" class="mem-option-row">
                      <button
                        type="button"
                        class="mem-default-btn"
                        :class="{ 'is-active': defaultOptionIndex === idx }"
                        :title="labels.defaultOptionLabel || 'پیش‌فرض'"
                        @click="defaultOptionIndex = idx"
                      >
                        <i class="bx" :class="defaultOptionIndex === idx ? 'bxs-star' : 'bx-star'"></i>
                      </button>
                      <UiInput
                        v-model="entry.label"
                        :placeholder="labels.optionNamePlaceholder"
                        class="mem-option-row__name"
                      />
                      <div v-if="showOptionPrices" class="mem-price-input mem-price-input--compact">
                        <UiInput
                          v-model="entry.price"
                          type="number"
                          step="0.01"
                          :placeholder="useTotalPriceInput ? (labels.optionTotalPricePlaceholder || 'قیمت کل') : (labels.optionDeltaPricePlaceholder || labels.optionPricePlaceholder)"
                        />
                        <span>{{ useTotalPriceInput ? (labels.tomman || 'تومان') : `+${labels.tomman || 'تومان'}` }}</span>
                      </div>
                      <button
                        type="button"
                        class="mem-row-remove"
                        :disabled="optionEntries.length <= 1"
                        :aria-label="labels.delete"
                        @click="removeOptionEntry(idx)"
                      >
                        <i class="bx bx-x"></i>
                      </button>
                    </div>
                    <button type="button" class="mem-row-add" @click="addOptionEntry">
                      <i class="bx bx-plus"></i>
                      <span>{{ labels.addOptionRow }}</span>
                    </button>
                  </div>
                </div>
                <label class="mem-avail-row" :class="{ 'is-on': newVariantOption.active }">
                  <span class="mem-avail-row__label">{{ labels.available }}</span>
                  <input v-model="newVariantOption.active" type="checkbox" class="mem-toggle__input" role="switch" :aria-checked="newVariantOption.active" />
                  <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                </label>
              </template>

              <template v-else-if="formModal.type === 'eg'">
                <label class="mem-field">
                  <span>{{ labels.extraGroupTitleLabel || 'عنوان گروه' }}</span>
                  <UiInput v-model="newExtraGroup.title" :placeholder="labels.extraGroupTitlePlaceholder || 'مثال: پنیر'" required />
                </label>
                <label class="mem-avail-row" :class="{ 'is-on': newExtraGroup.active }">
                  <span class="mem-avail-row__label">{{ labels.available }}</span>
                  <input v-model="newExtraGroup.active" type="checkbox" class="mem-toggle__input" role="switch" />
                  <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                </label>
              </template>

              <template v-else-if="formModal.type === 'e'">
                <label class="mem-field">
                  <span>{{ labels.extraTitleLabel }}</span>
                  <UiInput v-model="newExtra.title" :placeholder="labels.extraTitlePlaceholder" required autofocus />
                  <small>{{ labels.extraTitleHelp }}</small>
                </label>
                <label class="mem-field">
                  <span>{{ labels.extraPriceLabel }}</span>
                  <div class="mem-price-input">
                    <UiInput v-model="newExtra.price" type="number" step="0.01" :placeholder="labels.extraPricePlaceholder" required />
                    <span>تومان</span>
                  </div>
                  <small>{{ labels.extraPriceHelp }}</small>
                </label>
                <label class="mem-avail-row" :class="{ 'is-on': newExtra.active }">
                  <span class="mem-avail-row__label">{{ labels.available }}</span>
                  <input v-model="newExtra.active" type="checkbox" class="mem-toggle__input" role="switch" :aria-checked="newExtra.active" />
                  <span class="mem-toggle__track"><span class="mem-toggle__thumb"></span></span>
                </label>
              </template>

              <p v-if="errorText" class="mem-error">{{ errorText }}</p>
              <div class="mem-form-actions">
                <UiButton type="submit" :disabled="modalSubmitting">
                  <i v-if="modalSubmitting" class="bx bx-loader-alt mem-spin"></i>
                  <span>{{ modalSubmitting ? labels.saving : labels.save }}</span>
                </UiButton>
                <UiButton ghost type="button" :disabled="modalSubmitting" @click="closeFormModal">{{ labels.cancel || 'انصراف' }}</UiButton>
              </div>
            </form>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import axios from 'axios';
import { computed, reactive, ref, watch, toRef } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';
import { useMenuExtrasCache } from '../../composables/useMenuExtrasCache';
import UiButton from '../ui/UiButton.vue';
import UiInput from '../ui/UiInput.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  restaurantId: { type: [Number, String], required: true },
  menuItem: { type: Object, default: null },
  labels: { type: Object, default: () => ({}) },
  csrf: { type: String, default: '' },
  route: { type: Function, required: true },
});

const emit = defineEmits(['close', 'toast']);

const openRef = toRef(props, 'open');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const { getCached, setCached, invalidateCached } = useMenuExtrasCache();

const loading = ref(false);
const refreshing = ref(false);
const activeTab = ref('variants');
const menuBasePrice = ref(0);
const variantPricingMode = ref('single');
const localVariantOptions = ref([]);
const localVariants = ref([]);
const localExtras = ref([]);
const localExtraGroups = ref([]);
const dragging = ref({ type: '', id: null });
const formModal = reactive({ open: false, type: '', mode: 'create', id: null });
const loadingState = reactive({ modal: false, items: {} });
const errorText = ref('');
const newVariantOption = reactive({ title: '', active: true });
const newExtra = reactive({ title: '', price: '', active: true, extra_group_id: null });
const newExtraGroup = reactive({ title: '', active: true });
const optionEntries = ref([{ label: '', price: '' }]);
const defaultOptionIndex = ref(0);
const useTotalPriceInput = ref(false);
let skipPriceModeWatch = false;

watch(useTotalPriceInput, (useTotal) => {
  if (skipPriceModeWatch || formModal.type !== 'vo' || !formModal.open) return;
  optionEntries.value = optionEntries.value.map((entry) => {
    const current = Number(entry.price || 0);
    if (Number.isNaN(current)) return entry;
    return {
      ...entry,
      price: useTotal
        ? Math.max(0, menuBasePrice.value + current)
        : Math.max(0, current - menuBasePrice.value),
    };
  });
});

const menuId = computed(() => props.menuItem?.id ?? null);
const menuName = computed(() => props.menuItem?.name || '');
const hasContent = computed(() => (
  localVariantOptions.value.length > 0
  || localExtras.value.length > 0
  || localExtraGroups.value.length > 0
));
const modalSubmitting = computed(() => loadingState.modal);
const editLabel = computed(() => props.labels.edit || 'ویرایش');
const isMultiGroup = computed(() => localVariantOptions.value.length > 1);
const isAdditiveMode = computed(() => true);
const showOptionPrices = computed(() => true);

const ungroupedExtras = computed(() => localExtras.value.filter((item) => !item.extra_group_id));
const extrasForGroup = (groupId) => localExtras.value.filter((item) => Number(item.extra_group_id) === Number(groupId));

const formModalTitle = computed(() => {
  if (formModal.type === 'vo') {
    return formModal.mode === 'edit'
      ? `${editLabel.value} ${props.labels.requiredVariants || props.labels.variantOptions || ''}`.trim()
      : props.labels.addVariantOption;
  }
  if (formModal.type === 'eg') {
    return formModal.mode === 'edit'
      ? `${editLabel.value} ${props.labels.extraGroupTitleLabel || 'گروه'}`.trim()
      : (props.labels.addExtraGroup || 'افزودن گروه');
  }
  if (formModal.type === 'e') {
    return formModal.mode === 'edit'
      ? `${editLabel.value} ${props.labels.optionalExtras || props.labels.extras || ''}`.trim()
      : props.labels.addExtra;
  }
  return '';
});

const config = () => ({ headers: { 'X-CSRF-TOKEN': props.csrf, Accept: 'application/json' } });
const getOptionLabels = (item) => item.options || optionsFromText(item.optionsText);
const optionsFromText = (text) => String(text || '').split(',').map((item) => item.trim()).filter(Boolean);
const getOptionPrice = (groupId, index) => {
  if (isMultiGroup.value) {
    const group = localVariantOptions.value.find((item) => Number(item.id) === Number(groupId));
    const prices = group?.option_prices || [];
    const value = prices[index];
    return value === null || value === undefined ? 0 : value;
  }

  const variant = localVariants.value.find((v) => {
    const opts = v.options || {};
    const keys = Object.keys(opts);
    return keys.length === 1 && String(opts[groupId]) === String(index);
  });
  return variant?.price ?? null;
};
const formatPrice = (value) => {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '-';
  return `${new Intl.NumberFormat('fa-IR').format(Number(value))} تومان`;
};
const formatDeltaPrice = (value) => {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '-';
  const amount = Number(value);
  if (amount === 0) return '۰';
  return `+${new Intl.NumberFormat('fa-IR').format(amount)} تومان`;
};
const formatOptionPriceDisplay = (item, delta) => {
  if (delta === null || delta === undefined) return '-';
  if (item?.price_input_mode === 'total') {
    return formatPrice(menuBasePrice.value + Number(delta));
  }
  return formatDeltaPrice(delta);
};
const deltaToDisplayPrice = (delta, useTotal) => {
  const amount = Number(delta ?? 0);
  if (useTotal) {
    return Math.max(0, menuBasePrice.value + amount);
  }
  return amount;
};

const pushToast = (message, type = 'success') => emit('toast', { message, type });

const defaultOptionEntry = () => ({
  label: '',
  price: '0',
});
const resetOptionEntries = () => {
  optionEntries.value = [defaultOptionEntry()];
  defaultOptionIndex.value = 0;
  useTotalPriceInput.value = false;
};
const addOptionEntry = () => {
  optionEntries.value = [...optionEntries.value, defaultOptionEntry()];
};
const removeOptionEntry = (index) => {
  if (optionEntries.value.length <= 1) return;
  optionEntries.value = optionEntries.value.filter((_, idx) => idx !== index);
  if (defaultOptionIndex.value === index) {
    defaultOptionIndex.value = 0;
  } else if (defaultOptionIndex.value > index) {
    defaultOptionIndex.value -= 1;
  }
};
const buildOptionEntriesPayload = () => optionEntries.value
  .map((entry) => ({
    label: String(entry.label || '').trim(),
    price: entry.price === '' || entry.price === null || entry.price === undefined ? null : Number(entry.price),
  }))
  .filter((entry) => entry.label);
const entriesToOptionsText = (entries) => entries.map((entry) => entry.label).join(', ');

const resetFormState = () => {
  newVariantOption.title = '';
  newVariantOption.active = true;
  resetOptionEntries();
  newExtra.title = '';
  newExtra.price = '';
  newExtra.active = true;
  newExtra.extra_group_id = null;
  newExtraGroup.title = '';
  newExtraGroup.active = true;
};

const applyPayload = (data = {}) => {
  localVariantOptions.value = (data.variantOptions || []).map((item) => ({
    ...item,
    optionsText: (item.options || []).join(', '),
    option_prices: item.option_prices || [],
    price_input_mode: item.price_input_mode === 'total' ? 'total' : 'delta',
    default_option_index: Number(item.default_option_index ?? 0),
  }));
  localVariants.value = (data.variants || []).map((item) => ({ ...item, options: item.options || {} }));
  localExtras.value = data.extras || [];
  localExtraGroups.value = data.extraGroups || [];
  variantPricingMode.value = data.menu?.variant_pricing_mode || 'single';
  menuBasePrice.value = Number(data.menu?.price || props.menuItem?.price || 0);
};

const snapshotPayload = () => ({
  variantOptions: localVariantOptions.value.map((item) => ({
    id: item.id,
    title: item.title,
    options: getOptionLabels(item),
    option_prices: item.option_prices || [],
    price_input_mode: item.price_input_mode === 'total' ? 'total' : 'delta',
    default_option_index: item.default_option_index ?? 0,
    active: item.active,
  })),
  variants: localVariants.value,
  extras: localExtras.value,
  extraGroups: localExtraGroups.value,
  menu: {
    id: menuId.value,
    price: menuBasePrice.value,
    variant_pricing_mode: variantPricingMode.value,
  },
});

const fetchExtrasPayload = async () => {
  const response = await axios.get(
    props.route('venues.menuItemExtras', { restaurant: props.restaurantId, menu: menuId.value }),
    config(),
  );
  return response.data || {};
};

const loadData = async ({ force = false, background = false } = {}) => {
  if (!menuId.value) return;

  const cached = getCached(menuId.value);
  if (cached && !force) {
    applyPayload(cached);
    return;
  }

  if (cached) {
    applyPayload(cached);
    refreshing.value = true;
  } else if (!background) {
    loading.value = true;
  } else {
    refreshing.value = true;
  }

  try {
    const data = await fetchExtrasPayload();
    applyPayload(data);
    setCached(menuId.value, data);
  } catch (error) {
    if (!cached) {
      pushToast(error?.response?.data?.message || props.labels.unexpectedError || 'خطا', 'error');
    }
  } finally {
    loading.value = false;
    refreshing.value = false;
  }
};

const close = () => {
  if (formModal.open) return;
  emit('close');
};

const itemKey = (type, id) => `${type}-${id}`;
const setBusy = (type, id, value) => { loadingState.items[itemKey(type, id)] = value; };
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
  const routeMap = {
    vo: 'venues.menuReorderVariantOption',
    v: 'venues.menuReorderVariant',
    e: 'venues.menuReorderExtra',
  };
  const listMap = { vo: localVariantOptions, v: localVariants, e: localExtras };
  try {
    listMap[type].value = reorderById(listMap[type].value, dragging.value.id, targetId);
    await axios.post(
      props.route(routeMap[type], { restaurant: props.restaurantId, menu: menuId.value }),
      { position: listMap[type].value.map((item) => item.id) },
      config(),
    );
    pushToast(props.labels.updatedSuccessfully);
  } catch (error) {
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
    loadData();
  }
  dragging.value = { type: '', id: null };
};

const openFormModal = (type, mode = 'create', item = null, groupId = null) => {
  errorText.value = '';
  formModal.type = type;
  formModal.mode = mode;
  formModal.id = item?.id || null;
  formModal.open = true;
  resetFormState();
  if (type === 'vo' && item) {
    newVariantOption.title = item.title || '';
    newVariantOption.active = !!item.active;
    defaultOptionIndex.value = Number(item.default_option_index ?? 0);
    skipPriceModeWatch = true;
    useTotalPriceInput.value = item.price_input_mode === 'total';
    const labels = getOptionLabels(item);
    optionEntries.value = labels.length
      ? labels.map((label, idx) => {
        const delta = isMultiGroup.value
          ? (item.option_prices?.[idx] ?? 0)
          : (getOptionPrice(item.id, idx) ?? 0);
        return {
          label,
          price: deltaToDisplayPrice(delta, useTotalPriceInput.value),
        };
      })
      : [defaultOptionEntry()];
    skipPriceModeWatch = false;
  }
  if (type === 'e') {
    if (item) {
      newExtra.title = item.title || '';
      newExtra.price = item.price ?? '';
      newExtra.active = !!item.active;
      newExtra.extra_group_id = item.extra_group_id ?? null;
    } else {
      newExtra.extra_group_id = groupId ?? null;
    }
  }
};

const openExtraGroupForm = (group = null) => {
  formModal.type = 'eg';
  formModal.mode = group ? 'edit' : 'create';
  formModal.id = group?.id || null;
  formModal.open = true;
  newExtraGroup.title = group?.title || '';
  newExtraGroup.active = group?.active !== false;
};

const closeFormModal = (force = false) => {
  if (modalSubmitting.value && !force) return;
  formModal.open = false;
  formModal.mode = 'create';
  formModal.id = null;
  errorText.value = '';
};

const editVariantOption = (item) => openFormModal('vo', 'edit', item);
const editExtra = (item) => openFormModal('e', 'edit', item);

const toggleVariantOptionAvailability = async (item, active) => {
  const previous = !!item.active;
  item.active = active;
  setBusy('vo', item.id, true);
  try {
    const entries = getOptionLabels(item).map((label, idx) => ({
      label,
      price: getOptionPrice(item.id, idx),
    }));
    await axios.post(
      props.route('venues.menuUpdateVariantOption', { restaurant: props.restaurantId, menu: menuId.value }),
      {
        id: item.id,
        title: item.title,
        options: entriesToOptionsText(entries),
        option_entries: entries,
        default_option_index: Number(item.default_option_index ?? 0),
        active: active ? 1 : 0,
      },
      config(),
    );
    pushToast(props.labels.updatedSuccessfully);
  } catch (error) {
    item.active = previous;
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('vo', item.id, false);
  }
};

const deleteVariantOption = async (id) => {
  setBusy('vo', id, true);
  try {
    await axios.post(
      props.route('venues.menuDeleteVariantOption', { restaurant: props.restaurantId, menu: menuId.value }),
      { id },
      config(),
    );
    localVariantOptions.value = localVariantOptions.value.filter((item) => item.id !== id);
    localVariants.value = localVariants.value.filter((item) => !Object.prototype.hasOwnProperty.call(item.options || {}, id));
    pushToast(props.labels.deletedSuccessfully);
    setCached(menuId.value, snapshotPayload());
  } catch (error) {
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('vo', id, false);
  }
};

const toggleVariantAvailability = async (item, active) => {
  const previous = !!item.active;
  item.active = active;
  setBusy('v', item.id, true);
  try {
    await axios.post(
      props.route('venues.menuUpdateVariant', { restaurant: props.restaurantId, menu: menuId.value }),
      { id: item.id, options: item.options, price: item.price, active: active ? 1 : 0 },
      config(),
    );
    pushToast(props.labels.updatedSuccessfully);
  } catch (error) {
    item.active = previous;
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('v', item.id, false);
  }
};

const updateVariantPriceInline = async (item, rawPrice) => {
  const price = Number(rawPrice);
  if (Number.isNaN(price) || price < 0) return;
  const previous = item.price;
  if (Number(previous) === price) return;
  item.price = price;
  setBusy('v', item.id, true);
  try {
    await axios.post(
      props.route('venues.menuUpdateVariant', { restaurant: props.restaurantId, menu: menuId.value }),
      { id: item.id, options: item.options, price, active: item.active ? 1 : 0 },
      config(),
    );
    pushToast(props.labels.updatedSuccessfully);
  } catch (error) {
    item.price = previous;
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('v', item.id, false);
  }
};

const deleteVariant = async (id) => {
  setBusy('v', id, true);
  try {
    await axios.post(
      props.route('venues.menuDeleteVariant', { restaurant: props.restaurantId, menu: menuId.value }),
      { id },
      config(),
    );
    localVariants.value = localVariants.value.filter((item) => item.id !== id);
    pushToast(props.labels.deletedSuccessfully);
  } catch (error) {
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('v', id, false);
  }
};

const generateVariants = async () => {
  if (generatingVariants.value) return;
  generatingVariants.value = true;
  try {
    const response = await axios.post(
      props.route('venues.menuGenerateVariants', { restaurant: props.restaurantId, menu: menuId.value }),
      {},
      config(),
    );
    if (response?.data?.variants) {
      localVariants.value = (response.data.variants || []).map((item) => ({ ...item, options: item.options || {} }));
    }
    pushToast(response?.data?.message || props.labels.savedSuccessfully);
  } catch (error) {
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    generatingVariants.value = false;
  }
};

const updateExtraPriceInline = async (item, rawPrice) => {
  const price = Number(rawPrice);
  if (Number.isNaN(price) || price < 0) return;
  if (Number(item.price) === price) return;
  const previous = item.price;
  item.price = price;
  setBusy('e', item.id, true);
  try {
    await axios.post(
      props.route('venues.menuUpdateExtra', { restaurant: props.restaurantId, menu: menuId.value }),
      {
        id: item.id,
        title: item.title,
        price,
        extra_group_id: item.extra_group_id || null,
        active: item.active ? 1 : 0,
      },
      config(),
    );
    pushToast(props.labels.updatedSuccessfully);
  } catch (error) {
    item.price = previous;
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('e', item.id, false);
  }
};

const deleteExtraGroup = async (id) => {
  setBusy('eg', id, true);
  try {
    await axios.post(
      props.route('venues.menuDeleteExtraGroup', { restaurant: props.restaurantId, menu: menuId.value }),
      { id },
      config(),
    );
    localExtraGroups.value = localExtraGroups.value.filter((item) => item.id !== id);
    localExtras.value = localExtras.value.map((item) => (
      Number(item.extra_group_id) === Number(id) ? { ...item, extra_group_id: null } : item
    ));
    pushToast(props.labels.deletedSuccessfully);
  } catch (error) {
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('eg', id, false);
  }
};

const toggleExtraAvailability = async (item, active) => {
  const previous = !!item.active;
  item.active = active;
  setBusy('e', item.id, true);
  try {
    await axios.post(
      props.route('venues.menuUpdateExtra', { restaurant: props.restaurantId, menu: menuId.value }),
      {
        id: item.id,
        title: item.title,
        price: item.price,
        extra_group_id: item.extra_group_id || null,
        active: active ? 1 : 0,
      },
      config(),
    );
    pushToast(props.labels.updatedSuccessfully);
  } catch (error) {
    item.active = previous;
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('e', item.id, false);
  }
};

const deleteExtra = async (id) => {
  setBusy('e', id, true);
  try {
    await axios.post(
      props.route('venues.menuDeleteExtra', { restaurant: props.restaurantId, menu: menuId.value }),
      { id },
      config(),
    );
    localExtras.value = localExtras.value.filter((item) => item.id !== id);
    pushToast(props.labels.deletedSuccessfully);
  } catch (error) {
    pushToast(error?.response?.data?.message || props.labels.unexpectedError, 'error');
  } finally {
    setBusy('e', id, false);
  }
};

const submitFormModal = async () => {
  if (loadingState.modal) return;
  errorText.value = '';
  loadingState.modal = true;
  try {
    if (formModal.type === 'vo') {
      const entries = buildOptionEntriesPayload();
      if (!entries.length) {
        errorText.value = props.labels.atLeastOneOptionRequired || props.labels.variantOptionValuesHelp;
        loadingState.modal = false;
        return;
      }
      const response = await axios.post(
        props.route(formModal.mode === 'edit' ? 'venues.menuUpdateVariantOption' : 'venues.menuAddVariantOption', { restaurant: props.restaurantId, menu: menuId.value }),
        {
          id: formModal.id,
          title: newVariantOption.title,
          options: entriesToOptionsText(entries),
          option_entries: entries,
          price_input_mode: useTotalPriceInput.value ? 'total' : 'delta',
          default_option_index: defaultOptionIndex.value,
          active: newVariantOption.active ? 1 : 0,
        },
        config(),
      );
      if (response?.data?.item) {
        const normalized = {
          ...response.data.item,
          optionsText: (response.data.item.options || []).join(', '),
          option_prices: response.data.item.option_prices || [],
          price_input_mode: response.data.item.price_input_mode === 'total' ? 'total' : 'delta',
          default_option_index: Number(response.data.item.default_option_index ?? defaultOptionIndex.value),
          active: response.data.item.active !== false,
        };
        localVariantOptions.value = formModal.mode === 'edit'
          ? localVariantOptions.value.map((item) => (item.id === formModal.id ? { ...item, ...normalized } : item))
          : [...localVariantOptions.value, normalized];
      }
      if (response?.data?.variants) {
        localVariants.value = (response.data.variants || []).map((item) => ({ ...item, options: item.options || {} }));
      }
      if (response?.data?.variant_pricing_mode) {
        variantPricingMode.value = response.data.variant_pricing_mode;
      }
    } else if (formModal.type === 'eg') {
      const response = await axios.post(
        props.route(formModal.mode === 'edit' ? 'venues.menuUpdateExtraGroup' : 'venues.menuAddExtraGroup', { restaurant: props.restaurantId, menu: menuId.value }),
        {
          id: formModal.id,
          title: newExtraGroup.title,
          active: newExtraGroup.active ? 1 : 0,
        },
        config(),
      );
      if (response?.data?.item) {
        const normalized = { ...response.data.item, active: response.data.item.active !== false };
        localExtraGroups.value = formModal.mode === 'edit'
          ? localExtraGroups.value.map((item) => (item.id === formModal.id ? { ...item, ...normalized } : item))
          : [...localExtraGroups.value, normalized];
      }
    } else if (formModal.type === 'e') {
      const response = await axios.post(
        props.route(formModal.mode === 'edit' ? 'venues.menuUpdateExtra' : 'venues.menuAddExtra', { restaurant: props.restaurantId, menu: menuId.value }),
        {
          id: formModal.id,
          title: newExtra.title,
          price: newExtra.price,
          extra_group_id: newExtra.extra_group_id || null,
          active: newExtra.active ? 1 : 0,
        },
        config(),
      );
      if (response?.data?.item) {
        const normalized = { ...response.data.item, active: response.data.item.active !== false };
        localExtras.value = formModal.mode === 'edit'
          ? localExtras.value.map((item) => (item.id === formModal.id ? { ...item, ...normalized } : item))
          : [...localExtras.value, normalized];
      }
    }
    closeFormModal(true);
    setCached(menuId.value, snapshotPayload());
    pushToast(props.labels.savedSuccessfully);
  } catch (error) {
    errorText.value = error?.response?.data?.message || props.labels.unexpectedError;
  } finally {
    loadingState.modal = false;
  }
};

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) {
      formModal.open = false;
      return;
    }
    const cached = menuId.value ? getCached(menuId.value) : null;
    if (cached) {
      applyPayload(cached);
      loadData({ force: true, background: true });
      return;
    }
    loadData();
  },
  { immediate: true },
);
</script>

<style scoped>
.mem-overlay,
.mem-form-overlay {
  --panel-bg: #ffffff;
  --panel-border: #e2e8f0;
  --text-main: #0f172a;
  --text-muted: #64748b;
  --btn-soft-bg: #f8fafc;
  --input-bg: #ffffff;
  --brand-500: #e32652;
  --brand-soft: rgba(227, 38, 82, 0.12);
  --shadow-strong: 0 24px 60px rgba(15, 23, 42, 0.22);
  --accent-text: #e32652;
  --success-soft: rgba(34, 197, 94, 0.12);
  --success-text: #15803d;
  --danger-soft: rgba(239, 68, 68, 0.12);
  --danger-text: #dc2626;
  --glass-bg: rgba(255, 255, 255, 0.92);
  --glass-bg-strong: #ffffff;
  --glass-border: rgba(15, 23, 42, 0.1);
  --glass-shadow: 0 18px 48px rgba(15, 23, 42, 0.14);
  --glass-blur: 18px;
  color-scheme: light;
}

.mem-overlay[data-theme='dark'],
.mem-form-overlay[data-theme='dark'] {
  --panel-bg: #141414;
  --panel-border: #2d2d2d;
  --text-main: #efefef;
  --text-muted: #b3b3b3;
  --btn-soft-bg: #212121;
  --input-bg: #141414;
  --brand-500: #e32652;
  --brand-soft: rgba(227, 38, 82, 0.22);
  --shadow-strong: 0 24px 60px rgba(0, 0, 0, 0.45);
  --accent-text: #e32652;
  --success-soft: rgba(74, 222, 128, 0.18);
  --success-text: #bbf7d0;
  --danger-soft: rgba(248, 113, 113, 0.18);
  --danger-text: #fecaca;
  --glass-bg: rgba(20, 20, 20, 0.96);
  --glass-bg-strong: #141414;
  --glass-border: rgba(255, 255, 255, 0.12);
  --glass-shadow: 0 18px 48px rgba(0, 0, 0, 0.35);
  --glass-blur: 14px;
  color-scheme: dark;
}

.mem-overlay {
  z-index: 1200;
}

.mem-sheet {
  width: min(100%, 680px);
  max-width: 100%;
  max-height: min(92vh, 860px);
  min-height: 0;
  display: grid;
  grid-template-rows: auto auto minmax(0, 1fr);
  background: var(--glass-bg-strong);
  border: 1px solid var(--glass-border);
  border-radius: 10px 10px 0 0;
  box-shadow: var(--glass-shadow);
  backdrop-filter: blur(var(--glass-blur)) saturate(140%);
  -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(140%);
  overflow: hidden;
}

@media (min-width: 640px) {
  .mem-overlay {
    align-items: center;
    padding: 1rem;
  }
  .mem-sheet {
    border-radius: 10px;
    max-height: min(88vh, 820px);
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
  }

  .mem-overlay[data-theme='dark'] .mem-sheet {
    box-shadow: var(--shadow-strong);
  }
}

.mem-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem 1.1rem 0.75rem;
  border-bottom: 1px solid color-mix(in srgb, var(--glass-border) 80%, var(--panel-border));
  background: color-mix(in srgb, var(--glass-bg-strong) 88%, var(--panel-bg));
  backdrop-filter: blur(calc(var(--glass-blur) - 4px));
  -webkit-backdrop-filter: blur(calc(var(--glass-blur) - 4px));
  min-width: 0;
}

.mem-head__copy {
  min-width: 0;
}

.mem-head__title {
  margin: 0.15rem 0 0;
  font-size: 1.05rem;
  color: var(--text-main);
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.mem-close {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: 1px solid var(--glass-border);
  background: color-mix(in srgb, var(--glass-bg) 90%, transparent);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  color: var(--text-main);
  font-size: 1.3rem;
  cursor: pointer;
  flex-shrink: 0;
  display: grid;
  place-items: center;
}

.mem-body {
  overflow-x: hidden;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  scrollbar-gutter: stable;
  padding: 0.85rem;
  min-height: 0;
  display: grid;
  gap: 1rem;
  align-content: start;
}

.mem-body::-webkit-scrollbar {
  width: 7px;
}

.mem-body::-webkit-scrollbar-track {
  background: transparent;
}

.mem-body::-webkit-scrollbar-thumb {
  background: color-mix(in srgb, var(--text-muted) 38%, transparent);
  border-radius: 10px;
}

.mem-body::-webkit-scrollbar-thumb:hover {
  background: color-mix(in srgb, var(--text-muted) 58%, transparent);
}

.mem-section {
  display: grid;
  gap: 0.65rem;
  padding: 0.85rem;
  border: 1px solid var(--glass-border);
  border-radius: 10px;
  background: color-mix(in srgb, var(--glass-bg) 92%, transparent);
  backdrop-filter: blur(calc(var(--glass-blur) - 2px)) saturate(130%);
  -webkit-backdrop-filter: blur(calc(var(--glass-blur) - 2px)) saturate(130%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28);
  min-width: 0;
  max-width: 100%;
}

.mem-section--required {
  /* border-color: color-mix(in srgb, var(--danger-text) 22%, var(--panel-border)); */
}

.mem-section--optional {
  /* border-color: color-mix(in srgb, var(--success-text) 22%, var(--panel-border)); */
}

.mem-section__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
  min-width: 0;
}

.mem-section__title-wrap {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.mem-section__title {
  margin: 0;
  font-size: 0.92rem;
  color: var(--text-main);
}

.mem-section__add {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.45rem 0.7rem;
  border-radius: 10px;
  border: 1px solid color-mix(in srgb, var(--brand-500) 28%, var(--glass-border));
  background: color-mix(in srgb, var(--brand-soft) 75%, var(--glass-bg));
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  color: var(--accent-text);
  font: inherit;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}

.mem-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.18rem 0.55rem;
  border-radius: 10px;
  font-size: 0.68rem;
  font-weight: 700;
}

.mem-badge--required {
  background: var(--danger-soft);
  color: var(--danger-text);
}

.mem-badge--optional {
  background: var(--success-soft);
  color: var(--success-text);
}

.mem-badge--default {
  background: var(--brand-soft);
  color: var(--accent-text);
}

.mem-hint {
  margin: 0;
  font-size: 0.78rem;
  line-height: 1.65;
  color: var(--text-muted);
}

.mem-hint--compact {
  margin-top: 0.15rem;
}

.mem-refresh-hint {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  margin: 0;
  padding: 0.35rem 0.55rem;
  border-radius: 10px;
  background: var(--brand-soft);
  color: var(--accent-text);
  font-size: 0.74rem;
  font-weight: 700;
  width: fit-content;
}

.mem-loading {
  display: grid;
  place-items: center;
  gap: 0.5rem;
  padding: 2.5rem 1rem;
  color: var(--text-muted);
  font-size: 0.85rem;
}

.mem-list {
  display: grid;
  gap: 0.55rem;
}

.mem-card {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  padding: 0.65rem 0.7rem;
  border: 1px solid var(--glass-border);
  border-radius: 10px;
  background: color-mix(in srgb, var(--glass-bg-strong) 88%, transparent);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22);
}

.mem-card.is-busy {
  opacity: 0.65;
  pointer-events: none;
}

.mem-card--extra {
  border-color: color-mix(in srgb, var(--success-text) 30%, var(--panel-border));
}

.mem-card__drag {
  color: var(--text-muted);
  cursor: grab;
  font-size: 1.1rem;
  flex-shrink: 0;
}

.mem-card__main {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 0.35rem;
}

.mem-card__main--variant {
  grid-template-columns: minmax(0, 1fr) auto;
  grid-template-areas:
    'title status'
    'chips chips';
  align-items: start;
  column-gap: 0.65rem;
}

.mem-card__title {
  grid-area: title;
  font-size: 0.88rem;
  color: var(--text-main);
  overflow-wrap: anywhere;
  min-width: 0;
}

.mem-card__status {
  grid-area: status;
  justify-self: end;
  align-self: start;
  flex-shrink: 0;
}

.mem-card__top {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.5rem;
  min-width: 0;
}

.mem-card__top strong {
  font-size: 0.88rem;
  color: var(--text-main);
  overflow-wrap: anywhere;
  min-width: 0;
}

.mem-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.3rem;
}

.mem-card__main--variant .mem-chips {
  grid-area: chips;
}

.mem-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.22rem 0.55rem;
  border-radius: 10px;
  background: var(--brand-soft);
  color: var(--accent-text);
  font-size: 0.72rem;
  font-weight: 700;
}

.mem-chip em {
  font-style: normal;
  font-size: 0.68rem;
  opacity: 0.85;
}

.mem-chip--default {
  box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--brand-500) 35%, transparent);
}

.mem-price-tag {
  display: inline-flex;
  width: fit-content;
  padding: 0.2rem 0.55rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--text-main) 6%, transparent);
  color: var(--text-main);
  font-size: 0.75rem;
  font-weight: 700;
}

.mem-price-tag--extra {
  background: var(--success-soft);
  color: var(--success-text);
}

.mem-combo-block {
  display: grid;
  gap: 0.55rem;
  padding-top: 0.35rem;
  border-top: 1px dashed var(--panel-border);
  min-width: 0;
  max-width: 100%;
}

.mem-combo-block__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
  min-width: 0;
}

.mem-combo-block__head > div:first-child {
  min-width: 0;
  flex: 1 1 180px;
}

.mem-generate-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.5rem 0.75rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}

.mem-combo-table {
  display: grid;
  gap: 0.45rem;
}

.mem-combo-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 140px) auto auto;
  gap: 0.45rem;
  align-items: center;
  padding: 0.55rem 0.65rem;
  border: 1px solid var(--glass-border);
  border-radius: 10px;
  background: color-mix(in srgb, var(--glass-bg-strong) 88%, transparent);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  min-width: 0;
  max-width: 100%;
}

.mem-combo-row.is-default {
  border-color: color-mix(in srgb, var(--brand-500) 35%, var(--panel-border));
}

.mem-combo-row.is-busy {
  opacity: 0.65;
  pointer-events: none;
}

.mem-combo-row__labels {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.mem-combo-row__labels strong {
  font-size: 0.8rem;
  color: var(--text-main);
  line-height: 1.45;
  overflow-wrap: anywhere;
}

.mem-combo-row__price {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.35rem;
  align-items: center;
}

.mem-combo-row__price span {
  font-size: 0.72rem;
  color: var(--accent-text);
  font-weight: 700;
}

.mem-option-builder {
  display: grid;
  gap: 0.45rem;
  margin-top: 0.25rem;
}

.mem-option-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.45rem;
  align-items: center;
  padding: 0.45rem 0.5rem;
  border: 1px solid var(--glass-border);
  border-radius: 10px;
  background: color-mix(in srgb, var(--glass-bg-strong) 90%, transparent);
  backdrop-filter: blur(12px) saturate(130%);
  -webkit-backdrop-filter: blur(12px) saturate(130%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.24);
}

.mem-option-row:has(.mem-price-input--compact) {
  grid-template-columns: auto minmax(0, 1fr) minmax(120px, 0.9fr) auto;
}

.mem-default-btn {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  border: 1px solid var(--glass-border);
  background: color-mix(in srgb, var(--glass-bg) 85%, transparent);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: var(--text-muted);
  cursor: pointer;
  display: grid;
  place-items: center;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
}

.mem-default-btn.is-active {
  color: #f59e0b;
  border-color: rgba(245, 158, 11, 0.4);
  background: color-mix(in srgb, rgba(245, 158, 11, 0.16) 70%, var(--glass-bg));
}

.mem-row-remove {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  border: 1px solid var(--glass-border);
  background: color-mix(in srgb, var(--glass-bg) 85%, transparent);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: var(--text-muted);
  cursor: pointer;
  display: grid;
  place-items: center;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
}

.mem-row-remove:hover:not(:disabled) {
  color: #dc2626;
  border-color: rgba(239, 68, 68, 0.35);
  background: color-mix(in srgb, rgba(239, 68, 68, 0.12) 70%, var(--glass-bg));
}

.mem-row-remove:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.mem-row-add {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.5rem 0.75rem;
  border-radius: 10px;
  border: 1px dashed color-mix(in srgb, var(--brand-500) 30%, var(--glass-border));
  background: color-mix(in srgb, var(--glass-bg) 72%, transparent);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  color: var(--accent-text);
  font: inherit;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
}

.mem-card__actions {
  display: flex;
  gap: 0.3rem;
  flex-shrink: 0;
}

.mem-icon-btn {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  border: 1px solid var(--glass-border);
  background: color-mix(in srgb, var(--glass-bg) 88%, transparent);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: var(--text-main);
  cursor: pointer;
  display: grid;
  place-items: center;
}

.mem-icon-btn--danger:hover {
  background: rgba(239, 68, 68, 0.1);
  color: #dc2626;
}

.mem-toggle {
  position: relative;
  display: inline-flex;
  align-items: center;
  flex-shrink: 0;
  cursor: pointer;
}

.mem-toggle-wrap {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  flex-shrink: 0;
  white-space: nowrap;
}

.mem-toggle-label {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-muted);
}

.mem-toggle-wrap.is-on .mem-toggle-label {
  color: var(--success-text);
}

.mem-toggle__input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  margin: 0;
  opacity: 0;
  cursor: pointer;
}

.mem-toggle__track {
  position: relative;
  width: 40px;
  height: 22px;
  border-radius: 10px;
  background: #cbd5e1;
}

.mem-toggle__thumb {
  position: absolute;
  top: 2px;
  inset-inline-start: calc(100% - 20px);
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #fff;
  transition: inset-inline-start 0.2s ease;
}

.mem-toggle__input:checked + .mem-toggle__track {
  background: #22c55e;
}

.mem-toggle__input:checked + .mem-toggle__track .mem-toggle__thumb {
  inset-inline-start: 2px;
}

.mem-empty {
  display: grid;
  place-items: center;
  text-align: center;
  gap: 0.35rem;
  padding: 1.5rem 1rem;
  border: 1px dashed color-mix(in srgb, var(--brand-500) 22%, var(--glass-border));
  border-radius: 10px;
  background: color-mix(in srgb, var(--glass-bg) 70%, transparent);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  color: var(--text-muted);
}

.mem-empty--compact {
  padding: 1rem;
}

.mem-form-overlay {
  z-index: 1300;
}

.mem-form-card {
  width: min(100%, 480px);
  max-width: 100%;
  max-height: min(88vh, 720px);
  overflow-x: hidden;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  padding: 1rem 1.1rem;
  border-radius: 10px;
  background: var(--glass-bg-strong);
  border: 1px solid var(--glass-border);
  box-shadow: var(--glass-shadow);
  backdrop-filter: blur(var(--glass-blur)) saturate(140%);
  -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(140%);
}

.mem-form-title {
  margin: 0 0 0.75rem;
  font-size: 0.98rem;
  color: var(--accent-text);
  text-align: center;
}

.mem-form {
  display: grid;
  gap: 0.65rem;
}

.mem-field {
  display: grid;
  gap: 0.3rem;
}

.mem-field span {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--text-main);
}

.mem-field small {
  font-size: 0.74rem;
  color: var(--text-muted);
  line-height: 1.55;
}

.mem-price-input {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.4rem;
}

.mem-avail-row {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  padding: 0.65rem 0.75rem;
  border-radius: 10px;
  border: 1px solid var(--glass-border);
  background: color-mix(in srgb, var(--glass-bg) 88%, transparent);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  cursor: pointer;
}

.mem-avail-row.is-on {
  border-color: color-mix(in srgb, var(--success-text) 40%, var(--panel-border));
}

.mem-avail-row--compact {
  margin-top: 0.35rem;
}

.mem-price-type-copy {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.mem-price-type-copy small {
  font-size: 0.74rem;
  line-height: 1.55;
  color: var(--text-muted, #64748b);
}

.mem-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.4rem;
}

.mem-error {
  margin: 0;
  color: #dc2626;
  font-size: 0.8rem;
}

.mem-spin {
  animation: mem-spin 0.9s linear infinite;
}

@keyframes mem-spin {
  from { transform: rotate(0); }
  to { transform: rotate(360deg); }
}

.mem-fade-enter-active,
.mem-fade-leave-active {
  transition: opacity 0.2s ease;
}

.mem-fade-enter-from,
.mem-fade-leave-to {
  opacity: 0;
}

.mem-slide-enter-active,
.mem-slide-leave-active {
  transition: transform 0.28s cubic-bezier(0.32, 0.72, 0, 1), opacity 0.2s ease;
}

.mem-slide-enter-from,
.mem-slide-leave-to {
  opacity: 0;
  transform: translateY(100%);
}

@media (min-width: 640px) {
  .mem-slide-enter-from,
  .mem-slide-leave-to {
    transform: translateY(24px) scale(0.97);
  }
}

.mem-pop-enter-active,
.mem-pop-leave-active {
  transition: transform 0.2s ease, opacity 0.2s ease;
}

.mem-pop-enter-from,
.mem-pop-leave-to {
  opacity: 0;
  transform: translateY(10px) scale(0.98);
}

@media (max-width: 767px) {
  .mem-card__main--variant {
    grid-template-columns: 1fr;
    grid-template-areas:
      'title'
      'status'
      'chips';
  }

  .mem-card__status {
    justify-self: start;
  }

  .mem-combo-block__head {
    flex-direction: column;
    align-items: stretch;
  }

  .mem-combo-actions {
    width: 100%;
    justify-content: stretch;
  }

  .mem-combo-actions .mem-bulk-btn,
  .mem-combo-actions .mem-generate-btn {
    flex: 1 1 calc(50% - 0.2rem);
    justify-content: center;
    white-space: normal;
    text-align: center;
  }

  .mem-extra-group__head {
    flex-wrap: wrap;
    gap: 0.5rem;
  }
}

@media (max-width: 620px) {
  .mem-combo-row {
    grid-template-columns: 1fr;
  }

  .mem-combo-row__price {
    width: 100%;
  }

  .mem-option-row,
  .mem-option-row:has(.mem-price-input--compact) {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  .mem-option-row:has(.mem-price-input--compact) .mem-price-input--compact {
    grid-column: 1 / -1;
  }
}

.mem-tabs {
  display: flex;
  gap: 0.35rem;
  padding: 0.65rem 0.85rem;
  border-bottom: 1px solid var(--panel-border);
  flex-shrink: 0;
  min-width: 0;
}

.mem-tab {
  flex: 1;
  border: 1px solid var(--panel-border);
  background: var(--btn-soft-bg);
  color: var(--text-muted);
  border-radius: 10px;
  padding: 0.55rem 0.75rem;
  font-weight: 700;
}

.mem-tab.is-active {
  background: var(--brand-soft);
  color: var(--accent-text);
  border-color: color-mix(in srgb, var(--brand-500) 35%, var(--panel-border));
}

.mem-pricing-mode {
  display: grid;
  gap: 0.45rem;
  margin-bottom: 0.75rem;
  padding: 0.75rem;
  border: 1px dashed var(--panel-border);
  border-radius: 10px;
}

.mem-pricing-mode__choices {
  display: flex;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.mem-mode-btn {
  border: 1px solid var(--panel-border);
  background: var(--btn-soft-bg);
  color: var(--text-main);
  border-radius: 10px;
  padding: 0.45rem 0.8rem;
  font-size: 0.82rem;
  font-weight: 700;
}

.mem-mode-btn.is-active {
  background: var(--brand-soft);
  color: var(--accent-text);
}

.mem-banner {
  display: flex;
  gap: 0.55rem;
  align-items: flex-start;
  padding: 0.75rem;
  border-radius: 10px;
  background: var(--brand-soft);
  color: var(--accent-text);
  margin-bottom: 0.75rem;
}

.mem-combo-actions {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
  justify-content: flex-end;
  min-width: 0;
  flex: 1 1 220px;
}

.mem-bulk-btn {
  border: 1px solid var(--panel-border);
  background: var(--btn-soft-bg);
  color: var(--text-main);
  border-radius: 10px;
  padding: 0.45rem 0.75rem;
  font-size: 0.78rem;
  font-weight: 700;
}

.mem-section__actions {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.mem-section__add--ghost {
  background: transparent;
}

.mem-section__add--compact {
  padding: 0.35rem 0.6rem;
  font-size: 0.78rem;
}

.mem-extra-group {
  margin-bottom: 0.85rem;
  padding: 0.75rem;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  background: color-mix(in srgb, var(--glass-bg) 88%, transparent);
}

.mem-extra-group__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.55rem;
  flex-wrap: wrap;
  min-width: 0;
}

.mem-extra-group__head strong {
  overflow-wrap: anywhere;
  min-width: 0;
}

.mem-extra-group__actions {
  display: flex;
  gap: 0.25rem;
  align-items: center;
}

.mem-inline-price {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.35rem;
  align-items: center;
  margin-top: 0.35rem;
}

.mem-overlay[data-theme='dark'] .mem-section,
.mem-form-overlay[data-theme='dark'] .mem-form-card {
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
}

.mem-overlay[data-theme='dark'] .mem-card,
.mem-overlay[data-theme='dark'] .mem-combo-row,
.mem-overlay[data-theme='dark'] .mem-option-row,
.mem-overlay[data-theme='dark'] .mem-extra-group,
.mem-overlay[data-theme='dark'] .mem-empty {
  background: color-mix(in srgb, var(--glass-bg-strong) 92%, var(--panel-bg));
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
}

.mem-overlay[data-theme='dark'] .mem-tab {
  background: color-mix(in srgb, var(--btn-soft-bg) 88%, var(--panel-bg));
  color: var(--text-muted);
}

.mem-overlay[data-theme='dark'] .mem-tab.is-active {
  background: color-mix(in srgb, var(--brand-soft) 55%, var(--panel-bg));
  color: var(--text-main);
}

.mem-overlay[data-theme='dark'] .mem-mode-btn,
.mem-overlay[data-theme='dark'] .mem-bulk-btn {
  background: var(--btn-soft-bg);
  color: var(--text-main);
}

.mem-overlay[data-theme='dark'] .mem-banner {
  background: color-mix(in srgb, var(--brand-soft) 65%, var(--panel-bg));
  color: var(--text-main);
}

.mem-overlay[data-theme='dark'] .mem-toggle__track {
  background: #64748b;
}

.mem-overlay[data-theme='dark'] .mem-close {
  background: color-mix(in srgb, var(--btn-soft-bg) 80%, var(--panel-bg));
}

.mem-head__eyebrow {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--accent-text);
  letter-spacing: 0.02em;
}
</style>
