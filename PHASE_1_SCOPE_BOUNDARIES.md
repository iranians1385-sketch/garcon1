# Phase 1 Scope Boundaries — What's Included, What's Not, and Why

**Status:** PHASE 1 PREPARATION COMPLETE  
**Focus:** Feasibility testing on real devices; no production integration yet

---

## What IS Included in Phase 1 ✓

### 1. AudioRecord + VAD Prototype (Isolated Service)
- **Purpose:** Measure CPU, RAM, battery cost of audio capture + simple energy-based VAD
- **Scope:** Kotlin foreground service (isolated namespace)
- **Code:** VoiceTestService.kt + VoiceTestActivity.kt
- **Not connected to:** Production orders, customer data, business logic
- **Output:** CSV metrics file with energy levels, speech/silence decisions, timestamps
- **Uninstall:** Simple `adb uninstall ir.callbell.voicetest`

### 2. Vosk WASM Testing (Using Existing Web Component)
- **Purpose:** Measure Vosk recognition accuracy, latency, confidence in real restaurant noise
- **Scope:** Test existing VoiceAssistant.vue component; no changes to implementation
- **Code:** Test procedures only (no code changes)
- **Devices:** Pixel 6a, Redmi Note 9
- **Test Phrases:** 30 Persian restaurant commands (standardized dataset)
- **Scenarios:** Office quiet, restaurant low/high-noise, coffee shop stress test
- **Output:** CSV with transcripts, confidence, match rates, CPU/RAM/battery metrics

### 3. ADB Measurement Infrastructure
- **Purpose:** Collect CPU, RAM, battery metrics during testing
- **Scope:** Shell scripts for data collection
- **Code:** phase1_adb_measurements.sh (Bash, no compilation needed)
- **Output:** Time-series CSV files with measurements every 2–10 seconds

### 4. Documentation
- Build instructions
- Test execution guide
- Dataset with 30 test phrases
- CSV templates for data entry
- Go/No-Go decision framework

### 5. Vosk Android SDK Compatibility Investigation
- **Purpose:** Understand viability of native Android SDK (potential Phase 2 option)
- **Scope:** Research-only; no code changes
- **Output:** VOSK_ANDROID_COMPATIBILITY.md (analysis, not implementation)
- **Decision:** Defer actual migration to Phase 2 (if Phase 1 WASM testing indicates need)

---

## What IS NOT Included in Phase 1 ✗

### 1. Full Native Audio Service Integration
- ❌ **Why not:** Phase 1 goal is feasibility measurement, not implementation
- ❌ **Decision:** Test WASM first (already works); if unsuitable, benchmark alternatives in Phase 2
- ❌ **Code:** No new Android service for production use yet
- ❌ **Risk:** Premature optimization; Phase 1 might show WASM is sufficient

### 2. Wake-Word Detection
- ❌ **Why not:** openWakeWord has no Persian pretrained model; requires 2–4 weeks training investment
- ❌ **Decision:** Use manual button activation for Phase 1 feasibility testing
- ❌ **Phase 2/3:** Revisit wake-word if user testing validates demand
- ❌ **Assumption:** "هی گارسون" wake word can wait; voice activation works first

### 3. Vosk Android SDK Native Port
- ❌ **Why not:** Phase 1 tests existing WASM; unknown if Phase 2 needs native
- ❌ **Model Compatibility:** Unverified with Persian model; requires investigation
- ❌ **Effort:** 2–3 weeks; only justified if WASM fails Phase 1
- ❌ **Decision:** If Phase 1 shows WASM adequate, no native port needed; if inadequate, evaluate whisper.cpp vs. Vosk Android SDK

### 4. whisper.cpp Integration
- ❌ **Why not:** Phase 1 validates Vosk first (proven baseline)
- ❌ **Phase 2 Option:** If Vosk fails, benchmark whisper.cpp as fallback
- ❌ **Risk:** Larger model (140–294 MB); unknown latency on budget device
- ❌ **Effort:** Deferred until Phase 1 results indicate failure

### 5. Production Order Execution Changes
- ❌ **Why not:** Phase 1 is measurements only; no order flow changes
- ❌ **Testing:** Uses dummy test phrases (table 3, 2 coffees, etc.), not real orders
- ❌ **Isolation:** Test app is separate namespace; zero impact on production
- ❌ **Decision:** Phase 2 integrates with backend after Phase 1 validates front-end

### 6. Backend Voice Route Modifications
- ❌ **Why not:** Existing routes (VoiceAssistantController) work unchanged
- ❌ **Testing:** Web voice component uses existing backend as-is
- ❌ **Phase 2:** Only then evaluate scaling, rate-limiting, or new endpoints
- ❌ **Risk:** Phase 1 might show backend is already bottleneck; premature to optimize

### 7. Shenava Model Licensing Verification
- ❌ **Why not:** Shenava is optional fallback; not needed for Phase 1
- ❌ **Phase 1:** Uses only Vosk (Apache 2.0, verified)
- ❌ **Phase 3:** If Shenava becomes relevant post-MVP, separate legal review required
- ❌ **Assumption:** Vosk is primary ASR; Shenava is research-only

### 8. Always-Listening Background Service
- ❌ **Why not:** Android 12+ restrictions make true always-listening infeasible for regular apps
- ❌ **Realistic:** User-initiated activation (tap button) is the only compliant approach
- ❌ **Phase 1 Tests:** Screen on/off, Doze mode — to understand limits
- ❌ **Decision:** Won't attempt backgrounded listening in Phase 1; document constraints clearly

### 9. Capacitor or WebView Changes
- ❌ **Why not:** Phase 1 tests existing implementation without modifications
- ❌ **Assumption:** Current Capacitor 6.2.0 and WebView behavior is adequate
- ❌ **Phase 2:** Only upgrade if Phase 1 reveals compatibility issues
- ❌ **Risk:** Changing Capacitor could break other features; test current state first

### 10. Automated CI/CD Testing
- ❌ **Why not:** Phase 1 requires real devices; emulator results don't reflect production
- ❌ **Real-device constraint:** Pixel 6a + Redmi Note 9 must be tested physically
- ❌ **Doze simulation:** Emulator cannot reliably simulate Doze mode or battery behavior
- ❌ **Noise testing:** Prerecorded restaurant audio must be played through real microphone

---

## Explicit Non-Goals for Phase 1

| Non-Goal | Reason | Deferred To |
|----------|--------|-----------|
| **Production launch** | Phase 1 is research only | Phase 2 (approval needed) |
| **User acceptance testing** | Need feasibility validation first | Phase 3 (post-MVP) |
| **Multi-language support** | Focus on Persian only | Phase 3+ (if scaling) |
| **Performance optimization** | Measure baseline first; optimize after known bottleneck | Phase 2 |
| **Offline-only ASR** | Vosk is on-device; remote API fallback deferred | Phase 2 |
| **Integration with POS systems** | No restaurant systems involved; test app only | Phase 2 |
| **Compliance/audit trail** | Security review deferred to Phase 2 | Phase 2 |
| **Scale testing (1000+ concurrent users)** | Phase 1: single user on 2 devices | Phase 3+ |

---

## Protection Against Scope Creep

**Production Code Isolation Checklist:**

- ✓ Test service uses separate namespace: `ir.callbell.voicetest` (NOT `ir.callbell.panel`)
- ✓ Test APK is installable independently; can be uninstalled cleanly
- ✓ No modifications to:
  - AndroidManifest.xml (existing services)
  - Production activities or services
  - Database or SharedPreferences (production)
  - Order APIs or business logic
  - Vosk WASM integration (unchanged)
- ✓ Test code is in separate directory: `java/ir/callbell/voicetest/` (not mixed with production)
- ✓ Test data stored in test app's private directory (not accessible to production app)
- ✓ Zero dependencies: Metrics collected locally via AudioRecord (no backend calls from test service)

**Reversibility:**
- Test app: `adb uninstall ir.callbell.voicetest`
- AndroidManifest: Remove test entries (3 lines added, can be removed)
- Source files: Delete `java/ir/callbell/voicetest/` directory
- Layout: Delete `activity_voice_test.xml`
- After cleanup: Production app operates unchanged

---

## Phase 1 Success Definition

**Phase 1 is successful if:**

1. ✓ AudioRecord prototype builds and installs without error
2. ✓ Service can capture audio and compute VAD metrics
3. ✓ CSV metrics are generated and retrievable via ADB
4. ✓ Vosk WASM achieves ≥70% accuracy in high-noise restaurant scenario
5. ✓ Latency, CPU, RAM, battery measurements are collected for all scenarios
6. ✓ Device comparison (Pixel 6a vs. Redmi Note 9) is complete
7. ✓ No production code changes occurred
8. ✓ PHASE_1_RESULTS.md can be written with clear Go/No-Go recommendation

**Phase 1 is NOT successful if:**

- ❌ Test APK cannot build or crashes on launch
- ❌ AudioRecord fails to initialize (permission denied, mic unavailable)
- ❌ CSV metrics not generated or missing critical data
- ❌ Vosk accuracy drops below 50% in high-noise (likely NO-GO)
- ❌ CPU exceeds 85% sustained (resource exhaustion)
- ❌ RAM exceeds 400 MB peak on 4 GB device (OOM risk)
- ❌ Battery drains faster than 3% per hour idle listening (unsustainable)
- ❌ Production code was modified (isolation breach)

---

## Phase 1 → Phase 2 Transition Criteria

**PROCEED TO PHASE 2 IF:**
- Command Exact Match Rate ≥70% in restaurant high-noise
- CPU average <50%, peak <85%
- RAM peak <400 MB
- Battery drain <1.5% per hour (idle) and <2% per minute (active)
- **Decision:** GO → Full native integration, microphone service, possible Vosk Android SDK evaluation

**REASSESS IF:**
- Command Exact Match Rate 60–70% (marginal)
- CPU/RAM borderline (45–50% CPU, 350–400 MB RAM)
- Battery drain acceptable but tight (<1.5% idle, <2.5% active)
- **Decision:** CONDITIONAL → Investigate specific issues, add noise filtering, constrain to specific devices

**RETURN TO DRAWING BOARD IF:**
- Command Exact Match Rate <60% (fundamentally inadequate)
- CPU peak >90% sustained
- RAM peak >450 MB (OOM on 4 GB)
- Battery drain >3% per hour (shift-length battery life impossible)
- **Decision:** NO-GO → Evaluate whisper.cpp, defer voice assistant, or use remote ASR

---

## Why These Boundaries Matter

1. **Isolation Protects Production:** Test code is completely separate; failure in Phase 1 cannot affect live restaurant orders
2. **Reversibility Enables Iteration:** Test app can be uninstalled instantly; no lasting impact
3. **Real-Device Validation:** Phase 1 uses actual hardware (Pixel 6a, Redmi Note 9) because emulator metrics are misleading
4. **Clear Decision Gate:** Go/No-Go framework ensures Phase 2 only starts if Phase 1 validates feasibility
5. **No Premature Optimization:** Phase 1 tests existing WASM before investing in native ports
6. **Scope Control:** Prevents scope creep (wake-word, always-listening, production integration) until Phase 1 proves viability

---

## Approval Checkpoint

**You can proceed with Phase 1 if you confirm:**

- [ ] You have read PHASE_1_EXECUTION_GUIDE.md
- [ ] You have access to Pixel 6a and Redmi Note 9 (or equivalents)
- [ ] You can dedicate 2–3 weeks to testing (not continuous, staged)
- [ ] You will not modify production Garcon code during Phase 1
- [ ] You will provide measurement CSV and metrics after each session
- [ ] You understand Phase 1 is RESEARCH, not production deployment
- [ ] You will halt Phase 1 if any blocker (NO-GO criterion) is detected

**Upon Phase 1 completion:**
- You provide: Measurement CSVs, metrics files, notes
- I provide: PHASE_1_RESULTS.md with go/no-go decision
- **Next:** You and team decide whether to proceed to Phase 2 based on recommendation

---

**Status: READY FOR PHASE 1 EXECUTION**  
All deliverables prepared. Awaiting your confirmation to begin.
