import { ref, computed } from 'vue';
import { menuItemMatchesQuery, normalizeSearchText } from '../utils/menuItemSearch';

function normalize(text) {
  return normalizeSearchText(text);
}

function menuMatches(menu, query) {
  return menuItemMatchesQuery(menu, query);
}

function categoryMatches(category, query) {
  if (!query) return true;
  if (normalize(category.name).includes(query)) return true;
  if ((category.menus || []).some((menu) => menuMatches(menu, query))) return true;
  return (category.subcategories || []).some(
    (sub) => normalize(sub.name).includes(query) || (sub.menus || []).some((menu) => menuMatches(menu, query)),
  );
}

export function flattenMenus(categories = []) {
  const items = [];
  categories.forEach((category) => {
    (category.menus || []).forEach((menu) => {
      items.push({
        menu,
        categoryId: category.id,
        categoryName: category.name,
        subcategoryName: null,
      });
    });
    (category.subcategories || []).forEach((sub) => {
      (sub.menus || []).forEach((menu) => {
        items.push({
          menu,
          categoryId: category.id,
          categoryName: category.name,
          subcategoryName: sub.name,
        });
      });
    });
  });
  return items;
}

export function getSuggestedMenus(categories = []) {
  return flattenMenus(categories)
    .map(({ menu }) => menu)
    .filter((menu) => Boolean(menu?.suggested));
}

export function useMenuSearch(categoriesSource) {
  const query = ref('');

  const normalizedQuery = computed(() => normalize(query.value));
  const isActive = computed(() => normalizedQuery.value.length > 0);

  const allItems = computed(() => flattenMenus(categoriesSource.value || []));

  const matchedCategories = computed(() => {
    const list = categoriesSource.value || [];
    if (!isActive.value) return list;
    return list.filter((category) => categoryMatches(category, normalizedQuery.value));
  });

  const matchedItems = computed(() => {
    if (!isActive.value) return [];
    return allItems.value.filter(({ menu }) => menuMatches(menu, normalizedQuery.value));
  });

  const filterCategory = (category) => {
    if (!category || !isActive.value) return category;
    const q = normalizedQuery.value;

    const subcategories = (category.subcategories || [])
      .map((sub) => {
        const menus = (sub.menus || []).filter((menu) => menuMatches(menu, q));
        if (menus.length || normalize(sub.name).includes(q)) {
          return { ...sub, menus: menus.length ? menus : sub.menus || [] };
        }
        return null;
      })
      .filter(Boolean);

    const menus = (category.menus || []).filter((menu) => menuMatches(menu, q));

    if (!categoryMatches(category, q)) return null;
    return { ...category, subcategories, menus };
  };

  const clear = () => {
    query.value = '';
  };

  return {
    query,
    isActive,
    matchedCategories,
    matchedItems,
    filterCategory,
    clear,
  };
}
