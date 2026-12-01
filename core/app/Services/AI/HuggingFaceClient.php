<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HuggingFaceClient
{
    protected string $endpoint;

    protected ?string $apiToken;

    protected array $defaultParameters;

    public function __construct(?string $apiToken = null, ?string $model = null)
    {
        $model = $model ?? config('services.huggingface.model', 'mistralai/Mistral-7B-Instruct-v0.2');

        $configuredEndpoint = config('services.huggingface.endpoint');
        $this->endpoint = $configuredEndpoint
            ? rtrim($configuredEndpoint, '/')
            : 'https://api-inference.huggingface.co/models/' . $model;

        $this->apiToken = $apiToken ?? config('services.huggingface.api_token');

        $this->defaultParameters = [
            'max_new_tokens' => (int) config('services.huggingface.max_new_tokens', 512),
            'temperature' => (float) config('services.huggingface.temperature', 0.4),
            'top_p' => (float) config('services.huggingface.top_p', 0.9),
            'repetition_penalty' => (float) config('services.huggingface.repetition_penalty', 1.05),
        ];
    }

    /**
     * Generate text from Hugging Face Inference API.
     *
     * @throws RuntimeException
     */
    public function generate(string $prompt, array $parameters = []): string
    {
        if (empty($this->apiToken)) {
            throw new RuntimeException('Hugging Face API token is not configured.');
        }

        $payload = [
            'inputs' => $prompt,
            'parameters' => array_merge($this->defaultParameters, $parameters),
            'options' => [
                'wait_for_model' => true,
            ],
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiToken,
        ])->timeout((int) config('services.huggingface.timeout', 45))
            ->post($this->endpoint, $payload);

        if ($response->status() === 503) {
            // model is loading, retry once with a longer timeout
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiToken,
            ])->timeout((int) config('services.huggingface.timeout', 45))
                ->post($this->endpoint, $payload);
        }

        if (!$response->successful()) {
            Log::error('HuggingFace API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException(__('Failed to contact AI service. لطفاً بعداً دوباره تلاش کنید.'));
        }

        $data = $response->json();

        if (is_array($data)) {
            if (isset($data[0]['generated_text'])) {
                return (string) $data[0]['generated_text'];
            }

            if (isset($data['generated_text'])) {
                return (string) $data['generated_text'];
            }
        }

        Log::warning('Unexpected HuggingFace response structure', ['data' => $data]);

        throw new RuntimeException(__('Unexpected AI response.'));
    }
}


