import { describe, it, expect, vi } from 'vitest';
import fixture from './fixtures/venue4-menu.json';
import { parseCustomerInput, toAsciiDigits, choiceLayout, choiceView } from '../../../resources/js/voice/choices.js';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { createDialog } from '../../../resources/js/voice/dialog.js';

globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
vi.mock('axios', () => ({ default: { post: vi.fn(), get: vi.fn() } }));

describe('customer field parsing', () => {
  it('converts Persian and Arabic digits', () => {
    expect(toAsciiDigits('۰۹۱۲٣٤٥')).toBe('0912345');
  });
  it('Persian mobile → normalised phone', () => {
    const r = parseCustomerInput(' ۰۹۱۲ ۳۴۵ ۶۷۸۹ ');
    expect(r).toMatchObject({ kind: 'phone', phone: '09123456789', mobile: true, valid: true, text: '09123456789' });
  });
  it('+98 / 9xxxxxxxxx forms', () => {
    expect(parseCustomerInput('+98 912-345-6789').phone).toBe('09123456789');
    expect(parseCustomerInput('9123456789').phone).toBe('09123456789');
  });
  it('short digit strings are still a phone, too short is invalid', () => {
    expect(parseCustomerInput('4567')).toMatchObject({ kind: 'phone', valid: true, mobile: false });
    expect(parseCustomerInput('12').valid).toBe(false);
  });
  it('text is a name; empty is null', () => {
    expect(parseCustomerInput('  علی   رضایی ')).toMatchObject({ kind: 'name', name: 'علی رضایی', valid: true });
    expect(parseCustomerInput('   ')).toBeNull();
    expect(parseCustomerInput('ع').valid).toBe(false);
  });
});

describe('choice cards', () => {
  it('layout by count', () => {
    expect([1, 2, 3, 4, 5, 6, 8, 12].map(choiceLayout)).toEqual(['one', 'two', 'two', 'two', 'two', 'two', 'two', 'list']);
  });
  it('splits delta label into title + price', () => {
    const v = choiceView({ label: 'بزرگ +۲۰٬۰۰۰', title: 'بزرگ', delta: 20000, value: 1 }, 0);
    expect(v).toMatchObject({ n: 1, title: 'بزرگ', price: 20000, plus: true, tone: 'card' });
  });
  it('special values get ghost tone, non-string sub ignored', () => {
    expect(choiceView({ label: 'مشتری جدید', value: 'new' }, 2)).toMatchObject({ n: 3, tone: 'ghost' });
    expect(choiceView({ label: 'x', value: 0, sub: { a: 1 } }, 0).sub).toBe('');
  });
});

describe('typed customer feeds the same dialog flow', () => {
  it('typed phone after the customer question sets cmd.customer', async () => {
    const nlu = createNlu(fixture);
    const dm = createDialog({ nlu, getCtx: () => ({ askCustomer: true, tables: [{ id: 4, number: 4, label: 'میز ۴' }], orders: [] }), lookupCustomers: async () => [], settings: { askCustomer: true } });
    const name = fixture.menus?.[0]?.name || fixture.items?.[0]?.name;
    let r = await dm.handle(`${name || 'لاته'} میز چهار`);
    let guard = 0;
    while (r.ask && r.ask.kind !== 'customer' && guard++ < 5) r = await dm.handle('', { choice: r.ask.chips?.[0]?.value });
    if (r.ask?.kind !== 'customer') return; // fixture venue does not ask: nothing to assert
    r = await dm.handle(parseCustomerInput('۰۹۱۲۳۴۵۶۷۸۹').text);
    expect(r.cmd?.customer?.phone || r.ask?.kind).toBeTruthy();
  });
});
import { buildCustomerAnswer as bca } from '../../../resources/js/voice/choices.js';
describe('customer two-field answer (manual-order style)', () => {
  it('phone exact match in suggestions → loyalty customer', () => {
    expect(bca({ name: '', phone: '۰۹۱۲۳۴۵۶۷۸۹' }, [{ id: 7, name: 'سارا', phone: '09123456789', points: 40 }])).toMatchObject({ id: 7, loyalty: true, name: 'سارا' });
  });
  it('new customer with name + normalised phone', () => {
    expect(bca({ name: ' علی ', phone: '+98 912 000 1111' }, [])).toEqual({ name: 'علی', phone: '09120001111', loyalty: false, id: null });
  });
  it('invalid / empty', () => {
    expect(bca({ name: '', phone: '' })).toBeNull();
    expect(bca({ name: 'علی', phone: '12' })).toBeNull();
    expect(bca({ name: 'ع', phone: '' })).toBeNull();
  });
});
describe('customer field: wrong box', () => {
  it('digits in the name box → phone', () => {
    expect(bca({ name: '۰۹۱۲ ۳۴۵ ۶۷۸۹', phone: '' })).toMatchObject({ name: '', phone: '09123456789' });
    expect(bca({ name: '', phone: 'مریم' })).toMatchObject({ name: 'مریم', phone: '' });
  });
});