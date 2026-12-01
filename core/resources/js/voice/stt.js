/**
 * On-device speech-to-text for the waiter voice assistant.
 *
 * Primary engine: Vosk (Kaldi) compiled to WebAssembly, running in its own Web Worker
 * (vosk-browser). The Persian model is self-hosted and persisted by the worker in IndexedDB,
 * so after the first download recognition works offline. The library chunk (~5.8 MB) is only
 * imported when the waiter first presses the mic – it never touches panel load time.
 *
 * Optional engine: the browser's Web Speech API (cloud-backed in Chrome/Edge). Off by default.
 */

import { createDenoiser, createSpectralVad, DENOISE_FRAME_MS } from './denoise.js';

const INSTALLED_KEY = (url) => `garcon.voice.model.installed:${url}`;
const IDLE_UNLOAD_MS = 5 * 60 * 1000;
const SAMPLE_CHUNK = 4096;

let voskModulePromise = null;
let modelPromise = null;
let modelUrlLoaded = null;
let idleTimer = null;

export const isSecureForMic = () => typeof window !== 'undefined' && (window.isSecureContext || location.hostname === 'localhost');
export const hasMicApi = () => typeof navigator !== 'undefined' && !!navigator.mediaDevices?.getUserMedia;
export const hasWebSpeech = () => typeof window !== 'undefined' && !!(window.SpeechRecognition || window.webkitSpeechRecognition);
export const supportsVosk = () => typeof WebAssembly === 'object' && typeof Worker !== 'undefined' && typeof indexedDB !== 'undefined';

export function isModelInstalled(url) {
  try { return localStorage.getItem(INSTALLED_KEY(url)) === '1'; } catch { return false; }
}

function absolute(url) {
  return new URL(url, window.location.href).toString();
}

/**
 * First-run download with a real progress bar. The worker then fetches the same URL, which is
 * served from the HTTP cache (or revalidated with a cheap 304), extracts it once and keeps it in
 * IndexedDB. Subsequent sessions skip this entirely.
 */
async function prefetchWithProgress(url, onProgress, signal) {
  const res = await fetch(url, { cache: 'force-cache', credentials: 'same-origin', signal });
  // Download managers (IDM etc.) answer intercepted archives with an empty 204.
  if (res.status === 204) throw Object.assign(new Error('model intercepted'), { code: 'model_blocked' });
  if (!res.ok || !res.body) throw Object.assign(new Error(`model http ${res.status}`), { code: 'model_download' });
  const total = Number(res.headers.get('content-length')) || 0;
  const reader = res.body.getReader();
  let loaded = 0;
  for (;;) {
    const { done, value } = await reader.read();
    if (done) break;
    loaded += value.byteLength;
    onProgress?.({ phase: 'download', loaded, total, ratio: total ? loaded / total : null });
  }
  if (loaded < 1024 * 1024) throw Object.assign(new Error('model too small'), { code: 'model_blocked' });
}

function scheduleUnload() {
  clearTimeout(idleTimer);
  idleTimer = setTimeout(() => { unloadModel(); }, IDLE_UNLOAD_MS);
}

export function unloadModel() {
  clearTimeout(idleTimer);
  const p = modelPromise;
  modelPromise = null; modelUrlLoaded = null;
  p?.then((m) => { try { m.terminate(); } catch { /* ignore */ } }).catch(() => {});
}

const MODEL_LOAD_TIMEOUT_MS = 4 * 60 * 1000;

/**
 * vosk-browser's createModel() never settles when the worker fails (e.g. a proxy/download manager
 * swallowed the archive). Listen for both outcomes, add a watchdog, and on failure wipe the
 * worker's IndexedDB cache so a half-extracted model can't poison every later attempt.
 */
function createModelSafe(Vosk, url) {
  return new Promise((resolve, reject) => {
    let settled = false;
    const model = new Vosk.Model(url, 0);
    const fail = (why) => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      try { model.terminate(); } catch { /* ignore */ }
      try { localStorage.removeItem(INSTALLED_KEY(url)); } catch { /* ignore */ }
      try { indexedDB.deleteDatabase('/vosk'); } catch { /* ignore */ }
      reject(Object.assign(new Error(why || 'model load failed'), { code: 'model_load' }));
    };
    const timer = setTimeout(() => fail('model load timeout'), MODEL_LOAD_TIMEOUT_MS);
    model.on('load', (m) => {
      if (settled) return;
      if (m?.result) { settled = true; clearTimeout(timer); resolve(model); } else fail('model load failed');
    });
    model.on('error', (m) => fail(m?.error || 'model error'));
  });
}

/** Load (or reuse) the Vosk model. Reports {phase:'download'|'prepare', ratio}. */
export async function loadVoskModel(url, { onProgress, signal } = {}) {
  const full = absolute(url);
  if (modelPromise && modelUrlLoaded === full) { scheduleUnload(); return modelPromise; }
  if (modelPromise) unloadModel();
  modelUrlLoaded = full;
  modelPromise = (async () => {
    try { await navigator.storage?.persist?.(); } catch { /* best effort */ }
    if (!isModelInstalled(full)) await prefetchWithProgress(full, onProgress, signal);
    onProgress?.({ phase: 'prepare', ratio: null });
    voskModulePromise = voskModulePromise || import('vosk-browser');
    const Vosk = await voskModulePromise;
    const model = await createModelSafe(Vosk, full);
    try { localStorage.setItem(INSTALLED_KEY(full), '1'); } catch { /* private mode */ }
    return model;
  })();
  modelPromise.catch(() => { modelPromise = null; modelUrlLoaded = null; });
  const m = await modelPromise;
  scheduleUnload();
  return m;
}

/* ------------------------------------------------------------------ microphone */

/**
 * Mic constraints. 'auto' keeps the browser's echo cancellation (the assistant talks back) and AGC
 * (quiet/far phone mics) but turns the aggressive noise suppressor OFF: it smears consonants and
 * hurts Kaldi more than café noise does. 'raw' disables all processing (good USB/headset mics);
 * 'clean' enables everything (very noisy rooms). Selectable in settings.
 */
/**
 * Browser DSP per profile. `clean` (default) = browser echo cancellation + noise suppression + AGC, then our
 * own Wiener denoiser (denoise.js). `auto` keeps browser NS off (some devices smear consonants) but still runs
 * ours; `raw` = nothing at all (for recording samples / A-B tests).
 */
export const MIC_PROFILES = {
  clean: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, denoise: 0.7 },
  auto: { echoCancellation: true, noiseSuppression: false, autoGainControl: true, denoise: 0.7 },
  raw: { echoCancellation: false, noiseSuppression: false, autoGainControl: false, denoise: 0 },
};
/** near-field gate (frame level a waiter speaking into the device reaches); `far` accepts quieter voices */
export const NEAR_FIELD = { strict: 0.18, normal: 0.12, far: 0.06 };
/** phones (Android Chrome AGC + browser noise suppression + our denoiser) deliver much quieter frames than a laptop mic */
export const MOBILE_NEAR = 0.04;
export const isMobileUA = (ua = (typeof navigator !== 'undefined' ? navigator.userAgent : '')) => /Android|iPhone|iPad|iPod|Mobile/i.test(ua || '');
export function nearMinFor(nearField, ua) {
  const base = NEAR_FIELD[nearField] ?? NEAR_FIELD.normal;
  return isMobileUA(ua) ? Math.min(base, MOBILE_NEAR) : base;
}

/* One AudioContext created/resumed inside the user's tap (mobile autoplay policy): otherwise it can stay
   «suspended» because it is created only after the async model load + permission prompt, and no audio flows. */
let sharedCtx = null;
export function primeAudio() {
  try {
    const Ctx = typeof window !== 'undefined' && (window.AudioContext || window.webkitAudioContext);
    if (!Ctx) return null;
    if (!sharedCtx || sharedCtx.state === 'closed') sharedCtx = new Ctx({ latencyHint: 'interactive' });
    if (sharedCtx.state === 'suspended') sharedCtx.resume().catch(() => {});
    return sharedCtx;
  } catch { return null; }
}

async function openMic(profile = 'auto') {
  if (!hasMicApi()) throw Object.assign(new Error('no mic api'), { code: isSecureForMic() ? 'mic_unsupported' : 'insecure' });
  try {
    return await navigator.mediaDevices.getUserMedia({
      audio: (({ denoise, ...c }) => ({ channelCount: 1, ...c }))(MIC_PROFILES[profile] || MIC_PROFILES.clean),
      video: false,
    });
  } catch (e) {
    const code = e?.name === 'NotAllowedError' || e?.name === 'SecurityError' ? 'mic_denied'
      : e?.name === 'NotFoundError' || e?.name === 'OverconstrainedError' ? 'mic_missing'
        : e?.name === 'NotReadableError' ? 'mic_busy' : 'mic_error';
    throw Object.assign(new Error(e?.message || code), { code });
  }
}

const WORKLET_SRC = `
class GarconTap extends AudioWorkletProcessor {
  constructor(){ super(); this.buf = new Float32Array(${SAMPLE_CHUNK}); this.n = 0; }
  process(inputs){
    const ch = inputs[0] && inputs[0][0];
    if (ch) { for (let i=0;i<ch.length;i++){ this.buf[this.n++] = ch[i]; if (this.n === this.buf.length){ this.port.postMessage(this.buf.slice(0)); this.n = 0; } } }
    return true;
  }
}
registerProcessor('garcon-tap', GarconTap);`;

/**
 * Capture mono PCM from the mic and push it to `onChunk(Float32Array, sampleRate)`.
 * Exposes a live level (0..1) for the waveform orb and simple energy-based VAD.
 */
/**
 * Anti-aliased decimation to the model rate (16 kHz). Feeding Kaldi 44.1/48 kHz makes it resample
 * internally with a cheap filter; doing it here once is cleaner and cuts recogniser CPU ~3x.
 * Windowed-sinc low-pass + fractional-step resampler, state kept across chunks.
 */
export function createResampler(fromRate, toRate = TARGET_RATE) {
  if (!fromRate || fromRate === toRate) return (x) => x;
  const ratio = fromRate / toRate;
  const cutoff = 0.9 / ratio / 2; // normalised to fromRate, 10% guard band below Nyquist of the target
  const half = 16; const taps = [];
  for (let i = -half; i <= half; i++) {
    const sinc = i === 0 ? 2 * cutoff : Math.sin(2 * Math.PI * cutoff * i) / (Math.PI * i);
    const win = 0.54 + 0.46 * Math.cos((Math.PI * i) / half);
    taps.push(sinc * win);
  }
  const norm = taps.reduce((a, b) => a + b, 0); for (let i = 0; i < taps.length; i++) taps[i] /= norm;
  let hist = new Float32Array(half * 2); let pos = 0; // pos: fractional read position into (hist+chunk)
  return (chunk) => {
    const buf = new Float32Array(hist.length + chunk.length); buf.set(hist); buf.set(chunk, hist.length);
    const out = []; let p = pos + half;
    while (p + half < buf.length) {
      const c = Math.round(p); let acc = 0;
      for (let k = -half; k <= half; k++) acc += buf[c + k] * taps[k + half];
      out.push(acc); p += ratio;
    }
    const consumed = buf.length - hist.length;
    pos = p - half - consumed;
    hist = buf.slice(buf.length - half * 2);
    return Float32Array.from(out);
  };
}
export const TARGET_RATE = 16000;

/** Penalise grammar OOVs so clipped hypotheses are retried and never treated as high-confidence. */
export function confidenceAfterUnknowns(confidence, recognizedWords = 0, unknownWords = 0) {
  const score = Math.max(0, Math.min(1, Number(confidence) || 0));
  const known = Math.max(0, Number(recognizedWords) || 0);
  const unknown = Math.max(0, Number(unknownWords) || 0);
  if (!unknown) return score;
  const coverage = known / (known + unknown);
  return Math.min(0.69, score * coverage);
}

export function isReliableTranscription(confidence, unknownWords = 0, threshold = 0.55) {
  return !(Number(unknownWords) > 0) && Number.isFinite(Number(confidence)) && Number(confidence) >= threshold;
}

export async function startCapture(onChunk, { onLevel, onDeviceLost, micProfile } = {}) {
  const stream = await openMic(micProfile);
  // microphone unplugged / revoked / taken by a call while listening
  stream.getAudioTracks().forEach((t) => { t.onended = () => onDeviceLost?.(); });
  const Ctx = window.AudioContext || window.webkitAudioContext;
  const shared = sharedCtx && sharedCtx.state !== 'closed' ? sharedCtx : null;
  const ctx = shared || new Ctx({ latencyHint: 'interactive' });
  // never hang on resume(): without a gesture it may stay pending on mobile
  if (ctx.state === 'suspended') await Promise.race([ctx.resume().catch(() => {}), new Promise((r) => setTimeout(r, 1500))]);
  if (ctx.state !== 'running') throw Object.assign(new Error('audio context suspended'), { code: 'audio_suspended' });
  const source = ctx.createMediaStreamSource(stream);
  const analyser = ctx.createAnalyser();
  analyser.fftSize = 512;
  source.connect(analyser);
  let node = null; let sink = null; let workletUrl = null;
  const resample = createResampler(ctx.sampleRate, TARGET_RATE);
  const deliver = (data) => onChunk(resample(data), TARGET_RATE);
  try {
    workletUrl = URL.createObjectURL(new Blob([WORKLET_SRC], { type: 'application/javascript' }));
    await ctx.audioWorklet.addModule(workletUrl);
    node = new AudioWorkletNode(ctx, 'garcon-tap');
    node.port.onmessage = (e) => deliver(e.data);
    source.connect(node);
    // Keep the worklet pulled by the audio graph without monitoring the microphone.
    sink = ctx.createGain();
    sink.gain.value = 0;
    node.connect(sink);
    sink.connect(ctx.destination);
  } catch {
    try { node?.disconnect(); sink?.disconnect(); } catch { /* ignore */ }
    node = null; sink = null;
    node = ctx.createScriptProcessor(SAMPLE_CHUNK, 1, 1);
    node.onaudioprocess = (e) => deliver(new Float32Array(e.inputBuffer.getChannelData(0)));
    source.connect(node);
    node.connect(ctx.destination);
  }
  const levels = new Uint8Array(analyser.fftSize);
  let raf = 0;
  const tick = () => {
    analyser.getByteTimeDomainData(levels);
    let sum = 0;
    for (let i = 0; i < levels.length; i++) { const v = (levels[i] - 128) / 128; sum += v * v; }
    onLevel?.(Math.min(1, Math.sqrt(sum / levels.length) * 3.2));
    raf = requestAnimationFrame(tick);
  };
  raf = requestAnimationFrame(tick);
  return {
    async stop() {
      cancelAnimationFrame(raf);
      try { node.port && (node.port.onmessage = null); node.disconnect(); sink?.disconnect(); source.disconnect(); analyser.disconnect(); } catch { /* ignore */ }
      stream.getTracks().forEach((t) => { t.onended = null; t.stop(); }); // normal session end is not a device-loss event
      if (workletUrl) URL.revokeObjectURL(workletUrl);
      if (ctx !== sharedCtx) { try { await ctx.close(); } catch { /* ignore */ } } // the shared, gesture-unlocked context is reused
    },
  };
}

/* ------------------------------------------------------------------ sessions */

/**
 * One listening session with Vosk.
 * @returns {{stop:()=>Promise<{text,confidence}>, abort:()=>void}}
 */
/**
 * Adaptive end-of-speech: the noise floor is tracked continuously (slow rise, fast fall), speech is
 * level > floor×2.2 + 0.035, so a noisy café no longer counts as "always talking" and a quiet mic still
 * triggers. The utterance ends `silenceMs` after the last speech, or earlier (endpointMs) once Kaldi
 * itself closed a phrase and the room is quiet again.
 */
export function createVad({ silenceMs = 1300, endpointMs = 700, maxMs = 15000 } = {}) {
  const calib = []; let floor = 0.02; let heard = false; let lastLoud = 0; let started = 0; let finalAt = 0; let loudFrames = 0;
  return {
    get heardSpeech() { return heard; },
    get floor() { return floor; },
    phraseClosed(now) { finalAt = now; },
    /** @returns {boolean} true when listening should stop */
    update(lvl, now) {
      if (!started) { started = now; lastLoud = now; }
      // first ~200 ms: learn the room (people rarely speak before the mic is even open)
      if (now - started < 200) { calib.push(lvl); floor = Math.max(0.003, Math.min(...calib)); return false; /* min: a UI blip can't inflate it */ }
      const speaking = lvl > Math.max(0.05, floor * 2.2 + 0.035);
      // floor follows the room fast downward, slowly upward, and only crawls while "speaking"
      // (so a voice never becomes the floor, but a noise that started mid-session is absorbed in ~30 s)
      if (lvl < floor) floor = floor * 0.9 + lvl * 0.1; else floor = floor * (speaking ? 0.9995 : 0.995) + lvl * (speaking ? 0.0005 : 0.005);
      if (speaking) { loudFrames++; if (loudFrames >= 3) { heard = true; lastLoud = now; } } else loudFrames = 0;
      if (now - started > maxMs) return true;
      if (!heard) return false;
      const quiet = now - lastLoud;
      return quiet > silenceMs || (finalAt > lastLoud - 200 && quiet > endpointMs);
    },
  };
}

/**
 * Shared recognition core used by the live mic session AND the offline evaluator (same code path):
 * 16 kHz PCM → (Wiener denoiser) → Kaldi grammar recogniser (+ optional free recogniser), with the
 * spectral VAD deciding when the utterance is over.
 */
function createCore({ model, grammar, freePass = false, denoise = 0.7, silenceMs = 1300, endpointMs = 700, maxMs = 15000, nearMin = NEAR_FIELD.normal, minSpeechFrames = 6, onPartial, onStop, clock = () => performance.now() }) {
  const finals = []; const freeFinals = [];
  let finalResolve = null; let freeResolve = null;
  const vad = createSpectralVad({ silenceMs, endpointMs, maxMs, nearMin, minSpeechFrames });
  let stopRequested = false;
  const rec = grammar && grammar.length
    ? new model.KaldiRecognizer(TARGET_RATE, JSON.stringify([...grammar, '[unk]']))
    : new model.KaldiRecognizer(TARGET_RATE);
  rec.setWords(true);
  rec.on('result', (m) => {
    const r = m.result || {};
    if (r.text) { finals.push(r); vad.phraseClosed(clock()); }
    if (finalResolve) { const f = finalResolve; finalResolve = null; f(); }
  });
  rec.on('partialresult', (m) => { const p = m.result?.partial; if (p) onPartial?.([...finals.map((f) => f.text), p].join(' ')); });
  // hybrid: an unrestricted recogniser on the same audio gives an alternative hypothesis (vosk-browser has no n-best)
  let free = null;
  if (freePass && grammar?.length) {
    free = new model.KaldiRecognizer(TARGET_RATE);
    free.setWords?.(true);
    free.on('result', (m) => { const r = m.result || {}; if (r.text) freeFinals.push(r); if (freeResolve) { const f = freeResolve; freeResolve = null; f(); } });
  }
  let frameClock = 0;
  const den = createDenoiser({
    strength: denoise || 0, bypass: !denoise,
    onFrame: (f) => {
      frameClock += DENOISE_FRAME_MS;
      if (!stopRequested && vad.update(f, frameClock)) { stopRequested = true; onStop?.(frameClock); }
    },
  });
  return {
    vad,
    get stopRequested() { return stopRequested; },
    get elapsedMs() { return frameClock; },
    push(pcm16k) {
      const clean = den(pcm16k);
      if (clean.length) { rec.acceptWaveformFloat(clean, TARGET_RATE); free?.acceptWaveformFloat(clean, TARGET_RATE); }
      return clean;
    },
    async finish() {
      await new Promise((resolve) => { finalResolve = resolve; rec.retrieveFinalResult(); setTimeout(resolve, 1800); });
      try { rec.remove(); } catch { /* ignore */ }
      if (free) {
        await new Promise((resolve) => { freeResolve = resolve; free.retrieveFinalResult(); setTimeout(resolve, 1200); });
        try { free.remove(); } catch { /* ignore */ }
      }
      const words = finals.flatMap((f) => f.result || []).filter((w) => w.word !== '[unk]');
      const unk = finals.flatMap((f) => f.result || []).filter((w) => w.word === '[unk]').length;
      const text = finals.map((f) => f.text).join(' ').replace(/\[unk\]/g, ' ').replace(/\s+/g, ' ').trim();
      const confidence = words.length ? words.reduce((s, w) => s + (w.conf ?? 1), 0) / words.length : (text ? 0.6 : 0);
      const freeText = freeFinals.map((f) => f.text).join(' ').replace(/\[unk\]/g, ' ').replace(/\s+/g, ' ').trim();
      const freeWords = freeFinals.flatMap((f) => f.result || []);
      const freeConf = freeWords.length ? freeWords.reduce((s, w) => s + (w.conf ?? 1), 0) / freeWords.length : null;
      return {
        text, confidence, words, unk, heardSpeech: vad.heardSpeech, engine: 'vosk', noiseFloor: vad.floor, peak: vad.peak,
        farFrames: vad.farFrames, speechFrames: vad.speechFrames,
        durationMs: frameClock,
        alternatives: freeText && freeText !== text ? [{ text: freeText, source: 'free', confidence: freeConf }] : [],
        freeText, freeConfidence: freeConf, sampleRate: TARGET_RATE,
      };
    },
  };
}

/**
 * Offline recognition of a 16 kHz buffer through exactly the live pipeline (evaluation / sample replay).
 * Stops where the live VAD would stop unless `untilEnd`.
 */
export async function recognizeBuffer({ model, pcm, untilEnd = false, chunk = 4096, ...opts }) {
  let stopAt = null;
  const core = createCore({ model, ...opts, onStop: (t) => { stopAt = t; } });
  for (let o = 0; o < pcm.length; o += chunk) {
    core.push(pcm.subarray(o, Math.min(pcm.length, o + chunk)));
    if (!untilEnd && core.stopRequested) break;
  }
  // flush the denoiser's 16 ms tail with silence
  core.push(new Float32Array(512));
  const res = await core.finish();
  return { ...res, stopAtMs: stopAt };
}

/**
 * One live listening session with Vosk.
 * @returns {{stop:()=>Promise<object>, abort:()=>void}}
 */
export async function startVoskSession({ model, grammar, onPartial, onLevel, onAutoStop, onDeviceLost, maxMs = 15000, silenceMs = 1300, endpointMs = 700, freePass = false, micProfile = 'clean', keepAudio = false, nearField = 'normal', minSpeechFrames = 6 }) {
  const audio = []; let audioLen = 0; const MAX_AUDIO = TARGET_RATE * 25;
  const profile = MIC_PROFILES[micProfile] || MIC_PROFILES.clean;
  let stopped = false; let autoTimer = 0; let deviceLost = false;
  const core = createCore({
    model, grammar, freePass, denoise: profile.denoise, silenceMs, endpointMs, maxMs, minSpeechFrames,
    nearMin: nearMinFor(nearField), onPartial,
    onStop: () => { if (!stopped) { clearTimeout(autoTimer); autoTimer = setTimeout(() => onAutoStop?.(), 0); } },
  });
  const capture = await startCapture((data) => {
    if (stopped) return;
    core.push(data);
    if (keepAudio && audioLen < MAX_AUDIO) { audio.push(data); audioLen += data.length; } // raw input, for replay
  }, {
    micProfile,
    onLevel: (lvl) => onLevel?.(lvl),
    onDeviceLost: () => { if (!stopped) { deviceLost = true; onDeviceLost?.(); } },
  });

  const finish = async () => {
    if (stopped) return null;
    stopped = true;
    await capture.stop();
    const res = await core.finish();
    scheduleUnload();
    let pcm = null;
    if (keepAudio && audioLen) { pcm = new Float32Array(audioLen); let o = 0; audio.forEach((a) => { pcm.set(a, o); o += a.length; }); }
    return { ...res, deviceLost, audio: pcm };
  };
  return { stop: finish, abort: () => { finish(); } };
}

/** Optional cloud-backed Web Speech API session (Chrome/Edge). */
export function startWebSpeechSession({ onPartial, onAutoStop, lang = 'fa-IR' }) {
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  const r = new SR();
  r.lang = lang; r.interimResults = true; r.continuous = false; r.maxAlternatives = 3;
  let finalText = ''; let conf = 0; let resolveEnd; let error = null;
  const ended = new Promise((res) => { resolveEnd = res; });
  r.onresult = (e) => {
    let interim = '';
    for (let i = e.resultIndex; i < e.results.length; i++) {
      const res = e.results[i];
      if (res.isFinal) { finalText += ` ${res[0].transcript}`; conf = res[0].confidence || 0.7; } else interim += res[0].transcript;
    }
    onPartial?.(`${finalText} ${interim}`.trim());
  };
  r.onerror = (e) => { error = e.error; };
  r.onend = () => { resolveEnd(); onAutoStop?.(); };
  r.start();
  return {
    async stop() {
      try { r.stop(); } catch { /* ignore */ }
      await Promise.race([ended, new Promise((res) => setTimeout(res, 2500))]);
      if (error && !finalText) throw Object.assign(new Error(error), { code: error === 'not-allowed' ? 'mic_denied' : error === 'network' ? 'network' : 'stt_error' });
      return { text: finalText.trim(), confidence: conf, engine: 'webspeech', heardSpeech: Boolean(finalText.trim()) };
    },
    abort() { try { r.abort(); } catch { /* ignore */ } },
  };
}

/* ------------------------------------------------------------------ speech output */

let faVoice;
export function persianVoice() {
  if (typeof speechSynthesis === 'undefined') return null;
  if (faVoice !== undefined && faVoice !== null) return faVoice;
  faVoice = speechSynthesis.getVoices().find((v) => /^fa(-|_|$)/i.test(v.lang) || /persian|farsi/i.test(v.name)) || null;
  return faVoice;
}

export function speak(text) {
  const v = persianVoice();
  if (!v || !text) return false;
  try {
    speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text);
    u.voice = v; u.lang = v.lang; u.rate = 1.05;
    speechSynthesis.speak(u);
    return true;
  } catch { return false; }
}
/** Speak and resolve when finished (or after `maxMs`), so a follow-up mic session does not hear the TTS. */
export function speakAndWait(text, maxMs = 3500) {
  const v = persianVoice();
  if (!v || !text) return Promise.resolve(false);
  return new Promise((resolve) => {
    let done = false; const end = (r) => { if (!done) { done = true; resolve(r); } };
    try {
      speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(text);
      u.voice = v; u.lang = v.lang; u.rate = 1.1;
      u.onend = () => setTimeout(() => end(true), 150);
      u.onerror = () => end(false);
      speechSynthesis.speak(u);
      setTimeout(() => end(true), maxMs);
    } catch { end(false); }
  });
}

/** 16-bit PCM mono WAV from float samples (for the opt-in local tuning samples). */
export function encodeWav(samples, rate = TARGET_RATE) {
  const buf = new ArrayBuffer(44 + samples.length * 2); const v = new DataView(buf);
  const str = (o, t) => { for (let i = 0; i < t.length; i++) v.setUint8(o + i, t.charCodeAt(i)); };
  str(0, 'RIFF'); v.setUint32(4, 36 + samples.length * 2, true); str(8, 'WAVE'); str(12, 'fmt ');
  v.setUint32(16, 16, true); v.setUint16(20, 1, true); v.setUint16(22, 1, true); v.setUint32(24, rate, true);
  v.setUint32(28, rate * 2, true); v.setUint16(32, 2, true); v.setUint16(34, 16, true); str(36, 'data'); v.setUint32(40, samples.length * 2, true);
  for (let i = 0; i < samples.length; i++) { const x = Math.max(-1, Math.min(1, samples[i])); v.setInt16(44 + i * 2, x < 0 ? x * 0x8000 : x * 0x7fff, true); }
  return new Blob([buf], { type: 'audio/wav' });
}
