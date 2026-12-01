<template>
  <teleport to="body">
    <transition name="modal-fade">
      <div v-if="isOpen" class="edit-modal-shell panel-modal-overlay panel-modal-overlay--center" :data-theme="theme" :data-brand="brand" @click.self="requestClose">
        <div class="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-order-title">
          <header class="edit-modal-header">
            <div class="header-main">
              <div class="header-icon">
                <i class="fa-solid fa-pen-to-square"></i>
              </div>
              <div>
                <h3 id="edit-order-title">ویرایش سفارش #{{ order?.id }}</h3>
                <div v-if="order" class="header-badges">
                  <span class="status-tag" :data-status="order.status">{{ order.status_label }}</span>
                  <span class="type-tag" :data-type="order.type">{{ getTypeLabel(order.type) }}</span>
                </div>
              </div>
            </div>
            <button type="button" class="close-btn" aria-label="بستن" @click="requestClose">
              <i class="fa-solid fa-times"></i>
            </button>
          </header>

          <nav class="edit-tabs">
            <button
              type="button"
              :class="['edit-tab', { active: activeTab === 'details' }]"
              @click="activeTab = 'details'"
            >
              <i class="fa-solid fa-user"></i>
              جزئیات
            </button>
            <button
              type="button"
              :class="['edit-tab', { active: activeTab === 'items' }]"
              @click="activeTab = 'items'"
            >
              <i class="fa-solid fa-utensils"></i>
              محصولات
              <span class="tab-count">{{ editItems.length }}</span>
            </button>
          </nav>

          <form class="edit-modal-body" @submit.prevent="submit">
            <div v-show="activeTab === 'details'" class="tab-panel">
              <div class="form-section">
                <label class="section-label">نوع سفارش</label>
                <div class="type-cards">
                  <button
                    v-for="typeOption in typeOptions"
                    :key="typeOption.value"
                    type="button"
                    :class="['type-card', { active: formData.type === typeOption.value }]"
                    @click="formData.type = typeOption.value"
                  >
                    <i :class="typeOption.icon"></i>
                    <span>{{ typeOption.label }}</span>
                  </button>
                </div>
              </div>

              <div v-if="formData.type === 'on-table'" class="form-section">
                <label class="section-label" for="edit-table">شماره میز *</label>
                <input
                  id="edit-table"
                  v-model.number="formData.table_number"
                  type="number"
                  min="1"
                  class="form-input"
                  :class="{ 'has-error': errors.table_number }"
                  placeholder="مثال: 5"
                />
                <p v-if="errors.table_number" class="field-error">{{ errors.table_number }}</p>
              </div>

              <div class="form-grid">
                <div class="form-section">
                  <label class="section-label" for="edit-name">نام مشتری</label>
                  <input
                    id="edit-name"
                    v-model="formData.customer_name"
                    type="text"
                    class="form-input"
                    placeholder="نام مشتری"
                  />
                </div>
                <div class="form-section">
                  <label class="section-label" for="edit-phone">شماره تلفن</label>
                  <input
                    id="edit-phone"
                    v-model="formData.phone_number"
                    type="tel"
                    class="form-input"
                    placeholder="09123456789"
                    dir="ltr"
                  />
                </div>
              </div>

              <div v-if="formData.type === 'delivery'" class="form-section">
                <label class="section-label" for="edit-address">آدرس تحویل *</label>
                <textarea
                  id="edit-address"
                  v-model="formData.address"
                  class="form-textarea"
                  :class="{ 'has-error': errors.address }"
                  placeholder="آدرس کامل تحویل"
                  rows="3"
                ></textarea>
                <p v-if="errors.address" class="field-error">{{ errors.address }}</p>
              </div>

              <div class="form-section">
                <label class="section-label" for="edit-notes">توضیحات</label>
                <textarea
                  id="edit-notes"
                  v-model="formData.message"
                  class="form-textarea"
                  placeholder="توضیحات سفارش (الرژی، پیش‌خدمت و...)"
                  rows="3"
                ></textarea>
              </div>
            </div>

            <div v-show="activeTab === 'items'" class="tab-panel">
              <div v-if="editItems.length" class="items-editor">
                <transition-group name="item-list" tag="ul" class="items-list">
                  <li v-for="(item, index) in editItems" :key="item.key" class="item-card">
                    <div class="item-info">
                      <strong>{{ item.name }}</strong>
                      <span v-if="item.variant_title" class="item-variant">{{ item.variant_title }}</span>
                      <span v-for="extra in item.extras || []" :key="extra.id || extra.title" class="item-extra-tag">
                        + {{ extra.title }}
                      </span>
                      <span v-if="item.unit_price" class="item-price">{{ formatPrice(item.unit_price) }}</span>
                    </div>
                    <div class="item-controls">
                      <div class="qty-stepper">
                        <button type="button" class="qty-btn" :disabled="item.quantity <= 1" @click="changeQty(index, -1)">
                          <i class="fa-solid fa-minus"></i>
                        </button>
                        <span class="qty-value">{{ item.quantity }}</span>
                        <button type="button" class="qty-btn" @click="changeQty(index, 1)">
                          <i class="fa-solid fa-plus"></i>
                        </button>
                      </div>
                      <button type="button" class="remove-btn" title="حذف" @click="removeItem(index)">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </div>
                  </li>
                </transition-group>
              </div>

              <div v-else class="items-empty">
                <i class="fa-solid fa-box-open"></i>
                <p>هیچ محصولی در سفارش نیست</p>
              </div>

              <div class="add-item-section">
                <label class="section-label">افزودن محصول</label>
                <div class="menu-search-wrap">
                  <i class="fa-solid fa-search"></i>
                  <input
                    v-model="menuSearch"
                    type="text"
                    class="form-input search-input"
                    placeholder="جستجوی نام محصول..."
                    @focus="menuDropdownOpen = true"
                  />
                  <div v-if="menuLoading" class="search-loading">
                    <span class="spinner"></span>
                  </div>
                </div>

                <transition name="dropdown-fade">
                  <ul v-if="menuDropdownOpen && filteredMenus.length" class="menu-dropdown">
                    <li v-if="!menuSearch.trim()" class="dropdown-hint">محصولات پیشنهادی</li>
                    <li
                      v-for="menu in filteredMenus"
                      :key="menu.id"
                      class="menu-option"
                      @click="selectMenuForAdd(menu)"
                    >
                      <span class="menu-name">
                        {{ menu.name }}
                        <span v-if="isMenuHidden(menu)" class="hidden-item-badge">خارج از دسترس مشتری</span>
                        <span v-if="menu.extras?.length" class="has-extras-badge">افزودنی</span>
                      </span>
                      <span class="menu-price">{{ formatPrice(menu.price) }}</span>
                    </li>
                  </ul>
                </transition>

                <div v-if="pickerMenu" class="item-picker">
                  <div class="picker-header">
                    <strong>{{ pickerMenu.name }}</strong>
                    <button type="button" class="picker-close" @click="cancelPicker">
                      <i class="fa-solid fa-times"></i>
                    </button>
                  </div>
                  <p v-if="isMenuHidden(pickerMenu)" class="hidden-item-hint">خارج از دسترس مشتری — در صورت درخواست قابل ثبت است</p>

                  <p class="picker-base-price">قیمت پایه: {{ formatPrice(pickerMenu.price) }}</p>

                  <template v-if="pickerExtraSections.length">
                    <div v-for="section in pickerExtraSections" :key="`picker-extra-${section.id}`" class="picker-extras">
                      <label class="section-label">{{ section.title }}</label>
                      <div class="extras-grid">
                        <button
                          v-for="extra in section.items"
                          :key="extra.id"
                          type="button"
                          :class="['extra-chip', { active: pickerExtras.includes(extra.id) }]"
                          @click="togglePickerExtra(extra.id)"
                        >
                          <span>{{ extra.title }}</span>
                          <span class="extra-chip-price">+{{ formatPrice(extra.price) }}</span>
                        </button>
                      </div>
                    </div>
                  </template>

                  <div class="picker-footer">
                    <div class="qty-stepper">
                      <button type="button" class="qty-btn" :disabled="pickerQty <= 1" @click="pickerQty = Math.max(1, pickerQty - 1)">
                        <i class="fa-solid fa-minus"></i>
                      </button>
                      <span class="qty-value">{{ pickerQty }}</span>
                      <button type="button" class="qty-btn" @click="pickerQty = Math.min(99, pickerQty + 1)">
                        <i class="fa-solid fa-plus"></i>
                      </button>
                    </div>
                    <button type="button" class="btn btn-primary picker-add-btn" @click="confirmPickerAdd">
                      افزودن — {{ formatPrice(pickerLineTotal) }}
                    </button>
                  </div>
                </div>

                <p v-if="menuLoadError" class="no-results error-text">
                  <i class="fa-solid fa-circle-exclamation"></i> {{ menuLoadError }}
                </p>
                <p v-else-if="!menuLoading && !menuItems.length" class="no-results">
                  محصولی در منوی رستوران یافت نشد
                </p>
                <p v-else-if="menuSearch && !menuLoading && menuItems.length && !filteredMenus.length" class="no-results">
                  محصولی با این نام یافت نشد
                </p>
              </div>

              <p v-if="errors.items" class="field-error items-error">{{ errors.items }}</p>
            </div>
          </form>

          <footer class="edit-modal-footer">
            <div class="footer-summary">
              <span class="summary-label">جمع کل</span>
              <span class="summary-total">{{ estimatedTotalFormatted }}</span>
              <span v-if="isDirty" class="unsaved-badge">تغییرات ذخیره نشده</span>
              <p v-if="paymentPreview && paymentPreview.action !== 'none'" class="payment-preview" :data-action="paymentPreview.action">
                <i :class="paymentPreview.action === 'refund' ? 'fa-solid fa-rotate-left' : 'fa-solid fa-credit-card'"></i>
                <span v-if="paymentPreview.action === 'refund'">
                  پس از ذخیره، {{ formatPrice(paymentPreview.amount) }}  به مشتری بازمی‌گردد
                </span>
                <span v-else>
                  پس از ذخیره، {{ formatPrice(paymentPreview.amount) }}  را دستی از مشتری دریافت کنید — پیامک برای مشتری ارسال می‌شود
                </span>
              </p>
            </div>
            <div class="footer-actions">
              <button type="button" class="btn btn-secondary" :disabled="isLoading" @click="requestClose">
                انصراف
              </button>
              <button type="button" class="btn btn-primary" :disabled="isLoading || !isDirty" @click="submit">
                <span v-if="isLoading" class="spinner"></span>
                {{ isLoading ? 'در حال ذخیره...' : 'ذخیره تغییرات' }}
              </button>
            </div>
          </footer>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import { filterAndRankMenuItems, isMenuHiddenFromCustomers } from '../../utils/menuItemSearch';

let itemKeyCounter = 0;

export default {
  name: 'EditOrderModal',
  props: {
    isOpen: {
      type: Boolean,
      default: false,
    },
    order: {
      type: Object,
      default: null,
    },
    restaurantId: {
      type: [String, Number],
      default: null,
    },
    menuItems: {
      type: Array,
      default: () => [],
    },
    menuItemsUrl: {
      type: String,
      default: '',
    },
    deliveryCharge: {
      type: Number,
      default: 0,
    },
    currencySign: {
      type: String,
      default: '',
    },
  },
  emits: ['close', 'updated', 'manual-refund-required'],
  setup(props, { emit }) {
    const isLoading = ref(false);
    const activeTab = ref('details');
    const menuSearch = ref('');
    const menuDropdownOpen = ref(false);
    const theme = ref('light');
    const brand = ref('default');
    const menuLoading = ref(false);
    const menuLoadError = ref('');
    const menuItems = ref([]);
    const menuCacheKey = ref(null);
    const localDeliveryCharge = ref(0);
    const pickerMenu = ref(null);
    const pickerExtras = ref([]);
    const pickerQty = ref(1);
    const editItems = ref([]);
    const isDirty = ref(false);
    const errors = reactive({
      table_number: '',
      address: '',
      items: '',
    });

    const formData = reactive({
      type: 'on-table',
      table_number: null,
      customer_name: '',
      phone_number: '',
      address: '',
      message: '',
    });

    const initialSnapshot = ref('');

    const typeOptions = [
      { value: 'on-table', label: 'میز', icon: 'fa-solid fa-utensils' },
      { value: 'takeaway', label: 'بیرون بر', icon: 'fa-solid fa-bag-shopping' },
      { value: 'delivery', label: 'تحویل', icon: 'fa-solid fa-truck' },
    ];

    const getTypeLabel = (type) => {
      const map = { 'on-table': 'میز', takeaway: 'بیرون بر', delivery: 'تحویل' };
      return map[type] || type;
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

    const buildSnapshot = () => JSON.stringify({
      form: { ...formData },
      items: editItems.value.map((item) => ({
        id: item.id,
        menu_id: item.menu_id,
        quantity: item.quantity,
        extras: extrasSignature(item.extras),
      })),
    });

    const markDirty = () => {
      isDirty.value = buildSnapshot() !== initialSnapshot.value;
    };

    const loadFormFromOrder = () => {
      if (!props.order) return;

      formData.type = props.order.type || 'on-table';
      formData.table_number = props.order.table_number || null;
      formData.customer_name = props.order.customer_name || '';
      formData.phone_number = props.order.phone_number || '';
      formData.address = props.order.address || '';
      formData.message = props.order.message || '';

      editItems.value = (props.order.items || []).map((item) => {
        const extras = (item.extras || []).map((extra) => ({
          id: extra.id,
          title: extra.title,
          price: Number(extra.price || 0),
        }));
        const basePrice = Number(item.menu?.price || 0);

        return {
          key: `existing-${item.id}-${++itemKeyCounter}`,
          id: item.id,
          menu_id: item.menu?.id || null,
          name: item.menu?.name || 'محصول',
          variant_title: item.variant_title || '',
          base_price: basePrice,
          extras,
          unit_price: item.unit_price != null && item.unit_price !== ''
            ? Number(item.unit_price)
            : calcUnitPrice(basePrice, extras),
          quantity: item.quantity || 1,
        };
      });

      errors.table_number = '';
      errors.address = '';
      errors.items = '';
      activeTab.value = 'details';
      menuSearch.value = '';
      menuDropdownOpen.value = false;
      cancelPicker();

      initialSnapshot.value = buildSnapshot();
      isDirty.value = false;
    };

    const syncTheme = () => {
      const isGarcon = document.documentElement.getAttribute('data-garcon') === '1'
        || Boolean(document.querySelector('.garcon-root'));
      brand.value = isGarcon ? 'garcon' : 'default';
      const rootTheme = document.documentElement.getAttribute('data-theme');
      theme.value = (rootTheme === 'dark' || isGarcon) ? 'dark' : 'light';
    };

    const applyMenuData = (menus, charge) => {
      menuItems.value = Array.isArray(menus) ? menus : [];
      localDeliveryCharge.value = Number(charge || 0);
      menuCacheKey.value = String(props.restaurantId || '');
      menuLoadError.value = '';
    };

    const fetchMenuItems = async () => {
      const cacheKey = String(props.restaurantId || '');

      if (menuCacheKey.value === cacheKey && menuItems.value.length) {
        return;
      }

      if (props.menuItems?.length) {
        applyMenuData(props.menuItems, props.deliveryCharge);
        return;
      }

      if (!props.menuItemsUrl) {
        menuLoadError.value = 'لیست منو در دسترس نیست. صفحه را رفرش کنید.';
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

        const menus = response.data.menus || [];
        if (!menus.length) {
          menuLoadError.value = 'محصولی در منوی رستوران یافت نشد';
        }

        applyMenuData(menus, response.data.delivery_charge);
      } catch (error) {
        menuItems.value = [];
        menuLoadError.value = error.response?.data?.message || error.message || 'خطا در بارگذاری منو';
        console.error('Failed to load menu:', error);
      } finally {
        menuLoading.value = false;
      }
    };

    const filteredMenus = computed(() => {
      const q = menuSearch.value.trim();
      if (!q) return menuItems.value.slice(0, 8);
      return filterAndRankMenuItems(menuItems.value, q, { limit: 12 });
    });

    const isMenuHidden = (menu) => isMenuHiddenFromCustomers(menu);

    const estimatedTotal = computed(() => {
      let total = editItems.value.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
      if (formData.type === 'delivery' && total > 0) {
        total += localDeliveryCharge.value;
      }
      return total;
    });

    const estimatedTotalFormatted = computed(() => {
      if (props.order?.price_formatted && !isDirty.value) {
        return props.order.price_formatted;
      }
      return formatPrice(estimatedTotal.value);
    });

    const calcGatewayPayable = (amount) => {
      const base = Number(amount || 0);
      if (base <= 0) return 0;
      return Math.ceil(base * 1.05);
    };

    const paymentPreview = computed(() => {
      if (!props.order?.payment?.is_online_paid || !isDirty.value) {
        return null;
      }

      const oldAmount = Number(props.order.payment.paid_amount ?? props.order.price ?? 0);
      const newAmount = estimatedTotal.value;
      const oldPayable = calcGatewayPayable(oldAmount);
      const newPayable = calcGatewayPayable(newAmount);
      const delta = newPayable - oldPayable;

      if (delta === 0) {
        return { action: 'none', amount: 0 };
      }

      return {
        action: delta < 0 ? 'refund' : 'charge',
        amount: Math.abs(delta),
      };
    });

    const validate = () => {
      errors.table_number = '';
      errors.address = '';
      errors.items = '';

      if (formData.type === 'on-table' && !formData.table_number) {
        errors.table_number = 'شماره میز الزامی است';
        activeTab.value = 'details';
        return false;
      }

      if (formData.type === 'delivery' && !formData.address?.trim()) {
        errors.address = 'آدرس تحویل الزامی است';
        activeTab.value = 'details';
        return false;
      }

      if (!editItems.value.length) {
        errors.items = 'حداقل یک محصول باید در سفارش باشد';
        activeTab.value = 'items';
        return false;
      }

      return true;
    };

    const changeQty = (index, delta) => {
      const item = editItems.value[index];
      const next = item.quantity + delta;
      if (next >= 1 && next <= 99) {
        item.quantity = next;
        markDirty();
      }
    };

    const removeItem = (index) => {
      editItems.value.splice(index, 1);
      markDirty();
    };

    const cancelPicker = () => {
      pickerMenu.value = null;
      pickerExtras.value = [];
      pickerQty.value = 1;
    };

    const selectMenuForAdd = (menu) => {
      if (menu.extras?.length) {
        pickerMenu.value = menu;
        pickerExtras.value = [];
        pickerQty.value = 1;
        menuDropdownOpen.value = false;
        return;
      }
      addMenuItem(menu, [], 1);
    };

    const togglePickerExtra = (extraId) => {
      const index = pickerExtras.value.indexOf(extraId);
      if (index === -1) {
        pickerExtras.value.push(extraId);
      } else {
        pickerExtras.value.splice(index, 1);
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
      const sections = groups.map((group) => ({
        id: group.id,
        title: group.title,
        items: extras.filter((extra) => Number(extra.extra_group_id) === Number(group.id)),
      })).filter((section) => section.items.length);

      const ungrouped = extras.filter((extra) => !extra.extra_group_id);
      if (ungrouped.length) {
        sections.push({ id: 'other', title: 'سایر اضافات', items: ungrouped });
      }

      if (!sections.length) {
        return [{ id: 'all', title: 'افزودنی‌ها', items: extras }];
      }

      return sections;
    });

    const pickerLineTotal = computed(() => {
      if (!pickerMenu.value) return 0;
      return calcUnitPrice(pickerMenu.value.price, pickerSelectedExtras.value) * pickerQty.value;
    });

    const confirmPickerAdd = () => {
      if (!pickerMenu.value) return;
      addMenuItem(pickerMenu.value, pickerSelectedExtras.value, pickerQty.value);
      cancelPicker();
    };

    const findMatchingItem = (menuId, extras) => {
      const signature = extrasSignature(extras);
      return editItems.value.find((item) => {
        if (item.menu_id !== menuId) return false;
        return extrasSignature(item.extras) === signature;
      });
    };

    const addMenuItem = (menu, selectedExtras = [], quantity = 1) => {
      const extras = selectedExtras.map((extra) => ({
        id: extra.id,
        title: extra.title,
        price: Number(extra.price || 0),
      }));
      const existing = findMatchingItem(menu.id, extras);

      if (existing) {
        existing.quantity = Math.min(99, existing.quantity + quantity);
      } else {
        editItems.value.push({
          key: `new-${menu.id}-${extrasSignature(extras) || 'plain'}-${++itemKeyCounter}`,
          id: null,
          menu_id: menu.id,
          name: menu.name,
          variant_title: '',
          base_price: Number(menu.price || 0),
          extras,
          unit_price: calcUnitPrice(menu.price, extras),
          quantity,
        });
      }

      menuSearch.value = '';
      menuDropdownOpen.value = false;
      markDirty();
    };

    const submit = async () => {
      if (!props.order || !validate()) return;

      isLoading.value = true;
      try {
        const url = props.order.routes?.update || `/order/${props.order.id}/update`;
        const payload = {
          type: formData.type,
          table_number: formData.type === 'on-table' ? formData.table_number : null,
          customer_name: formData.customer_name || null,
          phone_number: formData.phone_number || null,
          address: formData.type === 'delivery' ? formData.address : null,
          message: formData.message || null,
          items: editItems.value.map((item) => ({
            id: item.id || undefined,
            menu_id: item.menu_id,
            quantity: item.quantity,
            extras: (item.extras || []).map((extra) => extra.id).filter(Boolean),
            unit_price: item.unit_price,
            variant_text: item.variant_title || item.variant_text || null,
          })),
        };

        const response = await axios.post(url, payload);
        if (response.data?.success) {
          emit('updated', response.data);
          initialSnapshot.value = buildSnapshot();
          isDirty.value = false;
          close();
        }
      } catch (error) {
        const message = error.response?.data?.message || 'خطا در ذخیره تغییرات';
        const manualRefund = error.response?.data?.refund_manual_required;
        if (manualRefund) {
          emit('manual-refund-required', manualRefund);
          close();
          return;
        }

        if (error.response?.status === 422) {
          const serverErrors = error.response?.data?.errors || {};
          if (serverErrors.table_number) errors.table_number = serverErrors.table_number[0];
          if (serverErrors.address) errors.address = serverErrors.address[0];
          if (serverErrors.items) errors.items = serverErrors.items[0];
        }
        alert(message);
      } finally {
        isLoading.value = false;
      }
    };

    const close = () => {
      emit('close');
    };

    const requestClose = () => {
      if (isDirty.value && !confirm('تغییرات ذخیره نشده‌اند. آیا مطمئن هستید؟')) {
        return;
      }
      close();
    };

    const handleClickOutside = (event) => {
      if (!event.target.closest('.menu-search-wrap')) {
        menuDropdownOpen.value = false;
      }
    };

    const handleEscape = (event) => {
      if (event.key === 'Escape' && props.isOpen) {
        requestClose();
      }
    };

    const handleThemeChange = (event) => {
      if (brand.value === 'garcon') {
        theme.value = 'dark';
        return;
      }
      theme.value = event.detail?.theme === 'dark' ? 'dark' : 'light';
    };

    watch(
      () => props.isOpen,
      (open) => {
        if (open) {
          syncTheme();
          loadFormFromOrder();
          fetchMenuItems();
          document.body.style.overflow = 'hidden';
        } else {
          document.body.style.overflow = '';
        }
      }
    );

    watch(
      () => [props.restaurantId, props.menuItems],
      () => {
        menuCacheKey.value = null;
        menuItems.value = [];
      },
      { deep: true }
    );

    watch(formData, markDirty, { deep: true });

    onMounted(() => {
      syncTheme();
      document.addEventListener('click', handleClickOutside);
      document.addEventListener('keydown', handleEscape);
      window.addEventListener('app-theme-change', handleThemeChange);
    });

    onUnmounted(() => {
      document.removeEventListener('click', handleClickOutside);
      document.removeEventListener('keydown', handleEscape);
      window.removeEventListener('app-theme-change', handleThemeChange);
      document.body.style.overflow = '';
    });

    return {
      theme,
      brand,
      isLoading,
      activeTab,
      formData,
      editItems,
      errors,
      isDirty,
      typeOptions,
      menuSearch,
      menuDropdownOpen,
      menuLoading,
      menuLoadError,
      menuItems,
      filteredMenus,
      isMenuHidden,
      pickerMenu,
      pickerExtras,
      pickerExtraSections,
      pickerQty,
      pickerLineTotal,
      estimatedTotalFormatted,
      paymentPreview,
      getTypeLabel,
      formatPrice,
      changeQty,
      removeItem,
      selectMenuForAdd,
      togglePickerExtra,
      confirmPickerAdd,
      cancelPicker,
      submit,
      requestClose,
    };
  },
};
</script>

<style scoped>
.edit-modal-shell {
  --bg-main: #FEFEFE;
  --panel-bg: #FEFEFE;
  --panel-border: #DFDFDF;
  --text-main: #1D1D1D;
  --text-muted: #585959;
  --nav-hover: #00000008;
  --btn-soft-bg: #00000008;
  --btn-border: #CDCCCC;
  --input-bg: #FEFEFE;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.12);
  --shadow-strong: 0 24px 64px rgba(0, 0, 0, 0.2);
  --backdrop: rgba(0, 0, 0, 0.55);

  padding: 1rem;
  color: var(--text-main);
}

.edit-modal-shell[data-theme='dark'] {
  --bg-main: #0C0C0C;
  --panel-bg: #141414;
  --panel-border: #2D2D2D;
  --text-main: #EFEFEF;
  --text-muted: #B3B3B3;
  --nav-hover: #212121;
  --btn-soft-bg: #212121;
  --btn-border: #404040;
  --input-bg: #212121;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.22);
  --shadow-strong: 0 24px 64px rgba(0, 0, 0, 0.45);
  --backdrop: rgba(0, 0, 0, 0.65);
}

.edit-modal-shell[data-brand='garcon'] {
  --bg-main: #0C0C0C;
  --panel-bg: #141414;
  --panel-border: #2D2D2D;
  --text-main: #EFEFEF;
  --text-muted: #B3B3B3;
  --nav-hover: #212121;
  --btn-soft-bg: #212121;
  --btn-border: #2D2D2D;
  --input-bg: #0C0C0C;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-soft: rgba(227, 38, 82, 0.16);
  --shadow-strong: 0 24px 64px rgba(0, 0, 0, 0.55);
  --backdrop: rgba(0, 0, 0, 0.72);
  font-family: 'BBC Reith Qalam', Vazirmatn, vazir, Tahoma, sans-serif;
}

.edit-modal {
  background: var(--panel-bg);
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  width: min(560px, 100%);
  max-height: 92vh;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-strong);
  overflow: hidden;
}

.edit-modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--panel-border);
  background: linear-gradient(135deg, var(--brand-soft) 0%, transparent 60%);
}

.header-main {
  display: flex;
  gap: 0.85rem;
  align-items: flex-start;
}

.header-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: var(--brand-500, #e32652);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  flex-shrink: 0;
}

.edit-modal-header h3 {
  margin: 0 0 0.4rem;
  font-size: 1.15rem;
}

.header-badges {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.status-tag,
.type-tag {
  display: inline-flex;
  padding: 0.15rem 0.5rem;
  border-radius: 10px;
  font-size: 0.72rem;
  font-weight: 600;
}

.status-tag[data-status="pending"] { background: rgba(249, 115, 22, 0.12); color: #ea580c; }
.status-tag[data-status="confirmed"] { background: rgba(227, 38, 82, 0.12); color: #e83d64; }
.status-tag[data-status="preparing"] { background: rgba(245, 158, 11, 0.12); color: #d97706; }
.status-tag[data-status="ready"] { background: rgba(22, 163, 74, 0.12); color: #15803d; }

.type-tag[data-type="on-table"] { background: rgba(227, 38, 82, 0.1); color: #e83d64; }
.type-tag[data-type="takeaway"] { background: rgba(249, 115, 22, 0.1); color: #ea580c; }
.type-tag[data-type="delivery"] { background: rgba(22, 163, 74, 0.1); color: #15803d; }

.close-btn {
  border: none;
  background: transparent;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  cursor: pointer;
  color: var(--text-muted, #64748b);
  transition: all 0.15s;
}

.close-btn:hover {
  background: rgba(220, 38, 38, 0.1);
  color: #dc2626;
}

.edit-tabs {
  display: flex;
  gap: 0.25rem;
  padding: 0.75rem 1.5rem 0;
  border-bottom: 1px solid var(--panel-border);
  background: var(--panel-bg);
}

.edit-tab {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.65rem 1rem;
  border: none;
  background: transparent;
  color: var(--text-muted);
  font-weight: 600;
  font-size: 0.875rem;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
  transition: all 0.15s;
}

.edit-tab.active {
  color: var(--brand-600);
  border-bottom-color: var(--brand-500);
}

.tab-count {
  background: var(--brand-soft);
  color: var(--brand-600);
  padding: 0.1rem 0.45rem;
  border-radius: 10px;
  font-size: 0.75rem;
}

.edit-modal-body {
  flex: 1;
  overflow-y: auto;
  padding: 1.25rem 1.5rem;
}

.tab-panel {
  display: grid;
  gap: 1.25rem;
}

.form-section {
  display: grid;
  gap: 0.5rem;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.section-label {
  font-weight: 700;
  font-size: 0.875rem;
  color: var(--text-main);
}

.type-cards {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
}

.type-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  padding: 0.85rem 0.5rem;
  border: 2px solid var(--panel-border);
  border-radius: 10px;
  background: var(--btn-soft-bg);
  cursor: pointer;
  transition: all 0.15s;
  font-weight: 600;
  font-size: 0.8rem;
  color: var(--text-muted);
}

.type-card i {
  font-size: 1.1rem;
}

.type-card.active {
  border-color: var(--brand-500);
  background: var(--brand-soft);
  color: var(--brand-600);
}

.form-input,
.form-textarea {
  width: 100%;
  padding: 0.75rem 0.9rem;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  font-family: inherit;
  font-size: 0.9rem;
  color: var(--text-main);
  background: var(--input-bg);
  transition: border-color 0.15s, box-shadow 0.15s;
}

.form-input:focus,
.form-textarea:focus {
  outline: none;
  border-color: var(--brand-500, #e32652);
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.12);
}

.form-input.has-error,
.form-textarea.has-error {
  border-color: #dc2626;
}

.field-error {
  margin: 0;
  font-size: 0.8rem;
  color: #dc2626;
  font-weight: 600;
}

.items-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.5rem;
}

.item-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 0.9rem;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  background: var(--btn-soft-bg);
}

.item-info {
  display: grid;
  gap: 0.15rem;
  min-width: 0;
}

.item-info strong {
  font-size: 0.9rem;
}

.item-variant,
.item-extra-tag {
  font-size: 0.78rem;
  color: var(--text-muted);
}

.item-extra-tag {
  display: inline-flex;
  padding: 0.1rem 0.4rem;
  border-radius: 10px;
  background: var(--brand-soft);
  color: var(--brand-600);
  font-weight: 600;
}

.item-price {
  font-size: 0.8rem;
  color: var(--brand-600, #e83d64);
  font-weight: 600;
}

.item-controls {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-shrink: 0;
}

.qty-stepper {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  background: var(--input-bg);
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  padding: 0.15rem;
}

.qty-btn {
  width: 28px;
  height: 28px;
  border: none;
  background: transparent;
  border-radius: 10px;
  cursor: pointer;
  color: var(--text-main, #0f172a);
  display: flex;
  align-items: center;
  justify-content: center;
}

.qty-btn:hover:not(:disabled) {
  background: var(--nav-hover, #f1f5f9);
}

.qty-btn:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.qty-value {
  min-width: 24px;
  text-align: center;
  font-weight: 700;
  font-size: 0.9rem;
}

.remove-btn {
  width: 32px;
  height: 32px;
  border: none;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
  border-radius: 10px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s;
}

.remove-btn:hover {
  background: rgba(220, 38, 38, 0.15);
}

.items-empty {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--text-muted, #64748b);
}

.items-empty i {
  font-size: 2rem;
  opacity: 0.35;
  margin-bottom: 0.5rem;
}

.add-item-section {
  margin-top: 0.5rem;
  padding-top: 1rem;
  border-top: 1px dashed var(--panel-border, #e2e8f0);
  display: grid;
  gap: 0.5rem;
}

.menu-search-wrap {
  position: relative;
}

.menu-search-wrap > i {
  position: absolute;
  right: 0.85rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted, #64748b);
  pointer-events: none;
}

.search-input {
  padding-right: 2.25rem !important;
}

.search-loading {
  position: absolute;
  left: 0.85rem;
  top: 50%;
  transform: translateY(-50%);
}

.menu-dropdown {
  list-style: none;
  margin: 0;
  padding: 0.35rem;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  background: var(--panel-bg);
  box-shadow: var(--shadow-strong);
  max-height: 220px;
  overflow-y: auto;
}

.dropdown-hint {
  padding: 0.4rem 0.75rem;
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-muted);
  pointer-events: none;
}

.menu-option {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.65rem 0.75rem;
  border-radius: 10px;
  cursor: pointer;
  transition: background 0.12s;
}

.menu-option:hover {
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
}

.menu-name {
  font-weight: 600;
  font-size: 0.875rem;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
}

.has-extras-badge {
  font-size: 0.68rem;
  padding: 0.1rem 0.35rem;
  border-radius: 10px;
  background: var(--brand-soft);
  color: var(--brand-600);
  font-weight: 700;
}

.hidden-item-badge,
.hidden-item-hint {
  color: #9a3412;
}

.hidden-item-badge {
  font-size: 0.68rem;
  padding: 0.1rem 0.35rem;
  border-radius: 10px;
  background: rgba(245, 158, 11, 0.16);
  font-weight: 700;
}

.hidden-item-hint {
  margin: 0.45rem 0 0;
  font-size: 0.75rem;
  font-weight: 650;
  line-height: 1.45;
}

.item-picker {
  margin-top: 0.75rem;
  padding: 1rem;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  background: var(--btn-soft-bg);
  display: grid;
  gap: 0.85rem;
}

.picker-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.picker-header strong {
  font-size: 0.95rem;
}

.picker-close {
  width: 30px;
  height: 30px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
}

.picker-close:hover {
  background: rgba(220, 38, 38, 0.1);
  color: #dc2626;
}

.picker-base-price {
  margin: 0;
  font-size: 0.85rem;
  color: var(--text-muted);
}

.picker-extras {
  display: grid;
  gap: 0.5rem;
}

.extras-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.extra-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.5rem 0.75rem;
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  background: var(--input-bg);
  color: var(--text-main);
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}

.extra-chip.active {
  border-color: var(--brand-500);
  background: var(--brand-soft);
  color: var(--brand-600);
}

.extra-chip-price {
  font-size: 0.75rem;
  color: var(--brand-600);
}

.picker-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding-top: 0.5rem;
  border-top: 1px dashed var(--panel-border);
}

.picker-add-btn {
  flex: 1;
  justify-content: center;
  min-width: 160px;
}

.menu-price {
  font-size: 0.8rem;
  color: var(--brand-600, #e83d64);
  font-weight: 600;
  white-space: nowrap;
}

.no-results {
  margin: 0;
  font-size: 0.85rem;
  color: var(--text-muted);
}

.error-text {
  color: #dc2626;
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.edit-modal-shell[data-theme='dark'] .error-text {
  color: #f87171;
}

.items-error {
  margin-top: 0.5rem;
}

.edit-modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--panel-border);
  background: var(--btn-soft-bg);
  display: grid;
  gap: 0.75rem;
}

.footer-summary {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.payment-preview {
  width: 100%;
  margin: 0.35rem 0 0;
  padding: 0.55rem 0.75rem;
  border-radius: 10px;
  font-size: 0.82rem;
  font-weight: 600;
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
}

.payment-preview[data-action='refund'] {
  background: rgba(22, 163, 74, 0.1);
  color: #15803d;
}

.payment-preview[data-action='charge'] {
  background: rgba(245, 158, 11, 0.12);
  color: #d97706;
}

.edit-modal-shell[data-theme='dark'] .payment-preview[data-action='refund'] {
  background: rgba(74, 222, 128, 0.12);
  color: #4ade80;
}

.edit-modal-shell[data-theme='dark'] .payment-preview[data-action='charge'] {
  background: rgba(251, 191, 36, 0.12);
  color: #fbbf24;
}

.summary-label {
  color: var(--text-muted, #64748b);
  font-size: 0.875rem;
}

.summary-total {
  font-weight: 700;
  font-size: 1.1rem;
  color: var(--brand-600, #e83d64);
}

.unsaved-badge {
  margin-right: auto;
  padding: 0.2rem 0.55rem;
  background: rgba(245, 158, 11, 0.15);
  color: #d97706;
  border-radius: 10px;
  font-size: 0.75rem;
  font-weight: 600;
}

.footer-actions {
  display: flex;
  gap: 0.5rem;
  justify-content: flex-end;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.7rem 1.25rem;
  border: none;
  border-radius: 10px;
  font-weight: 600;
  font-size: 0.875rem;
  cursor: pointer;
  transition: all 0.15s;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary {
  background: var(--brand-500, #e32652);
  color: #fff;
}

.btn-primary:hover:not(:disabled) {
  background: var(--brand-600, #e83d64);
}

.btn-secondary {
  background: var(--input-bg);
  color: var(--text-main);
  border: 1px solid var(--panel-border);
}

.spinner {
  display: inline-block;
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

.search-loading .spinner {
  border-color: rgba(227, 38, 82, 0.2);
  border-top-color: var(--brand-500, #e32652);
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.2s ease;
}

.modal-fade-enter-active .edit-modal,
.modal-fade-leave-active .edit-modal {
  transition: transform 0.2s ease, opacity 0.2s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.modal-fade-enter-from .edit-modal,
.modal-fade-leave-to .edit-modal {
  transform: translateY(12px) scale(0.98);
  opacity: 0;
}

.item-list-enter-active,
.item-list-leave-active {
  transition: all 0.2s ease;
}

.item-list-enter-from,
.item-list-leave-to {
  opacity: 0;
  transform: translateX(12px);
}

.dropdown-fade-enter-active,
.dropdown-fade-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.dropdown-fade-enter-from,
.dropdown-fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

@media (max-width: 540px) {
  .edit-modal-shell {
    padding: 0;
    align-items: flex-end;
  }

  .edit-modal {
    border-radius: 10px 10px 0 0;
    max-height: 95vh;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .type-cards {
    grid-template-columns: 1fr;
  }

  .footer-actions {
    flex-direction: column-reverse;
  }

  .footer-actions .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
