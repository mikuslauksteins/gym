<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Support\MachineSpotter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** What actually goes to Gemini, and how its answers are read, checked without a network. */
class MachineSpotterRequestTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-4-hydrogen']);
    }

    private function answer(array $fields): array
    {
        return ['candidates' => [[
            'content' => ['role' => 'model', 'parts' => [
                ['text' => 'thinking it over', 'thought' => true],
                ['text' => json_encode($fields)],
            ]],
            'finishReason' => 'STOP',
        ]]];
    }

    private function identify(): array
    {
        return app(MachineSpotter::class)->identify('jpeg-bytes', 'image/jpeg', Exercise::whereNull('user_id')->get(), 'lv');
    }

    public function test_the_request_carries_the_photo_and_list_and_the_answer_is_read(): void
    {
        $press = Exercise::where('line', 'Technogym Selection 700')->where('machine', 'Leg Press')->first();
        Http::fake([self::URL => Http::response($this->answer([
            'equipment_visible' => true, 'seen' => 'Technogym Selection 700 Leg Press', 'exercise_id' => $press->id,
            'new_name' => '', 'new_equipment' => 'press',
        ]))]);

        $this->assertSame(
            ['visible' => true, 'seen' => 'Technogym Selection 700 Leg Press', 'exerciseId' => $press->id, 'name' => '', 'equipment' => 'press'],
            $this->identify(),
        );

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($press) {
            $parts = $request['contents'][0]['parts'];

            return $request->url() === self::URL
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && ! str_contains($request->url(), 'key=')
                && $parts[0]['inlineData'] === ['mimeType' => 'image/jpeg', 'data' => base64_encode('jpeg-bytes')]
                && str_contains($parts[1]['text'], "$press->id | Kāju prese | Technogym Selection 700 Leg Press | press")
                && str_contains($request['systemInstruction']['parts'][0]['text'], 'You identify gym equipment')
                && $request['generationConfig']['responseMimeType'] === 'application/json'
                && in_array('press', $request['generationConfig']['responseJsonSchema']['properties']['new_equipment']['enum'], true)
                && $request['generationConfig']['thinkingConfig'] === ['thinkingLevel' => 'LOW'];
        });
    }

    public function test_a_blocked_photo_counts_as_nothing_recognised(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(['promptFeedback' => ['blockReason' => 'SAFETY']])
            ->push(['candidates' => [['finishReason' => 'IMAGE_SAFETY']]])]);

        $this->assertFalse($this->identify()['visible']);
        $this->assertFalse($this->identify()['visible']);
    }

    public function test_the_free_limit_shows_as_busy_and_other_errors_as_not_working(): void
    {
        $this->actingAs(User::factory()->create());
        $photo = UploadedFile::fake()->image('machine.jpg');

        Http::fake([self::URL => Http::sequence()
            ->push(['error' => ['code' => 429, 'status' => 'RESOURCE_EXHAUSTED']], 429)
            ->push(['error' => ['code' => 500]], 500)]);

        $this->post('/exercises/identify', ['photo' => $photo])->assertStatus(429)->assertJson(['status' => 'busy']);
        $this->post('/exercises/identify', ['photo' => $photo])->assertStatus(503)->assertJson(['status' => 'error']);
    }
}
