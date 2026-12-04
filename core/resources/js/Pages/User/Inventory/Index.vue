<template>
  <InventoryShell
    ref="shellRef"
    :title="labels.inventory || 'انبارداری'"
    :subtitle="restaurantSubtitle"
    :restaurants="restaurants"
    :restaurant-id="restaurant.id"
    :labels="labels"
    :permissions="permissions"
    filter-route="inventory.index"
  >
    <div class="inventory-kpi-grid">
      <UiCard v-for="card in statCards" :key="card.key" class="inventory-kpi-card">
        <div class="inventory-kpi-icon" :class="`inventory-kpi-icon--${card.tone}`">
          <i :class="card.icon"></i>
        </div>
        <div class="inventory-kpi-content">
          <span class="inventory-kpi-label">{{ card.label }}</span>
          <strong class="inventory-kpi-value">{{ formatNumber(card.value) }}</strong>
        </div>
      </UiCard>
    </div>

    <div class="inventory-tabs" role="tablist">
      <button
        type="button"
        class="inventory-tab"
        :class="{ active: activeTab === 'ingredients' }"
        @click="activeTab = 'ingredients'"
      >
        <i class="bx bx-cube"></i>
        {{ labels.ingredients || 'مواد اولیه' }}
      </button>
      <button
        type="button"
        class="inventory-tab"
        :class="{ active: activeTab === 'menu' }"
        @click="activeTab = 'menu'"
      >
        <i class="bx bx-food-menu"></i>
        {{ labels.menuStock || 'موجودی منو' }}
      </button>
    </div>

    <UiCard>
      <div class="inventory-toolbar">
        <div class="inventory-search">
          <i class="bx bx-search"></i>
          <input v-model="searchQuery" type="search" :placeholder="labels.search || 'جستجو...'" />
        </div>
        <UiButton
          v-if="activeTab === 'ingredients' && permissions.canManageIngredients"
          type="button"
          @click="openIngredientModal()"
        >
          <i class="bx bx-plus"></i>
          {{ labels.addIngredient || 'افزودن ماده اولیه' }}
        </UiButton>
      </div>

      <!-- Ingredients -->
      <template v-if="activeTab === 'ingredients'">
        <div v-if="filteredIngredients.length" class="inventory-table-wrap">
          <table class="inventory-table">
            <thead>
              <tr>
                <th>{{ labels.name }}</th>
                <th>{{ labels.quantity }}</th>
                <th>{{ labels.minimum }}</th>
                <th>{{ labels.unit }}</th>
                <th>{{ labels.status }}</th>
                <th>{{ labels.actions }}</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="item in filteredIngredients"
                :key="item.id"
                :class="{ 'is-low': item.needs_restock && !item.is_out, 'is-out': item.is_out }"
              >
                <td :data-label="labels.name">
                  <strong>{{ item.name }}</strong>
                  <div v-if="item.description" class="muted-line">{{ item.description }}</div>
                </td>
                <td :data-label="labels.quantity" class="inventory-mono">
                  {{ formatNumber(item.quantity) }}
                </td>
                <td :data-label="labels.minimum" class="inventory-mono">
                  {{ formatNumber(item.minimum_quantity) }}
                </td>
                <td :data-label="labels.unit">{{ item.unit }}</td>
                <td :data-label="labels.status">
                  <span class="inventory-status-chip" :class="statusClass(item)">
                    {{ statusLabel(item) }}
                  </span>
                </td>
                <td :data-label="labels.actions">
                  <div class="inventory-row-actions">
                    <UiButton
                      v-if="permissions.canManageIngredients || permissions.canManageStock"
                      type="button"
                      ghost
                      title="شارژ"
                      @click="openRestockModal(item)"
                    >
                      <i class="bx bx-plus-circle"></i>
                    </UiButton>
                    <UiButton
                      v-if="permissions.canManageIngredients"
                      type="button"
                      ghost
                      title="ویرایش"
                      @click="openIngredientModal(item)"
                    >
                      <i class="bx bx-edit"></i>
                    </UiButton>
                    <UiButton
                      v-if="permissions.canManageIngredients && permissions.canDeleteIngredients !== false"
                      type="button"
                      ghost
                      title="حذف"
                      @click="openDelete(item)"
                    >
                      <i class="bx bx-trash"></i>
                    </UiButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="inventory-empty-state">
          <i class="bx bx-package"></i>
          <p>
            {{ ingredients.length ? 'نتیجه‌ای پیدا نشد.' : (labels.noIngredients || 'هنوز ماده اولیه‌ای ثبت نشده است.') }}
          </p>
          <UiButton
            v-if="!ingredients.length && permissions.canManageIngredients"
            type="button"
            @click="openIngredientModal()"
          >
            {{ labels.addIngredient }}
          </UiButton>
        </div>
      </template>

      <!-- Menu stock -->
      <template v-else>
        <div v-if="filteredMenuItems.length" class="inventory-table-wrap">
          <table class="inventory-table">
            <thead>
              <tr>
                <th>محصول</th>
                <th>دسته‌بندی</th>
                <th>متصل</th>
                <th>موجودی</th>
                <th>مواد</th>
                <th>{{ labels.status }}</th>
                <th>{{ labels.actions }}</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="item in filteredMenuItems"
                :key="item.id"
                :class="{ 'is-low': item.is_low_stock && !item.is_out, 'is-out': item.is_out }"
              >
                <td data-label="محصول">
                  <div class="inventory-menu-cell">
                    <img
                      v-if="item.image_url"
                      :src="item.image_url"
                      :alt="item.name"
                      class="inventory-menu-avatar"
                    />
                    <span v-else class="inventory-menu-avatar inventory-menu-avatar--placeholder">
                      <i class="bx bx-dish"></i>
                    </span>
                    <strong>{{ item.name }}</strong>
                  </div>
                </td>
                <td data-label="دسته‌بندی">{{ item.category || '—' }}</td>
                <td data-label="وصل">
                  <span
                    class="inventory-status-chip"
                    :class="item.track_inventory ? 'inventory-status-chip--ok' : 'inventory-status-chip--off'"
                  >
                    {{ item.track_inventory ? 'فعال' : 'غیرفعال' }}
                  </span>
                </td>
                <td data-label="موجودی" class="inventory-mono">
                  {{ item.track_inventory ? formatNumber(item.stock_quantity) : '—' }}
                </td>
                <td data-label="مواد" class="inventory-mono">
                  {{ formatNumber(item.ingredients_count) }}
                </td>
                <td :data-label="labels.status">
                  <span class="inventory-status-chip" :class="menuStatusClass(item)">
                    {{ menuStatusLabel(item) }}
                  </span>
                </td>
                <td :data-label="labels.actions">
                  <div class="inventory-row-actions">
                    <UiButton
                      v-if="permissions.canManageStock && item.track_inventory"
                      type="button"
                      ghost
                      title="بروزرسانی موجودی"
                      @click="openMenuStockModal(item)"
                    >
                      <i class="bx bx-refresh"></i>
                    </UiButton>
                    <UiButton
                      v-if="permissions.canManageStock"
                      type="button"
                      ghost
                      title="تنظیم مواد"
                      @click="goMenuItem(item.id)"
                    >
                      <i class="bx bx-link-alt"></i>
                    </UiButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="inventory-empty-state">
          <i class="bx bx-food-menu"></i>
          <p>
            {{ menuItems.length ? 'نتیجه‌ای پیدا نشد.' : (labels.noMenuItems || 'هنوز آیتم منویی وجود ندارد.') }}
          </p>
          <UiButton v-if="!menuItems.length" type="button" ghost @click="goMenu">
            {{ labels.goToMenu || 'رفتن به مدیریت منو' }}
          </UiButton>
        </div>
      </template>
    </UiCard>

    <!-- Ingredient form modal -->
    <UiModalOverlay :model-value="ingredientModal.open" layout="center" @update:model-value="onIngredientOverlayChange">
        <UiCard class="inventory-modal-card">
          <h3 class="inventory-modal-title">
            {{ ingredientModal.editing ? labels.editIngredient : labels.addIngredient }}
          </h3>
          <form class="inventory-form-grid" @submit.prevent="submitIngredient">
            <div class="inventory-field inventory-field--full">
              <label>{{ labels.name }}</label>
              <UiInput v-model="ingredientForm.name" required />
            </div>
            <div class="inventory-field inventory-field--full">
              <label>{{ labels.description }}</label>
              <UiInput v-model="ingredientForm.description" />
            </div>
            <div class="inventory-field">
              <label>{{ labels.quantity }}</label>
              <UiInput v-model.number="ingredientForm.quantity" type="number" min="0" step="0.01" dir="ltr" required />
            </div>
            <div class="inventory-field">
              <label>{{ labels.minimum }}</label>
              <UiInput v-model.number="ingredientForm.minimum_quantity" type="number" min="0" step="0.01" dir="ltr" required />
            </div>
            <div class="inventory-field inventory-field--full">
              <label>{{ labels.unit }}</label>
              <UiSelect v-model="ingredientForm.unit">
                <option v-for="unit in units" :key="unit" :value="unit">{{ unit }}</option>
              </UiSelect>
            </div>
            <div class="inventory-modal-actions inventory-field--full">
              <UiButton type="submit" :disabled="processing">{{ labels.save || 'ذخیره' }}</UiButton>
              <UiButton type="button" ghost @click="closeIngredientModal">{{ labels.cancel }}</UiButton>
            </div>
          </form>
        </UiCard>
    </UiModalOverlay>

    <!-- Restock modal -->
    <UiModalOverlay :model-value="restockModal.open" layout="center" @update:model-value="onRestockOverlayChange">
        <UiCard class="inventory-modal-card">
          <h3 class="inventory-modal-title">{{ labels.restock || 'شارژ موجودی' }}</h3>
          <div v-if="restockModal.item" class="inventory-modal-meta">
            <div><strong>{{ labels.name }}:</strong> {{ restockModal.item.name }}</div>
            <div>
              <strong>{{ labels.quantity }}:</strong>
              {{ formatNumber(restockModal.item.quantity) }} {{ restockModal.item.unit }}
            </div>
            <div>
              <strong>{{ labels.minimum }}:</strong>
              {{ formatNumber(restockModal.item.minimum_quantity) }} {{ restockModal.item.unit }}
            </div>
          </div>
          <form class="inventory-form-grid" @submit.prevent="submitRestock">
            <div class="inventory-field inventory-field--full">
              <label>مقدار افزودنی</label>
              <UiInput v-model.number="restockForm.quantity" type="number" min="0.01" step="0.01" dir="ltr" required />
            </div>
            <div class="inventory-modal-actions inventory-field--full">
              <UiButton type="submit" :disabled="processing">{{ labels.restock }}</UiButton>
              <UiButton type="button" ghost @click="closeRestockModal">{{ labels.cancel }}</UiButton>
            </div>
          </form>
        </UiCard>
    </UiModalOverlay>

    <!-- Menu stock modal -->
    <UiModalOverlay :model-value="menuStockModal.open" layout="center" @update:model-value="onMenuStockOverlayChange">
        <UiCard class="inventory-modal-card">
          <h3 class="inventory-modal-title">{{ labels.updateStock || 'بروزرسانی موجودی' }}</h3>
          <div v-if="menuStockModal.item" class="inventory-modal-meta">
            <div><strong>محصول:</strong> {{ menuStockModal.item.name }}</div>
            <div>
              <strong>موجودی فعلی:</strong>
              {{ formatNumber(menuStockModal.item.stock_quantity) }}
            </div>
          </div>
          <form class="inventory-form-grid" @submit.prevent="submitMenuStock">
            <div class="inventory-field inventory-field--full">
              <label>موجودی جدید</label>
              <UiInput v-model.number="menuStockForm.stock_quantity" type="number" min="0" step="1" dir="ltr" required />
            </div>
            <div class="inventory-modal-actions inventory-field--full">
              <UiButton type="submit" :disabled="processing">{{ labels.save }}</UiButton>
              <UiButton type="button" ghost @click="closeMenuStockModal">{{ labels.cancel }}</UiButton>
            </div>
          </form>
        </UiCard>
    </UiModalOverlay>
    <UiConfirmModal
      v-if="permissions.canDeleteIngredients !== false"
      v-model="confirm.open"
      :title="labels.confirmDeleteTitle"
      :message="labels.confirmDeleteMessage"
      :confirm-text="labels.delete"
      :cancel-text="labels.cancel"
      :danger="true"
      @confirm="confirmDelete"
    />
  </InventoryShell>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError } from '../../../composables/useFlashToast';
import InventoryShell from '../../../components/inventory/InventoryShell.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiConfirmModal from '../../../components/ui/UiConfirmModal.vue';
import UiModalOverlay from '../../../components/ui/UiModalOverlay.vue';
import UiInput from '../../../components/ui/UiInput.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';

const props = defineProps({
  restaurant: { type: Object, required: true },
  restaurants: { type: Array, default: () => [] },
  ingredients: { type: Array, default: () => [] },
  menuItems: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({}) },
  units: { type: Array, default: () => ['عدد'] },
  labels: { type: Object, default: () => ({}) },
  permissions: { type: Object, default: () => ({}) },
  assistMode: { type: Boolean, default: false },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const assistMode = computed(() => props.assistMode || page.props.value?.assistMode === true);
const inventoryRoute = (name, params) => routeFn(
  assistMode.value ? `people.assist.${name}` : name,
  params,
);
const shellRef = ref(null);
const processing = ref(false);
const activeTab = ref('ingredients');
const searchQuery = ref('');

const restaurantSubtitle = computed(
  () => `${props.labels.subtitle || 'مدیریت مواد اولیه و موجودی'} — ${props.restaurant.title}`,
);

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n ?? 0);

const toast = (type, message) => shellRef.value?.showToast?.(type, message);

const statCards = computed(() => [
  { key: 'ingredients', label: 'مواد اولیه', value: props.stats.ingredients || 0, icon: 'bx bx-package', tone: 'materials' },
  { key: 'low_ingredients', label: 'مواد کم‌موجود', value: props.stats.low_ingredients || 0, icon: 'bx bx-error', tone: 'warning' },
  { key: 'tracked', label: 'محصولات وصل‌شده', value: props.stats.tracked_menu || 0, icon: 'bx bx-check-shield', tone: 'tracked' },
  { key: 'low_menu', label: 'منوی کم‌موجود', value: props.stats.low_menu || 0, icon: 'bx bx-error-circle', tone: 'danger' },
]);

const filteredIngredients = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return props.ingredients;
  return props.ingredients.filter((item) =>
    [item.name, item.description, item.unit].filter(Boolean).join(' ').toLowerCase().includes(q),
  );
});

const filteredMenuItems = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return props.menuItems;
  return props.menuItems.filter((item) =>
    [item.name, item.category].filter(Boolean).join(' ').toLowerCase().includes(q),
  );
});

const statusClass = (item) => {
  if (item.is_out) return 'inventory-status-chip--out';
  if (item.needs_restock) return 'inventory-status-chip--low';
  return 'inventory-status-chip--ok';
};

const statusLabel = (item) => {
  if (item.is_out) return props.labels.outOfStock || 'تمام‌شده';
  if (item.needs_restock) return props.labels.lowStock || 'کم‌موجود';
  return props.labels.inStock || 'موجود';
};

const menuStatusClass = (item) => {
  if (!item.track_inventory) return 'inventory-status-chip--off';
  if (item.is_out) return 'inventory-status-chip--out';
  if (item.is_low_stock) return 'inventory-status-chip--low';
  return 'inventory-status-chip--ok';
};

const menuStatusLabel = (item) => {
  if (!item.track_inventory) return 'قطع';
  if (item.is_out) return props.labels.outOfStock || 'تمام‌شده';
  if (item.is_low_stock) return props.labels.lowStock || 'کم‌موجود';
  return props.labels.inStock || 'موجود';
};

const goMenu = () => {
  if (assistMode.value) {
    const url = `${routeFn('people.assist.workspace', { restaurant: props.restaurant.id })}?section=menu`;
    return Inertia.get(url);
  }
  return Inertia.get(routeFn('venues.menu', { restaurant: props.restaurant.id }));
};
const goMenuItem = (menuId) =>
  Inertia.get(inventoryRoute('inventory.manageMenuIngredients', { restaurant: props.restaurant.id, menu: menuId }));

const ingredientModal = reactive({ open: false, editing: false });
const ingredientForm = reactive({
  id: null,
  name: '',
  description: '',
  quantity: 0,
  minimum_quantity: 0,
  unit: props.units[0] || 'عدد',
});

const openIngredientModal = (item = null) => {
  ingredientModal.editing = !!item;
  ingredientModal.open = true;
  ingredientForm.id = item?.id || null;
  ingredientForm.name = item?.name || '';
  ingredientForm.description = item?.description || '';
  ingredientForm.quantity = item?.quantity ?? 0;
  ingredientForm.minimum_quantity = item?.minimum_quantity ?? 0;
  ingredientForm.unit = item?.unit || props.units[0] || 'عدد';
};

const closeIngredientModal = () => {
  ingredientModal.open = false;
};

const submitIngredient = () => {
  if (processing.value) return;
  processing.value = true;

  const payload = {
    name: ingredientForm.name,
    description: ingredientForm.description,
    quantity: ingredientForm.quantity,
    minimum_quantity: ingredientForm.minimum_quantity,
    unit: ingredientForm.unit,
  };

  const options = {
    onSuccess: () => closeIngredientModal(),
    onError: (errors) => toast('error', firstFormError(errors) || 'ذخیره ناموفق بود.'),
    onFinish: () => { processing.value = false; },
    preserveScroll: true,
  };

  if (ingredientModal.editing) {
    Inertia.put(
      inventoryRoute('inventory.updateIngredient', { restaurant: props.restaurant.id }),
      { ...payload, id: ingredientForm.id },
      options,
    );
  } else {
    Inertia.post(
      inventoryRoute('inventory.addIngredient', { restaurant: props.restaurant.id }),
      payload,
      options,
    );
  }
};

const restockModal = reactive({ open: false, item: null });
const restockForm = reactive({ quantity: 1 });

const openRestockModal = (item) => {
  restockModal.item = item;
  restockModal.open = true;
  restockForm.quantity = 1;
};

const closeRestockModal = () => {
  restockModal.open = false;
  restockModal.item = null;
};

const submitRestock = () => {
  if (processing.value || !restockModal.item) return;
  processing.value = true;
  Inertia.post(
    inventoryRoute('inventory.restockIngredient', { restaurant: props.restaurant.id }),
    { id: restockModal.item.id, quantity: restockForm.quantity },
    {
      onSuccess: () => closeRestockModal(),
      onError: (errors) => toast('error', firstFormError(errors) || 'شارژ موجودی ناموفق بود.'),
      onFinish: () => { processing.value = false; },
      preserveScroll: true,
    },
  );
};

const menuStockModal = reactive({ open: false, item: null });
const menuStockForm = reactive({ stock_quantity: 0 });

const openMenuStockModal = (item) => {
  menuStockModal.item = item;
  menuStockModal.open = true;
  menuStockForm.stock_quantity = item.stock_quantity;
};

const closeMenuStockModal = () => {
  menuStockModal.open = false;
  menuStockModal.item = null;
};

const onIngredientOverlayChange = (open) => { if (!open) closeIngredientModal(); };
const onRestockOverlayChange = (open) => { if (!open) closeRestockModal(); };
const onMenuStockOverlayChange = (open) => { if (!open) closeMenuStockModal(); };

const submitMenuStock = () => {
  if (processing.value || !menuStockModal.item) return;
  processing.value = true;
  Inertia.post(
    inventoryRoute('inventory.updateMenuStock', { restaurant: props.restaurant.id }),
    { id: menuStockModal.item.id, stock_quantity: menuStockForm.stock_quantity },
    {
      onSuccess: () => closeMenuStockModal(),
      onError: (errors) => toast('error', firstFormError(errors) || 'بروزرسانی موجودی ناموفق بود.'),
      onFinish: () => { processing.value = false; },
      preserveScroll: true,
    },
  );
};

const confirm = reactive({ open: false, item: null });

const openDelete = (item) => {
  confirm.item = item;
  confirm.open = true;
};

const confirmDelete = () => {
  if (assistMode.value) return;
  if (!confirm.item) return;
  const id = confirm.item.id;
  confirm.item = null;
  Inertia.delete(
    routeFn('inventory.deleteIngredient', { restaurant: props.restaurant.id, ingredient: id }),
    {
      onError: (errors) => toast('error', firstFormError(errors) || 'حذف ناموفق بود.'),
      preserveScroll: true,
    },
  );
};
</script>

<style scoped>
.muted-line {
  margin-top: 0.2rem;
  font-size: 0.82rem;
  color: var(--text-muted, #64748b);
  line-height: 1.45;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.18s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
