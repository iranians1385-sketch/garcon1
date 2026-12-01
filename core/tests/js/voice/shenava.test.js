import { describe, it, expect } from 'vitest';
import { readFileSync } from 'node:fs';
import { f32ToFa16, fa16ToF32, ctcDecode, createMelExtractor, shouldUseShenava, SHENAVA_FIXED_FRAMES } from '../../../resources/js/voice/stt-shenava.js';

const filters = JSON.parse(readFileSync(new URL('../../../../assets/voice/shenava/mel_filters_slaney_80x257.json', import.meta.url), 'utf8'));
const preproc = JSON.parse(readFileSync(new URL('../../../../assets/voice/shenava/preprocessor.json', import.meta.url), 'utf8'));

describe('float16 codec', () => {
  it('round-trips exactly representable values', () => {
    [0, 1, -1, 0.5, -2, 3.125, 0.0009765625, 65504, -65504].forEach((x) => {
      expect(fa16ToF32(f32ToFa16(x))).toBe(x);
    });
  });
  it('approximates other values within f16 precision', () => {
    [3.14159, -16.64, 0.1, 123.456, 5.960464477539063e-08].forEach((x) => {
      const got = fa16ToF32(f32ToFa16(x));
      expect(Math.abs(got - x)).toBeLessThanOrEqual(Math.max(Math.abs(x) * 0.001, 1e-9) + (x === 5.960464477539063e-08 ? 6e-8 : 0));
    });
  });
  it('encodes inf/zero correctly', () => {
    expect(f32ToFa16(Infinity) & 0x7fff).toBe(0x7c00);
    expect(f32ToFa16(-Infinity) & 0x7fff).toBe(0x7c00);
    expect(Number.isNaN(fa16ToF32(f32ToFa16(NaN)))).toBe(true);
    expect(fa16ToF32(f32ToFa16(0))).toBe(0);
    expect(fa16ToF32(f32ToFa16(-0))).toBe(-0);
  });
});

describe('speech engine preference', () => {
  it('keeps auto on Vosk and uses Shenava only when explicitly selected', () => {
    expect(shouldUseShenava('auto')).toBe(false);
    expect(shouldUseShenava('shenava')).toBe(true);
    expect(shouldUseShenava('vosk')).toBe(false);
  });
});

describe('ctc greedy decode', () => {
  const tokens = ['<unk>', '▁ه', 'ست', 'م', '<blank>', '▁می'];
  const blank = 4;
  const V = tokens.length;
  const mk = (seq) => { // seq: token id per frame (blank = blank)
    const data = new Float32Array(seq.length * V);
    seq.forEach((id, t) => { data[t * V + id] = 8; }); // confident one-hot
    return { data, steps: seq.length, vocab: V };
  };
  it('drops blanks and repeats, joins with « space »', () => {
    const r = ctcDecode(mk([blank, 1, 1, blank, 2, 3, 3, blank]), tokens, blank);
    expect(r.text).toBe('هستم');
    expect(r.ids).toEqual([1, 2, 3]);
    expect(r.confidence).toBeGreaterThan(0.9);
  });
  it('«▁» becomes a space and specials are skipped', () => {
    const r = ctcDecode(mk([5, 1, 0, 2]), tokens, blank); // «می»+«ه»+<unk>+«ست»
    expect(r.text).toBe('می هست');
  });
  it('empty / all-blank audio yields empty text and zero confidence', () => {
    const r = ctcDecode(mk([blank, blank, blank]), tokens, blank);
    expect(r.text).toBe('');
    expect(r.confidence).toBe(0);
  });
});

describe('log-mel (NeMo contract, real published filters)', () => {
  const mel = createMelExtractor(preproc, filters);
  const sine = (freq, ms, rate = 16000) => {
    const n = Math.round((ms / 1000) * rate);
    const x = new Float32Array(n);
    for (let i = 0; i < n; i++) x[i] = 0.5 * Math.sin((2 * Math.PI * freq * i) / rate);
    return x;
  };
  it('frame count follows floor(N/hop)+1 and the layout is 80×2005', () => {
    const { data, frames } = mel(sine(1000, 1000));
    expect(frames).toBe(Math.floor(16000 / 160) + 1);
    expect(data.length).toBe(80 * SHENAVA_FIXED_FRAMES);
  });
  it('a 1 kHz tone peaks in the mel band whose filter sits near 1 kHz', () => {
    const { data } = mel(sine(1000, 800));
    let best = 0; let bestV = -Infinity;
    for (let m = 0; m < 80; m++) {
      const v = data[m * SHENAVA_FIXED_FRAMES + 10]; // a mid frame
      if (v > bestV) { bestV = v; best = m; }
    }
    const row = filters[best];
    let argmax = 0; row.forEach((w, k) => { if (w > row[argmax]) argmax = k; });
    const hz = (argmax / 257) * 8000;
    expect(hz).toBeGreaterThan(750);
    expect(hz).toBeLessThan(1400);
  });
  it('silence logs to the zero guard (ln ≈ -16.64), padded frames stay 0', () => {
    const { data, frames } = mel(new Float32Array(16000)); // 1 s of silence
    expect(data[0]).toBeCloseTo(Math.log(5.960464477539063e-08), 2);
    expect(data[frames]).toBe(0); // the fixed-window pad after the real frames
  });
  it('long audio is cropped to the 2005-frame window', () => {
    const { frames } = mel(sine(500, 25000)); // 25 s > 20.04 s window
    expect(frames).toBe(SHENAVA_FIXED_FRAMES);
  });
});
