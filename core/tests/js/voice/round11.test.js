import { describe, it, expect } from 'vitest';
import fs from 'fs';
import { isManualAsk } from '../../../resources/js/voice/choices.js';

describe('round 11', () => {
  it('customer name/phone steps are manual-only', () => {
    expect(isManualAsk('customer')).toBe(true);
    expect(isManualAsk('open_account')).toBe(true);
    expect(isManualAsk('choice')).toBe(false);
    expect(isManualAsk('item')).toBe(false);
  });
  const vue = fs.readFileSync('resources/js/components/voice/VoiceAssistant.vue', 'utf8');
  const field = fs.readFileSync('resources/js/components/voice/VoiceCustomerField.vue', 'utf8');
  const stt = fs.readFileSync('resources/js/voice/stt.js', 'utf8');
  it('mic is guarded and stopped for manual steps', () => {
    expect(vue).toMatch(/if \(state\.value === 'ask' && isManualAsk\(dialogAsk\.value\?\.kind\)\) return;/);
    expect(vue).toMatch(/isManualAsk\(a\.kind\) && \(state\.value === 'listening' \|\| session\)\) \{ abortSession\(\)/);
    expect(field).not.toMatch(/با صدا بگویید/);
  });
  it('options / add-ons are always open (no toggle)', () => {
    expect(vue).not.toMatch(/تغییر گزینه‌ها \/ افزودنی/);
    expect(vue).toMatch(/return it\.groups \|\| \[\];/);
  });
  it('voice selection is available for defaulted options and the confirmation listener accepts safe corrections', () => {
    expect(vue).toMatch(/v-if="canFollowUp" type="button" class="gva-chip gva-chip--mic"/);
    expect(vue).not.toMatch(/v-if="g\.missing && canFollowUp"/);
    expect(vue).toMatch(/mode: cmd\.value\?\.intent === 'add_items' \? 'command'/);
    expect(vue).toMatch(/applyActiveDraftCorrection\(cmd\.value, text, n, c\)/);
    expect(vue).toMatch(/\['confirm', 'processing'\]\.includes\(state\.value\).*cmd\.value\?\.intent === 'add_items'/);
    expect(vue).toMatch(/lastInputVoice && !muted\.value && !document\.hidden\) startListening\(\{ keepCard: true, mode: 'command' \}\)/);
  });
  it('keeps order items and all variant controls visible while the assistant asks or listens', () => {
    expect(vue).toMatch(/<ul v-if="editableItems\.length" class="gva-lines">/);
    expect(vue).not.toMatch(/<ul v-if="state === 'confirm' && editableItems\.length"/);
  });
  it('does not treat normal mic shutdown or a temporary context refresh failure as a lost connection', () => {
    expect(stt).toMatch(/t\.onended = null; t\.stop\(\)/);
    expect(vue).toMatch(/token === runToken && state\.value === 'listening'.*MIC_ERRORS\.mic_lost/);
    expect(vue).toMatch(/async function ensureContext\(force = false, allowStale = false\)/);
    expect(vue).toMatch(/if \(allowStale && ctx\) return ctx/);
    expect(vue).toMatch(/if \(state\.value === 'processing' && cmd\.value\?\.intent === 'add_items'\) return 'در حال بررسی گزینه‌ها…'/);
  });
});