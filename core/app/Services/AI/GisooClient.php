<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GisooClient
{
    protected string $baseUrl;
    protected ?string $apiKey;
    protected string $model;
    protected int $timeout;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, ?string $model = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? config('services.gisoo.base_url', 'https://gisoo.pro/api'), '/');
        $this->apiKey = $apiKey ?? config('services.gisoo.api_key');
        $this->model = $model ?? config('services.gisoo.model', 'DeepSeek-V4.1-Flash');
        $this->timeout = (int) config('services.gisoo.timeout', 20);
    }

    public function analyzeTranscript(string $transcript, array $context = []): array
    {
        if (empty($this->apiKey) || !config('services.gisoo.enabled', false)) {
            throw new RuntimeException('Gisoo AI is not configured.');
        }

        $payload = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => "You help a Persian-speaking restaurant waiter clarify commands. Return strict JSON only with keys: {\"is_command\": boolean, \"intent\": string|null, \"confidence\": number, \"normalized_command\": string|null, \"clarify\": string|null, \"summary\": string}. Supported local actions are add_items, remove_items, send_prep, mark_ready, complete, next_step, status, pay, set_customer, note, move_table, resolve_call. Never execute actions, invent missing details, or guess a menu item, table, quantity, payment, or customer. If speech is casual or not asking for a supported action, set is_command=false and normalized_command=null. If it is a command but a required detail is missing or ambiguous, set is_command=true, normalized_command=null, and ask one short, specific question in Persian in clarify. Use the conversation history to interpret answers. Once enough details are explicit, set clarify=null and return a concise normalized_command in natural Persian that preserves only the waiter’s explicit intent and details and can be understood by a deterministic local command parser. Do not turn an answer into a different action. Keep confidence between 0 and 1.",
                ],
                [
                    'role' => 'user',
                    'content' => json_encode([
                        'transcript' => $transcript,
                        'context' => $context,
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ],
            'temperature' => 0.2,
            'max_tokens' => 220,
        ];

        $response = null;
        foreach ($this->endpointCandidates() as $endpoint) {
            $response = Http::withOptions([
                'verify' => config('services.gisoo.ca_bundle') ?: true,
            ])->withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post($endpoint, $payload);

            if ($response->successful() || !in_array($response->status(), [404, 405], true)) {
                break;
            }
        }

        if (!$response || !$response->successful()) {
            Log::warning('Gisoo AI request failed', [
                'status' => $response?->status(),
            ]);
            throw new RuntimeException(__('اعتبارسنجی هوشمند در دسترس نیست. لطفاً دوباره تلاش کنید.'));
        }

        $data = $response->json();
        $content = data_get($data, 'choices.0.message.content')
            ?? data_get($data, 'output.0.content.0.text')
            ?? data_get($data, 'content.0.text')
            ?? '';

        if (!is_string($content) || trim($content) === '') {
            throw new RuntimeException(__('AI validation returned no result.'));
        }

        $json = json_decode(trim($content), true);
        if (!is_array($json)) {
            preg_match('/\{.*\}/s', $content, $matches);
            $json = $matches ? json_decode($matches[0], true) : null;
        }

        if (!is_array($json) || !is_bool($json['is_command'] ?? null)) {
            throw new RuntimeException(__('پاسخ اعتبارسنجی هوشمند معتبر نبود.'));
        }

        return [
            'is_command' => $json['is_command'],
            'intent' => is_string($json['intent'] ?? null) ? $json['intent'] : null,
            'confidence' => is_numeric($json['confidence'] ?? null) ? max(0, min(1, (float) $json['confidence'])) : 0.0,
            'summary' => is_string($json['summary'] ?? null) ? mb_substr($json['summary'], 0, 240) : '',
            'clarify' => is_string($json['clarify'] ?? null) ? mb_substr($json['clarify'], 0, 160) : null,
            'normalized_command' => is_string($json['normalized_command'] ?? null) ? mb_substr($json['normalized_command'], 0, 300) : null,
        ];
    }

    protected function endpointCandidates(): array
    {
        $base = $this->baseUrl;
        $root = preg_replace('#/api(?:/v1)?$#', '', $base);
        $candidates = str_ends_with($base, '/v1')
            ? [$base . '/chat/completions', $root . '/api/v1/chat/completions', $root . '/v1/chat/completions']
            : [$base . '/v1/chat/completions', $base . '/chat/completions', $root . '/api/v1/chat/completions', $root . '/v1/chat/completions'];

        return array_values(array_unique($candidates));
    }
}
