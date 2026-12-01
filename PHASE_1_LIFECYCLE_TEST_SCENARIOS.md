# Phase 1 Lifecycle Test Scenarios — Detailed Procedures

**Purpose:** Test AudioRecord + VAD behavior under different Android lifecycle conditions  
**Duration:** Each scenario ~5 minutes  
**Device:** Pixel 6a, Redmi Note 9  
**Measurement:** CPU, RAM, battery (before/after)

---

## Scenario A: Screen On, App Foreground (Baseline)

**Purpose:** Measure AudioRecord overhead when app is active and visible

**Setup:**
1. Device: Fully charged battery (>90%)
2. App: VoiceTestActivity running on screen
3. Microphone: Ready to capture

**Procedure:**
1. Open device settings: Battery percentage visible
2. Note: Battery % before test (e.g., 95%)
3. Tap VoiceTestActivity "START"
4. Speak continuously for 60 seconds (read test phrases)
5. Tap "STOP"
6. Wait 10 seconds for metrics to write
7. Note: Battery % after test (e.g., 94%)

**ADB Measurement (Parallel Terminals):**

Terminal 1 — CPU:
```bash
adb shell "while true; do echo '==='$(date '+%H:%M:%S'); \
  top -n 1 | grep voicetest; sleep 2; done" | tee cpu_baseline.txt
```

Terminal 2 — RAM:
```bash
adb shell "while true; do echo '==='$(date '+%H:%M:%S'); \
  dumpsys meminfo ir.callbell.voicetest | grep TOTAL; sleep 5; done" | tee ram_baseline.txt
```

**Expected Results:**
- CPU: 30–50% average (AudioRecord + VAD processing)
- RAM: 150–250 MB peak
- Battery drain: ~0.5–1% per minute (includes app overhead)

**Data to Record:**
- device_model: (e.g., Pixel 6a)
- test_scenario: `screen_on_foreground`
- battery_before: 95%
- battery_after: 94%
- duration_seconds: 60
- cpu_avg: 42%
- cpu_peak: 68%
- ram_peak: 210
- notes: "Continuous speech, no background noise"

---

## Scenario B: Screen Locked, Service Background (Doze Constraints)

**Purpose:** Measure behavior when device screen is off but service continues running

**Setup:**
1. Same as Scenario A
2. BUT: Screen will be locked during test

**Procedure:**
1. Open VoiceTestActivity
2. Tap "START"
3. Speak a few phrases (~10 seconds)
4. **Lock device immediately** (press power button or `adb shell input keyevent 26`)
5. Wait 50 more seconds (service continues in background)
6. **Unlock device** (press power button)
7. Verify app is still running
8. Tap "STOP"

**ADB Measurement (Same as Scenario A, but start BEFORE locking screen):**

```bash
# Start monitoring
adb shell "while true; do echo '==='$(date '+%H:%M:%S'); \
  top -n 1 | grep voicetest; sleep 2; done" | tee cpu_screen_off.txt
```

**Lock/Unlock Sequence:**
```bash
# Lock after ~10 seconds
sleep 10 && adb shell input keyevent 26

# Unlock after ~50 more seconds
sleep 50 && adb shell input keyevent 26
```

**Expected Results (Compare to Scenario A):**
- CPU: May drop slightly (Doze throttling possible)
- RAM: Should remain similar (service still running)
- Battery drain: Slightly higher than foreground (less efficient)

**Critical Observation:**
- Does service continue running after screen lock? YES/NO
- Does VAD keep processing? Check metrics file for continued frames

**Data to Record:**
- test_scenario: `screen_locked_background`
- lock_time_seconds: 10
- background_time_seconds: 50
- unlock_time_seconds: 5
- cpu_avg_when_locked: (from cpu log)
- notes: "Service continued/killed after lock"

---

## Scenario C: Doze Mode Forced (Extreme Throttling)

**Purpose:** Test AudioRecord under device Doze restrictions

**Warning:** Device may become unresponsive; have ADB ready

**Procedure:**
1. Open VoiceTestActivity
2. Tap "START"
3. Speak test phrases for ~10 seconds
4. **Force device into Doze mode:**
   ```bash
   adb shell dumpsys deviceidle force-idle
   # Device will throttle aggressively
   ```
5. Wait 40 more seconds (service running under Doze)
6. **Exit Doze mode:**
   ```bash
   adb shell dumpsys deviceidle unforce
   ```
7. Verify app responds; tap "STOP"

**ADB Measurement:**
```bash
# Before Doze
adb shell "while true; do echo '==='$(date '+%H:%M:%S'); \
  top -n 1 | grep voicetest; sleep 2; done" | tee cpu_doze.txt &

# After 10 seconds, force Doze
sleep 10 && adb shell dumpsys deviceidle force-idle

# Wait 40 seconds in Doze
sleep 40

# Exit Doze
adb shell dumpsys deviceidle unforce
```

**Expected Results:**
- CPU: Drops significantly while in Doze (may show <5%)
- RAM: Continues (service not killed)
- Service may be throttled; frames may pause

**Data to Record:**
- test_scenario: `doze_mode_forced`
- doze_duration_seconds: 40
- cpu_before_doze: 45%
- cpu_during_doze: 5%
- cpu_after_doze: 42%
- notes: "Service throttled in Doze; resumed after unforce"

---

## Scenario D: App Swiped from Recents (Process Death)

**Purpose:** Test service lifecycle when user swipes app away

**Procedure:**
1. Open VoiceTestActivity
2. Tap "START"
3. Wait 10 seconds
4. **Swipe app from recents** (or force-stop via `adb shell am force-stop ir.callbell.voicetest`)
5. Verify service stopped
6. Try to pull metrics

**ADB Commands:**
```bash
# Start monitoring
adb shell "while true; do echo '==='$(date '+%H:%M:%S'); \
  top -n 1 | grep voicetest; sleep 2; done" | tee cpu_swipe.txt &

# After 10 seconds, swipe away (or force-stop)
sleep 10 && adb shell am force-stop ir.callbell.voicetest

# Verify service is gone
sleep 2 && adb shell top -n 1 | grep voicetest
# Should output NOTHING
```

**Expected Results:**
- Service stops immediately
- CPU drops to 0% (process killed)
- Metrics file written up to stop point

**Data to Record:**
- test_scenario: `app_swiped_from_recents`
- service_runtime_seconds: 10
- service_stopped: YES
- cpu_after_swipe: 0%
- notes: "Service terminated; no persistence"

---

## Scenario E: Device Force-Stop (System Killing Process)

**Purpose:** Similar to Scenario D but via `am force-stop` instead of swipe

**Procedure:**
1. Open VoiceTestActivity
2. Tap "START"
3. Wait 15 seconds
4. **Force-stop via ADB:**
   ```bash
   adb shell am force-stop ir.callbell.voicetest
   ```
5. Verify service stopped
6. Pull metrics file

**Expected Results:**
- Identical to Scenario D (process killed)
- Service cannot recover without user interaction

---

## Scenario F: Device Reboot (Boot Persistence)

**Purpose:** Test whether service auto-starts on reboot (should NOT)

**Procedure:**
1. Reboot device:
   ```bash
   adb reboot
   ```
2. Wait for boot to complete (30–60 seconds)
3. Verify voicetest app is NOT running:
   ```bash
   adb shell top -n 1 | grep voicetest
   # Should output NOTHING
   ```

**Expected Results:**
- App does NOT auto-start
- No background service running
- Must be manually launched by user

**Data to Record:**
- test_scenario: `device_reboot`
- app_running_after_reboot: NO
- notes: "No auto-start; requires manual activation"

---

## Battery Measurement Protocol (All Scenarios)

**Setup:**
Before each scenario, record baseline battery:
```bash
adb shell dumpsys battery | grep level
# Example output: current level: 95
```

**During Test:**
Keep device plugged into USB (if needed for ADB), but note that USB power may affect battery readings. For accurate battery drain:
- Unplug USB between tests
- Let device run on battery only
- Record battery % before and after

**After Test:**
```bash
adb shell dumpsys battery | grep level
# Example output: current level: 94
```

**Calculation:**
```
Battery Drain (%) = Before - After
Drain per Minute = Drain (%) / (Duration in minutes)
Drain per Hour = Drain per Minute × 60
```

**Example:**
- Before: 95%
- After: 93% (60-second test)
- Drain: 2%
- Drain per minute: 2 / 1 = 2% per minute
- Drain per hour: 2 × 60 = 120% (unrealistic; indicates app consuming too much battery)

---

## CPU Measurement Details

**What `top` shows:**
```
PID  USER  PR  NI  VIRT  RES  SHR  S %CPU %MEM   TIME+ COMMAND
12345 u0_a  10  0  ... ...  ... S  45   8.5   0:12 ir.callbell.voicetest
        ↑
    CPU usage column (%)
```

**Interpretation:**
- **CPU %:** Instantaneous CPU usage at that moment (not average)
- **Average:** Collect 30+ samples over 60 seconds; calculate mean
- **Peak:** Maximum value from all samples

**Example Analysis:**
```
Sample 1: 42% CPU
Sample 2: 48% CPU
Sample 3: 45% CPU
Sample 4: 52% CPU
...
Sample 30: 41% CPU

Average = Sum / 30 = ~45%
Peak = 52%
```

---

## RAM Measurement Details

**What `dumpsys meminfo` shows:**
```
TOTAL       250000 KB (total app RAM)
Native Heap  50000 KB (C++ allocations)
Java Heap   100000 KB (Java objects)
Graphics    20000 KB (GPU memory)
...
```

**Interpretation:**
- **TOTAL:** Total RAM used by app
- **Peak:** Maximum TOTAL value during test

**Example:**
```
Start: TOTAL 150000 KB
Mid-test: TOTAL 240000 KB
End: TOTAL 220000 KB

Peak = 240000 KB = 240 MB
```

---

## Data Collection Template

For each scenario, record:

| Field | Example | Notes |
|-------|---------|-------|
| test_scenario | `screen_on_foreground` | From scenario name |
| device_model | `Pixel 6a` | Exact device |
| android_version | `14` | API level |
| timestamp | `2024-11-10 14:23:15` | Start time |
| duration_seconds | `60` | Test length |
| battery_before | `95` | Before test (%) |
| battery_after | `93` | After test (%) |
| battery_drain_percent | `2` | After - Before |
| battery_drain_per_hour | `120` | (drain %) × 60 / duration_min |
| cpu_avg_percent | `45` | Average from samples |
| cpu_peak_percent | `52` | Maximum from samples |
| ram_peak_mb | `240` | Peak TOTAL / 1024 |
| service_status_after | `running` or `stopped` | Still running? |
| notes | "Continuous speech, quiet environment" | Observations |

---

## Success Criteria

**Scenario A (Baseline):**
- CPU: <50% average (acceptable)
- RAM: <250 MB (acceptable on 4 GB device)
- Battery: <2% per minute (acceptable)

**Scenario B (Screen Off):**
- Service continues running ✓
- CPU may drop slightly (Doze throttling OK)
- RAM remains similar to baseline

**Scenario C (Doze):**
- Service continues but throttled ✓
- CPU drops significantly (<10%)
- Service resumes normal operation after Doze ends

**Scenario D/E (Swipe/Force-Stop):**
- Service stopped immediately ✓
- No persistence without user action ✓

**Scenario F (Reboot):**
- App does NOT auto-start ✓
- User must manually launch ✓

