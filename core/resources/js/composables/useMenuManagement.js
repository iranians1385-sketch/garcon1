import axios from 'axios';
import { computed, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';

export function useMenuManagement() {
  const page = usePage();
  const restaurant = computed(() => page.props.value?.restaurant || {});
  const menuProfile = computed(() => page.props.value?.menuProfile || {});
  const labels = computed(() => page.props.value?.labels || {});
  const extrasLabels = computed(() => page.props.value?.extrasLabels || {});
  const categories = computed(() => page.props.value?.categories || []);
  const csrf = computed(() => page.props.value?.csrf_token || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
  const sharedProps = computed(() => page.props.value || {});

  const localCategories = ref([]);
  const loading = ref(false);
  const searchQuery = ref('');
  const statusFilter = ref('all');
  const toasts = ref([]);

  watch(categories, (value) => {
    localCategories.value = JSON.parse(JSON.stringify(value || []));
  }, { immediate: true });

  const uxMode = computed(() => menuProfile.value?.mode || 'legacy');
  const isSimpleMode = computed(() => uxMode.value === 'simple');
  const isCountersMode = computed(() => uxMode.value === 'counters');
  const showCounterUi = computed(() => Boolean(menuProfile.value?.show_counter_ui));
  const showSubcategories = computed(() => menuProfile.value?.show_subcategories !== false && !isSimpleMode.value);
  const allowNesting = computed(() => menuProfile.value?.allow_category_nesting !== false && !isSimpleMode.value);
  const defaultCounterId = computed(() => menuProfile.value?.default_counter_id || null);
  const profileLabels = computed(() => menuProfile.value?.labels || {});

  const route = (name, params = {}, absolute = true) => {
    if (typeof globalThis.route === 'function') {
      try {
        const resolved = globalThis.route(name, params, absolute);
        if (resolved && resolved !== '#') return resolved;
      } catch (error) { /* noop */ }
    }
    const ziggy = sharedProps.value?.ziggy || {};
    const routeDef = ziggy?.routes?.[name];
    if (routeDef) {
      let uri = String(routeDef.uri || '');
      const vals = params && typeof params === 'object' ? Object.values(params) : [params];
      vals.forEach((value) => {
        if (value !== null && value !== undefined && value !== '') {
          uri = uri.replace(/\{[^}]+\??\}/, encodeURIComponent(String(value)));
        }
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
    const map = {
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
      'venues.duplicateMenuItem': `${basePrefix}/venues/${restaurantId}/duplicate-menu-item`,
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
      'venues.menuReorderExtraGroup': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/reorder-extra-group`,
      'venues.menuAddExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/add-extra`,
      'venues.menuUpdateExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/update-extra`,
      'venues.menuDeleteExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/delete-extra`,
      'venues.menuReorderExtra': `${basePrefix}/venues/${objectParams.restaurant || restaurantId}/menu/${menuId}/extras/reorder-extra`,
    };
    return map[name] || '#';
  };

  const axiosConfig = () => ({
    headers: {
      'X-CSRF-TOKEN': csrf.value,
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
  });

  const pushToast = (message, type = 'success') => {
    const id = Date.now() + Math.random();
    toasts.value = [...toasts.value, { id, message, type, duration: 2800 }];
    setTimeout(() => {
      toasts.value = toasts.value.filter((t) => t.id !== id);
    }, 2800);
  };

  const getErrorMessage = (error) => error?.response?.data?.message || error?.message || labels.value.unexpectedError || 'خطا';

  const flatCategoryOptions = computed(() => {
    const flat = [];
    localCategories.value.forEach((category) => {
      flat.push({ id: String(category.id), path: category.name });
      if (showSubcategories.value) {
        (category.subcategories || []).forEach((sub) => {
          flat.push({ id: String(sub.id), path: `${category.name} / ${sub.name}` });
        });
      }
    });
    return flat;
  });

  const addCategoryLabel = computed(() => (
    profileLabels.value.add_category
    || labels.value.addCategory
    || 'افزودن دسته'
  ));

  const emptyCategoriesLabel = computed(() => (
    profileLabels.value.empty
    || labels.value.emptyCategories
    || 'هنوز دسته‌ای وجود ندارد.'
  ));

  const subcategoryActionLabel = computed(() => (
    profileLabels.value.subcategory_action
    || (isCountersMode.value ? 'دسته منو' : 'زیردسته')
  ));

  const isFiltering = computed(() => Boolean(searchQuery.value) || statusFilter.value !== 'all');

  const menuMatchesFilters = (item) => {
    const query = searchQuery.value.toLowerCase();
    if (query) {
      const haystack = [item.name, item.description, item.suggestion_title].filter(Boolean).join(' ').toLowerCase();
      if (!haystack.includes(query)) return false;
    }
    if (statusFilter.value === 'active' && !item.active) return false;
    if (statusFilter.value === 'inactive' && item.active) return false;
    if (statusFilter.value === 'suggested' && !item.suggested) return false;
    if (statusFilter.value === 'no_image' && item.image) return false;
    return true;
  };

  const visibleCategories = computed(() => localCategories.value.map((category) => {
    const filterMenus = (menus) => (menus || []).filter(menuMatchesFilters);
    const subcategories = (category.subcategories || []).map((sub) => ({
      ...sub,
      menus: filterMenus(sub.menus),
    })).filter((sub) => sub.menus.length > 0 || (!isFiltering.value && showSubcategories.value));

    const menus = filterMenus(category.menus);
    const hasContent = menus.length > 0 || subcategories.length > 0;
    if (!hasContent && isFiltering.value) return null;

    return { ...category, menus, subcategories };
  }).filter(Boolean));

  const refresh = () => {
    window.location.reload();
  };

  const upsertMenu = (data) => {
    const normalized = {
      ...data,
      active: Boolean(data.active),
      suggested: Boolean(data.suggested),
    };
    for (const category of localCategories.value) {
      const inRoot = (category.menus || []).findIndex((m) => m.id === normalized.id);
      if (inRoot >= 0) {
        if (String(category.id) !== String(normalized.category_id)) {
          category.menus.splice(inRoot, 1);
        } else {
          category.menus[inRoot] = normalized;
          return;
        }
      }
      for (const sub of category.subcategories || []) {
        const inSub = (sub.menus || []).findIndex((m) => m.id === normalized.id);
        if (inSub >= 0) {
          if (String(sub.id) !== String(normalized.category_id)) {
            sub.menus.splice(inSub, 1);
          } else {
            sub.menus[inSub] = normalized;
            return;
          }
        }
      }
    }
    for (const category of localCategories.value) {
      if (String(category.id) === String(normalized.category_id)) {
        category.menus = category.menus || [];
        category.menus.push(normalized);
        return;
      }
      for (const sub of category.subcategories || []) {
        if (String(sub.id) === String(normalized.category_id)) {
          sub.menus = sub.menus || [];
          sub.menus.push(normalized);
          return;
        }
      }
    }
  };

  const deleteCategoryLocal = (id) => {
    localCategories.value = localCategories.value
      .filter((c) => c.id !== id)
      .map((category) => ({
        ...category,
        subcategories: (category.subcategories || []).filter((sub) => sub.id !== id),
      }));
  };

  const deleteMenuLocal = (id) => {
    localCategories.value.forEach((category) => {
      category.menus = (category.menus || []).filter((m) => m.id !== id);
      (category.subcategories || []).forEach((sub) => {
        sub.menus = (sub.menus || []).filter((m) => m.id !== id);
      });
    });
  };

  const formatPrice = (value) => (
    value === null || value === undefined || Number.isNaN(Number(value))
      ? '-'
      : `${new Intl.NumberFormat('fa-IR').format(Number(value))} تومان`
  );

  const drawer = reactive({
    category: { open: false, mode: 'create', data: { id: null, name: '', description: '', image: null, active: true } },
    subcategory: { open: false, mode: 'create', data: { id: null, name: '', parent: '', image: null } },
    item: { open: false, mode: 'create', data: { id: null, name: '', price: '', category_id: '', description: '', type: 'veg', active: true, suggested: false, suggestion_title: '', image: null }, showAdvanced: false },
    moveItem: { open: false, item: null, category_id: '' },
  });

  const openCategoryDrawer = (category = null) => {
    drawer.category.mode = category ? 'edit' : 'create';
    drawer.category.data = category
      ? { id: category.id, name: category.name, description: category.description || '', image: null, imagePreview: category.image || '', active: category.active !== '0' && category.active !== false }
      : { id: null, name: '', description: '', image: null, imagePreview: '', active: true };
    drawer.category.open = true;
  };

  const openSubcategoryDrawer = (parentCategory, sub = null) => {
    drawer.subcategory.mode = sub ? 'edit' : 'create';
    drawer.subcategory.data = sub
      ? { id: sub.id, name: sub.name, parent: String(parentCategory.id), image: null, imagePreview: sub.image || '' }
      : { id: null, name: '', parent: String(parentCategory.id), image: null, imagePreview: '' };
    drawer.subcategory.open = true;
  };

  const openItemDrawer = (categoryId, item = null) => {
    drawer.item.mode = item ? 'edit' : 'create';
    drawer.item.data = item
      ? { ...item, category_id: String(item.category_id), price: String(item.price), image: null, imagePreview: item.image || '' }
      : { id: null, name: '', price: '', category_id: String(categoryId), description: '', type: 'veg', active: true, suggested: false, suggestion_title: '', image: null, imagePreview: '' };
    drawer.item.open = true;
  };

  const submitCategory = async () => {
    const formData = new FormData();
    formData.append('name', drawer.category.data.name);
    if (drawer.category.data.description) formData.append('description', drawer.category.data.description);
    if (drawer.category.data.image) formData.append('image', drawer.category.data.image);
    if (!drawer.category.data.active) formData.append('active', '0');

    // Simple mode: categories are subcategories under the hidden counter.
    // Create goes through addCategory (backend nests under default counter).
    // Edit uses updateCategory by id (same table row).
    if (drawer.category.mode === 'edit') formData.append('id', String(drawer.category.data.id));
    const url = drawer.category.mode === 'edit'
      ? route('venues.updateCategory', restaurant.value.id)
      : route('venues.addCategory', restaurant.value.id);
    const response = await axios.post(url, formData, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    if (drawer.category.mode === 'create' && response?.data?.data) {
      localCategories.value.push({
        ...response.data.data,
        subcategories: response.data.data.subcategories || [],
        menus: response.data.data.menus || [],
      });
    } else if (response?.data?.data) {
      const idx = localCategories.value.findIndex((c) => c.id === response.data.data.id);
      if (idx >= 0) localCategories.value[idx] = { ...localCategories.value[idx], ...response.data.data };
    }
    drawer.category.open = false;
    pushToast(isCountersMode.value ? 'پیشخوان ذخیره شد.' : 'دسته ذخیره شد.');
  };

  const submitSubcategory = async () => {
    const d = drawer.subcategory.data;
    const formData = new FormData();
    formData.append('name', d.name);
    formData.append('parent', d.parent);
    if (d.image) formData.append('image', d.image);
    if (drawer.subcategory.mode === 'edit') formData.append('id', String(d.id));
    const url = drawer.subcategory.mode === 'edit'
      ? route('venues.updateSubCategory', restaurant.value.id)
      : route('venues.addSubCategory', restaurant.value.id);
    const response = await axios.post(url, formData, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));

    const parent = localCategories.value.find((c) => String(c.id) === String(d.parent));
    if (drawer.subcategory.mode === 'create' && response?.data?.data && parent) {
      parent.subcategories = parent.subcategories || [];
      parent.subcategories.push({ ...response.data.data, menus: response.data.data.menus || [] });
    } else if (response?.data?.data) {
      const payload = response.data.data;
      localCategories.value.forEach((category) => {
        category.subcategories = (category.subcategories || []).filter((sub) => sub.id !== payload.id);
      });
      const nextParent = localCategories.value.find((c) => String(c.id) === String(payload.parent || d.parent));
      if (nextParent) {
        nextParent.subcategories = nextParent.subcategories || [];
        nextParent.subcategories.push({ ...payload, menus: payload.menus || [] });
      }
    }
    drawer.subcategory.open = false;
    pushToast(isCountersMode.value ? 'دسته منو ذخیره شد.' : 'زیردسته ذخیره شد.');
  };

  const submitItem = async () => {
    const d = drawer.item.data;
    const formData = new FormData();
    formData.append('category_id', d.category_id);
    formData.append('name', d.name);
    formData.append('price', d.price);
    formData.append('description', d.description || '');
    formData.append('type', d.type || 'veg');
    if (d.image) formData.append('image', d.image);
    if (d.active) formData.append('active', '1');
    if (d.suggested) {
      formData.append('suggested', '1');
      if (d.suggestion_title) formData.append('suggestion_title', d.suggestion_title);
    }
    if (drawer.item.mode === 'edit') formData.append('id', String(d.id));
    const url = drawer.item.mode === 'edit'
      ? route('venues.updateMenuItem', restaurant.value.id)
      : route('venues.addMenuItem', restaurant.value.id);
    const response = await axios.post(url, formData, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    if (response?.data?.data) upsertMenu(response.data.data);
    drawer.item.open = false;
    pushToast('آیتم ذخیره شد.');
  };

  const toggleItemActive = async (item) => {
    const nextActive = !item.active;
    const formData = new FormData();
    formData.append('id', String(item.id));
    formData.append('category_id', String(item.category_id));
    formData.append('name', item.name || '');
    formData.append('description', item.description || '');
    formData.append('price', String(item.price ?? 0));
    formData.append('type', item.type || 'veg');
    if (nextActive) formData.append('active', '1');
    const response = await axios.post(route('venues.updateMenuItem', restaurant.value.id), formData, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    if (response?.data?.data) {
      upsertMenu(response.data.data);
    } else {
      item.active = nextActive;
    }
    pushToast(nextActive ? 'آیتم نمایش داده می‌شود.' : 'آیتم مخفی شد.');
  };

  const duplicateItem = async (item) => {
    const response = await axios.post(route('venues.duplicateMenuItem', restaurant.value.id), { id: item.id }, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    if (response?.data?.data) upsertMenu(response.data.data);
    pushToast('آیتم کپی شد.');
  };

  const deleteItem = async (id) => {
    const response = await axios.post(route('venues.deleteMenuItem', restaurant.value.id), { id }, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    deleteMenuLocal(id);
    pushToast('آیتم حذف شد.');
  };

  const deleteCategory = async (id) => {
    const response = await axios.post(route('venues.deleteCategory', restaurant.value.id), { id }, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    deleteCategoryLocal(id);
    pushToast(isCountersMode.value ? 'پیشخوان حذف شد.' : 'دسته حذف شد.');
  };

  const moveItem = async () => {
    const item = drawer.moveItem.item;
    if (!item) return;
    const formData = new FormData();
    formData.append('id', String(item.id));
    formData.append('category_id', drawer.moveItem.category_id);
    formData.append('name', item.name || '');
    formData.append('description', item.description || '');
    formData.append('price', String(item.price ?? 0));
    formData.append('type', item.type || 'veg');
    if (item.active) formData.append('active', '1');
    const response = await axios.post(route('venues.updateMenuItem', restaurant.value.id), formData, axiosConfig());
    if (response?.data?.success === false) throw new Error(getErrorMessage({ response }));
    if (response?.data?.data) upsertMenu(response.data.data);
    drawer.moveItem.open = false;
    pushToast('آیتم منتقل شد.');
  };

  const reorderCategories = async (ids) => {
    await axios.post(route('venues.reorderCategory', restaurant.value.id), { position: ids }, axiosConfig());
  };

  const reorderItems = async (ids) => {
    await axios.post(route('venues.reorderMenuItem', restaurant.value.id), { position: ids }, axiosConfig());
  };

  const openCategoryIds = ref([]);
  const openSubcategoryIds = ref([]);

  watch(localCategories, (cats) => {
    const ids = (cats || []).map((c) => c.id);
    openCategoryIds.value = openCategoryIds.value.filter((id) => ids.includes(id));
    if (!openCategoryIds.value.length && ids.length) {
      openCategoryIds.value = [ids[0]];
    }
  }, { immediate: true });

  const toggleCategory = (id) => {
    openCategoryIds.value = openCategoryIds.value.includes(id)
      ? openCategoryIds.value.filter((x) => x !== id)
      : [...openCategoryIds.value, id];
  };

  const isCategoryOpen = (id) => openCategoryIds.value.includes(id);

  const toggleSubcategory = (id) => {
    openSubcategoryIds.value = openSubcategoryIds.value.includes(id)
      ? openSubcategoryIds.value.filter((x) => x !== id)
      : [...openSubcategoryIds.value, id];
  };

  const isSubcategoryOpen = (id) => openSubcategoryIds.value.includes(id);

  const countCategoryItems = (category) => {
    let n = (category?.menus || []).length;
    (category?.subcategories || []).forEach((sub) => { n += (sub.menus || []).length; });
    return n;
  };

  const menuStats = computed(() => {
    let total = 0;
    let active = 0;
    let suggested = 0;
    localCategories.value.forEach((category) => {
      const walk = (menus) => {
        (menus || []).forEach((item) => {
          total += 1;
          if (item.active) active += 1;
          if (item.suggested) suggested += 1;
        });
      };
      walk(category.menus);
      (category.subcategories || []).forEach((sub) => walk(sub.menus));
    });
    return { total, active, suggested, categories: localCategories.value.length };
  });

  const filterChips = computed(() => {
    let active = 0;
    let inactive = 0;
    let suggested = 0;
    localCategories.value.forEach((category) => {
      const walk = (menus) => {
        (menus || []).forEach((item) => {
          if (item.active) active += 1;
          else inactive += 1;
          if (item.suggested) suggested += 1;
        });
      };
      walk(category.menus);
      (category.subcategories || []).forEach((sub) => walk(sub.menus));
    });
    return [
      { id: 'all', label: labels.value.filterAll || 'همه', count: null },
      { id: 'active', label: labels.value.filterActive || 'فعال', count: active },
      { id: 'inactive', label: labels.value.filterInactive || 'غیرفعال', count: inactive },
      { id: 'suggested', label: labels.value.filterSuggested || 'پیشنهادی', count: suggested },
    ];
  });

  const clearFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'all';
  };

  return {
    restaurant,
    menuProfile,
    labels,
    extrasLabels,
    csrf,
    localCategories,
    visibleCategories,
    flatCategoryOptions,
    loading,
    searchQuery,
    statusFilter,
    isFiltering,
    toasts,
    drawer,
    uxMode,
    isSimpleMode,
    isCountersMode,
    showCounterUi,
    showSubcategories,
    allowNesting,
    defaultCounterId,
    profileLabels,
    addCategoryLabel,
    emptyCategoriesLabel,
    subcategoryActionLabel,
    route,
    formatPrice,
    refresh,
    openCategoryDrawer,
    openSubcategoryDrawer,
    openItemDrawer,
    submitCategory,
    submitSubcategory,
    submitItem,
    toggleItemActive,
    duplicateItem,
    deleteItem,
    deleteCategory,
    moveItem,
    reorderCategories,
    reorderItems,
    pushToast,
    getErrorMessage,
    openCategoryIds,
    openSubcategoryIds,
    toggleCategory,
    isCategoryOpen,
    toggleSubcategory,
    isSubcategoryOpen,
    countCategoryItems,
    menuStats,
    filterChips,
    clearFilters,
  };
}
