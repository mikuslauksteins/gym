<?php

namespace App\Support;

use App\Enums\Equipment;
use App\Models\Exercise;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Looks at a photo of gym equipment and finds the exercise it is for, using Google Gemini.
 * The photo goes to Google for this one answer; the app does not store it.
 * Off unless GEMINI_API_KEY is set.
 */
class MachineSpotter
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    /** Gemini's ways of saying "I won't answer this photo": treated as "nothing recognised". */
    private const BLOCKED = ['SAFETY', 'BLOCKLIST', 'PROHIBITED_CONTENT', 'SPII', 'IMAGE_SAFETY', 'IMAGE_PROHIBITED_CONTENT', 'RECITATION', 'OTHER'];

    private const SYSTEM = <<<'TXT'
        You identify gym equipment in a photo taken by someone during their workout, so a training log can open the right exercise.

        You get the photo and the person's exercise list. Each list row is: id | name | maker line and machine name, if any | kind of equipment.

        - equipment_visible: false only if the photo shows no gym equipment at all, or is too dark or blurred to tell.
        - seen: what the equipment is, in a few words, in the person's language. Include the maker, line and machine name when a label, placard or the design shows them (for example "Technogym Selection 700 Leg Press").
        - exercise_id: the list row done on this equipment, or 0 when no row fits. A row with a maker line fits only the same maker and line. A row without a line fits any equipment of that kind (a plain "Chest press machine" fits a chest press machine of any maker). Prefer, in order: a row marked own, a row with the same maker and line, a row without a line. For a machine with two movements, pick the movement its current setup shows, or the first.
        - new_name: when exercise_id is 0, a short exercise name for a new list row, in the person's language, with the maker and line in brackets if known, for example "Krūšu spiešana (Panatta)". Otherwise an empty string.
        - new_equipment: the kind of equipment for that new row, from the allowed values. Otherwise the kind of the chosen row.
        TXT;

    public static function enabled(): bool
    {
        return filled(config('services.gemini.key'));
    }

    protected function http(): PendingRequest
    {
        // The key goes in a header, never in the URL, so it can't end up in a log line.
        return Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->acceptJson()->timeout(45)->connectTimeout(10);
    }

    /**
     * @param  Collection<int, Exercise>  $exercises  what the person can pick from
     * @return array{visible: bool, seen: string, exerciseId: int, name: string, equipment: string}
     *
     * @throws RequestException when Gemini answers with an error (429 = over the free limit)
     */
    public function identify(string $image, string $mediaType, Collection $exercises, string $locale): array
    {
        $rows = $exercises->map(fn (Exercise $e) => implode(' | ', [
            $e->id,
            $e->{$locale === 'en' ? 'name_en' : 'name_lv'}.($e->user_id ? ' (own)' : ''),
            trim("$e->line $e->machine") ?: '-',
            $e->equipment->value,
        ]))->implode("\n");
        $kinds = array_map(fn (Equipment $e) => $e->value, Equipment::cases());

        $response = $this->http()->post(sprintf(self::URL, config('services.gemini.model')), [
            'systemInstruction' => ['parts' => [['text' => self::SYSTEM]]],
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['inlineData' => ['mimeType' => $mediaType, 'data' => base64_encode($image)]],
                    ['text' => 'Language: '.($locale === 'en' ? 'English' : 'Latvian')."\nKinds of equipment: bar = barbell, pair = dumbbells, rope = cable station, lat = pulldown, machine = weight machine, press = leg press or sled, floor = bodyweight on the floor, rig = pull-up bar, mat = mat, bike, ell = elliptical or stair climber, run = treadmill, erg = rower or ski erg\n\nExercise list:\n$rows"],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'equipment_visible' => ['type' => 'boolean'],
                        'seen' => ['type' => 'string'],
                        'exercise_id' => ['type' => 'integer'],
                        'new_name' => ['type' => 'string'],
                        'new_equipment' => ['type' => 'string', 'enum' => $kinds],
                    ],
                    'required' => ['equipment_visible', 'seen', 'exercise_id', 'new_name', 'new_equipment'],
                    'additionalProperties' => false,
                ],
                // A quick look is enough here: the person is standing at the machine.
                'thinkingConfig' => ['thinkingLevel' => 'LOW'],
            ],
        ])->throw();

        $nothing = ['visible' => false, 'seen' => '', 'exerciseId' => 0, 'name' => '', 'equipment' => 'machine'];
        if ($response->json('promptFeedback.blockReason')) {
            return $nothing;
        }

        $text = collect($response->json('candidates.0.content.parts', []))
            ->reject(fn ($part) => $part['thought'] ?? false)
            ->pluck('text')->filter()->implode('');
        if ($text === '') {
            if (in_array($response->json('candidates.0.finishReason'), self::BLOCKED, true)) {
                return $nothing;
            }
            throw new RuntimeException('Gemini gave no answer: '.$response->json('candidates.0.finishReason', 'no candidates'));
        }

        $answer = json_decode($text, true, flags: JSON_THROW_ON_ERROR);

        return [
            'visible' => (bool) ($answer['equipment_visible'] ?? false),
            'seen' => mb_substr((string) ($answer['seen'] ?? ''), 0, 120),
            'exerciseId' => (int) ($answer['exercise_id'] ?? 0),
            'name' => mb_substr((string) ($answer['new_name'] ?? ''), 0, 80),
            'equipment' => Equipment::tryFrom((string) ($answer['new_equipment'] ?? ''))?->value ?? 'machine',
        ];
    }
}
