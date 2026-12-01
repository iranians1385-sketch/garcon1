<template>
  <article
    class="cat-panel"
    :class="{
      'is-open': open,
      'is-drag-over': dragOver,
      'is-counter': counterMode,
    }"
    data-drag-target="category"
    :data-category-id="category.id"
    @dragover.prevent
    @drop="$emit('category-drop', category.id)"
  >
    <header class="cat-panel__head">
      <button
        v-if="!dragDisabled"
        type="button"
        class="drag-handle"
        draggable="true"
        aria-label="جابجایی"
        @click.stop
        @dragstart.stop="$emit('category-drag-start', category.id)"
        @pointerdown.stop.prevent="$emit('category-pointer-drag', $event, category.id)"
      >
        <i></i><i></i><i></i>
      </button>

      <button type="button" class="cat-panel__toggle" @click="$emit('toggle')">
        <i :class="open ? 'bx bx-chevron-down' : 'bx bx-chevron-left'"></i>
        <div class="cat-panel__thumb">
          <img v-if="category.image" :src="category.image" :alt="category.name" />
          <i v-else :class="counterMode ? 'bx bx-store' : 'bx bx-category'"></i>
        </div>
        <div class="cat-panel__info">
          <span v-if="counterMode" class="cat-panel__badge">پیشخوان</span>
          <strong>{{ category.name }}</strong>
          <small>{{ itemCount }} آیتم</small>
        </div>
      </button>

      <div class="cat-panel__actions">
        <button type="button" class="act act--primary" title="افزودن آیتم" @click="$emit('add-item', category.id)">
          <i class="bx bx-plus"></i>
        </button>
        <button
          v-if="showSubcategories"
          type="button"
          class="act"
          :title="`افزودن ${subcategoryLabel}`"
          @click="$emit('add-subcategory', category)"
        >
          <i class="bx bx-folder-plus"></i>
        </button>
        <button type="button" class="act act--edit" title="ویرایش" @click="$emit('edit-category', category)">
          <i class="bx bx-edit-alt"></i>
        </button>
        <button type="button" class="act act--danger" title="حذف" @click="$emit('delete-category', category)">
          <i class="bx bx-trash"></i>
        </button>
      </div>
    </header>

    <Transition name="slide">
      <div v-if="open" class="cat-panel__body">
        <div v-if="category.menus?.length" class="item-list">
          <MenuItemRow
            v-for="item in category.menus"
            :key="item.id"
            :item="item"
            :parent-id="category.id"
            :format-price="formatPrice"
            :drag-disabled="dragDisabled"
            :drag-over="isMenuDragOver(item.id, category.id)"
            @edit="$emit('edit-item', item)"
            @toggle="$emit('toggle-item', item)"
            @extras="$emit('extras-item', item)"
            @delete="$emit('delete-item', item)"
            @drag-start="$emit('menu-drag-start', category.id, item.id)"
            @pointer-drag="$emit('menu-pointer-drag', $event, category.id, item.id)"
            @drop="$emit('menu-drop', category.id, item.id)"
          />
        </div>

        <div v-if="showSubcategories && category.subcategories?.length" class="sub-list">
          <div
            v-for="sub in category.subcategories"
            :key="sub.id"
            class="sub-block"
            :class="{ 'is-open': isSubOpen(sub.id) }"
            data-drag-target="subcategory"
            :data-parent-id="category.id"
            :data-subcategory-id="sub.id"
            @dragover.prevent
            @drop="$emit('subcategory-drop', category.id, sub.id)"
          >
            <div class="sub-block__head">
              <button
                v-if="!dragDisabled"
                type="button"
                class="drag-handle drag-handle--sm"
                draggable="true"
                @click.stop
                @dragstart.stop="$emit('subcategory-drag-start', category.id, sub.id)"
                @pointerdown.stop.prevent="$emit('subcategory-pointer-drag', $event, category.id, sub.id)"
              >
                <i></i><i></i><i></i>
              </button>
              <button type="button" class="sub-block__toggle" @click="$emit('toggle-sub', sub.id)">
                <i :class="isSubOpen(sub.id) ? 'bx bx-chevron-down' : 'bx bx-chevron-left'"></i>
                <span class="sub-block__name">{{ sub.name }}</span>
                <span class="sub-block__count">{{ (sub.menus || []).length }} آیتم</span>
              </button>
              <div class="sub-block__actions">
                <button type="button" class="act act--sm act--primary" title="افزودن آیتم" @click="$emit('add-item', sub.id)"><i class="bx bx-plus"></i></button>
                <button type="button" class="act act--sm" title="ویرایش" @click="$emit('edit-subcategory', category, sub)"><i class="bx bx-edit-alt"></i></button>
                <button type="button" class="act act--sm act--danger" title="حذف" @click="$emit('delete-subcategory', sub)"><i class="bx bx-trash"></i></button>
              </div>
            </div>
            <Transition name="slide">
              <div v-if="isSubOpen(sub.id)" class="sub-block__body">
                <MenuItemRow
                  v-for="item in sub.menus"
                  :key="item.id"
                  :item="item"
                  :parent-id="sub.id"
                  :format-price="formatPrice"
                  :drag-disabled="dragDisabled"
                  :drag-over="isMenuDragOver(item.id, sub.id)"
                  nested
                  @edit="$emit('edit-item', item)"
                  @toggle="$emit('toggle-item', item)"
                  @extras="$emit('extras-item', item)"
                  @delete="$emit('delete-item', item)"
                  @drag-start="$emit('menu-drag-start', sub.id, item.id)"
                  @pointer-drag="$emit('menu-pointer-drag', $event, sub.id, item.id)"
                  @drop="$emit('menu-drop', sub.id, item.id)"
                />
                <button type="button" class="add-inline" @click="$emit('add-item', sub.id)">
                  <i class="bx bx-plus"></i> افزودن آیتم
                </button>
              </div>
            </Transition>
          </div>
        </div>

        <button
          v-if="!category.menus?.length && !(showSubcategories && category.subcategories?.length)"
          type="button"
          class="add-inline add-inline--empty"
          @click="$emit('add-item', category.id)"
        >
          <i class="bx bx-plus-circle"></i>
          اولین آیتم را اضافه کنید
        </button>

        <button
          v-else-if="category.menus?.length || (showSubcategories && category.subcategories?.length)"
          type="button"
          class="add-inline"
          @click="$emit('add-item', category.id)"
        >
          <i class="bx bx-plus"></i> افزودن آیتم
        </button>
      </div>
    </Transition>
  </article>
</template>

<script setup>
import MenuItemRow from './MenuItemRow.vue';

const props = defineProps({
  category: { type: Object, required: true },
  open: { type: Boolean, default: true },
  openSubIds: { type: Array, default: () => [] },
  formatPrice: { type: Function, required: true },
  showSubcategories: { type: Boolean, default: true },
  counterMode: { type: Boolean, default: false },
  subcategoryLabel: { type: String, default: 'زیردسته' },
  dragDisabled: { type: Boolean, default: false },
  dragOver: { type: Boolean, default: false },
  isMenuDragOver: { type: Function, default: () => false },
  itemCount: { type: Number, default: 0 },
});

defineEmits([
  'toggle', 'toggle-sub',
  'add-item', 'add-subcategory',
  'edit-category', 'delete-category',
  'edit-subcategory', 'delete-subcategory',
  'edit-item', 'toggle-item', 'extras-item', 'delete-item',
  'category-drag-start', 'category-pointer-drag', 'category-drop',
  'subcategory-drag-start', 'subcategory-pointer-drag', 'subcategory-drop',
  'menu-drag-start', 'menu-pointer-drag', 'menu-drop',
]);

const isSubOpen = (id) => props.openSubIds.includes(id);
</script>

<style scoped>
.cat-panel {
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #dbe5f2);
  overflow: hidden;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.cat-panel.is-drag-over {
  border-color: var(--brand-500, #e32652);
  box-shadow: 0 0 0 2px color-mix(in srgb, var(--brand-500, #e32652) 18%, transparent);
}

.cat-panel.is-counter .cat-panel__head {
  background: color-mix(in srgb, var(--panel-bg, #fff) 88%, rgba(14, 165, 233, 0.08));
}

.cat-panel__head {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.55rem 0.65rem;
  background: var(--btn-soft-bg, #fafbfc);
  border-bottom: 1px solid transparent;
}

.cat-panel.is-open .cat-panel__head { border-bottom-color: var(--panel-border, #eef2f6); }

.drag-handle {
  width: 24px;
  height: 30px;
  flex-shrink: 0;
  border: none;
  border-radius: 8px;
  background: var(--nav-hover, #eef2f6);
  cursor: grab;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  touch-action: none;
}

.drag-handle--sm { width: 20px; height: 26px; }
.drag-handle i { display: block; width: 11px; height: 2px; border-radius: 2px; background: #94a3b8; }

.cat-panel__toggle {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  border: none;
  background: none;
  padding: 0;
  text-align: right;
  cursor: pointer;
}

.cat-panel__toggle > i { color: #94a3b8; font-size: 1rem; flex-shrink: 0; }

.cat-panel__thumb {
  width: 38px;
  height: 38px;
  flex-shrink: 0;
  border-radius: 9px;
  overflow: hidden;
  background: var(--nav-hover, #eef2f6);
  display: grid;
  place-items: center;
  color: var(--text-muted, #64748b);
  font-size: 1.05rem;
}

.cat-panel__thumb img { width: 100%; height: 100%; object-fit: cover; }

.cat-panel__info { min-width: 0; text-align: right; }

.cat-panel__badge {
  display: block;
  font-size: 0.65rem;
  font-weight: 700;
  color: var(--brand-500, #e32652);
  margin-bottom: 0.05rem;
}

.cat-panel__info strong {
  display: block;
  font-size: 0.88rem;
  color: var(--text-main, #0f172a);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.cat-panel__info small { font-size: 0.72rem; color: var(--text-muted, #94a3b8); }

.cat-panel__actions {
  display: flex;
  gap: 0.15rem;
  flex-shrink: 0;
}

.act {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #e2e8f0);
  color: var(--text-muted, #64748b);
  cursor: pointer;
  display: grid;
  place-items: center;
  font-size: 1rem;
  transition: all 0.12s ease;
}

.act--sm { width: 28px; height: 28px; font-size: 0.9rem; }
.act:hover { background: var(--nav-hover, #f8fafc); color: var(--text-main, #0f172a); }
.act--primary {
  background: var(--brand-500, #e32652);
  border-color: var(--brand-500, #e32652);
  color: #fff;
}
.act--primary:hover {
  background: var(--brand-600, #e83d64);
  border-color: var(--brand-600, #e83d64);
  color: #fff;
}
.act--danger:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }

.cat-panel__body {
  padding: 0.6rem 0.65rem 0.65rem;
  display: grid;
  gap: 0.5rem;
}

.item-list,
.sub-block__body {
  display: grid;
  gap: 0.4rem;
  width: 100%;
}

.sub-list { display: grid; gap: 0.45rem; width: 100%; }

.sub-block {
  border-radius: 10px;
  border: 1px dashed var(--panel-border, #cbd5e1);
  background: var(--btn-soft-bg, #f8fafc);
  overflow: hidden;
  width: 100%;
}

.sub-block__head {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.45rem 0.5rem;
  width: 100%;
}

.sub-block__toggle {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  border: none;
  background: none;
  cursor: pointer;
  text-align: right;
  padding: 0;
}

.sub-block__name {
  font-size: 0.84rem;
  font-weight: 700;
  color: var(--text-main, #0f172a);
  flex: 1;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sub-block__count {
  font-size: 0.72rem;
  color: var(--text-muted, #94a3b8);
  flex-shrink: 0;
  white-space: nowrap;
}

.sub-block__actions { display: flex; gap: 0.12rem; flex-shrink: 0; }

.sub-block__body {
  padding: 0 0.5rem 0.5rem;
}

.add-inline {
  display: inline-flex;
  align-items: center;
  justify-content: flex-start;
  gap: 0.35rem;
  width: 100%;
  padding: 0.5rem 0.65rem;
  border: 1px dashed color-mix(in srgb, var(--brand-500, #e32652) 35%, #e2e8f0);
  border-radius: 9px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.04));
  color: var(--brand-500, #e32652);
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
  text-align: right;
}

.add-inline:hover {
  border-color: var(--brand-500, #e32652);
  color: var(--brand-600, #e83d64);
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
}

.add-inline--empty {
  padding: 0.85rem 0.55rem;
}

@media (max-width: 520px) {
  .cat-panel__actions .act:not(.act--primary):not(.act--danger):not(.act--edit) { display: none; }

  .cat-panel__actions .act {
    width: 30px;
    height: 30px;
  }

  .sub-block__head {
    flex-wrap: wrap;
  }

  .sub-block__toggle {
    flex: 1 1 calc(100% - 56px);
  }

  .sub-block__actions {
    margin-inline-start: auto;
  }
}

.slide-enter-active {
  transition: opacity 0.26s ease, transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
}

.slide-leave-active {
  transition: opacity 0.18s ease, transform 0.2s ease;
}

.slide-enter-from,
.slide-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

@media (prefers-reduced-motion: reduce) {
  .slide-enter-active,
  .slide-leave-active {
    transition: none !important;
  }
}
</style>
