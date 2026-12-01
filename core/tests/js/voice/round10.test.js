import { describe, it, expect, vi } from 'vitest';
import fixture from './fixtures/venue4-menu.json';
import { createNlu, canonicalTableLabel } from '../../../resources/js/voice/nlu.js';
import { createDialog } from '../../../resources/js/voice/dialog.js';
import { buildPlan } from '../../../resources/js/voice/executor.js';

globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
vi.mock('axios', () => ({ default: { post: vi.fn(async (url, body) => ({ data: { success: true, order: { id: 777 }, body } })), get: vi.fn() } }));

const tables = [{ id: 31, label: 'میز 3' }, { id: 32, label: 'میز 12' }, { id: 33, label: 'VIP 2' }, { id: 36, label: 'VIP 1' }, { id: 34, label: 'بالکن ۲' }, { id: 35, name: 'میز21' }, { id: 37, label: 'میز٧' }];
const nlu = createNlu({ ...fixture, tables });
const T = (s) => nlu.parse(`${s} یه لاته`, { orders: [] }).table;

describe('table names: digits / number words canonical', () => {
  it('canonical label', () => {
    expect(canonicalTableLabel('میز۳')).toBe('میز 3');
    expect(canonicalTableLabel('VIP-2')).toBe('vip 2');
    expect(canonicalTableLabel('میز٧')).toBe('میز 7');
  });
  it.each([
    ['میز سه', 31], ['میز ۳', 31], ['میز 3', 31], ['میز ۱۲', 32], ['میز دوازده', 32], ['میز سوم', 31],
    ['میز بیست و یک', 35], ['میز هفت', 37], ['وی آی پی دو', 33], ['وی آی پی یک', 36], ['بالکن دو', 34],
  ])('%s → table %i', (said, id) => {
    const t = T(said);
    expect(t?.table?.id).toBe(id);
    expect(t?.invalid).toBeFalsy();
  });
  it('grammar has spoken table numbers and VIP alias', () => {
    const g = nlu.grammarWords();
    ['سه', 'دوازده', 'وی', 'پی'].forEach((w) => expect(g).toContain(w));
  });
  it('order numbers spoken in words', () => {
    expect(nlu.parse('وضعیت سفارش شماره صد و بیست', { orders: [] }).orderId).toBe(120);
    expect(nlu.parse('وضعیت سفارش ۱۲۳', { orders: [] }).orderId).toBe(123);
    expect(nlu.parse('سفارش دو تا لاته میز سه', { orders: [] }).orderId).toBeNull();
  });
});

const orders = [
  { id: 501, type: 'takeaway', status: 'confirmed', status_label: 'تایید شده', customer_name: 'رضا احمدی', created_at: '2026-10-16T10:00:00', items: [], price: 100000 },
  { id: 502, type: 'takeaway', status: 'preparing', status_label: 'در حال آماده‌سازی', customer_name: 'سارا', created_at: '2026-10-16T11:00:00', items: [], price: 50000 },
  { id: 601, type: 'delivery', status: 'confirmed', status_label: 'تایید شده', customer_name: 'مینا', address: 'خیابان آزادی', created_at: '2026-10-16T09:00:00', items: [] },
  { id: 900, type: 'on-table', status: 'confirmed', table_number: 4, created_at: '2026-10-16T08:00:00', items: [] },
];
const P = (s) => nlu.parse(s, { orders });

describe('takeaway / delivery', () => {
  it('new takeaway order', () => {
    const r = P('یه لاته بیرون بر');
    expect(r.orderType).toBe('takeaway'); expect(r.intent).toBe('add_items'); expect(r.target).toBeNull();
    expect(r.issues).not.toContain('no_target'); expect(r.items.length).toBe(1);
  });
  it('ZWNJ / glued form', () => { expect(P('یه لاته بیرون‌بر').orderType).toBe('takeaway'); expect(P('دو تا لاته بیرونبر').orderType).toBe('takeaway'); });
  it('delivery with customer name', () => {
    const r = P('سفارش ارسالی برای آقای کریمی دو تا لاته');
    expect(r.orderType).toBe('delivery'); expect(r.orderCustomer?.name).toBe('کریمی'); expect(r.items.length).toBe(1);
  });
  it('status of last takeaway', () => {
    const r = P('وضعیت سفارش بیرون بر آخر');
    expect(r.intent).toBe('status'); expect(r.target?.id).toBe(502);
  });
  it('open delivery orders list (single → target)', () => {
    const r = P('سفارشای ارسالی باز');
    expect(r.orderType).toBe('delivery'); expect(r.target?.id ?? r.listOrders?.[0]?.id).toBe(601);
  });
  it('several takeaways → list plan', () => {
    const r = P('وضعیت سفارشای بیرون بر');
    expect(r.listOrders?.length).toBe(2);
    const plan = buildPlan(r, { orders, can: {} });
    expect(plan.readOnly).toBe(true); expect(plan.lines.length).toBe(2);
  });
  it('by customer name', () => {
    expect(P('وضعیت بیرون بر برای احمدی').target?.id).toBe(501);
  });
  it('add items to last takeaway / pay a takeaway', () => {
    expect(P('یه لاته به بیرون بر آخر اضافه کن').target?.id).toBe(502);
    expect(P('بیرون بر سارا پرداخت شد').target?.id ?? P('بیرون بر برای سارا پرداخت شد').target?.id).toBe(502);
  });
  it('"ارسال برای آماده‌سازی" is not delivery', () => {
    expect(P('میز چهار ارسال برای آماده سازی').orderType).toBeNull();
  });
});

describe('dialog for takeaway / delivery', () => {
  const ctx = { ...fixture, tables, orders, askCustomer: false, urls: { create: '/c' }, can: { create: true } };
  const mk = () => createDialog({ nlu, getCtx: () => ctx, lookupCustomers: async () => [], settings: {} });
  it('takeaway: no table question, customer asked (skippable)', async () => {
    const dm = mk();
    let r = await dm.handle('یه لاته بیرون بر', { meta: {} });
    let g = 0; while (r.ask && r.ask.kind !== 'customer' && g++ < 4) r = await dm.handle('', { meta: {}, choice: r.ask.chips?.[0]?.value });
    expect(r.ask?.kind).toBe('customer');
    r = await dm.handle('', { meta: {}, choice: 'skip' });
    expect(r.ask).toBeFalsy();
    expect(r.cmd.orderType).toBe('takeaway');
  });
  it('delivery: asks address, plan posts type + address', async () => {
    const dm = mk();
    let r = await dm.handle('سفارش ارسالی برای آقای کریمی یه لاته', { meta: {} });
    let g = 0; while (r.ask && r.ask.kind !== 'text' && g++ < 5) r = await dm.handle('', { meta: {}, choice: r.ask.chips?.[0]?.value });
    expect(r.ask?.kind).toBe('text');
    r = await dm.handle('خیابان ولیعصر کوچه دوم پلاک ده', { meta: {} });
    expect(r.cmd.address).toContain('ولیعصر');
    expect(r.cmd.customer?.name).toContain('کریمی');
    const plan = buildPlan(r.cmd, ctx);
    expect(plan.kind).toBe('create'); expect(plan.orderType).toBe('delivery');
    const axios = (await import('axios')).default;
    await plan.run({ ...ctx, orders: [] });
    const body = axios.post.mock.calls.at(-1)[1];
    expect(body).toMatchObject({ type: 'delivery', table_id: null, table_number: null });
    expect(body.address).toContain('ولیعصر');
  });
  it('table question offers takeaway / delivery chips', async () => {
    const dm = mk();
    const r = await dm.handle('یه لاته', { meta: {} });
    if (r.ask?.kind === 'table') expect(r.ask.chips.some((c) => c.value?.orderType === 'takeaway')).toBe(true);
  });
});