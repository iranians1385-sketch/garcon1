import { readFileSync } from 'node:fs';
import { evaluateVoiceRuns } from '../resources/js/voice/evaluation.js';

function readInput(path) {
  const source = path === '-' ? readFileSync(0, 'utf8') : readFileSync(path, 'utf8');
  try {
    const json = JSON.parse(source);
    if (Array.isArray(json)) return json;
    if (Array.isArray(json.runs)) return json.runs;
    if (json && typeof json === 'object') return [json];
  } catch {
    const rows = source.split(/\r?\n/).filter((line) => line.trim()).map((line, index) => {
      try { return JSON.parse(line); }
      catch { throw new Error(`Invalid JSON on input line ${index + 1}.`); }
    });
    return rows;
  }
  throw new Error('Input must be a JSON array, an object with a runs array, or JSONL.');
}

const path = process.argv[2];
if (!path) {
  console.error('Usage: npm run voice:evaluate -- <runs.json|runs.jsonl|->');
  process.exitCode = 2;
} else {
  try {
    const report = evaluateVoiceRuns(readInput(path));
    process.stdout.write(`${JSON.stringify({ groups: report }, null, 2)}\n`);
  } catch (error) {
    console.error(`Voice evaluation failed: ${error.message}`);
    process.exitCode = 1;
  }
}
