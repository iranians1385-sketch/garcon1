<template>
  <InventoryShell
    ref="shellRef"
    :title="menu.name"
    :subtitle="`تنظیم موجودی و مواد اولیه — ${restaurant.title}`"
    :restaurants="[]"
    :restaurant-id="restaurant.id"
    :labels="labels"
    :permissions="permissions"
    :show-restaurant-filter="false"
  >
    <UiCard class="menu-info-card">
      <div class="menu-info">
        <div class="menu-info__media">
          <img v-if="menu.image_url" :src="menu.image_url" :alt="menu.name" />
          <div v-else class="menu-info__placeholder"><i class="bx bx-dish"></i></div>
        </div>
        <div class="menu-info__copy">
          <h2>{{ menu.name }}</h2>
          <p v-if="menu.description">{{ menu.description }}</p>
          <div class="menu-info__meta">
            <span v-if="menu.category"><i class="bx bx-category"></i> {{ menu.category }}</span>
            <span v-if="!assistMode" class="inventory-mono"><i class="bx bx-money"></i> {{ formatNumber(menu.price) }}</span>
          </div>
        </div>
      </div>
    </UiCard>

    <UiCard>
      <form class="settings-form" @submit.prevent="submit">
        <div class="toggle-row">
          <label class="toggle-line" :class="{ 'is-on': form.track_inventory }">
            <input v-model="form.track_inventory" type="checkbox" class="sr-check" />
            <span class="switch-track"><span class="switch-thumb"></span></span>
            <span>
              <strong>{{ labels.trackInventory }}</strong>
              <small>موجودی این محصول در سفارش‌ها کنترل شود</small>
            </span>
          </label>
        </div>

        <div v-if="form.track_inventory" class="settings-body">
          <div class="inventory-form-grid">
            <div class="inventory-field">
              <label>{{ labels.quantity || 'موجودی فعلی' }}</label>
              <UiInput v-model.number="form.stock_quantity" type="number" min="0" step="1" dir="ltr" required />
            </div>
            <div class="inventory-field">
              <label>{{ labels.alertThreshold }}</label>
              <UiInput v-model.number="form.restock_alert_quantity" type="number" min="0" step="1" dir="ltr" required />
            </div>
            <div class="inventory-field inventory-field--full">
              <label class="toggle-line" :class="{ 'is-on': form.disable_when_out_of_stock }">
                <input v-model="form.disable_when_out_of_stock" type="checkbox" class="sr-check" />
                <span class="switch-track"><span class="switch-thumb"></span></span>
                <span>
                  <strong>{{ labels.disableWhenOut }}</strong>
                  <small>وقتی موجودی صفر شد، محصول از منو مخفی شود</small>
                </span>
              </label>
            </div>
          </div>

          <div class="ingredients-block">
            <div class="ingredients-head">
              <div>
                <h3>{{ labels.requiredIngredients }}</h3>
                <p>برای هر فروش، این مواد از انبار کم می‌شوند</p>
              </div>
              <UiButton
                v-if="ingredients.length"
                type="button"
                ghost
                @click="addRow"
              >
                <i class="bx bx-plus"></i>
                افزودن ماده
              </UiButton>
            </div>

            <div v-if="!ingredients.length" class="inventory-empty-state">
              <i class="bx bx-package"></i>
              <p>ابتدا در صفحه انبار ماده اولیه اضافه کنید.</p>
              <UiButton type="button" ghost @click="goBack">رفتن به انبار</UiButton>
            </div>

            <div v-else class="ingredient-rows">
              <div v-for="(row, index) in rows" :key="row.key" class="ingredient-row">
                <div class="inventory-field">
                  <label>{{ labels.name }}</label>
                  <UiSelect v-model="row.ingredient_id">
                    <option value="">انتخاب ماده اولیه</option>
                    <option
                      v-for="ing in ingredients"
                      :key="ing.id"
                      :value="String(ing.id)"
                      :disabled="isIngredientTaken(ing.id, index)"
                    >
                      {{ ing.name }} ({{ formatNumber(ing.quantity) }} {{ ing.unit }})
                    </option>
                  </UiSelect>
                </div>
                <div class="inventory-field">
                  <label>{{ labels.quantityUsed }}</label>
                  <UiInput v-model.number="row.quantity_used" type="number" min="0.01" step="0.01" dir="ltr" />
                </div>
                <div class="inventory-field stock-hint">
                  <label>{{ labels.availableStock }}</label>
                  <div class="hint-box">
                    <template v-if="selectedIngredient(row)">
                      <strong class="inventory-mono">
                        {{ formatNumber(selectedIngredient(row).quantity) }}
                        {{ selectedIngredient(row).unit }}
                      </strong>
                      <small v-if="row.quantity_used > 0">
                        {{ labels.canMake }}:
                        {{ formatNumber(Math.floor(selectedIngredient(row).quantity / row.quantity_used)) }}
                      </small>
                    </template>
                    <span v-else class="muted">—</span>
                  </div>
                </div>
                <div class="row-remove">
                  <UiButton type="button" ghost @click="removeRow(index)">
                    <i class="bx bx-trash"></i>
                  </UiButton>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <UiButton type="submit" :disabled="processing">{{ labels.save || 'ذخیره' }}</UiButton>
          <UiButton type="button" ghost @click="goBack">{{ labels.cancel }}</UiButton>
        </div>
      </form>
    </UiCard>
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
import UiInput from '../../../components/ui/UiInput.vue';
import UiSelect from '../../../components/ui/UiSelect.vue';

const props = defineProps({
  restaurant: { type: Object, required: true },
  menu: { type: Object, required: true },
  ingredients: { type: Array, default: () => [] },
  linkedIngredients: { type: Array, default: () => [] },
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

let rowKey = 0;
const makeRow = (ingredientId = '', quantityUsed = 1) => ({
  key: ++rowKey,
  ingredient_id: ingredientId ? String(ingredientId) : '',
  quantity_used: quantityUsed,
});

const form = reactive({
  track_inventory: !!props.menu.track_inventory,
  stock_quantity: props.menu.stock_quantity ?? 0,
  disable_when_out_of_stock: !!props.menu.disable_when_out_of_stock,
  restock_alert_quantity: props.menu.restock_alert_quantity ?? 5,
});

const rows = ref(
  props.linkedIngredients.length
    ? props.linkedIngredients.map((row) => makeRow(row.ingredient_id, row.quantity_used))
    : [makeRow()],
);

const selectedIngredient = (row) =>
  props.ingredients.find((ing) => String(ing.id) === String(row.ingredient_id)) || null;

const isIngredientTaken = (ingredientId, currentIndex) =>
  rows.value.some(
    (row, index) => index !== currentIndex && String(row.ingredient_id) === String(ingredientId),
  );

const addRow = () => {
  rows.value.push(makeRow());
};

const removeRow = (index) => {
  if (rows.value.length === 1) {
    rows.value = [makeRow()];
    return;
  }
  rows.value.splice(index, 1);
};

const goBack = () => Inertia.get(inventoryRoute('inventory.index', { restaurant: props.restaurant.id }));

const submit = () => {
  if (processing.value) return;
  processing.value = true;

  const ingredientIds = [];
  const quantities = [];

  if (form.track_inventory) {
    rows.value.forEach((row) => {
      if (!row.ingredient_id) return;
      ingredientIds.push(Number(row.ingredient_id));
      quantities.push(Number(row.quantity_used) || 1);
    });
  }

  Inertia.post(
    inventoryRoute('inventory.updateMenuIngredients', {
      restaurant: props.restaurant.id,
      menu: props.menu.id,
    }),
    {
      track_inventory: form.track_inventory,
      stock_quantity: form.stock_quantity,
      disable_when_out_of_stock: form.disable_when_out_of_stock,
      restock_alert_quantity: form.restock_alert_quantity,
      ingredient_ids: ingredientIds,
      quantities,
    },
    {
      onError: (errors) => toast('error', firstFormError(errors) || 'ذخیره تنظیمات ناموفق بود.'),
      onFinish: () => { processing.value = false; },
    },
  );
};
</script>

<style scoped>
.menu-info-card {
  padding: 1.1rem !important;
}

.menu-info {
  display: flex;
  gap: 1rem;
  align-items: center;
}

.menu-info__media img,
.menu-info__placeholder {
  width: 88px;
  height: 88px;
  border-radius: 10px;
  object-fit: cover;
}

.menu-info__placeholder {
  display: grid;
  place-items: center;
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 55%, transparent);
  color: var(--text-muted, #64748b);
  font-size: 1.8rem;
}

.menu-info__copy {
  display: grid;
  gap: 0.4rem;
  min-width: 0;
}

.menu-info__copy h2 {
  margin: 0;
  font-size: 1.2rem;
}

.menu-info__copy p {
  margin: 0;
  color: var(--text-muted, #64748b);
  line-height: 1.6;
}

.menu-info__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
}

.menu-info__meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

.settings-form {
  display: grid;
  gap: 1.1rem;
}

.toggle-row,
.toggle-line {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  cursor: pointer;
}

.sr-check {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.switch-track {
  width: 44px;
  height: 26px;
  border-radius: 10px;
  background: #cbd5e1;
  position: relative;
  flex-shrink: 0;
  transition: background 0.15s ease;
}

.switch-thumb {
  position: absolute;
  top: 3px;
  inset-inline-start: 3px;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.2);
  transition: inset-inline-start 0.15s ease;
}

.toggle-line.is-on .switch-track {
  background: var(--brand-600, #0f766e);
}

.toggle-line.is-on .switch-thumb {
  inset-inline-start: 21px;
}

.toggle-line > span:last-child {
  display: grid;
  gap: 0.2rem;
}

.toggle-line strong {
  color: var(--text-main, #0f172a);
}

.toggle-line small {
  color: var(--text-muted, #64748b);
  line-height: 1.5;
}

.settings-body {
  display: grid;
  gap: 1.2rem;
  padding-top: 0.25rem;
}

.ingredients-block {
  display: grid;
  gap: 0.9rem;
  padding-top: 0.4rem;
  border-top: 1px solid color-mix(in srgb, var(--panel-border, #e2e8f0) 80%, transparent);
}

.ingredients-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
}

.ingredients-head h3 {
  margin: 0;
  font-size: 1.05rem;
}

.ingredients-head p {
  margin: 0.3rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
}

.ingredient-rows {
  display: grid;
  gap: 0.85rem;
}

.ingredient-row {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 0.9fr) minmax(0, 0.9fr) auto;
  gap: 0.75rem;
  align-items: end;
  padding: 0.85rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--panel-border, #e2e8f0) 35%, transparent);
  min-width: 0;
}

.hint-box {
  min-height: 42px;
  display: grid;
  align-content: center;
  gap: 0.15rem;
}

.hint-box small,
.muted {
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
}

.row-remove {
  padding-bottom: 0.15rem;
}

.form-actions {
  display: flex;
  gap: 0.55rem;
  flex-wrap: wrap;
}

@media (max-width: 860px) {
  .menu-info {
    flex-direction: column;
    align-items: flex-start;
  }

  .ingredient-row {
    grid-template-columns: 1fr;
  }

  .row-remove {
    justify-self: start;
  }
}
</style>
