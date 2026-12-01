import { describe, it, expect } from 'vitest';
import { confidenceAfterUnknowns, createResampler, createVad, encodeWav, isMobileUA, isReliableTranscription, nearMinFor } from '../../../resources/js/voice/stt.js';
import { createDenoiser } from '../../../resources/js/voice/denoise.js';

const sine = (f, rate, n, off = 0) => Float32Array.from({ length: n }, (_, i) => Math.sin((2 * Math.PI * f * (i + off)) / rate));
const rms = (x) => Math.sqrt(x.reduce((a, v) => a + v * v, 0) / x.length);

describe('resampler 48k → 16k', () => {
  it('keeps speech-band tones, removes content above 8 kHz, streams across chunks', () => {
    const r = createResampler(48000, 16000);
    let out = [];
    for (let c = 0; c < 20; c++) out.push(...r(sine(1000, 48000, 480, c * 480)));
    expect(out.length).toBeGreaterThan(3150); expect(out.length).toBeLessThan(3210); // 9600 → 3200
    expect(rms(Float32Array.from(out.slice(200)))).toBeGreaterThan(0.65); // 1 kHz passes (~0.707)
    const r2 = createResampler(48000, 16000); let hi = [];
    for (let c = 0; c < 20; c++) hi.push(...r2(sine(12000, 48000, 480, c * 480)));
    expect(rms(Float32Array.from(hi.slice(200)))).toBeLessThan(0.05); // 12 kHz would alias to 4 kHz without the filter
  });
  it('44.1k works too and identity at 16k', () => {
    const r = createResampler(44100, 16000); let n = 0;
    for (let c = 0; c < 10; c++) n += r(sine(500, 44100, 441)).length;
    expect(Math.abs(n - 1600)).toBeLessThan(40);
    const id = createResampler(16000, 16000); const x = new Float32Array(10); expect(id(x)).toBe(x);
  });
});

describe('adaptive VAD', () => {
  const run = (vad, levels, t0 = 0, dt = 16) => { let t = t0; for (const l of levels) { if (vad.update(l, t)) return t; t += dt; } return null; };
  it('noisy room (0.15 constant) is not speech; speech above it is, then ends after silence', () => {
    const vad = createVad({ silenceMs: 1300 });
    expect(run(vad, Array(300).fill(0.15))).toBeNull();
    expect(vad.heardSpeech).toBe(false);
    const stop = run(vad, [...Array(60).fill(0.6), ...Array(200).fill(0.15)], 300 * 16);
    expect(vad.heardSpeech).toBe(true);
    expect(stop).not.toBeNull();
  });
  it('quiet mic (0.07 speech over 0.005 floor) still triggers', () => {
    const vad = createVad();
    run(vad, Array(60).fill(0.005)); run(vad, Array(30).fill(0.07), 60 * 16);
    expect(vad.heardSpeech).toBe(true);
  });
  it('long speech does not drift the floor up into the voice', () => {
    const vad = createVad({ silenceMs: 1300, maxMs: 60000 });
    expect(run(vad, [...Array(30).fill(0.02), ...Array(900).fill(0.3)])).toBeNull(); // 15 s talking
  });
  it('ends early once Kaldi closed a phrase and the room is quiet', () => {
    const vad = createVad({ silenceMs: 3000, endpointMs: 700 });
    run(vad, [...Array(20).fill(0.01), ...Array(40).fill(0.5)]);
    const tEnd = 60 * 16; vad.phraseClosed(tEnd + 300);
    const stop = run(vad, Array(200).fill(0.01), tEnd);
    expect(stop - tEnd).toBeLessThan(1000);
  });
});

describe('mobile audio profile', () => {
  it.each(['Android', 'Mozilla/5.0 (iPhone)', 'iPad'])('detects %s', (ua) => {
    expect(isMobileUA(ua)).toBe(true);
  });
  it('does not classify desktop browsers as mobile', () => {
    expect(isMobileUA('Mozilla/5.0 (Windows NT 10.0; Win64; x64)')).toBe(false);
  });
  it('uses the phone-safe near-field threshold', () => {
    expect(nearMinFor('normal', 'Android')).toBe(0.04);
    expect(nearMinFor('normal', 'Windows')).toBe(0.12);
  });
});

describe('wav encoder', () => {
  it('writes a RIFF/WAVE 16 kHz mono header', async () => {
    const b = encodeWav(new Float32Array(160));
    const v = new DataView(await b.arrayBuffer());
    expect(String.fromCharCode(v.getUint8(0), v.getUint8(1), v.getUint8(2), v.getUint8(3))).toBe('RIFF');
    expect(v.getUint32(24, true)).toBe(16000); expect(b.size).toBe(44 + 320);
  });
});

describe('unknown-word confidence', () => {
  it('preserves confidence when the recognizer reports no unknown words', () => {
    expect(confidenceAfterUnknowns(0.84, 5, 0)).toBe(0.84);
  });
  it('lowers confidence for clipped grammar output and caps it below auto-confirm level', () => {
    expect(confidenceAfterUnknowns(0.96, 5, 1)).toBe(0.69);
    expect(confidenceAfterUnknowns(0.96, 1, 3)).toBe(0.24);
    expect(confidenceAfterUnknowns(0.96, 0, 1)).toBe(0);
  });
  it('clamps invalid scores and counts safely', () => {
    expect(confidenceAfterUnknowns(2, -1, 0)).toBe(1);
    expect(confidenceAfterUnknowns(-1, 5, 1)).toBe(0);
  });
  it('never trusts a transcript or hands-free confirmation containing unknown words', () => {
    expect(isReliableTranscription(0.99, 0, 0.5)).toBe(true);
    expect(isReliableTranscription(0.99, 1, 0.5)).toBe(false);
    expect(isReliableTranscription(0.49, 0, 0.5)).toBe(false);
  });
});

describe('streaming denoiser chunking', () => {
  it('returns the same samples regardless of input chunk size', () => {
    const input = sine(440, 16000, 16000);
    const run = (chunkSize) => {
      const denoise = createDenoiser({ strength: 0.7 });
      const output = [];
      for (let offset = 0; offset < input.length; offset += chunkSize) {
        output.push(...denoise(input.subarray(offset, Math.min(input.length, offset + chunkSize))));
      }
      return Float32Array.from(output);
    };
    const reference = run(4096);
    const smallChunks = run(256);
    expect(smallChunks.length).toBe(reference.length);
    expect(smallChunks).toEqual(reference);
  });
});
