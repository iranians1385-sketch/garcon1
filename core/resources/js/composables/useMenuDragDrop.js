import { reactive, ref } from 'vue';
import axios from 'axios';

/**
 * Drag-and-drop reorder for menu categories, subcategories, and items.
 * Supports HTML5 drag and touch/pointer drag (mobile-friendly).
 */
export function useMenuDragDrop({
  localCategories,
  isFiltering,
  route,
  restaurantId,
  axiosConfig,
  pushToast,
  refresh,
}) {
  const draggedCategoryId = ref(null);
  const draggedSubcategory = reactive({ parentId: null, subcategoryId: null });
  const draggedMenu = reactive({ categoryId: null, menuId: null });
  const pointerDrag = reactive({
    active: false,
    type: '',
    id: null,
    parentId: null,
    overId: null,
    overParentId: null,
    overType: null,
  });

  const isDragOver = (type, id, parentId = null) => (
    pointerDrag.active
    && pointerDrag.type === type
    && String(pointerDrag.overId) === String(id)
    && (parentId === null || String(pointerDrag.overParentId) === String(parentId))
  );

  const findMenuList = (categoryId) => {
    const targetId = String(categoryId);
    for (const category of localCategories.value) {
      if (String(category.id) === targetId) return category.menus;
      const sub = (category.subcategories || []).find((s) => String(s.id) === targetId);
      if (sub) return sub.menus;
    }
    return null;
  };

  const onCategoryDragStart = (categoryId) => {
    draggedCategoryId.value = categoryId;
  };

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
      await axios.post(
        route('venues.reorderCategory', restaurantId.value),
        { position: items.map((item) => item.id) },
        axiosConfig(),
      );
      pushToast('ترتیب ذخیره شد.');
    } catch {
      pushToast('خطا در ذخیره ترتیب.', 'error');
      refresh?.();
    }
  };

  const onSubcategoryDragStart = (parentId, subcategoryId) => {
    draggedSubcategory.parentId = parentId;
    draggedSubcategory.subcategoryId = subcategoryId;
  };

  const onSubcategoryDrop = async (targetParentId, targetSubcategoryId) => {
    if (
      !draggedSubcategory.subcategoryId
      || String(draggedSubcategory.parentId) !== String(targetParentId)
      || String(draggedSubcategory.subcategoryId) === String(targetSubcategoryId)
    ) return;
    const parent = localCategories.value.find((item) => String(item.id) === String(targetParentId));
    const list = parent?.subcategories;
    if (!list) return;
    const fromIndex = list.findIndex((item) => String(item.id) === String(draggedSubcategory.subcategoryId));
    const toIndex = list.findIndex((item) => String(item.id) === String(targetSubcategoryId));
    if (fromIndex < 0 || toIndex < 0) return;
    const [moved] = list.splice(fromIndex, 1);
    list.splice(toIndex, 0, moved);
    draggedSubcategory.parentId = null;
    draggedSubcategory.subcategoryId = null;
    try {
      await axios.post(
        route('venues.reorderCategory', restaurantId.value),
        { position: list.map((item) => item.id) },
        axiosConfig(),
      );
      pushToast('ترتیب ذخیره شد.');
    } catch {
      pushToast('خطا در ذخیره ترتیب.', 'error');
    }
  };

  const onMenuDragStart = (categoryId, menuId) => {
    draggedMenu.categoryId = categoryId;
    draggedMenu.menuId = menuId;
  };

  const onMenuDrop = async (targetCategoryId, targetMenuId) => {
    if (
      !draggedMenu.menuId
      || String(draggedMenu.categoryId) !== String(targetCategoryId)
      || String(draggedMenu.menuId) === String(targetMenuId)
    ) return;
    const list = findMenuList(targetCategoryId);
    if (!list) return;
    const fromIndex = list.findIndex((item) => String(item.id) === String(draggedMenu.menuId));
    const toIndex = list.findIndex((item) => String(item.id) === String(targetMenuId));
    if (fromIndex < 0 || toIndex < 0) return;
    const [moved] = list.splice(fromIndex, 1);
    list.splice(toIndex, 0, moved);
    draggedMenu.menuId = null;
    try {
      await axios.post(
        route('venues.reorderMenuItem', restaurantId.value),
        { position: list.map((item) => item.id) },
        axiosConfig(),
      );
      pushToast('ترتیب ذخیره شد.');
    } catch {
      pushToast('خطا در ذخیره ترتیب.', 'error');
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
    if (current.type === 'category') await onCategoryDrop(target.id);
    else if (current.type === 'subcategory' && String(target.parentId) === String(current.parentId)) {
      await onSubcategoryDrop(target.parentId, target.id);
    } else if (current.type === 'menu' && String(target.parentId) === String(current.parentId)) {
      await onMenuDrop(target.parentId, target.id);
    }
  };

  const startPointerDrag = (event, payload) => {
    if (isFiltering.value) return;
    pointerDrag.active = true;
    pointerDrag.type = payload.type;
    pointerDrag.id = payload.id;
    pointerDrag.parentId = payload.parentId || null;
    if (payload.type === 'category') onCategoryDragStart(payload.id);
    if (payload.type === 'subcategory') onSubcategoryDragStart(payload.parentId, payload.id);
    if (payload.type === 'menu') onMenuDragStart(payload.parentId, payload.id);
    document.addEventListener('pointermove', onPointerDragMove, { passive: true });
    document.addEventListener('pointerup', onPointerDragEnd, { once: true });
    document.addEventListener('pointercancel', resetPointerDrag, { once: true });
  };

  return {
    isDragOver,
    onCategoryDragStart,
    onCategoryDrop,
    onSubcategoryDragStart,
    onSubcategoryDrop,
    onMenuDragStart,
    onMenuDrop,
    startPointerDrag,
  };
}
