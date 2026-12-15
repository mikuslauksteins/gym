<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Support\MachineSpotter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Tests\TestCase;

class MachinePhotoTest extends TestCase
{
    use RefreshDatabase;

    /** Stands in for Claude: answers whatever the test sets, and remembers what it was shown. */
    private function spotter(array $answer): object
    {
        $fake = new class extends MachineSpotter
        {
            public array $answer = [];

            public ?Collection $shown = null;

            public function identify(string $image, string $mediaType, Collection $exercises, string $locale): array
            {
                $this->shown = $exercises;

                return $this->answer;
            }
        };
        $fake->answer = $answer + ['visible' => true, 'seen' => '', 'exerciseId' => 0, 'name' => '', 'equipment' => 'machine'];
        config(['services.anthropic.key' => 'test-key']);
        $this->app->instance(MachineSpotter::class, $fake);

        return $fake;
    }

    private function snap(User $user)
    {
        return $this->actingAs($user)->postJson('/exercises/identify', ['photo' => UploadedFile::fake()->image('machine.jpg', 800, 600)]);
    }

    public function test_the_library_has_the_technogym_lines(): void
    {
        $press = Exercise::where('line', 'Technogym Selection 700')->where('machine', 'Leg Press')->first();

        $this->assertSame('Kāju prese', $press->name_lv);
        $this->assertSame('press', $press->equipment->value);
        $this->assertSame(5, Exercise::whereNotNull('line')->distinct()->count('line') - 1); // five strength lines and cardio
    }

    public function test_without_a_key_there_is_no_camera(): void
    {
        config(['services.anthropic.key' => null]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/exercises')->assertInertia(fn ($page) => $page->where('canSnap', false));
        $this->snap($user)->assertNotFound();
    }

    public function test_a_recognised_machine_returns_its_exercise(): void
    {
        $press = Exercise::where('line', 'Technogym Selection 700')->where('machine', 'Leg Press')->first();
        $fake = $this->spotter(['seen' => 'Technogym Selection 700 Leg Press', 'exerciseId' => $press->id]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/exercises')->assertInertia(fn ($page) => $page->where('canSnap', true));
        $this->snap($user)->assertOk()->assertJson([
            'status' => 'match',
            'exercise' => ['id' => $press->id, 'name' => 'Kāju prese', 'line' => 'Technogym Selection 700', 'machine' => 'Leg Press'],
        ]);
        $this->assertTrue($fake->shown->contains('id', $press->id));
    }

    public function test_someone_elses_exercise_is_never_offered(): void
    {
        $other = User::factory()->create();
        $theirs = $other->exercises()->create(['name_lv' => 'Slepenais', 'name_en' => 'Secret', 'equipment' => 'machine']);
        $fake = $this->spotter(['seen' => 'Panatta chest press', 'exerciseId' => $theirs->id, 'name' => 'Krūšu spiešana (Panatta)']);
        $user = User::factory()->create();

        $this->snap($user)->assertOk()->assertJson(['status' => 'new', 'name' => 'Krūšu spiešana (Panatta)', 'kind' => 'machine']);
        $this->assertFalse($fake->shown->contains('id', $theirs->id));
    }

    public function test_a_photo_without_equipment_says_so(): void
    {
        $this->spotter(['visible' => false]);

        $this->snap(User::factory()->create())->assertOk()->assertJson(['status' => 'none']);
    }

    public function test_only_images_are_accepted(): void
    {
        $this->spotter([]);

        $this->actingAs(User::factory()->create())
            ->postJson('/exercises/identify', ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertUnprocessable();
    }
}
