<template>
  <div class="menu-page">
    <section class="menu-hero">
      <div class="hero-top">
        <div class="hero-brand">
          <span class="hero-icon" aria-hidden="true"><i class="bx bx-food-menu"></i></span>
          <div class="hero-text">
            <span class="hero-chip">{{ labels.title }}</span>
            <h1>{{ restaurant.title }}</h1>
            <p v-if="labels.subtitle" class="hero-sub">{{ labels.subtitle }}</p>
          </div>
        </div>
        <div class="hero-actions">
          <UiButton type="button" @click="openCategoryModal()"><i class="bx bx-plus"></i><span>{{ labels.addCategory }}</span></UiButton>
          <UiButton ghost type="button" @click="goTo(route('venues.index'))"><span>{{ labels.backToRestaurants }}</span><i class="bx bx-arrow-back"></i></UiButton>
        </div>
      </div>
      <div v-if="localCategories.length" class="hero-stats" aria-label="خلاصه منو">
        <div class="stat-pill">
          <strong>{{ menuStats.total }}</strong>
          <span>{{ labels.itemCount || 'آیتم' }}</span>
        </div>
        <div class="stat-pill is-live">
          <strong>{{ menuStats.active }}</strong>
          <span>{{ labels.filterActive || 'فعال' }}</span>
        </div>
        <div class="stat-pill is-star">
          <strong>{{ menuStats.suggested }}</strong>
          <span>{{ labels.filterSuggested || 'پیشنهادی' }}</span>
        </div>
        <div v-if="menuStats.inactive" class="stat-pill is-mute">
          <strong>{{ menuStats.inactive }}</strong>
          <span>{{ labels.filterInactive || 'غیرفعال' }}</span>
        </div>
      </div>
    </section>

    <section v-if="localCategories.length" class="menu-toolbar">
      <label class="search-field">
        <i class="bx bx-search" aria-hidden="true"></i>
        <input
          v-model.trim="searchQuery"
          type="search"
          :placeholder="labels.searchPlaceholder"
          autocomplete="off"
        />
        <button v-if="searchQuery" type="button" class="search-clear" :aria-label="labels.cancel" @click="searchQuery = ''">
          <i class="bx bx-x"></i>
        </button>
      </label>
      <div class="filter-chips" role="tablist">
        <button
          v-for="chip in filterChips"
          :key="chip.id"
          type="button"
          class="filter-chip"
          :class="{ 'is-active': statusFilter === chip.id }"
          role="tab"
          :aria-selected="statusFilter === chip.id"
          @click="statusFilter = chip.id"
        >
          <i v-if="chip.icon" :class="chip.icon" aria-hidden="true"></i>
          <span>{{ chip.label }}</span>
          <em v-if="chip.count !== null">{{ chip.count }}</em>
        </button>
      </div>
      <p v-if="isFiltering" class="toolbar-hint"><i class="bx bx-info-circle"></i>{{ labels.dragDisabledWhileFiltering }}</p>
    </section>

    <section v-if="visibleCategories.length" class="categories-grid">
      <UiCard
        v-for="category in visibleCategories"
        :key="category.id"
        class="category-card"
        :class="{ 'is-drag-over': isPointerDragOver('category', category.id) }"
        data-drag-target="category"
        :data-category-id="category.id"
        @dragover.prevent
        @drop="onCategoryDrop(category.id)"
      >
        <header
          class="category-header"
          :class="{ 'is-nest-over': isNestTargetOver(category.id) }"
          role="button"
          tabindex="0"
          data-drag-target="category-nest"
          :data-category-id="category.id"
          @click="toggleCategory(category.id)"
          @keydown.enter.prevent="toggleCategory(category.id)"
          @keydown.space.prevent="toggleCategory(category.id)"
          @dragover.prevent="onNestDragOver(category.id)"
          @dragleave="onNestDragLeave"
          @drop.stop.prevent="onCategoryNestDrop(category.id)"
        >
          <div class="header-main">
            <button
              type="button"
              class="drag-handle"
              :class="{ 'is-disabled': isFiltering }"
              draggable="true"
              aria-label="جابجایی دسته"
              :disabled="isFiltering"
              @click.stop
              @dragstart.stop="!isFiltering && onCategoryDragStart(category.id)"
              @pointerdown.stop.prevent="!isFiltering && startPointerDrag($event, { type: 'category', id: category.id })"
            >
              <i></i><i></i><i></i>
            </button>
            <div class="title-wrap">
              <button type="button" class="toggle-btn" @click.stop="toggleCategory(category.id)"><i :class="isCategoryOpen(category.id) ? 'bx bx-chevron-down' : 'bx bx-chevron-left'"></i></button>
              <img v-if="category.image" :src="category.image" :alt="category.name" class="category-image" />
              <span v-else class="category-image is-placeholder" aria-hidden="true"><i class="bx bx-category"></i></span>
              <div class="title-copy">
                <h2>{{ category.name }}</h2>
                <span class="cat-count">{{ countCategoryItems(category) }} {{ labels.itemCount || 'آیتم' }}</span>
              </div>
            </div>
          </div>
          <div class="header-actions" @click.stop>
            <button type="button" class="icon-action" @click="openCategoryModal(category)"><i class="bx bx-edit-alt"></i></button>
            <button type="button" class="icon-action danger" @click="openDelete('category', category.id)"><i class="bx bx-trash"></i></button>
          </div>
        </header>

        <transition name="accordion"><div v-if="isCategoryOpen(category.id)" class="category-body">
          <div class="sub-actions">
            <button type="button" class="action-link is-primary" @click="openMenuItemModal(category.id)"><i class="bx bx-plus"></i><span>{{ labels.addMenuItem }}</span></button>
            <button type="button" class="action-link" @click="openSubCategoryModal(category.id)"><i class="bx bx-folder-plus"></i><span>{{ labels.addSubCategory }}</span></button>
          </div>

          <div class="menu-list">
            <div
              v-for="item in category.menus"
              :key="`category-${category.id}-menu-${item.id}`"
              class="menu-item"
              :class="{
                'is-drag-over': isPointerDragOver('menu', item.id, category.id),
                'is-suggested': item.suggested,
                'is-inactive': !item.active,
                'no-drag': isFiltering,
              }"
              data-drag-target="menu"
              :data-parent-id="category.id"
              :data-menu-id="item.id"
              @dragover.prevent
              @drop="onMenuDrop(category.id, item.id)"
            >
              <button
                v-if="!isFiltering"
                type="button"
                class="drag-handle item-drag-handle"
                draggable="true"
                aria-label="جابجایی آیتم"
                @click.stop
                @dragstart.stop="onMenuDragStart(category.id, item.id)"
                @pointerdown.stop.prevent="startPointerDrag($event, { type: 'menu', id: item.id, parentId: category.id })"
              >
                <i></i><i></i><i></i>
              </button>
              <div class="item-main">
                <div class="item-media">
                  <img v-if="item.image" :src="item.image" :alt="item.name" class="item-image" />
                  <span v-else class="item-image is-placeholder" aria-hidden="true"><i class="bx bx-image"></i></span>
                </div>
                <div class="item-copy">
                  <div class="item-title-row">
                    <h3>{{ item.name }}</h3>
                    <span v-if="item.suggested" class="badge badge-suggested">
                      <i class="bx bxs-star"></i>
                      {{ item.suggestion_title || labels.suggested }}
                    </span>
                  </div>
                  <p v-if="item.description">{{ item.description }}</p>
                  <div class="item-meta">
                    <small class="item-price">{{ formatPrice(item.price) }}</small>
                    <span :class="['status', item.active ? 'is-active' : 'is-inactive']">{{ item.active ? labels.available : labels.notAvailable }}</span>
                  </div>
                </div>
              </div>
              <div class="item-actions">
                <button
                  type="button"
                  class="icon-action star-btn"
                  :class="{ 'is-on': item.suggested }"
                  :title="item.suggested ? labels.unmarkSuggested : labels.markSuggested"
                  :disabled="togglingSuggestedId === item.id"
                  @click="toggleSuggested(item)"
                >
                  <i :class="item.suggested ? 'bx bxs-star' : 'bx bx-star'"></i>
                </button>
                <button type="button" class="icon-action extras-btn" :title="labels.extras" @mouseenter="prefetchExtrasModal(item)" @focus="prefetchExtrasModal(item)" @click="openExtrasModal(item)"><i class="bx bx-layer"></i></button>
                <button type="button" class="icon-action" @click="openMenuItemModal(item.category_id, item)"><i class="bx bx-edit-alt"></i></button>
                <button type="button" class="icon-action danger" @click="openDelete('menu', item.id)"><i class="bx bx-trash"></i></button>
              </div>
            </div>
            <p v-if="!category.menus.length" class="empty-inline">{{ labels.emptyItems }}</p>
          </div>

          <div v-if="category.subcategories.length" class="subcategory-wrap">
            <h4>زیر‌دسته‌ها</h4>
            <UiCard
              v-for="sub in category.subcategories"
              :key="`sub-${sub.id}`"
              class="subcategory-card"
              :class="{ 'is-drag-over': isPointerDragOver('subcategory', sub.id, category.id) }"
              data-drag-target="subcategory"
              :data-parent-id="category.id"
              :data-subcategory-id="sub.id"
              @dragover.prevent
              @drop="onSubcategoryDrop(category.id, sub.id)"
            >
              <div class="subcategory-head" role="button" tabindex="0" @click="toggleSubcategory(sub.id)" @keydown.enter.prevent="toggleSubcategory(sub.id)" @keydown.space.prevent="toggleSubcategory(sub.id)">
                <div class="header-main">
                  <button
                    v-if="!isFiltering"
                    type="button"
                    class="drag-handle"
                    draggable="true"
                    aria-label="جابجایی زیر‌دسته"
                    @click.stop
                    @dragstart.stop="onSubcategoryDragStart(category.id, sub.id)"
                    @pointerdown.stop.prevent="startPointerDrag($event, { type: 'subcategory', id: sub.id, parentId: category.id })"
                  >
                    <i></i><i></i><i></i>
                  </button>
                  <div class="title-wrap">
                    <button type="button" class="toggle-btn" @click.stop="toggleSubcategory(sub.id)"><i :class="isSubcategoryOpen(sub.id) ? 'bx bx-chevron-down' : 'bx bx-chevron-left'"></i></button>
                    <img v-if="sub.image" :src="sub.image" :alt="sub.name" class="subcategory-image" />
                    <div class="subcategory-title">{{ sub.name }}</div>
                  </div>
                </div>
                <div class="header-actions" @click.stop>
                  <button type="button" class="icon-action" @click="openSubCategoryModal(category.id, sub)"><i class="bx bx-edit-alt"></i></button>
                  <button type="button" class="icon-action danger" @click="openDelete('category', sub.id)"><i class="bx bx-trash"></i></button>
                </div>
              </div>

              <transition name="accordion"><div v-if="isSubcategoryOpen(sub.id)" class="subcategory-body">
                <button type="button" class="action-link" @click="openMenuItemModal(sub.id)"><i class="bx bx-food-menu"></i><span>{{ labels.addMenuItem }}</span></button>
                <div class="menu-list compact-list">
                <div
                  v-for="item in sub.menus"
                  :key="`sub-${sub.id}-item-${item.id}`"
                  class="menu-item compact"
                  :class="{
                    'is-drag-over': isPointerDragOver('menu', item.id, sub.id),
                    'is-suggested': item.suggested,
                    'is-inactive': !item.active,
                    'no-drag': isFiltering,
                  }"
                  data-drag-target="menu"
                  :data-parent-id="sub.id"
                  :data-menu-id="item.id"
                  @dragover.prevent
                  @drop="onMenuDrop(sub.id, item.id)"
                >
                  <button
                    v-if="!isFiltering"
                    type="button"
                    class="drag-handle item-drag-handle"
                    draggable="true"
                    aria-label="جابجایی آیتم"
                    @click.stop
                    @dragstart.stop="onMenuDragStart(sub.id, item.id)"
                    @pointerdown.stop.prevent="startPointerDrag($event, { type: 'menu', id: item.id, parentId: sub.id })"
                  >
                    <i></i><i></i><i></i>
                  </button>
                  <div class="item-main">
                    <div class="item-media">
                      <img v-if="item.image" :src="item.image" :alt="item.name" class="item-image" />
                      <span v-else class="item-image is-placeholder" aria-hidden="true"><i class="bx bx-image"></i></span>
                    </div>
                    <div class="item-copy">
                      <div class="item-title-row">
                        <h3>{{ item.name }}</h3>
                        <span v-if="item.suggested" class="badge badge-suggested">
                          <i class="bx bxs-star"></i>
                          {{ item.suggestion_title || labels.suggested }}
                        </span>
                      </div>
                      <div class="item-meta">
                        <small class="item-price">{{ formatPrice(item.price) }}</small>
                        <span :class="['status', item.active ? 'is-active' : 'is-inactive']">{{ item.active ? labels.available : labels.notAvailable }}</span>
                      </div>
                    </div>
                  </div>
                  <div class="item-actions">
                    <button
                      type="button"
                      class="icon-action star-btn"
                      :class="{ 'is-on': item.suggested }"
                      :title="item.suggested ? labels.unmarkSuggested : labels.markSuggested"
                      :disabled="togglingSuggestedId === item.id"
                      @click="toggleSuggested(item)"
                    >
                      <i :class="item.suggested ? 'bx bxs-star' : 'bx bx-star'"></i>
                    </button>
                    <button type="button" class="icon-action extras-btn" :title="labels.extras" @mouseenter="prefetchExtrasModal(item)" @focus="prefetchExtrasModal(item)" @click="openExtrasModal(item)"><i class="bx bx-layer"></i></button>
                    <button type="button" class="icon-action" @click="openMenuItemModal(item.category_id, item)"><i class="bx bx-edit-alt"></i></button>
                    <button type="button" class="icon-action danger" @click="openDelete('menu', item.id)"><i class="bx bx-trash"></i></button>
                  </div>
                </div>
                </div>
                <p v-if="!sub.menus.length" class="empty-inline">{{ labels.emptyItems }}</p>
              </div></transition>
            </UiCard>
          </div>
        </div></transition>
      </UiCard>
    </section>

    <section v-else-if="localCategories.length" class="empty-state is-filter">
      <i class="bx bx-search-alt"></i>
      <h3>{{ labels.emptySearch }}</h3>
      <UiButton ghost type="button" @click="clearFilters">{{ labels.filterAll }}</UiButton>
    </section>
    <section v-else class="empty-state"><i class="bx bx-food-menu"></i><h3>{{ labels.emptyCategories }}</h3><UiButton type="button" @click="openCategoryModal()">{{ labels.addCategory }}</UiButton></section>

    <UiModalOverlay :model-value="modal.open" layout="scroll" @update:model-value="onModalOverlayChange">
        <UiCard class="modal-card">
          <h3 class="modal-title">{{ modalTitle }}</h3>
          <form class="modal-form" @submit.prevent="submitModal">
            <div class="modal-body">
              <template v-if="modal.type === 'category'">
                <UiInput v-model="forms.category.name" :placeholder="labels.name" required />
                <div
                  class="upload-box"
                  :class="{ 'is-dragover': uploadDragOver.category }"
                  @dragover.prevent="onUploadDragOver('category')"
                  @dragleave.prevent="onUploadDragLeave('category')"
                  @drop.prevent="onUploadDrop($event, 'category')"
                >
                  <div class="upload-preview"><img v-if="previews.category" :src="previews.category" alt="category preview" /><i v-else class="bx bx-image-add"></i></div>
                  <div class="upload-meta"><strong>تصویر دسته‌بندی</strong><small>{{ forms.category.image ? forms.category.image.name : 'PNG/JPG تا 2MB' }}</small></div>
                  <label for="cat-image" class="upload-btn">انتخاب تصویر</label>
                  <input id="cat-image" class="upload-input" type="file" accept="image/*" @change="onFileChange($event, 'category')" />
                </div>
              </template>

              <template v-if="modal.type === 'subcategory'">
                <UiInput v-model="forms.subcategory.name" :placeholder="labels.name" required />
                <UiSelect v-model="forms.subcategory.parent" required><option :value="''">{{ labels.selectCategory }}</option><option v-for="option in parentCategoryOptions" :key="option.id" :value="String(option.id)">{{ option.name }}</option></UiSelect>
                <div
                  class="upload-box"
                  :class="{ 'is-dragover': uploadDragOver.subcategory }"
                  @dragover.prevent="onUploadDragOver('subcategory')"
                  @dragleave.prevent="onUploadDragLeave('subcategory')"
                  @drop.prevent="onUploadDrop($event, 'subcategory')"
                >
                  <div class="upload-preview"><img v-if="previews.subcategory" :src="previews.subcategory" alt="subcategory preview" /><i v-else class="bx bx-image-add"></i></div>
                  <div class="upload-meta"><strong>تصویر زیر‌دسته</strong><small>{{ forms.subcategory.image ? forms.subcategory.image.name : 'PNG/JPG تا 2MB' }}</small></div>
                  <label for="sub-image" class="upload-btn">انتخاب تصویر</label>
                  <input id="sub-image" class="upload-input" type="file" accept="image/*" @change="onFileChange($event, 'subcategory')" />
                </div>
              </template>

              <template v-if="modal.type === 'menu'">
                <UiInput v-model="forms.menu.name" :placeholder="labels.name" required />
                <UiInput v-model="forms.menu.description" :placeholder="labels.description" />
                <UiInput v-model="forms.menu.price" type="number" step="0.01" :placeholder="labels.price" required />
                <div class="field-row">
                  <label class="field-label">{{ labels.typeLabel }}</label>
                  <UiSelect v-model="forms.menu.type" required>
                    <option value="veg">{{ labels.typeVeg }}</option>
                    <option value="nonveg">{{ labels.typeNonveg }}</option>
                  </UiSelect>
                </div>
                <UiSelect v-model="forms.menu.category_id" required><option :value="''">{{ labels.selectCategory }}</option><option v-for="option in flatCategoryOptions" :key="option.id" :value="String(option.id)">{{ option.path }}</option></UiSelect>
                <label class="switch-line modern-switch" :class="{ 'is-on': forms.menu.active }">
                  <input v-model="forms.menu.active" type="checkbox" />
                  <span class="switch-track"><span class="switch-thumb"><i :class="forms.menu.active ? 'bx bx-check' : 'bx bx-x'"></i></span></span>
                  <span class="switch-copy">
                    <strong>{{ labels.available }}</strong>
                    <small>{{ forms.menu.active ? 'این آیتم در منو نمایش داده می‌شود' : 'این آیتم فعلاً مخفی است' }}</small>
                  </span>
                </label>
                <label class="switch-line modern-switch is-suggested-switch" :class="{ 'is-on': forms.menu.suggested }">
                  <input v-model="forms.menu.suggested" type="checkbox" />
                  <span class="switch-track"><span class="switch-thumb"><i :class="forms.menu.suggested ? 'bx bxs-star' : 'bx bx-star'"></i></span></span>
                  <span class="switch-copy">
                    <strong>{{ labels.suggested }}</strong>
                    <small>{{ labels.suggestedHint }}</small>
                  </span>
                </label>
                <UiInput
                  v-if="forms.menu.suggested"
                  v-model="forms.menu.suggestion_title"
                  :placeholder="labels.suggestionTitlePlaceholder || labels.suggestionTitle"
                />
                <div
                  class="upload-box"
                  :class="{ 'is-dragover': uploadDragOver.menu }"
                  @dragover.prevent="onUploadDragOver('menu')"
                  @dragleave.prevent="onUploadDragLeave('menu')"
                  @drop.prevent="onUploadDrop($event, 'menu')"
                >
                  <div class="upload-preview"><img v-if="previews.menu" :src="previews.menu" alt="menu preview" /><i v-else class="bx bx-image-add"></i></div>
                  <div class="upload-meta"><strong>تصویر آیتم</strong><small>{{ forms.menu.image ? forms.menu.image.name : 'PNG/JPG تا 2MB' }}</small></div>
                  <label for="menu-image" class="upload-btn">انتخاب تصویر</label>
                  <input id="menu-image" class="upload-input" type="file" accept="image/*" @change="onFileChange($event, 'menu')" />
                </div>
              </template>

              <p v-if="errors.general" class="error-text">{{ errors.general }}</p>
            </div>
            <div class="modal-actions"><UiButton type="submit" :disabled="loading">{{ loading ? labels.pleaseWait : labels.save }}</UiButton><UiButton ghost type="button" @click="closeModal">{{ labels.cancel }}</UiButton></div>
          </form>
        </UiCard>
    </UiModalOverlay>

    <UiConfirmModal v-model="confirm.open" :title="labels.confirmDelete || 'حذف آیتم'" :message="labels.confirmDeleteMessage || 'آیا مطمئن هستید؟'" :confirm-text="labels.delete" :cancel-text="labels.cancel" :danger="true" @confirm="confirmDelete" />

    <UiConfirmModal
      v-model="nestConfirm.open"
      title="تبدیل به زیر‌دسته"
      :message="nestConfirmMessage"
      confirm-text="بله، منتقل شود"
      :cancel-text="labels.cancel || 'انصراف'"
      :danger="false"
      @confirm="confirmNestCategory"
    />

    <MenuExtrasModal
      :open="extrasModal.open"
      :restaurant-id="restaurant.id"
      :menu-item="extrasModal.item"
      :labels="extrasLabels"
      :csrf="csrf"
      :route="route"
      @close="closeExtrasModal"
      @toast="onExtrasToast"
    />

    <UiToastStack :toasts="toasts" @close="removeToast" />
  </div>
</template>

<script>
import axios from 'axios';
import { computed, reactive, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiModalOverlay from '../../components/ui/UiModalOverlay.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import MenuExtrasModal from '../../components/menu/MenuExtrasModal.vue';
import { useMenuExtrasCache } from '../../composables/useMenuExtrasCache';

export default {
  name: 'RestaurantMenu',
  layout: AppLayout,
  components: { UiButton, UiCard, UiInput, UiSelect, UiConfirmModal, UiModalOverlay, UiToastStack, MenuExtrasModal },
  setup() {
    const page = usePage();
    const restaurant = computed(() => page.props.value?.restaurant || {});
    const categories = computed(() => page.props.value?.categories || []);
    const localCategories = ref([]);
    const labels = computed(() => page.props.value?.labels || {});
    const extrasLabels = computed(() => page.props.value?.extrasLabels || {});
    const csrf = computed(() => page.props.value?.csrf_token || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
    const sharedProps = computed(() => page.props.value || {});
    const loading = ref(false);
    const searchQuery = ref('');
    const statusFilter = ref('all');
    const togglingSuggestedId = ref(null);
    const draggedCategoryId = ref(null);
    const draggedSubcategory = reactive({ parentId: null, subcategoryId: null });
    const draggedMenu = reactive({ categoryId: null, menuId: null });
    const pointerDrag = reactive({ active: false, type: '', id: null, parentId: null, overId: null, overParentId: null, overType: null });
    const openCategoryIds = ref([]);
    const openSubcategoryIds = ref([]);

    watch(categories, (value) => {
      const cloned = JSON.parse(JSON.stringify(value || []));
      localCategories.value = cloned;
      openCategoryIds.value = [];
      openSubcategoryIds.value = [];
    }, { immediate: true });

    const forms = reactive({
      category: { id: null, name: '', image: null },
      subcategory: { id: null, name: '', parent: '', image: null },
      menu: { id: null, name: '', description: '', price: '', type: 'veg', category_id: '', active: true, suggested: false, suggestion_title: '', image: null },
    });
    const previews = reactive({ category: '', subcategory: '', menu: '' });
    const uploadDragOver = reactive({ category: false, subcategory: false, menu: false });

    const errors = reactive({ general: '' });
    const modal = reactive({ open: false, type: '', mode: 'create' });
    const confirm = reactive({ open: false, type: '', id: null });
    const nestConfirm = reactive({ open: false, sourceId: null, targetId: null, sourceParentId: null, mode: 'root' });
    const nestDragOverId = ref(null);
    const extrasModal = reactive({ open: false, item: null });
    const { prefetch: prefetchMenuExtras } = useMenuExtrasCache();
    const toasts = ref([]);
    const toastTimers = new Map();

    const route = (name, params = {}, absolute = true) => {
      if (typeof globalThis.route === 'function') {
        try { const resolved = globalThis.route(name, params, absolute); if (resolved && resolved !== '#') return resolved; } catch (error) {}
      }
      const ziggy = sharedProps.value?.ziggy || {};
      const routeDef = ziggy?.routes?.[name];
      if (routeDef) {
        let uri = String(routeDef.uri || '');
        const vals = params && typeof params === 'object' ? Object.values(params) : [params];
        vals.forEach((value) => {
          if (value !== null && value !== undefined && value !== '') uri = uri.replace(/\{[^}]+\??\}/, encodeURIComponent(String(value)));
        });
        const base = String(ziggy.url || window.location.origin).replace(/\/+$/g, '');
        return `${base}/${uri.replace(/^\/+/g, '')}`;
      }
      const cleanPath = String(window.location.pathname || '').replace(/\/+$/g, '');
      const match = cleanPath.match(/^(.*)\/venues\/\d+\/menu(?:\/.*)?$/);
      const basePrefix = match && match[1] ? match[1] : '';
      const restaurantId = restaurant.value?.id || (typeof params === 'object' ? params.restaurant : params);
      const objectParams = typeof params === 'object' && params !== null ? params : {};
      const menuId = objectParams.menu || '';
      const localMap = {
        'venues.index': `${basePrefix}/venues`,
        'venues.menu': `${basePrefix}/venues/${restaurantId}/menu`,
        'venues.addCategory': `${basePrefix}/venues/${restaurantId}/add-category`,
        'venues.updateCategory': `${basePrefix}/venues/${restaurantId}/update-category`,
        'venues.deleteCategory': `${basePrefix}/venues/${restaurantId}/delete-category`,
        'venues.reorderCategory': `${basePrefix}/venues/${restaurantId}/reorder-category`,
        'venues.addSubCategory': `${basePrefix}/venues/${restaurantId}/add-sub-category`,
        'venues.updateSubCategory': `${basePrefix}/venues/${restaurantId}/update-sub-category`,
        'venues.addMenuItem': `${basePrefix}/venues/${restaurantId}/add-menu-item`,
        'venues.updateMenuItem': `${basePrefix}/venues/${restaurantId}/update-menu-item`,
        'venues.deleteMenuItem': `${basePrefix}/venues/${restaurantId}/delete-menu-item`,
        'venues.reorderMenuItem': `${basePrefix}/venues/${restaurantId}/reorder-menu-item`,
        'venues.menuItemExtras': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras`,
        'venues.menuAddVariantOption': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/add-variant-option`,
        'venues.menuUpdateVariantOption': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/update-variant-option`,
        'venues.menuDeleteVariantOption': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/delete-variant-option`,
        'venues.menuReorderVariantOption': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/reorder-variant-option`,
        'venues.menuAddVariant': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/add-variant`,
        'venues.menuUpdateVariant': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/update-variant`,
        'venues.menuDeleteVariant': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/delete-variant`,
        'venues.menuReorderVariant': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/reorder-variant`,
        'venues.menuGenerateVariants': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/generate-variants`,
        'venues.menuUpdateVariantPricingMode': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/update-pricing-mode`,
        'venues.menuBulkUpdateVariants': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/bulk-update-variants`,
        'venues.menuAddExtraGroup': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/add-extra-group`,
        'venues.menuUpdateExtraGroup': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/update-extra-group`,
        'venues.menuDeleteExtraGroup': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/delete-extra-group`,
        'venues.menuAddExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/add-extra`,
        'venues.menuUpdateExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/update-extra`,
        'venues.menuDeleteExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/delete-extra`,
        'venues.menuReorderExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/reorder-extra`,
      };
      return localMap[name] || '#';
    };

    const axiosConfig = () => ({ headers: { 'X-CSRF-TOKEN': csrf.value, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    const pushToast = (message, type = 'success', duration = 2600) => {
      const id = Date.now() + Math.random();
      toasts.value = [...toasts.value, { id, message, type, duration }];
      const timer = setTimeout(() => removeToast(id), duration);
      toastTimers.set(id, timer);
    };
    const removeToast = (id) => {
      const timer = toastTimers.get(id);
      if (timer) {
        clearTimeout(timer);
        toastTimers.delete(id);
      }
      toasts.value = toasts.value.filter((toast) => toast.id !== id);
    };
    const modalTitle = computed(() => modal.type === 'category' ? (modal.mode === 'edit' ? labels.value.editCategory : labels.value.addCategory) : modal.type === 'subcategory' ? (modal.mode === 'edit' ? labels.value.editSubCategory : labels.value.addSubCategory) : modal.type === 'menu' ? (modal.mode === 'edit' ? labels.value.editMenuItem : labels.value.addMenuItem) : labels.value.save);
    const nestConfirmMessage = computed(() => {
      if (!nestConfirm.sourceId || !nestConfirm.targetId) return '';
      const targetCategory = localCategories.value.find((item) => String(item.id) === String(nestConfirm.targetId));
      const targetName = targetCategory?.name || '';
      if (nestConfirm.mode === 'sub') {
        const sourceParent = localCategories.value.find((item) => String(item.id) === String(nestConfirm.sourceParentId));
        const sourceSub = (sourceParent?.subcategories || []).find((item) => String(item.id) === String(nestConfirm.sourceId));
        return `آیا می‌خواهید «${sourceSub?.name || ''}» را از «${sourceParent?.name || ''}» به زیر‌دستهٔ «${targetName}» منتقل کنید؟`;
      }
      const sourceCategory = localCategories.value.find((item) => String(item.id) === String(nestConfirm.sourceId));
      return `آیا می‌خواهید «${sourceCategory?.name || ''}» به عنوان زیر‌دستهٔ «${targetName}» قرار بگیرد؟`;
    });
    const parentCategoryOptions = computed(() => localCategories.value.map((item) => ({ id: String(item.id), name: item.name })));
    const flatCategoryOptions = computed(() => {
      const flat = [];
      localCategories.value.forEach((category) => {
        flat.push({ id: String(category.id), path: category.name });
        (category.subcategories || []).forEach((sub) => flat.push({ id: String(sub.id), path: `${category.name} / ${sub.name}` }));
      });
      return flat;
    });

    const isFiltering = computed(() => Boolean(searchQuery.value) || statusFilter.value !== 'all');

    const menuMatchesFilters = (item, categoryName = '', subcategoryName = '') => {
      const query = searchQuery.value.toLowerCase();
      if (query) {
        const haystack = [
          item.name,
          item.description,
          item.suggestion_title,
          categoryName,
          subcategoryName,
        ].filter(Boolean).join(' ').toLowerCase();
        if (!haystack.includes(query)) return false;
      }
      if (statusFilter.value === 'active' && !item.active) return false;
      if (statusFilter.value === 'inactive' && item.active) return false;
      if (statusFilter.value === 'suggested' && !item.suggested) return false;
      if (statusFilter.value === 'no_image' && item.image) return false;
      return true;
    };

    const collectMenuStats = () => {
      let total = 0;
      let active = 0;
      let inactive = 0;
      let suggested = 0;
      let noImage = 0;
      localCategories.value.forEach((category) => {
        const walk = (menus) => {
          (menus || []).forEach((item) => {
            total += 1;
            if (item.active) active += 1;
            else inactive += 1;
            if (item.suggested) suggested += 1;
            if (!item.image) noImage += 1;
          });
        };
        walk(category.menus);
        (category.subcategories || []).forEach((sub) => walk(sub.menus));
      });
      return { total, active, inactive, suggested, noImage };
    };

    const filterChips = computed(() => {
      const stats = collectMenuStats();
      return [
        { id: 'all', label: labels.value.filterAll || 'همه', icon: 'bx bx-grid-alt', count: stats.total },
        { id: 'active', label: labels.value.filterActive || 'فعال', icon: 'bx bx-check-circle', count: stats.active },
        { id: 'inactive', label: labels.value.filterInactive || 'غیرفعال', icon: 'bx bx-hide', count: stats.inactive },
        { id: 'suggested', label: labels.value.filterSuggested || 'پیشنهادی', icon: 'bx bxs-star', count: stats.suggested },
        { id: 'no_image', label: labels.value.filterNoImage || 'بدون تصویر', icon: 'bx bx-image', count: stats.noImage },
      ];
    });

    const menuStats = computed(() => collectMenuStats());

    const countCategoryItems = (category) => {
      const direct = (category?.menus || []).length;
      const nested = (category?.subcategories || []).reduce((sum, sub) => sum + (sub.menus || []).length, 0);
      return direct + nested;
    };

    const visibleCategories = computed(() => {
      if (!isFiltering.value) return localCategories.value;

      return localCategories.value
        .map((category) => {
          const menus = (category.menus || []).filter((item) => menuMatchesFilters(item, category.name));
          const subcategories = (category.subcategories || [])
            .map((sub) => ({
              ...sub,
              menus: (sub.menus || []).filter((item) => menuMatchesFilters(item, category.name, sub.name)),
            }))
            .filter((sub) => sub.menus.length > 0 || (!searchQuery.value && statusFilter.value === 'all'));

          const keepCategory = menus.length > 0
            || subcategories.some((sub) => sub.menus.length > 0)
            || (searchQuery.value && String(category.name || '').toLowerCase().includes(searchQuery.value.toLowerCase()));

          if (!keepCategory) return null;
          return { ...category, menus, subcategories };
        })
        .filter(Boolean);
    });

    const clearFilters = () => {
      searchQuery.value = '';
      statusFilter.value = 'all';
    };

    watch([searchQuery, statusFilter, visibleCategories], () => {
      if (!isFiltering.value) return;
      const categoryIds = visibleCategories.value.map((item) => item.id);
      const subcategoryIds = visibleCategories.value.flatMap((item) => (item.subcategories || []).map((sub) => sub.id));
      openCategoryIds.value = Array.from(new Set([...openCategoryIds.value, ...categoryIds]));
      openSubcategoryIds.value = Array.from(new Set([...openSubcategoryIds.value, ...subcategoryIds]));
    });

    const goTo = (url) => {
      if (url && url !== '#') Inertia.visit(url);
    };
    const applyUploadFile = (file, key) => {
      if (!file) return;
      const allowedTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp'];
      const maxSize = 2 * 1024 * 1024;
      if (!allowedTypes.includes(file.type)) {
        errors.general = 'فرمت فایل باید PNG/JPG/WEBP باشد.';
        return;
      }
      if (file.size > maxSize) {
        errors.general = 'حجم تصویر باید کمتر از 2MB باشد.';
        return;
      }
      errors.general = '';
      if (key === 'category') forms.category.image = file;
      if (key === 'subcategory') forms.subcategory.image = file;
      if (key === 'menu') forms.menu.image = file;
      previews[key] = URL.createObjectURL(file);
    };

    const onFileChange = (event, key) => {
      const file = event.target?.files?.[0] || null;
      applyUploadFile(file, key);
    };

    const onUploadDragOver = (key) => {
      uploadDragOver[key] = true;
    };

    const onUploadDragLeave = (key) => {
      uploadDragOver[key] = false;
    };

    const onUploadDrop = (event, key) => {
      uploadDragOver[key] = false;
      const file = event.dataTransfer?.files?.[0] || null;
      applyUploadFile(file, key);
    };

    const getErrorMessage = (error) => {
      if (!error) return labels.value.unexpectedError || 'Unexpected error';
      const response = error.response;
      if (response) {
        const data = response.data;
        if (typeof data === 'string') {
          if (data.includes('Limit exceeded, please upgrade your membership')) {
            return 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
          }
          return data;
        }
        if (data?.message) {
          if (typeof data.message === 'string' && data.message.includes('Limit exceeded, please upgrade your membership')) {
            return 'برای اضافه کردن این مورد باید طرح عضویتتون رو ارتقا دهید';
          }
          return data.message;
        }
        if (data?.errors) {
          const errors = Object.values(data.errors).flat();
          return errors.join(' ');
        }
        if (response.status) return `${response.status} ${response.statusText || ''}`.trim();
      }
      return error.message || labels.value.unexpectedError || 'Unexpected error';
    };

    const openCategoryModal = (category = null) => { modal.type = 'category'; modal.mode = category ? 'edit' : 'create'; forms.category.id = category?.id || null; forms.category.name = category?.name || ''; forms.category.image = null; previews.category = category?.image || ''; errors.general = ''; modal.open = true; };
    const openSubCategoryModal = (parentId, sub = null) => { modal.type = 'subcategory'; modal.mode = sub ? 'edit' : 'create'; forms.subcategory.id = sub?.id || null; forms.subcategory.name = sub?.name || ''; forms.subcategory.parent = String(parentId); forms.subcategory.image = null; previews.subcategory = sub?.image || ''; errors.general = ''; modal.open = true; };
    const openMenuItemModal = (categoryId, menu = null) => {
      modal.type = 'menu';
      modal.mode = menu ? 'edit' : 'create';
      forms.menu.id = menu?.id || null;
      forms.menu.name = menu?.name || '';
      forms.menu.description = menu?.description || '';
      forms.menu.price = menu?.price ?? '';
      forms.menu.type = menu?.type || 'nonveg';
      forms.menu.category_id = String(menu?.category_id || categoryId || '');
      forms.menu.active = menu ? !!menu.active : true;
      forms.menu.suggested = menu ? !!menu.suggested : false;
      forms.menu.suggestion_title = menu?.suggestion_title || '';
      forms.menu.image = null;
      previews.menu = menu?.image || '';
      errors.general = '';
      modal.open = true;
    };
    const openDelete = (type, id) => { confirm.type = type; confirm.id = id; confirm.open = true; };
    const openExtrasModal = (item) => { extrasModal.item = item; extrasModal.open = true; };
    const prefetchExtrasModal = (item) => {
      if (!item?.id || !restaurant.value?.id) return;
      prefetchMenuExtras(item.id, () => axios.get(
        route('venues.menuItemExtras', { restaurant: restaurant.value.id, menu: item.id }),
        axiosConfig(),
      ).then((response) => response.data || null));
    };
    const closeExtrasModal = () => { extrasModal.open = false; extrasModal.item = null; };
    const onExtrasToast = ({ message, type }) => pushToast(message, type);
    const closeModal = () => { modal.open = false; errors.general = ''; };
    const onModalOverlayChange = (open) => { if (!open) closeModal(); };

    const normalizeMenu = (item) => ({
      id: item.id,
      name: item.name,
      description: item.description || '',
      price: item.price,
      type: item.type || 'nonveg',
      active: Boolean(item.active),
      suggested: Boolean(item.suggested),
      suggestion_title: item.suggestion_title || '',
      image: item.image || '',
      category_id: item.category_id,
    });

    const normalizeCategory = (category) => ({
      id: category.id,
      name: category.name,
      image: category.image || '',
      menus: (category.menus || []).map(normalizeMenu),
      subcategories: (category.subcategories || []).map((sub) => ({
        id: sub.id,
        name: sub.name,
        menus: (sub.menus || []).map(normalizeMenu),
      })),
    });

    const findMenuBucket = (categoryId) => {
      const targetId = String(categoryId);
      for (const category of localCategories.value) {
        if (String(category.id) === targetId) return { category, list: category.menus };
        const sub = (category.subcategories || []).find((item) => String(item.id) === targetId);
        if (sub) return { category, subcategory: sub, list: sub.menus };
      }
      return null;
    };

    const upsertCategory = (categoryData) => {
      const category = normalizeCategory(categoryData);
      const index = localCategories.value.findIndex((item) => String(item.id) === String(category.id));
      if (index >= 0) {
        localCategories.value[index] = {
          ...localCategories.value[index],
          ...category,
          menus: category.menus.length ? category.menus : localCategories.value[index].menus,
          subcategories: category.subcategories.length ? category.subcategories : localCategories.value[index].subcategories,
        };
      } else {
        localCategories.value = [...localCategories.value, category];
      }
      if (!openCategoryIds.value.includes(category.id)) {
        openCategoryIds.value = [...openCategoryIds.value, category.id];
      }
    };

    const removeMenuFromBuckets = (menuId) => {
      const targetId = String(menuId);
      localCategories.value.forEach((category) => {
        category.menus = (category.menus || []).filter((item) => String(item.id) !== targetId);
        (category.subcategories || []).forEach((sub) => {
          sub.menus = (sub.menus || []).filter((item) => String(item.id) !== targetId);
        });
      });
    };

    const upsertMenu = (menuData) => {
      const menu = normalizeMenu(menuData);
      removeMenuFromBuckets(menu.id);
      const bucket = findMenuBucket(menu.category_id);
      if (!bucket) return;
      bucket.list.push(menu);
      if (!openCategoryIds.value.includes(bucket.category.id)) {
        openCategoryIds.value = [...openCategoryIds.value, bucket.category.id];
      }
      if (bucket.subcategory && !openSubcategoryIds.value.includes(bucket.subcategory.id)) {
        openSubcategoryIds.value = [...openSubcategoryIds.value, bucket.subcategory.id];
      }
    };

    const refresh = () => {
      Inertia.reload({ preserveScroll: true, preserveState: false });
    };

    const toggleCategory = (id) => openCategoryIds.value = openCategoryIds.value.includes(id) ? openCategoryIds.value.filter((item) => item !== id) : [...openCategoryIds.value, id];
    const isCategoryOpen = (id) => openCategoryIds.value.includes(id);
    const toggleSubcategory = (id) => openSubcategoryIds.value = openSubcategoryIds.value.includes(id) ? openSubcategoryIds.value.filter((item) => item !== id) : [...openSubcategoryIds.value, id];
    const isSubcategoryOpen = (id) => openSubcategoryIds.value.includes(id);

    const findSubcategory = (subcategoryId) => {
      for (const category of localCategories.value) {
        const sub = (category.subcategories || []).find((item) => String(item.id) === String(subcategoryId));
        if (sub) return { parent: category, subcategory: sub };
      }
      return null;
    };

    const canNestCategory = (sourceId, targetId, mode = 'root', sourceParentId = null) => {
      if (!sourceId || !targetId || String(sourceId) === String(targetId)) return false;
      const targetCategory = localCategories.value.find((item) => String(item.id) === String(targetId));
      if (!targetCategory) return false;
      if (mode === 'root') {
        const sourceCategory = localCategories.value.find((item) => String(item.id) === String(sourceId));
        if (!sourceCategory) return false;
        if ((sourceCategory.subcategories || []).length > 0) {
          pushToast('دسته‌ای که زیر‌دسته دارد را نمی‌توان به زیر‌دستهٔ دیگر تبدیل کرد.', 'error', 3500);
          return false;
        }
        return true;
      }
      if (mode === 'sub') {
        if (String(sourceParentId) === String(targetId)) return false;
        return !!findSubcategory(sourceId);
      }
      return false;
    };

    const openNestConfirm = (sourceId, targetId, mode = 'root', sourceParentId = null) => {
      if (!canNestCategory(sourceId, targetId, mode, sourceParentId)) return;
      nestConfirm.sourceId = sourceId;
      nestConfirm.targetId = targetId;
      nestConfirm.sourceParentId = sourceParentId;
      nestConfirm.mode = mode;
      nestConfirm.open = true;
    };

    const onCategoryNestDrop = (targetCategoryId) => {
      nestDragOverId.value = null;
      if (draggedCategoryId.value) {
        openNestConfirm(draggedCategoryId.value, targetCategoryId, 'root');
        draggedCategoryId.value = null;
        return;
      }
      if (draggedSubcategory.subcategoryId) {
        openNestConfirm(
          draggedSubcategory.subcategoryId,
          targetCategoryId,
          'sub',
          draggedSubcategory.parentId,
        );
        draggedSubcategory.parentId = null;
        draggedSubcategory.subcategoryId = null;
      }
    };

    const onNestDragOver = (categoryId) => {
      if (draggedCategoryId.value || draggedSubcategory.subcategoryId) {
        nestDragOverId.value = categoryId;
      }
    };

    const onNestDragLeave = (event) => {
      const header = event.currentTarget;
      if (header && !header.contains(event.relatedTarget)) {
        nestDragOverId.value = null;
      }
    };

    const isNestTargetOver = (categoryId) => (
      (pointerDrag.active && pointerDrag.overType === 'category-nest' && String(pointerDrag.overId) === String(categoryId))
      || String(nestDragOverId.value) === String(categoryId)
    );

    const confirmNestCategory = async () => {
      const { sourceId, targetId, mode, sourceParentId } = nestConfirm;
      if (!sourceId || !targetId) return;
      loading.value = true;
      try {
        if (mode === 'root') {
          const sourceIndex = localCategories.value.findIndex((item) => String(item.id) === String(sourceId));
          const targetCategory = localCategories.value.find((item) => String(item.id) === String(targetId));
          if (sourceIndex < 0 || !targetCategory) throw new Error('دسته‌بندی یافت نشد.');
          const [sourceCategory] = localCategories.value.splice(sourceIndex, 1);
          targetCategory.subcategories = targetCategory.subcategories || [];
          targetCategory.subcategories.push({
            id: sourceCategory.id,
            name: sourceCategory.name,
            menus: sourceCategory.menus || [],
          });
          const formData = new FormData();
          formData.append('id', String(sourceCategory.id));
          formData.append('name', sourceCategory.name);
          formData.append('parent', String(targetId));
          const response = await axios.post(route('venues.updateSubCategory', restaurant.value.id), formData, axiosConfig());
          if (response?.data?.success !== true) throw new Error(getErrorMessage({ response }));
          await axios.post(
            route('venues.reorderCategory', restaurant.value.id),
            { position: localCategories.value.map((item) => item.id) },
            axiosConfig(),
          );
          if (!openCategoryIds.value.includes(targetId)) {
            openCategoryIds.value = [...openCategoryIds.value, targetId];
          }
          if (!openSubcategoryIds.value.includes(sourceCategory.id)) {
            openSubcategoryIds.value = [...openSubcategoryIds.value, sourceCategory.id];
          }
        } else {
          const sourceParent = localCategories.value.find((item) => String(item.id) === String(sourceParentId));
          const targetCategory = localCategories.value.find((item) => String(item.id) === String(targetId));
          if (!sourceParent || !targetCategory) throw new Error('دسته‌بندی یافت نشد.');
          const subIndex = (sourceParent.subcategories || []).findIndex((item) => String(item.id) === String(sourceId));
          if (subIndex < 0) throw new Error('زیر‌دسته یافت نشد.');
          const [movedSub] = sourceParent.subcategories.splice(subIndex, 1);
          targetCategory.subcategories = targetCategory.subcategories || [];
          targetCategory.subcategories.push(movedSub);
          const formData = new FormData();
          formData.append('id', String(movedSub.id));
          formData.append('name', movedSub.name);
          formData.append('parent', String(targetId));
          const response = await axios.post(route('venues.updateSubCategory', restaurant.value.id), formData, axiosConfig());
          if (response?.data?.success !== true) throw new Error(getErrorMessage({ response }));
          await axios.post(
            route('venues.reorderCategory', restaurant.value.id),
            { position: targetCategory.subcategories.map((item) => item.id) },
            axiosConfig(),
          );
          if (!openCategoryIds.value.includes(targetId)) {
            openCategoryIds.value = [...openCategoryIds.value, targetId];
          }
          if (!openSubcategoryIds.value.includes(movedSub.id)) {
            openSubcategoryIds.value = [...openSubcategoryIds.value, movedSub.id];
          }
        }
        pushToast('دسته‌بندی با موفقیت منتقل شد.', 'success');
      } catch (error) {
        pushToast(getErrorMessage(error), 'error', 3500);
        refresh();
      } finally {
        loading.value = false;
        nestConfirm.sourceId = null;
        nestConfirm.targetId = null;
        nestConfirm.sourceParentId = null;
      }
    };

    const onCategoryDragStart = (categoryId) => { draggedCategoryId.value = categoryId; };
    const onCategoryDrop = async (targetCategoryId) => {
      if (!draggedCategoryId.value || String(draggedCategoryId.value) === String(targetCategoryId)) return;
      const items = [...localCategories.value];
      const fromIndex = items.findIndex((item) => String(item.id) === String(draggedCategoryId.value));
      const toIndex = items.findIndex((item) => String(item.id) === String(targetCategoryId));
      if (fromIndex < 0 || toIndex < 0) return;
      const [moved] = items.splice(fromIndex, 1);
      items.splice(toIndex, 0, moved);
      localCategories.value = items;
      draggedCategoryId.value = null;
      try {
        await axios.post(route('venues.reorderCategory', restaurant.value.id), { position: items.map((item) => item.id) }, axiosConfig());
        pushToast('ترتیب دسته‌بندی‌ها ذخیره شد.', 'success');
      } catch (error) {
        pushToast('خطا در ذخیره ترتیب دسته‌بندی‌ها.', 'error');
      }
    };

    const onSubcategoryDragStart = (parentId, subcategoryId) => {
      draggedSubcategory.parentId = parentId;
      draggedSubcategory.subcategoryId = subcategoryId;
    };
    const onSubcategoryDrop = async (targetParentId, targetSubcategoryId) => {
      if (!draggedSubcategory.subcategoryId || String(draggedSubcategory.parentId) !== String(targetParentId) || String(draggedSubcategory.subcategoryId) === String(targetSubcategoryId)) return;
      const parent = localCategories.value.find((item) => String(item.id) === String(targetParentId));
      const list = parent ? parent.subcategories : null;
      if (!list) return;
      const fromIndex = list.findIndex((item) => String(item.id) === String(draggedSubcategory.subcategoryId));
      const toIndex = list.findIndex((item) => String(item.id) === String(targetSubcategoryId));
      if (fromIndex < 0 || toIndex < 0) return;
      const [moved] = list.splice(fromIndex, 1);
      list.splice(toIndex, 0, moved);
      draggedSubcategory.parentId = null;
      draggedSubcategory.subcategoryId = null;
      try {
        await axios.post(route('venues.reorderCategory', restaurant.value.id), { position: list.map((item) => item.id) }, axiosConfig());
        pushToast('ترتیب زیر‌دسته‌ها ذخیره شد.', 'success');
      } catch (error) {
        pushToast('خطا در ذخیره ترتیب زیر‌دسته‌ها.', 'error');
      }
    };

    const onMenuDragStart = (categoryId, menuId) => { draggedMenu.categoryId = categoryId; draggedMenu.menuId = menuId; };
    const onMenuDrop = async (targetCategoryId, targetMenuId) => {
      if (!draggedMenu.menuId || String(draggedMenu.categoryId) !== String(targetCategoryId) || String(draggedMenu.menuId) === String(targetMenuId)) return;
      const parent = localCategories.value.find((item) => String(item.id) === String(targetCategoryId));
      const sub = localCategories.value.flatMap((item) => item.subcategories || []).find((item) => String(item.id) === String(targetCategoryId));
      const list = parent ? parent.menus : sub ? sub.menus : null;
      if (!list) return;
      const fromIndex = list.findIndex((item) => String(item.id) === String(draggedMenu.menuId));
      const toIndex = list.findIndex((item) => String(item.id) === String(targetMenuId));
      if (fromIndex < 0 || toIndex < 0) return;
      const [moved] = list.splice(fromIndex, 1);
      list.splice(toIndex, 0, moved);
      draggedMenu.menuId = null;
      try {
        await axios.post(route('venues.reorderMenuItem', restaurant.value.id), { position: list.map((item) => item.id) }, axiosConfig());
        pushToast('ترتیب آیتم‌ها ذخیره شد.', 'success');
      } catch (error) {
        pushToast('خطا در ذخیره ترتیب آیتم‌ها.', 'error');
      }
    };

    const resetPointerDrag = () => {
      pointerDrag.active = false;
      pointerDrag.type = '';
      pointerDrag.id = null;
      pointerDrag.parentId = null;
      pointerDrag.overId = null;
      pointerDrag.overParentId = null;
      pointerDrag.overType = null;
      document.removeEventListener('pointermove', onPointerDragMove);
      document.removeEventListener('pointerup', onPointerDragEnd);
      document.removeEventListener('pointercancel', resetPointerDrag);
    };

    const getPointerDropTarget = (event) => {
      const element = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-drag-target]');
      if (!element) return null;
      const targetType = element.dataset.dragTarget || '';
      if (targetType === 'category-nest' && (pointerDrag.type === 'category' || pointerDrag.type === 'subcategory')) {
        return { type: 'category-nest', id: element.dataset.categoryId || null, parentId: null };
      }
      if (targetType !== pointerDrag.type) return null;
      if (pointerDrag.type === 'category') {
        return { type: 'category', id: element.dataset.categoryId || null, parentId: null };
      }
      if (pointerDrag.type === 'subcategory') {
        return { type: 'subcategory', id: element.dataset.subcategoryId || null, parentId: element.dataset.parentId || null };
      }
      if (pointerDrag.type === 'menu') {
        return { type: 'menu', id: element.dataset.menuId || null, parentId: element.dataset.parentId || null };
      }
      return null;
    };

    const onPointerDragMove = (event) => {
      if (!pointerDrag.active) return;
      const target = getPointerDropTarget(event);
      pointerDrag.overId = target?.id || null;
      pointerDrag.overParentId = target?.parentId || null;
      pointerDrag.overType = target?.type || null;
    };

    const onPointerDragEnd = async (event) => {
      if (!pointerDrag.active) return;
      const target = getPointerDropTarget(event);
      const current = { type: pointerDrag.type, id: pointerDrag.id, parentId: pointerDrag.parentId };
      resetPointerDrag();
      if (!target?.id || String(target.id) === String(current.id)) return;
      if (target.type === 'category-nest') {
        if (current.type === 'category') {
          openNestConfirm(current.id, target.id, 'root');
        } else if (current.type === 'subcategory') {
          openNestConfirm(current.id, target.id, 'sub', current.parentId);
        }
        return;
      }
      if (current.type === 'category') {
        await onCategoryDrop(target.id);
      } else if (current.type === 'subcategory' && String(target.parentId) === String(current.parentId)) {
        await onSubcategoryDrop(target.parentId, target.id);
      } else if (current.type === 'menu' && String(target.parentId) === String(current.parentId)) {
        await onMenuDrop(target.parentId, target.id);
      }
    };

    const startPointerDrag = (event, payload) => {
      pointerDrag.active = true;
      pointerDrag.type = payload.type;
      pointerDrag.id = payload.id;
      pointerDrag.parentId = payload.parentId || null;
      pointerDrag.overId = null;
      pointerDrag.overParentId = null;
      pointerDrag.overType = null;
      if (payload.type === 'category') onCategoryDragStart(payload.id);
      if (payload.type === 'subcategory') onSubcategoryDragStart(payload.parentId, payload.id);
      if (payload.type === 'menu') onMenuDragStart(payload.parentId, payload.id);
      document.addEventListener('pointermove', onPointerDragMove, { passive: true });
      document.addEventListener('pointerup', onPointerDragEnd, { once: true });
      document.addEventListener('pointercancel', resetPointerDrag, { once: true });
    };

    const isPointerDragOver = (type, id, parentId = null) => (
      pointerDrag.active
      && pointerDrag.type === type
      && String(pointerDrag.overId) === String(id)
      && (parentId === null || String(pointerDrag.overParentId) === String(parentId))
    );

    const submitCategory = async () => {
      const formData = new FormData(); formData.append('name', forms.category.name); if (forms.category.image) formData.append('image', forms.category.image); if (modal.mode === 'edit') formData.append('id', forms.category.id);
      const url = modal.mode === 'edit' ? route('venues.updateCategory', restaurant.value.id) : route('venues.addCategory', restaurant.value.id);
      if (!url || url === '#') throw new Error('Route resolution failed: category');
      const response = await axios.post(url, formData, axiosConfig());
      if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
      if (response?.data?.data) upsertCategory(response.data.data);
    };
    const submitSubCategory = async () => {
      const parentId = Number(forms.subcategory.parent);
      if (!parentId) {
        throw new Error(labels.value.selectCategory || 'دسته‌بندی را انتخاب کنید.');
      }
      const formData = new FormData();
      formData.append('name', forms.subcategory.name);
      formData.append('parent', String(parentId));
      if (forms.subcategory.image) formData.append('image', forms.subcategory.image);
      if (modal.mode === 'edit') formData.append('id', String(forms.subcategory.id));
      const url = modal.mode === 'edit' ? route('venues.updateSubCategory', restaurant.value.id) : route('venues.addSubCategory', restaurant.value.id);
      if (!url || url === '#') throw new Error('Route resolution failed: subcategory');

      const response = await axios.post(url, formData, axiosConfig());
      if (response?.data?.success !== true) {
        throw new Error(getErrorMessage({ response }));
      }

      const responseData = response.data.data || null;
      if (responseData) {
        const parentCategory = localCategories.value.find((item) => item.id === parentId);
        if (modal.mode === 'create') {
          if (parentCategory) {
            parentCategory.subcategories = parentCategory.subcategories || [];
            parentCategory.subcategories.push({
              id: responseData.id,
              name: responseData.name,
              image: responseData.image || null,
              menus: responseData.menus || [],
            });
            if (!openCategoryIds.value.includes(parentId)) {
              openCategoryIds.value = [...openCategoryIds.value, parentId];
            }
          }
        } else if (modal.mode === 'edit') {
          const currentSubId = Number(forms.subcategory.id);
          const existingCategory = localCategories.value.find((item) => (item.subcategories || []).some((sub) => sub.id === currentSubId));
          const existingSub = existingCategory ? existingCategory.subcategories.find((sub) => sub.id === currentSubId) : null;

          if (existingSub) {
            existingSub.name = responseData.name;
            existingSub.image = responseData.image || null;
            if (existingCategory && existingCategory.id !== parentId) {
              existingCategory.subcategories = existingCategory.subcategories.filter((sub) => sub.id !== currentSubId);
              if (parentCategory) {
                parentCategory.subcategories = parentCategory.subcategories || [];
                parentCategory.subcategories.push({
                  id: currentSubId,
                  name: responseData.name,
                  image: responseData.image || null,
                  menus: existingSub.menus || [],
                });
              }
            }
            if (!openCategoryIds.value.includes(parentId)) {
              openCategoryIds.value = [...openCategoryIds.value, parentId];
            }
          }
        }
      }
    };
    const submitMenu = async () => {
      const formData = new FormData();
      formData.append('category_id', forms.menu.category_id);
      formData.append('name', forms.menu.name);
      formData.append('description', forms.menu.description || '');
      formData.append('price', forms.menu.price);
      formData.append('type', forms.menu.type);
      if (forms.menu.image) formData.append('image', forms.menu.image);
      if (forms.menu.active) formData.append('active', '1');
      if (forms.menu.suggested) {
        formData.append('suggested', '1');
        if (forms.menu.suggestion_title) formData.append('suggestion_title', forms.menu.suggestion_title);
      }
      if (modal.mode === 'edit') formData.append('id', forms.menu.id);
      const url = modal.mode === 'edit' ? route('venues.updateMenuItem', restaurant.value.id) : route('venues.addMenuItem', restaurant.value.id);
      if (!url || url === '#') throw new Error('Route resolution failed: menu');
      const response = await axios.post(url, formData, axiosConfig());
      if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
      if (response?.data?.data) upsertMenu(response.data.data);
    };

    const toggleSuggested = async (item) => {
      if (!item?.id || togglingSuggestedId.value === item.id) return;
      const previousSuggested = Boolean(item.suggested);
      const previousTitle = item.suggestion_title || '';
      const nextSuggested = !previousSuggested;
      item.suggested = nextSuggested;
      if (!nextSuggested) item.suggestion_title = '';
      togglingSuggestedId.value = item.id;
      try {
        const formData = new FormData();
        formData.append('id', String(item.id));
        formData.append('category_id', String(item.category_id));
        formData.append('name', item.name || '');
        formData.append('description', item.description || '');
        formData.append('price', String(item.price ?? 0));
        formData.append('type', item.type || 'nonveg');
        if (item.active) formData.append('active', '1');
        if (nextSuggested) {
          formData.append('suggested', '1');
          if (previousTitle) formData.append('suggestion_title', previousTitle);
        }
        const response = await axios.post(route('venues.updateMenuItem', restaurant.value.id), formData, axiosConfig());
        if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
        if (response?.data?.data) {
          const updated = normalizeMenu(response.data.data);
          item.suggested = updated.suggested;
          item.suggestion_title = updated.suggestion_title;
        }
        pushToast(nextSuggested ? 'آیتم به‌عنوان پیشنهادی علامت خورد.' : 'پیشنهادی برداشته شد.', 'success');
      } catch (error) {
        item.suggested = previousSuggested;
        item.suggestion_title = previousTitle;
        pushToast(getErrorMessage(error), 'error', 3500);
      } finally {
        togglingSuggestedId.value = null;
      }
    };

    const submitModal = async () => {
      loading.value = true; errors.general = '';
      try {
        if (modal.type === 'category') await submitCategory();
        if (modal.type === 'subcategory') await submitSubCategory();
        if (modal.type === 'menu') await submitMenu();
        pushToast('تغییرات با موفقیت ذخیره شد.', 'success');
        closeModal();
      }
      catch (error) {
        const message = getErrorMessage(error);
        errors.general = message;
        pushToast(message, 'error', 3500);
      }
      finally { loading.value = false; }
    };

    const confirmDelete = async () => {
      loading.value = true;
      try {
        if (confirm.type === 'category') await axios.post(route('venues.deleteCategory', restaurant.value.id), { id: confirm.id }, axiosConfig());
        else if (confirm.type === 'menu') await axios.post(route('venues.deleteMenuItem', restaurant.value.id), { id: confirm.id }, axiosConfig());
        pushToast('با موفقیت حذف شد.', 'success');
        refresh();
      } catch (error) {
        errors.general = error?.response?.data?.message || labels.value.unexpectedError || 'Unexpected error';
        pushToast(errors.general, 'error', 3500);
      }
      finally { loading.value = false; }
    };

    const formatPrice = (value) => value === null || value === undefined || Number.isNaN(Number(value)) ? '-' : `${new Intl.NumberFormat('fa-IR').format(Number(value))} تومان`;

    return {
      restaurant,
      categories,
      localCategories,
      visibleCategories,
      labels,
      extrasLabels,
      route,
      goTo,
      formatPrice,
      modal,
      modalTitle,
      forms,
      previews,
      uploadDragOver,
      errors,
      loading,
      toasts,
      removeToast,
      parentCategoryOptions,
      flatCategoryOptions,
      searchQuery,
      statusFilter,
      filterChips,
      menuStats,
      countCategoryItems,
      isFiltering,
      clearFilters,
      togglingSuggestedId,
      toggleSuggested,
      openCategoryModal,
      openSubCategoryModal,
      openMenuItemModal,
      openDelete,
      openExtrasModal,
      prefetchExtrasModal,
      closeExtrasModal,
      onExtrasToast,
      closeModal,
      onModalOverlayChange,
      submitModal,
      confirm,
      confirmDelete,
      nestConfirm,
      nestConfirmMessage,
      confirmNestCategory,
      onCategoryNestDrop,
      onNestDragOver,
      onNestDragLeave,
      isNestTargetOver,
      extrasModal,
      onFileChange,
      onUploadDragOver,
      onUploadDragLeave,
      onUploadDrop,
      toggleCategory,
      isCategoryOpen,
      toggleSubcategory,
      isSubcategoryOpen,
      onCategoryDragStart,
      onCategoryDrop,
      onSubcategoryDragStart,
      onSubcategoryDrop,
      onMenuDragStart,
      onMenuDrop,
      startPointerDrag,
      isPointerDragOver,
    };
  },
};
</script>

<style scoped>
.menu-page {
  --mm-ink: var(--text-main, #0f172a);
  --mm-mute: var(--text-muted, #64748b);
  --mm-line: color-mix(in srgb, var(--panel-border, #d7e0ec) 88%, #94a3b8);
  --mm-surface: var(--panel-bg, #fff);
  --mm-soft: color-mix(in srgb, var(--btn-soft-bg, #f4f7fb) 92%, #e8eef6);
  --mm-accent: #0b7ea4;
  --mm-accent-2: #1283b0;
  --mm-good: #0f766e;
  --mm-star: #b45309;
  --mm-danger: #b91c1c;
  --mm-radius: 18px;
  --mm-shadow: 0 1px 0 rgba(15, 23, 42, .04), 0 12px 28px rgba(15, 23, 42, .05);
  display: grid;
  gap: 1rem;
  color: var(--mm-ink);
}

.menu-hero {
  position: relative;
  overflow: hidden;
  display: grid;
  gap: 1rem;
  padding: 1.15rem 1.2rem 1.05rem;
  border-radius: 10px;
  border: 1px solid var(--mm-line);
  background:
    radial-gradient(1200px 180px at 100% -40%, rgba(11, 126, 164, .14), transparent 55%),
    radial-gradient(700px 160px at 0% 120%, rgba(15, 118, 110, .08), transparent 50%),
    linear-gradient(180deg, color-mix(in srgb, var(--mm-surface) 92%, #eef5fa), var(--mm-surface));
  box-shadow: var(--mm-shadow);
}

.menu-hero::after {
  content: '';
  position: absolute;
  inset-inline-end: -40px;
  inset-block-start: -50px;
  width: 160px;
  height: 160px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(11, 126, 164, .12), transparent 68%);
  pointer-events: none;
}

.hero-top {
  position: relative;
  z-index: 1;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

.hero-brand {
  display: flex;
  align-items: flex-start;
  gap: .85rem;
  min-width: 0;
}

.hero-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  color: var(--mm-accent);
  background: linear-gradient(160deg, rgba(11, 126, 164, .14), rgba(11, 126, 164, .05));
  border: 1px solid rgba(11, 126, 164, .16);
  font-size: 1.35rem;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .55);
}

.hero-text {
  min-width: 0;
  display: grid;
  gap: .18rem;
}

.hero-chip {
  font-size: .72rem;
  font-weight: 700;
  letter-spacing: .02em;
  color: var(--mm-accent);
}

.menu-hero h1 {
  margin: 0;
  font-size: 1.35rem;
  font-weight: 800;
  line-height: 1.25;
  letter-spacing: -.02em;
  color: var(--mm-ink);
}

.hero-sub {
  margin: .1rem 0 0;
  font-size: .84rem;
  color: var(--mm-mute);
  line-height: 1.55;
  max-width: 36rem;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: .45rem;
  flex-shrink: 0;
}

.hero-actions :deep(.ui-button) {
  width: auto;
  min-height: 40px;
  padding: .55rem .9rem;
  font-size: .84rem;
  border-radius: 10px;
  font-weight: 700;
}

.hero-stats {
  position: relative;
  z-index: 1;
  display: flex;
  flex-wrap: wrap;
  gap: .45rem;
}

.stat-pill {
  display: inline-flex;
  align-items: baseline;
  gap: .35rem;
  padding: .42rem .7rem;
  border-radius: 10px;
  background: color-mix(in srgb, var(--mm-soft) 80%, transparent);
  border: 1px solid color-mix(in srgb, var(--mm-line) 80%, transparent);
  color: var(--mm-mute);
  font-size: .75rem;
  font-weight: 600;
}

.stat-pill strong {
  font-size: .92rem;
  font-weight: 800;
  color: var(--mm-ink);
  font-variant-numeric: tabular-nums;
}

.stat-pill.is-live strong { color: var(--mm-good); }
.stat-pill.is-star strong { color: var(--mm-star); }
.stat-pill.is-mute { opacity: .85; }

.menu-toolbar {
  display: grid;
  gap: .75rem;
  padding: .9rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--mm-line);
  background: var(--mm-surface);
  box-shadow: var(--mm-shadow);
}

.search-field {
  position: relative;
  display: flex;
  align-items: center;
  gap: .55rem;
  min-width: 0;
  border: 1px solid var(--mm-line);
  border-radius: 10px;
  background: var(--mm-soft);
  padding: .7rem .85rem;
  transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
}

.search-field:focus-within {
  border-color: rgba(11, 126, 164, .45);
  background: var(--mm-surface);
  box-shadow: 0 0 0 4px rgba(11, 126, 164, .1);
}

.search-field > i {
  color: var(--mm-accent);
  font-size: 1.15rem;
  flex-shrink: 0;
}

.search-field input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--mm-ink);
  font-size: .95rem;
}

.search-field input::placeholder { color: color-mix(in srgb, var(--mm-mute) 85%, transparent); }

.search-clear {
  width: 28px;
  height: 28px;
  border: 0;
  border-radius: 10px;
  background: rgba(15, 23, 42, .06);
  color: var(--mm-mute);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.filter-chips {
  display: flex;
  flex-wrap: wrap;
  gap: .4rem;
  padding: .2rem;
  border-radius: 10px;
  background: var(--mm-soft);
}

.filter-chip {
  display: inline-flex;
  align-items: center;
  gap: .35rem;
  border: 1px solid transparent;
  border-radius: 10px;
  background: transparent;
  color: var(--mm-mute);
  padding: .48rem .75rem;
  font-size: .8rem;
  font-weight: 700;
  cursor: pointer;
  transition: background .15s ease, color .15s ease, border-color .15s ease, transform .15s ease;
}

.filter-chip i { font-size: 1rem; }

.filter-chip em {
  font-style: normal;
  font-size: .7rem;
  font-variant-numeric: tabular-nums;
  opacity: .85;
  background: rgba(15, 23, 42, .06);
  border-radius: 10px;
  padding: .08rem .42rem;
}

.filter-chip:hover {
  color: var(--mm-ink);
  background: color-mix(in srgb, var(--mm-surface) 70%, transparent);
}

.filter-chip.is-active {
  background: var(--mm-surface);
  border-color: rgba(11, 126, 164, .22);
  color: var(--mm-accent);
  box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
}

.filter-chip.is-active em {
  background: rgba(11, 126, 164, .12);
  color: var(--mm-accent);
}

.toolbar-hint {
  display: inline-flex;
  align-items: center;
  gap: .4rem;
  margin: 0;
  font-size: .76rem;
  color: var(--mm-good);
}

.categories-grid {
  display: grid;
  gap: 1rem;
}

.category-card {
  display: grid;
  gap: 0;
  padding: 0 !important;
  overflow: hidden;
  border-radius: 10px;
  border: 1px solid var(--mm-line) !important;
  background: var(--mm-surface) !important;
  box-shadow: var(--mm-shadow) !important;
  transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
}

.category-card.is-drag-over,
.subcategory-card.is-drag-over,
.menu-item.is-drag-over {
  border-color: rgba(11, 126, 164, .55) !important;
  box-shadow: 0 0 0 3px rgba(11, 126, 164, .12), var(--mm-shadow) !important;
}

.category-header,
.subcategory-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: .75rem;
  min-width: 0;
  cursor: pointer;
}

.category-header {
  padding: .95rem 1rem;
  background: linear-gradient(180deg, color-mix(in srgb, var(--mm-soft) 70%, transparent), transparent);
  border-bottom: 1px solid transparent;
}

.category-header:has(+ .category-body) {
  border-bottom-color: var(--mm-line);
}

.category-header.is-nest-over {
  background: linear-gradient(135deg, rgba(11, 126, 164, .12), rgba(11, 126, 164, .04));
  box-shadow: inset 0 0 0 2px rgba(11, 126, 164, .35);
}

.header-main {
  display: flex;
  align-items: center;
  gap: .55rem;
  min-width: 0;
  flex: 1;
}

.title-wrap {
  display: flex;
  align-items: center;
  gap: .65rem;
  min-width: 0;
  flex: 1;
}

.title-copy {
  min-width: 0;
  display: grid;
  gap: .12rem;
}

.title-wrap h2,
.subcategory-title {
  margin: 0;
  font-size: 1.02rem;
  font-weight: 800;
  letter-spacing: -.01em;
  color: var(--mm-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cat-count {
  font-size: .74rem;
  font-weight: 600;
  color: var(--mm-mute);
}

.toggle-btn {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  border: 1px solid var(--mm-line);
  background: var(--mm-surface);
  color: var(--mm-ink);
  cursor: pointer;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  transition: background .15s ease, border-color .15s ease;
}

.toggle-btn:hover {
  border-color: rgba(11, 126, 164, .35);
  background: rgba(11, 126, 164, .06);
}

.category-image,
.subcategory-image {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  object-fit: cover;
  flex-shrink: 0;
  border: 1px solid var(--mm-line);
  background: var(--mm-soft);
}

.category-image.is-placeholder,
.item-image.is-placeholder {
  display: grid;
  place-items: center;
  color: #94a3b8;
  box-shadow: none;
}

.header-actions,
.item-actions {
  display: flex;
  gap: .28rem;
  align-items: center;
  flex-shrink: 0;
}

.icon-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  text-decoration: none;
  background: var(--mm-soft);
  color: var(--mm-ink);
  border: 1px solid transparent;
  cursor: pointer;
  transition: background .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
}

.icon-action:hover {
  border-color: var(--mm-line);
  background: var(--mm-surface);
  transform: translateY(-1px);
}

.icon-action.danger { color: var(--mm-danger); }
.icon-action.extras-btn { color: var(--mm-accent); }
.icon-action.extras-btn:hover {
  background: rgba(11, 126, 164, .1);
  border-color: rgba(11, 126, 164, .22);
}

.star-btn { color: var(--mm-star); }
.star-btn.is-on,
.star-btn:hover {
  background: rgba(245, 158, 11, .14);
  border-color: rgba(245, 158, 11, .28);
  color: var(--mm-star);
}

.category-body {
  display: grid;
  gap: .85rem;
  padding: .85rem 1rem 1.05rem;
}

.sub-actions {
  display: flex;
  flex-wrap: wrap;
  gap: .45rem;
}

.action-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: .35rem;
  text-decoration: none;
  font-size: .8rem;
  font-weight: 700;
  color: var(--mm-ink);
  background: var(--mm-soft);
  border: 1px solid var(--mm-line);
  border-radius: 10px;
  padding: .55rem .85rem;
  cursor: pointer;
  transition: background .15s ease, border-color .15s ease, color .15s ease;
}

.action-link:hover {
  border-color: rgba(11, 126, 164, .3);
  background: rgba(11, 126, 164, .06);
  color: var(--mm-accent);
}

.action-link.is-primary {
  background: linear-gradient(135deg, var(--mm-accent), var(--mm-accent-2));
  border-color: transparent;
  color: #fff;
  box-shadow: 0 8px 18px rgba(11, 126, 164, .22);
}

.action-link.is-primary:hover {
  filter: brightness(1.04);
  color: #fff;
}

.menu-list {
  display: grid;
  gap: .65rem;
}

.menu-item {
  display: grid;
  grid-template-columns: 36px minmax(0, 1fr) auto;
  align-items: center;
  gap: .75rem;
  padding: .75rem .8rem;
  border: 1px solid var(--mm-line);
  border-radius: 10px;
  background: linear-gradient(180deg, color-mix(in srgb, var(--mm-surface) 88%, #f8fafc), var(--mm-surface));
  transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease, background .18s ease, opacity .18s ease;
}

.menu-item:hover {
  transform: translateY(-1px);
  border-color: color-mix(in srgb, var(--mm-accent) 35%, var(--mm-line));
  box-shadow: 0 10px 24px rgba(15, 23, 42, .06);
}

.menu-item.no-drag {
  grid-template-columns: minmax(0, 1fr) auto;
}

.menu-item.no-drag .item-main { grid-column: 1; }
.menu-item.no-drag .item-actions { grid-column: 2; }

.menu-item.is-suggested {
  border-color: rgba(180, 83, 9, .28);
  background:
    linear-gradient(135deg, rgba(255, 251, 235, .9), rgba(255, 247, 237, .55)),
    var(--mm-surface);
}

.menu-item.is-inactive { opacity: .68; }

.drag-handle {
  width: 36px;
  min-width: 36px;
  height: 36px;
  border-radius: 10px;
  color: color-mix(in srgb, var(--mm-accent) 75%, #64748b);
  display: inline-grid;
  place-content: center;
  gap: 3px;
  cursor: grab;
  touch-action: none;
  flex-shrink: 0;
  background: transparent;
  border: 1px dashed transparent;
  transition: background .15s ease, border-color .15s ease;
}

.drag-handle:hover {
  background: var(--mm-soft);
  border-color: var(--mm-line);
}

.drag-handle:active { cursor: grabbing; transform: scale(.98); }

.drag-handle i {
  display: block;
  width: 14px;
  height: 2px;
  border-radius: 10px;
  background: currentColor;
}

.drag-handle.is-disabled,
.drag-handle:disabled {
  opacity: .3;
  cursor: not-allowed;
}

.item-drag-handle {
  grid-column: 1;
  align-self: stretch;
  height: auto;
  min-height: 56px;
}

.item-main {
  grid-column: 2;
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: .8rem;
  min-width: 0;
}

.item-media { flex-shrink: 0; }

.item-image {
  width: 64px;
  height: 64px;
  border-radius: 10px;
  object-fit: cover;
  border: 1px solid var(--mm-line);
  box-shadow: 0 6px 14px rgba(15, 23, 42, .07);
  background: var(--mm-soft);
}

.item-copy {
  min-width: 0;
  flex: 1;
  display: grid;
  gap: .22rem;
}

.item-title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: .4rem;
}

.item-title-row h3,
.item-main h3 {
  margin: 0;
  min-width: 0;
  font-size: .95rem;
  font-weight: 800;
  letter-spacing: -.01em;
  color: var(--mm-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.item-copy p,
.item-main p {
  margin: 0;
  font-size: .78rem;
  color: var(--mm-mute);
  line-height: 1.55;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.item-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: .4rem;
}

.item-price {
  font-size: .84rem !important;
  font-weight: 800 !important;
  color: var(--mm-accent) !important;
  font-variant-numeric: tabular-nums;
}

.status {
  font-size: .68rem;
  font-weight: 750;
  border-radius: 10px;
  padding: .16rem .5rem;
}

.status.is-active {
  background: rgba(15, 118, 110, .12);
  color: var(--mm-good);
}

.status.is-inactive {
  background: rgba(185, 28, 28, .1);
  color: var(--mm-danger);
}

.badge-suggested {
  display: inline-flex;
  align-items: center;
  gap: .22rem;
  max-width: 100%;
  border-radius: 10px;
  padding: .14rem .55rem;
  background: rgba(245, 158, 11, .14);
  color: var(--mm-star);
  font-size: .68rem;
  font-weight: 800;
  line-height: 1.3;
}

.item-actions { grid-column: 3; }

.subcategory-wrap {
  display: grid;
  gap: .55rem;
  padding-top: .15rem;
}

.subcategory-wrap > h4 {
  margin: 0;
  font-size: .78rem;
  font-weight: 750;
  color: var(--mm-mute);
  letter-spacing: .02em;
}

.subcategory-card {
  display: grid;
  gap: .35rem;
  padding: .75rem .8rem !important;
  border-radius: 10px;
  border: 1px solid var(--mm-line) !important;
  background: color-mix(in srgb, var(--mm-soft) 55%, var(--mm-surface)) !important;
  box-shadow: none !important;
}

.subcategory-body {
  display: grid;
  gap: .65rem;
  padding-top: .45rem;
}

.empty-inline {
  margin: 0;
  padding: .85rem;
  text-align: center;
  font-size: .82rem;
  color: var(--mm-mute);
  border: 1px dashed var(--mm-line);
  border-radius: 10px;
  background: color-mix(in srgb, var(--mm-soft) 60%, transparent);
}

.empty-state {
  border: 1px dashed var(--mm-line);
  border-radius: 10px;
  padding: 2.4rem 1.2rem;
  text-align: center;
  background: var(--mm-surface);
  box-shadow: var(--mm-shadow);
}

.empty-state i {
  font-size: 2.2rem;
  color: var(--mm-accent);
}

.empty-state h3 {
  margin: .65rem 0 1rem;
  font-size: 1rem;
  color: var(--mm-ink);
}

.empty-state.is-filter i { color: var(--mm-mute); }

.modal-card {
  width: min(100%, 520px);
  max-height: min(92vh, 920px);
  max-height: min(92dvh, 920px);
  margin-block: auto;
  display: grid;
  grid-template-rows: auto minmax(0, 1fr);
  gap: .85rem;
  min-height: 0;
  overflow: hidden;
  padding: 1.15rem !important;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, .5) !important;
  background: var(--mm-surface) !important;
  box-shadow: 0 24px 60px rgba(15, 23, 42, .22) !important;
}

.modal-title {
  margin: 0;
  text-align: center;
  font-size: 1.05rem;
  font-weight: 800;
  color: var(--mm-ink);
  flex-shrink: 0;
}

.modal-form {
  display: grid;
  grid-template-rows: minmax(0, 1fr) auto;
  gap: .7rem;
  min-height: 0;
  overflow: hidden;
}

.modal-body {
  display: grid;
  gap: .7rem;
  min-height: 0;
  overflow-x: hidden;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
  padding-inline: .1rem;
  padding-bottom: .15rem;
}

.field-row {
  display: grid;
  gap: .3rem;
}

.field-label {
  font-size: .78rem;
  font-weight: 700;
  color: var(--mm-mute);
}

.modern-switch {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .65rem;
  border: 1px solid var(--mm-line);
  border-radius: 10px;
  background: var(--mm-soft);
  padding: .8rem .85rem;
  cursor: pointer;
  transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
}

.modern-switch input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.modern-switch.is-on {
  border-color: rgba(15, 118, 110, .35);
  background: linear-gradient(135deg, rgba(240, 253, 250, .95), rgba(204, 251, 241, .55));
  box-shadow: 0 8px 22px rgba(15, 118, 110, .08);
}

.modern-switch.is-suggested-switch.is-on {
  border-color: rgba(180, 83, 9, .35);
  background: linear-gradient(135deg, rgba(255, 251, 235, .96), rgba(254, 243, 199, .65));
  box-shadow: 0 8px 22px rgba(245, 158, 11, .1);
}

.switch-track {
  width: 50px;
  height: 28px;
  border-radius: 10px;
  background: #cbd5e1;
  padding: 2px;
  display: flex;
  align-items: center;
  transition: background .2s ease;
  flex-shrink: 0;
}

.switch-thumb {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: #fff;
  color: #64748b;
  box-shadow: 0 3px 10px rgba(15, 23, 42, .16);
  transform: translateX(-22px);
  transition: transform .2s ease, color .2s ease;
}

.modern-switch.is-on .switch-track {
  background: linear-gradient(135deg, #14b8a6, #0f766e);
}

.modern-switch.is-suggested-switch.is-on .switch-track {
  background: linear-gradient(135deg, #f59e0b, #d97706);
}

.modern-switch.is-on .switch-thumb {
  color: #0f766e;
  transform: translateX(0);
}

.modern-switch.is-suggested-switch.is-on .switch-thumb { color: #d97706; }

.switch-copy {
  display: grid;
  gap: .12rem;
  text-align: right;
  min-width: 0;
}

.switch-copy strong {
  font-size: .88rem;
  color: var(--mm-ink);
}

.switch-copy small {
  font-size: .74rem;
  color: var(--mm-mute);
  line-height: 1.5;
}

.upload-box {
  display: flex;
  align-items: center;
  gap: .7rem;
  border: 1px dashed color-mix(in srgb, var(--mm-line) 70%, #94a3b8);
  border-radius: 10px;
  background: var(--mm-soft);
  padding: .75rem;
  transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
}

.upload-box.is-dragover {
  border-color: var(--mm-accent);
  background: rgba(11, 126, 164, .08);
  box-shadow: 0 0 0 3px rgba(11, 126, 164, .12);
}

.upload-preview {
  width: 58px;
  height: 58px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: #e2e8f0;
  color: #64748b;
  overflow: hidden;
  flex-shrink: 0;
}

.upload-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.upload-preview i { font-size: 1.45rem; }

.upload-meta {
  display: grid;
  gap: .12rem;
  min-width: 0;
  flex: 1;
}

.upload-meta strong {
  font-size: .82rem;
  color: var(--mm-ink);
}

.upload-meta small {
  font-size: .74rem;
  color: var(--mm-mute);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.upload-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: .42rem .72rem;
  border-radius: 10px;
  background: linear-gradient(135deg, var(--mm-accent), var(--mm-accent-2));
  color: #fff;
  font-size: .76rem;
  font-weight: 700;
  cursor: pointer;
}

.upload-input { display: none; }

.modal-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: .45rem;
  flex-shrink: 0;
  padding-top: .35rem;
  border-top: 1px solid color-mix(in srgb, var(--mm-line) 70%, transparent);
  background: var(--mm-surface);
}

.error-text {
  margin: 0;
  color: var(--mm-danger);
  font-size: .82rem;
}

.fade-enter-active,
.fade-leave-active { transition: opacity .18s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }

.accordion-enter-active,
.accordion-leave-active {
  transition: max-height .28s ease, opacity .2s ease;
  overflow: hidden;
}
.accordion-enter-from,
.accordion-leave-to {
  max-height: 0;
  opacity: 0;
}
.accordion-enter-to,
.accordion-leave-from {
  max-height: 2400px;
  opacity: 1;
}

.app-shell[data-theme='dark'] .menu-page {
  --mm-ink: #e8eef8;
  --mm-mute: #9fb0c8;
  --mm-line: #2b3650;
  --mm-surface: #121a27;
  --mm-soft: #182132;
  --mm-shadow: 0 12px 28px rgba(0, 0, 0, .28);
}

.app-shell[data-theme='dark'] .menu-hero {
  background:
    radial-gradient(900px 160px at 100% -30%, rgba(242, 163, 181, .12), transparent 55%),
    linear-gradient(180deg, #152033, var(--mm-surface));
}

.app-shell[data-theme='dark'] .menu-item.is-suggested {
  background: linear-gradient(135deg, rgba(120, 53, 15, .28), rgba(69, 26, 3, .18)), var(--mm-surface);
}

.app-shell[data-theme='dark'] .modern-switch.is-on {
  background: linear-gradient(135deg, rgba(19, 78, 74, .55), rgba(17, 94, 89, .28));
}

.app-shell[data-theme='dark'] .upload-preview {
  background: #243045;
}

@media (max-width: 900px) {
  .menu-item,
  .menu-item.compact {
    grid-template-columns: 36px minmax(0, 1fr);
  }

  .item-drag-handle {
    grid-row: 1 / span 2;
    min-height: 72px;
  }

  .item-main {
    grid-column: 2;
    grid-row: 1;
  }

  .item-actions {
    grid-column: 2;
    grid-row: 2;
    justify-content: flex-start;
    margin-top: .2rem;
  }

  .menu-item.no-drag {
    grid-template-columns: minmax(0, 1fr);
  }

  .menu-item.no-drag .item-main,
  .menu-item.no-drag .item-actions {
    grid-column: 1;
  }
}

@media (max-width: 768px) {
  .hero-top {
    flex-direction: column;
    align-items: stretch;
  }

  .hero-actions {
    width: 100%;
  }

  .hero-actions :deep(.ui-button) {
    flex: 1;
  }

  .menu-hero h1 {
    font-size: 1.18rem;
  }

  .filter-chips {
    flex-wrap: nowrap;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  .filter-chip { flex-shrink: 0; }

  .item-image {
    width: 56px;
    height: 56px;
  }

  .upload-box {
    flex-wrap: wrap;
  }

  .upload-btn { width: 100%; }

  .modal-card {
    max-height: min(94vh, 100%);
    max-height: min(94dvh, 100%);
    width: 100%;
    border-radius: 10px;
  }

  .modal-actions {
    justify-content: stretch;
  }

  .modal-actions :deep(.ui-button) {
    flex: 1;
  }
}
</style>
