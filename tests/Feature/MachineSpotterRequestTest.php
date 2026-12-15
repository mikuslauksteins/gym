<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Models\Exercise;
use App\Support\MachineSpotter;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What actually goes to Claude, checked without a network: the HTTP layer is replaced. */
class MachineSpotterRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_request_carries_the_photo_and_list_and_the_answer_is_read(): void
    {
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.model' => 'claude-opus-5-5']);
        $press = Exercise::where('line', 'Technogym Selection 700')->where('machine', 'Leg Press')->first();

        $sent = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
            'content' => [['type' => 'text', 'text' => json_encode([
                'equipment_visible' => true, 'seen' => 'Technogym Selection 700 Leg Press', 'exercise_id' => $press->id,
                'new_name' => '', 'new_equipment' => 'press',
            ])]],
            'stop_reason' => 'end_turn', 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ]))]));
        $stack->push(Middleware::history($sent));

        $spotter = new class($stack) extends MachineSpotter
        {
            public function __construct(private HandlerStack $stack) {}

            protected function client(?HttpClient $http = null): Client
            {
                return parent::client(new HttpClient(['handler' => $this->stack]));
            }
        };

        $answer = $spotter->identify('jpeg-bytes', 'image/jpeg', Exercise::whereNull('user_id')->get(), 'lv');

        $this->assertSame(['visible' => true, 'seen' => 'Technogym Selection 700 Leg Press', 'exerciseId' => $press->id, 'name' => '', 'equipment' => 'press'], $answer);

        $request = $sent[0]['request'];
        $body = json_decode((string) $request->getBody(), true);
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $request->getHeaderLine('anthropic-beta'));
        $this->assertStringContainsString('test-key', $request->getHeaderLine('Authorization'));
        $this->assertSame('claude-opus-5-5', $body['model']);
        $this->assertSame('default', $body['fallbacks']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame(['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => base64_encode('jpeg-bytes')], $body['messages'][0]['content'][0]['source']);
        $this->assertStringContainsString("$press->id | Kāju prese | Technogym Selection 700 Leg Press | press", $body['messages'][0]['content'][1]['text']);
    }
}
