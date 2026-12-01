<?php

namespace Tests\Unit;

use App\Services\AI\GisooClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GisooClientTest extends TestCase
{
    public function test_it_validates_a_transcript_with_the_configured_model(): void
    {
        Config::set('services.gisoo.enabled', true);
        Http::fake([
            'https://gisoo.test/api/v1/chat/completions' => Http::response([
                'choices' => [[
                        'message' => ['content' => '{"is_command":true,"intent":"add_items","confidence":0.91,"summary":"دستور سفارش","clarify":null,"normalized_command":"برای میز چهار دو تا لاته اضافه کن"}'],
                ]],
            ]),
        ]);

        $result = (new GisooClient('server-secret', 'https://gisoo.test/api', 'DeepSeek-V4.1-Flash'))
            ->analyzeTranscript('برای میز چهار دو تا لاته', ['stt_confidence' => 0.58, 'history' => []]);

        $this->assertSame(true, $result['is_command']);
        $this->assertSame('add_items', $result['intent']);
        $this->assertSame(0.91, $result['confidence']);
        $this->assertSame('برای میز چهار دو تا لاته اضافه کن', $result['normalized_command']);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://gisoo.test/api/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer server-secret')
                && $request['model'] === 'DeepSeek-V4.1-Flash'
                && $request['messages'][1]['content'] === json_encode([
                    'transcript' => 'برای میز چهار دو تا لاته',
                    'context' => [
                        'stt_confidence' => 0.58,
                        'history' => [],
                    ],
                ], JSON_UNESCAPED_UNICODE);
        });
    }

    public function test_it_rejects_non_boolean_command_results(): void
    {
        Config::set('services.gisoo.enabled', true);
        Http::fake([
            'https://gisoo.test/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => '{"is_command":"false","confidence":0.9}'],
                ]],
            ]),
        ]);

        $this->expectException(RuntimeException::class);

        (new GisooClient('server-secret', 'https://gisoo.test/api', 'DeepSeek-V4.1-Flash'))
            ->analyzeTranscript('سلام');
    }

    public function test_it_returns_a_clarifying_question_for_an_incomplete_command(): void
    {
        Config::set('services.gisoo.enabled', true);
        Http::fake([
            'https://gisoo.test/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => '{"is_command":true,"intent":"add_items","confidence":0.88,"summary":"سفارش ناقص","clarify":"برای کدام میز؟","normalized_command":null}'],
                ]],
            ]),
        ]);

        $result = (new GisooClient('server-secret', 'https://gisoo.test/api', 'DeepSeek-V4.1-Flash'))
            ->analyzeTranscript('دو تا لاته');

        $this->assertSame(true, $result['is_command']);
        $this->assertSame('برای کدام میز؟', $result['clarify']);
        $this->assertNull($result['normalized_command']);
    }
}
