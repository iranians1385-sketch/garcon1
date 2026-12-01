import { describe, it, expect, vi, beforeEach } from 'vitest';
import axios from 'axios';
import fixture from './fixtures/gozar-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { applyActiveDraftCorrection, applyVoiceVariantEdit, createDialog } from '../../../resources/js/voice/dialog.js';
import { buildPlan } from '../../../resources/js/voice/executor.js';
import { parseAmountIn, parseDigitString, normalizeMobile, tokenize } from '../../../resources/js/voice/text.js';

globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
globalThis.route = (n, p) => `/r/${n}/${Object.values(p || {}).join('/')}`;
vi.mock('axios', () => ({ default: { post: vi.fn(), get: vi.fn() } }));
const menu = JSON.parse(JSON.stringify(fixture.menu));
const latte = menu.find((m) => m.id === 280);
latte.variant_options.push({ id: 176, title: 'سایز', options: ['کوچک', 'بزرگ'], option_prices: [0, 30000], default_option_index: null, position: 10 });
latte.variant_options.push({ id: 177, title: 'دما نوشیدنی', options: ['گرم (هات)', 'سرد (آیس)'], option_prices: [0, 0], default_option_index: 0, position: 11 });
latte.extra_groups = [{ id: 7001, title: 'افزودنی' }];
latte.extras = [{ id: 8001, extra_group_id: 7001, title: 'شات اضافه', price: 40000, active: 1 }, { id: 8002, extra_group_id: 7001, title: 'بدون شکر', price: 0, active: 1 }];
const journeys = { 'on-table': { payment_modes: { on_table: { steps: [{ step_key: 'awaiting_payment', title: 'در انتظار پرداخت' }, { step_key: 'preparing', title: 'در حال آماده‌سازی' }, { step_key: 'ready', title: 'آماده' }, { step_key: 'completed', title: 'تحویل' }] } } } };
const unpaid = { id: 600, type: 'on-table', status: 'awaiting_payment', status_label: 'در انتظار پرداخت', payment_mode: 'on_table', table_number: 4, table_id: 4, created_at: '2026-10-16T10:00:00', price: 300000, collectible: 300000, customer_name: 'بدون اطلاعات مشتری', items: [{ id: 1, menu_id: 197, quantity: 1 }], routes: {} };
const urls = { create: '/c', update: '/u/__ID__', delete: '/d/__ID__', status: '/s/__ID__/__STATUS__', resolve_call: '/rc/__ID__' };
const can = { create: true, edit: true, status: true, delete: true, payment: true };
let ctx;
const nlu = createNlu({ menu, tables: fixture.tables });
const lookupCustomers = vi.fn(async (q) => (q === '09121234567' ? [{ id: 9, name: 'رضا احمدی', phone: '09121234567' }] : []));
const mk = (extra = {}) => createDialog({ nlu, getCtx: () => ctx, lookupCustomers, settings: { askCustomer: true, ...extra } });

beforeEach(() => { ctx = { orders: [unpaid], tables: fixture.tables, order_journeys: journeys, urls, can, waiter_calls: [{ id: 31, table_no: 5 }] }; axios.post.mockReset(); });

describe('text helpers', () => {
  it('amounts and phone digits', () => {
    expect(parseAmountIn(tokenize('صد و بیست هزار تومن نقد')).value).toBe(120000);
    expect(parseAmountIn(tokenize('یک میلیون و دویست')).value).toBe(1200000);
    expect(normalizeMobile(parseDigitString(tokenize('صفر نهصد و دوازده یکصد و بیست و سه چهل و پنج شصت و هفت')))).toBe('09121234567');
    expect(normalizeMobile('9121234567')).toBe('09121234567');
  });
});

describe('dialog: new order with variant, customer lookup', () => {
  it('treats «سیروپ کارامل» as attributes of the current product, not as the menu item کارامل', () => {
    const voiceMenu = JSON.parse(JSON.stringify(fixture.menu));
    const regular = voiceMenu.find((m) => m.id === 359);
    regular.extra_groups = [{ id: 7100, title: 'افزودنی' }];
    regular.extras = [{ id: 8100, extra_group_id: 7100, title: 'شات اضافه', price: 25000, active: 1 }];
    const voiceNlu = createNlu({ menu: voiceMenu, tables: fixture.tables });
    const item = voiceNlu.itemFor(359, 1);
    const cmd = { intent: 'add_items', items: [item] };

    expect(applyVoiceVariantEdit(cmd, 'سیروپ کارامل', voiceNlu)).toMatchObject({ changed: true, itemIndex: 0 });
    expect(item.menuId).toBe(359);
    expect(item.picks['81']).toBe(0);

    expect(applyVoiceVariantEdit(cmd, 'سایز بزرگ، آیس، شات اضافه', voiceNlu)).toMatchObject({ changed: true, itemIndex: 0 });
    expect(item.picks['80']).toBe(0);
    expect(item.picks['82']).toBe(1);
    expect(item.extraIds).toEqual([8100]);
  });

  describe('contextual active-draft corrections', () => {
    it('changes table, size, syrup and temperature on the same draft', () => {
      const regular = nlu.itemFor(359, 1);
      const cmd = { intent: 'add_items', items: [regular], table: { number: 1, label: 'میز ۱' }, target: null };
      const r = applyActiveDraftCorrection(
        cmd,
        'سایز بزرگ باشه سیروپ کارامل باشه دما نوشیدنی سرد برای میز پنج میخوام',
        nlu,
        { orders: [], tables: fixture.tables },
      );
      expect(r.changed).toBe(true);
      expect(cmd.table.number).toBe(5);
      expect(cmd.items[0].picks).toMatchObject({ 80: 0, 81: 0, 82: 1 });
      expect(cmd.items[0].groups.find((g) => g.id === '80').missing).toBe(false);

      const unsafe = { intent: 'add_items', items: [nlu.itemFor(359, 1)], table: { number: 1 } };
      const originalPicks = { ...unsafe.items[0].picks };
      expect(applyActiveDraftCorrection(unsafe, 'سایز بزرگ واژه نامشخص برای میز پنج', nlu, { orders: [] }).changed).toBe(false);
      expect(unsafe.table.number).toBe(1);
      expect(unsafe.items[0].picks).toEqual(originalPicks);
    });

    it('updates quantity when the draft has one item and keeps an unknown correction unapplied', () => {
      const regular = nlu.itemFor(359, 1);
      const cmd = { intent: 'add_items', items: [regular] };
      expect(applyActiveDraftCorrection(cmd, 'نه دو تا', nlu, { orders: [] }).changed).toBe(true);
      expect(cmd.items[0].qty).toBe(2);
      const before = JSON.stringify(cmd.items[0].picks);
      expect(applyActiveDraftCorrection(cmd, 'سیروپ فلان', nlu, { orders: [] }).changed).toBe(false);
      expect(JSON.stringify(cmd.items[0].picks)).toBe(before);
    });
  });
  it('updates several variants of the current item from one spoken phrase', () => {
    const item = nlu.itemFor(280, 1);
    const cmd = { intent: 'add_items', items: [item] };
    const r = applyVoiceVariantEdit(cmd, 'لاته بزرگ سیروپ کارامل سرد', nlu);
    expect(r).toMatchObject({ changed: true, itemIndex: 0 });
    expect(item.picks['176']).toBe(1);
    expect(item.picks['45']).toBe(0);
    expect(item.picks['177']).toBe(1);
  });
  it('does not guess which repeated item to change when no product is named', () => {
    const cmd = { intent: 'add_items', items: [nlu.itemFor(280, 1), nlu.itemFor(280, 1)] };
    expect(applyVoiceVariantEdit(cmd, 'بزرگ', nlu)).toMatchObject({ changed: false, ambiguous: true });
    expect(cmd.items.every((item) => item.picks['176'] === undefined)).toBe(true);
  });
  it('asks size → optional extras → customer → loyalty match → ready; payload carries customer', async () => {
    const dm = mk();
    let r = await dm.handle('اِ... چیزه... سفارش لاته میز شش');
    expect(r.ask.kind).toBe('choice');
    expect(r.reply).toContain('سایز');
    r = await dm.handle('بزرگ');
    expect(r.ask.kind).toBe('extras');
    r = await dm.handle('شات اضافه');
    expect(r.ask.kind).toBe('customer');
    r = await dm.handle('صفر نهصد و دوازده یکصد و بیست و سه چهل و پنج شصت و هفت');
    expect(r.ask.kind).toBe('customer_pick');
    expect(r.reply).toContain('رضا احمدی');
    r = await dm.handle('آره');
    expect(r.ready).toBe(true);
    const plan = buildPlan(r.cmd, ctx);
    axios.post.mockResolvedValueOnce({ data: { success: true, order: { id: 1 } } });
    await plan.run(ctx);
    const body = axios.post.mock.calls[0][1];
    expect(body).toMatchObject({ customer_name: 'رضا احمدی', phone_number: '09121234567', table_number: 6 });
    expect(body.items[0].variant_text).toContain('سایز: بزرگ');
    expect(body.items[0].extras).toEqual([8001]);
    expect(body.items[0].unit_price).toBe(315000);
  });
  it('supports selecting several extras by chips and ending the optional question', async () => {
    const dm = mk({ askCustomer: false });
    let r = await dm.handle('میز شش یه لاته');
    expect(r.ask.kind).toBe('choice');
    r = await dm.handle('بزرگ');
    expect(r.ask.kind).toBe('extras');
    r = await dm.handle('', { choice: 'extra:8001' });
    expect(r.ask.kind).toBe('extras');
    r = await dm.handle('', { choice: 'extra:8002' });
    expect(r.ready).toBe(true);
    expect(r.cmd.items[0].extraIds).toEqual([8001, 8002]);
    expect(r.cmd.items[0].unitPrice).toBe(315000);
  });
  it('accepts «نه» as no optional extras', async () => {
    const dm = mk({ askCustomer: false });
    let r = await dm.handle('میز شش یه لاته');
    r = await dm.handle('بزرگ');
    expect(r.ask.kind).toBe('extras');
    r = await dm.handle('نه');
    expect(r.ready).toBe(true);
    expect(r.cmd.items[0].extraIds).toEqual([]);
  });
  it('«بدون مشتری» skips; chip taps work', async () => {
    const dm = mk();
    let r = await dm.handle('میز شش یه اسپرسو');
    expect(r.ask.kind).toBe('customer');
    r = await dm.handle('', { choice: 'skip' });
    expect(r.ready).toBe(true);
  });
  it('correction «نه میز پنج» and «نه سه تا» patch the command', async () => {
    const dm = mk({ askCustomer: false });
    let r = await dm.handle('میز شش دو تا اسپرسو');
    expect(r.ready).toBe(true);
    r = await dm.handle('نه میز پنج');
    expect(r.cmd.table.number).toBe(5);
    expect(r.cmd.items[0].qty).toBe(2);
    r = await dm.handle('نه سه تا');
    expect(r.cmd.items[0].qty).toBe(3);
  });
  it('unknown table asks with chips; «لغو» cancels', async () => {
    const dm = mk({ askCustomer: false });
    const r = await dm.handle('یه اسپرسو اضافه کن');
    expect(r.ask.kind).toBe('table');
    expect(r.ask.chips.length).toBeGreaterThan(0);
    const c = await dm.handle('لغو');
    expect(c.cancelled).toBe(true);
  });
});

describe('dialog: payment', () => {
  it('«میز چهار پرداخت شد» → method → card POS → plan posts tenders to the next step', async () => {
    const dm = mk();
    let r = await dm.handle('میز چهار پرداخت شد');
    expect(r.ask.kind).toBe('method');
    r = await dm.handle('با کارتخوان');
    expect(r.ready).toBe(true);
    const plan = buildPlan(r.cmd, ctx);
    axios.post.mockResolvedValueOnce({ data: { success: true } });
    await plan.run(ctx);
    expect(axios.post.mock.calls[0][0]).toContain('preparing');
    expect(axios.post.mock.calls[0][1]).toEqual({ tenders: [{ method: 'pos', amount: 300000 }] });
  });
  it('split «صد هزار نقد بقیه کارت به کارت» and «نصفش نقد نصفش کارت»', async () => {
    let dm = mk();
    let r = await dm.handle('میز چهار پرداخت شد صد هزار نقد بقیه کارت به کارت');
    expect(r.ready).toBe(true);
    expect(r.cmd.tenders).toEqual([{ method: 'cash', amount: 100000 }, { method: 'card_transfer', amount: 200000 }]);
    dm = mk();
    r = await dm.handle('میز چهار حساب کرد نصفش نقد نصفش کارت');
    expect(r.cmd.tenders).toEqual([{ method: 'cash', amount: 150000 }, { method: 'pos', amount: 150000 }]);
  });
  it('open account asks whose account', async () => {
    const dm = mk();
    let r = await dm.handle('میز چهار پرداخت شد نسیه');
    expect(r.ask.kind).toBe('open_account');
    r = await dm.handle('صفر نهصد و دوازده یکصد و بیست و سه چهل و پنج شصت و هفت');
    expect(r.ready).toBe(true);
    expect(r.cmd.openAccount).toMatchObject({ phone: '09121234567' });
  });
  it('«بفرست آماده‌سازی» on an unpaid order becomes a payment dialog first', async () => {
    const dm = mk();
    const r = await dm.handle('سفارش میز چهار رو بفرست برای آماده‌سازی');
    expect(r.cmd.intent).toBe('pay');
    expect(r.note).toContain('پرداخت');
  });
  it('mismatched amount is refused by the plan', () => {
    const cmd = { intent: 'pay', target: unpaid, tenders: [{ method: 'cash', amount: 1000 }], items: [] };
    expect(() => buildPlan(cmd, ctx)).toThrow(/برابر نیست/);
  });
});

describe('dialog: other panel actions', () => {
  it('resolves a spoken order number from the order prompt before treating it as a table number', async () => {
    const dm = mk();
    let r = await dm.handle('ببر میز پنج');
    expect(r.ask.slot).toBe('order');

    r = await dm.handle('شش صفر صفر');
    expect(r.ready).toBe(true);
    expect(r.cmd.target.id).toBe(600);
    expect(r.cmd.slots.toTable.number).toBe(5);
  });

  it('accepts an order selected from the order prompt chips', async () => {
    const dm = mk();
    let r = await dm.handle('ببر میز پنج');
    expect(r.ask.slot).toBe('order');

    r = await dm.handle('', { choice: { order: unpaid } });
    expect(r.ready).toBe(true);
    expect(r.cmd.target.id).toBe(600);
    expect(r.cmd.slots.toTable.number).toBe(5);
  });

  it('note, move table, customer on existing order, waiter call, cancel', async () => {
    let r = await mk().handle('یادداشت میز چهار بدون یخ');
    expect(r.ready).toBe(true);
    expect(r.cmd.slots.note).toContain('بدون یخ');
    r = await mk().handle('سفارش میز چهار رو ببر میز شش');
    expect(r.cmd.intent).toBe('move_table');
    expect(r.cmd.slots.toTable.number).toBe(6);
    axios.post.mockResolvedValue({ data: { success: true } });
    await buildPlan(r.cmd, ctx).run(ctx);
    expect(axios.post.mock.calls.at(-1)[1].table_number).toBe(6);
    r = await mk().handle('مشتری میز چهار شماره صفر نهصد و دوازده یکصد و بیست و سه چهل و پنج شصت و هفت');
    expect(r.ask.kind).toBe('customer_pick');
    r = await mk().handle('میز پنج رسیدگی شد');
    expect(r.cmd.intent).toBe('resolve_call');
    await buildPlan(r.cmd, ctx).run(ctx);
    expect(axios.post.mock.calls.at(-1)[0]).toBe('/rc/31');
    r = await mk().handle('سفارش میز چهار رو لغو کن');
    expect(r.cmd.intent).toBe('cancel_order');
    expect(buildPlan(r.cmd, ctx).danger).toBe(true);
  });
});

describe('dialog: payment safety (measured misrecognition «کارت»→«کرد»)', () => {
  it('half-heard split never becomes a full single payment', async () => {
    const dm = mk();
    const r = await dm.handle('میز چهار حساب کرد نصفش نقد نصفش کرد');
    expect(r.ready).toBeFalsy();
    expect(r.ask.kind).toBe('method');
    expect(r.cmd.tenders).toBeFalsy();
  });
  it('tapping a method in split mode pays the whole amount with it', async () => {
    const dm = mk();
    await dm.handle('میز چهار پرداخت شد نصفش نقد');
    const r = await dm.handle('', { choice: 'cash' });
    expect(r.cmd.tenders).toEqual([{ method: 'cash', amount: 300000 }]);
  });
  it('payment words are in the recognizer grammar', () => {
    const g = nlu.grammarWords();
    ['کارت', 'نقد', 'نصفش', 'بقیه', 'پوز', 'نسیه', 'هزار'].forEach((w) => expect(g).toContain(w));
  });
});

describe('payment amount guard', () => {
  it('refuses when the stored order total differs from the item total (server would reject)', () => {
    const o = { ...unpaid, price: 1260000, stored_price: 620000, collectible: 620000 };
    expect(() => buildPlan({ intent: 'pay', target: o, tenders: [{ method: 'cash', amount: 620000 }], items: [] }, { ...ctx, orders: [o] })).toThrow(/فرق دارد/);
  });
});
