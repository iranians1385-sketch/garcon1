export function readTableFromQuery() {
  try {
    const params = new URLSearchParams(window.location.search || '');
    const tableId = params.get('table_id');
    const table = params.get('table');
    const deliveryMode = params.get('delivery') === '1' || params.get('order') === 'delivery';
    return {
      tableId: tableId ? Number(tableId) || tableId : null,
      table: table ? String(table) : null,
      deliveryMode,
    };
  } catch {
    return { tableId: null, table: null, deliveryMode: false };
  }
}

export function readMenuBoot() {
  const boot = window.__MENU_BOOT__ || {};
  const brandLogos = window.__MENU_BRAND_LOGOS__ || {};
  const fromQuery = readTableFromQuery();
  const lockedTable = boot.lockedTable || fromQuery.table || null;
  const lockedTableId = boot.lockedTableId || fromQuery.tableId || null;
  const deliveryMode = Boolean(boot.deliveryMode || fromQuery.deliveryMode);

  return {
    slug: boot.slug || window.RESTAURANT_SLUG || '',
    restaurantId: boot.restaurantId || null,
    allowOrder: Boolean(boot.allowOrder),
    allowOnTable: Boolean(boot.allowOnTable),
    allowTakeaway: Boolean(boot.allowTakeaway),
    allowDelivery: Boolean(boot.allowDelivery),
    deliveryCharge: Number(boot.deliveryCharge || 0),
    deliveryMode,
    allowOnlinePayment: Boolean(boot.allowOnlinePayment),
    allowSeatingControl: Boolean(boot.allowSeatingControl),
    allowCallWaiter: Boolean(boot.allowCallWaiter),
    lockedTable: lockedTable ? String(lockedTable) : null,
    lockedTableId: lockedTableId ? Number(lockedTableId) || lockedTableId : null,
    tableLocked: Boolean(lockedTable || lockedTableId),
    routes: boot.routes || {},
    direction: boot.direction || document.documentElement.getAttribute('dir') || 'rtl',
    themeColor: boot.themeColor || null,
    themePalette: boot.themePalette || null,
    palettePreview: Boolean(boot.palettePreview),
    paletteEditor: Boolean(boot.paletteEditor),
    paletteSaveUrl: boot.paletteSaveUrl || '',
    paletteReturnUrl: boot.paletteReturnUrl || '',
    totalMenus: window.TOTAL_MENUS || {},
    waiterCallReasons: boot.waiterCallReasons || {},
    brandLogoUrl: boot.brandLogoUrl || brandLogos.lightUrl || null,
    brandLogoDarkUrl: boot.brandLogoDarkUrl || brandLogos.darkUrl || null,
    restaurantTitle: boot.restaurantTitle || '',
  };
}

export function getApiBase() {
  const raw = window.APP_BASE_URL || window.siteurl || window.location.origin;
  return String(raw).replace(/\/+$/g, '');
}
