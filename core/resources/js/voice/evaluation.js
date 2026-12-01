import { normalizeFa } from './text.js';

const textDistance = (left, right) => {
  const a = Array.from(left);
  const b = Array.from(right);
  let previous = Array.from({ length: b.length + 1 }, (_, i) => i);
  let current = new Array(b.length + 1);
  for (let i = 1; i <= a.length; i++) {
    current[0] = i;
    for (let j = 1; j <= b.length; j++) {
      current[j] = Math.min(
        previous[j] + 1,
        current[j - 1] + 1,
        previous[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1),
      );
    }
    [previous, current] = [current, previous];
  }
  return previous[b.length];
};

const percentile = (values, p) => {
  if (!values.length) return null;
  const sorted = [...values].sort((a, b) => a - b);
  return sorted[Math.ceil(p * sorted.length) - 1];
};

const rate = (numerator, denominator) => denominator ? Number((numerator / denominator).toFixed(4)) : null;

function parseRun(run, index) {
  if (!run || typeof run !== 'object' || Array.isArray(run)) throw new TypeError(`Run ${index + 1} must be an object.`);
  for (const field of ['reference_text', 'engine']) {
    if (typeof run[field] !== 'string' || !run[field].trim()) throw new TypeError(`Run ${index + 1} needs a non-empty ${field}.`);
  }
  if (typeof run.transcript !== 'string') throw new TypeError(`Run ${index + 1} needs a transcript string (use an empty string when nothing was recognized).`);
  for (const field of ['truncated', 'command_correct']) {
    if (run[field] != null && typeof run[field] !== 'boolean') throw new TypeError(`Run ${index + 1} field ${field} must be boolean.`);
  }
  if (run.latency_ms != null && (!Number.isFinite(run.latency_ms) || run.latency_ms < 0)) {
    throw new TypeError(`Run ${index + 1} latency_ms must be a non-negative number.`);
  }
  const reference = normalizeFa(run.reference_text);
  const transcript = normalizeFa(run.transcript);
  if (!reference) throw new TypeError(`Run ${index + 1} reference_text must contain recognizable text.`);
  const referenceWords = reference ? reference.split(' ') : [];
  const transcriptWords = transcript ? transcript.split(' ') : [];
  return {
    engine: run.engine.trim(),
    device: typeof run.device === 'string' && run.device.trim() ? run.device.trim() : 'unspecified',
    environment: typeof run.environment === 'string' && run.environment.trim() ? run.environment.trim() : 'unspecified',
    micProfile: typeof run.mic_profile === 'string' && run.mic_profile.trim() ? run.mic_profile.trim() : 'unspecified',
    characterErrors: textDistance(reference, transcript),
    referenceCharacters: Array.from(reference).length,
    wordErrors: textDistance(referenceWords, transcriptWords),
    referenceWords: referenceWords.length,
    exact: reference === transcript,
    truncated: run.truncated,
    commandCorrect: run.command_correct,
    latency: run.latency_ms,
  };
}

/**
 * Summarize manually labeled speech-recognition runs without returning transcripts.
 * Each row represents one utterance processed by one engine/configuration.
 */
export function evaluateVoiceRuns(runs) {
  if (!Array.isArray(runs) || runs.length === 0) throw new TypeError('Provide a non-empty array of evaluation runs.');
  const groups = new Map();
  runs.map(parseRun).forEach((run) => {
    const key = JSON.stringify([run.engine, run.device, run.environment, run.micProfile]);
    if (!groups.has(key)) groups.set(key, []);
    groups.get(key).push(run);
  });
  return [...groups.values()].map((group) => {
    const first = group[0];
    const commandRuns = group.filter((run) => run.commandCorrect != null);
    const truncationRuns = group.filter((run) => run.truncated != null);
    const latencies = group.map((run) => run.latency).filter((value) => value != null);
    const charErrors = group.reduce((sum, run) => sum + run.characterErrors, 0);
    const wordErrors = group.reduce((sum, run) => sum + run.wordErrors, 0);
    const refChars = group.reduce((sum, run) => sum + run.referenceCharacters, 0);
    const refWords = group.reduce((sum, run) => sum + run.referenceWords, 0);
    return {
      engine: first.engine,
      device: first.device,
      environment: first.environment,
      mic_profile: first.micProfile,
      utterances: group.length,
      cer: rate(charErrors, refChars),
      wer: rate(wordErrors, refWords),
      exact_transcript_rate: rate(group.filter((run) => run.exact).length, group.length),
      command_accuracy: rate(commandRuns.filter((run) => run.commandCorrect).length, commandRuns.length),
      command_labeled: commandRuns.length,
      truncation_rate: rate(truncationRuns.filter((run) => run.truncated).length, truncationRuns.length),
      truncation_labeled: truncationRuns.length,
      latency_ms_p50: percentile(latencies, 0.5),
      latency_ms_p90: percentile(latencies, 0.9),
      latency_labeled: latencies.length,
    };
  }).sort((a, b) => a.engine.localeCompare(b.engine) || a.device.localeCompare(b.device) || a.environment.localeCompare(b.environment) || a.mic_profile.localeCompare(b.mic_profile));
}
