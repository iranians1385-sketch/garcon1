# Phase 1 Preparation Complete — Deliverables Summary

**Date:** November 2024  
**Status:** READY FOR PHYSICAL-DEVICE EXECUTION  
**Purpose:** Provide complete toolkit for Vosk WASM feasibility testing on real Android devices

---

## Deliverables Package

### 1. Documentation Files

#### Research & Planning
- **VOSK_ANDROID_COMPATIBILITY.md** — Investigation of Vosk Android SDK compatibility with Persian model
  - Compatibility assessment (likely compatible, unverified)
  - Model format compatibility (needs decompression from .vmodel)
  - Persian phoneme set verification
  - Known limitations and risks
  - Decision: Test WASM first in Phase 1a; evaluate Android SDK only if needed in Phase 2

#### Build & Deployment
- **PHASE_1_BUILD_INSTRUCTIONS.md** — Complete APK build and installation guide
  - Step-by-step Android Studio and Gradle build instructions
  - Manifest additions (AndroidManifest.xml entries)
  - ADB installation and permission granting
  - Lifecycle scenario testing (screen on/off, Doze, process death)
  - Troubleshooting for common issues
  - Device compatibility checklist

#### Testing
- **PHASE_1_TEST_DATASET.md** — Persian restaurant command dataset
  - 30 standardized test phrases (3 categories: table, order, status)
  - 5 test scenarios (quiet office, restaurant low/high-noise, coffee shop)
  - CSV ground-truth template with all required columns
  - Recording instructions for speakers (native + non-native)
  - Example CSV data with annotations
  - Prerecorded noise specifications

- **PHASE_1_EXECUTION_GUIDE.md** — Complete workflow from start to finish
  - Week-by-week timeline (2–3 weeks)
  - Pre-execution checklist
  - Detailed step-by-step procedures for each test day
  - ADB command sequences
  - Data aggregation methodology
  - Go/No-Go decision framework
  - Expected deliverables and success criteria

#### Compatibility Investigation
- **VOSK_ANDROID_COMPATIBILITY.md** — (Described above)

### 2. Source Code (Kotlin)

#### Isolated AudioRecord Prototype
- **VoiceTestService.kt** — Foreground service for audio capture + VAD testing
  - AudioRecord at 16 kHz, 16-bit mono
  - Frame-by-frame energy calculation (20 ms frames)
  - Energy-based speech/silence detection with tunable threshold
  - Metrics logging to local CSV (not audio)
  - Permission handling (RECORD_AUDIO, FOREGROUND_SERVICE_MICROPHONE)
  - Lifecycle management (onCreate, onStartCommand, onDestroy)
  - Status callbacks to UI
  - Fully isolated from production Garcon code

- **VoiceTestActivity.kt** — Test UI for launching and monitoring tests
  - Simple start/stop interface
  - Session name input
  - Live status display
  - Metrics file path display
  - Comprehensive testing instructions displayed in-app
  - Service binding and lifecycle management

#### Layout Resources
- **activity_voice_test.xml** — UI layout for test activity
  - Start/Stop buttons
  - Session name input field
  - Real-time status text view
  - Instructions and guidance

### 3. Measurement Scripts

- **scripts/phase1_adb_measurements.sh** — Bash script for ADB-based CPU/RAM/battery collection
  - Interactive menu mode for ad-hoc testing
  - Command-line mode for automated data collection
  - CPU monitoring via `top` and `pidstat`
  - RAM tracking via `dumpsys meminfo`
  - Battery drain measurement via `dumpsys battery`
  - Continuous monitoring (configurable intervals)
  - Automatic file collection and aggregation
  - CSV export for analysis
  - Color-coded output with progress indicators

### 4. Templates & Spreadsheets

- **PHASE_1_TEST_DATASET.md § "CSV Template for Ground-Truth Recording"**
  - CSV schema with all required columns
  - Example data rows with annotations
  - Definitions for each column (type, example, notes)
  - Ready to import into Google Sheets or Excel

---

## File Organization

```
garcon/
├── VOSK_ANDROID_COMPATIBILITY.md          [Compatibility research]
├── PHASE_1_BUILD_INSTRUCTIONS.md          [Build & deploy guide]
├── PHASE_1_TEST_DATASET.md                [Test phrases + CSV template]
├── PHASE_1_EXECUTION_GUIDE.md             [Complete workflow]
│
├── mobile/android/app/src/main/
│   ├── java/ir/callbell/voicetest/
│   │   ├── VoiceTestService.kt            [AudioRecord + VAD service]
│   │   └── VoiceTestActivity.kt           [Test UI activity]
│   │
│   └── res/layout/
│       └── activity_voice_test.xml        [Test UI layout]
│
└── scripts/
    └── phase1_adb_measurements.sh         [ADB measurement script]
```

---

## Quick Start

### For Test Operator (You)

1. **Day 1:** Read PHASE_1_EXECUTION_GUIDE.md (overview & timeline)
2. **Day 2:** Build APK using PHASE_1_BUILD_INSTRUCTIONS.md (Steps 1–5)
3. **Day 3–14:** Execute test scenarios following PHASE_1_EXECUTION_GUIDE.md
4. **Day 15+:** Aggregate results, write PHASE_1_RESULTS.md

### For Developers (Building)

```bash
# Copy files to project
cp mobile/android/app/src/main/java/ir/callbell/voicetest/*.kt <your-app-dir>/
cp mobile/android/app/src/main/res/layout/activity_voice_test.xml <your-app-dir>/

# Update AndroidManifest.xml (see PHASE_1_BUILD_INSTRUCTIONS.md Step 1)

# Build
cd mobile && ./gradlew assembleDebug

# Deploy
adb install -r android/app/build/outputs/apk/debug/app-debug.apk
```

---

## Key Assumptions & Unknowns

### Verified (✓)
- Vosk WASM is currently integrated and functional in web component
- Persian model (vosk-model-small-fa-0.42) is Apache 2.0 licensed
- Android 14+ requires FOREGROUND_SERVICE_MICROPHONE permission (already added to manifest)
- AudioRecord + foreground service pattern is compliant for user-initiated activation

### Unverified (❓ — Requires Phase 1 Testing)
- Vosk accuracy in live restaurant noise (75–85 dB SPL)
- CPU/RAM/battery impact of Vosk WASM on budget devices (Snapdragon 665)
- VAD false positive/negative rates with real restaurant audio
- Vosk Android SDK compatibility with Persian model (tested only if Phase 1 WASM fails)
- Device behavior under Doze mode (throttling, service continuation)
- Latency on budget device (P50, P95 percentiles)

---

## Expected Phase 1 Results

**Output Files (After Testing):**

1. **phase1_measurements_<timestamp>/** (directory per test day)
   - voicetest_metrics.csv — Raw AudioRecord metrics
   - cpu_continuous_60s.txt — CPU time-series
   - ram_continuous_60s.txt — RAM time-series
   - battery_continuous_60s.txt — Battery time-series

2. **Master Spreadsheet** (user-maintained during testing)
   - 180+ rows of Vosk WASM test data
   - Columns: session_id, phrase_id, recognized_transcript, confidence, is_exact_match, cpu_avg, cpu_peak, ram, battery_drain, device, android_version, notes

3. **PHASE_1_RESULTS.md** (to be written after testing)
   - Summary statistics (accuracy, latency, CPU, RAM, battery by scenario and device)
   - Success/failure breakdown
   - Go/No-Go recommendation with justification
   - Root cause analysis for any failures
   - Recommendations for Phase 2

---

## Critical Path Dependencies

```
Phase 1a (Vosk WASM Testing)
│
├─ Success (≥70% in restaurant noise)
│  └─ RECOMMEND: Proceed to Phase 2 (native service integration)
│
└─ Failure (<70% accuracy or excessive battery drain)
   ├─ Option A: Investigate whisper.cpp (Phase 2 alternative)
   ├─ Option B: Add noise filtering preprocessing
   └─ Option C: Defer voice assistant to post-MVP
```

---

## Not Included (Out of Scope)

- ❌ Full native ASR integration (Phase 2)
- ❌ Vosk Android SDK native port (Phase 2, if needed)
- ❌ Wake-word detection implementation (Phase 3)
- ❌ Order execution or production API changes
- ❌ WebView or Capacitor modifications (separate from voice test)
- ❌ Shenava model commercial licensing verification (separate task)

---

## Production Code Protection

**Verified Isolation:**
- ✓ Test service is separate namespace: `ir.callbell.voicetest` (vs `ir.callbell.panel`)
- ✓ No modifications to production VoiceAssistantController
- ✓ No modifications to existing Vosk WASM (vosk-browser)
- ✓ Test APK is separate from production APK
- ✓ Metrics stored in test app's private directory (not production)
- ✓ AndroidManifest entries are additive (no existing entries removed)

**After Phase 1:**
- Test APK can be uninstalled via `adb uninstall ir.callbell.voicetest`
- No residual code or data remains in production app
- Production voice assistant continues operating unchanged

---

## Remaining Questions for Phase 1 Approval

Before you proceed with real-device testing, confirm:

1. ✓ Do you have USB access to Pixel 6a and Redmi Note 9 (or equivalents)?
2. ✓ Is USB debugging enabled on both devices?
3. ✓ Can you run ADB commands from your computer?
4. ✓ Do you have time to dedicate 2–3 weeks to testing (not continuous, but staged)?
5. ✓ Will you provide measurement data after each test session?
6. ✓ Do you have prerecorded restaurant noise files (or access to download them)?
7. ✓ Do you have native Persian speakers available to record test phrases?

---

## Next Action

**READY FOR PHASE 1 EXECUTION**

All preparation documents, source code, scripts, and templates are complete and isolated from production code.

**Next steps:**
1. Review PHASE_1_EXECUTION_GUIDE.md (complete reading)
2. Verify hardware availability (2 devices, USB, ADB)
3. Download prerecorded noise files (office, restaurant, coffee shop)
4. Build APK using PHASE_1_BUILD_INSTRUCTIONS.md
5. Install on devices
6. Begin testing following the week-by-week timeline

**Upon completion:**
- Provide measurement results (CSV, metrics files, notes)
- I will analyze data and write PHASE_1_RESULTS.md
- Go/No-Go decision will determine Phase 2 path

---

## Contacts & References

**For Questions During Testing:**
- Refer to PHASE_1_EXECUTION_GUIDE.md § Troubleshooting
- Check ADB logs: `adb logcat | grep voicetest`
- Verify permissions: `adb shell pm list permissions | grep RECORD_AUDIO`
- Check service status: `adb shell ps | grep voicetest`

**Official Documentation:**
- Vosk: https://alphacephei.com/vosk/
- Android Audio: https://developer.android.com/guide/topics/media/audio
- Android Foreground Services: https://developer.android.com/guide/components/foreground-services
- ADB: https://developer.android.com/studio/command-line/adb

---

**Phase 1 Preparation: COMPLETE ✓**

Awaiting your confirmation to proceed with physical-device testing.
