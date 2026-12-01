# Phase 1 Voice Test — Corrected Build Instructions

**Status:** ISOLATED SEPARATE MODULE (independent application)  
**Production App:** `ir.callbell.panel` (NOT modified)  
**Test App:** `ir.callbell.voicetest` (separate module, separate APK)

---

## Verified Isolation

✓ **Separate Module:** `mobile/android/voicetest/` (independent Gradle module)  
✓ **Separate Namespace:** `ir.callbell.voicetest` (NOT `ir.callbell.panel`)  
✓ **Separate ApplicationId:** `ir.callbell.voicetest` (NOT production)  
✓ **Separate Manifest:** `voicetest/src/main/AndroidManifest.xml` (not modifying production)  
✓ **Separate APK:** Built independently; no interference with production  
✓ **Clean Uninstall:** `adb uninstall ir.callbell.voicetest` removes all test traces  

---

## Build Configuration

### Production App (app module)
```
Gradle Module:    :app
Namespace:        ir.callbell.panel
ApplicationId:    ir.callbell.panel
Build Output:     android/app/build/outputs/apk/debug/app-debug.apk
```

### Test App (voicetest module) — NEW
```
Gradle Module:    :voicetest
Namespace:        ir.callbell.voicetest
ApplicationId:    ir.callbell.voicetest
Build Output:     android/voicetest/build/outputs/apk/debug/voicetest-debug.apk
```

---

## Step-by-Step Build

### Step 1: Verify Module Inclusion

```bash
cd mobile/android

# Check settings.gradle includes voicetest
cat settings.gradle
# Should output:
# include ':app'
# include ':voicetest'
# include ':capacitor-cordova-android-plugins'
```

### Step 2: Build Voice Test APK Only

**Option A: Gradle Command Line**
```bash
cd mobile/android

# Build voicetest module only
./gradlew :voicetest:assembleDebug

# Expected output:
# BUILD SUCCESSFUL in Xs
# APK location: voicetest/build/outputs/apk/debug/voicetest-debug.apk
```

**Option B: Android Studio**
1. Open `mobile/` as project in Android Studio
2. Select Build Configuration: `voicetest` (dropdown near "Run" button)
3. Menu: Build → Build Bundle(s) / APK(s) → Build APK
4. Locate APK: `mobile/android/voicetest/build/outputs/apk/debug/voicetest-debug.apk`

### Step 3: Verify APK Was Built

```bash
# Check file exists and has size > 1MB
file mobile/android/voicetest/build/outputs/apk/debug/voicetest-debug.apk
# Should output: Zip archive data (APK format)

ls -lh mobile/android/voicetest/build/outputs/apk/debug/voicetest-debug.apk
# Should show: -rw------- 1 user group 2.5M (or similar)
```

### Step 4: Extract Actual ApplicationId (Verification)

```bash
# Verify APK contains correct applicationId
unzip -p mobile/android/voicetest/build/outputs/apk/debug/voicetest-debug.apk \
  AndroidManifest.xml | grep -o 'package="[^"]*"'
# Should output: package="ir.callbell.voicetest"

# Verify production app is NOT included
unzip -l mobile/android/voicetest/build/outputs/apk/debug/voicetest-debug.apk | \
  grep -i "alertrealtimeservice\|MainActivity" 
# Should output NOTHING (no production classes)
```

---

## Installation

### Step 5: Connect Device via USB

```bash
adb devices
# Should list: <device-id>   device
```

### Step 6: Install Voice Test APK

```bash
# Install voicetest APK (separate from production)
adb install -r mobile/android/voicetest/build/outputs/apk/debug/voicetest-debug.apk

# Expected output:
# Success
```

### Step 7: Grant Permissions (Runtime)

**RECORD_AUDIO (Dangerous permission — runtime request)**
```bash
# This permission is requested at runtime by the app (Android 6.0+)
# BUT you can pre-grant it via ADB for testing:
adb shell pm grant ir.callbell.voicetest android.permission.RECORD_AUDIO
```

**FOREGROUND_SERVICE_MICROPHONE (Normal permission — no runtime request needed)**
```bash
# This is automatically granted (normal permission, not dangerous)
# Verify it was granted:
adb shell pm list permissions -u | grep FOREGROUND_SERVICE_MICROPHONE
# Should output: android.permission.FOREGROUND_SERVICE_MICROPHONE
```

### Step 8: Verify Installation

```bash
# Check voicetest APK was installed
adb pm list packages | grep voicetest
# Should output: package:ir.callbell.voicetest

# Check production app is still separate
adb pm list packages | grep callbell
# Should output both:
#   package:ir.callbell.panel (production, unchanged)
#   package:ir.callbell.voicetest (test, new)
```

---

## Launch

### Step 9: Start Voice Test App

```bash
# Launch voicetest activity
adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity

# Expected: App launches showing test UI
```

**Verify UI loaded:**
- Input field appears (session name)
- START and STOP buttons visible
- Status text shows "Ready"
- Instructions displayed

### Step 10: Start Production App (Verify No Interference)

```bash
# Launch production app (should be completely unaffected)
adb shell am start -n ir.callbell.panel/.MainActivity

# Expected: Production app launches normally
# No errors, no crashes
```

---

## Data Collection (ADB Measurement)

### Step 11: Run Measurements During Test

**Terminal 1: Monitor CPU**
```bash
chmod +x scripts/phase1_adb_measurements.sh
./scripts/phase1_adb_measurements.sh cpu-monitor 60
# Collects CPU for voicetest package every 2 seconds
```

**Terminal 2: Monitor RAM**
```bash
./scripts/phase1_adb_measurements.sh ram-monitor 60
```

**Terminal 3: Pull Metrics**
```bash
./scripts/phase1_adb_measurements.sh pull-metrics
# Retrieves voicetest_metrics_*.csv from device
```

---

## Cleanup

### Step 12: Uninstall Voice Test App

```bash
# Remove test APK (production app unaffected)
adb uninstall ir.callbell.voicetest

# Expected output:
# Success

# Verify test app is gone
adb pm list packages | grep voicetest
# Should output NOTHING
```

### Step 13: Verify Production App Survives

```bash
# Production app should still be installed and working
adb pm list packages | grep ir.callbell.panel
# Should output: package:ir.callbell.panel

adb shell am start -n ir.callbell.panel/.MainActivity
# Should launch without errors
```

---

## Build from Scratch (Full Commands)

**One-command build (from `mobile/android` directory):**
```bash
./gradlew clean :voicetest:assembleDebug && \
  adb install -r voicetest/build/outputs/apk/debug/voicetest-debug.apk && \
  adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity
```

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| "Task ':voicetest:assembleDebug' not found" | Verify `include ':voicetest'` in `settings.gradle` |
| "Package ir.callbell.voicetest not found on device" | Run `adb install` first (Step 6) |
| "RECORD_AUDIO permission denied at runtime" | App will prompt user; tap "Allow" |
| "App crashes on start" | Check `adb logcat \| grep voicetest` for stack trace |
| "Production app affected by test build" | Verify you built `:voicetest` module, not `:app` |
| "Two APKs installed with same applicationId" | Ensure you're building separate modules; check `adb pm list packages` |

---

## Verification Checklist

- [ ] `mobile/android/settings.gradle` includes `:voicetest`
- [ ] `mobile/android/voicetest/build.gradle` exists with `applicationId "ir.callbell.voicetest"`
- [ ] `mobile/android/voicetest/src/main/AndroidManifest.xml` is SEPARATE from production
- [ ] `mobile/android/app/src/main/AndroidManifest.xml` is UNCHANGED
- [ ] Build command produces `voicetest/build/outputs/apk/debug/voicetest-debug.apk`
- [ ] APK contains `ir.callbell.voicetest` namespace (verified via unzip)
- [ ] APK does NOT contain production classes (AlertRealtimeService, MainActivity, etc.)
- [ ] Installation: `adb install voicetest-debug.apk` succeeds
- [ ] Launch: `adb shell am start -n ir.callbell.voicetest/.VoiceTestActivity` works
- [ ] Production app still works: `adb shell am start -n ir.callbell.panel/.MainActivity` succeeds
- [ ] Uninstall: `adb uninstall ir.callbell.voicetest` removes test app only

