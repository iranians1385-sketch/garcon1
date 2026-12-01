# Audit Correction Summary

## Documents Created

1. **REPOSITORY_AUDIT_CORRECTED.md** — Verified facts, corrected claims, critical gaps
2. **TECHNICAL_DECISIONS.md** — 7 unresolved decisions with options and recommendations
3. **PHASE_1_TEST_PLAN.md** — Executable 2–3 week feasibility experiment

---

## Verified Facts (Correct)

- ✓ Capacitor 6.2.0 (core 6.0.3, android 6.2.1)
- ✓ Min SDK 22, Target SDK 34
- ✓ RECORD_AUDIO + MODIFY_AUDIO_SETTINGS permissions declared
- ✓ AlertRealtimeService foreground pattern exists (reference only)
- ✓ Backend voice routes complete (5 routes, properly authenticated + throttled)
- ✓ VoiceAssistantController production-ready code
- ✓ Web voice component fully implemented with 16 test files
- ✓ Vosk model Apache 2.0 licensed, 51 MB
- ✓ No blocking open-source licensing issues

---

## Incorrect Claims (Previous Audit)

1. **openWakeWord Persian models exist**
   - **Fact:** English-only; Persian requires 2–4 week training investment

2. **Silero Wake Word is viable**
   - **Fact:** Silero does not have wake-word detector; only VAD and STT

3. **Vosk easily ports to native Android**
   - **Fact:** Vosk is WASM-only; native integration requires JS engine embedding (very hard)

4. **Web voice is production-ready**
   - **Fact:** Code + tests exist; unproven in production (no metrics, no real noise testing)

5. **whisper.cpp safe on 4 GB RAM**
   - **Fact:** 500–800 MB peak usage is risky; requires benchmarking

6. **FOREGROUND_SERVICE_MICROPHONE not needed**
   - **Fact:** Required on Android 14+; currently missing (blocks Play Store)

7. **App can auto-start voice on boot**
   - **Fact:** Android 12+ background restrictions prevent this; only user-initiated works

---

## Critical Gaps (Blockers for Phase 2)

1. **FOREGROUND_SERVICE_MICROPHONE permission missing** — Add to AndroidManifest.xml
2. **RECORD_AUDIO runtime permission request not implemented** — App will crash on first mic access
3. **Microphone service lifecycle design missing** — Needs onCreate/onStartCommand/onDestroy
4. **Real restaurant noise tolerance untested** — Vosk unproven in production conditions
5. **Budget device performance untested** — 4 GB Snapdragon 665 behavior unknown
6. **Web tests not running in CI** — Unknown if 16 voice tests pass
7. **Shenava commercial license undocumented** — Cannot use as fallback without verification

---

## Recommendations (Priority Order)

### Phase 1 (2–3 weeks) — Audio Feasibility Testing

**Three parallel workstreams:**

1. **Vosk Validation (1 week)**
   - Test speech recognition in office + restaurant + coffee shop noise
   - Measure success rate (target ≥70% in live restaurant)
   - Measure latency, CPU, RAM, battery
   - **Acceptance:** High-noise success ≥70%, latency <3s, CPU <50%, RAM <400MB

2. **AudioRecord + VAD Prototype (1.5 weeks)**
   - Minimal Kotlin service for audio capture + energy-based VAD (no ASR)
   - Test CPU, RAM, battery overhead
   - Test VAD accuracy (false positive/negative rates)
   - **Acceptance:** CPU <20% idle, RAM <50MB overhead, battery <10% per 8 hours

3. **Permissions & Lifecycle Review (0.5 weeks)**
   - Add missing FOREGROUND_SERVICE_MICROPHONE permission
   - Implement RECORD_AUDIO runtime permission request
   - Code review: lifecycle, resource management
   - Verify builds on Android 14 emulator

**Phase 1 Deliverables:**
- Test report (success rates, latency, CPU/RAM/battery metrics)
- Go/no-go decision on Phase 2
- Code fixes (permissions, runtime request)

**Phase 1 Effort:** ~40 hours (1 FTE × 1 week)

### Phase 2 (If Phase 1 GO — 4–6 weeks)

- Native foreground service for audio capture + VAD
- Vosk or whisper.cpp integration (decision based on Phase 1 results)
- Capacitor plugin bridge to web component
- E2E testing: manual activation → audio → speech recognition → order execution

### Phase 1 Testing Key Metrics

| Metric | Target | Notes |
|--------|--------|-------|
| Vosk accuracy (high-noise restaurant) | ≥70% | Go-to-Phase-2 criterion |
| Latency (P50) | <3 seconds | Audio end → transcript |
| CPU (avg) | <50% | Sustainable on budget device |
| RAM (peak) | <400 MB | Safe on 4 GB device with 3.2 GB available |
| Battery drain | <0.75%/min | Sustainable for ~2 hour session |
| VAD false positive (noise) | <5% | Restaurant HVAC shouldn't trigger |
| VAD false negative (speech) | <10% | Real speech should be detected |

---

## Technology Decisions (Deferred to Phase 2)

1. **Wake Word:** Manual activation for MVP (no wake word yet)
2. **ASR Engine:** Validate Vosk in Phase 1; if fails, benchmark whisper.cpp
3. **Background Service:** User-initiated only (no always-listening)
4. **Model Download:** On first use (Phase 2 upgrade to WiFi-only)
5. **Audio Recording:** Prerecorded restaurant samples for Phase 1 testing (no live recording)
6. **Audio Logging:** Disabled by default; enable post-MVP with legal review
7. **Error Handling:** Text fallback + web panel always available

---

## Estimated Claude Code Effort for Phase 1

**Workstream A (Vosk Testing):** 8 hours
- Deploy app to 2 devices
- Execute test protocol in 3 locations
- Analyze metrics
- Write report

**Workstream B (AudioRecord Prototype):** 16 hours
- 200–300 lines Kotlin
- Test harness + logging
- CPU/RAM/battery measurement
- Data analysis

**Workstream C (Permissions + Review):** 8 hours
- Add FOREGROUND_SERVICE_MICROPHONE to manifest (5 min)
- Implement RECORD_AUDIO runtime request (2–3 hours of Kotlin)
- Code review + issue resolution (4 hours)

**Total Phase 1:** ~32–40 hours (4–5 days of focused work)

---

## Next Action

**STOP HERE.** Await approval before proceeding.

Approve or reject:
1. Phase 1 scope (3 workstreams, 2–3 weeks)?
2. Recommended test acceptance criteria (70% accuracy in noise, <50% CPU, etc.)?
3. Decision to defer wake word and focus on manual activation for MVP?
4. Phase 1 effort estimate (32–40 hours)?

If approved, ready to begin Phase 1 planning and device procurement.
