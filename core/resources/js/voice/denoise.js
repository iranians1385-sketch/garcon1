/**
 * Lightweight on-device noise suppression + speech detection for the voice assistant (no WASM, no network).
 *
 * createDenoiser(): streaming STFT Wiener filter at 16 kHz (512-pt frames, 50 % overlap, sqrt-Hann
 * analysis/synthesis). The noise spectrum is tracked per bin with a minimum-statistics style estimator
 * (fast fall, slow rise, frozen while speech is likely), the gain uses the decision-directed a-priori SNR
 * (Ephraim–Malah) with a floor so the result never "pumps". Restaurant noise (HVAC, espresso machine,
 * dish clatter, distant chatter) is mostly stationary or broadband and is reduced by 6–15 dB; the
 * recogniser then sees cleaner features.
 *
 * Every frame also yields features for the VAD: speech-band SNR (300–3400 Hz), spectral flatness and the
 * frame level, so speech detection is energy AND spectral, with an adaptive threshold.
 */

const N_FFT = 512;
const HOP = 256;
const RATE = 16000;
const BIN_HZ = RATE / N_FFT;
const LO = Math.round(300 / BIN_HZ);
const HI = Math.round(3400 / BIN_HZ);

function makeFft(n) {
  const levels = Math.log2(n);
  const rev = new Uint32Array(n);
  for (let i = 0; i < n; i++) { let r = 0; for (let b = 0; b < levels; b++) r |= ((i >> b) & 1) << (levels - 1 - b); rev[i] = r; }
  const cos = new Float64Array(n / 2); const sin = new Float64Array(n / 2);
  for (let i = 0; i < n / 2; i++) { cos[i] = Math.cos((2 * Math.PI * i) / n); sin[i] = Math.sin((2 * Math.PI * i) / n); }
  /** in-place complex FFT (inverse when inv) */
  return (re, im, inv = false) => {
    for (let i = 0; i < n; i++) { const j = rev[i]; if (j > i) { let t = re[i]; re[i] = re[j]; re[j] = t; t = im[i]; im[i] = im[j]; im[j] = t; } }
    for (let size = 2; size <= n; size <<= 1) {
      const half = size >> 1; const step = n / size;
      for (let i = 0; i < n; i += size) {
        for (let j = 0, k = 0; j < half; j++, k += step) {
          const wr = cos[k]; const wi = inv ? sin[k] : -sin[k];
          const xr = re[i + j + half] * wr - im[i + j + half] * wi;
          const xi = re[i + j + half] * wi + im[i + j + half] * wr;
          re[i + j + half] = re[i + j] - xr; im[i + j + half] = im[i + j] - xi;
          re[i + j] += xr; im[i + j] += xi;
        }
      }
    }
    if (inv) for (let i = 0; i < n; i++) { re[i] /= n; im[i] /= n; }
  };
}

/**
 * @param {{strength?: number, onFrame?: (f:{snr:number, flatness:number, level:number, rawLevel:number}) => void, bypass?: boolean}} o
 *   strength 0..1 (gain floor 0.35 → 0.08); bypass keeps the features but passes audio through unchanged.
 * @returns {(chunk: Float32Array) => Float32Array} streaming processor (latency 256 samples = 16 ms)
 */
export function createDenoiser({ strength = 0.7, onFrame = null, bypass = false } = {}) {
  const fft = makeFft(N_FFT);
  const bins = N_FFT / 2 + 1;
  const win = new Float64Array(N_FFT);
  for (let i = 0; i < N_FFT; i++) win[i] = Math.sqrt(0.5 - 0.5 * Math.cos((2 * Math.PI * i) / N_FFT));
  const gMin = 0.35 - 0.27 * Math.max(0, Math.min(1, strength));
  const noise = new Float64Array(bins); const smooth = new Float64Array(bins); const prevGainSnr = new Float64Array(bins);
  let frames = 0;
  const inBuf = new Float32Array(N_FFT); let inFill = HOP; // first half is zeros (priming)
  const ola = new Float64Array(N_FFT);
  const re = new Float64Array(N_FFT); const im = new Float64Array(N_FFT);

  function frame(output, outputOffset) {
    for (let i = 0; i < N_FFT; i++) { re[i] = inBuf[i] * win[i]; im[i] = 0; }
    fft(re, im);
    let sigBand = 0; let noiseBand = 0; let logSum = 0; let linSum = 0; let rawE = 0;
    const speechLikely = frames > 8 ? null : false;
    // pass 1: power, noise tracking
    for (let k = 0; k < bins; k++) {
      const p = re[k] * re[k] + im[k] * im[k];
      rawE += p;
      smooth[k] = frames === 0 ? p : 0.7 * smooth[k] + 0.3 * p;
      if (frames < 8) noise[k] = frames === 0 ? p : noise[k] + (p - noise[k]) / (frames + 1);
      if (k >= LO && k <= HI) { sigBand += p; noiseBand += noise[k] + 1e-12; logSum += Math.log(p + 1e-12); linSum += p + 1e-12; }
    }
    const bandN = HI - LO + 1;
    const snr = sigBand / noiseBand;
    const flatness = Math.exp(logSum / bandN) / (linSum / bandN);
    const voiced = speechLikely === false ? false : (snr > 2.5 && flatness < 0.45);
    for (let k = 0; k < bins && frames >= 8; k++) {
      // minimum statistics: follow drops at once, rise slowly, almost freeze during likely speech
      if (smooth[k] < noise[k]) noise[k] = 0.85 * noise[k] + 0.15 * smooth[k];
      else noise[k] *= voiced ? 1.0005 : 1.012;
    }
    // pass 2: decision-directed Wiener gain
    let outE = 0;
    for (let k = 0; k < bins; k++) {
      const p = re[k] * re[k] + im[k] * im[k];
      const post = p / (noise[k] + 1e-12);
      const prio = Math.max(0.98 * prevGainSnr[k] + 0.02 * Math.max(post - 1, 0), 1e-3);
      let g = prio / (1 + prio);
      if (g < gMin) g = gMin;
      if (bypass) g = 1;
      prevGainSnr[k] = g * g * post;
      re[k] *= g; im[k] *= g;
      if (k > 0 && k < N_FFT / 2) { re[N_FFT - k] = re[k]; im[N_FFT - k] = -im[k]; }
      outE += p * g * g;
    }
    im[0] = 0; im[N_FFT / 2] = 0;
    fft(re, im, true);
    for (let i = 0; i < N_FFT; i++) ola[i] += re[i] * win[i];
    for (let i = 0; i < HOP; i++) output[outputOffset + i] = ola[i];
    ola.copyWithin(0, HOP); ola.fill(0, N_FFT - HOP);
    inBuf.copyWithin(0, HOP); inFill = N_FFT - HOP;
    frames++;
    // levels comparable to the analyser level used by the UI (rms × 3.2)
    // half-spectrum energy → frame rms (Parseval, mean(w²) = 0.5): rms ≈ 2·√E / N
    onFrame?.({ snr, flatness, level: Math.min(1, ((2 * Math.sqrt(outE)) / N_FFT) * 3.2), rawLevel: Math.min(1, ((2 * Math.sqrt(rawE)) / N_FFT) * 3.2), frame: frames });
  }

  return (chunk) => {
    const firstFrameInput = N_FFT - inFill;
    const frameCount = chunk.length < firstFrameInput
      ? 0
      : 1 + Math.floor((chunk.length - firstFrameInput) / HOP);
    const output = new Float32Array(frameCount * HOP);
    let off = 0; let outputOffset = 0;
    while (off < chunk.length) {
      const n = Math.min(N_FFT - inFill, chunk.length - off);
      inBuf.set(chunk.subarray(off, off + n), inFill); inFill += n; off += n;
      if (inFill === N_FFT) { frame(output, outputOffset); outputOffset += HOP; }
    }
    return output;
  };
}

/**
 * Energy + spectral VAD with an adaptive threshold and near-field gating (one call per 16 ms frame).
 *  - speech frame: level above the adaptive floor AND speech-band SNR > snrMin AND not spectrally flat
 *    (fans/espresso/clatter are flat or band-limited, voices are not);
 *  - near-field: before speech starts the level must exceed `nearMin`; once the waiter is talking, frames
 *    more than ~12 dB below the utterance's own peak (a voice across the room) do not keep it alive;
 *  - end: `silenceMs` after the last near speech, or `endpointMs` after the recogniser closed a phrase.
 */
/**
 * Energy + spectral voice-activity detector with an adaptive floor and near-field gating.
 * Frame features come from the denoiser (post-suppression level, band SNR, spectral flatness).
 * - adaptive floor: a decision-independent minimum tracker (falls fast, rises ~0.25%/frame), so steady
 *   babble/clatter raises the floor instead of counting as speech;
 * - near-field: a voice must reach `nearMin` (the level of someone speaking into the device) AND stand
 *   `floorRatio`× above the floor; quieter speech-like frames are counted as `farFrames` and ignored.
 */
export function createSpectralVad({ silenceMs = 1300, endpointMs = 700, maxMs = 15000, nearMin = 0.12, snrMin = 3, minSpeechFrames = 6, floorRatio = 3 } = {}) {
  let floor = 0; let started = 0; let lastNear = 0; let heard = false; let run = 0; let peak = 0; let finalAt = 0; let frames = 0; let speechFrames = 0; let farFrames = 0;
  return {
    get heardSpeech() { return heard; },
    get floor() { return floor; },
    get peak() { return peak; },
    get speechFrames() { return speechFrames; },
    get farFrames() { return farFrames; },
    phraseClosed(now) { finalAt = now; },
    /** @returns {boolean} true when listening should stop */
    update({ level, snr, flatness }, now) {
      if (!started) { started = now; lastNear = now; }
      frames++;
      floor = frames === 1 ? level : (level < floor ? 0.8 * floor + 0.2 * level : floor * 1.0025 + 0.00002);
      if (frames <= 6) return false;
      const spectral = snr > snrMin && flatness < 0.5;
      const gate = heard ? Math.max(nearMin * 0.5, floor * 2.5, peak * 0.3) : Math.max(nearMin, floor * floorRatio);
      const speech = spectral && level >= gate;
      if (spectral && !speech && level >= Math.max(nearMin * 0.3, floor * 2)) farFrames++;
      if (speech) {
        run++; speechFrames++;
        if (run >= minSpeechFrames) { heard = true; lastNear = now; peak = Math.max(peak * 0.999, level); }
      } else run = 0;
      if (now - started > maxMs) return true;
      if (!heard) return false;
      const quiet = now - lastNear;
      return quiet > silenceMs || (finalAt > lastNear - 200 && quiet > endpointMs);
    },
  };
}

export const DENOISE_FRAME_MS = (HOP / RATE) * 1000;
