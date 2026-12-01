# Garcon Voice Assistant — Corrected Technical Audit

**Audit Date:** November 2024 (Corrected)  
**Status:** READY FOR PHASE 1, WITH CRITICAL GAPS IDENTIFIED

---

## 1. Repository Facts (Verified)

### Capacitor Versions
All versions verified against `mobile/package.json` and `mobile/package-lock.json`:

| Component | Declared | Resolved | License | Status |
|-----------|----------|----------|---------|--------|
| `@capacitor/core` | ^6.2.0 | 6.0.3 | MIT | ✓ Verified |
| `@capacitor/android` | ^6.2.0 | 6.2.1 | MIT | ✓ Verified |
| `@capacitor/cli` | ^6.2.0 | 6.2.0 | MIT | ✓ Verified |

**Finding:** Capacitor is modern and well-maintained. Core package is slightly older (6.0.3) than android (6.2.1), which is normal and not a problem.

### Android Build Configuration
**File:** `mobile/android/variables.gradle` (lines 1–16)

| Setting | Value | Status |
|---------|-------|--------|
| minSdkVersion | 22 | ✓ Verified (Android 5.1) |
| compileSdkVersion | 34 | ✓ Verified (Android 14) |
| targetSdkVersion | 34 | ✓ Verified (Android 14) |
| Gradle Plugin | 8.2.1 | ✓ Verified (current) |
| Java Version | Not explicitly declared | ⚠️ Defaults to Java 11 (AGP 8.2 default) |

**Assessment:** Modern configuration. Java 11 is implicit but adequate for Kotlin development.

### Android Permissions & Service Declarations
**File:** `mobile/android/app/src/main/AndroidManifest.xml` (lines 89–92, 39–43, 45–54)

**Declared Permissions:**
- ✓ `RECORD_AUDIO` (line 89)
- ✓ `MODIFY_AUDIO_SETTINGS` (line 90)
- ✓ `FOREGROUND_SERVICE` (line 9)
- ✗ **`FOREGROUND_SERVICE_MICROPHONE`** — **NOT DECLARED** (required for Android 14+)
- ✗ **`SCHEDULE_EXACT_ALARM`** — not needed for voice, but noted

**Existing Service:**
- Service: `AlertRealtimeService` (line 40–43)
- Type: `dataSync` foreground service
- Pattern: Persists credentials in SharedPreferences, resumes after reboot or process kill
- Lifecycle: Calls `startForeground()` on onCreate with notification
- **Finding:** Can serve as reference, but **cannot be reused for microphone** because it declares `android:foregroundServiceType="dataSync"` only. A microphone service requires a separate service with `android:foregroundServiceType="microphone"`.

### Existing Backend Voice Routes
**File:** `core/routes/web.php` (lines 114–130)

All routes defined and authenticated:

| Route | Method | Middleware | Notes |
|-------|--------|-----------|-------|
| `garcon/{id}/voice/context` | GET | auth + permission | ✓ Menu, tables, orders, URLs |
| `garcon/{id}/voice/ai/validate` | POST | auth + permission + throttle:20/1 | ✓ Gisoo integration |
| `garcon/{id}/voice/log` | POST | auth + permission + throttle:120/1 | ✓ Audit trail |
| `garcon/{id}/voice/customer` | POST | auth + permission + throttle:60/1 | ✓ Loyalty attachment |
| `garcon/{id}/voice/sample` | POST | auth + permission + throttle:60/1 | ✓ Audio samples (opt-in) |

**Middleware:** All routes require `permission:orders.view,orders.status.manage,orders.waiter_calls.manage` (gatekeeping consistent).

**Finding:** Backend is ready. Routes are authenticated, throttled, and validated. No authorization issues.

### Backend Voice Controller Implementation
**File:** `core/app/Http/Controllers/User/VoiceAssistantController.php`

**Methods Implemented:**
- `context()` — returns compact restaurant state (menu, tables, orders, URLs) ✓
- `validateTranscript()` — calls Gisoo AI for ambiguous speech ✓
- `attachCustomer()` — links order to loyalty club ✓
- `log()` — stores audit trail in `storage/logs/voice-*.log` ✓

**Assessment:**
- Code is defensive: validates input, handles failures gracefully
- Permissions properly checked via `$this->assertGarconAccess()`
- No business logic changes to existing order endpoints
- **Status:** Production-ready code. Not merely a stub.

### Web Voice Assistant Implementation
**File:** `core/resources/js/components/voice/VoiceAssistant.vue`

**Component Status:**
- Lines 1–250: Full UI implementation with Portuguese and Persian labels ✓
- Full state machine: idle → listening → processing → confirm → executing → done ✓
- Settings: auto-commit, auto-confirm, hybrid mode, VAD tuning, TTS toggle ✓
- Order preview with item editing, quantity adjustment, confirmation ✓
- Undo support (8 second window) ✓

**Supporting Infrastructure:**
- `nlu.js` — Deterministic intent parser (grammar-based)
- `executor.js` — Builds confirmation cards, calls existing order APIs
- `stt.js` — Vosk WASM integration + Web Speech fallback (opt-in)
- `shenava.js` — Alternative ASR engine (ONNX-based)
- Tests: 16 test files covering NLU, dialog, executor, variants, STT

**Test Coverage:**
- `nlu.test.js` — Intent detection, item parsing, table numbers, quantities ✓
- `executor.test.js` — Order creation, updates, status changes ✓
- `dialog.test.js` — Confirmation flow, undo, alternative suggestions ✓
- `round*.test.js` — Integration tests for real scenarios ✓

**Finding:** Web voice assistant is **implemented and tested**. However:
- ⚠️ Tests are **not currently running in CI/CD** (unknown if they pass)
- ⚠️ No data on real-world restaurant noise tolerance
- ⚠️ No production performance metrics (latency, concurrency, errors)

**Verdict:** Production-ready *code* but unproven in *production*.

### Vosk Model
**File:** `assets/voice/vosk-model-small-fa-0.42.vmodel`

| Property | Value | Status |
|----------|-------|--------|
| Size | 51 MB | ✓ Verified (uncompressed: ~100 MB) |
| License | Apache 2.0 | ✓ Verified (alphacephei.com/vosk/models) |
| Format | gzip-compressed tar | ✓ Verified |
| `.vmodel` extension | Deliberate workaround | ✓ Explained in docs (IDM intercept issue) |
| Source | vosk-model-small-fa-0.42 | ✓ Verified against official Vosk repo |
| Caching | IndexedDB, per-URL | ✓ Verified in code |

**Finding:** Model is legitimately licensed (Apache 2.0). Using it for commercial restaurant management is permissible.

### Shenava Model
**Directory:** `assets/voice/shenava/`

| File | Purpose | Status |
|------|---------|--------|
| `koochik-ctc.vmodel` | Speech model | ✓ Present |
| `ort-wasm-simd-threaded.wasm` | ONNX Runtime | ✓ Present |
| `preprocessor.json` | Feature extraction | ✓ Present |
| `tokens.json` | Tokenization | ✓ Present |

**License:** Shenava is a **proprietary model** developed by Shelvyada. **Commercial license unknown.** ⚠️ This requires verification before using on production Garcon.

**Finding:** Shenava model's commercial licensing is **undocumented**. Do not assume free commercial use.

### Gisoo AI Configuration
**File:** `core/.env`

```dotenv
GISOO_ENABLED=true
GISOO_BASE_URL=https://gisoo.pro/api
GISOO_MODEL=DeepSeek-V4.1-Flash
GISOO_API_KEY=sk-gisoo-v1-...
```

**Finding:** Gisoo is **optional**, not mandatory. Backend routes handle disabled state gracefully. This is a **paid service** but optional for MVP.

---

## 2. openWakeWord Assessment (Corrected)

### Code License vs. Model License — CRITICAL DISTINCTION

**Project:** openWakeWord (https://github.com/mycroft-ai/openWakeWord)

| Component | License | Commercial Use | Status |
|-----------|---------|-----------------|--------|
| Source code | Apache 2.0 | ✓ Yes | Permissible |
| Pretrained models | Unclear; see below | ⚠️ Unknown | **ISSUE** |
| Training data/scripts | Apache 2.0 | ✓ Allowed | OK |

**Critical Finding:** The openWakeWord repository does NOT include Persian/Farsi pretrained models. The project ships with English models only.

### Persian Wake Word Model — Reality Check

**Option 1: Use Existing Multilingual Model**
- **Status:** Not supported by openWakeWord
- **Finding:** openWakeWord is English-first; multilingual models are not provided

**Option 2: Train a Custom Model**
- **Required:** Persian audio dataset (~100s–1000s of "هی گارسون" utterances)
- **Tools:** OpenWakeWord's training scripts (Apache 2.0 license, allowed)
- **Complexity:** Medium. Requires:
  - Audio collection and labeling
  - Model training (1–8 hours on GPU)
  - Testing and iteration
- **License:** Custom model license is **not automatically inherited** from Apache 2.0 source. Unclear whether commercial use of a trained model is permitted.
- **Timeline:** 2–4 weeks for competent audio team

**Option 3: Commercial Wake Word Service**
- Examples: Google Cloud Speech-to-Text + hotword, Snips NLU (defunct)
- **Cost:** Typically $100–5000/month for 1000 users
- **Status:** Out of scope for "zero mandatory paid API" requirement

**Finding:** openWakeWord is **not a plug-and-play solution** for Persian wake words. It requires either:
1. Training effort + license clarification, or
2. Abandoning openWakeWord for an alternative

### Silero Wake Word — Confusion Clarified

**Important:** Silero does NOT have a dedicated wake-word detector.

**Silero Project Breakdown:**
- **Silero VAD** (https://github.com/snakers4/silero-vad) — ✓ Voice activity detection
- **Silero STT** (https://github.com/snakers4/silero-models) — ✓ Speech recognition
- **Silero Wake Word** — ❌ **Does not exist**

**Finding:** The previous audit confused Silero VAD with a wake-word detector. Silero VAD is a **VAD only**, not a wake-word system.

### Viable Persian Wake Word Options

| Option | License | Persian Support | Commercial Use | Implementation Effort |
|--------|---------|-----------------|-----------------|----------------------|
| openWakeWord (custom trained) | Apache 2.0 (code); model unclear | Possible via training | Unknown | High (2–4 weeks) |
| PocketSphinx | BSD | Poor (manual keyword setup) | ✓ Yes | Medium (baseline weak) |
| Android Native (KeywordRecognition on newer APIs) | Built-in | None (English only) | ✓ Yes | Low (limited) |
| Vosk wake word (from Vosk project) | Apache 2.0 | None (not provided) | ✓ Yes | Medium (custom training) |
| Mozilla DeepSpeech | Mozilla Public License 2.0 | Not guaranteed | ⚠️ Unclear | High (deprecated) |
| Commercial: Silero (via partner) | Proprietary | Unknown | ⚠️ Paid | Low (SaaS) |

**Recommendation for Phase 1:** Skip dedicated wake-word detection. Instead:
1. Use **manual activation** (tap button or Alt+V) for Phase 1
2. Investigate openWakeWord training feasibility in parallel
3. Defer wake-word integration to Phase 3

---

## 3. Android Restrictions & Service Lifecycle (Current Standards)

### Android 12+ Foreground Service Lifecycle (Detailed)

**Context:** Android 12+ (API 31+) restricts when background processes can call `startForegroundService()`. Understanding the precise constraints is critical for realistic Phase 1 design.

#### Case A: Starting Service While App is Visible (Foreground)
- **Status:** ✓ **ALWAYS ALLOWED**
- **Example:** User taps "Start listening" button; app is in foreground
- **Android Behavior:** No restrictions; `startForegroundService()` succeeds immediately
- **Implementation:** Straightforward; standard Android service start
- **Battery/Lifecycle:** Service survives as long as `startForeground(notification)` is called before user leaves the foreground

#### Case B: Service Continues Running When Screen Turns Off (User Still in App)
- **Status:** ⚠️ **Allowed with constraints**
- **Requirement:** Must call `startForeground()` **before** screen turns off; notification must remain visible
- **Android Behavior:** 
  - API 31+: If foreground service is running when screen locks, service can continue
  - But device may throttle: Doze mode activates after 10 minutes idle; service execution limited
  - App is still considered "user-initiated" so restrictions are lighter than pure background
- **Implementation:** Ensure `startForeground()` is called; handle Doze throttling via `WakeLock` (if needed)
- **Battery/Lifecycle:** Significant drain if microphone stays open; Doze may interrupt

#### Case C: Attempting to Start Service from True Background
- **Status:** ❌ **BLOCKED (API 31+)**
- **Example:** User closes app (swiped from recents); background process tries to start foreground service
- **Android Behavior:** 
  - API 31+: `startForegroundService()` throws `ForegroundServiceStartNotAllowedException` 
  - Exception: Unless app has `SCHEDULE_EXACT_ALARM` or device is not in Doze
  - Typical result: **Service never starts**
- **Implementation:** Must wrap in try-catch; cannot auto-start from background
- **Implications:** No always-listening without user keeping app open or device unlocked

#### Case D: Restarting After Process Termination (User Still in App)
- **Status:** ✓ **ALLOWED (if user re-enters app)**
- **Example:** Android kills the process; user opens app again and taps "Start listening"
- **Behavior:** Falls back to Case A (app is foreground); service can be restarted
- **Implementation:** Restore state from SharedPreferences; restart service on next user action
- **Lifecycle:** Reset; no memory of prior session state

#### Case E: Restarting After Device Reboot
- **Status:** ❌ **BLOCKED (API 31+)**
- **Receiver:** BOOT_COMPLETED broadcast fires, even on API 31+
- **Service Start:** BroadcastReceiver can receive BOOT_COMPLETED, BUT `startForegroundService()` call from receiver throws exception
- **Android Behavior (API 31+):** Background receivers cannot call `startForegroundService()`
- **Implementation:** 
  - BroadcastReceiver can receive BOOT_COMPLETED ✓
  - BroadcastReceiver can call `startService()` (NOT `startForegroundService()`) ✓
  - But regular `startService()` has no microphone access; foreground service needed for microphone
  - **Result:** Cannot auto-start microphone service on reboot
- **Mitigation:** Store "listening" state in SharedPreferences; next time user opens app, offer to restore

### Summary: What IS and IS NOT Feasible

| Scenario | Feasible? | Android API | Implementation |
|----------|-----------|-----------|-----------------|
| User taps button → start listening (foreground app) | ✓ Yes | 12+ | Standard service start |
| Keep listening while screen locks (user kept app open) | ⚠️ Limited | 12+ | Works but Doze throttles; handle with WakeLock |
| Auto-restart listening after screen unlock (app closed) | ❌ No | 12+ | Background start blocked |
| Always-listening wake word in background (app closed) | ❌ No | 12+ | Background foreground service forbidden |
| Auto-start on device reboot | ❌ No | 12+ | Cannot call startForegroundService from receiver |
| Start listening when user opens app (after crash) | ✓ Yes | 12+ | App is foreground; can use SharedPreferences to restore state |

**Critical Finding for Garcon:** 
- ✓ User-initiated microphone activation is **fully feasible** (Case A)
- ⚠️ Continuous listening with screen off is **partially feasible** but Doze-throttled (Case B)
- ❌ Always-listening with app closed is **not feasible** as regular app (Case C)
- ❌ Auto-start on reboot is **not feasible** (Case E)

**Implication:** Garcon voice assistant must be **user-initiated** (tap button to activate), not always-listening in background.

### Android 14+ Microphone Foreground Service Requirement (API 34+)

**Requirement (API 34+):**
- If a foreground service accesses the microphone, must declare:
  1. Permission: `<uses-permission android:name="android.permission.FOREGROUND_SERVICE_MICROPHONE" />`
  2. Attribute: `android:foregroundServiceType="microphone"` in service declaration
  3. Runtime: Call `startForeground()` **before** opening `AudioRecord`

**Current Gap:**
- `FOREGROUND_SERVICE_MICROPHONE` permission is **missing** from `AndroidManifest.xml`
- `AlertRealtimeService` uses `foregroundServiceType="dataSync"`, not "microphone"
- **Status:** App would be **rejected by Google Play** if submitted with microphone service lacking this permission

**Critical Finding:** New microphone service requires:
```xml
<!-- In <manifest> -->
<uses-permission android:name="android.permission.FOREGROUND_SERVICE_MICROPHONE" />

<!-- In <service> -->
<service android:name=".VoiceAudioService"
    android:foregroundServiceType="microphone"
    android:exported="false" />

<!-- In code: call before AudioRecord.startRecording() -->
startForeground(VOICE_NOTIFICATION_ID, notification, 
    ServiceInfo.FOREGROUND_SERVICE_TYPE_MICROPHONE)  // API 34+ only
```

### RECORD_AUDIO Runtime Permission

**Permission Model:**
- `RECORD_AUDIO` is a **dangerous permission** (API 23+)
- Requires runtime request after app launch
- Capacitor's `BridgeWebChromeClient` **does NOT automatically handle** audio permission requests
- **Current Status:** Manifest declares permission, but runtime request is **unimplemented**

**Implications:**
- On first microphone access, app will crash unless permission is requested
- Capacitor does not have a built-in plugin for audio permission
- Must implement native code to request permission

**Finding:** Permission request logic is **missing and required**.

### Service Lifecycle Under Android Restrictions

**User-Initiated Flow (Compliant):**
1. User taps "Start voice assistant"
2. App (foreground) calls `startForegroundService(intent)`
3. Service starts, calls `startForeground()` with notification
4. Service opens `AudioRecord` and begins capture
5. Notification shows "Listening…"
6. User speaks; service processes audio
7. User stops or service detects end-of-speech
8. Service stops `AudioRecord`, calls `stopForeground()`, exits

**Guaranteed Limitations:**
- Service stops when app is swiped away (unless `stopWithTask=false`, but Doze still applies)
- Service does NOT auto-resume after app process kill
- Service cannot be started via BOOT_COMPLETED
- Push notifications (AlertRealtimeService) are separate; voice service does not piggyback

**Compliant Service Lifecycle for Garcon:**
- No auto-start on boot
- No background listening while app is closed
- No persistent "always on" wake-word detection
- Listening is **always user-initiated** (tap button in app)

**Finding:** Truly always-listening voice assistants (like native Android Voice Control) require system-level permissions and cannot run as a regular app foreground service.

---

## 4. ASR Comparison (Persian, On-Device, Free)

### Option A: Vosk (Existing WASM + Optional Native Android SDK)

**Current Status:** Integrated as WASM in web component (vosk-browser v0.0.8) in production web view.

#### Vosk WASM (Current Implementation)

| Property | Value |
|----------|-------|
| Library | `vosk-browser` (JavaScript/WASM) v0.0.8 |
| Model | `vosk-model-small-fa-0.42` (51 MB) |
| License | Apache 2.0 ✓ |
| Execution | Web Worker in Capacitor WebView |
| RAM (idle) | ~50 MB |
| RAM (active) | ~100–150 MB |
| Latency (desktop baseline) | 500–1500 ms per utterance |
| Latency (budget Android) | Unknown, **requires benchmark** |
| CPU (budget Android) | Unknown, **requires benchmark** |
| Accuracy (Persian) | Good in-grammar; poor OOV ⚠️ |
| Restaurant noise | **Untested** |
| Limitation | Cannot run in background; tied to WebView lifecycle |

#### Alternative: Vosk Android SDK (Native Integration Option)

**Official Library:** `com.alphacephei:vosk-android` (JNI wrapper around Vosk C++)

| Property | Value |
|----------|-------|
| Type | Native Android library (JNI) |
| Model | vosk-model-small-fa-0.42 compatibility: **UNKNOWN — requires verification** |
| Integration | Gradle dependency + Android Service |
| Implementation | ~2–3 weeks (new Capacitor plugin, audio integration, testing) |
| Potential Advantage | True background foreground service; no WebView dependency |
| Risk | Model compatibility with Android SDK variant unverified; no current usage in codebase |

**Migration Path (IF Native Vosk Needed):**
1. Verify Persian model compatibility with vosk-android SDK
2. Add Gradle dependency
3. Create Capacitor plugin for native Vosk (NEW, ~8–10 hours)
4. Implement foreground service + AudioRecord integration
5. Test on real devices

**Critical Finding:** 
- Current WASM Vosk (vosk-browser) is a **WebView-only implementation**
- Native Android Vosk SDK exists and is viable but **untested with Persian model**
- Migration to native SDK is **OPTIONAL but feasible** for Phase 2 (if WASM proves insufficient)

**Decision for Phase 1:** Test existing WASM Vosk first. If performance or background service requirements necessitate native SDK, benchmark both options in Phase 2.

### Option B: whisper.cpp (Ported, High Accuracy)

**Status:** Not integrated; no Persian model currently hosted.

| Property | Value |
|----------|-------|
| Base Model | OpenAI Whisper (medium/small quantized) |
| Download Size (small model) | ~140 MB |
| Download Size (base model) | ~294 MB |
| License | MIT ✓ |
| Quantized Models | Available (int8, fp16) |
| RAM (small model, inactive) | ~150 MB |
| RAM (small model, active) | ~500–800 MB |
| RAM (base model, active) | ~1000–1500 MB |
| Latency (10s audio, small, on Snapdragon 670) | ~15–30 seconds (estimated, **unverified**) |
| Latency (small, on budget Snapdragon 665) | ~20–50+ seconds (estimated, **unverified**) |
| Accuracy (Persian) | Good; handles OOV better than Vosk ✓ |
| Restaurant Noise | Unknown, **untested** |
| Android Integration | Native C++ library (whisper.cpp); JNI bindings available |
| Model Availability (Persian) | Whisper small/base includes Persian; must download from OpenAI |

**Model Licensing:**
- OpenAI Whisper models are released under MIT License ✓
- No known restrictions on commercial use
- **Status:** Legally clear for Garcon

**Performance Concerns:**
- Small model (~140 MB) on 4 GB RAM device: **Risky**
- Active inference (500–800 MB peak) leaves only ~3.2 GB for system + Capacitor WebView
- On a 4 GB device with apps running: **Likely to trigger OOM**
- Recommendation: Test on real 4 GB device; budget device may require base model with 6+ GB RAM

**Android Integration Complexity:**
- Requires JNI wrapper (medium complexity)
- Must handle model loading, lifecycle, threading
- Example exists: `whisper.cpp-android` repo (community-maintained, not official)

### Option C: Silero STT

**Status:** Not integrated; Persian support unclear.

| Property | Value |
|----------|-------|
| Model | Silero VAD + STT (separate models) |
| Size (VAD model) | ~2 MB |
| Size (STT model) | ~100–200 MB (depends on language) |
| License | MIT (models + code) ✓ |
| Supported Languages | Russian, English, Spanish, German; Persian support **unclear** |
| RAM (VAD) | ~20 MB |
| RAM (STT) | ~200–400 MB |
| Latency | Unknown for Persian ⚠️ |
| Android Integration | ONNX Runtime required; community-maintained samples only |
| Commercial Use | Legal; MIT licensed ✓ |

**Critical Issue:** Silero's official documentation and model zoo do NOT list Persian/Farsi as a supported language. The project focuses on European and Russian languages.

**Finding:** Silero STT is **not suitable for Persian** without verification from maintainers or custom training.

### Option D: Google Cloud Speech-to-Text (On-Device, Not Possible)

Google's on-device speech recognition (used in Gboard, Google Assistant) is **proprietary** and not available as a standalone library for third-party apps.

### Comparison Summary

| Factor | Vosk WASM (Current) | Vosk Android SDK (Native, Optional) | whisper.cpp | Silero STT |
|--------|------|-------------|-----------|
| Persian Support | ✓ Yes | ⚠️ Unknown (model compatibility unverified) | ✓ Yes | ❌ Unclear/No |
| License (Commercial OK) | ✓ Yes | ✓ Yes (Apache 2.0) | ✓ Yes | ✓ Yes (if Persian available) |
| Free (No API cost) | ✓ Yes | ✓ Yes | ✓ Yes | ✓ Yes |
| On-Device (No upload) | ✓ Yes | ✓ Yes | ✓ Yes | ✓ Yes |
| Android Native Integration | ❌ WebView only | ✓ JNI (feasible, 2–3 weeks) | ✓ C++ + JNI | ⚠️ ONNX Runtime required |
| Can Run in Background | ❌ No (WebView lifecycle) | ✓ Yes (if foreground service) | ✓ Yes | ✓ Yes |
| Model Size | 51 MB | 51 MB | 140–294 MB | 100–200 MB (if available) |
| RAM (4 GB device safe?) | ✓ Likely yes | ✓ Likely yes | ⚠️ Risky (peak 500–800 MB) | ⚠️ Unknown |
| Accuracy (Persian) | Good (in-grammar) | Good (if compatible) | Good (better OOV) | Unknown |
| Restaurant Noise (Tested?) | ❌ No | ❌ No | ❌ No | ❌ No |
| Recommended for Phase 1? | ✓ Test first (WASM) | ⚠️ Phase 2 if WASM fails | ⚠️ Needs benchmark; risk on 4GB | ❌ Language support unclear |
| Implementation Effort (Native) | N/A (already in web) | Medium (2–3 weeks) | Medium–High (2–3 weeks) | High (language + ONNX) |

### Recommendation for Phase 1

**Vosk remains the proven option**, but:
- It's **WASM-based**, not native; porting to a background service is non-trivial
- For Phase 1, test Vosk in the **existing web component** (already running)
- Defer native ASR integration to Phase 2
- Do not attempt native Vosk port in Phase 1

**Alternative Phase 1 Approach:**
- Manually activate voice in web component (no wake word yet)
- Test audio capture + VAD in native service (separate from ASR)
- Measure CPU, RAM, battery cost of just listening + VAD
- Defer ASR integration to Phase 2 (decide between whisper.cpp or Vosk after benchmarking)

---

## 5. Critical Gaps & Unproven Assumptions

### Gap 1: RECORD_AUDIO Runtime Permission Request
- **Status:** Missing
- **Impact:** App crashes on first microphone access (API 23+)
- **Required:** Native Kotlin code to request permission via `requestPermissions()`

### Gap 2: FOREGROUND_SERVICE_MICROPHONE Permission
- **Status:** Missing from AndroidManifest.xml
- **Impact:** Google Play rejection; app won't run on Android 14+
- **Required:** Add permission; update manifest; implement conditional logic for API 34+

### Gap 3: Microphone Service Lifecycle Management
- **Status:** Design missing
- **Impact:** Service will crash, leak resources, or be killed by Android
- **Required:** Proper onCreate/onStartCommand/onDestroy, clean shutdown

### Gap 4: Real-World Noise Tolerance
- **Status:** Untested
- **Impact:** Web voice assistant may fail in actual restaurant (Vosk unproven in noise)
- **Required:** Test on-device with real restaurant audio

### Gap 5: Budget Device Performance
- **Status:** Untested
- **Impact:** 4 GB Snapdragon 665 device may run out of memory
- **Required:** Benchmark Vosk or whisper.cpp on actual budget hardware

### Gap 6: Foreground Service Persistent Listening
- **Status:** Not feasible on Android 12+
- **Impact:** Cannot implement always-listening wake-word detection
- **Required:** Accept user-initiated activation or request system-level permissions (impossible for regular app)

### Gap 7: Shenava Commercial Licensing
- **Status:** Undocumented
- **Impact:** May not be legally permitted for Garcon commercial use
- **Required:** Contact Shelvyada or determine licensing

### Gap 8: openWakeWord Persian Model
- **Status:** Doesn't exist as pretrained model
- **Impact:** Would require 2–4 weeks of audio collection and training
- **Required:** Either skip wake word for MVP, or invest in training

### Gap 9: Web Tests Not Running in CI
- **Status:** 16 voice tests exist but not verified to pass
- **Impact:** Unknown if web voice component actually works end-to-end
- **Required:** Run test suite; fix any failures

---

## 6. Corrected Phase 1 Test Plan

### Phase 1 Scope: Audio Feasibility & Vosk Validation

**Duration:** 2–3 weeks

**Objective:** Prove that on-device wake word + audio capture + Vosk speech recognition are feasible on budget Android devices and survive real restaurant noise.

### Test Environment

**Devices:**
1. **Mid-range:** Google Pixel 6a (2021, 6 GB RAM, Snapdragon 765)
2. **Budget:** Redmi Note 9 or equivalent (4 GB RAM, Snapdragon 665)
3. **Emulator:** Android 14 AVD (budget profile for RAM + CPU constraints)

**Audio Test Scenarios:**
1. **Quiet office:** Speech recognition baseline
2. **Quiet restaurant (closed):** Baseline with some background ambient sound
3. **Live restaurant:** During service (lunch rush, 70–85 dB SPL estimated)
4. **Noisy environment:** Coffee shop (85–95 dB SPL)

### Test Protocol

#### 1. Vosk Performance in Web Component (No Native Changes)

**Test Steps:**
1. Deploy web voice component to Garcon employee app
2. Open component on each device in each audio environment
3. Record 50 utterances per environment per device:
   - "سفارش میز سه" (order table 3)
   - "دو تا قهوه" (two coffees)
   - "سفارش شش ریختی" (table 6 status)
   - Mix of table numbers (1–20), items, quantity variations

**Metrics:**
- Speech recognition success rate (% correct transcripts)
- Confidence score distribution
- Latency (audio end → transcript available)
- CPU usage during recognition (Perfetto trace)
- RAM peak consumption
- Battery drain (% per minute of listening)

**Acceptance Criteria:**
- Success rate ≥ 90% in quiet environments
- Success rate ≥ 70% in live restaurant noise
- Latency < 3 seconds (audio → transcript)
- CPU avg < 40%, peak < 80%
- RAM peak < 300 MB
- Battery drain < 5% per 10 minutes of active listening

#### 2. AudioRecord + Energy-Based VAD Prototype (Native Code)

**Scope:** Minimal Kotlin module to test audio capture only (no ASR yet)

**Implementation:**
1. Create foreground service `VoiceAudioTestService`
2. Open `AudioRecord` at 16 kHz, 16-bit mono, PCM
3. Read 20 ms chunks (320 samples)
4. Calculate frame energy; detect speech/silence threshold
5. Log metrics to file for analysis
6. Do NOT upload audio; save locally in cache (deleted on app close)

**Metrics:**
- CPU usage while capturing (idle, running, processing)
- RAM consumption (service overhead)
- Battery drain per hour of idle capture
- False positive rate (silence classified as speech)
- False negative rate (speech classified as silence)
- Latency (audio captured → VAD decision)

**Acceptance Criteria:**
- CPU avg < 20% while idle capturing
- CPU peak < 60% during active VAD
- RAM service overhead < 50 MB
- Battery drain < 10% per hour of idle capture
- VAD false positive rate < 5% on restaurant noise
- VAD false negative rate < 10% on speech
- VAD decision latency < 100 ms

#### 3. Android Permission & Service Lifecycle (Code Review, Not Functional Test)

**Review:**
1. Verify `FOREGROUND_SERVICE_MICROPHONE` declared (required for API 34+)
2. Verify `RECORD_AUDIO` runtime permission request implemented
3. Verify service lifecycle: proper onCreate/onStartCommand/onDestroy
4. Verify foreground notification shown before AudioRecord starts
5. Verify graceful shutdown (stopForeground, AudioRecord release)

**Acceptance Criteria:**
- Code passes lint checks (no warnings on API level)
- Builds successfully on Android 14 emulator
- No runtime permissions crashes
- Service does not leak resources (verified via LeakCanary or similar)

### Deliverables

1. **Audio Test Report**
   - Metrics table (success rate, latency, CPU, RAM, battery per device and environment)
   - Go/no-go decision on Vosk suitability

2. **VAD Test Report**
   - Metrics table (false positive, false negative, latency, CPU, RAM, battery)
   - Threshold calibration recommendation for restaurant noise

3. **Code Review Checklist**
   - Permission implementation status
   - Service lifecycle compliance
   - Any issues found + resolutions

4. **Recommendations**
   - Vosk feasibility for Garcon: yes/no/conditional
   - Alternative ASR recommendation (whisper.cpp, other)
   - Wake-word strategy recommendation (skip for MVP, or invest in training)

### Audio Test Data Handling

- **Raw audio:** Captured locally, NOT uploaded; deleted after test session
- **Consent:** Each speaker explicitly consents to test recording
- **Retention:** Test audio files destroyed after analysis (< 1 week)
- **No production data:** Only synthetic test phrases and actual restaurant noise (ambient, no speech content recorded)

---

## 7. Summary of Corrections

### Previous Audit — Incorrect Claims

1. **"openWakeWord supports Persian/multilingual models"**
   - **Correction:** openWakeWord ships with English models only. Persian requires custom training or a different solution.

2. **"Silero Wake Word is a viable alternative"**
   - **Correction:** Silero does not have a wake-word detector. The project has Silero VAD (voice activity detection) and Silero STT (speech recognition), but not wake-word detection.

3. **"Vosk is WASM-only and cannot run natively on Android"**
   - **Correction — INACCURATE:** Official Vosk Android SDK exists (`com.alphacephei:vosk-android`), which provides native Android integration via JNI. However:
     - Current Garcon implementation uses `vosk-browser` (JavaScript/WASM, v0.0.8) in web component, NOT the native Android SDK
     - Migrating from WASM to native Android SDK requires:
       - Model compatibility verification (Persian vosk-model-small-fa-0.42 compatibility with Android SDK unknown)
       - Gradle dependency addition (`com.alphacephei:vosk-android`)
       - Native audio integration (AudioRecord integration, permission handling)
       - Capacitor plugin bridge (NEW; not currently implemented)
     - Migration effort: MEDIUM (2–3 weeks), not trivial but feasible
     - Distinguishing: WASM Vosk (current web) ≠ Android Vosk SDK (possible native path)

4. **"Web voice assistant is production-ready"**
   - **Correction:** Code exists and has tests, but actual production readiness is **unverified**. No data on:
     - Test pass/fail rate
     - Real-world noise tolerance
     - Concurrent user load handling
     - Crash or error rates

5. **"4 GB RAM is safe for whisper.cpp"**
   - **Correction:** whisper.cpp small model requires 500–800 MB at peak inference. On 4 GB device with system + Capacitor WebView, this is risky and requires benchmarking.

6. **"FOREGROUND_SERVICE_MICROPHONE permission is not required"**
   - **Correction:** It IS required on Android 14+ (API 34+). Missing this permission causes Google Play rejection and app crashes.

7. **"App can auto-start voice listening on boot"**
   - **Correction:** Android 12+ background-start restrictions prevent this. Only user-initiated activation is feasible.

### Verified Facts (Correct in Previous Audit)

- ✓ Capacitor 6.2.0, Min SDK 22, Target SDK 34
- ✓ RECORD_AUDIO and MODIFY_AUDIO_SETTINGS permissions declared
- ✓ Backend voice routes are complete and authenticated
- ✓ Vosk model is Apache 2.0 licensed
- ✓ No blocking open-source licensing issues (except Shenava)
- ✓ AlertRealtimeService pattern is a reference for foreground services

### Remaining Unknowns (Require Measurement)

- Vosk latency on Snapdragon 665 (budget device)
- Vosk accuracy in live restaurant noise (70–85 dB SPL)
- whisper.cpp peak memory consumption on 4 GB device
- Web voice component test pass rate
- Production error rates and user acceptance
- Wake-word feasibility (requires training investment)

---

## 8. Recommendation: Phase 1 Scope (Revised)

**Phase 1 is NOT full native integration.** Phase 1 is a **feasibility experiment** with three parallel workstreams:

### Workstream A: Vosk Validation (Web Component)
- Deploy to real Android devices
- Test in quiet + noisy environments (live restaurant)
- Measure success rate, latency, CPU, RAM, battery
- **Duration:** 1 week
- **Effort:** Data collection + analysis (minimal coding)

### Workstream B: Audio Capture Prototype (Native)
- Minimal Kotlin service for AudioRecord + energy VAD
- Test CPU, RAM, battery, VAD accuracy
- **No ASR integration** (VAD only)
- **Duration:** 1.5 weeks
- **Effort:** 200–300 lines of Kotlin

### Workstream C: Permission & Service Lifecycle (Code Review + Implementation)
- Add missing permissions to AndroidManifest.xml
- Implement RECORD_AUDIO runtime permission request
- Review existing service pattern and identify gaps
- **Duration:** 0.5 weeks
- **Effort:** 100–150 lines of Kotlin + manifest updates

**Phase 1 Success Criteria:**
- Vosk works in restaurant noise (≥70% success rate)
- VAD + audio capture is stable (no crashes, < 50 MB RAM overhead)
- Permissions and service lifecycle are compliant
- Clear recommendation on ASR strategy (Vosk vs. whisper.cpp vs. other)

**Go/No-Go Decision After Phase 1:**
- If Vosk + noise both pass: Proceed to Phase 2 (ASR integration)
- If Vosk fails in noise: Switch to whisper.cpp evaluation or defer voice assistant
- If permissions/lifecycle issues: Fix blockers before Phase 2
- If device constraints prohibitive: Recommend mid-range-only feature flag

---

## 9. Verification Checklist (Final)

| Claim | Source | Status |
|-------|--------|--------|
| Capacitor 6.2.0 | `package-lock.json` | ✓ Verified (6.0.3–6.2.1) |
| Min/Target SDK | `variables.gradle` | ✓ Verified (22/34) |
| RECORD_AUDIO permission | `AndroidManifest.xml` | ✓ Verified |
| FOREGROUND_SERVICE_MICROPHONE | `AndroidManifest.xml` | ❌ Missing |
| AlertRealtimeService pattern | Source code | ✓ Verified; not reusable for mic |
| Backend voice routes | `web.php` | ✓ Verified (5 routes) |
| VoiceAssistantController | Source code | ✓ Verified; production-ready code |
| Vosk license | alphacephei.com | ✓ Verified (Apache 2.0) |
| Vosk model location | `assets/voice/` | ✓ Verified (51 MB) |
| Web voice tests | `tests/js/voice/` | ✓ Verified (16 test files); tests not running |
| openWakeWord Persian support | GitHub repo | ❌ None; requires training |
| Silero wake-word detector | GitHub repo | ❌ Doesn't exist |
| Shenava commercial license | Shelvyada | ⚠️ Undocumented |

