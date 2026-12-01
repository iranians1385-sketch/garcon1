import { describe, it, expect, vi } from 'vitest';
import fs from 'fs';
import fixture from './fixtures/venue4-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { createDialog } from '../../../resources/js/voice/dialog.js';
import { buildPlan } from '../../../resources/js/voice/executor.js';
import { createStepGate, canCommit, itemsReady } from '../../../resources/js/voice/flow.js';
import { assessConfidence } from '../../../resources/js/voice/confidence.js';

globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
const post = vi.fn(async () => ({ data: { success: true, order: { id: 9999 } } }));
vi.mock('axios', () => ({ default: { post: (...a) => post(...a), get: vi.fn() } }));

// real menu + one drink whose size has NO default → a required variant group
const menu = fixture.menu.map((m) => (m.id === 359 ? { ...m, variant_options: m.variant_options.map((g) => (g.id === 80 ? { ...g, default_option_index: null } : g)) } : m));
const nlu = createNlu({ menu, tables: fixture.tables });
const ctx = { menu, tables: fixture.tables, orders: [], urls: { create: '/create', update: '/u/__ID__' }, can: { create: true, edit: true } };
const mk = () => createDialog({ nlu, getCtx: () => ctx, lookupCustomers: async () => [], settings: { askCustomer: true } });
const commitOk = (r, extra = {}) => canCommit({ state: r.ask ? 'ask' : 'confirm', dialogAsk: r.ask || null, dialogPending: !!r.ask, cmd: r.cmd, plan: (() => { try { return buildPlan(r.cmd, ctx); } catch { return null; } })(), ...extra });

describe('full flow: ambiguity → variant → add-on → takeaway → customer skip → yes', () => {
  it('croissant (5 matches) never auto-picked, then takeaway + skip → ready', async () => {
    const dm = mk();
    let r = await dm.handle('یه کروسان بیرون بر', { meta: {} });
    expect(r.ask?.kind).toBe('item');
    expect(commitOk(r).ok).toBe(false);
    // «آره» while the item question is open must not commit or advance
    const y = await dm.handle('آره', { meta: {} });
    expect(y.ask?.kind).toBe('item');
    expect(commitOk(y).ok).toBe(false);
    r = await dm.handle('', { meta: {}, choice: 1 }); // tap card #2 (کروسان شکلاتی)
    expect(r.cmd.items[0].ambiguous).toBeFalsy();
    expect(r.ask?.kind).toBe('customer');
    r = await dm.handle('', { meta: {}, choice: 'skip' });
    expect(r.ask).toBeFalsy();
    expect(r.cmd.orderType).toBe('takeaway');
    expect(commitOk(r).ok).toBe(true);
  });

  it('required size is asked (not defaulted); yes during it does not commit; add-on said in the answer is applied', async () => {
    const dm = mk();
    let r = await dm.handle('یه رگولار بیرون بر', { meta: {} });
    expect(r.ask?.kind).toBe('choice');
    expect(itemsReady(r.cmd)).toBe(false);
    const y = await dm.handle('آره', { meta: {} });
    expect(y.ask?.kind).toBe('choice');
    expect(commitOk(y).ok).toBe(false);
    r = await dm.handle('بزرگ با سیروپ کارامل', { meta: {} });
    expect(r.cmd.items[0].picks['80']).toBe(0);
    expect(r.cmd.items[0].picks['81']).toBe(0);
    expect(r.ask?.kind).toBe('customer');
    r = await dm.handle('رد کن', { meta: {} });
    expect(r.ask).toBeFalsy();
    expect(commitOk(r).ok).toBe(true);
    // executor guard: plan.run refuses an incomplete command even if the UI were wrong
    const broken = { ...r.cmd, items: [{ ...r.cmd.items[0], complete: false }] };
    await expect(buildPlan(broken, ctx).run({ ...ctx, orders: [] })).rejects.toThrow();
  });

  it('typed input runs the same flow', async () => {
    const dm = mk();
    let r = await dm.handle('دو تا کروسان شکلاتی میز یک', { meta: {} });
    let g = 0; while (r.ask && g++ < 4) r = await dm.handle('', { meta: {}, choice: r.ask.kind === 'customer' ? 'skip' : r.ask.chips?.[0]?.value });
    expect(r.ask).toBeFalsy();
    expect(r.cmd.items[0].qty).toBe(2);
    expect(commitOk(r).ok).toBe(true);
  });

  it('commit guard rejects every non-confirm state and pending things', () => {
    const cmd = { intent: 'add_items', items: [{ complete: true }], table: { number: 1 } };
    const plan = { run: () => {} };
    expect(canCommit({ state: 'ask', cmd, plan }).ok).toBe(false);
    expect(canCommit({ state: 'processing', cmd, plan }).ok).toBe(false);
    expect(canCommit({ state: 'confirm', cmd, plan, followUp: { idx: 0 } }).ok).toBe(false);
    expect(canCommit({ state: 'confirm', cmd, plan, dialogPending: true }).ok).toBe(false);
    expect(canCommit({ state: 'confirm', cmd: { ...cmd, table: null }, plan }).ok).toBe(false);
    expect(canCommit({ state: 'confirm', cmd: { ...cmd, orderType: 'delivery', table: null }, plan }).ok).toBe(false);
    expect(canCommit({ state: 'confirm', cmd, plan }).ok).toBe(true);
  });
});

describe('late STT results', () => {
  it('a result captured under an older step is stale after any transition', () => {
    const gate = createStepGate();
    const g0 = gate.current;               // mic stop requested (recognizer still decoding)
    gate.bump();                           // user taps an option card meanwhile
    expect(gate.isStale(g0)).toBe(true);   // → the late «آره» / text is dropped, never confirms
    const g1 = gate.current;
    expect(gate.isStale(g1)).toBe(false);
  });
  it('UI drops stale STT, re-checks the guard in confirm(), countdown and mic restarts', () => {
    const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
    expect(vue).toMatch(/const res = await s\.stop\(\);\n\s+if \(gate\.isStale\(gen\)\)/);
    expect(vue).toMatch(/const g = canCommit\(/);
    expect(vue).toMatch(/if \(gate\.isStale\(startGen\)\) return; confirm\(\);/);
    expect(vue).toMatch(/gate\.isStale\(gen\) \|\| dialogAsk\.value !== askAt/);
    expect(vue).toMatch(/autoCommit: false/);
    expect(vue).toMatch(/stored\.v < 4\) \{ stored\.autoCommit = false;/);
  });
  it('read-only status never asks for confirmation and resumes command listening in conversation mode', () => {
    const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
    expect(vue).toMatch(/if \(p\.readOnly\) \{\n\s+state\.value = 'read';/);
    expect(vue).toMatch(/if \(settings\.conversation && lastInputVoice && !muted\.value && !document\.hidden\)[\s\S]{0,800}startListening\(\{ keepCard: true, mode: 'command' \}\)/);
    expect(vue).toMatch(/if \(plan\.value\?\.readOnly && cmd\.value\?\.intent === 'status'\)/);
  });
  it('uses a lighter default STT profile on phones and explains empty mobile transcripts', () => {
    const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
    expect(vue).toMatch(/micProfile: isMobileUA\(\) \? 'auto' : 'clean'/);
    expect(vue).toMatch(/hybrid: !isMobileUA\(\)/);
    expect(vue).toMatch(/freePass: !isMobileUA\(\)/);
    expect(vue).toMatch(/صدا دریافت شد، اما متن ساخته نشد/);
    expect(vue).toMatch(/stored\.v < 6[\s\S]*?stored\.hybrid = false/);
  });
  it('keeps ambiguous-item cards and candidate names inside the mobile viewport', () => {
    const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
    expect(vue).toMatch(/\.gva-body \{[^}]*overflow-x: hidden;[^}]*min-width: 0/);
    expect(vue).toMatch(/\.gva-workspace \{[^}]*width: 100%;[^}]*min-width: 0/);
    expect(vue).toMatch(/\.gva-line__name \{[^}]*min-width: 0;[^}]*overflow-wrap: anywhere/);
    expect(vue).toMatch(/\.gva-chip \{[^}]*max-width: 100%;[^}]*overflow-wrap: anywhere/);
    expect(vue).toMatch(/@media \(max-width: 640px\) \{[\s\S]*?\.gva-chips--cands \.gva-chip \{[^}]*flex: 1 1 calc\(50% - \.35rem\)/);
  });
  it('post-submit table corrections target only the recent order and require a fresh confirmation', () => {
    const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
    expect(vue).toMatch(/lastExecutedOrder = executedId && executedType === 'on-table'/);
    expect(vue).toMatch(/find\(\(o\) => Number\(o\.id\) === Number\(recent\.id\)\)/);
    expect(vue).toMatch(/intent: 'move_table', mutating: true, requiresExplicitConfirmation: true, target: order/);
    expect(vue).toMatch(/if \(!c\.requiresExplicitConfirmation && !warning\.value/);
  });
  it('defaulted priced options are never "sure" (no silent commit)', () => {
    const c = nlu.parse('میز یک یه رگولار گرم بزرگ', { orders: [] });
    c.sttConfidence = 1;
    expect(assessConfidence(c, { run: () => {} }).level).not.toBe('high');
  });
});
describe('round 14: named table without number (real «سوشال», id 7)', () => {
  it('confirm is allowed for a numberless named table', () => {
    const cmd = { intent: 'add_items', items: [{ complete: true }], table: { number: null, label: 'سوشال', table: { id: 7, code: 'سوشال' } } };
    expect(canCommit({ state: 'confirm', cmd, plan: { run: () => {} } }).ok).toBe(true);
  });
  it('real رگولار 50 عربیکا with defaults on «سوشال» builds a create plan', () => {
    const real = createNlu({ menu: fixture.menu, tables: [{ id: 7, code: 'سوشال', label: 'سوشال' }] });
    const c = real.parse('یه دونه رگولار سوشال', { orders: [] });
    expect(c.items[0].menuId).toBe(359);
    if (!c.table) c.table = { number: null, label: 'سوشال', table: { id: 7 } };
    expect(canCommit({ state: 'confirm', cmd: c, plan: buildPlan(c, { ...ctx, tables: [{ id: 7 }] }) }).ok).toBe(true);
  });
});