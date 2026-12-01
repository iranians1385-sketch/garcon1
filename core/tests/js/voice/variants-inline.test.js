import { describe, it, expect } from 'vitest';
import fixture from './fixtures/venue4-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { itemSummary } from '../../../resources/js/voice/executor.js';
globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
const nlu = createNlu(fixture);
const P = (s) => nlu.parse(s, { orders: [] });

describe('variants & add-ons said inline (real venue-4 menu: رگولار 50 عربیکا)', () => {
  it.each([
    ['میز دو یک دونه رگولار باز سیروپ کارامل', { 81: 0 }], // real log: «با» misheard «باز»
    ['میز دو یک رگولار با سیروپ کارامل', { 81: 0 }],
    ['میز دو رگولار بزرگ کارامل', { 80: 0, 81: 0 }],
    ['میز دو یه رگولار بزرگ سرد با سیروپ وانیل', { 80: 0, 81: 1, 82: 1 }],
    ['میز دو رگولار سیروپ فندق سایز بزرگ', { 80: 0, 81: 2 }],
    ['میز دو دوتا رگولار آیس', { 82: 1 }],
  ])('%s', (s, picks) => {
    const r = P(s);
    expect(r.items.length).toBe(1);
    expect(r.items[0].menuId).toBe(359);
    Object.entries(picks).forEach(([g, i]) => expect(r.items[0].picks[g]).toBe(i));
    expect(r.unknown).toEqual([]);
  });
  it('group title alone does not pick «بدون سیروپ»', () => {
    const r = P('میز دو رگولار سیروپ');
    expect(r.items[0].picks['81']).not.toBe(5);
  });
  it('two items with «و» stay two items', () => {
    const r = P('میز دو یه رگولار و یه کارامل');
    expect(r.items.map((i) => i.menuId)).toContain(283);
  });
});

describe('answers to the variant question', () => {
  const item = P('میز دو یک رگولار').items[0];
  it.each([
    ['80', 'بزرگه', 0], ['80', 'اولی', 0], ['80', 'دومی', 1], ['80', 'کوچیک', 1],
    ['81', 'کارامل', 0], ['81', 'سیروپ وانیل', 1], ['81', 'فندقی', 2], ['81', 'بدون سیروپ', 5], ['81', 'هیچی', 5], ['81', 'سه', 2],
    ['82', 'آیس', 1], ['82', 'سرد باشه', 1],
  ])('group %s: «%s» → %i', (g, a, idx) => expect(nlu.answerGroup(item, g, a)).toBe(idx));
});

describe('grammar', () => {
  it('has option words and spoken digits from labels', () => {
    const g = nlu.grammarWords();
    ['رگولار', 'بزرگ', 'کارامل', 'آیس', 'سیروپ', 'پنجاه', 'دویست'].forEach((w) => expect(g).toContain(w));
  });
});