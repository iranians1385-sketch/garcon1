const USER_AREA_PAGES = [
  'salary',
  'settlements',
  'transactions',
  'dashboard',
  'settings',
  'restaurants',
  'restaurant',
  'venues',
  'orders',
  'garcon',
  'accountants',
  'roles',
  'loyalty',
  'sms-credit',
  'sales-boost',
  'reports',
  'inventory',
  'open-accounts',
];

const installPrefixFromConfig = () => {
  const candidates = [
    globalThis.APP_BASE_URL,
    globalThis.siteurl,
  ];

  for (const candidate of candidates) {
    const raw = String(candidate || '').replace(/\/+$/g, '');
    if (!raw) continue;
    try {
      const path = new URL(raw, window.location.origin).pathname.replace(/\/+$/g, '');
      if (path && path !== '/') return path;
    } catch (error) {
      if (raw.startsWith('/') && raw !== '/') return raw;
    }
  }

  return '';
};

const buildUserAreaPrefix = () => {
  const cleanPath = String(window.location.pathname || '').replace(/\/+$/g, '');
  const configured = installPrefixFromConfig();

  const peopleAdminMatch = cleanPath.match(/^(.*)\/people\/admin(?:\/|$)/);
  if (peopleAdminMatch) {
    return peopleAdminMatch[1] || configured || '';
  }

  const adminMatch = cleanPath.match(/^(.*)\/admin(?:\/|$)/);
  if (adminMatch) {
    return adminMatch[1] || configured || '';
  }

  // Sales rep routes are nested (/sales-rep/dashboard). Match this before "dashboard"
  // would otherwise be picked as the user-area page segment.
  const salesRepMatch = cleanPath.match(/^(.*)\/sales-rep(?:\/.*)?$/);
  if (salesRepMatch) {
    return salesRepMatch[1] || configured || '';
  }

  // Vue admin pages are mounted inside the same application root. Do not
  // treat the nested "sales-boost" segment as a new installation prefix.
  const vueAdminMatch = cleanPath.match(/^(.*)\/vue-admin(?:\/.*)?$/);
  if (vueAdminMatch) {
    return vueAdminMatch[1] || configured || '';
  }

  const peopleMatch = cleanPath.match(/^(.*)\/people(?:\/.*)?$/);
  if (peopleMatch) {
    return peopleMatch[1] || configured || '';
  }

  // Venues area: /cb/venues, /cb/venues/1/menu, ...
  const venuesMatch = cleanPath.match(/^(.*)\/venues(?:\/.*)?$/);
  if (venuesMatch) {
    return venuesMatch[1] || configured || '';
  }

  // Pick the *first* user-area segment so /loyalty/settings does not resolve as
  // the global "settings" page (which wrongly prefixes links with /loyalty).
  const segments = cleanPath.split('/').filter(Boolean);
  const pageSet = new Set(USER_AREA_PAGES);
  const pageIndex = segments.findIndex((segment) => pageSet.has(segment));
  if (pageIndex >= 0) {
    const prefixSegments = segments.slice(0, pageIndex);
    if (prefixSegments.length) {
      return `/${prefixSegments.join('/')}`;
    }
    // Path is like /inventory (install folder missing) — restore from APP_URL.
    return configured;
  }

  return configured;
};

const pathnameOf = (value) => {
  const raw = String(value || '').replace(/\/+$/g, '');
  if (!raw) return '';
  try {
    return new URL(raw, window.location.origin).pathname.replace(/\/+$/g, '') || '';
  } catch (error) {
    return raw.startsWith('/') ? raw : `/${raw}`;
  }
};

const normalizeParams = (params) => {
  if (params === null || params === undefined || params === '') {
    return {};
  }
  if (typeof params === 'object' && !Array.isArray(params)) {
    return params;
  }
  return { id: params };
};

export function useAppRoute(getSharedProps) {
  const resolveSharedProps = () => {
    if (typeof getSharedProps === 'function') {
      return getSharedProps() || {};
    }
    return getSharedProps || {};
  };

  return (name, params = {}) => {
    const sharedProps = resolveSharedProps();
    const basePrefix = buildUserAreaPrefix();
    const ziggy = sharedProps?.ziggy || {};

    const adminPanelBase = () => {
      const cleanPath = String(window.location.pathname || '').replace(/\/+$/g, '');
      const match = cleanPath.match(/^(.*)\/admin(?:\/|$)/);
      if (match) {
        return `${match[1] || ''}/admin`.replace(/\/+/g, '/').replace(/^\//, '/') || '/admin';
      }

      const root = basePrefix || pathnameOf(globalThis.siteurl) || '';
      return root ? `${root}/admin` : '/admin';
    };

    const fixResolvedUrl = (resolved) => {
      if (!resolved || resolved === '#') {
        return resolved;
      }

      try {
        const parsed = new URL(resolved, window.location.origin);
        let path = parsed.pathname;

        if (basePrefix && (path === basePrefix || path.startsWith(`${basePrefix}/`))) {
          return `${path}${parsed.search}${parsed.hash}`;
        }

        // Strip stale APP_URL / Ziggy subdirectory (e.g. /callbell) before re-prefixing.
        const stalePrefixes = [
          pathnameOf(ziggy.url),
          pathnameOf(globalThis.siteurl),
          pathnameOf(globalThis.APP_BASE_URL),
        ].filter((prefix, index, list) => prefix && prefix !== '/' && list.indexOf(prefix) === index);

        stalePrefixes.forEach((prefix) => {
          if (path === prefix) {
            path = '/';
          } else if (path.startsWith(`${prefix}/`)) {
            path = path.slice(prefix.length) || '/';
          }
        });

        const pathOnly = path.replace(/^\/+/, '');
        if (basePrefix) {
          return `${basePrefix}/${pathOnly}${parsed.search}${parsed.hash}`;
        }
        return `/${pathOnly}${parsed.search}${parsed.hash}`;
      } catch (error) {
        if (basePrefix && String(resolved).startsWith(basePrefix)) {
          return resolved;
        }
        const pathOnly = String(resolved).replace(/^\/+/, '');
        return basePrefix ? `${basePrefix}/${pathOnly}` : `/${pathOnly}`;
      }
    };

    // Public menu links must follow the current install path, not APP_URL.
    if (name === 'publicView') {
      const normalized = normalizeParams(params);
      const slug = normalized.slug ?? normalized.id ?? Object.values(normalized)[0] ?? '';
      const publicPrefix = (() => {
        const knownLocales = new Set(['fa', 'en', 'ar', 'tr', 'ku', 'ur']);
        const parts = String(basePrefix || '').split('/').filter(Boolean);
        if (parts.length >= 2 && knownLocales.has(parts[parts.length - 1])) {
          parts.pop();
          return parts.length ? `/${parts.join('/')}` : '';
        }
        return basePrefix || '';
      })();
      return `${publicPrefix}/${encodeURIComponent(String(slug || ''))}`;
    }

    if (typeof globalThis.route === 'function') {
      try {
        const resolved = globalThis.route(name, params);
        if (resolved && resolved !== '#') {
          return fixResolvedUrl(resolved);
        }
      } catch (error) {
        // fallback below
      }
    }

    const routeDef = ziggy?.routes?.[name];

    if (routeDef) {
      const normalized = normalizeParams(params);
      let uri = String(routeDef.uri || '');

      Object.keys(normalized).forEach((key) => {
        uri = uri.replace(`{${key}}`, encodeURIComponent(String(normalized[key])));
        uri = uri.replace(`{${key}?}`, encodeURIComponent(String(normalized[key])));
      });

      // Ziggy often uses {restaurant}; callers may pass a bare id.
      const firstValue = Object.values(normalized)[0];
      if (firstValue !== undefined && firstValue !== null && firstValue !== '') {
        uri = uri.replace(/\{[^}]+\??\}/, encodeURIComponent(String(firstValue)));
      }

      uri = uri.replace(/\{[^}]+\??\}/g, (segment) => {
        const key = segment.replace(/[{}?]/g, '');
        if (normalized[key] !== undefined) {
          return encodeURIComponent(String(normalized[key]));
        }
        return segment;
      });

      const pathOnly = uri.replace(/^\/+/, '');
      if (basePrefix) {
        return `${basePrefix}/${pathOnly}`;
      }
      return `/${pathOnly}`;
    }

    const normalized = normalizeParams(params);
    const settlementId = normalized.settlement ?? normalized.id ?? Object.values(normalized)[0] ?? '';

    const userId = normalized.user ?? normalized.id ?? Object.values(normalized)[0] ?? '';
    const customerId = normalized.customer ?? normalized.id ?? Object.values(normalized)[0] ?? '';
    const roleId = normalized.role ?? normalized.id ?? Object.values(normalized)[0] ?? '';
    const restaurantId = normalized.restaurant ?? normalized.id ?? '';
    const menuId = normalized.menu ?? '';
    const ingredientId = normalized.ingredient ?? '';
    const packageId = normalized.package ?? normalized.id ?? Object.values(normalized)[0] ?? '';
    const smsChargeRequestId = normalized.smsChargeRequest ?? normalized.id ?? Object.values(normalized)[0] ?? '';
    const salesBoostRequestId = normalized.salesBoostRequest ?? normalized.id ?? Object.values(normalized)[0] ?? '';
    const assistUrl = (path = '') => restaurantId
      ? `${basePrefix}/people/assist/${restaurantId}${path ? `/${path}` : ''}`
      : '#';

    const localMap = {
      'people.home': `${basePrefix}/people`,
      'people.cafes.index': `${basePrefix}/people/cafes`,
      'people.cafes.show': normalized.restaurant
        ? `${basePrefix}/people/cafes/${normalized.restaurant}`
        : '#',
      'people.cafes.contacts.store': normalized.restaurant
        ? `${basePrefix}/people/cafes/${normalized.restaurant}/contacts`
        : '#',
      'people.cafes.relationship.update': normalized.restaurant
        ? `${basePrefix}/people/cafes/${normalized.restaurant}/relationship`
        : '#',
      'people.journal.index': `${basePrefix}/people/journal`,
      'people.journal.store': `${basePrefix}/people/journal`,
      'people.community.index': `${basePrefix}/people/community`,
      'people.community.store': `${basePrefix}/people/community`,
      'people.community.react': normalized.post
        ? `${basePrefix}/people/community/${normalized.post}/react`
        : '#',
      'people.journey.index': `${basePrefix}/people/journey`,
      'people.assist.index': `${basePrefix}/people/assist`,
      'people.assist.workspace': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}`
        : '#',
      'people.assist.panel.venues': assistUrl('panel/venues'),
      'people.assist.panel.orders': assistUrl('panel/orders'),
      'people.assist.panel.garcon': assistUrl('panel/garcon'),
      'people.assist.observations.store': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/observations`
        : '#',
      'people.assist.start': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/start`
        : '#',
      'people.assist.end': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/end`
        : '#',
      'people.assist.menu.categories.store': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/menu/categories`
        : '#',
      'people.assist.menu.categories.update': normalized.restaurant && normalized.category
        ? `${basePrefix}/people/assist/${normalized.restaurant}/menu/categories/${normalized.category}`
        : '#',
      'people.assist.menu.items.store': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/menu/items`
        : '#',
      'people.assist.menu.items.update': normalized.restaurant && normalized.item
        ? `${basePrefix}/people/assist/${normalized.restaurant}/menu/items/${normalized.item}`
        : '#',
      'people.assist.tables.store': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/tables`
        : '#',
      'people.assist.tables.update': normalized.restaurant && normalized.table
        ? `${basePrefix}/people/assist/${normalized.restaurant}/tables/${normalized.table}`
        : '#',
      'people.assist.orders.status': normalized.restaurant && normalized.order
        ? `${basePrefix}/people/assist/${normalized.restaurant}/orders/${normalized.order}/status`
        : '#',
      'people.assist.settings.update': normalized.restaurant
        ? `${basePrefix}/people/assist/${normalized.restaurant}/settings`
        : '#',
      'people.assist.loyalty.dashboard': assistUrl('loyalty'),
      'people.assist.loyalty.customers': assistUrl('loyalty/customers'),
      'people.assist.loyalty.customers.show': normalized.customer
        ? assistUrl(`loyalty/customers/${normalized.customer}`)
        : '#',
      'people.assist.inventory.index': assistUrl('inventory'),
      'people.assist.inventory.report': assistUrl('inventory/report'),
      'people.assist.inventory.addIngredient': assistUrl('inventory/ingredient'),
      'people.assist.inventory.updateIngredient': assistUrl('inventory/ingredient'),
      'people.assist.inventory.restockIngredient': assistUrl('inventory/ingredient/restock'),
      'people.assist.inventory.manageMenuIngredients': normalized.menu
        ? assistUrl(`inventory/menu/${normalized.menu}`)
        : '#',
      'people.assist.inventory.updateMenuIngredients': normalized.menu
        ? assistUrl(`inventory/menu/${normalized.menu}`)
        : '#',
      'people.assist.inventory.updateMenuStock': assistUrl('inventory/menu-stock'),
      'people.assist.access.index': assistUrl('access'),
      'people.assist.access.role.update': normalized.user
        ? assistUrl(`access/${normalized.user}/role`)
        : '#',
      'people.admin.index': `${basePrefix}/people/admin`,
      'people.admin.partners.store': `${basePrefix}/people/admin/partners`,
      'people.admin.partners.update': normalized.partner
        ? `${basePrefix}/people/admin/partners/${normalized.partner}`
        : '#',
      'people.admin.grants.store': `${basePrefix}/people/admin/grants`,
      'people.admin.grants.update': normalized.grant
        ? `${basePrefix}/people/admin/grants/${normalized.grant}`
        : '#',
      'people.admin.grants.revoke': normalized.grant
        ? `${basePrefix}/people/admin/grants/${normalized.grant}/revoke`
        : '#',
      'sales-rep.dashboard': `${basePrefix}/sales-rep/dashboard`,
      'sales-rep.earnings': `${basePrefix}/sales-rep/earnings`,
      'sales-rep.withdrawals': `${basePrefix}/sales-rep/withdrawals`,
      'sales-rep.withdrawals.store': `${basePrefix}/sales-rep/withdrawals`,
      'sales-rep.withdrawals.destroy': normalized.withdrawal
        ? `${basePrefix}/sales-rep/withdrawals/${normalized.withdrawal}`
        : '#',
      logout: `${basePrefix}/logout`,
      settlements: `${basePrefix}/settlements`,
      'settlements.create': `${basePrefix}/settlements/create`,
      'settlements.store': `${basePrefix}/settlements/store`,
      'settlement.destroy': settlementId ? `${basePrefix}/settlement/${settlementId}` : '#',
      'salary.index': `${basePrefix}/salary`,
      'salary.pay': `${basePrefix}/salary/pay`,
      'salary.employee': `${basePrefix}/salary/employee`,
      'accountants.index': `${basePrefix}/accountants`,
      'accountants.create': `${basePrefix}/accountants/create`,
      'accountants.store': `${basePrefix}/accountants/store`,
      'accountants.edit': userId ? `${basePrefix}/accountants/${userId}/edit` : '#',
      'accountants.update': userId ? `${basePrefix}/accountants/${userId}` : '#',
      'accountants.destroy': userId ? `${basePrefix}/accountants/${userId}` : '#',
      'roles.index': `${basePrefix}/roles`,
      'roles.create': `${basePrefix}/roles/create`,
      'roles.store': `${basePrefix}/roles`,
      'roles.edit': roleId ? `${basePrefix}/roles/${roleId}/edit` : '#',
      'roles.update': roleId ? `${basePrefix}/roles/${roleId}` : '#',
      'roles.destroy': roleId ? `${basePrefix}/roles/${roleId}` : '#',
      'open-accounts.index': `${basePrefix}/open-accounts`,
      'open-accounts.lookup': `${basePrefix}/open-accounts/lookup`,
      'open-accounts.settle': customerId
        ? `${basePrefix}/open-accounts/customers/${customerId}/settle`
        : '#',
      'garcon.floor': normalized.restaurant
        ? `${basePrefix}/garcon/${normalized.restaurant}`
        : `${basePrefix}/garcon`,
      'garcon.feed': normalized.restaurant
        ? `${basePrefix}/garcon/${normalized.restaurant}/feed`
        : '#',
      'venues.orders': normalized.restaurant
        ? `${basePrefix}/orders/${normalized.restaurant}`
        : `${basePrefix}/orders`,
      'venues.seating.boardData': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/seating/board-data`
        : '#',
      'venues.updateOrderStatus': normalized.order && normalized.status
        ? `${basePrefix}/venues/${normalized.order}/status/${normalized.status}`
        : '#',
      'venues.ordersHistory': normalized.restaurant
        ? `${basePrefix}/orders/history/${normalized.restaurant}`
        : `${basePrefix}/orders/history`,
      'venues.pendingOrderAlerts': `${basePrefix}/orders/alerts/pending`,
      'venues.orderMenuItems': normalized.restaurant
        ? `${basePrefix}/venues/${normalized.restaurant}/order-menu-items`
        : '#',
      'venues.createOrder': normalized.restaurant
        ? `${basePrefix}/venues/${normalized.restaurant}/orders/create`
        : '#',
      'venues.pendingWaiterCalls': `${basePrefix}/waiter-calls/pending`,
      'venues.resolveWaiterCall': normalized.waiterCall
        ? `${basePrefix}/waiter-calls/${normalized.waiterCall}/resolve`
        : '#',
      'reports.sales': `${basePrefix}/reports/sales`,
      'reports.sales.export': `${basePrefix}/reports/sales/export`,
      'loyalty.dashboard': `${basePrefix}/loyalty`,
      'loyalty.customers': `${basePrefix}/loyalty/customers`,
      'loyalty.customers.show': normalized.customer
        ? `${basePrefix}/loyalty/customers/${normalized.customer}`
        : '#',
      'loyalty.customers.update': normalized.customer
        ? `${basePrefix}/loyalty/customers/${normalized.customer}`
        : '#',
      'loyalty.customers.points': normalized.customer
        ? `${basePrefix}/loyalty/customers/${normalized.customer}/points`
        : '#',
      'loyalty.settings': `${basePrefix}/loyalty/settings`,
      'loyalty.settings.update': `${basePrefix}/loyalty/settings`,
      'loyalty.coupons': `${basePrefix}/loyalty/coupons`,
      'loyalty.coupons.store': `${basePrefix}/loyalty/coupons`,
      'loyalty.coupons.update': normalized.coupon
        ? `${basePrefix}/loyalty/coupons/${normalized.coupon}`
        : '#',
      'loyalty.coupons.destroy': normalized.coupon
        ? `${basePrefix}/loyalty/coupons/${normalized.coupon}`
        : '#',
      'loyalty.coupons.sms': normalized.coupon
        ? `${basePrefix}/loyalty/coupons/${normalized.coupon}/sms`
        : '#',
      'loyalty.campaigns': `${basePrefix}/loyalty/campaigns`,
      'loyalty.campaigns.store': `${basePrefix}/loyalty/campaigns`,
      'loyalty.campaigns.update': normalized.campaign
        ? `${basePrefix}/loyalty/campaigns/${normalized.campaign}`
        : '#',
      'loyalty.campaigns.destroy': normalized.campaign
        ? `${basePrefix}/loyalty/campaigns/${normalized.campaign}`
        : '#',
      'loyalty.sms': `${basePrefix}/loyalty/sms`,
      'loyalty.sms.send': `${basePrefix}/loyalty/sms`,
      'loyalty.backfill': `${basePrefix}/loyalty/backfill`,
      'sms-credit.index': `${basePrefix}/sms-credit`,
      'sms-credit.request': `${basePrefix}/sms-credit/request`,
      'sales-boost.index': `${basePrefix}/sales-boost`,
      'sales-boost.create': `${basePrefix}/sales-boost/create`,
      'sales-boost.store': `${basePrefix}/sales-boost`,
      'sales-boost.content.store': `${basePrefix}/sales-boost/content`,
      'admin.sales-boost.requests': `${adminPanelBase()}/sales-boost/requests`,
      'admin.sales-boost.requests.status': salesBoostRequestId
        ? `${adminPanelBase()}/sales-boost/requests/${salesBoostRequestId}/status`
        : '#',
      'admin.sales-boost.settings': `${adminPanelBase()}/sales-boost/settings`,
      'admin.sales-boost.settings.update': `${adminPanelBase()}/sales-boost/settings`,
      'inventory.select': `${basePrefix}/inventory`,
      'inventory.index': restaurantId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory`
        : '#',
      'inventory.report': restaurantId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/report`
        : '#',
      'inventory.addIngredient': restaurantId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/ingredient`
        : '#',
      'inventory.updateIngredient': restaurantId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/ingredient`
        : '#',
      'inventory.deleteIngredient': restaurantId && ingredientId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/ingredient/${ingredientId}`
        : '#',
      'inventory.restockIngredient': restaurantId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/ingredient/restock`
        : '#',
      'inventory.manageMenuIngredients': restaurantId && menuId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/menu/${menuId}`
        : '#',
      'inventory.updateMenuIngredients': restaurantId && menuId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/menu/${menuId}`
        : '#',
      'inventory.updateMenuStock': restaurantId
        ? `${basePrefix}/restaurant/${restaurantId}/inventory/menu-stock`
        : '#',
      'venues.index': `${basePrefix}/venues`,
      'venues.create': `${basePrefix}/venues/create`,
      'venues.store': `${basePrefix}/venues`,
      'venues.destroy': restaurantId ? `${basePrefix}/venues/${restaurantId}` : '#',
      'venues.whatsappOrdering': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/whatsapp-ordering`
        : '#',
      'venues.menu': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/menu`
        : '#',
      'venues.seating': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/seating`
        : '#',
      'venues.edit': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/edit`
        : '#',
      'venues.update': restaurantId
        ? `${basePrefix}/venues/${restaurantId}`
        : '#',
      'venues.journeys': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/journeys`
        : '#',
      'venues.qrbuilder': restaurantId
        ? `${basePrefix}/venues/${restaurantId}/qr-builder`
        : '#',
      'app.download': `${basePrefix}/app/download`,
      dashboard: `${basePrefix}/dashboard`,
      settings: `${basePrefix}/settings`,
      transactions: `${basePrefix}/transactions`,
      login: `${basePrefix}/login`,
    };

    if (localMap[name]) {
      return localMap[name];
    }

    const siteBase = String(globalThis.siteurl || window.location.origin).replace(/\/+$/g, '');
    const genericMap = {
      dashboard: 'dashboard',
      transactions: 'transactions',
      settings: 'settings',
      'venues.index': 'venues',
      'venues.create': 'venues/create',
      'venues.store': 'venues',
    };

    if (genericMap[name]) {
      return `${siteBase}/${genericMap[name]}`;
    }

    return '#';
  };
}
