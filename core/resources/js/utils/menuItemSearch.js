const PERSIAN_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
const ARABIC_DIGITS = '٠١٢٣٤٥٦٧٨٩';

const SEARCH_ALIASES = {
  برگر: ['همبرگر', 'برگ', 'burger', 'hamburger'],
  پیتزا: ['پيتزا', 'pizza'],
  چیکن: ['چيکن', 'مرغ', 'chicken'],
  قهوه: ['کافه', 'coffee', 'اسپرسو', 'لاته', 'کاپوچینو'],
  نوشابه: ['سودا', 'نوشیدنی'],
  سالاد: ['salad'],
  استیک: ['steak', 'استيک'],
  پاستا: ['pasta', 'پنه', 'فتوچینی', 'لازانیا'],
  سوخاری: ['فیله', 'شنیسل', 'استریپس'],
  ساندویچ: ['ساندویچ', 'هات داگ', 'hot dog'],
};

/**
 * Normalize Persian/Arabic text for consistent menu search.
 * Also strips tatweel/kashida (کشیده) like تــ → ت and پیتــزا → پیتزا.
 */
export function normalizeSearchText(text) {
  let value = String(text || '');

  for (let i = 0; i < 10; i += 1) {
    value = value
      .replaceAll(PERSIAN_DIGITS[i], String(i))
      .replaceAll(ARABIC_DIGITS[i], String(i));
  }

  return value
    .trim()
    .toLowerCase()
    .replace(/[\u200c\u200d\u200e\u200f\ufeff]/g, '')
    // Tatweel / kashida and lookalikes used to stretch letters: تــ، پیتـزا
    .replace(/[\u0640\u2010-\u2015\u2212\uFE58\uFE63\uFF0D_]+/g, '')
    .replace(/[أإآٱ]/g, 'ا')
    .replace(/[يى]/g, 'ی')
    .replace(/[ك]/g, 'ک')
    .replace(/[ة]/g, 'ه')
    .replace(/[ؤ]/g, 'و')
    .replace(/[ئ]/g, 'ی')
    .replace(/[ًٌٍَُِّْ]/g, '')
    .replace(/[!؟?.,·•+\-=_*@#$%^&]/g, '')
    .replace(/[،؛:\u061f|/\\()[\]{}'"«»]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function nameWords(name) {
  return String(name || '').split(' ').filter(Boolean);
}

function startsWithWord(name, query) {
  if (!query) return false;
  if (String(name || '').startsWith(query)) return true;
  return nameWords(name).some((word) => word.startsWith(query));
}

export function compactSearchText(text) {
  return normalizeSearchText(text).replace(/\s+/g, '');
}

function tokenizeQuery(query) {
  return normalizeSearchText(query)
    .split(' ')
    .map((token) => token.trim())
    .filter((token) => token.length > 0);
}

function expandTokenGroups(tokens) {
  return tokens.map((token) => {
    const group = new Set([token]);

    Object.entries(SEARCH_ALIASES).forEach(([canonical, aliases]) => {
      const canonicalNorm = normalizeSearchText(canonical);
      const aliasNorms = aliases.map((alias) => normalizeSearchText(alias));

      if (token === canonicalNorm || aliasNorms.includes(token)) {
        group.add(canonicalNorm);
        aliasNorms.forEach((alias) => group.add(alias));
      }
    });

    return [...group];
  });
}

function singleTokenScore(index, token) {
  const { haystack, name, compactHaystack, compactName } = index;

  if (name === token) return 220;
  if (startsWithWord(name, token)) return 180;

  // Short tokens (after stripping کشیده) must not match mid-word letters.
  if (token.length < 2) return 0;

  if (name.includes(token)) return 140;
  if (compactName.includes(token)) return 120;
  if (token.length < 3) return 0;

  if (haystack.includes(token)) return 90;
  if (compactHaystack.includes(token)) return 75;
  if (isSubsequenceMatch(name, token)) return 55;
  if (levenshteinDistance(name, token) <= 1) return 45;

  return 0;
}

function tokenMatchScore(index, tokenGroups) {
  if (!tokenGroups.length) return 0;

  let score = 0;
  let matchedGroups = 0;

  tokenGroups.forEach((group) => {
    const best = Math.max(0, ...group.map((token) => singleTokenScore(index, token)));
    if (best > 0) {
      matchedGroups += 1;
      score += best;
    }
  });

  if (matchedGroups < tokenGroups.length) {
    return 0;
  }

  if (matchedGroups === tokenGroups.length) {
    score += 120;
  }

  return score;
}

function collectMenuSearchParts(menu) {
  const parts = [
    menu?.name,
    menu?.description,
    menu?.suggestion_title,
    menu?.category_name,
    menu?.parent_category_name,
  ];

  (menu?.variant_options || []).forEach((group) => {
    parts.push(group?.title);
    (group?.options || []).forEach((option) => parts.push(option));
  });

  (menu?.variants || []).forEach((variant) => {
    Object.values(variant?.options || {}).forEach((option) => parts.push(option));
  });

  (menu?.extra_groups || []).forEach((group) => parts.push(group?.title));
  (menu?.extras || []).forEach((extra) => parts.push(extra?.title));

  return parts.filter(Boolean);
}

function buildMenuSearchIndex(menu) {
  const parts = collectMenuSearchParts(menu);
  const haystack = normalizeSearchText(parts.join(' '));
  const name = normalizeSearchText(menu?.name || '');
  const compactHaystack = compactSearchText(parts.join(' '));
  const compactName = compactSearchText(menu?.name || '');

  return { haystack, name, compactHaystack, compactName };
}

function isSubsequenceMatch(target, query) {
  if (!query) return true;
  if (!target) return false;

  let queryIndex = 0;
  for (let i = 0; i < target.length && queryIndex < query.length; i += 1) {
    if (target[i] === query[queryIndex]) {
      queryIndex += 1;
    }
  }

  return queryIndex === query.length;
}

function levenshteinDistance(a, b) {
  if (a === b) return 0;
  if (!a.length) return b.length;
  if (!b.length) return a.length;

  const matrix = Array.from({ length: a.length + 1 }, () => new Array(b.length + 1).fill(0));

  for (let i = 0; i <= a.length; i += 1) matrix[i][0] = i;
  for (let j = 0; j <= b.length; j += 1) matrix[0][j] = j;

  for (let i = 1; i <= a.length; i += 1) {
    for (let j = 1; j <= b.length; j += 1) {
      const cost = a[i - 1] === b[j - 1] ? 0 : 1;
      matrix[i][j] = Math.min(
        matrix[i - 1][j] + 1,
        matrix[i][j - 1] + 1,
        matrix[i - 1][j - 1] + cost,
      );
    }
  }

  return matrix[a.length][b.length];
}

function fuzzyNameScore(name, query) {
  if (!query || !name) return 0;
  if (name === query) return 1000;
  if (startsWithWord(name, query)) return 850;

  // After stripping کشیده, 1-char queries only match word prefixes (تــ → ت).
  if (query.length < 2) return 0;

  if (name.includes(query)) return 700;

  const compactName = compactSearchText(name);
  const compactQuery = compactSearchText(query);
  if (compactQuery && compactName.startsWith(compactQuery)) return 650;
  if (compactQuery && compactName.includes(compactQuery) && query.length >= 3) return 620;

  if (query.length < 3) return 0;

  if (isSubsequenceMatch(name, query)) {
    return 420 - Math.min(query.length, 40);
  }

  if (name.length <= query.length + 6) {
    const distance = levenshteinDistance(name, query);
    const threshold = query.length <= 4 ? 1 : 2;
    if (distance <= threshold) {
      return 360 - distance * 40;
    }
  }

  return 0;
}

function scoreMenuItem(menu, query, tokenGroups) {
  const index = buildMenuSearchIndex(menu);
  const normalizedQuery = normalizeSearchText(query);
  const compactQuery = compactSearchText(query);

  if (!normalizedQuery) {
    return 1;
  }

  let score = fuzzyNameScore(index.name, normalizedQuery);

  // Avoid mid-text hits for very short queries like تــ → ت.
  if (normalizedQuery.length >= 2 && index.haystack.includes(normalizedQuery)) {
    score = Math.max(score, 560);
  }

  if (compactQuery && compactQuery.length >= 3 && index.compactHaystack.includes(compactQuery)) {
    score = Math.max(score, 500);
  }

  const groupedTokenScore = tokenMatchScore(index, tokenGroups);
  if (groupedTokenScore > 0) {
    score = Math.max(score, groupedTokenScore);
  }

  return score;
}

/** Staff may still order items that are hidden from the public menu. */
export const STAFF_HIDDEN_ITEM_NOTE = 'خارج از دسترس مشتری — در صورت درخواست قابل ثبت است';

export function isMenuHiddenFromCustomers(menu) {
  const active = menu?.active;
  return active === false || active === 0 || active === '0';
}

/**
 * Filter and rank flat menu items for staff order modals.
 */
export function filterAndRankMenuItems(menus = [], query = '', { limit = 60 } = {}) {
  const list = Array.isArray(menus) ? menus : [];
  const rawQuery = String(query || '').trim();
  const normalizedQuery = normalizeSearchText(query);

  // Empty search → show all (browse mode). Pure کشیده/decoration (e.g. ــ) → no matches.
  if (!normalizedQuery) {
    return rawQuery ? [] : list;
  }

  const tokenGroups = expandTokenGroups(tokenizeQuery(normalizedQuery));

  return list
    .map((menu, originalIndex) => ({
      menu,
      score: scoreMenuItem(menu, normalizedQuery, tokenGroups),
      originalIndex,
    }))
    .filter((entry) => entry.score > 0)
    .sort((a, b) => {
      if (b.score !== a.score) return b.score - a.score;
      const hiddenDiff = Number(isMenuHiddenFromCustomers(a.menu)) - Number(isMenuHiddenFromCustomers(b.menu));
      if (hiddenDiff !== 0) return hiddenDiff;
      return a.originalIndex - b.originalIndex;
    })
    .slice(0, limit)
    .map((entry) => entry.menu);
}

export function menuItemMatchesQuery(menu, query) {
  const normalizedQuery = normalizeSearchText(query);
  if (!normalizedQuery) return true;
  const tokenGroups = expandTokenGroups(tokenizeQuery(normalizedQuery));
  return scoreMenuItem(menu, normalizedQuery, tokenGroups) > 0;
}

function categorySortKey(menu) {
  const hasParent = Boolean(menu?.parent_category_id);
  const mainPos = hasParent
    ? Number(menu.parent_category_position || 0)
    : Number(menu.category_position || 0);
  const mainId = hasParent
    ? Number(menu.parent_category_id || 0)
    : Number(menu.category_id || 0);
  // Match public menu: subcategories first, then items directly on the main category.
  const subPos = hasParent ? Number(menu.category_position || 0) : 999999;
  const subId = hasParent ? Number(menu.category_id || 0) : Number(menu.category_id || 0);
  const itemPos = Number(menu.position || 0);

  return [mainPos, mainId, subPos, subId, itemPos, Number(menu.id || 0)];
}

function compareSortKeys(a, b) {
  for (let i = 0; i < a.length; i += 1) {
    if (a[i] !== b[i]) return a[i] - b[i];
  }
  return 0;
}

/**
 * Group menu items into accordion sections matching restaurant menu categories.
 */
export function groupMenuItemsByCategory(menus = []) {
  const list = Array.isArray(menus) ? menus : [];
  const buckets = new Map();

  list.forEach((menu, originalIndex) => {
    const categoryId = menu?.category_id != null ? Number(menu.category_id) : null;
    const key = categoryId != null ? `cat-${categoryId}` : 'uncategorized';

    if (!buckets.has(key)) {
      const parentName = String(menu?.parent_category_name || '').trim();
      const categoryName = String(menu?.category_name || '').trim();
      let title = categoryName || 'بدون دسته';
      if (parentName && categoryName) {
        title = `${parentName} · ${categoryName}`;
      } else if (parentName) {
        title = parentName;
      }

      buckets.set(key, {
        id: key,
        categoryId,
        title,
        parentCategoryId: menu?.parent_category_id != null ? Number(menu.parent_category_id) : null,
        sortKey: categorySortKey(menu),
        items: [],
      });
    }

    buckets.get(key).items.push({ menu, originalIndex });
  });

  return [...buckets.values()]
    .map((section) => {
      section.items.sort((a, b) => {
        const hiddenDiff = Number(isMenuHiddenFromCustomers(a.menu)) - Number(isMenuHiddenFromCustomers(b.menu));
        if (hiddenDiff !== 0) return hiddenDiff;
        const posDiff = Number(a.menu.position || 0) - Number(b.menu.position || 0);
        if (posDiff !== 0) return posDiff;
        return a.originalIndex - b.originalIndex;
      });
      return {
        id: section.id,
        categoryId: section.categoryId,
        title: section.title,
        parentCategoryId: section.parentCategoryId,
        count: section.items.length,
        items: section.items.map((entry) => entry.menu),
        sortKey: section.sortKey,
      };
    })
    .sort((a, b) => compareSortKeys(a.sortKey, b.sortKey))
    .map(({ sortKey, ...section }) => section);
}
