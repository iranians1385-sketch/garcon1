import { describe, it, expect, vi } from 'vitest';
import fixture from './fixtures/venue4-menu.json';
import { createNlu, CONFIRM_WORDS, CONFIRM_CANCEL_RE, YES_RE } from '../../../resources/js/voice/nlu.js';
import { createDialog } from '../../../resources/js/voice/dialog.js';
import { normalizeFa } from '../../../resources/js/voice/text.js';
import { createDenoiser, createSpectralVad, DENOISE_FRAME_MS } from '../../../resources/js/voice/denoise.js';

globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
vi.mock('axios', () => ({ default: { post: vi.fn(), get: vi.fn() } }));
const nlu = createNlu(fixture);
const orders = [{ id: 900, type: 'on-table', status: 'confirmed', table_number: 4, table_id: 4, created_at: '2026-10-16T10:00:00', items: [] }];
const parse = (t) => nlu.parse(t, { orders });
const names = (it) => (it.candidates || []).map((c) => normalizeFa(c.name));

describe('round 9: family / generic names never auto-pick (real voice log cases)', () => {
  it('«کروسان میز ۴» → ambiguous, all five croissants offered', () => {
    const r = parse('کروسان میز ۴');
    expect(r.items).toHaveLength(1);
    expect(r.items[0].ambiguous).toBe(true);
    expect(names(r.items[0]).filter((n) => n.includes('کروسان')).length).toBe(5);
  });
  it('«شکلاتی میز ۴» → ambiguous (no silent pick of شکلات)', () => {
    const r = parse('شکلاتی میز ۴');
    expect(r.items[0].ambiguous).toBe(true);
    expect(names(r.items[0]).some((n) => n.includes('کروسان شکلاتی'))).toBe(true);
  });
  it('«چیزکیک» → ambiguous between the two cheesecakes', () => {
    const r = parse('میز ۴ یه چیزکیک');
    expect(r.items[0].ambiguous).toBe(true);
    expect(r.items[0].candidates.length).toBeGreaterThanOrEqual(2);
  });
  it('exact full name is not ambiguous', () => {
    const r = parse('میز ۴ یه کروسان شکلاتی');
    expect(r.items[0].ambiguous).toBeFalsy();
    expect(normalizeFa(r.items[0].name)).toBe('کروسان شکلاتی');
  });
  it('voice answers pick a family member: «شکلاتی», «اولی», «دو»', () => {
    const it0 = parse('کروسان میز ۴').items[0];
    const iChoc = nlu.answerItem(it0, 'شکلاتی');
    expect(normalizeFa(it0.candidates[iChoc].name)).toBe('کروسان شکلاتی');
    expect(nlu.answerItem(it0, 'اولی')).toBe(0);
    expect(nlu.answerItem(it0, 'دومی')).toBe(1);
    expect(nlu.answerItem(it0, 'دو')).toBe(1);
  });
  it('«قهوه اسپرسو پنج» → 5×اسپرسو (generic prefix skipped), «بی برو» is takeaway not an item, «میزه کرد» = table 4', () => {
    const a = parse('میز ۴ قهوه اسپرسو پنج');
    expect(a.items.map((i) => `${i.qty}×${normalizeFa(i.name)}`)).toContain('5×اسپرسو');
    expect(parse('بی برو').items).toHaveLength(0);
    expect(parse('میزه کرد یه اسپرسو').table?.number).toBe(4);
    expect(parse('میز توی یه اسپرسو').table?.number).toBe(2); // «دو» heard as «توی» (noisy eval)
  });
});

describe('round 9: dialog asks «کدوم کروسان؟» and accepts a voice answer', () => {
  const mk = (s = {}) => createDialog({ nlu, getCtx: () => ({ orders, tables: fixture.tables, urls: {}, can: { create: true, edit: true } }), lookupCustomers: async () => [], settings: { askCustomer: false, ...s } });
  it('asks with chips for every match, then «شکلاتی» resolves it', async () => {
    const dm = mk();
    let r = await dm.handle('کروسان میز ۴');
    expect(r.ask.kind).toBe('item');
    expect(r.ask.prompt).toContain('کدوم');
    expect(r.ask.chips.length).toBe(5);
    r = await dm.handle('شکلاتی');
    expect(r.ask).toBeFalsy();
    expect(normalizeFa(r.cmd.items[0].name)).toBe('کروسان شکلاتی');
  });
  it('chip tap works too', async () => {
    const dm = mk();
    const r1 = await dm.handle('کروسان میز ۴');
    const chip = r1.ask.chips[2];
    const r = await dm.handle(chip.label, { choice: chip.value });
    expect(normalizeFa(r.cmd.items[0].name)).toBe(normalizeFa(chip.label));
  });
  it.each(['نه', 'بیخیال', 'رد کن'])('customer question skipped by «%s» (does not cancel the order)', async (w) => {
    const dm = mk({ askCustomer: true });
    let r = await dm.handle('میز ۵ یه کروسان شکلاتی');
    expect(r.ask?.kind).toBe('customer');
    r = await dm.handle(w);
    expect(r.cancelled).toBeFalsy();
    expect(r.ask).toBeFalsy();
    expect(r.cmd.items).toHaveLength(1);
  });
});

describe('round 9: confirm grammar', () => {
  it('tiny grammar covers the short replies', () => {
    for (const w of ['آره', 'نه', 'تایید', 'بفرست', 'لغو']) expect(CONFIRM_WORDS).toContain(normalizeFa(w));
    expect(CONFIRM_WORDS.length).toBeLessThan(40);
    for (const w of ['آره', 'تایید', 'بفرست', 'بله', 'ثبت کن']) expect(YES_RE.test(normalizeFa(w))).toBe(true);
    for (const w of ['لغو', 'کنسل']) expect(CONFIRM_CANCEL_RE.test(normalizeFa(w))).toBe(true);
    expect(CONFIRM_CANCEL_RE.test('آره')).toBe(false);
  });
});

describe('round 9: denoiser + spectral VAD (synthetic signals)', () => {
  // deterministic noise + a voiced "vowel" (harmonics of 150 Hz, syllabic envelope)
  let seed = 1; const rnd = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647 - 0.5; };
  const noise = (n, a) => Float32Array.from({ length: n }, () => rnd() * a * 3.46);
  const voice = (n, a) => Float32Array.from({ length: n }, (_, i) => { const t = i / 16000; const env = 0.6 + 0.4 * Math.sin(2 * Math.PI * 4 * t); let v = 0; for (let h = 1; h <= 12; h++) v += Math.sin(2 * Math.PI * 150 * h * t) / h; return v * env * a / 1.3; });
  const runDen = (x) => { const out = []; const d = createDenoiser({ strength: 0.7 }); for (let i = 0; i < x.length; i += 4096) out.push(...d(x.subarray(i, i + 4096))); return Float32Array.from(out); };
  const vadOf = (x, opts) => { const v = createSpectralVad(opts); let t = 0; const d = createDenoiser({ strength: 0.7, onFrame: (f) => { t += DENOISE_FRAME_MS; v.update(f, t); } }); for (let i = 0; i < x.length; i += 4096) d(x.subarray(i, i + 4096)); return v; };
  it('improves SNR on stationary noise by > 3 dB', () => {
    const n = 16000 * 3; const s = new Float32Array(n); s.set(voice(16000, 0.1), 16000); const z = noise(n, 0.05);
    const mix = s.map((v, i) => v + z[i]); const out = runDen(mix).subarray(256);
    const snr = (y) => { let e = 0, r = 0; for (let i = 0; i < y.length; i++) { e += s[i] ** 2; r += (y[i] - s[i]) ** 2; } return 10 * Math.log10(e / r); };
    expect(snr(out) - snr(mix.subarray(0, out.length))).toBeGreaterThan(3);
  });
  it('noise alone is not speech; near voice is; a distant (quiet) voice is ignored', () => {
    expect(vadOf(noise(16000 * 4, 0.02)).heardSpeech).toBe(false);
    const near = new Float32Array(16000 * 3); near.set(voice(16000, 0.1), 16000);
    expect(vadOf(near).heardSpeech).toBe(true);
    const far = new Float32Array(16000 * 3); far.set(voice(16000, 0.01), 16000);
    const v = vadOf(far);
    expect(v.heardSpeech).toBe(false);
  });
  it('ends fast after a short reply once Kaldi closed the phrase', () => {
    const v = createSpectralVad({ silenceMs: 800, endpointMs: 300 });
    let stopAt = null; let t = 0;
    const d = createDenoiser({ strength: 0.7, onFrame: (f) => { t += DENOISE_FRAME_MS; if (t > 1000 && t < 1020) v.phraseClosed(t); if (stopAt == null && v.update(f, t)) stopAt = t; } });
    const x = new Float32Array(16000 * 3); x.set(voice(6400, 0.1), 8000); // 0.4 s «آره» at 0.5 s
    for (let i = 0; i < x.length; i += 4096) d(x.subarray(i, i + 4096));
    expect(stopAt).not.toBeNull();
    expect(stopAt).toBeLessThan(1500); // speech ends at 0.9 s
  });
  it('does not end a command during a long phrase break after Kaldi emits a final result', () => {
    const v = createSpectralVad({ silenceMs: 3000, endpointMs: 3000, nearMin: 0.12 });
    let t = 0;
    const speech = { level: 0.4, snr: 10, flatness: 0.1 };
    const quiet = { level: 0, snr: 0, flatness: 1 };
    for (let i = 0; i < 30; i++, t += DENOISE_FRAME_MS) expect(v.update(speech, t)).toBe(false);
    v.phraseClosed(t);
    for (let i = 0; i < 120; i++, t += DENOISE_FRAME_MS) expect(v.update(quiet, t)).toBe(false);
    for (let i = 0; i < 30; i++, t += DENOISE_FRAME_MS) expect(v.update(speech, t)).toBe(false);
    let stopped = false;
    for (let i = 0; i < 220; i++, t += DENOISE_FRAME_MS) stopped = v.update(quiet, t) || stopped;
    expect(stopped).toBe(true);
  });
});
