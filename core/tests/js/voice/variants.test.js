import { describe, it, expect } from 'vitest';
import fixture from './fixtures/gozar-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { resolveConfig, linePayload } from '../../../resources/js/voice/variants.js';
import { normalizeFa } from '../../../resources/js/voice/text.js';

// Same rows the E2E test inserts temporarily: a required size group (no default) + add-ons on لاته (280)
const clone = JSON.parse(JSON.stringify(fixture));
const latte = clone.menu.find((m) => m.id === 280);
latte.variant_options.push({ id: 9001, title: 'سایز', options: ['کوچک', 'بزرگ'], option_prices: [0, 30000], default_option_index: null, position: 99 });
latte.extra_groups = [{ id: 7001, title: 'افزودنی', position: 0 }];
latte.extras = [
  { id: 8001, extra_group_id: 7001, title: 'شات اضافه', price: 40000, active: 1 },
  { id: 8002, extra_group_id: 7001, title: 'بدون شکر', price: 0, active: 1 },
];
const orders = [
  { id: 501, type: 'on-table', status: 'confirmed', table_number: 4, table_id: 4, created_at: '2026-10-16T10:00:00', items: [] },
];
const nlu = createNlu(clone);
const parse = (t, ctx = {}) => nlu.parse(t, { orders, ...ctx });
const N = normalizeFa;

describe('variant/add-on parsing', () => {
  it('«دو تا لاته بزرگ با شیر بادام»', () => {
    const r = parse('میز چهار دو تا لاته بزرگ با شیر بادام');
    expect(r.items).toHaveLength(1);
    const it0 = r.items[0];
    expect(it0.qty).toBe(2);
    expect(it0.picks['9001']).toBe(1);
    expect(it0.picks['63']).toBe(2); // شیر گیاهی بادام
    expect(it0.complete).toBe(true);
    expect(it0.variantId).toBe(null);
    expect(it0.variantLabel).toContain('سایز: بزرگ');
    expect(it0.unitPrice).toBe(245000 + 30000 + 45000); // size + almond-milk delta
  });

  it('missing required size is asked (never guessed)', () => {
    const r = parse('میز چهار یه لاته');
    expect(r.items[0].complete).toBe(false);
    expect(r.items[0].needsChoice).toEqual(['9001']);
    expect(r.issues).toContain('needs_choice');
  });

  it('add-ons: «با شات اضافه» and «بدون شکر»', () => {
    const it0 = parse('میز چهار یه لاته کوچک با شات اضافه بدون شکر').items[0];
    expect(it0.extraIds.sort()).toEqual([8001, 8002]);
    expect(it0.unitPrice).toBe(245000 + 40000);
    expect(it0.complete).toBe(true);
  });

  it('«بدون شکر» does not pick «بدون سیروپ» and «بدون سیروپ» picks the option', () => {
    const a = parse('میز چهار یه لاته کوچک بدون شکر').items[0];
    expect(a.picks['45']).toBe(undefined);
    const b = parse('میز چهار یه لاته کوچک بدون سیروپ').items[0];
    expect(b.picks['45']).toBe(5);
    expect(b.extraIds).toEqual([]);
  });

  it('multiple items with different variants in one sentence', () => {
    const r = parse('میز چهار دو تا لاته بزرگ با شیر بادام و یه لاته کوچک و سه تا اسپرسو');
    expect(r.items.map((i) => `${i.qty}×${N(i.name)}`)).toEqual(['2×لاته', '1×لاته', '3×اسپرسو']);
    expect(r.items[0].picks['9001']).toBe(1);
    expect(r.items[1].picks['9001']).toBe(0);
    expect(r.items[1].picks['63']).toBe(undefined);
    expect(r.items[2].variantId).toBe(348);
  });

  it('attributes after «و» attach to the previous item when they are not a menu item', () => {
    const r = parse('میز چهار یه لاته بزرگ و شیر بادام');
    expect(r.items).toHaveLength(1);
    expect(r.items[0].picks['63']).toBe(2);
  });

  it('numbers inside option labels («هفتاد روبوستا») are not quantities', () => {
    const r = parse('میز چهار یه لاته بزرگ هشتاد عربیکا');
    expect(r.items).toHaveLength(1);
    expect(r.items[0].qty).toBe(1);
    expect(r.items[0].picks['57']).toBe(2);
    expect(r.items[0].unitPrice).toBe(245000 + 30000 + 55000);
  });

  it('a generic word only («با شیر») leaves the group ambiguous → asked', () => {
    const it0 = parse('میز چهار یه ماچا لاته با شیر').items[0];
    expect(it0.needsChoice).toContain('84');
    expect(it0.complete).toBe(false);
  });

  it('ambiguous option («عربیکا» = 50 or 80) is asked', () => {
    const it0 = parse('میز چهار یه لاته بزرگ عربیکا').items[0];
    expect(it0.needsChoice).toContain('57');
  });

  it('voice follow-up answers', () => {
    const it0 = parse('میز چهار یه لاته').items[0];
    expect(nlu.answerGroup(it0, '9001', 'بزرگ')).toBe(1);
    expect(nlu.answerGroup(it0, '9001', 'کوچیک')).toBe(0);
    expect(nlu.answerGroup(it0, '9001', 'نمیدونم')).toBe(null);
    nlu.configure(it0, { picks: { ...it0.picks, 9001: 1 } });
    expect(it0.complete).toBe(true);
    expect(nlu.answerGroup(it0, '9001', 'کوچیک')).toBe(0); // selected/defaulted groups remain changeable by voice
    expect(nlu.groupGrammar(it0, '9001')).toContain('بزرگ');
  });

  it('grammar contains group titles, options and add-on names but not «سریع»', () => {
    const g = nlu.grammarWords();
    ['سایز', 'بزرگ', 'شات', 'شکر', 'بادام', 'روبوستا'].forEach((w) => expect(g).toContain(w));
    expect(g).not.toContain('سریع');
  });
});

describe('panel-identical payload', () => {
  it('combo menu (اسپرسو) sends combo id + variant_text + unit_price', () => {
    const m = clone.menu.find((x) => x.id === 197);
    const c = resolveConfig(m, { picks: { 31: 2 } });
    const p = linePayload(197, 2, c);
    expect(p.variants).toBe(350);
    expect(p.variant_text).toBe('لاین قهوه: ۸۰ عربیکا');
    expect(p.extras).toEqual([]);
    expect(p.quantity).toBe(2);
    expect(p.unit_price).toBe(c.basePrice);
  });
  it('additive menu with extras', () => {
    const c = resolveConfig(latte, { picks: { 9001: 1 }, extras: [8001] });
    expect(linePayload(280, 1, c)).toEqual({
      menu_id: 280, quantity: 1, extras: [8001], variants: null,
      // same Object.entries(selectedRadio) order as QuickOrderModal.selectedVariantText
      variant_text: 'سیروپ: بدون سیروپ، لاین قهوه: 70 روبوستا، نوع شیر: شیر لبنی، سایز: بزرگ', unit_price: 245000 + 30000 + 40000,
    });
  });
  it('extra group max is honoured when provided', () => {
    const m = JSON.parse(JSON.stringify(latte)); m.extra_groups[0].max_select = 1;
    expect(resolveConfig(m, { picks: { 9001: 0 }, extras: [8001, 8002] }).complete).toBe(false);
  });
});

describe('tables & quantities', () => {
  const tables = Array.from({ length: 20 }, (_, i) => ({ id: 100 + i, label: `میز ${i + 1}` }));
  const t = createNlu({ menu: clone.menu, tables });
  const p = (s) => t.parse(s, { orders: [] });
  it('the measured failure «سفارش می سریع بفرست برای آماده‌سازی» → table 3 (flagged)', () => {
    const r = p('سفارش می سریع بفرست برای آماده‌سازی');
    expect(r.table.number).toBe(3);
    expect(r.intent).toBe('send_prep');
    expect(r.issues).toContain('table_uncertain');
  });
  it.each(Array.from({ length: 20 }, (_, i) => i + 1))('table %i spoken', (n) => {
    const words = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه', 'ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پونزده', 'شونزده', 'هفده', 'هجده', 'نوزده', 'بیست'];
    const r = p(`میز ${words[n]} دو تا اسپرسو`);
    expect(r.table.number).toBe(n);
    expect(r.items[0].qty).toBe(2);
  });
  it.each([[1, 'یه'], [2, 'دو تا'], [3, 'سه تا'], [4, 'چهار تا'], [5, 'پنج تا'], [6, 'شیش تا'], [7, 'هفت تا'], [8, 'هشت تا'], [9, 'نه تا'], [10, 'ده تا']])('qty %i', (q, w) => {
    const r = p(`میز هفت ${w} اسپرسو`);
    expect(r.table.number).toBe(7);
    expect(r.items[0].qty).toBe(q);
  });
  it('glued and colloquial table words', () => {
    expect(p('میزسه دو تا اسپرسو').table.number).toBe(3);
    expect(p('میزه پنج یه اسپرسو').table.number).toBe(5);
  });
  it('non-existent table is snapped only when one confusable exists, and flagged', () => {
    const few = createNlu({ menu: clone.menu, tables: [{ id: 1, label: 'میز 1' }, { id: 3, label: 'میز 3' }, { id: 5, label: 'میز 5' }] });
    const r = few.parse('میز سی یه اسپرسو', { orders: [] });
    expect(r.table.number).toBe(3);
    expect(r.table.snapped).toBe(true);
    expect(r.issues).toContain('table_uncertain');
    const bad = few.parse('میز هشت یه اسپرسو', { orders: [] });
    expect(bad.table.invalid).toBe(true);
    expect(bad.issues).toContain('table_invalid');
  });
  it('tables of active orders are valid even without seating', () => {
    const none = createNlu({ menu: clone.menu, tables: [] });
    expect(none.parse('میز نه یه اسپرسو', { orders: [{ id: 1, type: 'on-table', table_number: 9 }] }).table.invalid).toBeFalsy();
    expect(none.parse('میز نه یه اسپرسو', { orders: [] }).table.number).toBe(9);
  });
  it('«می خوام» is not a table', () => {
    expect(p('می خوام دو تا اسپرسو').table).toBe(null);
  });
  it('unrealistic quantity is flagged', () => {
    const r = p('میز دو سی تا اسپرسو');
    expect(r.items[0].qty).toBe(3); // «سی» ≈ «سه»
    expect(r.issues).toContain('qty_uncertain');
    expect(p('برای میز هشت هشتاد اسپرسو اضافه').items[0].qty).toBe(8);
    expect(p('میز دو بیست و پنج تا اسپرسو').issues).toContain('qty_unusual');
  });
  it('real-audio transcripts where «میز» was lost (flagged, never silent)', () => {
    const a = p('برای سیزده سه\u200cتا اسپرسو اضافه کن');
    expect([a.table.number, a.items[0].qty]).toEqual([13, 3]);
    expect(a.issues).toContain('table_uncertain');
    expect(p('به چار دوتا لاته بزرگ با شیر بادام').table.number).toBe(4);
    const c = p('سفارش سرو بفرست برای آماده\u200cسازی');
    expect([c.intent, c.table.number]).toEqual(['send_prep', 3]);
    expect(p('یک اسپرسو به این سفارش اضافه کن').table).toBe(null);
    expect(p('برای دو تا لاته').table).toBe(null);
  });
  it('«میز شیش تا اسپرسو» (merged table+qty) → table 6, qty 6 flagged', () => {
    const r = p('برای میز شیش تا اسپرسو اضافه کن');
    expect(r.table.number).toBe(6);
    expect(r.items.map((i) => [N(i.name), i.qty])).toEqual([['اسپرسو', 6]]);
    expect(r.issues).toContain('qty_uncertain');
  });
  it('group-title words weigh less: «سیروپ کارامل» → کارامل, «بدون سیروپ» → بدون سیروپ', () => {
    expect(p('میز هفت یه آمریکانو آیس با سیروپ کارامل').items[0].picks).toMatchObject({ 52: 1, 56: 0 });
    expect(p('میز هفت یه آمریکانو بدون سیروپ').items[0].picks['56']).toBe(5);
  });
  it('hybrid: picks the intent-consistent hypothesis among grammar/free passes', () => {
    const best = t.chooseHypothesis([
      { text: 'بری میزی اسپرسو اضافه کن', source: 'grammar' },
      { text: 'برای میز یک یه اسپرسو اضافه کن', source: 'free' },
    ], { orders: [] });
    expect(best.source).toBe('free');
    expect(best.parsed.table.number).toBe(1);
    const same = t.chooseHypothesis([{ text: 'میز پنج دو تا اسپرسو' }, { text: 'میز پنج دو تا اسپرسو رو' }], { orders: [] });
    expect(same.parsed.table.number).toBe(5);
  });
});
