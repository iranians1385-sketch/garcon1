import { describe, expect, it } from 'vitest';
import { evaluateVoiceRuns } from '../../../resources/js/voice/evaluation.js';

const base = {
  engine: 'vosk',
  device: 'android-test',
  environment: 'quiet',
  mic_profile: 'clean',
  reference_text: 'میز ۴ دو تا لاته',
};

describe('voice evaluation metrics', () => {
  it('normalizes Persian digits and groups the same engine/device conditions', () => {
    const [group] = evaluateVoiceRuns([
      { ...base, transcript: 'میز 4 دو تا لاته', latency_ms: 500, command_correct: true, truncated: false },
      { ...base, transcript: 'میز ۴ دو تا لاته', latency_ms: 900, command_correct: false, truncated: true },
    ]);
    expect(group).toMatchObject({
      utterances: 2,
      cer: 0,
      wer: 0,
      exact_transcript_rate: 1,
      command_accuracy: 0.5,
      command_labeled: 2,
      truncation_rate: 0.5,
      truncation_labeled: 2,
      latency_ms_p50: 500,
      latency_ms_p90: 900,
      latency_labeled: 2,
    });
    expect(group).not.toHaveProperty('transcript');
    expect(group).not.toHaveProperty('reference_text');
  });

  it('reports character and word errors without inventing unlabeled metrics', () => {
    const [group] = evaluateVoiceRuns([
      { ...base, transcript: 'میز ۴ دو تا لته' },
    ]);
    expect(group.cer).toBeGreaterThan(0);
    expect(group.wer).toBeGreaterThan(0);
    expect(group.command_accuracy).toBeNull();
    expect(group.truncation_rate).toBeNull();
    expect(group.latency_ms_p50).toBeNull();
  });

  it('scores an empty recognition as a full miss', () => {
    const [group] = evaluateVoiceRuns([{ ...base, transcript: '' }]);
    expect(group.cer).toBe(1);
    expect(group.wer).toBe(1);
    expect(group.exact_transcript_rate).toBe(0);
  });

  it('keeps different engines, devices, environments, and mic profiles separate', () => {
    const rows = evaluateVoiceRuns([
      { ...base, transcript: base.reference_text },
      { ...base, engine: 'shenava', transcript: base.reference_text },
      { ...base, device: 'windows-test', transcript: base.reference_text },
      { ...base, environment: 'noisy', transcript: base.reference_text },
      { ...base, mic_profile: 'auto', transcript: base.reference_text },
    ]);
    expect(rows).toHaveLength(5);
  });

  it('rejects missing labels, invalid latency, and malformed row fields', () => {
    expect(() => evaluateVoiceRuns([])).toThrow(/non-empty/);
    expect(() => evaluateVoiceRuns([{ ...base, transcript: null }])).toThrow(/transcript string/);
    expect(() => evaluateVoiceRuns([{ ...base, reference_text: '؟', transcript: 'متن' }])).toThrow(/recognizable text/);
    expect(() => evaluateVoiceRuns([{ ...base, transcript: base.reference_text, truncated: 'no' }])).toThrow(/truncated/);
    expect(() => evaluateVoiceRuns([{ ...base, transcript: base.reference_text, latency_ms: -1 }])).toThrow(/latency_ms/);
    expect(() => evaluateVoiceRuns([null])).toThrow(/object/);
  });
});
