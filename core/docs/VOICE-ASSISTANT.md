# Garcon waiter voice assistant (دستیار صوتی گارسون)

This assistant runs on the Floor (`/garcon/{id}`) and Orders pages. Speech recognition and command understanding work locally; optional Gisoo validation can be enabled for ambiguous speech.

## Architecture

```
mic → AudioWorklet (16-bit float chunks, energy VAD) ─┐
                                                      ├─ Vosk WASM in a Web Worker (vosk-browser 0.0.8)
model (assets/voice/*.vmodel, ~53 MB, IndexedDB cache)┘   + runtime grammar (menu, tables, numbers, verbs)
          │ text
          ▼
resources/js/voice/nlu.js        deterministic Persian intent engine (no ML): items, quantities, variants, table, order id, context
resources/js/voice/executor.js   builds a previewable plan and runs it through the EXISTING endpoints
          │                      (venues.createOrder / venues.updateOrder / venues.updateOrderStatus / venues.deleteOrder)
          ▼
VoiceAssistant.vue               orb, push-to-talk, confirmation card, undo, errors
backend (thin)                   GET  garcon/{restaurant}/voice/context  → menu, tables, active orders, journeys, permissions, URLs
                                 POST garcon/{restaurant}/voice/ai/validate → optional Gisoo transcript validation
                                 POST garcon/{restaurant}/voice/log      → audit log (laravel.log, "[voice-assistant]")
```

* Speech recognition and NLU both run **on the device**. Audio never leaves the browser.
* If the constrained Vosk grammar reports unknown words, the assistant asks for one repeat and lowers confidence on any remaining result; unknown words also block hands-free confirmation.
* All business rules stay server-side: prices, journeys, payments, permissions and service fees. Voice cannot record payments or cancel a whole order. It points the waiter to the order card instead.
* Mutations always show a confirmation card. Auto-confirm (3 s) is opt-in in ⚙️. Undo is available for 8 s.
* The optional Web Speech fallback (Chrome/Edge cloud) is **off by default**.
* Gisoo is an optional clarification layer for low-confidence speech and commands the local NLU cannot parse. The browser sends text and a short clarification history to this app's authenticated endpoint; the app sends only those text turns and STT confidence to Gisoo (not audio, menu, order, or customer data). Gisoo can ask a targeted follow-up question or propose a normalized command. Every proposal must still parse as a supported command in local NLU and requires manual confirmation; AI cannot execute an order action. If Gisoo is unavailable or uncertain, the assistant asks the waiter to repeat the full command.

### Optional Gisoo validation

Set these values in the Laravel server's `.env`, then clear cached config if config caching is enabled:

```dotenv
GISOO_ENABLED=true
GISOO_BASE_URL=https://gisoo.pro/api
GISOO_API_KEY=your-server-side-api-key
GISOO_MODEL=DeepSeek-V4.1-Flash
GISOO_TIMEOUT=8
GISOO_CA_BUNDLE=
```

The API key must stay server-side and must not use a `VITE_` prefix. Gisoo validation is disabled by default. Set `GISOO_CA_BUNDLE` to a trusted PEM bundle path only if PHP cannot verify the server certificate; do not disable TLS verification. Rotate any API key that has been shared in chat or another public channel.

## Using it

* Tap the orb (bottom-left) and speak. Recording stops on silence.
* Or hold the orb, or hold **Alt+V**, for push-to-talk.
* `Enter` confirms, `Esc` cancels, and you can also type a command.
* Examples:
  * «برای میز چهار دو تا لاته اضافه کن»
  * «میز شش سه تا کروسان شکلاتی»
  * «سفارش میز سه رو بفرست برای آماده‌سازی»
  * «وضعیت سفارش میز پنج رو بگو»
  * «یک اسپرسو به این سفارش اضافه کن» (needs an open order sheet or edit modal)
  * «لاته رو از سفارش میز چهار حذف کن»
  * «سفارش ۴۹۲ آماده شد»

### Correcting a voice order

* While an order preview is open, you can correct its table, item, quantity, size, syrup, or drink temperature in a natural follow-up (for example: «نه، برای میز پنج می‌خوام؛ سایز بزرگ، سیروپ کارامل، نوشیدنی سرد»). Recognized changes stay on the same draft; an unclear correction leaves the preview unchanged and asks you to clarify.
* Every correction requires a fresh review and explicit confirmation. It cannot be auto-committed.
* Immediately after a table order is submitted, a clear table correction moves that same identified order through the existing move-table action; it shows a new preview and does not create a duplicate order. If the order cannot be identified, the assistant asks for clarification.

## Adding a command

1. Add the intent to `INTENTS` in `resources/js/voice/nlu.js` (id, label, trigger phrases). If needed, add a rule in `detectIntent()`.
2. Add a planner with the same id in `executor.js` (`planners`). It returns `{ kind, title, verb, lines, speak, run(freshCtx) → { undo } }` and must call an existing endpoint.
3. Add phrasings to `tests/js/voice/nlu.test.js` and run `npm test` (Vitest).

New words in phrases, menu names, variant labels and table names go into the recognizer grammar automatically.

## Model hosting

* File: `assets/voice/vosk-model-small-fa-0.42.vmodel`. This is the official `vosk-model-small-fa-0.42` zip (Apache-2.0, alphacephei.com/vosk/models) repacked as tar.gz.
* The `.vmodel` extension is deliberate. Download managers common in Iran (IDM) intercept `*.tar.gz` and `*.zip` requests from the browser and return an empty `204`, which breaks loading.
* `push.sh` deploys it with the rest of the project. You can override it with `VOICE_MODEL_URL` (a CDN, same-origin or CORS-enabled) and `VOICE_MODEL_VERSION`.
* **Rename the file whenever its content changes.** The worker caches by URL, permanently, in IndexedDB.
* nginx (add to `deploy/cloud/nginx-garcon.conf` server block):

```nginx
location ^~ /assets/voice/ {
    types { application/octet-stream vmodel; }
    add_header Cache-Control "public, max-age=31536000, immutable";
    gzip off;            # already compressed
    access_log off;
    try_files $uri =404;
}
```

## Mobile app (Capacitor)

`mobile/android/app/src/main/AndroidManifest.xml` now declares `RECORD_AUDIO` and `MODIFY_AUDIO_SETTINGS`. Capacitor's `BridgeWebChromeClient` then asks for the runtime permission on the first mic tap.

**Remaining step:** rebuild and publish the APK (`cd mobile && npx cap sync android`, then build the release in Android Studio or Gradle). The web side needs nothing more, because the app loads the live panel over HTTPS.

## Limits

* Small model: about 53 MB download once per device. A cached start takes about 2 s per page session, after which the model stays loaded until 5 min idle.
* Grammar-constrained recognition is accurate for menu/table/number words. Any out-of-vocabulary speech is forced onto the nearest in-grammar words, so the card shows "شنیدم: …" and low-confidence warnings. Nothing runs without confirmation unless auto-confirm is on, and auto-confirm is disabled whenever there is a warning.
* The microphone needs HTTPS (or localhost).

---

## v2 (Oct 16, 2026): numbers/tables, variants and add-ons, accuracy, hardening

### Variants and add-ons
- `resources/js/voice/variants.js` wraps the panel's own `useMenuVariants` composable, so defaults, combo validity, additive/combo pricing, `variant_text` (`«گروه: گزینه، …»`, in the same `selectedRadio` order) and `unit_price` (base + option deltas + extras) are exactly what QuickOrderModal produces.
- The voice line payload matches the panel: `{menu_id, quantity, extras:[ids], variants: comboId|null, variant_text, unit_price}`. Create also sends `payment_mode: 'on_table'`.
- Parsing:
  - Option and add-on words are matched per item, after the item or after «با / همراه / بدون».
  - Words shared by every option of a group («شیر») and group-title words («سیروپ») carry less weight.
  - An unclear choice (for example «عربیکا» = 50 or 80) is **asked, never guessed**.
  - «بدون X» removes an add-on, or picks an option named «بدون …».
  - Numbers inside labels («هشتاد عربیکا») are not quantities.
  - One sentence can hold several items with different options.
- Data-model facts:
  - `default_option_index` is NOT NULL, so the panel always pre-selects a default.
  - The assistant therefore treats a group as "must ask" only when:
    - the default is invalid,
    - the combination has no matching row,
    - the waiter said something ambiguous for that group, or
    - the setting «همیشه گزینه‌های قیمت‌دار را بپرس» is enabled.
  - Extras have no min/max/required columns, so they are optional multi-select. `extra_groups[].min_select/max_select` are honoured if the API ever sends them.
- Card:
  - Shows line price.
  - Option chips show price deltas and disabled combos.
  - All variant groups and their options remain visible on the order card while confirming, listening, or answering another question. Missing groups are highlighted.
  - With conversation mode enabled, the microphone stays in command-listening mode while a voice-created order awaits confirmation. The recognizer ends a phrase to process it, then resumes listening without asking you to tap again. It accepts full local voice commands, not only «yes/no»: say one or several changes in a single phrase (for example «رگولار رو بزرگ، سرد و با سیروپ کارامل کن»), or say further changes in separate turns; then say «تایید». The assistant applies recognized variant/add-on changes to the current preview instead of replacing the order. Every variant group, including those with a preselected default, also keeps its optional microphone action.
  - After required variant choices, the assistant asks about available optional extras for each item. Staff can say one or several names, answer «نه», or select multiple chips and finish with «تمام». Extras already stated in the original command remain selected.
  - Add-on toggles remain available on the confirmation card for changes.
  - A voice follow-up («کدوم سایز؟») runs with a grammar limited to that group. The answer is accepted only when it maps to exactly one option, and the follow-up is asked at most twice.

### Tables and numbers
- Valid tables are seating tables plus tables of active orders. With neither, any number is accepted.
- An unknown table is snapped only when exactly one confusable real table exists (for example 30→3). It is always flagged. Otherwise the card asks with table chips.
- Persian variants and mishearings handled:
  - «میزه/میزو/میزی», glued «میزسه»
  - «می» + number
  - «سریع/سرو/سرد…» → ۳ after a table word
  - a table whose «میز» was lost («برای سیزده سه تا …», «سفارش سرو بفرست»)
  - merged «میز شیش تا» → table 6, qty 6
  - «هشتاد» → ۸
- Every one of these is flagged (`table_uncertain` / `qty_uncertain`), so it shows a warning and is never auto-confirmed.
- The grammar no longer contains «سریع/فوری», nor title-only words that are number mishearings («سرو»).

### Accuracy (local test set: 62 Piper TTS recordings, 2 voices; tables 1–20, qty 1–10, the 5 v1 commands, 5 variant phrases, 1 follow-up)
- v1 NLU + v1 grammar: 38/62.
- v2 (same model, small-fa-0.42 + grammar): 59/62. Hybrid grammar + free pass: 60/62.
- No silently-wrong results: every miss is either flagged or asks for the table.
- Real Chrome headless with fake mic audio, v2 build: 56/62 (the 2 follow-up files are excluded; see the limitation below).
- Engines compared on the same set (offline, same NLU):

  | Engine | Correct |
  |---|---|
  | small-fa-0.42 + grammar | 59/62 |
  | small-fa-0.5 + grammar | 48/62 (several menu words missing from its lexicon) |
  | fa-0.5 large (1.1 GB, no grammar possible) | 23/62 |
  | Whisper base | 0–3/62 |
  | Whisper small, with menu prompt | 16/62, 1.2 s/file on a server CPU |

  The recommendation is to keep small-fa-0.42 + grammar + hybrid rescoring.
- vosk-browser 0.0.8 exposes no `setMaxAlternatives`/n-best. The hybrid instead runs a second, unrestricted recognizer on the same audio, and `nlu.chooseHypothesis()` picks the intent-consistent hypothesis. A close runner-up is shown as a one-tap «یا منظورتان این بود؟» chip.

### Hardening
- Network drop mid-submit:
  - 15 s timeout.
  - On a lost response the order is re-fetched. If the change is already there it is reported as done, so there is no duplicate.
  - Otherwise «ارسال دوباره» is shown, and it is safe to press.
  - When offline, nothing is sent.
- Concurrent edits:
  - Updates are rebuilt on the freshly fetched order and flagged.
  - Create refuses if another waiter opened an order on that table meanwhile.
  - Undo refuses if the order changed after our write.
- Mic unplugged or taken while listening → «اتصال میکروفون قطع شد».
- Tab hidden → listening, follow-up and the auto-confirm countdown stop. Context refreshes when the tab is visible again.
- UX:
  - A clearer listening state shows «صدای شما می‌رسد ✓ / صدایی نمی‌رسد».
  - Silence tolerance is 2 s by default (setting: 1.3 / 2 / 3 s; push-to-talk 6 s).
  - «اصلاح» edits the heard text.
- Tuning log: every outcome (heard text, alternatives, the waiter's corrections, issues, items, table) is appended to `storage/logs/voice-assistant.jsonl` on the server.

### Conversation (dialog manager)
- `resources/js/voice/dialog.js` adds `createDialog({nlu, getCtx, lookupCustomers, settings})`. Each utterance (voice, typed, or a tapped chip) goes to `handle(text, {choice})`, which returns one of:
  - `{ask: {kind, prompt, chips}}`: a slot is missing; the UI asks in the chat and offers chips.
  - `{ready, cmd}`: the confirmation card is shown.
  - `{cancelled}` or `{unknown}`.
- Each intent has a slot schema (`INTENT_SCHEMAS`). A slot is `{required(cmd, ctx), filled(cmd), ask(cmd, ctx), accept(cmd, text, parsed, ctx, nlu, ask, hooks)}`.
- Corrections at any point: «نه میز پنج», «نه سه تا», «نه بزرگ», «نه نقدی», or a new phone/name patch the current command and keep the rest. «لغو / بیخیال» cancels.
- Fillers are ignored («اِ، امم، چیزه، یعنی، ببین، خب…»).
- A status change that would leave «در انتظار پرداخت» («بفرست آماده‌سازی» on an unpaid order) becomes a payment dialog first, exactly as the panel opens its payment modal first (`needsBillSplitReview`).
- Payments are never guessed:
  - A single method means the whole amount.
  - «نصفش X نصفش Y» or «صد هزار X بقیه Y» are split payments.
  - A half-heard split (measured: «کارت» heard as «کرد») or any unplaced word in a payment sentence makes the assistant ask the method again.
  - Tenders must sum exactly to the server's collectible amount.
  - If the stored order total differs from the item total, voice payment is refused (see the findings below).
- Continuous conversation (setting «حالت گفتگو», on by default):
  - After the assistant asks something, it speaks the question and listens again.
  - After a card appears it asks «تایید می‌کنید؟» and listens for «آره/تایید» (confirms) or «نه، …» (correction).
  - Silence returns to the buttons.
  - Typed input never auto-listens.

### Full-screen chat UI
- The panel is now full screen, with a centred 46 rem column on desktop and the full width on mobile. It has:
  - user and assistant bubbles
  - the confirmation card as an assistant bubble
  - one-tap answer chips (keys 1–9)
  - a "typing" indicator
  - a bottom dock with a text field and a big mic orb (tap = toggle, hold = push-to-talk), with live partial text and a level hint
  - Esc or X to close
- It is RTL, follows the app's light/dark theme, respects reduced motion, and handles safe areas. The floating orb opens the chat and hides while it is open. Releasing the orb is now caught on `window` (fixed a stuck push-to-talk when the orb disappeared under the pointer).
- New settings: «حالت گفتگو», and «برای سفارش جدید اسم/شماره مشتری را بپرس» (off by default).

### Staff-panel action inventory (intent + slots)
Status key: **done** = voice → dialog → card → same endpoint/payload as the panel, unit-tested, and E2E-tested against the local DB where marked (E2E). **planned** = schema below; to add one, write an `INTENTS` entry (phrases) in `nlu.js`, a schema in `dialog.js`, and a planner in `executor.js`.

| Area | Intent | Slots | Panel endpoint | Status |
|---|---|---|---|---|
| Orders | `add_items` (new order or add to an open one) | table, items[{menu, qty, options, extras}], customer?, customer_pick? | `createOrder` / `updateOrder` | done (E2E) |
| Items | `remove_items` | order, items[{menu, qty}] | `updateOrder` | done |
| Items | `set_qty`, change options of an existing line | order, line, qty / options | `updateOrder` | planned |
| Variants/extras | options in any item sentence, voice follow-up, chips | item.options, item.extras | (inside the item payload) | done (E2E) |
| Notes | `note` | order, text | `updateOrder.message` (appends) | done (E2E) |
| Customer | `set_customer` (attach to an existing order) | order, name/phone → loyalty lookup → pick / new | `orderCustomerSuggest` + `updateOrder` | done |
| Customer | customer on a new order (lookup, attach, quick-register by phone) | in `add_items` | `orderCustomerSuggest` + `createOrder` (the server registers the customer) | done (E2E) |
| Tables | `move_table` | order, to_table | `updateOrder.table_number` | done (E2E) |
| Tables | merge / split bills | orders, items | `OrderBillSplitPanel` endpoints | planned |
| Seating | table status (free / busy / cleaning) | table, status | seating table PATCH | planned |
| Status | `send_prep`, `mark_ready`, `next_step`, `complete` | order (state-machine step) | `updateOrderStatus` (server validates) | done |
| Status | `cancel_order` | order (red confirmation, no voice undo) | `deleteOrder` | done |
| Payment | `pay` («پرداخت شد / حساب کرد») | order, method(s), amount/split, open_account{name, phone} | `updateOrderStatus` with `tenders` (+ `open_account`) | done (E2E: POS, split cash + card) |
| Payment | correct tenders afterwards | order, tenders | `updateOrderPaymentTenders` | planned |
| Payment | settle an open account | customer, amount, method | `customers/{id}/settle` | planned |
| Discounts | coupon / manual discount | order, code or amount | coupon endpoints | planned |
| Charges | manual charge / refund after edits | order, amount | manual charge/refund | planned |
| Loyalty | points balance / redeem | customer, points | loyalty points | planned |
| Calls | `resolve_call` («میز ۵ رسیدگی شد»); lists pending calls when no table | table | `waiter-calls/{id}/resolve` | done |
| Alerts | read pending alerts | – | `orders/alerts/pending` | planned |
| Customer | call customer (pickup ready) | order | `call-customer` | planned |
| Read | `status` («وضعیت میز ۵»، «وضعیت سفارش شماره ۵۰۶»، «وضعیت میزها») | table / order id / all open table orders | context | done |

### Findings
- **Stored price vs item total (pre-existing, panel too).** `PostController@updateOrder` sets `$order->price = $newAmount` but does not save it on the counter-payment path. The DB keeps the old total, the panel lists the recalculated one, and `updateOrderStatus` validates tenders against the stored one. Seen on a test order: 620,000 stored vs 1,260,000 shown. The server rejected the payment and nothing was recorded. The voice assistant now detects this (`stored_price` in the context) and refuses with a clear message. The server code was not changed.

### Known limitations / not verified
- Accuracy was measured on synthetic TTS audio, not on real waiters in a noisy café. Use the jsonl log to tune from real failures.
- Chrome's fake-mic file restarts for every new getUserMedia, so the follow-up could not be driven end-to-end headless. Its answer mapping is verified offline (2/2) and in unit tests.
- No physical Android/iOS device test.
- Multi-turn E2E used real audio for the first utterance and typed text or chip taps for the follow-ups. The continuous voice loop is unit-tested and wired, but cannot be driven headless.
- Customer-name lookup and open-account payment were exercised up to the server call. The server rejected them because of the price finding above, so no open account was recorded end-to-end.
- Planned actions in the table above are not implemented.

---

## v3 (2026-10-16): panel price fix, repair command, utterance logs, audio samples, recognizer tuning, voice-mode UI

### Edit-order price bug (fixed)
`PostController@updateOrder` worked out the new total but only saved it on the online-payment path. For pay-at-counter orders the stored `orders.price` stayed at the old value, so the payment modal and the voice assistant validated against a stale amount.
- Both paths now call `$order->save()`. The online path saves only after the refund/charge succeeds.
- For counter orders the pending `transaction_method='order'` row is re-synced through `OrderCounterPaymentService::syncPendingTransactionAmount()`. The delta is applied per order, so discounts on multi-order transactions are kept.
- `App\Services\OrderTotalService::itemsTotal()` is now the single item-total calculator (variants, extras, delivery). `calculateOrderPrice()` delegates to it. Discounts stay in `discount_amount`; no tax exists in this codebase.

### Repair stale prices
```
php artisan orders:repair-stale-prices            # dry run: report of every mismatch
php artisan orders:repair-stale-prices --apply    # fix UNPAID active orders only
  [--restaurant=ID] [--all]
```
- Never touches orders that are paid, completed, cancelled or closed, that have a successful transaction, or that are Zarinpal orders.
- Skips orders without an item snapshot whose stored price is higher than the computed total.
- Idempotent: a second run reports 0 repairable.
- Paid/closed mismatches are listed for manual review only.

### Utterance logs
- Every recognised utterance is posted as `outcome: heard`, before any action, and every executed/cancelled/failed outcome follows. Fields: `utterance_id`, `transcript`, all hypotheses (`alternatives[{text, source: grammar|free|webspeech, confidence, chosen}]`), `stt_confidence`, per-word `words[{w,c}]`, final `intent` + `slots`, `issues`, and `audio{noise_floor, mic_profile, rate, heard_speech}`.
- Format: JSON lines in `storage/logs/voice-YYYY-MM-DD.log`. Stored on the server only.
- Summary: `php artisan voice:log-report [--days=7] [--limit=25]`.
- Vosk in the browser has no n-best list, so the alternatives are the grammar pass plus the open-vocabulary pass.

### Audio samples (opt-in, default off)
- Toggle in «+» → «ذخیره نمونه صدای هر دستور…». Each utterance is uploaded as a 16 kHz mono WAV to `POST garcon/{restaurant}/voice/sample` (route `garcon.voice.sample`, ≤4 MB, RIFF/WAVE checked).
- Stored in `storage/app/voice-samples/YYYY-MM-DD/<utterance_id>.wav` with a `.json` sidecar. The `sample` field in the log line links them, so recordings can be replayed against new models or grammars.

### Recognizer changes (stt.js)
- Mic profiles (`settings.micProfile`):
  - `auto`: echo cancellation on, noise suppression off (it smears Persian consonants), AGC on.
  - `clean`: everything on (noisy café).
  - `raw`: everything off.
- Capture is resampled to 16 kHz with a stateful windowed-sinc low-pass. The old path fed 44.1/48 kHz audio and let Kaldi downsample.
- Adaptive VAD:
  - learns the room level in the first 200 ms using the minimum, so UI blips are ignored;
  - the speech threshold tracks the noise floor, which does not drift up while you speak;
  - needs 3 loud frames;
  - ends 700 ms after Kaldi closes a phrase instead of waiting the full silence timeout.
- The free pass reports its confidence. Grammar vs free selection still goes through `nlu.chooseHypothesis` (grammar prior 1.0, free 0.85).
- Tested with synthetic signals (vitest). **Not yet tuned on a real microphone**; use the logs and samples above.

### Real-microphone evaluation (no API, no automatic audio collection)

Synthetic fixtures and TTS recordings do not show how a real phone microphone, restaurant noise, or a particular headset performs. Before changing recognition defaults, compare actual, consented utterances:

1. Prepare short, representative commands with a known reference transcript. Avoid customer names, phone numbers, payment details, or other personal information.
2. On the same device and microphone, test Vosk and Shenava separately in quiet and realistic background noise. Test `clean` and `auto` microphone profiles as separate runs; use a held push-to-talk recording when checking whether the automatic silence detector cuts off a phrase.
3. For each attempt, record the reference and the **transcript shown by the assistant**, plus engine, device class, environment, mic profile, whether the phrase was cut off, whether the parsed command slots were correct, and observed recognition latency. Mark command correctness against the actual table/item/quantity, not just whether the transcript looks similar.
4. Save a JSON array or JSONL file outside the public web root and run `npm run voice:evaluate -- path\to\runs.json`. The report groups by engine, device, environment, and mic profile and prints CER, WER, exact transcript rate, labeled command accuracy, labeled truncation rate, and p50/p90 latency. It does not print transcripts or retain input rows.
5. Compare only conditions with representative samples. Keep each utterance's manual reference consistent across engine/configuration runs; do not change production defaults based on a tiny or mismatched sample.

Each evaluation row uses `reference_text`, `transcript`, and `engine` (required), with optional `device`, `environment`, `mic_profile`, `truncated`, `command_correct`, and numeric `latency_ms`. An empty `transcript` is valid and scores as a missed utterance. For example:

```json
[
  {
    "reference_text": "میز چهار دو تا لاته",
    "transcript": "میز چهار دو تا لاته",
    "engine": "vosk",
    "device": "android",
    "environment": "quiet",
    "mic_profile": "clean",
    "truncated": false,
    "command_correct": true,
    "latency_ms": 850
  }
]
```

The evaluator normalizes Persian spelling forms and digits before scoring. Unlabeled metrics are reported as `null`, not treated as successful. Run the same prompted utterances in every engine/configuration; the scorer deliberately groups conditions separately rather than claiming one setting is better from unpaired tests.

- Do not upload recordings unless the speaker has explicitly opted in. The existing audio-capture switch is off by default; uploaded examples are stored on the Garcon server and may contain sensitive speech.
- Keep evaluation files access-controlled and remove recordings after the test if they are no longer needed. Prefer reference/transcript metadata without raw audio whenever practical.
- No threshold or default is changed automatically by this report. A human should review high-CER/WER, truncation, and command errors before tuning VAD or denoising.

### UI (voice mode)
- Minimal full-screen layout, pure dark `#050506` or light `#fefefe`, following the panel theme.
- Single orb in the Garcon brand palette (#e32652 / #e83d64 / #ef5a7c, violet accent, warm #fa7f28) with drifting white clouds:
  - size and halo follow mic level (`--gva-level`);
  - states: idle (breathing), listening (fast clouds), thinking (spin + hue), speaking (pulse), muted (grey), error (shake).
- Bubbles and cards sit above the orb; the orb shrinks when there is a conversation.
- Slim bottom bar: «+» (examples + settings sheet), text input, mic mute (blocks auto-listening), close.
- «تموم شد» button while listening ends the utterance immediately.
- Short WebAudio blips, played after the mic opens or closes. Respects reduced motion.

## Round 9 (2026-10-16): ambiguity, customer, hands-free confirm, noise, sessions

- **Family / generic names never auto-pick.** If the heard words match several items comparably (e.g. «کروسان» → 5 croissants, «شکلاتی», «چیزکیک»), the dialog asks «کدوم کروسان؟» with a chip per match. You can answer by voice with a distinguishing word («شکلاتی»), an ordinal («اولی»، «دومی»), or a position number. The card shows «کروسان؟ (۵ گزینه)» until you answer (`nlu.familyOf`, `nlu.answerItem`, `dialog` slot `item`).
- Tuned from the real log `storage/logs/voice-2026-10-16.log`:
  - «میزه کرد/چار/توی» are read as table 4/4/2;
  - «قهوه/نوشیدنی/دسر/کیک» before a real item name are ignored («قهوه اسپرسو»);
  - «بی برو/بیرون بر» means takeaway and is never treated as an item.
- **Customer (loyalty club).** New orders encourage a mobile number so the customer can be found/added to the loyalty club; the name is optional. Eligible orders earn points when the club is enabled. This is optional: staff can skip it, and the order can proceed without customer details. The setting is «برای سفارش جدید اسم/شماره مشتری را بپرس».
  - You can skip by voice: «نه / بیخیال / رد کن / ولش / هیچی».
  - After the order is created, `POST garcon/{restaurant}/voice/customer` (`attachCustomer`) finds or quick-creates the club member by phone through `CustomerService::upsertFromOrder` and sets `orders.customer_id`. It never stores the «بدون اطلاعات مشتری» placeholder as a club name.
- **Hands-free confirm.** When the card appears, the assistant listens straight away with a tiny grammar (`CONFIRM_WORDS`, about 24 words) and uses a short endpoint: 800 ms of silence, or 300 ms after Kaldi closes the phrase.
  - «آره/بله/تایید/بفرست/ثبت کن» executes.
  - «لغو/کنسل» cancels.
  - «نه/اشتباه/عوض» asks «چی رو عوض کنم؟» and treats the next utterance as a correction.
  - Silence or low confidence retries once, then falls back to the buttons. The «تموم شد» button stays optional.
- **Noise.**
  - The default mic profile is now `clean`: browser echoCancellation + noiseSuppression + autoGainControl, followed by `denoise.js`, a pure-JS streaming Wiener filter (512-pt STFT, minimum-statistics noise tracking, floor gain). It runs on the device and costs nothing.
  - `createSpectralVad` replaces the energy VAD. It combines energy and spectral cues (band SNR, flatness) with an adaptive floor, plus a near-field gate (setting «حساسیت به صدای دور»: strict / normal / far). Distant or quiet speech counts only as `farFrames`.
  - Confidence gate: below 0.55, or a single word below 0.7, the assistant asks «مطمئن نشدم چی گفتید؛ دوباره بگویید» instead of acting on the result.
  - `stt.recognizeBuffer()` runs the same pipeline offline, for evaluation.
- **Sessions.** `SESSION_LIFETIME=10080` (7 days, sliding) and `SESSION_PATH=/garcon` locally. The CSRF refresh endpoint no longer rotates the token. A 419 now refreshes the token and retries silently for both axios and Inertia, with a keep-alive every 10 minutes. A stale form token while logged in now redirects back to the form instead of to the login page.

---

## Round 16 (2026-10-17): conversation focus, recoverable fragments, repeat-aware flow

Tuned from the real log `storage/logs/voice-2026-10-16.log` (230 utterances). The three biggest real-world failure patterns were: `no_target` on 74 utterances («یه‌دونه رگولار» with no table → an extra question), dead «متوجه نشدم» on table-only/fragment utterances («میزه کرد», «سفارش میز دو», «مرحله», «تایید»), and repeat loops («پرداخت» ×6; «یه کروسان بیرون بر» executed 4× in 33 s).

### Conversation focus (smart target)
- `dialog.js` remembers the table/order the waiter is working on (`focus`, TTL 20 min). A new command that names no table/order inherits it silently; the card still shows the table for confirmation. After «وضعیت میز چهار», «یه‌دونه رگولار» goes straight to table 4.
- Focus never overrides an explicit table, order id, or «بیرون‌بر / ارسالی». It is dropped for `resolve_call` and unknown intents. `cmd.focusApplied` marks the fill for the audit log.
- A status request can name an order directly («وضعیت سفارش شماره ۵۰۶»). When the dialog asks which order, a spoken order ID or an order chip resolves the order before a number can be interpreted as a table. To move it, say «سفارش شماره ۵۰۶ رو ببر میز چهار»; a lone destination table with the current order in focus also uses that order.
- «وضعیت میزها» lists open table orders; singular «وضعیت میز» remains scoped to the explicitly named or focused table/order.
- On mobile browsers the default mic profile is `auto` (browser noise suppression off, local denoising retained) and the second, unrestricted Vosk recognizer is disabled to reduce over-filtering and CPU/memory pressure. Empty transcripts distinguish «no speech detected» from «audio received, no text decoded» and keep retry available.
- When asking «کدوم کروسان؟», a candidate already ordered at the focused table moves to the front of the chips and the prompt names it («شاید …؟») — still asked, never guessed.

### Recoverable fragments (nlu.js `intentRecovered`)
- A table or order id with no verb («میز چهار», «میزه کرد», «سفارش میز دو») → `status`: safe, non-mutating, and it sets the focus.
- Bare «مرحله» → `next_step` (on an unpaid order it still becomes the payment step, as before).
- `intentRecovered` tells the dialog that «میز پنج» in the middle of a question is an ANSWER, not a new command.
- «یه‌دونه / دو تا» with focus and no item name → the new `items_needed` slot asks «کدوم آیتم؟» with chips from the open orders (first) and the menu, instead of a red `no_items` failure. Chip taps and voice answers both fill it.
- A stray «تایید / آره» with nothing pending is answered in words (soft reply), not `unknown/failed`.
- A different complete command in the middle of a question now restarts the dialog even without items («میز پنج پرداخت شد» while a table question is open), except in slots that own the floor (table / customer / method / …).

### Repeat-aware flow
- **«مثل قبل»**: the payment-method question accepts «همون / مثل قبل» and reuses the method of the last single-method payment this session; the last-used chip goes first, labelled «(همون قبلی)». Nothing executes without the card + confirm.
- **Duplicate guard** (`VoiceAssistant.confirm`): the same command within 4 s is still swallowed; the same command again within 30 s needs a second explicit press («به تازگی همین سفارش ثبت شد…»), and auto-confirm cannot fire it. Undo clears the guard so a re-add is one press.

### Tests
`tests/js/voice/round16.test.js` (11 tests): focus carry-over, pay-after-status asks the method (not the table), takeaway is never focus-filled, «میز چهار»/«سفارش میز چهار» → status, «یه‌دونه» items ask with/without focus, stray «تایید», «مرحله» → payment step, «میز چهار» stays an answer to a table question, «مثل قبل» + chip order, family ranking from the focused order. Full suite: 249/249 green.

---

## Round 17 (2026-10-17): Shenava (شنوا) engine — on-device Persian ONNX ASR

The tuning logs show the real accuracy ceiling is the small Vosk (Kaldi) model: out-of-lexicon words are forced onto their nearest sound-alikes. Round 17 adds a second engine, **Shenava Koochik v1.0** (Reza2kn/PersianML, Apache-2.0, FastConformer CTC, 114M params, published WER 7.5% on its golden set vs ~30%+ for vosk-small-fa). It runs fully on-device through `onnxruntime-web` (WebGPU first, WASM fallback) — audio still never leaves the browser.

### What was added
- `assets/voice/shenava/`
  - `koochik-ctc.vmodel` — the published ONNX FP16 embedded graph (219 MB, `.vmodel` extension per the anti-IDM convention; sha256 verified against `export_manifest.json`).
  - `preprocessor.json`, `mel_filters_slaney_80x257.json`, `tokens.json`, `export_manifest.json` — the model's own sidecars (the mel matrix and feature contract are theirs; small deviations materially change transcripts).
  - `ort-wasm-simd-threaded.wasm` / `.jsep.wasm` **and their `.mjs` glue modules** — ONNX Runtime Web runtime files (copied from `node_modules/onnxruntime-web/dist/`), self-hosted so everything stays offline. **Copying only the `.wasm` files is not enough:** the WebGPU (jsep) backend dynamically imports `ort-wasm-simd-threaded.jsep.mjs` from `wasmPaths`; without it the first attempt fails and poisons ORT's shared module so the WASM fallback dies with «previous call to 'initWasm()' failed» — the misleading error Round 17 shipped with on the first field test.
- `resources/js/voice/stt-shenava.js` — the engine: preemphasis 0.97 → STFT 512/400 Hann(periodic=false)/160 with center reflect-pad → |·|² → published slaney mel 80 → ln(x+5.96e-8) → 2005-frame window → fp16 tensor → CTC greedy decode (blank 1024, «▁»→space). Reuses stt.js's mic capture/VAD and denoise.js unchanged, so `micProfile`, `nearField`, push-to-talk and the sample recorder behave identically. One fixed-window inference runs when the utterance ends (the graph is not streaming).
- Backend: `services.voice_assistant.shenava_url` (`SHENAVA_MODEL_URL`) and `shenava_version`, exposed as `speech.shenava_url` in the voice context.
- UI: settings → «موتور تشخیص صدا»: خودکار (default) / شنوا / vosk. «خودکار» prefers Shenava and falls back to vosk (with a chat notice) when the model cannot load. If WebGPU creates the session but rejects the fp16 graph at run time, the engine rebuilds a WASM session once and remembers it. A WASM-only device gets a one-time speed notice. The variant follow-up («کدوم سایز؟») uses the same engine selection.
- Logging: unchanged — `engine: 'shenava'` appears in the `voice-*.log` lines, so real-world A/B against vosk comes from the same log.

### Verified
- `tests/js/voice/shenava.test.js` (10 tests): f16 codec, CTC greedy decode (blank/repeat collapse, «▁»→space, specials skipped, confidence), log-mel frame contract against the REAL published filter matrix (1 kHz tone peaks in the right mel band, silence logs to the zero guard, 25 s cropped to the 2005-frame window). Full suite 259/259; vite build green (`ort.min` is a lazy chunk).
- Served from the live XAMPP: model 206, sidecars 200, wasm 200; the PHP context change is syntax-checked.
- Browser smoke test on the real panel machine (Chrome/Windows, `navigator.gpu` available): WebGPU session created in 1.7 s, one real fp16 fixed-window inference in **419 ms**, mel→logits→CTC path verified with the app's own `createMelExtractor`/`ctcDecode`; the WASM backend also creates successfully. Both `.wasm` and `.mjs` runtime files must stay next to the model — `wasmPaths` points there.
- **Not yet verified:** end-to-end transcription from a real microphone. First run at `localhost/garcon/garcon/4`: refresh the page (a failed attempt leaves ORT's module poisoned until reload), tap the orb, let the download finish once, then compare «شنوا» vs «vosk» in settings on the same phrases.

### nginx (add next to the vosk block)
```nginx
location ^~ /assets/voice/shenava/ {
    types { application/octet-stream vmodel; }
    add_header Cache-Control "public, max-age=31536000, immutable";
    gzip off;
    access_log off;
    try_files $uri =404;
}
```
