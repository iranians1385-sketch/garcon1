<template>
  <div class="inventory-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="inventory-hero">
      <div>
        <h1>{{ labels.selectRestaurant || 'انتخاب مجموعه' }}</h1>
        <p class="subtitle">{{ labels.subtitle || 'برای مدیریت انبار، مجموعه مورد نظر را انتخاب کنید' }}</p>
      </div>
    </section>

    <div v-if="restaurants.length" class="inventory-select-grid">
      <Link
        v-for="restaurant in restaurants"
        :key="restaurant.id"
        :href="routeFn('inventory.index', { restaurant: restaurant.id })"
        class="inventory-select-card-link"
      >
        <UiCard class="inventory-select-card">
          <div class="select-icon"><i class="bx bx-store-alt"></i></div>
          <h3>{{ restaurant.title }}</h3>
          <p>مدیریت مواد اولیه و موجودی منو</p>
          <span class="card-foot">
            ورود به انبار
            <i class="bx bx-left-arrow-alt"></i>
          </span>
        </UiCard>
      </Link>
    </div>

    <UiCard v-else>
      <div class="inventory-empty-state">
        <i class="bx bx-store"></i>
        <p>هنوز مجموعه‌ای برای مدیریت انبار وجود ندارد.</p>
        <Link :href="routeFn('venues.index')" class="empty-link">رفتن به مجموعه‌ها</Link>
      </div>
    </UiCard>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { useToast } from '../../../composables/useToast';
import { useFlashToast } from '../../../composables/useFlashToast';
import UiCard from '../../../components/ui/UiCard.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';
import '../../../components/inventory/inventory-shared.css';

defineProps({
  restaurants: { type: Array, default: () => [] },
  labels: { type: Object, default: () => ({}) },
  permissions: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);
</script>

<style scoped>
.inventory-select-card-link {
  text-decoration: none;
  color: inherit;
}

.select-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: color-mix(in srgb, var(--brand-500, #0f766e) 14%, transparent);
  color: var(--brand-600, #0f766e);
  font-size: 1.3rem;
}

.empty-link {
  color: var(--brand-600, #0f766e);
  font-weight: 600;
  text-decoration: none;
}
</style>
