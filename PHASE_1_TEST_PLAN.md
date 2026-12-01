# Garcon Voice Assistant — Phase 1 Test Plan (Audio Feasibility)

**Duration:** 2–3 weeks  
**Objective:** Validate Vosk speech recognition + audio capture fundamentals on real Android devices in realistic restaurant conditions  
**Scope:** Audio capture, speech recognition accuracy, VAD (voice activity detection), CPU/RAM/battery impact  
**Deliverable:** Go/no-go decision on voice assistant feasibility; recommendation for Phase 2

---

## 1. Test Hypothesis

**Null Hypothesis (H0):** Vosk speech recognition cannot reliably recognize Persian commands in live restaurant noise on budget Android devices.

**Alternative Hypothesis (H1):** Vosk achieves ≥70% accuracy on Persian commands in restaurant noise and does not exhaust device resources (CPU, RAM, battery).

**Success Criteria:** H1 is supported by data; feasibility is validated for Phase 2.

---

## 2. Test Environment & Devices

### Hardware

| Device | Category | RAM | CPU | Availability | Selection Reason |
|--------|----------|-----|-----|--------------|------------------|
| Google Pixel 6a | Mid-range | 6 GB | Snapdragon 765 | Reference | Known performance baseline |
| Redmi Note 9 or Xiaomi Redmi 9T | Budget | 4 GB | Snapdragon 665 | Primary budget test | Typical Indian/Middle East budget device |
| Android 14 AVD | Emulator | 4 GB (allocated) | QEMU (x86-64) | Reference | Compliance check; performance not representative |

### Locations

| Environment | SPL (Est.) | Description | Purpose |
|-------------|-----------|-------------|---------|
| Office (quiet) | 50–60 dB | Minimal background | Baseline / control |
| Restaurant (closed, pre-service) | 60–70 dB | HVAC, ambient | Low-noise scenario |
| Restaurant (lunch service) | 75–85 dB | Kitchen, conversations, dishes | Target realistic scenario |
| Coffee shop (peak hours) | 85–95 dB | High noise | Stress test |

### Speakers

- **2–3 native Persian speakers** (different accents if available)
- **2–3 non-native speakers** (testing accent robustness)
- Each speaker records all test phrases

---

## 3. Test Phrases & Vocabulary

### Test Vocabulary (30 Phrases Total)

Organized by complexity and frequency:

**Table Management (10 phrases):**
1. "میز سه" (table 3)
2. "میز شش سفارش" (table 6's order)
3. "برای میز پنج" (for table 5)
4. "سفارش میز هفت رو بفرست" (send table 7's order)
5. "میزهای باز رو بگو" (tell me open tables)
6. "تغییر به میز چهار" (change to table 4)
7. "میز دو و سه رو ادغام کن" (merge tables 2 and 3)
8. "سفارش میز هشت رو کنسل کن" (cancel table 8's order)
9. "میز نه آماده شد" (table 9 is ready)
10. "میز ده رو صدا بزن" (call table 10)

**Item Order (10 phrases):**
1. "دو تا قهوه" (2 coffees)
2. "یه لاته بزرگ" (1 large latte)
3. "سه تا کروسان شکلاتی" (3 chocolate croissants)
4. "یک پیتزا مخصوص" (1 special pizza)
5. "دو نوشابه سرد" (2 cold sodas)
6. "یه دوغ" (1 yogurt drink)
7. "یک اسپرسو دوبل" (1 double espresso)
8. "سه سلاد سزار" (3 Caesar salads)
9. "یه برگر پنیری" (1 cheese burger)
10. "چهار تا ساندویچ" (4 sandwiches)

**Status & Operations (10 phrases):**
1. "سفارش میز شش رو بگو" (read table 6's order)
2. "تمام سفارشات باز رو نشون بده" (show all open orders)
3. "آماده‌شده رو چند تا هست" (how many ready?)
4. "یه سفارش جدید" (a new order)
5. "ویرایش سفارش" (edit order)
6. "لاته رو کم کن" (remove the latte)
7. "بیشتر شکر" (more sugar)
8. "سفارش ۴۲ برای میز هشت" (order 42 for table 8)
9. "پرداخت شد" (paid)
10. "ببند" (close/finish)

**Complexity Mix:**
- 10 simple (single word or 1–2 number): 33%
- 10 medium (2–3 concepts): 33%
- 10 complex (3+ concepts, multiple conditions): 33%

### Randomization

- Each speaker records each phrase in randomized order
- Repeat each phrase 2 times per speaker (total: 2 speakers × 30 phrases × 2 = 120 utterances)
- Total test set: ~4–5 minutes of audio per device per location

---

## 4. Test Execution Protocol

### Pre-Test Setup

1. **Device Preparation**
   - Full battery charge (100%)
   - Clear cache and background apps
   - Disable animations (Settings → Developer Options)
   - Enable Perfetto or CPU usage monitoring app (e.g., System Monitor)

2. **Audio Setup**
   - Test microphone response (record 10 seconds silence, 10 seconds of tone at 1 kHz)
   - Calibrate SPL meter (if available) or use phone SPL app (e.g., SPL Meter, NIOSH Sound Level Meter)
   - Confirm mic is not obstructed

3. **Baseline Metrics**
   - Record device temp, battery %
   - Log available RAM (free memory)

### Execution: Quiet Office (Baseline)

1. Open Garcon employee app → Garcon floor panel
2. Tap voice assistant component (orb / microphone button)
3. For each test phrase:
   - Speaker says phrase aloud (normal conversational pace)
   - Wait for Vosk to complete recognition
   - Log: spoken phrase, recognized transcript, confidence score, latency (ms)
   - Note: any errors or timeouts
4. Repeat for second speaker
5. Measure:
   - CPU usage (peak, average over test)
   - RAM usage (peak, average over test)
   - Battery drain (% before/after)
   - Time elapsed

**Expected Duration:** ~15–20 minutes

### Execution: Restaurant Scenarios

**Identical protocol to Quiet Office, repeated for each environment:**

1. Restaurant (closed, low noise): ~15 min
2. Restaurant (lunch service): ~15 min (challenging)
3. Coffee shop (peak, stress test): ~15 min

### Performance Monitoring

**Real-Time (During Test):**
- Perfetto CPU trace (1–2 minute samples during recognition)
- RAM monitor (every 10 seconds)
- Battery usage (recorded before/after)

**Post-Test:**
- CPU average/peak over test duration
- RAM peak consumption
- Battery drain % per minute
- Speech recognition success rate

---

## 5. Accuracy Measurement Definitions

### Command Exact Match Rate (Primary Metric)
**Definition:** % of test utterances where the recognized transcript **exactly matches** the spoken phrase (ignoring diacritics and case).

**Examples (Pixel 6a, High-Noise):**
- Spoken: "میز سه" → Recognized: "میز سه" → ✓ MATCH
- Spoken: "میز سه" → Recognized: "میز سه " (trailing space) → ✓ MATCH (normalized)
- Spoken: "میز سه" → Recognized: "میز سه سفارش" → ❌ FAIL (extra words)
- Spoken: "سفارش میز سه" → Recognized: "سفارش میز سه رو" → ❌ FAIL (close but not exact)

**Calculation:**
```
Exact Match Rate = (# exact matches) / (# total utterances) × 100%
```

**Rationale:** Garcon orders are specific; "میز سه" vs "میز سه سفارش" are semantically different and would create different orders. Exact match is the correct metric for production use.

### Word Error Rate (WER, Secondary Metric)
**Definition:** % of words that are incorrect, inserted, or deleted in the recognized transcript compared to the spoken transcript.

**Formula:**
```
WER = (S + D + I) / N
where:
  S = substitutions (wrong word)
  D = deletions (word missing)
  I = insertions (extra word)
  N = total words in reference transcript
```

**Example:**
- Reference: "دو تا قهوه برای میز پنج" (5 words)
- Recognized: "دو تا قهوه برای میز پنج رو" (6 words)
- Errors: 1 insertion (رو)
- WER = 1/5 = 20%

**Rationale:** WER shows how close misrecognitions are to correct. Useful for iterating on acoustic models but not for pass/fail acceptance (only exact match counts for Garcon).

### Partial Correctness Tracking
**Definition:** For failed utterances, classify why they failed to guide improvement.

| Failure Type | Definition | Example | Action |
|-------------|-----------|---------|--------|
| Fully OOV | All or most words unrecognized (gibberish output) | Spoken: "سفارش" → Recognized: "سفارش" (OK, not OOV) |  |
| Partial OOV | 1–2 key words missing | Spoken: "دو تا قهوه" → Recognized: "دو قهوه" (quantity "تا" dropped) | VAD or audio issue? |
| Semantic Reordering | Words present but wrong order | Spoken: "میز سه" → Recognized: "سه میز" | Grammar confusion |
| Trailing Artifacts | Correct + extra words | Spoken: "قهوه" → Recognized: "قهوه برای" | VAD over-extended |
| Mute/Timeout | No recognition returned | Spoken phrase audible but no output | Microphone, timeout, or crash |

**Tracking:** In test report, for each FAIL utterance, log failure type. Use to diagnose root causes (e.g., "70% of failures are trailing artifacts in high-noise" suggests VAD tuning needed).

---

## 5.1 Metrics & Acceptance Criteria

### Primary Metrics

| Metric | Measurement | Quiet Office | Low Noise (Closed) | High Noise (Open) | Coffee Shop (Stress) | Criterion (Pass/Fail) |
|--------|-------------|-------------|------------------|------------------|----------------------|-------|
| **Command Exact Match Rate** | % exact phrase matches (primary accuracy metric per Section 5) | 95%+ | 90%+ | ≥70% | ≥50% | ≥70% in real noise (GO criterion) |
| **Word Error Rate (WER)** | % words incorrect/inserted/deleted (diagnostic per Section 5) | <5% | <8% | <15% | <25% | Informational; guides tuning strategy |
| **Failure Type Breakdown** | % by category: OOV, reordering, artifacts, timeout (diagnostic) | Log all | Log all | Log all; find dominant pattern | Log all | Informs Phase 2 improvements |
| **Confidence Score (Avg)** | Vosk confidence on correct recognition | 0.80+ | 0.75+ | 0.60+ | 0.40+ | N/A (informational) |
| **Latency (P50)** | Median time from end of speech to transcript (ms) | <1000 ms | <1500 ms | <2000 ms | <2500 ms | <3000 ms acceptable |
| **Latency (P95)** | 95th percentile latency | <2000 ms | <3000 ms | <4000 ms | <5000 ms | <4000 ms acceptable |
| **CPU Usage (Avg)** | Average during recognition (%) | <40% | <45% | <50% | <60% | <50% preferred |
| **CPU Usage (Peak)** | Peak during test (%) | <70% | <75% | <80% | <90% | <85% acceptable |
| **RAM Peak Usage** | Maximum RAM consumed during test (MB) | <300 MB | <350 MB | <400 MB | <450 MB | <400 MB on 4 GB device |
| **Battery (Idle Listening Overhead)** | % per hour: (idle+microphone) - (idle baseline), measured on each device | Measure baseline first | Measure baseline first | Measure baseline first | Measure baseline first | <1.5% per hour overhead acceptable |
| **Battery (Active ASR)** | % per minute during active speech recognition (measure 10 sessions, average) | Measure and project to 2-hr shift | Measure and project to 2-hr shift | Measure and project to 2-hr shift | Measure and project to 2-hr shift | <2%/min (allows ~1–2 hour continuous shifts) |

### Secondary Metrics (Diagnostic)

| Metric | Measurement | Notes |
|--------|-------------|-------|
| **False Rejections** | % phrases where Vosk returns no result / timeout | Should be <5%; correlate with audio quality |
| **Native Speaker vs. Non-Native** | Separate Command Exact Match Rate by speaker accent | Expect ≥5% difference; indicates model bias |
| **Phrase Complexity** | Command Exact Match Rate by complexity (simple/medium/hard) | Expect lower accuracy on complex multi-part commands |

### Go/No-Go Criteria

**GO (Proceed to Phase 2):**
- High-noise environment (restaurant lunch): ≥70% success rate
- Latency P50 < 3 seconds
- CPU average < 50%, peak < 85%
- RAM peak < 400 MB on 4 GB device
- **Battery drain (MEASURED, not assumed):**
  - Baseline app idle (no voice): <0.5% per hour (establish on each device first)
  - Microphone idle listening (open AudioRecord, VAD running): <1.5% per hour overhead
  - Active command processing (ASR): <2% per minute (measure separately)
  - **Rationale:** No universal "per-minute" threshold exists; measure baseline first, then isolate microphone + ASR overhead

**NO-GO (Reassess):**
- High-noise environment: <70% success rate
- Latency P95 > 5 seconds
- CPU peak > 85% sustained
- RAM peak > 450 MB (OOM risk on 4 GB)
- **Battery drain (MEASURED):**
  - Microphone overhead > 3% per hour idle (device unsustainable for shift use)
  - Active ASR > 5% per minute (would exhaust 4 GB device in <2 hours)

**CONDITIONAL GO:**
- Medium-noise (closed restaurant): ≥70%, high-noise: 60–70%
- Consider: acceptable for low-noise deployments; may require noise-filtering research for open service

---

## 6. Phase 1b: VAD & AudioRecord Feasibility (Parallel)

**Parallel to Phase 1a (Speech Recognition Testing)**

### Objective
Measure CPU, RAM, battery cost of audio capture + energy-based VAD (no ASR yet).

### Implementation
1. Create minimal Kotlin foreground service:
   - Start `AudioRecord` at 16 kHz, 16-bit mono
   - Compute frame energy every 20 ms
   - Classify as speech/silence using fixed threshold
   - Log metrics to local file
   - Do NOT save audio

2. Test on same devices (Pixel 6a, Redmi Note 9)

### Metrics

| Metric | Target | Notes |
|--------|--------|-------|
| **CPU (Idle Capture)** | <20% average | Service running, no speech detected |
| **CPU (Active VAD)** | <40% average | During speech detection |
| **RAM Overhead** | <50 MB | Service + audio buffer + VAD state |
| **Battery Drain (Idle Listening)** | Measure baseline, then isolate microphone overhead per hour | Each device: baseline idle % per hour, then (idle + AudioRecord) % per hour; delta = microphone overhead |
| **Battery Drain (Active Processing)** | Measure separately during actual ASR recognition | Record battery % during 10 continuous recognition sessions; calculate per-minute average; project to 2-hour shift |
| **VAD Latency** | <50 ms | From audio capture to speech/silence decision |
| **False Positive Rate (Silence → Speech)** | <5% on noise | Restaurant HVAC, dishes should not trigger |
| **False Negative Rate (Speech → Silence)** | <10% on speech | Real speech should be detected |

### Acceptance Criteria

**Phase 1b GO:**
- CPU idle < 20%, active < 40%
- RAM < 50 MB overhead
- Battery < 10% per 8 hours idle (or <0.5% per hour)
- VAD latency < 100 ms
- False positive < 5% on restaurant noise

---

## 7. Phase 1c: Permissions & Lifecycle Review

**Parallel workstream (no functional testing, code review)**

### Checklist

- [ ] `RECORD_AUDIO` permission in AndroidManifest.xml
- [ ] `FOREGROUND_SERVICE_MICROPHONE` permission declared (API 34+)
- [ ] `<service>` element has `android:foregroundServiceType="microphone"`
- [ ] Service calls `startForeground()` **before** opening `AudioRecord`
- [ ] Runtime permission request implemented for `RECORD_AUDIO`
- [ ] `onDestroy()` properly closes `AudioRecord` and calls `stopForeground()`
- [ ] No resource leaks (verified via LeakCanary or Android Profiler)
- [ ] Builds successfully on Android 14 emulator (compliance check)

### Issues Found → Resolution

Any issues found in code review are logged and prioritized:
- **Blocker (Must Fix Before Phase 2):** Permission missing, no runtime request, crashes
- **Important (Should Fix):** Resource leaks, improper lifecycle
- **Nice-to-Have:** Code style, logging, refactoring

---

## 8. Test Data & Privacy

### Data Collection

**Recorded:**
- Transcripts (text output, not audio)
- Confidence scores (0–1)
- Latency (milliseconds)
- CPU/RAM/battery usage (system metrics)
- Device model, Android version, locale

**NOT Recorded:**
- Raw audio files (discarded after recognition)
- Speaker identity (anonymous)
- Location details (generic "restaurant", "office")

### Retention & Deletion

- Test data stored locally on test device (not uploaded)
- Results analyzed and summarized in text report
- Raw audio discarded immediately after test session
- Test report retained for 1 year (reference)
- No raw data sent to external services

### Consent

- Each speaker verbally confirms: "I agree to my voice being used to test this app's speech recognition. My speech will not be recorded; only whether the app understood my words correctly."
- No written consent required for internal testing in office environment
- For live restaurant testing (if Phase 1b uses live audio): explicit manager approval + staff consent required

---

## 9. Test Schedule & Responsibilities

### Week 1: Setup & Quiet Office Baseline

| Day | Task | Owner | Duration |
|-----|------|-------|----------|
| Mon–Tue | Prepare test devices, download app, record test audio | Test Lead | 4 hours |
| Wed | Quiet office baseline on Pixel 6a (2 speakers × 120 utterances) | Test Lead + Speaker | 2 hours |
| Wed | Quiet office baseline on Redmi Note 9 | Test Lead + Speaker | 2 hours |
| Thu | Analyze Week 1 data; identify any blocking issues | Test Lead | 2 hours |
| Fri | Prepare for Week 2 restaurant testing | Test Lead | 1 hour |

### Week 2: Real-World Scenarios

| Day | Task | Owner | Duration |
|-----|------|-------|----------|
| Mon–Tue | Restaurant (closed, low-noise) testing on both devices | Test Lead + Speaker | 4 hours |
| Wed | Restaurant (lunch service, high-noise) testing on both devices | Test Lead + Speaker + Staff | 4 hours |
| Thu | Coffee shop stress test (optional, if budget allows) | Test Lead + Speaker | 2 hours |
| Fri | Initial data analysis, preliminary recommendations | Test Lead | 3 hours |

### Week 3: Analysis & Reporting

| Day | Task | Owner | Duration |
|-----|------|-------|----------|
| Mon–Tue | Detailed metrics calculation, statistical analysis | Test Lead + Analyst | 4 hours |
| Wed | Code review (Phase 1c) on permissions + lifecycle | Android Lead | 2 hours |
| Thu | Write test report + go/no-go recommendation | Test Lead | 4 hours |
| Fri | Review with team; decide Phase 2 direction | Lead + Team | 2 hours |

**Total Effort:** ~40 hours (1 FTE × 1 week)

---

## 10. Test Report Template

### Header
- **Date:** [Test execution period]
- **Devices:** Pixel 6a, Redmi Note 9
- **App Version:** [Garcon version tested]
- **Vosk Model:** vosk-model-small-fa-0.42
- **Test Speakers:** [Names + roles: native / non-native]
- **Locations:** Office, Restaurant (closed), Restaurant (open), [Coffee shop if applicable]

### Executive Summary
[1-paragraph summary: did Vosk work in restaurant noise? Is Phase 2 feasible? Any constraints?]

### Metrics Table
[Detailed metrics from Section 5, organized by device and location]

### Success Rate by Complexity
- **Simple Phrases:** X% (e.g., 92%)
- **Medium Phrases:** Y% (e.g., 78%)
- **Complex Phrases:** Z% (e.g., 64%)

### Performance by Environment
- **Quiet Office:** X% success, latency <Y ms, CPU Z%
- **Low-Noise (Closed):** X% success, latency <Y ms, CPU Z%
- **High-Noise (Open):** X% success, latency <Y ms, CPU Z%
- **Stress (Coffee Shop):** X% success, latency <Y ms, CPU Z%

### Per-Device Analysis
- **Pixel 6a:** Overall success X%, CPU avg Y%, RAM peak Z MB
- **Redmi Note 9:** Overall success X%, CPU avg Y%, RAM peak Z MB

### Notable Failures & Root Cause Analysis
- [Phrase]: "میز شش" consistently misrecognized as "میز شش"
  - Hypothesis: VAD cut off audio early
  - Mitigation: Increase VAD silence timeout

### Conclusion & Recommendation

**GO / NO-GO / CONDITIONAL:**

[State whether criteria from Section 5 were met. If CONDITIONAL, explain constraints.]

**If GO:**
- Proceed to Phase 2: Full native audio service + ASR integration
- Recommended ASR engine: [Vosk native, whisper.cpp, or other]
- Recommended next steps: [List]

**If CONDITIONAL:**
- Vosk works in low-noise environments; high-noise performance marginal
- Options: (a) Proceed with noise filtering research, (b) Defer voice to Phase 3, (c) Investigate whisper.cpp

**If NO-GO:**
- Vosk accuracy insufficient for production use in restaurant noise
- Recommend: (a) Switch to whisper.cpp + benchmark, (b) Abandon on-device ASR; use remote API, (c) Defer voice assistant to next major release

### Raw Data Appendix
- [CSV: phrase, speaker, device, location, transcript, confidence, latency]
- [CPU/RAM traces: summary statistics]
- [Battery log: drain per minute per scenario]

---

## 11. Risk Mitigation

| Risk | Likelihood | Impact | Mitigation |
|------|------------|--------|-----------|
| Device unavailable for testing | Low | High | Arrange backup devices in advance; test on emulator if needed |
| Poor speaker availability | Medium | Medium | Recruit 2–3 speakers from staff; record backup audio |
| Restaurant access denied during service | Medium | Medium | Test during off-hours or get manager approval in advance |
| High noise masks speech | Medium | High | Use prerecorded restaurant audio (coffee shop ambient) instead |
| Perfetto/monitoring tools drain battery | Low | Medium | Run baselines without tools; use system battery API only |
| Test data confusing / metrics unclear | Low | High | Use standardized template; validate calculations with second reviewer |

---

## 12. Success Outcome

**If Phase 1 Succeeds (GO):**

Phase 2 scope:
1. Implement native Kotlin audio service (foreground, with VAD)
2. Add FOREGROUND_SERVICE_MICROPHONE permission + runtime checks
3. Implement RECORD_AUDIO permission request
4. Integrate AudioRecord + Vosk into service
5. Create Capacitor plugin bridge to web component
6. Test E2E: wake-word simulation (manual button) → audio capture → Vosk → transcript → order execution

**Timeline Phase 2:** 4–6 weeks

**If Phase 1 Fails (NO-GO or CONDITIONAL):**

Reconvene team; evaluate options:
- Option 1: Benchmark whisper.cpp (different ASR engine)
- Option 2: Implement noise-filtering preprocessing
- Option 3: Defer voice assistant to post-MVP; ship text-only orders
- Option 4: Use remote ASR (cloud-based, violates "zero paid APIs" requirement)

