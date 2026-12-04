<template>
  <div class="venues-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="venues-head">
      <div class="venues-head__copy">
        <h1>{{ labels.pageTitle }}</h1>
        <p>{{ labels.pageSubtitle }}</p>
      </div>
      <Link v-if="canCreateRestaurant" :href="route('venues.create')" class="add-btn">
        <i class="bx bx-plus"></i>
        {{ labels.addRestaurant }}
      </Link>
    </header>

    <section v-if="restaurants.length" class="venues-list">
      <RestaurantCard
        v-for="restaurant in orderedRestaurants"
        :key="restaurant.id"
        :restaurant="restaurant"
        :labels="labels"
        :can-use-whatsapp="canUseWhatsapp"
        :access="restaurantAccess"
        :route="restaurantRoute"
        @delete="destroyRestaurant"
      />
    </section>

    <section v-else class="empty-state">
      <div class="empty-state__art" aria-hidden="true">
        <i class="bx bx-store-alt"></i>
      </div>
      <h3>{{ labels.emptyState }}</h3>
      <p>با ویزارد گام‌به‌گام، مجموعه خود را در کمتر از ۵ دقیقه بسازید.</p>
      <Link v-if="canCreateRestaurant" :href="route('venues.create')" class="add-btn">
        <i class="bx bx-rocket"></i>
        شروع ساخت مجموعه
      </Link>
    </section>

    <UiConfirmModal
      v-model="confirmState.open"
      :title="labels.confirmDeleteTitle || labels.confirmDelete || 'Are you sure?'"
      :message="labels.confirmDeleteMessage || ''"
      :confirm-text="labels.delete || 'حذف'"
      :cancel-text="labels.cancel || 'انصراف'"
      :danger="true"
      @confirm="confirmDeleteRestaurant"
    />
  </div>
</template>

<script>
import { computed, reactive } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import RestaurantCard from '../../components/RestaurantCard.vue';
import { useToast } from '../../composables/useToast';
import { useFlashToast } from '../../composables/useFlashToast';
import { useAppRoute } from '../../composables/useAppRoute';

export default {
  name: 'UserRestaurants',
  layout: AppLayout,
  components: {
    Link,
    UiConfirmModal,
    UiToastStack,
    RestaurantCard,
  },
  setup() {
    const page = usePage();
    const { toasts, showToast, closeToast } = useToast();
    useFlashToast(showToast);
    const restaurants = computed(() => page.props.value?.restaurants || []);
    const labels = computed(() => page.props.value?.labels || {});
    const canUseWhatsapp = computed(() => !!page.props.value?.can_use_whatsapp);
    const sharedProps = computed(() => page.props.value || {});
    const route = useAppRoute(() => sharedProps.value);
    const assistMode = computed(() => sharedProps.value?.assistMode === true);
    const assistPermissions = computed(() => sharedProps.value?.assistContext?.permissions || []);
    const hasAssistPermission = (permission) => assistPermissions.value.includes(permission);
    const restaurantRoute = (name, parameter) => {
      if (assistMode.value && name === 'venues.menu') {
        return `${route('people.assist.workspace', { restaurant: parameter })}?section=menu`;
      }
      if (assistMode.value && name === 'venues.setup') {
        return route('people.assist.panel.venues', { restaurant: parameter });
      }
      return route(name, parameter);
    };

    const orderedRestaurants = computed(() => {
      const list = [...restaurants.value];
      return list.sort((a, b) => {
        const aDone = a.setup_progress?.is_complete ? 1 : 0;
        const bDone = b.setup_progress?.is_complete ? 1 : 0;
        if (aDone !== bDone) return aDone - bDone;
        return (a.setup_progress?.percent || 0) - (b.setup_progress?.percent || 0);
      });
    });

    const legacyPermissionMap = {
      owner: ['restaurants.manage', 'restaurants.create', 'restaurants.edit', 'restaurants.delete', 'restaurants.qr.manage', 'restaurants.journeys.manage', 'menu.manage'],
      accountant: [],
      receiver: ['menu.manage'],
    };
    const userPermissions = computed(() => {
      const permissions = sharedProps.value?.auth?.user?.permissions || [];
      if (permissions.length) return permissions;
      return legacyPermissionMap[sharedProps.value?.auth?.user?.permission] || [];
    });
    const can = (permission) => userPermissions.value.includes(permission);
    const canAny = (permissions) => permissions.some((permission) => can(permission));
    const canCreateRestaurant = computed(() => !assistMode.value && canAny(['restaurants.manage', 'restaurants.create']));
    const restaurantAccess = computed(() => assistMode.value ? {
      menu: hasAssistPermission('assist.menu.view'),
      qr: false,
      edit: false,
      journeys: false,
      seating: false,
      delete: false,
    } : ({
      menu: canAny([
        'menu.manage',
        'menu.view',
        'menu.category.manage',
        'menu.category.sort',
        'menu.item.manage',
        'menu.item.sort',
        'menu.options.manage',
        'menu.options.sort',
        'menu.image.manage',
        'menu.image.sort',
      ]),
      qr: canAny(['restaurants.manage', 'restaurants.qr.manage']),
      edit: canAny(['restaurants.manage', 'restaurants.edit']),
      journeys: canAny(['restaurants.manage', 'restaurants.journeys.manage']),
      seating: canAny(['restaurants.manage', 'restaurants.edit', 'orders.view']),
      delete: canAny(['restaurants.manage', 'restaurants.delete']),
    }));

    const confirmState = reactive({
      open: false,
      restaurantId: null,
    });

    const openDeleteModal = (restaurantId) => {
      confirmState.open = true;
      confirmState.restaurantId = restaurantId;
    };

    const confirmDeleteRestaurant = () => {
      const restaurantId = confirmState.restaurantId;
      if (!restaurantId) return;
      Inertia.delete(route('venues.destroy', restaurantId), {
        preserveScroll: true,
      });
      confirmState.restaurantId = null;
    };

    return {
      restaurants,
      orderedRestaurants,
      labels,
      canUseWhatsapp,
      restaurantRoute,
      canCreateRestaurant,
      restaurantAccess,
      confirmState,
      route,
      toasts,
      closeToast,
      destroyRestaurant: openDeleteModal,
      confirmDeleteRestaurant,
    };
  },
};
</script>

<style scoped>
.venues-page {
  --vp-ink: var(--text-main, #1d1d1d);
  --vp-muted: var(--text-muted, #585959);
  --vp-border: var(--panel-border, rgba(0, 0, 0, 0.08));
  --vp-panel: var(--panel-bg, #fff);
  --vp-brand: var(--brand-500, #e32652);
  display: grid;
  gap: 1.15rem;
}

.venues-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.15rem 1.2rem;
  border: 1px solid var(--vp-border);
  border-radius: 14px;
  background:
    radial-gradient(ellipse 55% 120% at 100% 0%, rgba(227, 38, 82, 0.06), transparent 55%),
    var(--vp-panel);
}

.venues-head__copy h1 {
  margin: 0;
  font-size: 1.28rem;
  font-weight: 800;
  color: var(--vp-ink);
}

.venues-head__copy p {
  margin: 0.3rem 0 0;
  font-size: 0.84rem;
  color: var(--vp-muted);
  line-height: 1.5;
}

.add-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  flex: 0 0 auto;
  padding: 0.72rem 1.1rem;
  border-radius: 11px;
  background: var(--vp-brand);
  color: #fff;
  font-weight: 750;
  text-decoration: none;
  white-space: nowrap;
  box-shadow: 0 8px 20px rgba(227, 38, 82, 0.2);
}

.venues-list {
  display: grid;
  gap: 1rem;
}

.empty-state {
  display: grid;
  justify-items: center;
  gap: 0.55rem;
  padding: 2.75rem 1.25rem;
  text-align: center;
  border: 1px dashed var(--vp-border);
  border-radius: 14px;
  background: var(--vp-panel);
}

.empty-state__art {
  width: 64px;
  height: 64px;
  display: grid;
  place-items: center;
  border-radius: 18px;
  background: rgba(227, 38, 82, 0.08);
  color: var(--vp-brand);
  font-size: 1.7rem;
}

.empty-state h3 {
  margin: 0.3rem 0 0;
  color: var(--vp-ink);
  font-size: 1.05rem;
}

.empty-state p {
  margin: 0 0 0.55rem;
  max-width: 26rem;
  font-size: 0.86rem;
  line-height: 1.65;
  color: var(--vp-muted);
}

@media (max-width: 640px) {
  .venues-head {
    flex-direction: column;
    align-items: stretch;
  }

  .add-btn {
    justify-content: center;
  }
}
</style>
