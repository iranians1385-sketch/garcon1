# Garcon Voice Assistant — Unresolved Technical Decisions

This document captures architectural decisions that require explicit choice or further investigation.

---

## Decision 1: Wake Word Strategy

### Context
- "هی گارسون" (Hey Garcon) is a 2-syllable Persian phrase
- User expects to activate voice assistant without tapping screen
- Android 12+ background restrictions make always-listening impractical as app-level feature
- openWakeWord has no pretrained Persian model

### Options

#### Option A: Manual Activation (MVP)
- User taps button in web component to start listening
- No wake word; listening starts on user action
- **Pros:** Simple, no training, works now
- **Cons:** Less magical, requires tap every time
- **Effort:** 0 (already implemented)
- **Timeline:** Immediate

#### Option B: Native Wake Word (Custom Trained)
- Collect ~1000 utterances of "هی گارسون" from multiple speakers
- Train openWakeWord model (2–3 weeks)
- Package model with app
- Service wakes up on detection
- **Pros:** Voice-activated, matches competitor experience
- **Cons:** High effort, licensing unclear for commercial trained models, unproven accuracy
- **Effort:** High (audio collection, training, testing)
- **Timeline:** 4–6 weeks
- **Risk:** Licensing for trained model unclear; commercial use not guaranteed

#### Option C: Web-Only Wake Word (WASM)
- Implement wake word detection in JavaScript/WebAssembly
- Runs in browser process
- Service cannot be truly backgrounded (WebView must stay alive)
- **Pros:** Uses existing Vosk ecosystem, immediate
- **Cons:** Battery drain, requires app in foreground, WebView can be killed by Android
- **Effort:** Medium (integration)
- **Timeline:** 2–3 weeks
- **Risk:** Battery drain likely prohibitive; not a true background feature

#### Option D: Hybrid (Button + Wake Word)
- Default: Manual button activation
- Optional: When service is active, also listen for "นึกถึง การคน" secondary phrase (cheaper wake word)
- **Pros:** Flexible, fallback to manual
- **Cons:** Complexity, may be confusing to users
- **Effort:** Medium
- **Timeline:** 3–4 weeks

#### Option E: Skip for MVP, Add Later
- Launch voice assistant without wake word
- Implement button-based activation in Phase 1
- Post-MVP: Decide based on user feedback
- **Pros:** Fastest to market, validates demand before investment
- **Cons:** Feature incomplete vs. competitor products
- **Effort:** 0
- **Timeline:** Immediate

### Recommendation for Garcon

**Decision:** Option A (Manual Activation) for Phase 1, deferred investigation into Option B.

**Rationale:**
- openWakeWord training is doable but non-trivial (requires 2–4 weeks and audio team)
- Option B licensing unclear for commercial use
- Option E (manual) allows validation of voice assistant demand without wake word investment
- Can upgrade to Option B post-MVP if user feedback justifies

**Next Step:** After Phase 1 proves Vosk + audio capture are stable, revisit Option B feasibility with audio team.

---

## Decision 2: ASR Engine (Native Android Service)

### Context
- Vosk is WASM-only (not native)
- whisper.cpp exists as native library but unproven on budget devices
- Silero STT language support unclear for Persian
- All options are free and on-device

### Options

#### Option A: Vosk in WebView (Current)
- Keep existing web component; do not change ASR
- Works today; proven in tests
- **Pros:** Minimal effort, already integrated, known behavior
- **Cons:** ASR stays in WebView, not in native background service; cannot be backgrounded
- **Effort:** 0
- **Timeline:** Immediate
- **Risk:** Cannot do always-listening wake word

#### Option B: Vosk Native (Difficult)
- Port Vosk WASM to native Kotlin via JNI
- Requires embedding JavaScript engine (Hermes, Duktape, GraalVM)
- **Pros:** Native integration, potential for background service
- **Cons:** Complex, maintenance burden, not officially supported by Vosk project
- **Effort:** Very High (4–6 weeks)
- **Timeline:** 6–8 weeks
- **Risk:** May never work reliably; dead-end if issues arise

#### Option C: whisper.cpp
- Use OpenAI Whisper small or base quantized model
- Integrate via JNI (community bindings available)
- Requires benchmarking on budget device
- **Pros:** Better OOV handling, native library, active community
- **Cons:** Larger model, unknown latency on budget devices, peak RAM risky on 4 GB
- **Effort:** Medium–High (2–3 weeks)
- **Timeline:** 4–6 weeks
- **Risk:** OOM on 4 GB budget device; must benchmark first

#### Option D: Hybrid (Fallback)
- Use Vosk in foreground when app active
- Fallback to remote (Google Cloud STT or Gisoo + custom recognizer) if Vosk unavailable
- **Pros:** Resilient, can handle failures gracefully
- **Cons:** Adds complexity, requires internet fallback
- **Effort:** Medium (2 weeks)
- **Timeline:** 3–4 weeks
- **Risk:** Fallback to internet breaks "zero mandatory paid APIs" requirement

#### Option E: Remote Only (MVP Shortcut)
- ASR always runs on server (no on-device ASR)
- Uploads audio, receives transcript
- **Pros:** Simple, proven, offloads compute
- **Cons:** Violates "zero mandatory paid API" requirement, privacy concern, latency, bandwidth
- **Effort:** Low (1 week)
- **Timeline:** 2 weeks
- **Risk:** Fundamentally changes architecture; violates requirements

### Recommendation for Garcon

**Decision:** Validate Vosk (Option A) in Phase 1 before committing to native ASR.

**Phase 1:** Test Vosk in existing web component with real restaurant noise.
- **Success path:** If Vosk works well, keep using it (stay with Option A)
- **Failure path:** If Vosk fails in noise, benchmark whisper.cpp (Option C) in Phase 2

**Why not Option B (Vosk native)?** 
- Effort is very high and risky (embedding JS engine in native code is complex)
- Gain is small (WebView already works; backgrounding doesn't buy much for employee app)
- If Option A (WebView Vosk) proves sufficient, Option B is unnecessary

**Why not Option E (Remote ASR)?**
- Violates stated requirements
- Audio privacy concern for restaurant orders
- Requires internet, which contradicts "hybrid" (on-device + fallback) approach

**Next Step:** Phase 1 determines Vosk viability; Phase 2 (if needed) evaluates whisper.cpp.

---

## Decision 3: Battery & Background Service Duration

### Context
- Restaurant staff expect voice assistant to work throughout shift (6–8 hours)
- Foreground service with continuous microphone drain is expensive
- Android restricts always-listening; manual activation required
- No guaranteed background operation (swiping app kills service)

### Options

#### Option A: User-Initiated Only
- Listening only when user explicitly activates (button tap or hold)
- Service stops 2–5 seconds after silence detected
- No background listening between commands
- **Pros:** Minimal battery drain, clear user control
- **Cons:** Less convenient than always-listening competitors
- **Effort:** 0 (default behavior)
- **Timeline:** Immediate
- **Battery impact:** < 5% per shift (minimal)

#### Option B: Long-Lived Service (Risky)
- Keep service running all shift, continuously listening
- Service survives app swipe (via onTaskRemoved handler)
- Always listening for wake word
- **Pros:** True always-listening experience
- **Cons:** 
  - Battery drain ~20–30% per 8 hours (significant)
  - Device will throttle/kill service (aggressive memory management)
  - Cannot guarantee uninterrupted listening (app swiped, crash, low battery)
  - Android 12+ restrictions make background start unreliable
- **Effort:** High (proper lifecycle, recovery, wake-lock management)
- **Timeline:** 4–5 weeks
- **Risk:** User experience unreliable; battery complaint likely

#### Option C: Hybrid (Tap + Auto-Listen-Timeout)
- User taps to start listening
- Service stays alive 30–60 seconds after last utterance
- Automatically restarts on button tap again
- **Pros:** Reduced taps compared to Option A; still battery-conscious
- **Cons:** Not truly always-listening; complexity
- **Effort:** Medium (timeout management, state tracking)
- **Timeline:** 2–3 weeks
- **Risk:** UX confusion (when does it timeout?)

#### Option D: Shift-Mode Toggle
- User enables "voice shift mode" at start of shift
- Service runs with wake-word only (not microphone open all the time)
- Disables when shift ends or device goes idle
- **Pros:** Explicit user control, compromise between convenience and battery
- **Cons:** Requires training, extra toggle
- **Effort:** Medium (wake word detection, shift management)
- **Timeline:** 4–6 weeks (including wake word work)
- **Risk:** Still depends on wake-word viability

### Recommendation for Garcon

**Decision:** Option A (User-Initiated) for MVP.

**Rationale:**
- Option B (always-listening) is unreliable on Android 12+ and burns battery
- Option A is honest: "Tap to activate" is better than "supposed to be always-listening but isn't"
- Option C adds complexity without clear benefit
- Option D requires wake-word investment (defer to post-MVP)

**User Experience:**
- Single tap = 3–4 seconds of listening; works for most commands
- Or: Press-and-hold for continuous listening
- Both are acceptable for employee app (vs. consumer assistant)

**Post-MVP Enhancement:** After Phase 1 proves concept, revisit Option D (shift mode + wake word) if users request always-listening.

---

## Decision 4: Model Updates & Auto-Download

### Context
- Vosk model is 51 MB; Shenava variant adds 200+ MB
- App size is constrained on budget devices
- Models need periodic updates (accuracy improvements, new languages)
- Download over cellular is expensive; WiFi-only ideal

### Options

#### Option A: Bundle in APK
- Include models in app package (APK size +50–200 MB)
- Available immediately on install
- **Pros:** Always available, works offline from start
- **Cons:** Large APK, slower first install, bloats app for users who don't use voice
- **Effort:** 0
- **Timeline:** Immediate
- **Risk:** Google Play may reject app for size on some markets

#### Option B: Download on First Use (Current)
- Model downloads to IndexedDB/cache on first app launch or voice component open
- Reused across sessions
- **Pros:** Smaller APK, user pays download cost only once
- **Cons:** First-time latency (wait for download), requires internet, poor UX if network fails
- **Effort:** 0 (already implemented)
- **Timeline:** Immediate
- **Risk:** User confusion; no feedback on download progress in current code

#### Option C: Wi-Fi-Only Download
- Download model only on WiFi network
- Prompt user if on cellular
- Cache indefinitely
- **Pros:** Respects data usage, better UX than surprise cellular download
- **Cons:** Users without WiFi cannot use voice feature
- **Effort:** Medium (network detection, download UI, retry logic)
- **Timeline:** 2–3 weeks
- **Risk:** Feature unavailability for cellular-only users

#### Option D: Lazy-Load on-Demand
- Download specific model variant only when user selects it
- Shenava model (if available) downloaded only if user explicitly chooses in settings
- Vosk always available (essential fallback)
- **Pros:** Minimal initial download, users choose which models to enable
- **Cons:** Complex UI, user education required
- **Effort:** Medium (conditional download, settings UI)
- **Timeline:** 2–3 weeks
- **Risk:** Complexity; users may never download optional models

### Recommendation for Garcon

**Decision:** Option B (Download on First Use) for Phase 1, upgrade to Option C (Wi-Fi-Only) for Phase 2.

**Phase 1:**
- Keep current behavior: download on first voice component open
- Add user-visible download progress indicator
- Handle network failures gracefully (show error, allow retry)

**Phase 2 (post-MVP):**
- Implement Wi-Fi-only downloads
- Add setting to allow cellular download (user choice)
- Auto-check for model updates monthly

**Why not Option A (Bundle)?**
- APK size 50–200 MB larger is substantial for budget markets
- Voice is optional feature; don't force all users to download

**Why not Option D (Lazy-Load)?**
- Too complex for MVP; add post-MVP if Shenava licensing clears and user demand exists

---

## Decision 5: Audio Recording Consent & Data Retention

### Context
- Restaurant audio contains customer conversations, prices, names
- Phase 1 testing requires actual restaurant noise recordings
- GDPR / local privacy laws may apply
- Garcon operates internationally (Iran, others)

### Options

#### Option A: No Recording (Limitation)
- Phase 1 tests use only synthetic audio (prerecorded menu items, table numbers)
- No live restaurant recordings
- **Pros:** Zero privacy risk, no consent needed
- **Cons:** Tests don't capture real noise environment; limited realism
- **Effort:** Low (generate test audio)
- **Timeline:** 1 week
- **Risk:** Results may not reflect production reality

#### Option B: Explicit Opt-In Recording (Testing Only)
- During Phase 1, staff explicitly enable "test mode" with warning
- Any audio captured during test is stored locally only
- User reviews recording before test ends; deletes if unwanted
- Recordings deleted after 24 hours automatically
- No upload, no use beyond immediate testing
- **Pros:** Real restaurant noise, explicit consent, minimal retention
- **Cons:** Requires process, staff training, legal review
- **Effort:** Medium (testing protocol, consent UI, deletion logic, legal review)
- **Timeline:** 2–3 weeks
- **Risk:** Privacy compliance burden

#### Option C: Aggregate + Anonymize (Less Useful)
- Capture audio, extract noise signature only (no speech content)
- Discard speech, keep silence/noise samples for tuning
- **Pros:** Noise data without speech privacy risk
- **Cons:** Complex to implement correctly; speech/silence separation imperfect
- **Effort:** High (audio processing, verification)
- **Timeline:** 3–4 weeks
- **Risk:** May capture speech despite filtering

#### Option D: No Live Recording (Use Prerecorded Benchmark)
- Use published restaurant noise samples (YouTube, audio libraries)
- Replay through app's speaker; record back through microphone
- Simulates real conditions without capturing private audio
- **Pros:** Realistic noise, no privacy concern, reproducible
- **Cons:** Simulation != reality; may miss interference patterns
- **Effort:** Low–Medium (find audio, test setup)
- **Timeline:** 1–2 weeks
- **Risk:** Tests may not capture all real-world variables

### Recommendation for Garcon

**Decision:** Option D (Prerecorded Benchmark Audio) for Phase 1.

**Rationale:**
- Avoids privacy/consent complexity
- Still captures meaningful restaurant noise challenge
- Reproducible and repeatable tests
- Fast to implement

**Implementation:**
- Download or create 30–60 minute restaurant audio samples (free sources: YouTube, Zenodo)
- Play through speaker in testing environment
- Record microphone input to measure Vosk performance
- Simulate with phone's own speaker (not ideal) or external speaker (better)

**Post-MVP (if needed):**
- If results inconclusive, design Option B (explicit opt-in recording)
- Implement privacy-first data handling and legal review
- Do not implement without legal review in target markets (Iran, others)

---

## Decision 6: Backend Audio Logging

### Context
- VoiceAssistantController has `sample()` endpoint (opt-in audio storage)
- Currently disabled by default
- Audio samples could improve model tuning
- Privacy / compliance concern

### Options

#### Option A: Disable Completely (MVP)
- Remove or disable audio sample storage
- Rely on transcript logging only
- **Pros:** Zero privacy burden, fast to deploy
- **Cons:** No tuning data for model improvements
- **Effort:** 0
- **Timeline:** Immediate
- **Risk:** None

#### Option B: Explicit Opt-In (Per-Restaurant)
- Restaurant admin explicitly enables audio logging in settings
- Clear disclosure: "Audio samples help improve recognition accuracy"
- User explicitly confirms before capture
- Samples stored for 30 days max, then auto-deleted
- **Pros:** Tuning data available, transparent, GDPR-ish compliance
- **Cons:** Requires admin UI, legal review, data governance
- **Effort:** Medium (settings UI, consent dialog, retention policy, deletion job)
- **Timeline:** 3–4 weeks
- **Risk:** Privacy compliance varies by region

#### Option C: Aggregate Hash Only
- Don't store audio; store only hash of transcript + confidence
- Use hashes to identify patterns without storing audio
- **Pros:** Privacy-preserving, some tuning signal
- **Cons:** Limited value for audio-specific tuning
- **Effort:** Low–Medium
- **Timeline:** 2 weeks
- **Risk:** Not enough signal for real improvements

### Recommendation for Garcon

**Decision:** Option A (Disable Completely) for Phase 1.

**Rationale:**
- MVP focus: prove voice assistant concept, not optimize models
- Audio logging adds privacy/compliance complexity
- Transcript + confidence logs are sufficient for initial tuning

**Post-MVP Decision:**
- If model accuracy improvement is needed, revisit Option B
- Implement with legal review for target markets (Iran may have specific rules)

---

## Decision 7: Error Handling & Fallback Strategy

### Context
- Voice assistant may fail: microphone denied, ASR timeout, network error, order API error
- Need clear user feedback without crashing
- Fallback: manual text input always available
- Fallback: existing web order interface always available

### Options

#### Option A: Best-Effort Quiet Failures
- If voice fails, log error, suggest user retry
- No automatic fallback
- **Pros:** Simple, keeps focus on voice
- **Cons:** User confused if feature stops working
- **Effort:** 0 (current behavior)
- **Timeline:** Immediate
- **Risk:** Bad UX on first permission denial or network error

#### Option B: Cascade to Text Input
- Voice fails → Show text input box
- User types command instead of speaking
- Same NLU processes typed command
- **Pros:** Seamless fallback, same backend
- **Cons:** Changes interaction model; user might not try voice again
- **Effort:** Low (already implemented in VoiceAssistant.vue)
- **Timeline:** 0 (exists)
- **Risk:** None

#### Option C: Cascade to Web Panel
- Voice feature unavailable → Suggest using existing web order interface
- User falls back to traditional tap-to-order UI
- **Pros:** Guaranteed to work, already familiar
- **Cons:** Negates voice convenience
- **Effort:** 0 (manual fallback)
- **Timeline:** Immediate
- **Risk:** None

#### Option D: Retry with Exponential Backoff
- Network error / ASR timeout → Retry up to 3 times with delays
- After 3 failures, show error + suggest fallback
- **Pros:** Resilient to transient failures
- **Cons:** Adds latency and complexity
- **Effort:** Medium (retry logic, error tracking)
- **Timeline:** 2 weeks
- **Risk:** Poor UX if retries are slow

### Recommendation for Garcon

**Decision:** Option B + C (Text fallback available, web panel always an option).

**Implementation:**
- Phase 1: Ensure Option B works (text input in voice component already exists)
- Phase 1: Ensure Option C is always accessible (web panel link visible)
- Clear error messages: "Microphone access denied. Use text input or tap here for web panel."

**No automatic retry (Option D) for Phase 1:**
- Simpler user experience
- Add retry logic post-MVP if needed based on error metrics

---

## Summary of Decisions

| Decision | Option | Timeline | Rationale |
|----------|--------|----------|-----------|
| 1. Wake Word | A (Manual) | Phase 1 | No pretrained Persian model; defer training |
| 2. ASR Engine | A (Vosk WebView) | Phase 1 | Proven, already integrated; test first |
| 3. Background Service | A (User-Initiated) | Phase 1 | Honest UX, respects Android restrictions |
| 4. Model Download | B (First Use) | Phase 1, C (WiFi) Phase 2 | Balance APK size and first-run experience |
| 5. Live Audio Recording | D (Prerecorded) | Phase 1 | Privacy-safe testing |
| 6. Audio Logging | A (Disabled) | Phase 1 | Privacy by default; enable post-MVP if needed |
| 7. Error Fallback | B+C (Text + Web Panel) | Phase 1 | Graceful degradation |

**Next Review Point:** After Phase 1 completes, revisit decisions based on real-world data (Vosk noise tolerance, device constraints, user feedback).

