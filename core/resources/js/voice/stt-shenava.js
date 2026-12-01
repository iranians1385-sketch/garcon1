/**
 * Shenava (شنوا) — on-device Persian speech recognition through ONNX Runtime Web.
 *
 * Why: the small Vosk (Kaldi) model forces every utterance onto its limited lexicon, which is the
 * biggest real-world accuracy problem in the tuning logs. Shenava is a purpose-built Persian
 * FastConformer (Apache-2.0) with a browser ONNX export; inference stays on the device.
 *
 * Feature contract (assets/voice/shenava/preprocessor.json + export_manifest.json — exact):
 *   16 kHz mono → preemphasis 0.97 → STFT (n_fft 512, win 400 Hann periodic=false, hop 160,
 *   center reflect-pad 256) → magnitude² (no FFT normalisation) → slaney mel 80 (published
 *   filter matrix) → ln(x + 5.960464477539063e-08) → fixed 2005 frames, pad 0.0 →
 *   CTC greedy decode (blank 1024) → SentencePiece join, «▁» → space.
 *
 * The graph is fixed-window (~20 s), not streaming: the utterance is captured with the SAME
 * mic/VAD/denoise pipeline as Vosk (stt.js / denoise.js) and one inference runs at the end.
 * Backend: WebGPU first, WASM fallback (slow — the UI says so).
 */
import { createDenoiser, createSpectralVad, DENOISE_FRAME_MS } from './denoise.js';
import { startCapture, MIC_PROFILES, nearMinFor, TARGET_RATE } from './stt.js';

export const SHENAVA_FIXED_FRAMES = 2005;
const N_FFT = 512; const WIN_LENGTH = 400; const HOP = 160; const N_MELS = 80; const CENTER_PAD = 256;
const PREEMPH = 0.97; const ZERO_GUARD = 5.960464477539063e-08; const BLANK_ID = 1024;
const MAX_SAMPLES = (SHENAVA_FIXED_FRAMES - 1) * HOP + 1; // 20.04 s — the graph's fixed window
const INSTALLED_KEY = (url) => `garcon.voice.shenava.installed:${url}`;
const CACHE_NAME = 'garcon-shenava';
const IDLE_UNLOAD_MS = 5 * 60 * 1000;
// Shared views avoid allocating two typed arrays for every feature value during inference.
const F32_SCRATCH = new Float32Array(1);
const F32_WORDS = new Uint32Array(F32_SCRATCH.buffer);

export const supportsShenava = () => typeof WebAssembly === 'object' && typeof fetch === 'function';
export const shouldUseShenava = (preference) => preference === 'shenava';
/** WebGPU is only worth trying when the browser exposes it AND its (jsep) glue modules exist. */
const webgpuAvailable = () => typeof navigator !== 'undefined' && !!navigator.gpu;
export function isShenavaInstalled(url) {
  try { return localStorage.getItem(INSTALLED_KEY(url)) === '1'; } catch { return false; }
}

/* ---------------------------------------------------------------- float16 */

/** IEEE-754 binary16 bits from a float32 (ORT fp16 tensors take Uint16Array). */
export function f32ToFa16(x) {
  F32_SCRATCH[0] = x;
  const bits = F32_WORDS[0];
  const sign = (bits >> 16) & 0x8000;
  let exp = ((bits >> 23) & 0xff) - 127 + 15; const frac = bits & 0x7fffff;
  if (((bits >> 23) & 0xff) === 0xff) return sign | 0x7c00 | (frac ? 1 : 0); // inf/nan
  if (exp >= 0x1f) return sign | 0x7c00; // overflow → inf
  if (exp <= 0) {
    if (exp < -10) return sign; // flush to zero
    return sign | (((frac | 0x800000) >> (14 - exp)) & 0x3ff);
  }
  return sign | (exp << 10) | (frac >> 13);
}
export function fa16ToF32(h) {
  const sign = (h & 0x8000) ? -1 : 1;
  const exp = (h >> 10) & 0x1f; const frac = h & 0x3ff;
  if (exp === 0) return sign * frac * 2 ** -24;
  if (exp === 0x1f) return frac ? NaN : sign * Infinity;
  return sign * (1 + frac / 1024) * 2 ** (exp - 15);
}

/* ------------------------------------------------------------------ STFT */

/** radix-2 FFT over n samples → magnitude-squared spectrum (bins 0..n/2) */
function makeFft(n) {
  const levels = Math.log2(n) | 0;
  const cos = new Float32Array(n / 2); const sin = new Float32Array(n / 2);
  for (let i = 0; i < n / 2; i++) { cos[i] = Math.cos((2 * Math.PI * i) / n); sin[i] = Math.sin((2 * Math.PI * i) / n); }
  const rev = new Uint16Array(n);
  for (let i = 0; i < n; i++) { let x = i, r = 0; for (let j = 0; j < levels; j++) { r = (r << 1) | (x & 1); x >>= 1; } rev[i] = r; }
  const re = new Float32Array(n); const im = new Float32Array(n);
  return (signal, out) => {
    for (let i = 0; i < n; i++) { re[i] = signal[rev[i]]; im[i] = 0; }
    for (let size = 2; size <= n; size <<= 1) {
      const half = size >> 1; const step = n / size;
      for (let i = 0; i < n; i += size) {
        for (let j = i, k = 0; j < i + half; j++, k += step) {
          const l = j + half;
          const tre = re[l] * cos[k] + im[l] * sin[k];
          const tim = -re[l] * sin[k] + im[l] * cos[k];
          re[l] = re[j] - tre; im[l] = im[j] - tim;
          re[j] += tre; im[j] += tim;
        }
      }
    }
    for (let i = 0; i <= n / 2; i++) out[i] = re[i] * re[i] + im[i] * im[i];
  };
}

/**
 * NeMo-compatible log-mel. `preproc` and `filters` (80×257, row-major) come from the model's
 * own sidecar files (injected in tests). Returns fn(Float32Array @16 kHz) → { data, frames }.
 */
export function createMelExtractor(preproc, filters) {
  const fft = makeFft(N_FFT);
  const power = new Float32Array(N_FFT / 2 + 1);
  // Hann, periodic=false (torch hann_window(periodic=False)), zero-centred inside n_fft
  const winLeft = Math.floor((N_FFT - WIN_LENGTH) / 2);
  const window = new Float32Array(WIN_LENGTH);
  for (let i = 0; i < WIN_LENGTH; i++) window[i] = 0.5 * (1 - Math.cos((2 * Math.PI * i) / (WIN_LENGTH - 1)));
  const fb = filters.map((row) => Float32Array.from(row)); // 80 × 257
  void preproc; // the constants above ARE the published contract; kept for clarity/tests
  return function mel(pcm) {
    const x0 = pcm.length > MAX_SAMPLES ? pcm.subarray(0, MAX_SAMPLES) : pcm;
    // preemphasis on the waveform (NeMo applies it before the STFT)
    const x = new Float32Array(x0.length);
    x[0] = x0[0] || 0;
    for (let i = 1; i < x0.length; i++) x[i] = x0[i] - PREEMPH * x0[i - 1];
    const L = x.length;
    const frames = Math.max(1, Math.min(SHENAVA_FIXED_FRAMES, Math.floor(L / HOP) + 1));
    // reflect-pad 256 both sides (torch center=True, pad_mode reflect)
    const padded = new Float32Array(L + CENTER_PAD * 2);
    for (let i = 0; i < CENTER_PAD; i++) {
      padded[i] = i < L ? x[Math.min(CENTER_PAD - i, L - 1)] : 0;
      padded[L + CENTER_PAD + i] = L - 2 - i >= 0 ? x[Math.max(L - 2 - i, 0)] : 0;
    }
    padded.set(x, CENTER_PAD);
    const frame = new Float32Array(N_FFT);
    const out = new Float32Array(N_MELS * SHENAVA_FIXED_FRAMES); // pad frames stay 0.0 (post-log pad_value)
    for (let t = 0; t < frames; t++) {
      const off = t * HOP;
      frame.fill(0);
      for (let i = 0; i < WIN_LENGTH; i++) frame[winLeft + i] = (padded[off + i] || 0) * window[i];
      fft(frame, power);
      for (let m = 0; m < N_MELS; m++) {
        const row = fb[m]; let acc = 0;
        for (let k = 0; k < power.length; k++) { const w = row[k]; if (w) acc += w * power[k]; }
        out[m * SHENAVA_FIXED_FRAMES + t] = Math.log(acc + ZERO_GUARD);
      }
    }
    return { data: out, frames };
  };
}

/* -------------------------------------------------------------- ctc decode */

/**
 * Greedy CTC over a [T, V] logits view. Drops blank + repeats + SentencePiece specials,
 * joins with «▁» → space. Confidence = mean softmax probability of the emitted tokens.
 * @param {{data: Float32Array|Uint16Array, fp16?: boolean, steps: number, vocab: number}} logits
 */
export function ctcDecode(logits, tokens, blankId = BLANK_ID) {
  const { data, steps, vocab } = logits;
  const at = logits.fp16 ? (i) => fa16ToF32(data[i]) : (i) => data[i];
  const emitted = []; // { token, prob }
  let prev = blankId;
  for (let t = 0; t < steps; t++) {
    const base = t * vocab;
    let best = 0; let bestV = -Infinity;
    for (let v = 0; v < vocab; v++) { const val = at(base + v); if (val > bestV) { bestV = val; best = v; } }
    if (best !== blankId && best !== prev) {
      let mx = bestV; let sum = 0;
      for (let v = 0; v < vocab; v++) sum += Math.exp(at(base + v) - mx);
      emitted.push({ token: best, prob: 1 / sum });
    }
    prev = best;
  }
  let text = '';
  for (const { token } of emitted) {
    const tok = tokens[token];
    if (!tok || tok.startsWith('<')) continue; // <unk>, <spk0>, <blank> …
    if (tok === '▁') text += ' ';
    else if (tok.startsWith('▁')) text += (text && !text.endsWith(' ') ? ' ' : '') + tok.slice(1);
    else text += tok;
  }
  const confidence = emitted.length ? emitted.reduce((s, e) => s + e.prob, 0) / emitted.length : 0;
  return { text: text.replace(/\s+/g, ' ').trim(), ids: emitted.map((e) => e.token), confidence: Number(confidence.toFixed(3)) };
}

/* ------------------------------------------------------------------ model */

let ortModule = null;
let sessionPromise = null;
let assetsPromise = null;
let modelUrlLoaded = null;
let idleTimer = null;
let backendUsed = 'wasm';
let webgpuRejected = false; // set when WebGPU cannot run this fp16 graph → all later loads use WASM

async function fetchWithProgress(url, onProgress, signal) {
  const res = await fetch(url, { cache: 'force-cache', credentials: 'same-origin', signal });
  if (res.status === 204) throw Object.assign(new Error('model intercepted'), { code: 'model_blocked' });
  if (!res.ok || !res.body) throw Object.assign(new Error(`shenava http ${res.status}`), { code: 'model_download' });
  const total = Number(res.headers.get('content-length')) || 0;
  const reader = res.body.getReader();
  const chunks = []; let loaded = 0;
  for (;;) {
    const { done, value } = await reader.read();
    if (done) break;
    chunks.push(value); loaded += value.byteLength;
    onProgress?.({ phase: 'download', loaded, total, ratio: total ? loaded / total : null });
  }
  if (loaded < 1024 * 1024) throw Object.assign(new Error('shenava model too small'), { code: 'model_blocked' });
  const bytes = new Uint8Array(loaded); let o = 0;
  chunks.forEach((c) => { bytes.set(c, o); o += c.length; });
  return bytes;
}

function scheduleUnload() {
  clearTimeout(idleTimer);
  idleTimer = setTimeout(() => { unloadShenavaModel(); }, IDLE_UNLOAD_MS);
}

export function unloadShenavaModel() {
  clearTimeout(idleTimer);
  const p = sessionPromise;
  sessionPromise = null; modelUrlLoaded = null;
  p?.then((m) => { try { m?.session?.release?.(); } catch { /* ignore */ } }).catch(() => {});
}

/** Sidecars (preprocessor, mel matrix, tokenizer) next to the model file. */
async function loadAssets(baseUrl) {
  const dir = baseUrl.replace(/[^/]*$/, '');
  const [pre, mel, tok] = await Promise.all([
    fetch(`${dir}preprocessor.json`, { credentials: 'same-origin' }).then((r) => r.json()),
    fetch(`${dir}mel_filters_slaney_80x257.json`, { credentials: 'same-origin' }).then((r) => r.json()),
    fetch(`${dir}tokens.json`, { credentials: 'same-origin' }).then((r) => r.json()),
  ]);
  return { preprocessor: pre, filters: mel, tokens: tok.tokens, blankId: tok.blank_id ?? BLANK_ID, dir };
}

/**
 * Load (or reuse) the Shenava ONNX session. Reports {phase:'download'|'prepare'}.
 * @returns {Promise<{session, ort, tokens, blankId, mel, backend: 'webgpu'|'wasm'}>}
 */
export async function loadShenavaModel(url, { onProgress } = {}) {
  const full = new URL(url, window.location.href).toString();
  if (sessionPromise && modelUrlLoaded === full) { scheduleUnload(); return sessionPromise; }
  if (sessionPromise) unloadShenavaModel();
  modelUrlLoaded = full;
  sessionPromise = (async () => {
    try { await navigator.storage?.persist?.(); } catch { /* best effort */ }
    if (!assetsPromise) assetsPromise = loadAssets(full);
    const assets = await assetsPromise;
    let bytes = null;
    try {
      if (isShenavaInstalled(full)) {
        const hit = await (await caches.open(CACHE_NAME)).match(full);
        if (hit) bytes = new Uint8Array(await hit.arrayBuffer());
      }
    } catch { bytes = null; }
    if (!bytes?.length) {
      onProgress?.({ phase: 'download', loaded: 0, total: 0, ratio: 0 });
      bytes = await fetchWithProgress(full, onProgress);
      try { // CacheStorage keeps the 219 MB model across sessions; HTTP cache alone is not reliable enough
        const c = await caches.open(CACHE_NAME);
        await c.put(full, new Response(bytes.slice(0), { headers: { 'content-length': String(bytes.length), 'content-type': 'application/octet-stream' } }));
        localStorage.setItem(INSTALLED_KEY(full), '1');
      } catch { /* best effort */ }
    }
    onProgress?.({ phase: 'prepare', ratio: null });
    ortModule = ortModule || await import('onnxruntime-web');
    const ort = ortModule;
    ort.env.wasm.numThreads = 1; // threads need cross-origin isolation; single thread always works
    ort.env.wasm.wasmPaths = assets.dir;
    const buffer = bytes.buffer.slice(bytes.byteOffset, bytes.byteOffset + bytes.byteLength);
    let session = null; let backend = 'wasm'; let webgpuError = null;
    if (!webgpuRejected && webgpuAvailable()) {
      try {
        session = await ort.InferenceSession.create(buffer, { executionProviders: ['webgpu'], graphOptimizationLevel: 'all' });
        backend = 'webgpu';
      } catch (e) { webgpuError = e; session = null; }
    }
    try {
      if (!session) session = await ort.InferenceSession.create(buffer, { executionProviders: ['wasm'], graphOptimizationLevel: 'all' });
    } catch (e) {
      // a failed WebGPU init can leave ORT's shared wasm module poisoned («previous call to initWasm() failed»):
      // the FIRST error is the real cause, so surface it — and reload the page to get a clean module.
      throw Object.assign(new Error(`shenava backend failed: wasm: ${e?.message}; webgpu: ${webgpuError?.message || 'skipped'}`), { code: 'model_load' });
    }
    backendUsed = backend;
    return { session, ort, tokens: assets.tokens, blankId: assets.blankId, mel: createMelExtractor(assets.preprocessor, assets.filters), backend };
  })();
  sessionPromise.catch(() => { sessionPromise = null; modelUrlLoaded = null; });
  const m = await sessionPromise;
  scheduleUnload();
  return m;
}

export const shenavaBackend = () => backendUsed;

/** One fixed-window inference on a 16 kHz buffer (live sessions and offline evaluation share it). */
export async function recognizePcm({ model, pcm }) {
  const { data, frames } = model.mel(pcm);
  const fp16 = new Uint16Array(data.length);
  for (let i = 0; i < data.length; i++) fp16[i] = f32ToFa16(data[i]);
  const feeds = {
    processed_signal: new model.ort.Tensor('float16', fp16, [1, N_MELS, SHENAVA_FIXED_FRAMES]),
    processed_signal_length: new model.ort.Tensor('int64', BigInt64Array.from([BigInt(Math.min(frames, SHENAVA_FIXED_FRAMES))]), [1]),
  };
  let out = null;
  try {
    out = await model.session.run(feeds);
  } catch (e) {
    // some GPUs reject the fp16 graph at RUN time (create succeeds): fall back to a WASM session once
    if (model.backend !== 'webgpu' || webgpuRejected || !modelUrlLoaded) throw e;
    webgpuRejected = true;
    const url = modelUrlLoaded;
    sessionPromise = null; modelUrlLoaded = null;
    const m2 = await loadShenavaModel(url, {});
    out = await m2.session.run(feeds);
  }
  const logits = out.logits; // float16 [1, T, V]
  const T = Number(logits.dims[1]); const V = Number(logits.dims[2]);
  let usable = T;
  try { usable = Math.min(Number(out.encoded_lengths.data[0]), T); } catch { /* keep T */ }
  const r = ctcDecode({ data: logits.data, fp16: true, steps: usable, vocab: V }, model.tokens, model.blankId);
  return { ...r, steps: usable, frames };
}

/* ---------------------------------------------------------------- sessions */

/**
 * One live listening session with Shenava — same shape as startVoskSession:
 * mic → VAD/denoise → (end of speech) → fixed-window inference → Persian text.
 * @param {{model: object}} model  the object returned by loadShenavaModel
 */
export async function startShenavaSession({ model, onLevel, onAutoStop, onDeviceLost, maxMs = 20000, silenceMs = 1300, endpointMs = 700, autoStop = true, micProfile = 'clean', keepAudio = false, nearField = 'normal', minSpeechFrames = 6 }) {
  if (!model?.session) throw Object.assign(new Error('shenava not loaded'), { code: 'model_load' });
  const profile = MIC_PROFILES[micProfile] || MIC_PROFILES.clean;
  const audio = []; let audioLen = 0; const MAX_AUDIO = TARGET_RATE * 25;
  let vadStopped = false; let deviceLost = false; let done = null; let frameCount = 0;
  const vad = createSpectralVad({ silenceMs, endpointMs, maxMs, nearMin: nearMinFor(nearField), minSpeechFrames });
  let autoTimer = 0;
  const den = createDenoiser({
    strength: profile.denoise || 0, bypass: !profile.denoise,
    onFrame: (f) => {
      frameCount++;
      const ended = vad.update(f, performance.now());
      if (autoStop && !vadStopped && ended) {
        vadStopped = true;
        clearTimeout(autoTimer);
        autoTimer = setTimeout(() => onAutoStop?.(), 0);
      }
    },
  });
  const capture = await startCapture((data) => {
    if (!vadStopped) den(data);
    if (audioLen < MAX_AUDIO) { audio.push(data); audioLen += data.length; }
  }, {
    micProfile,
    onLevel: (lvl) => onLevel?.(lvl),
    onDeviceLost: () => { if (!deviceLost) { deviceLost = true; onDeviceLost?.(); } },
  });

  async function finish() {
    if (done) return done;
    vadStopped = true;
    clearTimeout(autoTimer);
    await capture.stop();
    let pcm = null;
    if (audioLen) { pcm = new Float32Array(audioLen); let o = 0; audio.forEach((a) => { pcm.set(a, o); o += a.length; }); }
    const base = {
      words: [], alternatives: [], engine: 'shenava', heardSpeech: vad.heardSpeech, noiseFloor: vad.floor,
      peak: vad.peak, farFrames: vad.farFrames, speechFrames: vad.speechFrames,
      durationMs: frameCount * DENOISE_FRAME_MS, sampleRate: TARGET_RATE, audio: keepAudio ? pcm : null, deviceLost,
    };
    if (!pcm?.length || !vad.heardSpeech) return (done = { ...base, text: '', confidence: 0 });
    // one offline denoise pass over the whole utterance (same strength the live VAD heard)
    const den2 = createDenoiser({ strength: profile.denoise || 0, bypass: !profile.denoise, onFrame: () => {} });
    const clean = den2(pcm);
    const t0 = performance.now();
    const r = await recognizePcm({ model, pcm: clean }).catch((e) => { throw Object.assign(e, { code: e?.code || 'stt_error' }); });
    scheduleUnload();
    return (done = { ...base, text: r.text, confidence: r.confidence || 0, latencyMs: Math.round(performance.now() - t0), steps: r.steps });
  }
  return { stop: finish, abort: () => { finish().catch(() => {}); } };
}
