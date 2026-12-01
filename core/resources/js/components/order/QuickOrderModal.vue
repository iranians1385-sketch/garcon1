<template>
  <teleport to="body">
    <transition name="qo-fade">
      <div v-if="isOpen" class="qo-shell panel-modal-overlay panel-modal-overlay--center" :data-theme="theme" @click.self="requestClose">
        <div class="qo-modal" role="dialog" aria-modal="true" aria-labelledby="qo-title">
          <header class="qo-header">
            <div class="qo-header-main">
              <div class="qo-header-icon">
                <i class="fa-solid fa-bolt"></i>
              </div>
              <div>
                <h3 id="qo-title">سفارش سریع</h3>
                <p class="qo-subtitle">از دسته‌ها انتخاب کنید یا جستجو کنید</p>
              </div>
            </div>
            <button type="button" class="qo-close" aria-label="بستن" @click="requestClose">
              <i class="fa-solid fa-times"></i>
            </button>
          </header>

          <div class="qo-type-bar">
            <button
              v-for="typeOption in typeOptions"
              :key="typeOption.value"
              type="button"
              :class="['qo-type-chip', { active: formData.type === typeOption.value }]"
              @click="formData.type = typeOption.value"
            >
              <i :class="typeOption.icon"></i>
              <span>{{ typeOption.label }}</span>
            </button>

            <div v-if="formData.type === 'on-table'" class="qo-table-inline">
              <label for="qo-table">میز</label>
              <select
                v-if="useSeatingPicker"
                id="qo-table"
                ref="tableInput"
                v-model="formData.table_id"
                :class="{ 'has-error': errors.table_number }"
              >
                <option value="" disabled>انتخاب میز</option>
                <option
                  v-for="table in seatingTables"
                  :key="table.id"
                  :value="String(table.id)"
                >
                  {{ seatingOptionLabel(table) }}
                </option>
              </select>
              <input
                v-else
                id="qo-table"
                ref="tableInput"
                v-model.number="formData.table_number"
                type="number"
                min="1"
                inputmode="numeric"
                placeholder="شماره"
                :class="{ 'has-error': errors.table_number }"
              />
            </div>
          </div>

          <nav class="qo-mobile-tabs">
            <button
              type="button"
              :class="['qo-mobile-tab', { active: mobilePane === 'menu' }]"
              @click="mobilePane = 'menu'"
            >
              <i class="fa-solid fa-utensils"></i>
              منو
            </button>
            <button
              type="button"
              :class="['qo-mobile-tab', { active: mobilePane === 'cart' }]"
              @click="mobilePane = 'cart'"
            >
              <i class="fa-solid fa-basket-shopping"></i>
              سبد
              <span v-if="cartCount" class="qo-tab-badge">{{ cartCount }}</span>
            </button>
          </nav>

          <div class="qo-body">
            <section :class="['qo-pane qo-menu-pane', { 'is-active': mobilePane === 'menu', 'has-picker': !!pickerMenu }]">
              <div v-show="!pickerMenu" class="qo-menu-stack">
                <div class="qo-search-wrap">
                  <i class="fa-solid fa-search"></i>
                  <input
                    ref="searchInput"
                    v-model="menuSearch"
                    type="search"
                    class="qo-search"
                    placeholder="جستجوی محصول یا دسته..."
                    autocomplete="off"
                    @keydown.enter.prevent="addFirstFiltered"
                    @keydown.down.prevent="highlightNext"
                    @keydown.up.prevent="highlightPrev"
                  />
                  <kbd v-if="!isMobile" class="qo-kbd">Enter</kbd>
                </div>

                <p v-if="menuLoadError" class="qo-hint error">
                  <i class="fa-solid fa-circle-exclamation"></i>
                  {{ menuLoadError }}
                </p>
                <p v-else-if="menuLoading" class="qo-hint">
                  <span class="qo-spinner"></span>
                  در حال بارگذاری منو...
                </p>
                <p v-else-if="isSearching ? !filteredMenus.length : !menuCategorySections.length" class="qo-hint">
                  {{ menuSearch ? 'محصولی با این نام پیدا نشد' : 'محصولی در منو نیست' }}
                </p>

                <ul v-else-if="isSearching" class="qo-menu-list">
                  <li
                    v-for="(menu, index) in filteredMenus"
                    :key="menu.id"
                    :class="['qo-menu-row', { highlighted: highlightedIndex === index, 'is-hidden': isMenuHidden(menu) }]"
                    @click="selectMenuForAdd(menu)"
                    @mouseenter="highlightedIndex = index"
                  >
                    <div class="qo-menu-info">
                      <strong>{{ menu.name }}</strong>
                      <span v-if="menuCategoryLabel(menu)" class="qo-cat-hint">{{ menuCategoryLabel(menu) }}</span>
                      <span v-if="isMenuHidden(menu)" class="qo-hidden-badge">خارج از دسترس مشتری</span>
                      <span v-if="menu.variant_options?.length" class="qo-extras-badge">متغیر</span>
                      <span v-else-if="menu.extras?.length" class="qo-extras-badge">افزودنی</span>
                      <span v-if="isMenuHidden(menu)" class="qo-hidden-note">در صورت درخواست قابل ثبت است</span>
                    </div>
                    <div class="qo-menu-meta">
                      <span class="qo-menu-price">{{ formatPrice(menu.price) }}</span>
                      <span class="qo-add-icon"><i class="fa-solid fa-plus"></i></span>
                    </div>
                  </li>
                </ul>

                <div v-else class="qo-category-list">
                  <section
                    v-for="section in menuCategorySections"
                    :key="section.id"
                    :data-category-id="section.id"
                    class="qo-category"
                    :class="{ open: isCategoryExpanded(section.id) }"
                  >
                    <button
                      type="button"
                      class="qo-category-toggle"
                      :aria-expanded="isCategoryExpanded(section.id)"
                      @click="toggleCategory(section.id)"
                    >
                      <span class="qo-category-chevron">
                        <i class="fa-solid fa-chevron-down"></i>
                      </span>
                      <span class="qo-category-title">{{ section.title }}</span>
                      <span class="qo-category-count">{{ section.count }}</span>
                    </button>
                    <ul v-show="isCategoryExpanded(section.id)" class="qo-menu-list qo-category-items">
                      <li
                        v-for="menu in section.items"
                        :key="menu.id"
                        :class="['qo-menu-row', { 'is-hidden': isMenuHidden(menu) }]"
                        @click="selectMenuForAdd(menu)"
                      >
                        <div class="qo-menu-info">
                          <strong>{{ menu.name }}</strong>
                          <span v-if="isMenuHidden(menu)" class="qo-hidden-badge">خارج از دسترس مشتری</span>
                          <span v-if="menu.variant_options?.length" class="qo-extras-badge">متغیر</span>
                          <span v-else-if="menu.extras?.length" class="qo-extras-badge">افزودنی</span>
                          <span v-if="isMenuHidden(menu)" class="qo-hidden-note">در صورت درخواست قابل ثبت است</span>
                        </div>
                        <div class="qo-menu-meta">
                          <span class="qo-menu-price">{{ formatPrice(menu.price) }}</span>
                          <span class="qo-add-icon"><i class="fa-solid fa-plus"></i></span>
                        </div>
                      </li>
                    </ul>
                  </section>
                </div>
              </div>

              <div v-if="pickerMenu" class="qo-picker">
                <div class="qo-picker-header">
                  <div>
                    <strong>{{ pickerMenu.name }}</strong>
                    <p class="qo-picker-base">قیمت پایه: {{ formatPrice(pickerMenu.price) }}</p>
                    <p v-if="isMenuHidden(pickerMenu)" class="qo-hidden-note">{{ hiddenItemNote }}</p>
                  </div>
                  <button type="button" class="qo-picker-close" @click="cancelPicker">
                    <i class="fa-solid fa-times"></i>
                  </button>
                </div>

                <div class="qo-picker-scroll">
                  <template v-if="hasVariants">
                    <div
                      v-for="group in variantOptions"
                      :key="`variant-${group.id}`"
                      class="qo-picker-section"
                    >
                      <label>
                        {{ group.title }}
                        <span class="qo-required">*</span>
                      </label>
                      <div class="qo-extra-grid">
                        <button
                          v-for="(label, optionKey) in group.options"
                          :key="`${group.id}-${optionKey}`"
                          type="button"
                          :class="[
                            'qo-extra-chip',
                            {
                              active: Number(selectedRadio[String(group.id)]) === Number(optionKey),
                              disabled: !isOptionEnabled(group.id, optionKey),
                            },
                          ]"
                          :disabled="!isOptionEnabled(group.id, optionKey)"
                          @click="selectOption(group.id, optionKey)"
                        >
                          <span>
                            {{ label }}
                            <small
                              v-if="isDefaultOption(group, optionKey) && Number(selectedRadio[String(group.id)]) === Number(optionKey)"
                            >پیش‌فرض</small>
                          </span>
                          <span v-if="getPriceDiffForOption(group.id, optionKey) > 0">
                            {{ formatPrice(getPriceDiffForOption(group.id, optionKey)) }}
                          </span>
                        </button>
                      </div>
                    </div>
                  </template>

                  <template v-if="pickerExtraSections.length">
                    <div
                      v-for="section in pickerExtraSections"
                      :key="`picker-${section.id}`"
                      class="qo-picker-section"
                    >
                      <label>{{ section.title }} <span class="qo-optional">اختیاری</span></label>
                      <div class="qo-extra-grid">
                        <button
                          v-for="extra in section.items"
                          :key="extra.id"
                          type="button"
                          :class="['qo-extra-chip', { active: pickerExtras.includes(extra.id) }]"
                          @click="togglePickerExtra(extra.id)"
                        >
                          <span>{{ extra.title }}</span>
                          <span>+{{ formatPrice(extra.price) }}</span>
                        </button>
                      </div>
                    </div>
                  </template>

                  <p v-if="pickerError" class="qo-field-error">{{ pickerError }}</p>
                </div>

                <div class="qo-picker-footer">
                  <div class="qo-qty">
                    <button type="button" :disabled="pickerQty <= 1" @click="pickerQty = Math.max(1, pickerQty - 1)">
                      <i class="fa-solid fa-minus"></i>
                    </button>
                    <span>{{ pickerQty }}</span>
                    <button type="button" @click="pickerQty = Math.min(99, pickerQty + 1)">
                      <i class="fa-solid fa-plus"></i>
                    </button>
                  </div>
                  <button type="button" class="qo-btn qo-btn-primary" @click="confirmPickerAdd">
                    افزودن — {{ formatPrice(pickerLineTotal) }}
                  </button>
                </div>
              </div>
            </section>

            <aside :class="['qo-pane qo-cart-pane', { 'is-active': mobilePane === 'cart' }]">
              <div class="qo-cart-scroll">
                <div class="qo-section">
                  <div class="qo-section-title">
                    <span>سبد سفارش</span>
                    <span v-if="cartCount" class="qo-count">{{ cartCount }} آیتم</span>
                  </div>

                  <div v-if="!cartItems.length" class="qo-cart-empty">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <p>هنوز محصولی اضافه نشده</p>
                    <button type="button" class="qo-link-btn" @click="focusMenu">برو به منو</button>
                  </div>

                  <ul v-else class="qo-cart-list">
                    <li v-for="(item, index) in cartItems" :key="item.key" class="qo-cart-item">
                      <div class="qo-cart-item-info">
                        <strong>{{ item.name }}</strong>
                        <span v-if="item.hidden_from_customer" class="qo-hidden-note">{{ hiddenItemNote }}</span>
                        <span v-if="item.variant_text" class="qo-cart-extra">{{ item.variant_text }}</span>
                        <span v-for="extra in item.extras" :key="extra.id" class="qo-cart-extra">
                          + {{ extra.title }}
                        </span>
                        <span class="qo-cart-line-price">{{ formatPrice(item.unit_price * item.quantity) }}</span>
                      </div>
                      <div class="qo-cart-controls">
                        <div class="qo-qty compact">
                          <button type="button" :disabled="item.quantity <= 1" @click="changeQty(index, -1)">
                            <i class="fa-solid fa-minus"></i>
                          </button>
                          <span>{{ item.quantity }}</span>
                          <button type="button" @click="changeQty(index, 1)">
                            <i class="fa-solid fa-plus"></i>
                          </button>
                        </div>
                        <button type="button" class="qo-remove" title="حذف" @click="removeItem(index)">
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </div>
                    </li>
                  </ul>
                  <p v-if="errors.items" class="qo-field-error">{{ errors.items }}</p>
                </div>

                <div class="qo-section qo-customer">
                  <div class="qo-section-title">مشتری</div>
                  <div class="qo-form-grid">
                    <div class="qo-field qo-suggest-field">
                      <label for="qo-name">نام</label>
                      <div class="qo-suggest-wrap">
                        <input
                          id="qo-name"
                          v-model="formData.customer_name"
                          type="text"
                          placeholder="اختیاری"
                          autocomplete="off"
                          aria-autocomplete="list"
                          :aria-expanded="customerSuggest.open === 'name' && visibleCustomerSuggestions.length > 0"
                          @input="onCustomerQuery('name')"
                          @focus="onCustomerFocus('name')"
                          @keydown="onCustomerKeydown($event, 'name')"
                          @blur="onCustomerBlur"
                        />
                        <ul
                          v-if="customerSuggest.open === 'name' && visibleCustomerSuggestions.length"
                          class="qo-suggest-list"
                          role="listbox"
                        >
                          <li
                            v-for="(item, index) in visibleCustomerSuggestions"
                            :key="`name-${item.phone || item.name}-${index}`"
                            :class="['qo-suggest-item', { active: customerSuggest.index === index }]"
                            role="option"
                            @mousedown.prevent="applyCustomerSuggestion(item)"
                            @mouseenter="customerSuggest.index = index"
                          >
                            <strong>{{ item.name || 'بدون نام' }}</strong>
                            <span v-if="item.phone" dir="ltr">{{ item.phone }}</span>
                          </li>
                        </ul>
                      </div>
                    </div>
                    <div class="qo-field qo-suggest-field">
                      <label for="qo-phone">تلفن</label>
                      <div class="qo-suggest-wrap">
                        <input
                          id="qo-phone"
                          v-model="formData.phone_number"
                          type="tel"
                          dir="ltr"
                          placeholder="09..."
                          autocomplete="off"
                          aria-autocomplete="list"
                          :aria-expanded="customerSuggest.open === 'phone' && visibleCustomerSuggestions.length > 0"
                          @input="onCustomerQuery('phone')"
                          @focus="onCustomerFocus('phone')"
                          @keydown="onCustomerKeydown($event, 'phone')"
                          @blur="onCustomerBlur"
                        />
                        <ul
                          v-if="customerSuggest.open === 'phone' && visibleCustomerSuggestions.length"
                          class="qo-suggest-list"
                          role="listbox"
                        >
                          <li
                            v-for="(item, index) in visibleCustomerSuggestions"
                            :key="`phone-${item.phone || item.name}-${index}`"
                            :class="['qo-suggest-item', { active: customerSuggest.index === index }]"
                            role="option"
                            @mousedown.prevent="applyCustomerSuggestion(item)"
                            @mouseenter="customerSuggest.index = index"
                          >
                            <strong>{{ item.name || 'بدون نام' }}</strong>
                            <span v-if="item.phone" dir="ltr">{{ item.phone }}</span>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>

                  <div v-if="formData.type === 'delivery'" class="qo-field">
                    <label for="qo-address">آدرس تحویل *</label>
                    <textarea
                      id="qo-address"
                      v-model="formData.address"
                      rows="2"
                      placeholder="آدرس کامل"
                      :class="{ 'has-error': errors.address }"
                    ></textarea>
                    <p v-if="errors.address" class="qo-field-error">{{ errors.address }}</p>
                  </div>

                  <div class="qo-field">
                    <label for="qo-notes">توضیحات</label>
                    <textarea
                      id="qo-notes"
                      v-model="formData.message"
                      rows="2"
                      placeholder="الرژی، یادداشت آشپزخانه..."
                    ></textarea>
                  </div>

                  <div class="qo-field">
                    <label>پرداخت</label>
                    <div class="qo-pay-row">
                      <button
                        type="button"
                        :class="['qo-pay-chip', { active: formData.payment_mode === 'on_table' }]"
                        @click="formData.payment_mode = 'on_table'"
                      >
                        <i class="fa-solid fa-cash-register"></i>
                        در محل
                      </button>
                      <button
                        type="button"
                        :class="['qo-pay-chip', { active: formData.payment_mode === 'paid' }]"
                        @click="formData.payment_mode = 'paid'"
                      >
                        <i class="fa-solid fa-circle-check"></i>
                        پرداخت شده
                      </button>
                    </div>
                    <OrderPaymentTenderPicker
                      v-if="formData.payment_mode === 'paid' && paidPayable > 0"
                      :key="`paid-${paidPayable}`"
                      :payable="paidPayable"
                      :currency-sign="currencySign"
                      :initial-customer-name="formData.customer_name"
                      :initial-customer-phone="formData.phone_number"
                      :restaurant-id="restaurantId"
                      :lookup-url="openAccountLookupUrl"
                      @change="onTendersChange"
                    />
                    <p v-if="errors.tenders" class="qo-field-error">{{ errors.tenders }}</p>
                  </div>
                </div>
              </div>

              <footer class="qo-footer">
                <div class="qo-total">
                  <span>جمع کل</span>
                  <strong>{{ formatPrice(estimatedTotal) }}</strong>
                </div>
                <p v-if="errors.table_number" class="qo-field-error">{{ errors.table_number }}</p>
                <p v-if="submitError" class="qo-field-error">{{ submitError }}</p>
                <div class="qo-footer-actions">
                  <button type="button" class="qo-btn qo-btn-ghost" :disabled="isLoading" @click="requestClose">
                    انصراف
                  </button>
                  <button
                    type="button"
                    class="qo-btn qo-btn-primary qo-submit"
                    :disabled="isLoading || !cartItems.length"
                    @click="submit"
                  >
                    <span v-if="isLoading" class="qo-spinner"></span>
                    <template v-else>
                      <i class="fa-solid fa-check"></i>
                      ثبت سفارش
                    </template>
                  </button>
                </div>
              </footer>
            </aside>
          </div>
        </div>
      </div>
    </transition>
    <UiConfirmModal
      v-model="incompleteConfirmOpen"
      title="ثبت بدون اطلاعات مشتری"
      :message="incompleteConfirmMessage"
      confirm-text="ثبت بدون اطلاعات"
      cancel-text="انصراف"
      @confirm="confirmIncompleteSubmit"
    />
  </teleport>
</template>

<script>
import { ref, reactive, computed, watch, nextTick, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import { useMenuVariants } from '../../composables/useMenuVariants';
import { gatewayPayableToman } from '../../composables/useOrderPayment';
import OrderPaymentTenderPicker from './OrderPaymentTenderPicker.vue';
import UiConfirmModal from '../ui/UiConfirmModal.vue';
import { filterAndRankMenuItems, groupMenuItemsByCategory, isMenuHiddenFromCustomers, normalizeSearchText, STAFF_HIDDEN_ITEM_NOTE } from '../../utils/menuItemSearch';

let itemKeyCounter = 0;
const INCOMPLETE_CUSTOMER_LABEL = 'بدون اطلاعات مشتری';

export default {
  name: 'QuickOrderModal',
  components: { OrderPaymentTenderPicker, UiConfirmModal },
  props: {
    isOpen: { type: Boolean, default: false },
    restaurantId: { type: [String, Number], required: true },
    createUrl: { type: String, default: '' },
    menuItems: { type: Array, default: () => [] },
    menuItemsUrl: { type: String, default: '' },
    customerSuggestUrl: { type: String, default: '' },
    openAccountLookupUrl: { type: String, default: '' },
    deliveryCharge: { type: Number, default: 0 },
    currencySign: { type: String, default: '' },
    allowSeatingControl: { type: Boolean, default: false },
    seatingTables: { type: Array, default: () => [] },
    serviceFeeRate: { type: Number, default: 0 },
  },
  emits: ['close', 'created'],
  setup(props, { emit }) {
    const theme = ref('light');
    const isLoading = ref(false);
    const mobilePane = ref('menu');
    const menuSearch = ref('');
    const menuLoading = ref(false);
    const menuLoadError = ref('');
    const menuItems = ref([]);
    const menuCacheKey = ref(null);
    const localDeliveryCharge = ref(0);
    const allowSeating = ref(false);
    const seatingTables = ref([]);
    const cartItems = ref([]);
    const pickerMenu = ref(null);
    const pickerExtras = ref([]);
    const pickerQty = ref(1);
    const pickerError = ref('');
    const highlightedIndex = ref(0);
    const expandedCategories = ref([]);
    const submitError = ref('');
    const incompleteConfirmOpen = ref(false);
    const searchInput = ref(null);
    const tableInput = ref(null);
    const isMobile = ref(false);
    const customerSuggest = reactive({
      open: null,
      items: [],
      index: 0,
      loading: false,
      locked: false,
    });
    let customerSuggestTimer = null;
    let customerSuggestSeq = 0;
    let customerBlurTimer = null;

    const formData = reactive({
      type: 'on-table',
      table_id: '',
      table_number: null,
      customer_name: '',
      phone_number: '',
      address: '',
      message: '',
      payment_mode: 'on_table',
    });

    const errors = reactive({
      table_number: '',
      address: '',
      items: '',
      tenders: '',
    });
    const tenderState = ref({ tenders: [], valid: false, open_account: null });

    const typeOptions = [
      { value: 'on-table', label: 'میز', icon: 'fa-solid fa-utensils' },
      { value: 'takeaway', label: 'بیرون‌بر', icon: 'fa-solid fa-bag-shopping' },
      { value: 'delivery', label: 'تحویل', icon: 'fa-solid fa-truck' },
    ];

    const pickerMenuId = computed(() => pickerMenu.value?.id ?? null);
    const totalMenusMap = computed(() => {
      const map = {};
      menuItems.value.forEach((menu) => {
        map[menu.id] = menu;
      });
      return map;
    });

    const {
      variantOptions,
      selectedRadio,
      selectedVariantId,
      unitPrice: variantUnitPrice,
      hasVariants,
      isAdditivePricing,
      selectOption,
      isOptionEnabled,
      getPriceDiffForOption,
      isDefaultOption,
      reset: resetVariants,
    } = useMenuVariants(pickerMenuId, totalMenusMap);

    const useSeatingPicker = computed(() => allowSeating.value && seatingTables.value.length > 0);

    const syncTheme = () => {
      theme.value = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    };

    const syncMobile = () => {
      isMobile.value = window.matchMedia('(max-width: 860px)').matches;
    };

    const formatPrice = (amount) => {
      const value = Number(amount || 0).toLocaleString('fa-IR');
      const sign = props.currencySign || '';
      return sign ? `${value} ${sign}` : value;
    };

    const calcUnitPrice = (basePrice, extras = []) => {
      const extrasTotal = extras.reduce((sum, extra) => sum + Number(extra.price || 0), 0);
      return Number(basePrice || 0) + extrasTotal;
    };

    const extrasSignature = (extras = []) => extras
      .map((extra) => extra.id)
      .filter(Boolean)
      .sort((a, b) => a - b)
      .join(',');

    const seatingOptionLabel = (row) => {
      const base = row.label || row.code || String(row.id);
      if (!row.tracks_occupancy) return base;
      const statusMap = {
        free: 'آزاد',
        partial: 'نیمه‌پر',
        occupied: 'اشغال',
        reserved: 'رزرو',
        blocked: 'مسدود',
      };
      const status = statusMap[row.status];
      return status ? `${base} — ${status}` : base;
    };

    const applyMenuData = (menus, charge, seatingMeta = {}) => {
      menuItems.value = Array.isArray(menus) ? menus : [];
      localDeliveryCharge.value = Number(charge || 0);
      menuCacheKey.value = String(props.restaurantId || '');
      menuLoadError.value = '';
      if (typeof seatingMeta.allow_seating_control === 'boolean') {
        allowSeating.value = seatingMeta.allow_seating_control;
      }
      if (Array.isArray(seatingMeta.seating_tables)) {
        seatingTables.value = seatingMeta.seating_tables;
      }
      nextTick(() => ensureDefaultExpandedCategories());
    };

    const fetchMenuItems = async () => {
      const cacheKey = String(props.restaurantId || '');
      if (menuCacheKey.value === cacheKey && menuItems.value.length) return;

      allowSeating.value = Boolean(props.allowSeatingControl);
      seatingTables.value = Array.isArray(props.seatingTables) ? [...props.seatingTables] : [];

      if (props.menuItems?.length) {
        applyMenuData(props.menuItems, props.deliveryCharge, {
          allow_seating_control: allowSeating.value,
          seating_tables: seatingTables.value,
        });
        if (!props.menuItemsUrl) return;
      }

      if (!props.menuItemsUrl) {
        if (!menuItems.value.length) {
          menuLoadError.value = 'لیست منو در دسترس نیست. صفحه را رفرش کنید.';
        }
        return;
      }

      menuLoading.value = true;
      menuLoadError.value = '';
      try {
        const response = await axios.get(props.menuItemsUrl, {
          headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        });
        if (!response.data?.success) {
          throw new Error(response.data?.message || 'خطا در دریافت منو');
        }
        applyMenuData(response.data.menus || [], response.data.delivery_charge, {
          allow_seating_control: response.data.allow_seating_control,
          seating_tables: response.data.seating_tables,
        });
        if (!menuItems.value.length) {
          menuLoadError.value = 'محصولی در منوی رستوران یافت نشد';
        }
      } catch (error) {
        if (!menuItems.value.length) {
          menuItems.value = [];
          menuLoadError.value = error.response?.data?.message || error.message || 'خطا در بارگذاری منو';
        }
      } finally {
        menuLoading.value = false;
      }
    };

    const isSearching = computed(() => Boolean(normalizeSearchText(menuSearch.value)));
    const hiddenItemNote = STAFF_HIDDEN_ITEM_NOTE;
    const isMenuHidden = (menu) => isMenuHiddenFromCustomers(menu);

    const filteredMenus = computed(() => {
      if (!isSearching.value) return [];
      return filterAndRankMenuItems(menuItems.value, menuSearch.value, { limit: 80 });
    });

    const menuCategorySections = computed(() => groupMenuItemsByCategory(menuItems.value));

    const ensureDefaultExpandedCategories = () => {
      if (expandedCategories.value.length || !menuCategorySections.value.length) return;
      expandedCategories.value = [menuCategorySections.value[0].id];
    };

    const isCategoryExpanded = (sectionId) => expandedCategories.value.includes(sectionId);

    const toggleCategory = (sectionId) => {
      if (expandedCategories.value.includes(sectionId)) {
        expandedCategories.value = expandedCategories.value.filter((id) => id !== sectionId);
        return;
      }
      // Keep one category open at a time so the list stays scannable on small screens.
      expandedCategories.value = [sectionId];
      nextTick(() => {
        const el = document.querySelector(`.qo-category[data-category-id="${CSS.escape(String(sectionId))}"]`);
        el?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      });
    };

    const menuCategoryLabel = (menu) => {
      const parent = String(menu?.parent_category_name || '').trim();
      const category = String(menu?.category_name || '').trim();
      if (parent && category) return `${parent} · ${category}`;
      return category || parent || '';
    };

    const cartCount = computed(() => cartItems.value.reduce((sum, item) => sum + item.quantity, 0));

    const estimatedTotal = computed(() => {
      let total = cartItems.value.reduce((sum, item) => sum + item.unit_price * item.quantity, 0);
      if (formData.type === 'delivery' && total > 0) {
        total += localDeliveryCharge.value;
      }
      return total;
    });

    const paidPayable = computed(() => gatewayPayableToman(estimatedTotal.value, props.serviceFeeRate));

    const onTendersChange = (state) => {
      tenderState.value = state || { tenders: [], valid: false, open_account: null };
      if (tenderState.value.valid) errors.tenders = '';
      if (tenderState.value.open_account) {
        if (tenderState.value.open_account.customer_name) {
          formData.customer_name = tenderState.value.open_account.customer_name;
        }
        if (tenderState.value.open_account.phone) {
          formData.phone_number = tenderState.value.open_account.phone;
        }
      }
    };

    const pickerSelectedExtras = computed(() => {
      if (!pickerMenu.value?.extras) return [];
      return pickerMenu.value.extras.filter((extra) => pickerExtras.value.includes(extra.id));
    });

    const pickerExtraSections = computed(() => {
      if (!pickerMenu.value?.extras?.length) return [];
      const groups = pickerMenu.value.extra_groups || [];
      const extras = pickerMenu.value.extras || [];
      const sections = groups
        .map((group) => ({
          id: group.id,
          title: group.title,
          items: extras.filter((extra) => Number(extra.extra_group_id) === Number(group.id)),
        }))
        .filter((section) => section.items.length);

      const ungrouped = extras.filter((extra) => !extra.extra_group_id);
      if (ungrouped.length) {
        sections.push({ id: 'other', title: 'سایر اضافات', items: ungrouped });
      }

      return sections.length
        ? sections
        : [{ id: 'all', title: 'افزودنی‌ها', items: extras }];
    });

    const selectedVariantText = computed(() => {
      if (!hasVariants.value) return '';
      return Object.entries(selectedRadio.value)
        .map(([groupId, optionKey]) => {
          const group = variantOptions.value.find((item) => String(item.id) === String(groupId));
          if (!group) return null;
          const label = group.options?.[optionKey];
          return label ? `${group.title}: ${label}` : null;
        })
        .filter(Boolean)
        .join('، ');
    });

    const pickerLineTotal = computed(() => {
      if (!pickerMenu.value) return 0;
      const base = hasVariants.value
        ? Number(variantUnitPrice.value || 0)
        : Number(pickerMenu.value.price || 0);
      const extrasTotal = pickerSelectedExtras.value.reduce((sum, extra) => sum + Number(extra.price || 0), 0);
      return (base + extrasTotal) * pickerQty.value;
    });

    const menuNeedsCustomizer = (menu) => Boolean(
      menu?.variant_options?.length || menu?.extras?.length
    );

    const clearCustomerSuggest = () => {
      if (customerSuggestTimer) {
        clearTimeout(customerSuggestTimer);
        customerSuggestTimer = null;
      }
      if (customerBlurTimer) {
        clearTimeout(customerBlurTimer);
        customerBlurTimer = null;
      }
      customerSuggest.open = null;
      customerSuggest.items = [];
      customerSuggest.index = 0;
      customerSuggest.loading = false;
    };

    const customerQueryValue = (field) => (
      field === 'phone' ? formData.phone_number : formData.customer_name
    );

    const normalizeSuggestQuery = (value) => String(value || '')
      .replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
      .replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
      .trim();

    const resolveCustomerSuggestUrl = () => {
      if (props.customerSuggestUrl) return props.customerSuggestUrl;
      if (props.restaurantId) return `/venues/${props.restaurantId}/order-customers`;
      return '';
    };

    const visibleCustomerSuggestions = computed(() => customerSuggest.items);

    const fetchCustomerSuggestions = async (field) => {
      const url = resolveCustomerSuggestUrl();
      const query = normalizeSuggestQuery(customerQueryValue(field));
      if (!url || customerSuggest.locked || query.length < 2) {
        customerSuggest.items = [];
        customerSuggest.open = null;
        return;
      }

      const seq = ++customerSuggestSeq;
      customerSuggest.loading = true;
      try {
        const response = await axios.get(url, {
          params: { q: query, limit: 8 },
          headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        });
        if (seq !== customerSuggestSeq) return;
        const rows = Array.isArray(response.data?.customers) ? response.data.customers : [];
        customerSuggest.items = rows;
        customerSuggest.index = 0;
        customerSuggest.open = rows.length ? field : null;
      } catch (_) {
        if (seq !== customerSuggestSeq) return;
        customerSuggest.items = [];
        customerSuggest.open = null;
      } finally {
        if (seq === customerSuggestSeq) {
          customerSuggest.loading = false;
        }
      }
    };

    const onCustomerQuery = (field) => {
      customerSuggest.locked = false;
      if (customerSuggestTimer) clearTimeout(customerSuggestTimer);
      const query = normalizeSuggestQuery(customerQueryValue(field));
      if (query.length < 2) {
        customerSuggest.items = [];
        customerSuggest.open = null;
        return;
      }
      customerSuggestTimer = setTimeout(() => {
        fetchCustomerSuggestions(field);
      }, 220);
    };

    const onCustomerFocus = (field) => {
      if (customerBlurTimer) {
        clearTimeout(customerBlurTimer);
        customerBlurTimer = null;
      }
      if (customerSuggest.locked) return;
      const query = normalizeSuggestQuery(customerQueryValue(field));
      if (query.length >= 2) {
        if (customerSuggest.items.length) {
          customerSuggest.open = field;
        } else {
          fetchCustomerSuggestions(field);
        }
      }
    };

    const onCustomerBlur = () => {
      customerBlurTimer = setTimeout(() => {
        customerSuggest.open = null;
      }, 120);
    };

    const applyCustomerSuggestion = (item) => {
      if (!item) return;
      if (item.name) formData.customer_name = item.name;
      if (item.phone) formData.phone_number = item.phone;
      customerSuggest.locked = true;
      clearCustomerSuggest();
      customerSuggest.locked = true;
    };

    const onCustomerKeydown = (event, field) => {
      const open = customerSuggest.open === field && customerSuggest.items.length > 0;
      if (!open) {
        if (event.key === 'Escape') {
          customerSuggest.open = null;
        }
        return;
      }

      if (event.key === 'ArrowDown') {
        event.preventDefault();
        customerSuggest.index = (customerSuggest.index + 1) % customerSuggest.items.length;
        return;
      }
      if (event.key === 'ArrowUp') {
        event.preventDefault();
        customerSuggest.index = (customerSuggest.index - 1 + customerSuggest.items.length) % customerSuggest.items.length;
        return;
      }
      if (event.key === 'Enter') {
        event.preventDefault();
        applyCustomerSuggestion(customerSuggest.items[customerSuggest.index]);
        return;
      }
      if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        customerSuggest.open = null;
      }
    };

    const resetForm = () => {
      formData.type = 'on-table';
      formData.table_id = '';
      formData.table_number = null;
      formData.customer_name = '';
      formData.phone_number = '';
      formData.address = '';
      formData.message = '';
      formData.payment_mode = 'on_table';
      cartItems.value = [];
      menuSearch.value = '';
      highlightedIndex.value = 0;
      expandedCategories.value = [];
      mobilePane.value = 'menu';
      submitError.value = '';
      incompleteConfirmOpen.value = false;
      pickerError.value = '';
      errors.table_number = '';
      errors.address = '';
      errors.items = '';
      errors.tenders = '';
      tenderState.value = { tenders: [], valid: false, open_account: null };
      customerSuggest.locked = false;
      clearCustomerSuggest();
      cancelPicker();
      nextTick(() => ensureDefaultExpandedCategories());
    };

    const cancelPicker = () => {
      pickerMenu.value = null;
      pickerExtras.value = [];
      pickerQty.value = 1;
      pickerError.value = '';
      resetVariants(0, false);
    };

    const findMatchingItem = (menuId, extras, variants, variantText) => {
      const signature = extrasSignature(extras);
      const variantKey = variants || variantText || '';
      return cartItems.value.find((item) => {
        if (item.menu_id !== menuId) return false;
        if (extrasSignature(item.extras) !== signature) return false;
        const itemVariantKey = item.variants || item.variant_text || '';
        return String(itemVariantKey) === String(variantKey);
      });
    };

    const addMenuItem = (menu, selectedExtras = [], quantity = 1, variantMeta = {}) => {
      const extras = selectedExtras.map((extra) => ({
        id: extra.id,
        title: extra.title,
        price: Number(extra.price || 0),
      }));
      const variants = variantMeta.variants ?? null;
      const variantText = variantMeta.variant_text || '';
      const unitPrice = Number(
        variantMeta.unit_price ?? calcUnitPrice(menu.price, extras)
      );
      const existing = findMatchingItem(menu.id, extras, variants, variantText);

      if (existing) {
        existing.quantity = Math.min(99, existing.quantity + quantity);
      } else {
        cartItems.value.push({
          key: `new-${menu.id}-${variants || variantText || 'plain'}-${extrasSignature(extras) || 'x'}-${++itemKeyCounter}`,
          menu_id: menu.id,
          name: menu.name,
          hidden_from_customer: isMenuHiddenFromCustomers(menu),
          base_price: Number(menu.price || 0),
          extras,
          variants,
          variant_text: variantText,
          unit_price: unitPrice,
          quantity,
        });
      }

      menuSearch.value = '';
      highlightedIndex.value = 0;
      errors.items = '';
      if (isMobile.value) {
        mobilePane.value = 'cart';
      }
    };

    const selectMenuForAdd = async (menu) => {
      if (menuNeedsCustomizer(menu)) {
        pickerMenu.value = menu;
        pickerExtras.value = [];
        pickerQty.value = 1;
        pickerError.value = '';
        await nextTick();
        resetVariants(menu.price, true);
        return;
      }
      addMenuItem(menu, [], 1);
      nextTick(() => searchInput.value?.focus());
    };

    const togglePickerExtra = (extraId) => {
      const index = pickerExtras.value.indexOf(extraId);
      if (index === -1) pickerExtras.value.push(extraId);
      else pickerExtras.value.splice(index, 1);
    };

    const canConfirmPicker = () => {
      if (!pickerMenu.value) return false;
      if (!hasVariants.value) return true;
      if (isAdditivePricing.value) {
        return variantOptions.value.every((group) => selectedRadio.value[String(group.id)] !== undefined);
      }
      if (variantOptions.value.length && !selectedVariantId.value) return false;
      return true;
    };

    const confirmPickerAdd = () => {
      if (!pickerMenu.value) return;
      pickerError.value = '';
      if (!canConfirmPicker()) {
        pickerError.value = 'لطفاً گزینه‌های الزامی متغیر را انتخاب کنید';
        return;
      }

      const extrasTotal = pickerSelectedExtras.value.reduce((sum, extra) => sum + Number(extra.price || 0), 0);
      const base = hasVariants.value
        ? Number(variantUnitPrice.value || 0)
        : Number(pickerMenu.value.price || 0);

      addMenuItem(pickerMenu.value, pickerSelectedExtras.value, pickerQty.value, {
        variants: selectedVariantId.value || null,
        variant_text: selectedVariantText.value,
        unit_price: base + extrasTotal,
      });
      cancelPicker();
      nextTick(() => searchInput.value?.focus());
    };

    const changeQty = (index, delta) => {
      const item = cartItems.value[index];
      const next = item.quantity + delta;
      if (next >= 1 && next <= 99) item.quantity = next;
    };

    const removeItem = (index) => {
      cartItems.value.splice(index, 1);
    };

    const addFirstFiltered = () => {
      const menu = filteredMenus.value[highlightedIndex.value] || filteredMenus.value[0];
      if (menu) selectMenuForAdd(menu);
    };

    const highlightNext = () => {
      if (!filteredMenus.value.length) return;
      highlightedIndex.value = (highlightedIndex.value + 1) % filteredMenus.value.length;
    };

    const highlightPrev = () => {
      if (!filteredMenus.value.length) return;
      highlightedIndex.value = (highlightedIndex.value - 1 + filteredMenus.value.length) % filteredMenus.value.length;
    };

    const focusMenu = () => {
      mobilePane.value = 'menu';
      nextTick(() => searchInput.value?.focus());
    };

    const validate = () => {
      errors.table_number = '';
      errors.address = '';
      errors.items = '';
      errors.tenders = '';
      submitError.value = '';

      if (formData.type === 'on-table') {
        if (useSeatingPicker.value && !formData.table_id) {
          errors.table_number = 'انتخاب میز الزامی است';
          nextTick(() => tableInput.value?.focus());
          return false;
        }
        if (!useSeatingPicker.value && !formData.table_number) {
          errors.table_number = 'شماره میز الزامی است';
          nextTick(() => tableInput.value?.focus());
          return false;
        }
      }

      if (formData.type === 'delivery' && !formData.address?.trim()) {
        errors.address = 'آدرس تحویل الزامی است';
        mobilePane.value = 'cart';
        return false;
      }

      if (!cartItems.value.length) {
        errors.items = 'حداقل یک محصول اضافه کنید';
        mobilePane.value = 'menu';
        return false;
      }

      if (formData.payment_mode === 'paid' && paidPayable.value > 0 && !tenderState.value.valid) {
        errors.tenders = 'روش دریافت را مشخص کنید';
        mobilePane.value = 'cart';
        return false;
      }

      return true;
    };

    const missingCustomerFields = () => {
      const missing = [];
      if (!formData.customer_name?.trim()) missing.push('نام');
      if (!formData.phone_number?.trim()) missing.push('شماره همراه');
      return missing;
    };

    const incompleteConfirmMessage = computed(() => {
      const missing = missingCustomerFields();
      if (!missing.length) return '';
      return `${missing.join(' و ')} وارد نشده. سفارش بدون این اطلاعات ثبت شود؟`;
    });

    const customerNameForSubmit = () => {
      const name = formData.customer_name?.trim();
      return name || INCOMPLETE_CUSTOMER_LABEL;
    };

    const submit = () => {
      if (!validate()) return;
      if (missingCustomerFields().length) {
        incompleteConfirmOpen.value = true;
        return;
      }
      postOrder();
    };

    const confirmIncompleteSubmit = () => {
      postOrder();
    };

    const postOrder = async () => {
      const url = props.createUrl || `/venues/${props.restaurantId}/orders/create`;
      isLoading.value = true;
      submitError.value = '';

      try {
        const response = await axios.post(url, {
          type: formData.type,
          table_id: formData.type === 'on-table' && useSeatingPicker.value
            ? Number(formData.table_id)
            : null,
          table_number: formData.type === 'on-table' && !useSeatingPicker.value
            ? formData.table_number
            : null,
          customer_name: customerNameForSubmit(),
          phone_number: formData.phone_number?.trim() || null,
          address: formData.type === 'delivery' ? formData.address : null,
          message: formData.message || null,
          payment_mode: formData.payment_mode,
          tenders: formData.payment_mode === 'paid' ? tenderState.value.tenders : [],
          open_account: formData.payment_mode === 'paid' ? (tenderState.value.open_account || null) : null,
          items: cartItems.value.map((item) => ({
            menu_id: item.menu_id,
            quantity: item.quantity,
            extras: (item.extras || []).map((extra) => extra.id),
            variants: item.variants || null,
            variant_text: item.variant_text || null,
            unit_price: item.unit_price,
          })),
        });

        if (!response.data?.success) {
          throw new Error(response.data?.message || 'خطا در ثبت سفارش');
        }

        emit('created', response.data);
        resetForm();
        emit('close');
      } catch (error) {
        submitError.value = error.response?.data?.message || error.message || 'خطا در ثبت سفارش';
      } finally {
        isLoading.value = false;
      }
    };

    const requestClose = () => {
      if (isLoading.value) return;
      resetForm();
      emit('close');
    };

    const handleEscape = (event) => {
      if (!props.isOpen) return;
      if (event.key === 'Escape') {
        if (incompleteConfirmOpen.value) {
          incompleteConfirmOpen.value = false;
          return;
        }
        if (customerSuggest.open) {
          customerSuggest.open = null;
          return;
        }
        if (pickerMenu.value) cancelPicker();
        else requestClose();
      }
    };

    const handleThemeChange = (event) => {
      theme.value = event.detail?.theme === 'dark' ? 'dark' : 'light';
    };

    watch(
      () => props.isOpen,
      async (open) => {
        if (open) {
          syncTheme();
          syncMobile();
          resetForm();
          await fetchMenuItems();
          document.body.style.overflow = 'hidden';
          await nextTick();
          searchInput.value?.focus();
        } else {
          document.body.style.overflow = '';
        }
      }
    );

    watch(
      () => [props.restaurantId, props.menuItems, props.seatingTables, props.allowSeatingControl],
      () => {
        menuCacheKey.value = null;
        menuItems.value = [];
        expandedCategories.value = [];
        allowSeating.value = Boolean(props.allowSeatingControl);
        seatingTables.value = Array.isArray(props.seatingTables) ? [...props.seatingTables] : [];
      },
      { deep: true }
    );

    watch(filteredMenus, () => {
      highlightedIndex.value = 0;
    });

    watch(
      () => formData.type,
      async (type) => {
        if (type === 'on-table') {
          await nextTick();
          if ((useSeatingPicker.value && !formData.table_id) || (!useSeatingPicker.value && !formData.table_number)) {
            tableInput.value?.focus();
          }
        }
      }
    );

    onMounted(() => {
      syncTheme();
      syncMobile();
      window.addEventListener('resize', syncMobile);
      window.addEventListener('app-theme-change', handleThemeChange);
      document.addEventListener('keydown', handleEscape);
    });

    onUnmounted(() => {
      window.removeEventListener('resize', syncMobile);
      window.removeEventListener('app-theme-change', handleThemeChange);
      document.removeEventListener('keydown', handleEscape);
      document.body.style.overflow = '';
      clearCustomerSuggest();
    });

    return {
      theme,
      isLoading,
      isMobile,
      mobilePane,
      formData,
      errors,
      typeOptions,
      menuSearch,
      menuLoading,
      menuLoadError,
      isSearching,
      hiddenItemNote,
      isMenuHidden,
      filteredMenus,
      menuCategorySections,
      isCategoryExpanded,
      toggleCategory,
      menuCategoryLabel,
      cartItems,
      cartCount,
      estimatedTotal,
      paidPayable,
      onTendersChange,
      pickerMenu,
      pickerExtras,
      pickerExtraSections,
      pickerQty,
      pickerLineTotal,
      pickerError,
      highlightedIndex,
      submitError,
      incompleteConfirmOpen,
      incompleteConfirmMessage,
      confirmIncompleteSubmit,
      searchInput,
      tableInput,
      useSeatingPicker,
      seatingTables,
      seatingOptionLabel,
      hasVariants,
      variantOptions,
      selectedRadio,
      selectOption,
      isOptionEnabled,
      getPriceDiffForOption,
      isDefaultOption,
      formatPrice,
      selectMenuForAdd,
      togglePickerExtra,
      confirmPickerAdd,
      cancelPicker,
      changeQty,
      removeItem,
      addFirstFiltered,
      highlightNext,
      highlightPrev,
      focusMenu,
      submit,
      requestClose,
      customerSuggest,
      visibleCustomerSuggestions,
      onCustomerQuery,
      onCustomerFocus,
      onCustomerBlur,
      onCustomerKeydown,
      applyCustomerSuggestion,
    };
  },
};
</script>

<style scoped>
.qo-shell {
  --bg: #FEFEFE;
  --panel: #FEFEFE;
  --panel-soft: #00000008;
  --border: #DFDFDF;
  --text: #1D1D1D;
  --muted: #585959;
  --brand: #e32652;
  --brand-strong: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.12);
  --danger: #dc2626;
  --success: #059669;
  --shadow: 0 24px 64px rgba(0, 0, 0, 0.22);
  --backdrop: rgba(0, 0, 0, 0.55);
  --chip: #00000008;
  --row-hover: #00000008;
  --input-bg: #FEFEFE;

  padding: 0.75rem;
  color: var(--text);
}

.qo-shell[data-theme='dark'] {
  --bg: #0C0C0C;
  --panel: #141414;
  --panel-soft: #212121;
  --border: #2D2D2D;
  --text: #EFEFEF;
  --muted: #B3B3B3;
  --brand: #e32652;
  --brand-strong: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.22);
  --shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
  --backdrop: rgba(0, 0, 0, 0.72);
  --chip: rgba(255, 255, 255, 0.06);
  --row-hover: rgba(255, 255, 255, 0.04);
  --input-bg: #212121;
}

.qo-modal {
  width: min(1080px, 100%);
  max-height: min(92vh, 900px);
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 10px;
  box-shadow: var(--shadow);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.qo-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.15rem;
  border-bottom: 1px solid var(--border);
  background: var(--panel-soft);
}

.qo-header-main {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.qo-header-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--brand-soft);
  color: var(--brand);
  font-size: 1.1rem;
}

.qo-header h3 {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 800;
}

.qo-subtitle {
  margin: 0.15rem 0 0;
  color: var(--muted);
  font-size: 0.82rem;
}

.qo-close {
  width: 40px;
  height: 40px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  font-size: 1.15rem;
}

.qo-close:hover {
  background: var(--chip);
  color: var(--text);
}

.qo-type-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.15rem;
  border-bottom: 1px solid var(--border);
}

.qo-type-chip,
.qo-pay-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  border: 1px solid var(--border);
  background: var(--chip);
  color: var(--text);
  border-radius: 10px;
  padding: 0.45rem 0.85rem;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: 0.15s ease;
}

.qo-type-chip.active,
.qo-pay-chip.active {
  background: var(--brand);
  border-color: var(--brand);
  color: #fff;
}

.qo-table-inline {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  margin-inline-start: auto;
}

.qo-table-inline label {
  font-size: 0.82rem;
  color: var(--muted);
  font-weight: 700;
}

.qo-table-inline input,
.qo-table-inline select {
  width: 88px;
  padding: 0.45rem 0.6rem;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text);
  font: inherit;
}

.qo-table-inline select {
  width: auto;
  min-width: 140px;
  max-width: 220px;
}

.qo-mobile-tabs {
  display: none;
  border-bottom: 1px solid var(--border);
}

.qo-mobile-tab {
  flex: 1;
  border: none;
  background: transparent;
  color: var(--muted);
  padding: 0.75rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
}

.qo-mobile-tab.active {
  color: var(--brand);
  box-shadow: inset 0 -2px 0 var(--brand);
}

.qo-tab-badge {
  min-width: 1.25rem;
  height: 1.25rem;
  border-radius: 10px;
  background: var(--brand);
  color: #fff;
  font-size: 0.72rem;
  display: inline-grid;
  place-items: center;
  padding: 0 0.3rem;
}

.qo-body {
  flex: 1;
  min-height: 0;
  display: grid;
  grid-template-columns: 1.25fr 0.95fr;
}

.qo-pane {
  min-height: 0;
  display: flex;
  flex-direction: column;
}

.qo-menu-pane {
  border-inline-end: 1px solid var(--border);
  padding: 0.85rem;
  gap: 0.75rem;
  overflow: hidden;
}

.qo-menu-pane.has-picker {
  padding: 0;
}

.qo-menu-stack {
  min-height: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  overflow: hidden;
  height: 100%;
}

.qo-search-wrap {
  position: relative;
  display: flex;
  align-items: center;
  flex: 0 0 auto;
}

.qo-search-wrap > i {
  position: absolute;
  inset-inline-start: 0.85rem;
  color: var(--muted);
  pointer-events: none;
}

.qo-search {
  width: 100%;
  padding: 0.8rem 3rem 0.8rem 2.4rem;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text);
  font: inherit;
  font-size: 0.95rem;
}

.qo-search:focus {
  outline: none;
  border-color: var(--brand);
  box-shadow: 0 0 0 3px var(--brand-soft);
}

.qo-kbd {
  position: absolute;
  inset-inline-start: 0.65rem;
  font-size: 0.7rem;
  color: var(--muted);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 0.15rem 0.35rem;
  background: var(--panel-soft);
}

.qo-hint {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin: 0;
  padding: 0.75rem;
  color: var(--muted);
  font-size: 0.88rem;
}

.qo-hint.error {
  color: var(--danger);
}

.qo-menu-list {
  list-style: none;
  margin: 0;
  padding: 0;
  overflow: auto;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  flex: 1;
  min-height: 0;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
}

.qo-category-list {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  overflow-x: hidden;
  overflow-y: auto;
  flex: 1;
  min-height: 0;
  padding: 0.1rem 0.05rem 1rem;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
}

.qo-category {
  flex: 0 0 auto;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--panel-soft);
  overflow: hidden;
}

.qo-category.open {
  background: var(--panel);
  box-shadow: 0 1px 0 rgba(15, 23, 42, 0.04);
}

.qo-category-toggle {
  width: 100%;
  min-height: 48px;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  border: 0;
  background: transparent;
  color: var(--text);
  padding: 0.85rem 0.9rem;
  cursor: pointer;
  text-align: start;
}

.qo-category-toggle:hover {
  background: var(--row-hover);
}

.qo-category-chevron {
  width: 26px;
  height: 26px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--chip);
  color: var(--muted);
  font-size: 0.72rem;
  transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease;
  flex: 0 0 auto;
}

.qo-category.open .qo-category-chevron {
  transform: rotate(180deg);
  background: var(--brand-soft);
  color: var(--brand);
}

.qo-category-title {
  flex: 1 1 auto;
  min-width: 0;
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.35;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.qo-category-count {
  flex: 0 0 auto;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--muted);
  background: var(--chip);
  border-radius: 10px;
  padding: 0.2rem 0.5rem;
  font-variant-numeric: tabular-nums;
  line-height: 1.2;
}

.qo-category-items {
  display: flex;
  flex-direction: column;
  flex: none !important;
  overflow: visible !important;
  min-height: 0;
  max-height: none;
  padding: 0.3rem .45rem .55rem;
  gap: 0.3rem;
  border-top: 1px solid var(--border);
  margin-top: 0;
}

.qo-category-items .qo-menu-row {
  min-height: 48px;
  padding: 0.7rem 0.75rem;
  background: var(--panel-soft);
  border-color: transparent;
}

.qo-category-items .qo-menu-row:hover,
.qo-category-items .qo-menu-row.highlighted {
  background: var(--row-hover);
  border-color: var(--border);
}

.qo-cat-hint {
  font-size: 0.68rem;
  font-weight: 600;
  color: var(--muted);
  background: var(--chip);
  border-radius: 10px;
  padding: 0.1rem 0.4rem;
  max-width: 8.5rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.qo-menu-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.75rem 0.85rem;
  border-radius: 10px;
  border: 1px solid transparent;
  cursor: pointer;
  transition: 0.12s ease;
  flex: 0 0 auto;
  min-width: 0;
}

.qo-menu-row:hover,
.qo-menu-row.highlighted {
  background: var(--row-hover);
  border-color: var(--border);
}

.qo-menu-info {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.4rem;
  min-width: 0;
  flex: 1 1 auto;
}

.qo-menu-info strong {
  font-size: 0.92rem;
  line-height: 1.35;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 100%;
}

.qo-extras-badge {
  font-size: 0.68rem;
  font-weight: 700;
  color: var(--brand);
  background: var(--brand-soft);
  border-radius: 10px;
  padding: 0.1rem 0.4rem;
  flex: 0 0 auto;
}

.qo-hidden-note {
  color: #9a3412;
  font-size: 0.72rem;
  font-weight: 650;
  line-height: 1.45;
  flex: 1 1 100%;
}

.qo-hidden-badge {
  font-size: 0.68rem;
  font-weight: 700;
  color: #9a3412;
  background: rgba(245, 158, 11, 0.16);
  border-radius: 10px;
  padding: 0.1rem 0.4rem;
  flex: 0 0 auto;
}

.qo-menu-row.is-hidden {
  background: rgba(245, 158, 11, 0.08);
}

.qo-shell[data-theme='dark'] .qo-hidden-note,
.qo-shell[data-theme='dark'] .qo-hidden-badge {
  color: #fbbf24;
}

.qo-shell[data-theme='dark'] .qo-hidden-badge,
.qo-shell[data-theme='dark'] .qo-menu-row.is-hidden {
  background: rgba(245, 158, 11, 0.14);
}

.qo-menu-meta {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex: 0 0 auto;
}

.qo-menu-price {
  color: var(--muted);
  font-size: 0.85rem;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.qo-add-icon {
  width: 28px;
  height: 28px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--brand-soft);
  color: var(--brand);
  font-size: 0.75rem;
  flex: 0 0 auto;
}

.qo-picker {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  border: none;
  border-radius: 0;
  padding: 0;
  background: var(--panel);
  overflow: hidden;
}

.qo-picker-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  flex-shrink: 0;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border);
  background: var(--panel-soft);
}

.qo-picker-header strong {
  display: block;
  font-size: 0.98rem;
}

.qo-picker-close {
  border: none;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  flex-shrink: 0;
}

.qo-picker-close:hover {
  background: var(--chip);
  color: var(--text);
}

.qo-picker-base {
  margin: 0.25rem 0 0;
  color: var(--muted);
  font-size: 0.82rem;
}

.qo-picker-scroll {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  overflow-x: hidden;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  padding: 0.85rem 1rem;
  display: grid;
  gap: 0.85rem;
  align-content: start;
}

.qo-picker-section label {
  display: block;
  font-size: 0.8rem;
  font-weight: 700;
  margin-bottom: 0.4rem;
  color: var(--muted);
}

.qo-extra-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.qo-extra-chip {
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text);
  border-radius: 10px;
  padding: 0.4rem 0.65rem;
  font: inherit;
  font-size: 0.8rem;
  cursor: pointer;
  display: inline-flex;
  gap: 0.4rem;
}

.qo-extra-chip.active {
  border-color: var(--brand);
  background: var(--brand-soft);
  color: var(--brand-strong);
}

.qo-extra-chip.disabled,
.qo-extra-chip:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.qo-required {
  color: var(--danger);
  margin-inline-start: 0.15rem;
}

.qo-optional {
  color: var(--muted);
  font-weight: 500;
  font-size: 0.72rem;
}

.qo-picker-section label small {
  margin-inline-start: 0.25rem;
  color: var(--brand);
}

.qo-picker-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-shrink: 0;
  padding: 0.85rem 1rem;
  border-top: 1px solid var(--border);
  background: var(--panel);
}

.qo-qty {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 0.2rem;
  background: var(--input-bg);
}

.qo-qty button {
  width: 30px;
  height: 30px;
  border: none;
  border-radius: 10px;
  background: var(--chip);
  color: var(--text);
  cursor: pointer;
}

.qo-qty button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.qo-qty span {
  min-width: 1.5rem;
  text-align: center;
  font-weight: 700;
}

.qo-qty.compact button {
  width: 26px;
  height: 26px;
}

.qo-cart-pane {
  background: var(--panel-soft);
  min-height: 0;
  overflow: hidden;
}

.qo-cart-scroll {
  flex: 1;
  min-height: 0;
  overflow: auto;
  padding: 0.85rem;
  display: grid;
  gap: 0.85rem;
  align-content: start;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
}

.qo-section {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 0.85rem;
}

.qo-section-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-weight: 800;
  font-size: 0.92rem;
  margin-bottom: 0.75rem;
}

.qo-count {
  color: var(--muted);
  font-size: 0.78rem;
  font-weight: 600;
}

.qo-cart-empty {
  text-align: center;
  color: var(--muted);
  padding: 1.25rem 0.5rem;
}

.qo-cart-empty i {
  font-size: 1.6rem;
  margin-bottom: 0.4rem;
  opacity: 0.7;
}

.qo-cart-empty p {
  margin: 0 0 0.5rem;
}

.qo-link-btn {
  border: none;
  background: transparent;
  color: var(--brand);
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.qo-cart-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.55rem;
}

.qo-cart-item {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  padding-bottom: 0.55rem;
  border-bottom: 1px dashed var(--border);
}

.qo-cart-item:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.qo-cart-item-info {
  display: grid;
  gap: 0.15rem;
  min-width: 0;
}

.qo-cart-item-info strong {
  font-size: 0.88rem;
}

.qo-cart-extra {
  font-size: 0.75rem;
  color: var(--muted);
}

.qo-cart-line-price {
  font-size: 0.8rem;
  color: var(--muted);
  font-variant-numeric: tabular-nums;
}

.qo-cart-controls {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-shrink: 0;
}

.qo-remove {
  width: 30px;
  height: 30px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--danger);
  cursor: pointer;
}

.qo-form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.65rem;
}

.qo-suggest-field {
  position: relative;
}

.qo-suggest-wrap {
  position: relative;
}

.qo-suggest-list {
  position: absolute;
  z-index: 40;
  bottom: calc(100% + 4px);
  top: auto;
  inset-inline: 0;
  margin: 0;
  padding: 0.3rem;
  list-style: none;
  max-height: 11.5rem;
  overflow-y: auto;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--panel);
  box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.12);
}

.qo-suggest-item {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.65rem;
  padding: 0.55rem 0.65rem;
  border-radius: 9px;
  cursor: pointer;
}

.qo-suggest-item strong {
  font-size: 0.84rem;
  font-weight: 700;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.qo-suggest-item span {
  flex-shrink: 0;
  font-size: 0.78rem;
  color: var(--muted);
  font-variant-numeric: tabular-nums;
}

.qo-suggest-item.active,
.qo-suggest-item:hover {
  background: var(--brand-soft);
}

.qo-field {
  display: grid;
  gap: 0.35rem;
  margin-top: 0.65rem;
}

.qo-field:first-child {
  margin-top: 0;
}

.qo-field label {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--muted);
}

.qo-field input,
.qo-field textarea,
.qo-table-inline input,
.qo-table-inline select {
  width: 100%;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--input-bg);
  color: var(--text);
  padding: 0.65rem 0.75rem;
  font: inherit;
}

.qo-field input:focus,
.qo-field textarea:focus,
.qo-table-inline input:focus,
.qo-table-inline select:focus {
  outline: none;
  border-color: var(--brand);
  box-shadow: 0 0 0 3px var(--brand-soft);
}

.qo-field input.has-error,
.qo-field textarea.has-error,
.qo-table-inline input.has-error,
.qo-table-inline select.has-error {
  border-color: var(--danger);
}

.qo-pay-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.qo-field-error {
  margin: 0.35rem 0 0;
  color: var(--danger);
  font-size: 0.8rem;
}

.qo-footer {
  border-top: 1px solid var(--border);
  padding: 0.85rem;
  background: var(--panel);
  display: grid;
  gap: 0.55rem;
}

.qo-total {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
}

.qo-total span {
  color: var(--muted);
  font-size: 0.85rem;
}

.qo-total strong {
  font-size: 1.2rem;
  font-variant-numeric: tabular-nums;
}

.qo-footer-actions {
  display: flex;
  gap: 0.55rem;
}

.qo-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  border: none;
  border-radius: 10px;
  padding: 0.75rem 1rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
  transition: 0.15s ease;
}

.qo-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.qo-btn-primary {
  background: var(--brand);
  color: #fff;
}

.qo-btn-primary:hover:not(:disabled) {
  background: var(--brand-strong);
}

.qo-btn-ghost {
  background: var(--chip);
  color: var(--text);
  border: 1px solid var(--border);
}

.qo-submit {
  flex: 1;
}

.qo-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #fff;
  border-radius: 50%;
  display: inline-block;
  animation: qo-spin 0.7s linear infinite;
}

.qo-hint .qo-spinner {
  border-color: rgba(100, 116, 139, 0.35);
  border-top-color: var(--muted);
}

@keyframes qo-spin {
  to { transform: rotate(360deg); }
}

.qo-fade-enter-active,
.qo-fade-leave-active {
  transition: opacity 0.18s ease;
}

.qo-fade-enter-from,
.qo-fade-leave-to {
  opacity: 0;
}

.qo-fade-enter-active .qo-modal,
.qo-fade-leave-active .qo-modal {
  transition: transform 0.18s ease;
}

.qo-fade-enter-from .qo-modal,
.qo-fade-leave-to .qo-modal {
  transform: translateY(10px) scale(0.98);
}

@media (max-width: 860px) {
  .qo-shell {
    padding: 0;
    align-items: stretch;
  }

  .qo-modal {
    width: 100%;
    max-height: 100%;
    height: 100%;
    border-radius: 0;
  }

  .qo-header {
    padding: 0.85rem 1rem;
    gap: 0.75rem;
  }

  .qo-header-icon {
    width: 36px;
    height: 36px;
    font-size: 1rem;
  }

  .qo-header h3 {
    font-size: 1.05rem;
  }

  .qo-subtitle {
    font-size: 0.78rem;
  }

  .qo-type-bar {
    padding: 0.65rem 0.85rem;
  }

  .qo-mobile-tabs {
    display: flex;
    flex: 0 0 auto;
  }

  .qo-body {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    grid-template-columns: unset;
  }

  .qo-pane {
    display: none;
  }

  .qo-pane.is-active {
    display: flex;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
  }

  .qo-menu-pane {
    border-inline-end: none;
    padding: 0.75rem 0.75rem 0;
  }

  .qo-menu-pane.has-picker {
    padding: 0;
  }

  .qo-menu-stack {
    gap: 0.65rem;
  }

  .qo-category-list {
    gap: 0.5rem;
    padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px));
  }

  .qo-category-toggle {
    min-height: 52px;
    padding: 0.9rem 0.85rem;
  }

  .qo-category-title {
    font-size: 0.98rem;
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  .qo-category-items .qo-menu-row,
  .qo-menu-list > .qo-menu-row {
    min-height: 52px;
    gap: 0.55rem;
  }

  .qo-menu-info strong {
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  .qo-menu-price {
    font-size: 0.8rem;
  }

  .qo-form-grid {
    grid-template-columns: 1fr;
  }

  .qo-table-inline {
    width: 100%;
    margin-inline-start: 0;
  }

  .qo-table-inline input,
  .qo-table-inline select {
    flex: 1;
    width: auto;
    max-width: none;
  }

  .qo-cart-pane.is-active {
    padding: 0;
  }
}

@media (max-width: 420px) {
  .qo-type-chip span {
    font-size: 0.8rem;
  }

  .qo-menu-meta {
    gap: 0.35rem;
  }

  .qo-cat-hint {
    max-width: 6.5rem;
  }
}
</style>
