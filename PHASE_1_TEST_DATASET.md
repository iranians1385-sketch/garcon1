# Phase 1 Test Dataset — Persian Restaurant Commands

**Purpose:** Standardized test phrases for Vosk WASM (Phase 1a) and AudioRecord VAD (Phase 1b)  
**Language:** Persian (Farsi)  
**Context:** Restaurant order management  
**Usage:** Record each phrase once per speaker; measure recognition accuracy

---

## Dataset Structure

### Category 1: Table Management (10 phrases)

| # | Persian | Transliteration | English | Complexity |
|---|---------|-----------------|---------|------------|
| 1 | میز سه | miz se | table 3 | Simple |
| 2 | میز شش | miz shesh | table 6 | Simple |
| 3 | برای میز پنج | baraye miz panj | for table 5 | Medium |
| 4 | سفارش میز هفت | sefaresh miz haft | order (for) table 7 | Medium |
| 5 | میزهای باز | mizhaye baz | open tables | Medium |
| 6 | تغییر به میز چهار | taghyir be miz chahaar | change to table 4 | Complex |
| 7 | میز دو و سه رو ادغام کن | miz do va se ro edgham kon | merge tables 2 and 3 | Complex |
| 8 | سفارش میز هشت رو کنسل کن | sefaresh miz hasht ro cancel kon | cancel table 8's order | Complex |
| 9 | میز نه آماده شد | miz noh amaade shod | table 9 is ready | Medium |
| 10 | میز ده رو صدا بزن | miz dah ro seda bezan | call table 10 | Medium |

### Category 2: Item Order (10 phrases)

| # | Persian | Transliteration | English | Complexity |
|---|---------|-----------------|---------|------------|
| 11 | دو تا قهوه | do ta ghahveh | 2 coffees | Simple |
| 12 | یه لاته بزرگ | ye latte bozorg | 1 large latte | Medium |
| 13 | سه تا کروسان شکلاتی | se ta croissant shokolati | 3 chocolate croissants | Medium |
| 14 | یک پیتزا مخصوص | yek pizza makhsos | 1 special pizza | Medium |
| 15 | دو نوشابه سرد | do noshabeh sard | 2 cold sodas | Medium |
| 16 | یه دوغ | ye doogh | 1 doogh (yogurt drink) | Simple |
| 17 | یک اسپرسو دوبل | yek espresso double | 1 double espresso | Medium |
| 18 | سه سلاد سزار | se salad Caesar | 3 Caesar salads | Medium |
| 19 | یه برگر پنیری | ye burger paniri | 1 cheese burger | Medium |
| 20 | چهار تا ساندویچ | chahaar ta sandwich | 4 sandwiches | Medium |

### Category 3: Status & Operations (10 phrases)

| # | Persian | Transliteration | English | Complexity |
|---|---------|-----------------|---------|------------|
| 21 | سفارش میز شش رو بگو | sefaresh miz shesh ro begu | read table 6's order | Medium |
| 22 | تمام سفارشات باز رو نشون بده | tamam sefareshat baz ro neshoon bede | show all open orders | Complex |
| 23 | آماده‌شده رو چند تا هست | amaade shode ro chand ta hast | how many are ready? | Complex |
| 24 | یه سفارش جدید | ye sefaresh jadid | a new order | Simple |
| 25 | ویرایش سفارش | viraayesh sefaresh | edit order | Medium |
| 26 | لاته رو کم کن | latte ro kam kon | remove the latte | Medium |
| 27 | بیشتر شکر | bishtar shekar | more sugar | Simple |
| 28 | سفارش ۴۲ برای میز هشت | sefaresh 42 baraye miz hasht | order 42 for table 8 | Complex |
| 29 | پرداخت شد | pardakht shod | paid | Simple |
| 30 | ببند | beband | close/finish | Simple |

---

## Test Protocol

### Recording Instructions for Speaker

1. **Environment:** Quiet office or recording studio (use prerecorded noise for Phase 1a testing)
2. **Microphone:** Standard phone microphone at natural speaking distance (~15–20 cm)
3. **Speaking Style:** Natural conversational pace, clear pronunciation
4. **Repetition:** Each phrase once per session
5. **Breaks:** Rest between phrases to simulate real usage

### Test Setup

**Scenario A: Quiet Office (Baseline)**
- No background noise
- Single speaker (native Persian)
- Record all 30 phrases × 1 session = 30 utterances
- **Expected outcome:** Near-perfect recognition (~95%+)

**Scenario B: Restaurant Low-Noise (Closed)**
- Prerecorded restaurant ambient (HVAC, light chatter, ~60–70 dB SPL)
- Single speaker (native Persian)
- Record all 30 phrases = 30 utterances
- **Expected outcome:** Good recognition (~85–95%)

**Scenario C: Restaurant High-Noise (Lunch Service)**
- Prerecorded restaurant lunch rush (kitchen, conversations, dishes, ~75–85 dB SPL)
- Single speaker (native Persian)
- Record all 30 phrases = 30 utterances
- **Expected outcome:** Moderate recognition (~65–80%, challenging)

**Scenario D: Multiple Speakers**
- Same environment as Scenario C
- 2–3 different speakers (if available: native + non-native accent)
- Record all 30 phrases per speaker
- **Expected outcome:** Measure speaker robustness

**Scenario E: Coffee Shop Stress Test**
- Prerecorded coffee shop peak hours (high noise, ~85–95 dB SPL)
- Single speaker
- Record subset (15 phrases, simple + medium complexity)
- **Expected outcome:** Stress test (~50–70% recognition if model survives)

---

## CSV Template for Ground-Truth Recording

**File:** `phase1_test_results.csv`  
**Format:** Comma-separated, UTF-8 encoding

```csv
session_id,timestamp,test_scenario,speaker_id,speaker_type,phrase_id,phrase_persian,phrase_english,spoken_audio_filename,recognized_transcript,confidence_score,is_exact_match,wer_percent,failure_type,cpu_avg_percent,cpu_peak_percent,ram_mb,battery_percent_before,battery_percent_after,device_model,android_version,notes
```

### CSV Column Definitions

| Column | Type | Example | Notes |
|--------|------|---------|-------|
| `session_id` | String | `1731234567890` | Timestamp or unique ID |
| `timestamp` | DateTime | `2024-11-10 14:23:15` | ISO 8601 format |
| `test_scenario` | String | `office_quiet`, `restaurant_lunch` | See test scenarios above |
| `speaker_id` | String | `speaker_1`, `speaker_native_1` | Unique speaker identifier |
| `speaker_type` | String | `native`, `non-native` | Speaker's accent/background |
| `phrase_id` | Integer | `1`, `15`, `30` | Phrase number from dataset |
| `phrase_persian` | String | `میز سه` | Exact phrase from dataset |
| `phrase_english` | String | `table 3` | English translation |
| `spoken_audio_filename` | String | `session_1_phrase_1.wav` | Optional; if audio stored locally |
| `recognized_transcript` | String | `میز سه` | What Vosk recognized |
| `confidence_score` | Float | `0.85`, `0.42` | Vosk confidence (0–1) |
| `is_exact_match` | Boolean | `true`, `false` | Exact match (per Section 5 of PHASE_1_TEST_PLAN) |
| `wer_percent` | Float | `0`, `20` | Word Error Rate (diagnostic) |
| `failure_type` | String | `exact_match`, `partial_oov`, `trailing_artifact`, `timeout` | If `is_exact_match = false`, why? |
| `cpu_avg_percent` | Float | `42.5` | Average CPU during phrase recognition |
| `cpu_peak_percent` | Float | `68` | Peak CPU during phrase recognition |
| `ram_mb` | Integer | `280` | RAM usage during recognition (peak) |
| `battery_percent_before` | Integer | `85` | Battery % at session start |
| `battery_percent_after` | Integer | `84` | Battery % at session end |
| `device_model` | String | `Pixel 6a`, `Redmi Note 9` | Exact device model |
| `android_version` | String | `14`, `13` | Android API level |
| `notes` | String | `Ambient HVAC, natural pace` | Environmental or technical notes |

### CSV Example

```csv
session_id,timestamp,test_scenario,speaker_id,speaker_type,phrase_id,phrase_persian,phrase_english,spoken_audio_filename,recognized_transcript,confidence_score,is_exact_match,wer_percent,failure_type,cpu_avg_percent,cpu_peak_percent,ram_mb,battery_percent_before,battery_percent_after,device_model,android_version,notes
1731234567890,2024-11-10 14:23:15,office_quiet,speaker_1,native,1,میز سه,table 3,session_1_phrase_1.wav,میز سه,0.95,true,0,exact_match,38,52,240,85,85,Pixel 6a,14,Baseline quiet environment
1731234567890,2024-11-10 14:23:20,office_quiet,speaker_1,native,2,میز شش,table 6,session_1_phrase_2.wav,میز شش,0.91,true,0,exact_match,40,55,245,85,85,Pixel 6a,14,Clear speech
1731234567890,2024-11-10 14:25:45,restaurant_lunch,speaker_1,native,1,میز سه,table 3,session_1_high_noise_1.wav,میز سه سفارش,0.68,false,33,trailing_artifact,45,78,260,85,84,Pixel 6a,14,High ambient noise from kitchen
1731234567890,2024-11-10 14:26:00,restaurant_lunch,speaker_1,native,11,دو تا قهوه,2 coffees,session_1_high_noise_2.wav,دو تا,0.52,false,50,partial_oov,48,82,265,84,84,Pixel 6a,14,Coffee shop rush; "تا" (ta) dropped
```

---

## Collection Procedure

1. **Create spreadsheet** using template above (Google Sheets, Excel, or CSV editor)
2. **For each test session:**
   - Record session_id (timestamp or UUID)
   - Record device_model, android_version
   - Record test_scenario (office, restaurant, coffee shop)
   - For each phrase:
     - Play phrase to speaker (via phone speaker or headset)
     - Record recognized transcript (copy from Vosk output)
     - Record confidence_score (from Vosk)
     - Determine is_exact_match (compare to phrase_persian)
     - Calculate WER if needed (use online WER calculator or script)
     - Fill CPU, RAM, battery columns (from ADB measurements)
3. **Save as CSV** after each session
4. **Provide to analyst** for aggregation and statistical analysis

---

## Prerecorded Noise Files (For Phase 1a)

**Source:** Use prerecorded restaurant audio from:
- YouTube: "restaurant ambience" videos
- Zenodo: https://zenodo.org/search?q=restaurant+noise
- BBC Sound Library: https://www.bbc.co.uk/sounds/

**Specifications:**
- Format: MP3 or WAV
- Duration: 2–5 minutes per scenario
- Target SPL (dB):
  - Quiet office: 50–60 dB
  - Restaurant closed: 60–70 dB
  - Restaurant lunch: 75–85 dB
  - Coffee shop: 85–95 dB
- Mono or stereo OK (will be mixed with speech)

**Playback setup:**
- Phone speaker or external Bluetooth speaker
- Play noise continuously in background
- Speaker speaks phrases over noise (natural overlapping)
- Vosk processes live microphone input

---

## Data Submission

After completing all test sessions, provide:

1. **CSV file:** `phase1_test_results.csv` (all rows combined)
2. **Device info:** Note for each device (Pixel 6a, Redmi Note 9, etc.)
3. **Audio files:** (Optional) Raw speech samples if needed for debugging
4. **Notes:** Environmental conditions, speaker background, any anomalies

**Expected deliverables:**
- Minimum 30 utterances × 3 scenarios = 90 rows (single speaker)
- Preferred 30 utterances × 3 scenarios × 2–3 speakers = 180–270 rows
- Plus Phase 1b VAD metrics from AudioRecord prototype

