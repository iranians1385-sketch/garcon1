# Phase 1 Voice Test — Build and Deployment Guide

**Status:** ISOLATED PROTOTYPE (does NOT affect production Garcon app)  
**Purpose:** AudioRecord + VAD testing for Phase 1a  
**Target Devices:** Pixel 6a, Redmi Note 9 (or equivalent budget device)

---

## Prerequisites

- Android Studio Flamingo or later
- Android SDK: API 22–34
- ADB (Android Debug Bridge) installed and in PATH
- USB debugging enabled on test devices
- USB cable for device connection

---

## Step 1: Add Manifest Entries

**File:** `mobile/android/app/src/main/AndroidManifest.xml`

**Add these lines inside `<application>` (do NOT modify existing services):**

```xml
<!-- ISOLATED TEST SERVICE — NOT FOR PRODUCTION -->
<service
    android:name="ir.callbell.voicetest.VoiceTestService"
    android:exported="false"
    android:foregroundServiceType="microphone" />

<activity
    android:name="ir.callbell.voicetest.VoiceTestActivity"
    android:exported="true"
    android:label="Voice Test">
    <intent-filter>
        <action android:name="android.intent.action.MAIN" />
        <category android:name="android.intent.category.LAUNCHER" />
    </intent-filter>
</activity>
```

**Verify permissions exist (already present):**
```xml
<uses-permission android:name="android.permission.RECORD_AUDIO" />
<uses-permission android:name="android.permission.FOREGROUND_SERVICE" />
<uses-permission android:name="android.permission.FOREGROUND_SERVICE_MICROPHONE" />
<!-- Add this if missing: -->
<uses-permission android:name="android.permission.FOREGROUND_SERVICE_MICROPHONE" />
```

---

## Step 2: Copy Source Files

Files have been created in:
- `mobile/android/app/src/main/java/ir/callbell/voicetest/VoiceTestService.kt`
- `mobile/android/app/src/main/java/ir/callbell/voicetest/VoiceTestActivity.kt`
- `mobile/android/app/src/main/res/layout/activity_voice_test.xml`

**Verify file placement:**
```bash
ls -la mobile/android/app/src/main/java/ir/callbell/voicetest/
# Should show: VoiceTestService.kt, VoiceTestActivity.kt

ls -la mobile/android/app/src/main/res/layout/
# Should show: activity_voice_test.xml
```

---

## Step 3: Build APK

**Option A: Android Studio GUI**
1. Open `mobile/` as a project
2. Select "Build" → "Build Bundle(s) / APK(s)" → "Build APK(s)"
3. Wait for build to complete (typically 3–5 minutes)
4. Locate APK: `mobile/android/app/build/outputs/apk/debug/app-debug.apk`

**Option B: Gradle Command Line**
```bash
cd mobile/
./gradlew assembleDebug
# OR on Windows:
gradlew.bat assembleDebug

# Output will be at:
# android/app/build/outputs/apk/debug/app-debug.apk
```

**Verify Build Success:**
```bash
file mobile/android/app/build/outputs/apk/debug/app-debug.apk
# Should output: Zip archive data, at least v2.0 (deflation)
```

---

## Step 4: Install on Device

**Connect device via USB:**
```bash
adb devices
# Should list: <device-id>   device
```

**Install APK:**
```bash
adb install -r mobile/android/app/build/outputs/apk/debug/app-debug.apk
# Success: Success
```

**Grant permissions (if needed):**
```bash
adb shell pm grant ir.callbell.voicetest android.permission.RECORD_AUDIO
adb shell pm grant ir.callbell.voicetest android.permission.FOREGROUND_SERVICE
adb shell pm grant ir.callbell.voicetest android.permission.FOREGROUND_SERVICE_MICROPHONE
```

---

## Step 5: Launch Test App

**From device:**
- Open app drawer
- Find and tap "Voice Test Service — Phase 1"
- OR from ADB:

```bash
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
```

---

## Step 6: Run Tests

### Single Test Session

1. **In app UI:**
   - Enter session name (e.g., `office_quiet`, `restaurant_lunch`)
   - Tap `START`
   - Speak test phrases naturally (30–60 seconds)
   - Tap `STOP`

2. **In terminal (parallel):**
   ```bash
   # Observe CPU usage
   adb shell top -n 1 | grep voicetest
   
   # Observe memory usage
   adb shell dumpsys meminfo ir.callbell.voicetest
   ```

3. **Retrieve metrics file:**
   ```bash
   # List files
   adb shell ls -lh /sdcard/Android/data/ir.callbell.voicetest/files/
   
   # Pull metrics
   adb pull /sdcard/Android/data/ir.callbell.voicetest/files/voicetest_metrics_*.csv
   
   # View locally
   cat voicetest_metrics_*.csv | head -20
   ```

---

## Step 7: Measure Battery Drain

### Method A: ADB (Real-Time Monitoring)

**Terminal 1 — Monitor power drain:**
```bash
# Continuous battery reporting
adb shell "while true; do \
  dumpsys battery | grep 'level\|Slow Unplug'; \
  sleep 1; \
done" | tee battery_log.txt
```

**Terminal 2 — Start app and recording:**
```bash
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
# Manually tap START in app
# Let run for known duration (e.g., 300 seconds = 5 minutes)
# Manually tap STOP
```

**Calculate drain:**
```bash
# Parse battery log
# Initial: grep "level" from first line
# Final: grep "level" from last line after test
# Drain % = Initial - Final
# Drain per minute = (Initial - Final) / (duration in minutes)
```

### Method B: Device Settings (Simpler)

**On device:**
1. Settings → Battery
2. Note battery % before test
3. Run test (known duration, e.g., 5 minutes)
4. Note battery % after test
5. Calculate: (Before - After) / (minutes elapsed) = % per minute

### Method C: ADB Power Profile (Advanced)

```bash
# Enable detailed power tracking
adb shell dumpsys batterystats --reset
# Run test
adb shell dumpsys batterystats --history-print > battery_history.txt
# Analyze battery history
```

---

## Step 8: Measure CPU Usage

**Real-Time CPU (Method A):**
```bash
# Top 1 snapshot
adb shell top -n 1 | grep voicetest

# Continuous (10 samples, 1-second interval)
for i in {1..10}; do
  adb shell top -n 1 | grep voicetest
  sleep 1
done
```

**Expected Output:**
```
PID  USER     PR  NI VIRT RES  SHR  S %CPU %MEM   TIME+ COMMAND
12345 u0_a123  10 -10 ... ... ... S  45   8.5   0:12 ir.callbell.voicetest
```

**Parse CPU column (5th from right):** Should be 20–60% during active recording.

**Pidstat (if available on device):**
```bash
adb shell pidstat -p $(adb shell pidof ir.callbell.voicetest) 1 10
```

---

## Step 9: Measure RAM Usage

**Single snapshot:**
```bash
adb shell dumpsys meminfo ir.callbell.voicetest
```

**Expected output includes:**
```
TOTAL     12345    (size of app)
Native Heap      1234    (native allocation)
Java Heap        5678    (Java objects)
```

**Parse key fields:**
- `TOTAL`: Total app memory usage (MB)
- Native Heap, Java Heap: Breakdown

**Monitor over time:**
```bash
for i in {1..30}; do
  echo "=== Sample $i ==="
  adb shell dumpsys meminfo ir.callbell.voicetest | grep "TOTAL"
  sleep 5
done
```

---

## Step 10: Test Lifecycle Scenarios

### Scenario A: Screen On, App Foreground (Baseline)

```bash
# Start recording, screen on, app in foreground
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
# Tap START in app
# Wait 60 seconds
# Tap STOP
# Measure CPU, RAM, battery
```

### Scenario B: Screen Off, Service Background

```bash
# Start recording
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
# Tap START in app
# Lock device (power button or adb shell input keyevent 26)
adb shell input keyevent 26
# Wait 60 seconds with screen off
# Unlock device
# Tap STOP
# Measure metrics (should show Doze throttling if present)
```

### Scenario C: Doze Mode

```bash
# Force device into Doze (simulate extended background)
adb shell dumpsys deviceidle force-idle

# Start recording
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
# Tap START
# Wait 60 seconds
# Tap STOP

# Exit Doze
adb shell dumpsys deviceidle unforce

# Measure: Should show reduced CPU if Doze throttled service
```

### Scenario D: App Swiped Away (Process Death)

```bash
# Start recording
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
# Tap START in app
# Swipe app from recents (or via adb: adb shell am force-stop ir.callbell.voicetest)
adb shell am force-stop ir.callbell.voicetest
# Attempt to measure: Service should stop immediately
# Verify metrics file was written
```

---

## Cleanup

**Remove test app:**
```bash
adb uninstall ir.callbell.voicetest
```

**Restore original intent filter (if modified for test launcher):**
- Revert `AndroidManifest.xml` intent-filter to only target `MainActivity`

**Verify production app still works:**
```bash
adb shell am start -n ir.callbell.panel/.MainActivity
```

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| "Permission denied" on APK install | Ensure USB debugging enabled; try `adb kill-server` then `adb devices` |
| App crashes on start | Check `adb logcat \| grep voicetest` for stack trace |
| Metrics file not created | Verify app has file write permission; check `/sdcard/Android/data/ir.callbell.voicetest/` |
| AudioRecord fails | Ensure RECORD_AUDIO permission granted via `pm grant` |
| "FOREGROUND_SERVICE_MICROPHONE not found" | Update targetSdk to 34; rebuild |
| No CPU measurements from top | `top` may not be available on some devices; use `dumpsys meminfo` instead |

---

## Data Collection Template

**For each test session, record:**

| Field | Example | Notes |
|-------|---------|-------|
| Device Model | Pixel 6a, Redmi Note 9 | Exact device model |
| Android Version | 14, 13 | API level |
| Session Name | office_quiet | Descriptive label |
| Session ID | 1731234567890 | Timestamp |
| Start Time | 14:23:15 | Local time |
| Duration (sec) | 60 | Total recording length |
| CPU (avg %) | 42 | From `top` average |
| CPU (peak %) | 68 | From `top` max |
| RAM (MB, baseline) | 150 | Before any recording |
| RAM (MB, peak) | 280 | During recording |
| Battery (before %) | 85 | Battery % at start |
| Battery (after %) | 84 | Battery % at end |
| Battery Drain (% per hour) | 1.2 | Calculated from duration |
| Audio File Path | `/sdcard/Android/.../metrics_*.csv` | Metrics file location |
| Notes | Ambient HVAC noise, ~60 dB SPL | Environmental conditions |

---

## Next: Vosk WASM Testing (Phase 1a)

After successfully measuring VAD metrics, proceed to PHASE_1_TEST_PLAN.md § 4 "Test Execution Protocol" using the web Vosk component.

