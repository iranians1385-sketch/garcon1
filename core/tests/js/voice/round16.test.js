import { describe, it, expect, vi, beforeEach } from 'vitest';
import fixture from './fixtures/gozar-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { createDialog } from '../../../resources/js/voice/dialog.js';

globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
globalThis.route = (n, p) => `/r/${n}/${Object.values(p || {}).join('/')}`;
vi.mock('axios', () => ({ default: { post: vi.fn(), get: vi.fn() } }));

const menu = JSON.parse(JSON.stringify(fixture.menu));
const journeys = { 'on-table': { payment_modes: { on_table: { steps: [{ step_key: 'awaiting_payment', title: 'در انتظار پرداخت' }, { step_key: 'preparing', title: 'در حال آماده‌سازی' }, { step_key: 'ready', title: 'آماده' }, { step_key: 'completed', title: 'تحویل' }] } } } };
const unpaid = { id: 600, type: 'on-table', status: 'awaiting_payment', status_label: 'در انتظار پرداخت', payment_mode: 'on_table', table_number: 4, table_id: 4, created_at: '2026-10-16T10:00:00', price: 300000, collectible: 300000, customer_name: 'بدون اطلاعات مشتری', items: [{ id: 1, menu_id: 197, quantity: 1 }], routes: {} };
const croissantOrder = { id: 700, type: 'on-table', status: 'preparing', status_label: 'در حال آماده‌سازی', payment_mode: 'on_table', table_number: 2, table_id: 2, created_at: '2026-10-16T11:00:00', price: 100000, collectible: 100000, customer_name: 'بدون اطلاعات مشتری', items: [{ id: 9, menu_id: 185, quantity: 1 }], routes: {} };
const urls = { create: '/c', update: '/u/__ID__', delete: '/d/__ID__', status: '/s/__ID__/__STATUS__', resolve_call: '/rc/__ID__' };
const can = { create: true, edit: true, status: true, delete: true, payment: true };
let ctx;
const nlu = createNlu({ menu, tables: fixture.tables });
const mk = (extra = {}) => createDialog({ nlu, getCtx: () => ctx, lookupCustomers: vi.fn(async () => []), settings: { askCustomer: false, ...extra } });

beforeEach(() => { ctx = { orders: [unpaid], tables: fixture.tables, menu, order_journeys: journeys, urls, can, waiter_calls: [] }; });

describe('round 16: conversation focus (smart target)', () => {
  it('the next item sentence inherits the last table — no more «برای کدام میز؟»', async () => {
    const dm = mk();
    let r = await dm.handle('میز شش دو تا اسپرسو');
    expect(r.ready).toBe(true);
    expect(r.cmd.table.number).toBe(6);
    r = await dm.handle('یه اسپرسو دیگه');
    expect(r.ready).toBe(true);
    expect(r.cmd.table?.number).toBe(6);
  });
  it('«پرداخت شد» right after a table command asks the method, not the table', async () => {
    const dm = mk();
    let r = await dm.handle('میز چهار دو تا اسپرسو');
    expect(r.ready).toBe(true);
    expect(r.cmd.target?.id).toBe(600);
    r = await dm.handle('پرداخت شد');
    expect(r.ask?.kind).toBe('method');
    expect(r.ask.prompt).toMatch(/۳۰۰/);
  });
  it('focus never overrides an explicit takeaway/delivery order', async () => {
    const dm = mk();
    await dm.handle('میز شش دو تا اسپرسو');
    const r = await dm.handle('یه اسپرسو بیرون بر');
    expect(r.cmd.orderType).toBe('takeaway');
    expect(r.cmd.table?.number ?? null).toBeFalsy();
  });
});

describe('round 16: recoverable fragments (never a dead «متوجه نشدم»)', () => {
  it('«میز چهار» and «سفارش میز چهار» alone read the status', async () => {
    const dm = mk();
    let r = await dm.handle('میز چهار');
    expect(r.cmd.intent).toBe('status');
    expect(r.cmd.target?.id).toBe(600);
    expect(r.ready).toBe(true);
    r = await dm.handle('سفارش میز چهار');
    expect(r.cmd.intent).toBe('status');
    expect(r.cmd.target?.id).toBe(600);
  });
  it('«یه‌دونه» with focus asks which item; the answer fills it', async () => {
    const dm = mk();
    await dm.handle('میز شش دو تا اسپرسو');
    let r = await dm.handle('یه‌دونه');
    expect(r.ask?.kind).toBe('items');
    expect(r.ask.chips.length).toBeGreaterThan(0);
    expect(r.ask.chips[0].label).toBe('اسپرسو'); // the item already on the focused order comes first
    r = await dm.handle('اسپرسو');
    expect(r.ready).toBe(true);
    expect(r.cmd.items[0].menuId).toBe(197);
    expect(r.cmd.table?.number).toBe(6);
  });
  it('«یه‌دونه» without focus stays unknown (nothing to guess from)', async () => {
    const dm = mk();
    const r = await dm.handle('یه‌دونه');
    expect(r.unknown).toBe(true);
  });
  it('a stray «تایید» is answered softly, not an error', async () => {
    const dm = mk();
    const r = await dm.handle('تایید');
    expect(r.soft).toBe(true);
    expect(r.reply).toContain('تایید');
  });
  it('«مرحله» with focus moves the unpaid order to the payment step', async () => {
    const dm = mk();
    await dm.handle('میز چهار دو تا اسپرسو');
    const r = await dm.handle('مرحله');
    expect(r.cmd.intent).toBe('pay');
    expect(r.note).toContain('پرداخت');
  });
  it('«میز چهار» stays an ANSWER while the dialog asks for a table', async () => {
    const dm = mk();
    const r = await dm.handle('یه اسپرسو اضافه کن'); // asks «کدام میز؟»
    expect(r.ask?.kind).toBe('table');
    const r2 = await dm.handle('میز چهار');
    expect(r2.ready).toBe(true);
    expect(r2.cmd.table?.number).toBe(4);
    expect(r2.cmd.items?.[0]?.menuId).toBeTruthy();
  });
});

describe('round 16: payment ease', () => {
  it('«مثل قبل» reuses the last method and the last-used chip goes first', async () => {
    const dm = mk();
    let r = await dm.handle('میز چهار پرداخت شد');
    expect(r.ask?.kind).toBe('method');
    r = await dm.handle('با کارت');
    expect(r.ready).toBe(true);
    expect(r.cmd.tenders).toEqual([{ method: 'pos', amount: 300000 }]);
    r = await dm.handle('میز چهار پرداخت شد');
    expect(r.ask?.kind).toBe('method');
    expect(r.ask.chips[0].value).toBe('pos');
    expect(r.ask.chips[0].label).toContain('همون قبلی');
    r = await dm.handle('همون');
    expect(r.ready).toBe(true);
    expect(r.cmd.tenders).toEqual([{ method: 'pos', amount: 300000 }]);
  });
});

describe('round 16: item family ranking', () => {
  it('a croissant already ordered at the table is suggested first — still asked', async () => {
    ctx.orders = [unpaid, croissantOrder];
    const dm = mk();
    const r = await dm.handle('میز دو یه کروسان');
    expect(r.ask?.kind).toBe('item');
    expect(r.ask.chips[0].label).toBe('کروسان کره‌ای');
    expect(r.ask.prompt).toContain('شاید');
    // the voice answer picks the suggestion by name
    const r2 = await dm.handle('کره‌ای');
    expect(r2.ready).toBe(true);
    expect(r2.cmd.items[0].menuId).toBe(185);
  });
});
