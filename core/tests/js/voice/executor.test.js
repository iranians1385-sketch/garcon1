import { describe, it, expect, vi, beforeEach } from 'vitest';
import axios from 'axios';
import fixture from './fixtures/gozar-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { buildPlan, itemPayload } from '../../../resources/js/voice/executor.js';

vi.mock('axios', () => ({ default: { post: vi.fn(), get: vi.fn() } }));

const menu = JSON.parse(JSON.stringify(fixture.menu));
const latte = menu.find((m) => m.id === 280);
latte.variant_options.push({ id: 9001, title: 'سایز', options: ['کوچک', 'بزرگ'], option_prices: [0, 30000], default_option_index: null, position: 99 });
latte.extra_groups = [{ id: 7001, title: 'افزودنی' }];
latte.extras = [{ id: 8001, extra_group_id: 7001, title: 'شات اضافه', price: 40000, active: 1 }];
const nlu = createNlu({ menu, tables: fixture.tables });
const urls = { create: '/c', update: '/u/__ID__', delete: '/d/__ID__', status: '/s/__ID__/__STATUS__' };
const can = { create: true, edit: true, status: true, delete: true };
const order = (items = []) => ({ id: 900, type: 'on-table', status: 'confirmed', table_number: 4, table_id: 4, created_at: '2026-10-16T10:00:00', items });
const netErr = () => Object.assign(new Error('Network Error'), { request: {} });

beforeEach(() => { axios.post.mockReset(); });

describe('executor payloads', () => {
  it('create sends the panel payload incl. extras / variant_text / unit_price', async () => {
    const ctx = { urls, can, orders: [] };
    const cmd = nlu.parse('میز چهار دو تا لاته بزرگ با شات اضافه و یه اسپرسو', { orders: [] });
    const plan = buildPlan(cmd, ctx);
    axios.post.mockResolvedValueOnce({ data: { success: true, order: { id: 1 } } });
    await plan.run(ctx);
    const body = axios.post.mock.calls[0][1];
    expect(body.payment_mode).toBe('on_table');
    expect(body.items[0]).toMatchObject({ menu_id: 280, quantity: 2, extras: [8001], variants: null, unit_price: 245000 + 30000 + 40000 });
    expect(body.items[0].variant_text).toContain('سایز: بزرگ');
    expect(body.items[1]).toMatchObject({ menu_id: 197, quantity: 1, variants: 348, extras: [] });
  });

  it('refuses to run while a required choice is missing', async () => {
    const ctx = { urls, can, orders: [] };
    const plan = buildPlan(nlu.parse('میز چهار یه لاته', { orders: [] }), ctx);
    await expect(plan.run(ctx)).rejects.toMatchObject({ code: 'needs_choice' });
    expect(axios.post).not.toHaveBeenCalled();
  });

  it('update merges only identical lines (same variant text + extras), keeps existing lines as {id, quantity}', async () => {
    const esp = itemPayload(nlu.itemFor(197, 1));
    const o = order([{ id: 11, quantity: 1, menu_id: 197, variant_title: esp.variant_text, extras: [] }, { id: 12, quantity: 1, menu_id: 280, variant_title: 'x', extras: [] }]);
    const ctx = { urls, can, orders: [o] };
    const cmd = nlu.parse('میز چهار یه اسپرسو و یه لاته کوچک', { orders: [o] });
    axios.post.mockResolvedValueOnce({ data: { success: true } });
    await buildPlan(cmd, ctx).run(ctx);
    const items = axios.post.mock.calls[0][1].items;
    expect(items[0]).toEqual({ id: 11, quantity: 2 });
    expect(items[1]).toEqual({ id: 12, quantity: 1 });
    expect(items[2]).toMatchObject({ menu_id: 280, quantity: 1, variants: null });
  });

  it('network drop after the server applied the update → no duplicate, reported as done', async () => {
    const o = order([{ id: 11, quantity: 1, menu_id: 197, variant_title: 'z', extras: [] }]);
    const ctx = { urls, can, orders: [o] };
    const cmd = nlu.parse('میز چهار دو تا اسپرسو', { orders: [o] });
    axios.post.mockRejectedValueOnce(netErr());
    const reconcile = vi.fn().mockResolvedValue({ orders: [order([...o.items, { id: 13, quantity: 2, menu_id: 197, variant_title: 'y', extras: [] }])] });
    const r = await buildPlan(cmd, ctx).run(ctx, { reconcile });
    expect(axios.post).toHaveBeenCalledTimes(1);
    expect(r.message).toContain('تأیید شد');
  });

  it('network drop before the server applied it → error code network (safe to resend)', async () => {
    const o = order([]);
    const ctx = { urls, can, orders: [o] };
    axios.post.mockRejectedValueOnce(netErr());
    const reconcile = vi.fn().mockResolvedValue({ orders: [o] });
    await expect(buildPlan(nlu.parse('میز چهار دو تا اسپرسو', { orders: [o] }), ctx).run(ctx, { reconcile })).rejects.toMatchObject({ code: 'network' });
  });

  it('create: lost response but order exists → no second create', async () => {
    const ctx = { urls, can, orders: [] };
    const plan = buildPlan(nlu.parse('میز پنج یه اسپرسو', { orders: [] }), ctx);
    axios.post.mockRejectedValueOnce(netErr());
    const made = { id: 77, type: 'on-table', table_number: 5, items: [{ id: 1, menu_id: 197, quantity: 1 }] };
    const r = await plan.run(ctx, { reconcile: async () => ({ orders: [made] }) });
    expect(r.orderId).toBe(77);
    expect(axios.post).toHaveBeenCalledTimes(1);
  });

  it('create: another waiter opened an order on the table meanwhile → stale, nothing sent', async () => {
    const ctx = { urls, can, orders: [] };
    const plan = buildPlan(nlu.parse('میز پنج یه اسپرسو', { orders: [] }), ctx);
    const fresh = { urls, can, orders: [{ id: 78, type: 'on-table', table_number: 5, items: [] }] };
    await expect(plan.run(fresh)).rejects.toMatchObject({ code: 'stale' });
    expect(axios.post).not.toHaveBeenCalled();
  });

  it('moves the identified order without creating a second order', async () => {
    const o = order([{ id: 11, quantity: 1, menu_id: 197, variant_title: 'z', extras: [] }]);
    const ctx = { urls, can, orders: [o] };
    const cmd = {
      intent: 'move_table', target: o, slots: { toTable: { number: 5, label: 'میز ۵' } },
    };
    const plan = buildPlan(cmd, ctx);
    expect(plan).toMatchObject({ kind: 'update', orderId: 900, verb: 'انتقال میز' });
    axios.post.mockResolvedValueOnce({ data: { success: true } });
    await plan.run(ctx);
    expect(axios.post).toHaveBeenCalledTimes(1);
    expect(axios.post.mock.calls[0][0]).toBe('/u/900');
    expect(axios.post.mock.calls[0][1]).toMatchObject({ table_number: 5, items: [{ id: 11, quantity: 1 }] });
  });

  it('shows status for every open table order in a plural table query', () => {
    const rows = [
      { id: 901, type: 'on-table', status: 'awaiting_payment', status_label: 'در انتظار پرداخت', table_number: 2, items: [{ quantity: 1, name: 'کروسان کره‌ای' }] },
      { id: 902, type: 'on-table', status: 'preparing', status_label: 'در حال آماده‌سازی', table_number: 5, items: [{ quantity: 2, name: 'لاته' }] },
    ];
    const plan = buildPlan({ intent: 'status', allTables: true, listOrders: rows }, { orders: rows });
    expect(plan.title).toBe('وضعیت میزهای باز');
    expect(plan.lines).toEqual(expect.arrayContaining([
      expect.stringContaining('میز ۲: در انتظار پرداخت — ۱ کروسان کره‌ای'),
      expect.stringContaining('میز ۵: در حال آماده‌سازی — ۲ لاته'),
    ]));
  });

  it('update: concurrent edit is merged on the fresh order and flagged; guarded undo refuses after a later edit', async () => {
    const o = order([{ id: 11, quantity: 1, menu_id: 197, variant_title: 'z', extras: [] }]);
    const ctx = { urls, can, orders: [o] };
    const cmd = nlu.parse('میز چهار یه لاته کوچک', { orders: [o] });
    const plan = buildPlan(cmd, ctx);
    const fresh = { urls, can, orders: [order([...o.items, { id: 14, quantity: 3, menu_id: 300, variant_title: 'w', extras: [] }])] };
    axios.post.mockResolvedValueOnce({ data: { success: true } });
    let later = fresh;
    const r = await plan.run(fresh, { reconcile: async () => later });
    expect(r.concurrent).toBe(true);
    expect(axios.post.mock.calls[0][1].items.map((i) => i.id).filter(Boolean)).toEqual([11, 14]);
    later = { orders: [order([{ id: 11, quantity: 1, menu_id: 197 }])] }; // someone removed our line already
    await expect(r.undo()).rejects.toMatchObject({ code: 'stale' });
  });

  it('invalid table blocks planning with bad_table', () => {
    const few = createNlu({ menu, tables: [{ id: 1, label: 'میز 1' }, { id: 2, label: 'میز 2' }] });
    const cmd = few.parse('میز نه یه اسپرسو', { orders: [] });
    expect(() => buildPlan(cmd, { urls, can, orders: [] })).toThrow(/نیست/);
  });
});
