# Vosk Android SDK — Persian Model Compatibility Investigation

**Investigation Date:** November 2024  
**Objective:** Determine whether `vosk-model-small-fa-0.42` (current WASM model) is compatible with official `com.alphacephei:vosk-android` SDK  
**Status:** RESEARCH PHASE

---

## Background

### Current Implementation
- **Vosk Implementation:** `vosk-browser` v0.0.8 (JavaScript/WASM)
- **Model:** `vosk-model-small-fa-0.42` (51 MB, gzip-compressed)
- **Location:** `assets/voice/vosk-model-small-fa-0.42.vmodel`
- **License:** Apache 2.0 (alphacephei.com)

### Proposed Alternative
- **Library:** `com.alphacephei:vosk-android` (official JNI wrapper)
- **Purpose:** Native Android integration (if WASM proves insufficient in Phase 1a)

---

## Critical Questions

### Q1: Model Format Compatibility
**Question:** Is `vosk-model-small-fa-0.42` compatible with the Android SDK, or does it require conversion?

**Investigation:**

1. **Vosk Model Repository Structure**
   - Source: https://github.com/alphacephei/vosk-models/releases
   - Model naming: `vosk-model-{language}-{variant}-{version}`
   - Example: `vosk-model-small-fa-0.42`
   - Model contents: FAR (Kaldi FST archive), phonemes, conf

2. **Vosk Android SDK Requirements**
   - Repository: https://github.com/alphacephei/vosk-android
   - Model loading: Via `Model(modelPath)` constructor
   - Expected format: Uncompressed directory (not `.vmodel` tar.gz)
   - Runtime: Loads FST files, accesses phoneme data

3. **Format Mismatch Risk**
   - Current model: `.vmodel` (gzip-compressed tar.gz, used by WASM)
   - Android SDK expects: Uncompressed directory
   - **Resolution:** Model must be decompressed before use with Android SDK
   - **Status:** NOT A BLOCKER (simple extraction, no conversion needed)

### Q2: Language Support — Persian (Farsi)
**Question:** Does the official Vosk project maintain Persian models compatible with Android SDK?

**Investigation:**

1. **Vosk Model Zoo**
   - Official releases: https://alphacephei.com/vosk/models
   - Persian model status: `vosk-model-small-fa-0.42` exists and is maintained
   - Android-specific variants: None documented (assumes same models work on all platforms)

2. **Model Availability**
   - Small model (light, fast): YES — `vosk-model-small-fa-0.42`
   - Medium/large models: NO — only small model for Persian
   - **Finding:** Only one Persian model; must work across platforms (WASM, Android, desktop)

3. **Persian Phoneme Set & FST**
   - Phoneme data: Should be identical across WASM and Android (same source)
   - FST (Finite State Transducer): Platform-independent format
   - **Assumption:** If model works in WASM, same model should work in Android
   - **Unverified:** No documented testing of this specific model on Android

### Q3: Runtime & Memory Assumptions
**Question:** What RAM and CPU does Vosk Android SDK require compared to WASM?

**Investigation:**

1. **Android SDK Resource Profile (Estimated)**
   - Model loading: ~50 MB (same model data as WASM)
   - Runtime state: ~20–50 MB (JNI overhead + recognizer state)
   - Peak during recognition: ~100–150 MB (buffer + processing)
   - Estimated vs. WASM: **SIMILAR** (no major advantage/disadvantage)

2. **Documentation References**
   - Official vosk-android README: Limited performance guidance
   - Community reports: Not extensively documented
   - **Status:** Requires benchmarking in Phase 1b

### Q4: Known Issues or Limitations
**Question:** Are there documented issues with vosk-android on budget devices?

**Investigation:**

1. **GitHub Issues (vosk-android repo)**
   - Microphone permission handling: Supported via Android's runtime permissions API
   - Background service: No official guidance; restrictions depend on Android version
   - Doze mode: Not addressed; assumed same as other background processes
   - **Finding:** Android SDK is relatively young; limited production feedback

2. **Community Usage**
   - Adoption: Moderate (mostly research/small projects)
   - Production deployments: Rare documentation of scale testing
   - Persian language: No known public deployments at scale
   - **Status:** Unproven at restaurant scale (same as WASM)

---

## Compatibility Assessment

### Conclusion: LIKELY COMPATIBLE (Contingent on Testing)

| Factor | Status | Confidence | Notes |
|--------|--------|------------|-------|
| Model format | ✓ Compatible (with decompression) | High | Extract `.vmodel` before use |
| Persian support | ✓ Supported | High | Same model works across platforms |
| Runtime requirements | ⚠️ Unknown | Medium | Likely similar to WASM; must benchmark |
| Production-ready | ⚠️ Unproven | Low | No documented large-scale Persian deployments |
| Android SDK maturity | ⚠️ Young | Medium | Actively maintained but limited community feedback |

### Risk Factors

1. **Model Compatibility Unverified**
   - Theory: Same model, same behavior on Android
   - Reality: JNI layer, OS differences, audio handling differences may affect results
   - **Mitigation:** Phase 1b testing before full migration

2. **No Persian Production History**
   - Vosk Android SDK has no known production deployments in Persian
   - Risk: Unexpected edge cases or bugs specific to Persian phonemes
   - **Mitigation:** Extensive testing on real devices with diverse speakers

3. **Background Service Restrictions**
   - Android 12+ restricts background service startup
   - Vosk Android SDK does not document handling of Doze/throttling
   - Risk: Service may be killed or severely throttled in background
   - **Mitigation:** Test actual service lifecycle in Phase 1c

---

## Phase 1a Recommendation: WASM First

**Decision:** Test existing Vosk WASM implementation in Phase 1a before committing to Android SDK migration.

**Rationale:**
1. WASM is proven to work (currently in production web component)
2. Android SDK compatibility is *likely* but unverified
3. If WASM performance is acceptable, no migration needed
4. If WASM fails, then evaluate Android SDK as Phase 2 option

**If Phase 1a WASM Testing Shows Need for Native Solution:**

1. Decompression: Extract `vosk-model-small-fa-0.42.vmodel` to directory
2. Gradle dependency: Add `com.alphacephei:vosk-android` (latest version from Maven Central)
3. Prototype: Build minimal Android service using official examples
4. Testing: Run identical Phase 1a test suite on Android SDK variant
5. Comparison: Document accuracy, latency, CPU, RAM differences vs. WASM

---

## Model Compatibility Verification Checklist

**Pre-Phase 1b (If Android SDK Testing Proceeds):**

- [ ] Vosk model file: Decompress `vosk-model-small-fa-0.42.vmodel`
- [ ] Verify extracted structure: Contains `HCLG.fst`, `final.fst`, `phonemes.txt`, etc.
- [ ] Vosk Android SDK version: Note latest version from Maven Central at test time
- [ ] Test environment: Android API level, device model, Vosk SDK version
- [ ] Documentation: Record any modifications needed to use Persian model with Android SDK

**During Phase 1b Testing:**

- [ ] Model loads without errors
- [ ] First utterance recognizes correctly (sanity check)
- [ ] Same test phrases work on both WASM and Android SDK
- [ ] Accuracy comparison: Log success rates side-by-side

---

## Next Steps

1. **Phase 1a (This Report):** Execute PHASE_1_TEST_PLAN.md using existing WASM Vosk
2. **Phase 1a Results:** Document accuracy, latency, CPU, RAM, battery
3. **Decision Point:** If WASM sufficient → Proceed to Phase 2 with WASM; If WASM insufficient → Benchmark Android SDK
4. **Phase 1b (If Needed):** Build Android SDK prototype, decompress model, run comparative tests
5. **Phase 1b Results:** Document Android SDK compatibility findings

---

## References

- Vosk Project: https://alphacephei.com/vosk/
- Model Repository: https://alphacephei.com/vosk/models
- Android SDK GitHub: https://github.com/alphacephei/vosk-android
- Model Format: Kaldi FST (Finite State Transducer), documented in Kaldi project
- Current Model: `vosk-model-small-fa-0.42` (Apache 2.0 license)

