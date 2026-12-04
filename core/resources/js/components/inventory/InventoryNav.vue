<template>
  <nav class="inventory-nav" aria-label="ناوبری انبارداری">
    <div class="inventory-nav__scroller">
      <Link
        v-for="item in items"
        :key="item.name"
        :href="itemHref(item)"
        class="inventory-nav__link"
        :class="{ active: isActive(item) }"
      >
        <i :class="item.icon"></i>
        <span>{{ item.label }}</span>
      </Link>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import './inventory-shared.css';

const props = defineProps({
  restaurantId: { type: [Number, String], required: true },
  labels: { type: Object, default: () => ({}) },
  permissions: { type: Object, default: () => ({}) },
});

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const assistMode = computed(() => page.props.value?.assistMode === true);

const items = computed(() => {
  const list = [
    {
      name: 'inventory.index',
      label: props.labels.inventory || 'انبار',
      icon: 'bx bx-package',
      routes: ['inventory.index', 'inventory.manageMenuIngredients'],
      assistRoutes: ['people.assist.inventory.index', 'people.assist.inventory.manageMenuIngredients'],
      match: /\/restaurant\/\d+\/inventory(?:\/menu\/\d+)?\/?$/,
    },
  ];

  if (props.permissions?.canViewReport !== false) {
    list.push({
      name: 'inventory.report',
      label: props.labels.report || 'گزارش',
      icon: 'bx bx-bar-chart-alt-2',
      routes: ['inventory.report'],
      assistRoutes: ['people.assist.inventory.report'],
      match: /\/inventory\/report/,
    });
  }

  return list;
});

const currentPath = computed(() => {
  const rawUrl = page.url?.value ?? page.url ?? (typeof window !== 'undefined' ? window.location.pathname : '');
  return String(rawUrl).split('?')[0];
});

const currentRouteName = computed(() => {
  const propsBag = page.props?.value ?? page.props ?? {};
  return propsBag?.ziggy?.route?.name || '';
});

const itemHref = (item) => assistMode.value
  ? routeFn(`people.assist.${item.name}`, { restaurant: props.restaurantId })
  : routeFn(item.name, { restaurant: props.restaurantId });

const isActive = (item) => {
  const routeName = currentRouteName.value;
  if (routeName && item.routes?.length) {
    return assistMode.value
      ? item.assistRoutes?.includes(routeName) || false
      : item.routes.includes(routeName);
  }
  return assistMode.value
    ? currentPath.value.includes('/inventory') && (
      item.name === 'inventory.report'
        ? currentPath.value.endsWith('/report')
        : !currentPath.value.endsWith('/report')
    )
    : item.match.test(currentPath.value);
};
</script>
