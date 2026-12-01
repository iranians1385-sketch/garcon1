<template>
  <div class="menu-builder">
    <UiToastStack :toasts="toasts" @close="() => {}" />

    <VenueSetupBanner
      v-if="setupCoach"
      :coach="setupCoach"
      icon="bx bx-food-menu"
      storage-key="venue-setup-banner-menu"
    />

    <MenuManagementHeader
      :restaurant="restaurant"
      :category-label="addCategoryLabel"
      :category-word="isCountersMode ? 'پیشخوان' : 'دسته'"
      :stats="menuStats"
      @add-category="openCategoryDrawer()"
      @back="goTo(route('venues.index'))"
    />

    <MenuBuilderToolbar
      v-if="localCategories.length"
      v-model="searchQuery"
      :active-filter="statusFilter"
      :chips="filterChips"
      :is-filtering="isFiltering"
      @update:active-filter="statusFilter = $event"
    />

    <section v-if="!localCategories.length" class="menu-builder__empty">
      <EmptyCategoryState
        :title="emptyCategoriesLabel"
        :description="emptyDescription"
        :action-label="addCategoryLabel"
        @action="openCategoryDrawer()"
      />
    </section>

    <section v-else-if="!visibleCategories.length" class="menu-builder__empty">
      <i class="bx bx-search-alt"></i>
      <p>موردی با این فیلتر پیدا نشد</p>
      <UiButton ghost type="button" @click="clearFilters">پاک کردن فیلتر</UiButton>
    </section>

    <section v-else class="menu-builder__list">
      <MenuCategoryPanel
        v-for="category in visibleCategories"
        :key="category.id"
        :category="category"
        :open="isCategoryOpen(category.id)"
        :open-sub-ids="openSubcategoryIds"
        :format-price="formatPrice"
        :show-subcategories="showSubcategories"
        :counter-mode="isCountersMode"
        :subcategory-label="subcategoryActionLabel"
        :drag-disabled="isFiltering"
        :drag-over="drag.isDragOver('category', category.id)"
        :is-menu-drag-over="(menuId, parentId) => drag.isDragOver('menu', menuId, parentId)"
        :item-count="countCategoryItems(category)"
        @toggle="toggleCategory(category.id)"
        @toggle-sub="toggleSubcategory"
        @add-item="openItemDrawer"
        @add-subcategory="openSubcategoryDrawer"
        @edit-category="openCategoryDrawer"
        @delete-category="confirmDeleteCategory"
        @edit-subcategory="openSubcategoryDrawer"
        @delete-subcategory="confirmDeleteSubcategory"
        @edit-item="(item) => openItemDrawer(item.category_id, item)"
        @toggle-item="handleToggle"
        @extras-item="openExtras"
        @delete-item="confirmDeleteItem"
        @category-drag-start="drag.onCategoryDragStart"
        @category-pointer-drag="(e, id) => drag.startPointerDrag(e, { type: 'category', id })"
        @category-drop="drag.onCategoryDrop"
        @subcategory-drag-start="drag.onSubcategoryDragStart"
        @subcategory-pointer-drag="(e, parentId, id) => drag.startPointerDrag(e, { type: 'subcategory', id, parentId })"
        @subcategory-drop="drag.onSubcategoryDrop"
        @menu-drag-start="drag.onMenuDragStart"
        @menu-pointer-drag="(e, parentId, id) => drag.startPointerDrag(e, { type: 'menu', id, parentId })"
        @menu-drop="drag.onMenuDrop"
      />
    </section>

    <button
      v-if="localCategories.length"
      type="button"
      class="menu-builder__fab"
      :title="addCategoryLabel"
      @click="openCategoryDrawer()"
    >
      <i class="bx bx-plus"></i>
    </button>

    <CategoryFormDrawer
      :open="drawer.category.open"
      :mode="drawer.category.mode"
      :data="drawer.category.data"
      :loading="loading"
      :title-create="categoryDrawerCreateTitle"
      :title-edit="categoryDrawerEditTitle"
      @close="drawer.category.open = false"
      @submit="handleCategorySubmit"
    />

    <SubcategoryFormDrawer
      v-if="showSubcategories"
      :open="drawer.subcategory.open"
      :mode="drawer.subcategory.mode"
      :data="drawer.subcategory.data"
      :parent-options="localCategories"
      :loading="loading"
      :title-create="subcategoryDrawerCreateTitle"
      :title-edit="subcategoryDrawerEditTitle"
      :parent-label="isCountersMode ? 'پیشخوان' : 'دسته والد'"
      @close="drawer.subcategory.open = false"
      @submit="handleSubcategorySubmit"
    />

    <ItemFormDrawer
      :open="drawer.item.open"
      :mode="drawer.item.mode"
      :data="drawer.item.data"
      :category-options="flatCategoryOptions"
      :loading="loading"
      @close="drawer.item.open = false"
      @submit="handleItemSubmit"
    />

    <MenuExtrasModal
      v-if="extrasModal.open"
      :open="extrasModal.open"
      :restaurant-id="restaurant.id"
      :menu-item="extrasModal.item"
      :labels="extrasLabels"
      :csrf="csrf"
      :route="route"
      @close="extrasModal.open = false"
    />

    <UiConfirmModal
      v-model="deleteConfirm.open"
      :title="deleteConfirm.title"
      :message="deleteConfirm.message"
      :confirm-text="deleteConfirm.confirmText"
      cancel-text="انصراف"
      :danger="true"
      @confirm="handleDeleteConfirm"
      @cancel="deleteConfirm.action = null"
    />
  </div>
</template>

<script>
import { computed, reactive } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import MenuExtrasModal from '../../components/menu/MenuExtrasModal.vue';
import MenuManagementHeader from '../../components/menu-management/MenuManagementHeader.vue';
import MenuBuilderToolbar from '../../components/menu-management/MenuBuilderToolbar.vue';
import MenuCategoryPanel from '../../components/menu-management/MenuCategoryPanel.vue';
import CategoryFormDrawer from '../../components/menu-management/CategoryFormDrawer.vue';
import SubcategoryFormDrawer from '../../components/menu-management/SubcategoryFormDrawer.vue';
import ItemFormDrawer from '../../components/menu-management/ItemFormDrawer.vue';
import EmptyCategoryState from '../../components/menu-management/EmptyCategoryState.vue';
import VenueSetupBanner from '../../components/venue/VenueSetupBanner.vue';
import { useMenuManagement } from '../../composables/useMenuManagement';
import { useMenuDragDrop } from '../../composables/useMenuDragDrop';

export default {
  name: 'RestaurantMenuV2',
  layout: AppLayout,
  components: {
    UiButton,
    UiConfirmModal,
    UiToastStack,
    MenuExtrasModal,
    MenuManagementHeader,
    MenuBuilderToolbar,
    MenuCategoryPanel,
    CategoryFormDrawer,
    SubcategoryFormDrawer,
    ItemFormDrawer,
    EmptyCategoryState,
    VenueSetupBanner,
  },
  setup() {
    const mm = useMenuManagement();
    const page = usePage();
    const extrasModal = reactive({ open: false, item: null });
    const deleteConfirm = reactive({
      open: false,
      title: 'حذف',
      message: '',
      confirmText: 'حذف',
      action: null,
    });

    const drag = useMenuDragDrop({
      localCategories: mm.localCategories,
      isFiltering: mm.isFiltering,
      route: mm.route,
      restaurantId: computed(() => mm.restaurant.value?.id),
      axiosConfig: () => ({
        headers: {
          'X-CSRF-TOKEN': mm.csrf.value,
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      }),
      pushToast: mm.pushToast,
      refresh: mm.refresh,
    });

    const isSetupMode = computed(() => {
      if (typeof window === 'undefined') return false;
      return new URLSearchParams(window.location.search).get('setup') === '1';
    });

    const setupCoach = computed(() => page.props.value?.setupCoach || null);

    const setupGuideHref = computed(() => {
      const id = mm.restaurant.value?.id;
      if (!id) return '';
      return typeof globalThis.route === 'function'
        ? globalThis.route('venues.setup', id)
        : `/venues/${id}/setup`;
    });

    const setupDescription = computed(() => (
      mm.isCountersMode.value
        ? 'پیشخوان و دسته‌های منو را بسازید.'
        : 'دسته‌ها و آیتم‌های منو را اضافه کنید.'
    ));

    const emptyDescription = computed(() => (
      mm.isCountersMode.value
        ? 'هر پیشخوان می‌تواند چند دسته منو داشته باشد.'
        : 'دسته بسازید و آیتم‌ها را داخل آن قرار دهید.'
    ));

    const categoryDrawerCreateTitle = computed(() => (
      mm.isCountersMode.value ? 'پیشخوان جدید' : 'دسته جدید'
    ));
    const categoryDrawerEditTitle = computed(() => (
      mm.isCountersMode.value ? 'ویرایش پیشخوان' : 'ویرایش دسته'
    ));
    const subcategoryDrawerCreateTitle = computed(() => (
      mm.isCountersMode.value ? 'دسته منو جدید' : 'زیردسته جدید'
    ));
    const subcategoryDrawerEditTitle = computed(() => (
      mm.isCountersMode.value ? 'ویرایش دسته منو' : 'ویرایش زیردسته'
    ));

    const goTo = (url) => {
      if (url && url !== '#') window.location.href = url;
    };

    const run = async (fn) => {
      mm.loading.value = true;
      try {
        await fn();
      } catch (error) {
        mm.pushToast(mm.getErrorMessage(error), 'error');
      } finally {
        mm.loading.value = false;
      }
    };

    const handleCategorySubmit = () => run(mm.submitCategory);
    const handleSubcategorySubmit = () => run(mm.submitSubcategory);
    const handleItemSubmit = () => run(mm.submitItem);
    const handleToggle = (item) => run(() => mm.toggleItemActive(item));

    const openExtras = (item) => {
      extrasModal.item = item;
      extrasModal.open = true;
    };

    const askDelete = ({ title, message, action }) => {
      deleteConfirm.title = title;
      deleteConfirm.message = message;
      deleteConfirm.confirmText = 'حذف';
      deleteConfirm.action = action;
      deleteConfirm.open = true;
    };

    const handleDeleteConfirm = () => {
      const action = deleteConfirm.action;
      deleteConfirm.action = null;
      if (action) run(action);
    };

    const confirmDeleteItem = (item) => {
      askDelete({
        title: 'حذف آیتم',
        message: `آیتم «${item.name}» برای همیشه حذف شود؟ این کار قابل بازگشت نیست.`,
        action: () => mm.deleteItem(item.id),
      });
    };

    const confirmDeleteCategory = (category) => {
      askDelete({
        title: mm.isCountersMode.value ? 'حذف پیشخوان' : 'حذف دسته',
        message: mm.isCountersMode.value
          ? `پیشخوان «${category.name}» و همه دسته‌ها و آیتم‌هایش حذف شود؟ این کار قابل بازگشت نیست.`
          : `دسته «${category.name}» و آیتم‌های آن حذف شود؟ این کار قابل بازگشت نیست.`,
        action: () => mm.deleteCategory(category.id),
      });
    };

    const confirmDeleteSubcategory = (sub) => {
      askDelete({
        title: 'حذف زیردسته',
        message: `زیردسته «${sub.name}» و آیتم‌های آن حذف شود؟ این کار قابل بازگشت نیست.`,
        action: () => mm.deleteCategory(sub.id),
      });
    };

    return {
      ...mm,
      drag,
      extrasModal,
      deleteConfirm,
      isSetupMode,
      setupCoach,
      setupGuideHref,
      setupDescription,
      emptyDescription,
      categoryDrawerCreateTitle,
      categoryDrawerEditTitle,
      subcategoryDrawerCreateTitle,
      subcategoryDrawerEditTitle,
      goTo,
      handleCategorySubmit,
      handleSubcategorySubmit,
      handleItemSubmit,
      handleToggle,
      openExtras,
      handleDeleteConfirm,
      confirmDeleteItem,
      confirmDeleteCategory,
      confirmDeleteSubcategory,
    };
  },
};
</script>

<style scoped>
.menu-builder {
  display: grid;
  gap: 1.2rem;
  padding-bottom: 4.5rem;
}

.menu-builder__list {
  display: grid;
  gap: 0.6rem;
}

.menu-builder__empty {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--text-muted, #64748b);
  display: grid;
  gap: 0.65rem;
  justify-items: center;
  border: 1px dashed var(--panel-border, #dbe5f2);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
}

.menu-builder__empty i { font-size: 2rem; opacity: 0.45; color: var(--brand-500, #e32652); }
.menu-builder__empty p { margin: 0; }

.menu-builder__fab {
  position: fixed;
  bottom: 1.25rem;
  inset-inline-start: 1.25rem;
  width: 52px;
  height: 52px;
  border: none;
  border-radius: 50%;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  font-size: 1.5rem;
  cursor: pointer;
  box-shadow: 0 6px 22px rgba(201, 31, 71, 0.35);
  display: none;
  place-items: center;
  z-index: 50;
}

@media (max-width: 640px) {
  .menu-builder__fab { display: grid; }
}
</style>
