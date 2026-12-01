import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { nextTick } from 'vue';
import { useMenuCart } from '../../../resources/js/composables/useMenuCart';

function createStorage() {
  const values = new Map();
  return {
    getItem: (key) => values.get(key) ?? null,
    setItem: (key, value) => values.set(key, String(value)),
  };
}

describe('useMenuCart', () => {
  beforeEach(() => {
    globalThis.localStorage = createStorage();
  });

  afterEach(() => {
    delete globalThis.localStorage;
  });

  it('keeps carts isolated between restaurant collections', async () => {
    const first = useMenuCart(101);
    const second = useMenuCart(202);

    first.addLine({ id: 1, item_name: 'قهوه', item_price: 40000, quantity: 1 });
    await nextTick();

    expect(first.items.value).toHaveLength(1);
    expect(second.items.value).toHaveLength(0);
    expect(globalThis.localStorage.getItem('quickqr_order:101')).toContain('قهوه');
    expect(globalThis.localStorage.getItem('quickqr_order:202')).toBeNull();
  });

  it('restores a cart only from its own collection scope', () => {
    globalThis.localStorage.setItem(
      'quickqr_order:101',
      JSON.stringify([{ id: 1, item_name: 'قهوه', item_price: 40000, quantity: 1 }]),
    );

    expect(useMenuCart(101).items.value).toHaveLength(1);
    expect(useMenuCart(202).items.value).toHaveLength(0);
  });
});
