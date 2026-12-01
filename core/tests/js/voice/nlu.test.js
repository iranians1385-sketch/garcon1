import { describe, it, expect } from 'vitest';
import fixture from './fixtures/gozar-menu.json';
import { createNlu, isStandaloneConfirmation, commandGuard } from '../../../resources/js/voice/nlu.js';
import { normalizeFa, parseDigitSequenceAt, parseNumberAt, tokenize } from '../../../resources/js/voice/text.js';

const orders = [
  { id: 501, type: 'on-table', status: 'confirmed', table_number: 4, table_id: 4, created_at: '2026-10-16T10:00:00', items: [] },
  { id: 502, type: 'on-table', status: 'pending', table_number: 3, table_id: null, created_at: '2026-10-16T10:05:00', items: [] },
  { id: 503, type: 'on-table', status: 'confirmed', table_number: 5, table_id: 5, created_at: '2026-10-16T10:06:00', items: [] },
  { id: 504, type: 'on-table', status: 'pending', table_number: null, table_id: 7, created_at: '2026-10-16T10:07:00', items: [] },
];
const nlu = createNlu(fixture);
const parse = (t, ctx = {}) => nlu.parse(t, { orders, ...ctx });
const names = (r) => r.items.map((i) => `${i.qty}×${normalizeFa(i.name)}`);

describe('normalization', () => {
  it('folds Arabic letters, digits, ZWNJ, tatweel, diacritics', () => {
    expect(normalizeFa('مي‌خوام ٢ تا لاتــه')).toBe('می خوام 2 تا لاته');
    expect(normalizeFa('۴تا كيك')).toBe('4 تا کیک');
    expect(normalizeFa('اَفـــــرا')).toBe('افرا');
    expect(normalizeFa('آیس لاته')).toBe('ایس لاته');
  });

  it('rejects casual speech before it is treated like a command', () => {
    expect(commandGuard('سلام خوبی؟', { menu: fixture, tables: [] }).isCommand).toBe(false);
    expect(commandGuard('برای میز چهار دو تا لاته اضافه کن', { menu: fixture, tables: [] }).isCommand).toBe(true);
    expect(commandGuard('آره', { menu: fixture, tables: [] }).isCommand).toBe(false);
  });

  describe('standalone confirmation', () => {
    it.each(['آره', 'تایید', 'باشه', 'ثبت کن'])('accepts the isolated response «%s»', (text) => {
      expect(isStandaloneConfirmation(text)).toBe(true);
    });

    it.each(['سایز بزرگ باشه', 'نوشیدنی سرد باشه', 'برای میز پنج تایید کن'])('does not confirm an embedded response in «%s»', (text) => {
      expect(isStandaloneConfirmation(text)).toBe(false);
    });
  });
});

describe('numbers', () => {
  const n = (s) => parseNumberAt(tokenize(s), 0);
  it.each([
    ['یه', 1], ['یک', 1], ['دوتا', 2], ['دو تا', 2], ['سه‌تا', 3], ['چهار', 4], ['۵', 5], ['٦', 6], ['شیش', 6],
    ['ده', 10], ['دوازده', 12], ['بیست و پنج', 25], ['صد و بیست و سه', 123], ['یه دونه', 1], ['۲ عدد', 2], ['پونزده', 15],
  ])('%s → %i', (s, v) => { expect(n(s).value).toBe(v); });
  it('ordinals', () => { expect(n('چهارم')).toMatchObject({ value: 4, ordinal: true }); expect(n('سوم').value).toBe(3); });
  it.each([
    ['پنج صفر شش', 506],
    ['دو صفر یک', 201],
    ['۴ ۰ ۲', 402],
  ])('digit-by-digit order number «%s» → %i', (s, value) => {
    expect(parseDigitSequenceAt(tokenize(s), 0).value).toBe(value);
  });
});

describe('add items to a table', () => {
  it.each([
    ['برای میز چهار دو تا لاته اضافه کن', 4, ['2×لاته']],
    ['میز ۴ دوتا لاته', 4, ['2×لاته']],
    ['دو تا لاته برای میز 4 بزن', 4, ['2×لاته']],
    ['میز چهار یه اسپرسو و دو تا کاپوچینو', 4, ['1×اسپرسو', '2×کاپوچینو']],
    ['میز پنج سه تا آمریکانو اضافه کن', 5, ['3×آمریکانو']],
    ['واسه میز شماره پنج یک موکا و یک کورتادو ثبت کن', 5, ['1×موکا', '1×کورتادو']],
    ['میز چهارم دو تا آیس لاته', 4, ['2×آیس لاته']],
    ['میز سه یه کروسان شکلاتی بیار', 3, ['1×کروسان شکلاتی']],
    ['میز سه لاته دو تا', 3, ['2×لاته']],
    ['میز ۴ دوتا اسپرسو یه چیزکیک سن سباستین شکلاتی', 4, ['2×اسپرسو', '1×چیزکیک سن سباستیــــن شکلاتی'.replace('ــــ', 'ـــ')]],
  ])('%s', (text, table, expected) => {
    const r = parse(text);
    expect(r.intent).toBe('add_items');
    expect(r.table.number).toBe(table);
    expect(names(r)).toEqual(expected.map((e) => e.replace(/×(.*)$/, (m, n) => `×${normalizeFa(n)}`)));
  });

  it('table by name', () => {
    const r = parse('برای سوشال دو تا موهیتو');
    expect(r.table.table.id).toBe(7);
    expect(r.target.id).toBe(504);
    expect(names(r)).toEqual(['2×موهیتو']);
  });

  it('spelling / STT variants still match', () => {
    expect(normalizeFa(parse('میز ۴ یه اکسپرسو').items[0].name)).toBe('اسپرسو');
    expect(normalizeFa(parse('میز ۴ دو تا کاپوچینو').items[0].name)).toBe('کاپوچینو');
    expect(normalizeFa(parse('میز ۴ یک امریکانو').items[0].name)).toBe('امریکانو');
    expect(normalizeFa(parse('میز ۴ یه لیموناد').items[0].name)).toBe('لیموناد');
  });

  it('targets the active order on that table', () => {
    expect(parse('میز چهار دو تا لاته').target.id).toBe(501);
    const free = parse('میز شش یه لاته');
    expect(free.target).toBeNull();
    expect(free.issues).not.toContain('no_target'); // a new order will be created
  });

  it('ambiguous partial name yields a pick list', () => {
    const r = parse('میز ۴ یه ماچا');
    expect(r.items[0].ambiguous).toBe(true);
    expect(r.items[0].candidates.length).toBeGreaterThan(1);
    expect(r.issues).toContain('ambiguous_item');
  });

  it('picks variant options spoken after the item', () => {
    const r = parse('میز ۴ یه ماچا لاته شیر گیاهی بادام');
    const it0 = r.items[0];
    expect(normalizeFa(it0.name)).toBe('ماچا لاته');
    expect(it0.variantLabel).toContain('بادام');
    const d = parse('میز ۴ یه ماچا لاته').items[0];
    // additive pricing (like the panel): no combo id, defaults in variant_text, complete
    expect(d.variantId).toBe(null);
    expect(d.variantLabel).toContain('شیر لبنی');
    expect(d.complete).toBe(true);
  });

  it('add and send in one go', () => {
    const r = parse('میز چهار دو تا لاته اضافه کن و بفرست آشپزخانه');
    expect(r.intent).toBe('add_items');
    expect(r.thenSend).toBe(true);
  });
});

describe('current order context', () => {
  it.each([
    'یک اسپرسو به این سفارش اضافه کن',
    'یه اسپرسو اضافه کن',
    'به همین سفارش یه اسپرسو بزن',
  ])('%s', (text) => {
    const r = parse(text, { currentOrderId: 503 });
    expect(r.intent).toBe('add_items');
    expect(r.target.id).toBe(503);
    expect(names(r)).toEqual(['1×اسپرسو']);
  });
  it('flags missing context', () => {
    const r = parse('یک اسپرسو به این سفارش اضافه کن');
    expect(r.issues).toContain('no_target');
  });
});

describe('send to preparation', () => {
  it.each([
    ['سفارش میز سه رو بفرست برای آماده‌سازی', 502],
    ['سفارش میز سه رو بفرست برای آماده سازی', 502],
    ['میز سه رو بفرست آشپزخونه', 502],
    ['میز ۳ تایید کن', 502],
    ['سفارش میز چهار رو بفرست بار', 501],
    ['این سفارش رو بفرست', 503],
  ])('%s', (text, id) => {
    const r = parse(text, { currentOrderId: 503 });
    expect(r.intent).toBe('send_prep');
    expect(r.target.id).toBe(id);
    expect(r.items).toHaveLength(0);
  });
});

describe('status', () => {
  it.each([
    ['وضعیت سفارش میز پنج رو بگو', 503],
    ['سفارش میز ۵ چی شد', 503],
    ['میز پنج کجای کاره', 503],
    ['وضعیت میز چهار', 501],
    ['سفارش شماره 502 در چه حاله', 502],
    ['وضعیت این سفارش', 503],
  ])('%s', (text, id) => {
    const r = parse(text, { currentOrderId: 503 });
    expect(r.intent).toBe('status');
    expect(r.mutating).toBe(false);
    expect(r.target.id).toBe(id);
  });

  it.each(['وضعیت میز ها رو بیاره', 'وضعیت میزها', 'وضعیت همه میزهای باز'])('%s lists open table orders instead of using the current table', (text) => {
    const r = nlu.parse(text, { currentOrderId: 501, orders });
    expect(r.intent).toBe('status');
    expect(r.allTables).toBe(true);
    expect(r.target).toBeNull();
    expect(r.listOrders.map((o) => o.id)).toEqual([504, 503, 502, 501]);
    expect(r.unknown).toEqual([]);
  });

  it('uses an explicit order number as the source when moving it to one named destination table', () => {
    const r = nlu.parse('سفارش شماره 503 رو ببر میز چهار', { orders });
    expect(r.intent).toBe('move_table');
    expect(r.target.id).toBe(503);
    expect(r.targetSource).toBe('order_id');
    expect(r.slots.toTable.number).toBe(4);
  });

  it('parses a spoken order ID digit by digit after «شماره»', () => {
    const r = nlu.parse('وضعیت سفارش شماره پنج صفر سه', { orders });
    expect(r.intent).toBe('status');
    expect(r.orderId).toBe(503);
    expect(r.target.id).toBe(503);
  });

  it('uses the focused order when the utterance names only a destination table', () => {
    const r = nlu.parse('ببر میز پنج', { orders, currentOrderId: 501 });
    expect(r.intent).toBe('move_table');
    expect(r.target.id).toBe(501);
    expect(r.slots.toTable.number).toBe(5);
  });
});

describe('other intents', () => {
  it('next step', () => { expect(parse('میز پنج رو ببر مرحله بعد').intent).toBe('next_step'); });
  it('ready', () => { expect(parse('سفارش میز چهار آماده شد').intent).toBe('mark_ready'); });
  it('complete', () => { expect(parse('میز چهار تحویل شد').intent).toBe('complete'); });
  it('remove item', () => {
    const r = parse('یه لاته از میز چهار حذف کن');
    expect(r.intent).toBe('remove_items');
    expect(names(r)).toEqual(['1×لاته']);
  });
  it('cancel order is recognised (and refused by the executor)', () => { expect(parse('سفارش میز چهار رو لغو کن').intent).toBe('cancel_order'); });
  it('gibberish is unknown', () => {
    const r = parse('هوا امروز خیلی خوبه');
    expect(r.intent).toBe('unknown');
  });
  it('grammar words include menu, tables and commands', () => {
    const w = nlu.grammarWords();
    expect(w).toEqual(expect.arrayContaining(['لاته', 'میز', 'اضافه', 'چهار', 'آماده‌سازی', 'سوشال']));
  });
});