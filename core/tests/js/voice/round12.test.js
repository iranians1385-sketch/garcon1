import { describe, it, expect } from 'vitest';
import fs from 'fs';
import fixture from './fixtures/venue4-menu.json';
import { createNlu } from '../../../resources/js/voice/nlu.js';
import { assessConfidence, STOP_RE, lowHint } from '../../../resources/js/voice/confidence.js';
globalThis.window = { location: { origin: 'http://t', href: 'http://t/' } };
const nlu = createNlu(fixture);
const orders = [{ id: 900, type: 'on-table', status: 'confirmed', table_number: 1, table_id: 1, created_at: '2026-10-16T10:00:00', items: [] }];
const P = (s, stt = 1) => ({ ...nlu.parse(s, { orders }), sttConfidence: stt, engine: 'vosk' });
const plan = { kind: 'update', run: () => {} };

describe('confidence levels', () => {
  it('clean add to a known table → high', () => {
    const c = P('میز یک دو تا رگولار بزرگ کارامل گرم'); const r = assessConfidence(c, plan);
    expect(r.level).toBe('high');
  });
  it('low STT → medium', () => {
    expect(assessConfidence(P('میز یک دو تا رگولار بزرگ کارامل گرم', 0.6), plan).level).toBe('medium');
  });
  it('ambiguous item → low with a targeted hint', () => {
    const r = assessConfidence(P('میز یک کروسان'), plan);
    expect(r.level).toBe('low'); expect(lowHint(r.reasons)).toBeTruthy();
  });
  it('payments / cancel / danger are always explicit', () => {
    expect(assessConfidence(P('میز یک پرداخت نقدی'), plan).level).toBe('explicit');
    expect(assessConfidence({ intent: 'cancel_order', items: [] }, plan).level).toBe('explicit');
    expect(assessConfidence(P('میز یک یه رگولار'), { ...plan, danger: true }).level).toBe('explicit');
  });
  it('stop words', () => {
    ['نه', 'صبر کن', 'وایسا', 'وایستا'].forEach((w) => expect(STOP_RE.test(w)).toBe(true));
    expect(STOP_RE.test('آره')).toBe(false);
  });
});

describe('UI wiring (source)', () => {
  const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
  it('auto-commit setting (default off since round 13), stored, never for explicit/low', () => {
    expect(vue).toMatch(/autoCommit: false/); // round 13: off by default
    expect(vue).toMatch(/conf\.level !== 'explicit' && conf\.level !== 'low'/);
  });
  it('orb slides away on the manual step, reduced-motion respected', () => {
    expect(vue).toMatch(/gva-stage" :class="\{ 'is-manual': manualAsk \}"/);
    expect(vue).toMatch(/prefers-reduced-motion: reduce\) \{ \.gva-stage \{ transition: none; \}/);
  });
});