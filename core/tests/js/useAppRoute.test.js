import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useAppRoute } from '../../resources/js/composables/useAppRoute.js';

describe('useAppRoute Assist fallback routes', () => {
  beforeEach(() => {
    vi.stubGlobal('APP_BASE_URL', undefined);
    vi.stubGlobal('siteurl', 'http://localhost/garcon');
    vi.stubGlobal('route', undefined);
    vi.stubGlobal('window', {
      location: {
        origin: 'http://localhost',
        pathname: '/garcon/dashboard',
      },
    });
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('builds Assist panel URLs from the app base path', () => {
    const route = useAppRoute({ ziggy: { routes: {} } });

    expect(route('people.assist.panel.venues', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/panel/venues');
    expect(route('people.assist.panel.orders', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/panel/orders');
    expect(route('people.assist.panel.garcon', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/panel/garcon');
    expect(route('people.assist.inventory.index', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/inventory');
    expect(route('people.assist.loyalty.customers', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/loyalty/customers');
    expect(route('people.assist.access.index', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/access');
  });

  it('keeps the app base path when navigating from a native Assist page', () => {
    window.location.pathname = '/garcon/people/assist/2/panel/venues';
    const route = useAppRoute({ ziggy: { routes: {} } });

    expect(route('people.assist.panel.orders', { restaurant: 2 }))
      .toBe('/garcon/people/assist/2/panel/orders');
    expect(route('dashboard')).toBe('/garcon/dashboard');
  });

  it('builds PR account and access-management URLs from the app base path', () => {
    window.location.pathname = '/garcon/people/admin';
    const route = useAppRoute({ ziggy: { routes: {} } });

    expect(route('people.admin.partners.store'))
      .toBe('/garcon/people/admin/partners');
    expect(route('people.admin.partners.update', { partner: 7 }))
      .toBe('/garcon/people/admin/partners/7');
    expect(route('people.admin.grants.store'))
      .toBe('/garcon/people/admin/grants');
  });

  it('builds cafe links from the current People path without relying on APP_URL', () => {
    vi.stubGlobal('siteurl', undefined);
    window.location.pathname = '/garcon/people/cafes';
    const route = useAppRoute({ ziggy: { routes: {} } });

    expect(route('people.cafes.index'))
      .toBe('/garcon/people/cafes');
    expect(route('people.cafes.show', { restaurant: 42 }))
      .toBe('/garcon/people/cafes/42');
  });
});
