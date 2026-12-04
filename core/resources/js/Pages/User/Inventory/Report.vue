<template>
  <InventoryShell
    ref="shellRef"
    :title="labels.report || 'گزارش موجودی'"
    :subtitle="`وضعیت هشدار موجودی — ${restaurant.title}`"
    :restaurants="restaurants"
    :restaurant-id="restaurant.id"
    :labels="labels"
    :permissions="permissions"
    filter-route="inventory.report"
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

    <UiCard>
      <div class="section-head">
        <h3>مواد اولیه کم‌موجود</h3>
      </div>

      <div v-if="lowStockIngredients.length" class="inventory-table-wrap">
        <table class="inventory-table">
          <thead>
            <tr>
              <th>{{ labels.name }}</th>
              <th>موجودی فعلی</th>
              <th>{{ labels.minimum }}</th>
              <th>{{ labels.unit }}</th>
              <th>{{ labels.status }}</th>
              <th>{{ labels.actions }}</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in lowStockIngredients"
              :key="item.id"
              :class="{ 'is-low': !item.is_out, 'is-out': item.is_out }"
            >
              <td :data-label="labels.name"><strong>{{ item.name }}</strong></td>
              <td data-label="موجودی فعلی" class="inventory-mono">{{ formatNumber(item.quantity) }}</td>
              <td :data-label="labels.minimum" class="inventory-mono">{{ formatNumber(item.minimum_quantity) }}</td>
              <td :data-label="labels.unit">{{ item.unit }}</td>
              <td :data-label="labels.status">
                <span
                  class="inventory-status-chip"
                  :class="item.is_out ? 'inventory-status-chip--out' : 'inventory-status-chip--low'"
                >
                  {{ item.is_out ? labels.outOfStock : labels.lowStock }}
                </span>
              </td>
              <td :data-label="labels.actions">
                <UiButton
                  v-if="permissions.canManageIngredients || permissions.canManageStock"
                  type="button"
                  ghost
                  @click="openRestock(item)"
                >
                  <i class="bx bx-plus-circle"></i>
                  {{ labels.restock }}
                </UiButton>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="inventory-empty-state success-empty">
        <i class="bx bx-check-circle"></i>
        <p>عالی! همه مواد اولیه موجودی کافی دارند.</p>
      </div>
    </UiCard>

    <UiCard>
      <div class="section-head">
        <h3>محصولات منوی کم‌موجود</h3>
      </div>

      <div v-if="lowStockMenuItems.length" class="inventory-table-wrap">
        <table class="inventory-table">
          <thead>
            <tr>
              <th>محصول</th>
              <th>موجودی فعلی</th>
              <th>آستانه هشدار</th>
              <th>{{ labels.status }}</th>
              <th>{{ labels.actions }}</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in lowStockMenuItems"
              :key="item.id"
              :class="{ 'is-low': !item.is_out, 'is-out': item.is_out }"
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
              <td data-label="موجودی فعلی" class="inventory-mono">{{ formatNumber(item.stock_quantity) }}</td>
              <td data-label="آستانه هشدار" class="inventory-mono">{{ formatNumber(item.restock_alert_quantity) }}</td>
              <td :data-label="labels.status">
                <span
                  class="inventory-status-chip"
                  :class="item.is_out ? 'inventory-status-chip--out' : 'inventory-status-chip--low'"
                >
                  {{ item.is_out ? labels.outOfStock : labels.lowStock }}
                </span>
              </td>
              <td :data-label="labels.actions">
                <div class="inventory-row-actions">
                  <UiButton
                    v-if="permissions.canManageStock"
                    type="button"
                    ghost
                    @click="openMenuStock(item)"
                  >
                    <i class="bx bx-refresh"></i>
                  </UiButton>
                  <UiButton
                    v-if="permissions.canManageStock"
                    type="button"
                    ghost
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
      <div v-else class="inventory-empty-state success-empty">
        <i class="bx bx-check-circle"></i>
        <p>عالی! همه محصولات منو موجودی کافی دارند.</p>
      </div>
    </UiCard>

    <UiModalOverlay :model-value="restockModal.open" layout="center" @update:model-value="onRestockOverlayChange">
        <UiCard class="inventory-modal-card">
          <h3 class="inventory-modal-title">{{ labels.restock }}</h3>
          <div v-if="restockModal.item" class="inventory-modal-meta">
            <div><strong>{{ labels.name }}:</strong> {{ restockModal.item.name }}</div>
            <div>
              <strong>{{ labels.quantity }}:</strong>
              {{ formatNumber(restockModal.item.quantity) }} {{ restockModal.item.unit }}
            </div>
          </div>
          <form class="inventory-form-grid" @submit.prevent="submitRestock">
            <div class="inventory-field inventory-field--full">
              <label>مقدار افزودنی</label>
              <UiInput v-model.number="restockQty" type="number" min="0.01" step="0.01" dir="ltr" required />
            </div>
            <div class="inventory-modal-actions inventory-field--full">
              <UiButton type="submit" :disabled="processing">{{ labels.restock }}</UiButton>
              <UiButton type="button" ghost @click="closeRestock">{{ labels.cancel }}</UiButton>
            </div>
          </form>
        </UiCard>
    </UiModalOverlay>

    <UiModalOverlay :model-value="menuStockModal.open" layout="center" @update:model-value="onMenuStockOverlayChange">
        <UiCard class="inventory-modal-card">
          <h3 class="inventory-modal-title">{{ labels.updateStock }}</h3>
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
              <UiInput v-model.number="menuStockQty" type="number" min="0" step="1" dir="ltr" required />
            </div>
            <div class="inventory-modal-actions inventory-field--full">
              <UiButton type="submit" :disabled="processing">{{ labels.save }}</UiButton>
              <UiButton type="button" ghost @click="closeMenuStock">{{ labels.cancel }}</UiButton>
            </div>
          </form>
        </UiCard>
    </UiModalOverlay>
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
import UiModalOverlay from '../../../components/ui/UiModalOverlay.vue';
import UiInput from '../../../components/ui/UiInput.vue';

const props = defineProps({
  restaurant: { type: Object, required: true },
  restaurants: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({}) },
  lowStockIngredients: { type: Array, default: () => [] },
  lowStockMenuItems: { type: Array, default: () => [] },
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

const formatNumber = (n) => new Intl.NumberFormat('fa-IR').format(n ?? 0);
const toast = (type, message) => shellRef.value?.showToast?.(type, message);

const statCards = computed(() => [
  { key: 'ingredients', label: 'کل مواد اولیه', value: props.stats.ingredients || 0, icon: 'bx bx-package', tone: 'materials' },
  { key: 'low_ingredients', label: 'مواد کم‌موجود', value: props.stats.low_ingredients || 0, icon: 'bx bx-error', tone: 'warning' },
  { key: 'low_menu', label: 'منوی کم‌موجود', value: props.stats.low_menu || 0, icon: 'bx bx-error-circle', tone: 'danger' },
]);

const goMenuItem = (menuId) =>
  Inertia.get(inventoryRoute('inventory.manageMenuIngredients', { restaurant: props.restaurant.id, menu: menuId }));

const restockModal = reactive({ open: false, item: null });
const restockQty = ref(1);
const openRestock = (item) => {
  restockModal.item = item;
  restockModal.open = true;
  restockQty.value = 1;
};
const closeRestock = () => {
  restockModal.open = false;
  restockModal.item = null;
};
const submitRestock = () => {
  if (processing.value || !restockModal.item) return;
  processing.value = true;
  Inertia.post(
    inventoryRoute('inventory.restockIngredient', { restaurant: props.restaurant.id }),
    { id: restockModal.item.id, quantity: restockQty.value },
    {
      onSuccess: () => closeRestock(),
      onError: (errors) => toast('error', firstFormError(errors) || 'شارژ موجودی ناموفق بود.'),
      onFinish: () => { processing.value = false; },
      preserveScroll: true,
    },
  );
};

const menuStockModal = reactive({ open: false, item: null });
const menuStockQty = ref(0);
const openMenuStock = (item) => {
  menuStockModal.item = item;
  menuStockModal.open = true;
  menuStockQty.value = item.stock_quantity;
};
const closeMenuStock = () => {
  menuStockModal.open = false;
  menuStockModal.item = null;
};
const onRestockOverlayChange = (open) => { if (!open) closeRestock(); };
const onMenuStockOverlayChange = (open) => { if (!open) closeMenuStock(); };
const submitMenuStock = () => {
  if (processing.value || !menuStockModal.item) return;
  processing.value = true;
  Inertia.post(
    inventoryRoute('inventory.updateMenuStock', { restaurant: props.restaurant.id }),
    { id: menuStockModal.item.id, stock_quantity: menuStockQty.value },
    {
      onSuccess: () => closeMenuStock(),
      onError: (errors) => toast('error', firstFormError(errors) || 'بروزرسانی موجودی ناموفق بود.'),
      onFinish: () => { processing.value = false; },
      preserveScroll: true,
    },
  );
};
</script>

<style scoped>
.section-head {
  margin-bottom: 0.85rem;
}

.section-head h3 {
  margin: 0;
  font-size: 1.05rem;
}

.success-empty i {
  color: #059669;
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
