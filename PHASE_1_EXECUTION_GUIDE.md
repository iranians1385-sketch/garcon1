# Phase 1 Execution Guide — Complete Workflow

**Status:** READY FOR PHYSICAL-DEVICE TESTING  
**Objective:** Measure Vosk WASM accuracy, CPU/RAM/battery impact, and AudioRecord VAD performance  
**Duration:** 2–3 weeks (estimated)  
**Hardware Required:** Pixel 6a + Redmi Note 9 (or equivalent)

---

## Pre-Execution Checklist

- [ ] Android Studio installed (Flamingo or later)
- [ ] ADB installed and in system PATH
- [ ] Test devices available (Pixel 6a, Redmi Note 9)
- [ ] USB cables for device connection
- [ ] USB debugging enabled on both devices
- [ ] Prerecorded noise files downloaded (office, restaurant, coffee shop)
- [ ] Persian script/phonemes tested for input (if manual entry needed)
- [ ] Spreadsheet template created (Google Sheets or CSV)
- [ ] Bash or batch shell available on test computer

---

## Workflow Timeline

### Week 1: Setup & Baseline Testing

**Day 1–2: Build & Install**
1. Build isolated AudioRecord prototype APK (PHASE_1_BUILD_INSTRUCTIONS.md)
2. Install on both devices
3. Verify app launches without crashes
4. Test RECORD_AUDIO permission request
5. **Output:** Working APK on both devices

**Day 3: Baseline Measurements (AudioRecord VAD)**
1. Start recording in quiet office (no background noise)
2. Speak 30 phrases continuously (30–60 seconds)
3. Collect CPU, RAM, battery metrics (use scripts in scripts/phase1_adb_measurements.sh)
4. Pull metrics CSV from device
5. Document: CPU avg/peak, RAM peak, battery drain
6. **Output:** Baseline metrics CSV (no noise)

**Day 4–5: Noise Scenario Testing (AudioRecord)**
1. Play prerecorded office ambient noise (50–60 dB)
2. Repeat test from Day 3
3. Repeat for restaurant low-noise (60–70 dB)
4. Repeat for restaurant high-noise (75–85 dB)
5. Document failure types if VAD misfires
6. **Output:** 4 × metrics CSV (one per noise scenario)

### Week 2: Vosk WASM Testing (Phase 1a)

**Day 6–7: Web Component Testing (Quiet)**
1. Use existing Garcon web voice component (VoiceAssistant.vue)
2. Open in employee app on both devices
3. Test each of 30 Persian phrases in quiet office
4. Record: recognized transcript, confidence, latency
5. **Output:** 30 rows × 2 devices = 60 test results

**Day 8–10: Web Component Testing (Noisy)**
1. Play prerecorded restaurant noise (75–85 dB) via speaker
2. Repeat Vosk testing with noise in background
3. Record same metrics as above
4. Document failures: exact match vs. WER
5. **Output:** 30 rows × 2 devices × 3 scenarios = 180 test results total

**Parallel: Measure Web Component Metrics**
1. During Vosk tests, collect CPU/RAM/battery (same scripts)
2. Compare CPU/RAM to AudioRecord baseline
3. Document latency (audio end → transcript display)
4. **Output:** CPU/RAM/battery comparison table

### Week 3: Analysis & Go/No-Go Decision

**Day 11–12: Data Aggregation**
1. Combine all CSVs into single spreadsheet
2. Calculate success rates per device per scenario
3. Calculate WER, failure types
4. Calculate average latency, CPU, RAM
5. **Output:** Summary statistics

**Day 13–14: Decision & Report Writing**
1. Compare metrics to acceptance criteria (PHASE_1_TEST_PLAN.md § 5.1)
2. Determine: GO / NO-GO / CONDITIONAL
3. Write PHASE_1_RESULTS.md with findings
4. Document any issues or blocked assumptions
5. **Output:** Final Phase 1 report + recommendation

---

## Detailed Execution Steps

### Step 1: Build & Install (Day 1–2)

**On Computer:**
```bash
cd garcon/mobile
./gradlew assembleDebug
# OR: gradle.bat assembleDebug (Windows)

# Output: mobile/android/app/build/outputs/apk/debug/app-debug.apk
```

**On Devices:**
```bash
# Connect both devices via USB

# Device 1 (Pixel 6a):
adb -s <pixel_device_id> install -r mobile/android/app/build/outputs/apk/debug/app-debug.apk

# Device 2 (Redmi Note 9):
adb -s <redmi_device_id> install -r mobile/android/app/build/outputs/apk/debug/app-debug.apk

# Grant permissions:
adb -s <device_id> shell pm grant ir.callbell.voicetest android.permission.RECORD_AUDIO
adb -s <device_id> shell pm grant ir.callbell.voicetest android.permission.FOREGROUND_SERVICE_MICROPHONE
```

**Verify Installation:**
```bash
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity

# App should launch showing test UI
# Tap START button; verify microphone is requested
```

### Step 2: Baseline AudioRecord Testing (Day 3)

**Scenario: Quiet Office (Baseline)**

**On Device (Manual):**
1. Tap "Voice Test Service" app
2. Enter session name: `baseline_office_quiet`
3. Tap START
4. Speak each phrase from PHASE_1_TEST_DATASET.md once (at natural pace):
   - "میز سه" (table 3)
   - "دو تا قهوه" (2 coffees)
   - [continue for all 30 phrases]
5. Tap STOP
6. App displays: "Metrics saved to /sdcard/Android/data/ir.callbell.voicetest/files/voicetest_metrics_*.csv"

**On Computer (Parallel):**

**Terminal 1: Monitor CPU**
```bash
chmod +x scripts/phase1_adb_measurements.sh
./scripts/phase1_adb_measurements.sh cpu-monitor 60
# Runs for 60 seconds; collects CPU every 2 seconds
```

**Terminal 2: Monitor RAM**
```bash
./scripts/phase1_adb_measurements.sh ram-monitor 60
# Runs for 60 seconds; collects RAM every 5 seconds
```

**Terminal 3: Monitor Battery**
```bash
./scripts/phase1_adb_measurements.sh battery-monitor 60
# Runs for 60 seconds; collects battery every 10 seconds
```

**After Test:**
```bash
# Pull metrics from device
./scripts/phase1_adb_measurements.sh pull-metrics

# Files generated:
# - phase1_measurements_*/voicetest_metrics.csv
# - phase1_measurements_*/cpu_continuous_60s.txt
# - phase1_measurements_*/ram_continuous_60s.txt
# - phase1_measurements_*/battery_continuous_60s.txt

# Open CSV and record in Phase 1 master spreadsheet
```

### Step 3: Repeat for Noise Scenarios (Day 4–5)

**Repeat Step 2 for each scenario:**

1. **Restaurant Low-Noise (60–70 dB)**
   - Session name: `restaurant_closed_low_noise`
   - Play prerecorded restaurant ambient in background
   - Same 30 phrases
   - Same CPU/RAM/battery measurements

2. **Restaurant High-Noise (75–85 dB)**
   - Session name: `restaurant_lunch_high_noise`
   - Play louder prerecorded restaurant noise
   - Same 30 phrases
   - Same measurements

3. **Coffee Shop (85–95 dB, Stress Test)**
   - Session name: `coffeeshop_stress_test`
   - Play very loud prerecorded coffee shop noise
   - Same 30 phrases (or subset if too challenging)
   - Same measurements

**Output After Day 5:**
- 4 metrics CSVs (one per scenario)
- CPU/RAM/battery spreadsheet
- Identification of VAD failures (if any)

---

### Step 4: Vosk WASM Testing (Day 6–10)

**Setup Web Component:**
```bash
# Open Garcon employee app on test device
# Navigate to floor management panel
# Tap voice assistant component (orb/microphone button)
```

**Testing Protocol (Quiet Office):**

**For each of 30 phrases:**
1. Tap microphone button to activate voice listening
2. Speak phrase aloud (clear, natural pace)
3. Wait for Vosk to recognize (~500–1500 ms)
4. Record:
   - Spoken phrase: (from dataset)
   - Recognized transcript: (from app display)
   - Confidence score: (from Vosk, if visible)
   - Exact match: YES/NO
   - Notes: (any observation)

**Spreadsheet columns (same as PHASE_1_TEST_DATASET.md CSV template):**
- session_id
- timestamp
- test_scenario: `vosk_office_quiet`
- speaker_id: `test_user_1`
- phrase_id: 1–30
- phrase_persian
- recognized_transcript
- confidence_score
- is_exact_match
- wer_percent (calculate later)
- device_model: `Pixel 6a` or `Redmi Note 9`
- android_version: `14` or `13`

**During Testing (CPU/RAM/battery):**

Same ADB monitoring as Step 2 (parallel terminals).

**Repeat Testing Scenarios:**

- Day 6–7: Quiet office (2 sessions, 1 per device)
- Day 8–10: Restaurant high-noise (3 sessions, different speakers or accent variations)

---

### Step 5: Data Aggregation & Analysis (Day 11–12)

**Combine all results into master spreadsheet:**

```
┌─ Vosk WASM Results
│  ├─ Quiet Office: 30 phrases × 2 devices = 60 rows
│  ├─ Restaurant Low-Noise: 30 × 2 = 60 rows
│  ├─ Restaurant High-Noise: 30 × 2 = 60 rows
│  └─ Subtotal: 180 rows
├─ AudioRecord VAD Results
│  ├─ Metrics CSVs: 4 scenarios × 2 devices = 8 files
│  └─ Summary: CPU, RAM, battery table
└─ Calculations
   ├─ Command Exact Match Rate: % exact matches per scenario
   ├─ Word Error Rate: Average WER per scenario
   ├─ Failure Type Breakdown: % by type (OOV, reordering, artifact, timeout)
   ├─ CPU/RAM/Battery: Averages and peaks
   └─ Latency: P50, P95 (if logged by app)
```

**Calculate Key Metrics:**

```python
# Pseudocode for analysis

exact_matches = sum(1 for row in data if row['is_exact_match'] == True)
total = len(data)
match_rate = (exact_matches / total) * 100

# By scenario
for scenario in ['office_quiet', 'restaurant_lunch', 'coffeeshop']:
    rows = [r for r in data if r['test_scenario'] == scenario]
    scenario_match_rate = (sum(1 for r in rows if r['is_exact_match']) / len(rows)) * 100
    print(f"{scenario}: {scenario_match_rate}% match rate")

# By device
for device in ['Pixel 6a', 'Redmi Note 9']:
    rows = [r for r in data if r['device_model'] == device]
    device_match_rate = (sum(1 for r in rows if r['is_exact_match']) / len(rows)) * 100
    print(f"{device}: {device_match_rate}% match rate")
```

---

### Step 6: Go/No-Go Decision (Day 13–14)

**Compare Results to Acceptance Criteria (PHASE_1_TEST_PLAN.md § 5.1):**

| Criterion | Measured Value | Pass/Fail |
|-----------|----------------|-----------|
| Command Exact Match Rate (high-noise) | XX% | ≥70% = GO |
| Latency P50 | XXX ms | <3000 ms = GO |
| CPU average | XX% | <50% = GO |
| CPU peak | XX% | <85% = GO |
| RAM peak (4 GB device) | XXX MB | <400 MB = GO |
| Battery drain (idle listening) | XX% per hour | <1.5% = GO |
| Battery drain (active ASR) | XX% per minute | <2% = GO |

**Decision Framework:**

- **GO:** All criteria met → Proceed to Phase 2 (full native integration)
- **NO-GO:** ≥3 criteria failed → Assess alternative ASR (whisper.cpp) or defer voice assistant
- **CONDITIONAL:** 1–2 criteria marginal → Investigate root cause; proceed with constraints

---

## Expected Deliverables

### 1. PHASE_1_RESULTS.md
- Overall summary: GO / NO-GO / CONDITIONAL
- Metrics table (device-by-device, scenario-by-scenario)
- Success rates, latency, CPU, RAM, battery breakdown
- Failure analysis: Which failure types dominated?
- Recommendations for Phase 2

### 2. Master Spreadsheet (CSV or Google Sheets)
- All 180+ test rows (Vosk WASM)
- 8 metrics files (AudioRecord VAD)
- CPU/RAM/battery summary table

### 3. Photographs or Notes
- Device models, Android versions
- Audio recording setup
- Environmental conditions (noise SPL, if measured)
- Any issues or anomalies

---

## Troubleshooting

| Issue | Resolution |
|-------|-----------|
| App crashes on start | Check `adb logcat \| grep voicetest` for stack trace; rebuild if Java errors |
| RECORD_AUDIO permission denied after install | Grant via `adb shell pm grant ir.callbell.voicetest android.permission.RECORD_AUDIO` |
| Vosk takes >5 seconds per phrase | Model loading issue; check phone has 500+ MB free RAM |
| Battery drain unmeasurable | Ensure test runs ≥5 minutes; measure % before/after via Settings → Battery |
| CSV metrics file not created | Check `/sdcard/Android/data/ir.callbell.voicetest/files/` exists; use `adb shell mkdir -p` if needed |
| ADB script fails | Ensure Bash/shell available; try `bash scripts/phase1_adb_measurements.sh` explicitly |

---

## Success Criteria Summary

**Phase 1 is successful if:**
1. ✓ Vosk WASM achieves ≥70% accuracy in restaurant high-noise environment
2. ✓ Latency is <3 seconds (audio end → transcript)
3. ✓ CPU usage stays <50% average, <85% peak
4. ✓ RAM usage stays <400 MB peak on 4 GB device
5. ✓ Battery drain is <1.5% per hour (idle listening) and <2% per minute (active ASR)
6. ✓ AudioRecord + VAD overhead is <50 MB RAM and <20% CPU

**If all criteria met:** Recommend proceeding to Phase 2 (native audio service + possible Vosk Android SDK evaluation).

**If criteria failed:** Reassess ASR strategy (whisper.cpp, remote API, or defer voice feature).

---

## Next Steps After Phase 1

Once results are collected and decision made:

1. **If GO:** Prepare Phase 2 (native foreground service + AudioRecord integration)
2. **If CONDITIONAL:** Address specific issues identified in Phase 1 report
3. **If NO-GO:** Investigate alternative ASR engines or document why voice assistant is not feasible

**Phase 1 must complete before Phase 2 begins; no exceptions.**

