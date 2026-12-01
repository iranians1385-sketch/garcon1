<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Summarise the local voice-assistant logs (storage/logs/voice-*.log) for tuning. Read-only. */
class VoiceLogReport extends Command
{
    protected $signature = 'voice:log-report {--days=7 : How many recent daily files} {--limit=25 : Rows in the problem list}';

    protected $description = 'Summarise voice assistant attempts: intents, outcomes, confidence, misunderstood utterances';

    public function handle(): int
    {
        $files = glob(storage_path('logs/voice-*.log')) ?: [];
        rsort($files);
        $files = array_slice($files, 0, (int) $this->option('days'));
        if (!$files) {
            $this->info('No voice logs yet.');
            return self::SUCCESS;
        }

        $byOutcome = []; $byIntent = []; $conf = []; $startup = []; $problems = []; $heard = 0;
        foreach ($files as $file) {
            foreach (new \SplFileObject($file) as $line) {
                $row = json_decode((string) $line, true);
                if (!$row) {
                    continue;
                }
                $outcome = $row['outcome'] ?? '?';
                $byOutcome[$outcome] = ($byOutcome[$outcome] ?? 0) + 1;
                if ($outcome === 'heard') {
                    $heard++;
                    $byIntent[$row['intent'] ?? 'unknown'] = ($byIntent[$row['intent'] ?? 'unknown'] ?? 0) + 1;
                    if (isset($row['stt_confidence'])) {
                        $conf[] = (float) $row['stt_confidence'];
                    }
                    if (isset($row['startup_ms'])) {
                        $startup[] = (int) $row['startup_ms'];
                    }
                    if (($row['intent'] ?? 'unknown') === 'unknown' || (float) ($row['stt_confidence'] ?? 1) < 0.7 || !empty($row['issues'])) {
                        $alts = array_map(fn ($a) => is_array($a) ? ($a['text'] ?? '') : (string) $a, $row['alternatives'] ?? []);
                        $problems[] = [substr($row['at'] ?? '', 0, 19), $row['intent'] ?? '', number_format((float) ($row['stt_confidence'] ?? 0), 2),
                            mb_substr($row['transcript'] ?? '', 0, 60), mb_substr(implode(' / ', array_slice($alts, 1)), 0, 60), implode(',', $row['issues'] ?? []), $row['sample'] ?? ''];
                    }
                }
                if (in_array($outcome, ['cancelled', 'failed'], true) && !empty($row['corrections'])) {
                    foreach ($row['corrections'] as $c) {
                        $problems[] = [substr($row['at'] ?? '', 0, 19), 'correction', '', mb_substr($c['from'] ?? '', 0, 60), mb_substr($c['to'] ?? '', 0, 60), $c['how'] ?? '', ''];
                    }
                }
            }
        }

        $this->line('Files: ' . implode(', ', array_map('basename', $files)));
        $this->line('Utterances heard: ' . $heard . ($conf ? sprintf('  · mean recogniser confidence %.2f', array_sum($conf) / count($conf)) : ''));
        if ($startup) {
            sort($startup);
            $last = count($startup) - 1;
            $this->line(sprintf('Tap-to-listening startup: p50 %d ms, p90 %d ms (n=%d)',
                $startup[(int) floor($last * 0.5)], $startup[(int) floor($last * 0.9)], count($startup)));
        }
        $this->table(['outcome', 'count'], collect($byOutcome)->map(fn ($v, $k) => [$k, $v])->values()->all());
        arsort($byIntent);
        $this->table(['intent', 'count'], collect($byIntent)->map(fn ($v, $k) => [$k, $v])->values()->all());
        if ($problems) {
            $this->line('Low-confidence / not understood / corrected (newest last):');
            $this->table(['at', 'intent', 'conf', 'heard', 'alternatives', 'issues', 'audio'], array_slice($problems, -(int) $this->option('limit')));
        }

        return self::SUCCESS;
    }
}
