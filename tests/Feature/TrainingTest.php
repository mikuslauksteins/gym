<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Set;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 10:00:00');
    }

    public function test_opening_the_app_saves_nothing_and_the_day_starts_empty(): void
    {
        $this->actingAs($this->member())->get('/')->assertInertia(fn (Page $page) => $page
            ->component('Workout')
            ->where('today', '2026-12-14')
            ->where('workout.name', null)
            ->where('workout.routineId', null)
            ->has('workout.items', 0)
            ->where('month.trained', []));

        $this->assertDatabaseCount('workouts', 0);
    }

    public function test_logging_a_set_marks_the_day_and_deleting_it_unmarks_it(): void
    {
        $user = $this->member();
        $this->logSet($user, '2026-12-14', 'bench-press', ['reps' => 8, 'weight' => 62.5])->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Page $page) => $page
            ->where('month.trained', ['2026-12-14' => null])
            ->has('workout.items', 1)
            ->where('workout.items.0.sets.0.weight', 62.5));

        $this->delete('/sets/'.Set::sole()->id);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('month.trained', []));
    }

    public function test_adding_an_exercise_alone_does_not_mark_the_day(): void
    {
        $this->actingAs($this->member())->post('/days/2026-12-14/exercises', ['exercise_id' => $this->exercise('squat')->id]);

        $this->get('/')->assertInertia(fn (Page $page) => $page->has('workout.items', 1)->where('month.trained', []));
    }

    public function test_it_shows_last_time_and_the_best_from_earlier_days_only(): void
    {
        $user = $this->member();
        $this->logSet($user, '2026-11-24', 'bench-press', ['reps' => 6, 'weight' => 62.5]);
        $this->logSet($user, '2026-12-08', 'bench-press', ['reps' => 8, 'weight' => 60]);
        $this->logSet($user, '2026-12-08', 'bench-press', ['reps' => 7, 'weight' => 60]);
        $this->logSet($user, '2026-12-14', 'bench-press', ['reps' => 8, 'weight' => 70]);

        $this->get('/')->assertInertia(fn (Page $page) => $page
            ->where('workout.items.0.last.date', '2026-12-08')
            ->has('workout.items.0.last.sets', 2)
            ->where('workout.items.0.best.date', '2026-11-24')
            ->where('workout.items.0.best.set.weight', 62.5));
    }

    public function test_a_new_day_starts_empty_even_after_a_routine_day(): void
    {
        $user = $this->member();
        $push = $user->routines[0];

        $this->actingAs($user)->put('/days/2026-12-13/routine', ['routine_id' => $push->id]);
        $this->logSet($user, '2026-12-13', 'bench-press', ['reps' => 8, 'weight' => 60]);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('workout.routineId', null)->has('workout.items', 0));

        $this->put('/days/2026-12-14/routine', ['routine_id' => $push->id]);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('workout.name', 'Grūšanas diena')->has('workout.items', 6));
    }

    public function test_an_exercise_can_be_deleted_from_a_past_day_with_its_sets(): void
    {
        $user = $this->member();
        $bench = $this->exercise('bench-press');
        $this->logSet($user, '2026-12-08', 'bench-press', ['reps' => 8, 'weight' => 60]);
        $this->logSet($user, '2026-12-08', 'bench-press', ['reps' => 7, 'weight' => 60]);
        $this->logSet($user, '2026-12-08', 'squat', ['reps' => 5, 'weight' => 80]);

        // Without with_sets an exercise with sets stays on the list.
        $this->delete("/days/2026-12-08/exercises/$bench->id");
        $this->assertSame(2, Set::count() - 1);

        $this->delete("/days/2026-12-08/exercises/$bench->id", ['with_sets' => true])->assertSessionHasNoErrors();
        $this->assertSame(1, Set::count(), 'only the squat set is left');
        $this->get("/exercises/$bench->id")->assertInertia(fn (Page $page) => $page->has('days', 0)->where('best', null));
        $this->get('/?month=2026-12')->assertInertia(fn (Page $page) => $page->has('month.trained.2026-12-08'));

        $this->actingAs($this->member())->delete("/days/2026-12-08/exercises/{$this->exercise('squat')->id}", ['with_sets' => true]);
        $this->assertSame(1, Set::count(), 'another user cannot delete it');
    }

    public function test_changing_the_routine_keeps_what_is_logged(): void
    {
        $user = $this->member();
        $this->logSet($user, '2026-12-14', 'bench-press', ['reps' => 8, 'weight' => 60]);
        $this->put('/days/2026-12-14/routine', ['routine_id' => $user->routines[2]->id]);

        $this->get('/')->assertInertia(fn (Page $page) => $page
            ->where('workout.name', 'Kāju diena')
            ->has('workout.items', 4)
            ->where('workout.items.0.name', 'Spiešana guļus')
            ->where('workout.items.1.name', 'Pietupieni ar stieni'));

        $this->put('/days/2026-12-14/routine', ['routine_id' => null]);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('workout.name', null)->has('workout.items', 1));
    }

    public function test_each_kind_of_equipment_has_its_own_numbers(): void
    {
        $user = $this->member();

        $this->logSet($user, '2026-12-14', 'stationary-bike', ['minutes' => 20, 'level' => 6, 'distance' => 8.4])->assertSessionHasNoErrors();
        $this->logSet($user, '2026-12-14', 'stationary-bike', ['minutes' => 20, 'level' => 6])->assertSessionHasNoErrors();
        $this->logSet($user, '2026-12-14', 'stationary-bike', ['reps' => 8, 'weight' => 60])->assertSessionHasErrors(['minutes', 'level']);
        $this->logSet($user, '2026-12-14', 'bench-press', ['reps' => 0, 'weight' => 9999])->assertSessionHasErrors(['reps', 'weight']);
        $this->assertDatabaseCount('sets', 2);
    }

    public function test_an_opened_day_shows_what_was_done(): void
    {
        $user = $this->member();
        $this->logSet($user, '2026-12-10', 'pull-up', ['reps' => 8, 'weight' => 0]);

        $this->get('/?day=2026-12-10')->assertInertia(fn (Page $page) => $page
            ->where('opened.date', '2026-12-10')
            ->has('opened.items', 1)
            ->where('opened.items.0.kind', 'rig')
            ->where('workout.date', '2026-12-14'));

        $this->get('/?day=2026-12-10&edit=1')->assertInertia(fn (Page $page) => $page
            ->where('opened', null)->where('workout.date', '2026-12-10'));
        $this->get('/?month=2026-11')->assertInertia(fn (Page $page) => $page->where('month.key', '2026-11')->where('month.trained', []));
    }

    public function test_future_and_impossible_days_cannot_be_logged(): void
    {
        $user = $this->member();

        foreach (['2026-12-15', '2026-02-31', '1999-01-01'] as $date) {
            $this->logSet($user, $date, 'bench-press', ['reps' => 8, 'weight' => 60])->assertNotFound();
        }
        $this->get('/?day=2027-01-01')->assertInertia(fn (Page $page) => $page->where('opened', null));
    }

    public function test_today_follows_the_users_time_zone(): void
    {
        $this->travelTo('2026-12-14 23:30:00'); // UTC: already the 15th in Riga

        $this->actingAs($this->member())->get('/')->assertInertia(fn (Page $page) => $page->where('today', '2026-12-15'));
        $this->put('/profile/timezone', ['timezone' => 'America/New_York']);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('today', '2026-12-14'));
    }

    public function test_users_cannot_touch_each_others_training(): void
    {
        $anna = $this->member();
        $this->logSet($anna, '2026-12-14', 'bench-press', ['reps' => 8, 'weight' => 60]);
        $this->post('/exercises', ['name' => 'Mans', 'equipment' => 'bar']);
        $set = Set::sole();
        $own = Exercise::firstWhere('name_lv', 'Mans');

        $this->actingAs($this->member());
        $this->put("/sets/$set->id", ['reps' => 1, 'weight' => 1])->assertNotFound();
        $this->delete("/sets/$set->id")->assertNotFound();
        $this->get("/exercises/$own->id")->assertNotFound();
        $this->delete("/exercises/$own->id")->assertNotFound();
        $this->post("/days/2026-12-14/exercises/$own->id/sets", ['reps' => 8, 'weight' => 60])->assertNotFound();
        $this->put('/days/2026-12-14/routine', ['routine_id' => $anna->routines[0]->id])->assertNotFound();
        $this->put("/routines/{$anna->routines[0]->id}", ['name' => 'x', 'exercises' => [$this->exercise('squat')->id]])->assertNotFound();
        $this->post('/routines', ['name' => 'x', 'exercises' => [$own->id]])->assertSessionHasErrors('exercises');
        $this->post('/days/2026-12-14/exercises', ['exercise_id' => $this->exercise('bench-press')->id]);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('month.trained', [])->where('workout.items.0.last', null)->where('workout.items.0.best', null));
        $this->assertSame(8, $set->fresh()->reps);
    }

    public function test_library_exercises_cannot_be_changed(): void
    {
        $this->actingAs($this->member())->delete("/exercises/{$this->exercise('squat')->id}")->assertNotFound();
    }

    public function test_a_deleted_own_exercise_stays_in_the_history(): void
    {
        $this->actingAs($user = $this->member())->post('/exercises', ['name' => 'Mans', 'equipment' => 'machine', 'date' => '2026-12-14']);
        $own = $user->exercises()->sole();
        $this->post("/days/2026-12-14/exercises/$own->id/sets", ['reps' => 10, 'weight' => 35]);

        $this->put("/exercises/$own->id", ['name' => 'Mans jaunais', 'equipment' => 'bike']);
        $this->assertSame('machine', $own->fresh()->equipment->value, 'equipment is fixed once sets exist');

        $this->delete("/exercises/$own->id")->assertRedirect('/exercises');
        $this->get('/exercises')->assertInertia(fn (Page $page) => $page->where('exercises', fn ($all) => $all->doesntContain('id', $own->id)));
        $this->get("/exercises/$own->id")->assertInertia(fn (Page $page) => $page->where('exercise.deleted', true)->has('days', 1));
        $this->travelTo('2026-12-15 10:00');
        $this->get('/?day=2026-12-14')->assertInertia(fn (Page $page) => $page->where('opened.items.0.name', 'Mans jaunais'));
    }

    public function test_progress_lists_days_and_the_personal_best(): void
    {
        $user = $this->member();
        $this->logSet($user, '2026-12-01', 'stationary-bike', ['minutes' => 20, 'level' => 6, 'distance' => 8.2]);
        $this->logSet($user, '2026-12-08', 'stationary-bike', ['minutes' => 30, 'level' => 5, 'distance' => 8.4]);
        $this->logSet($user, '2026-12-14', 'stationary-bike', ['minutes' => 45, 'level' => 5]);

        $this->get('/exercises/'.$this->exercise('stationary-bike')->id)->assertInertia(fn (Page $page) => $page
            ->has('days', 3)->where('days.0.date', '2026-12-14')->where('best.set.distance', 8.4));
    }

    public function test_routines_can_be_made_changed_started_and_deleted(): void
    {
        $user = $this->member();
        $ids = [$this->exercise('squat')->id, $this->exercise('bench-press')->id];
        $this->actingAs($user)->post('/routines', ['name' => 'Viss ķermenis', 'exercises' => $ids])->assertSessionHasNoErrors();
        $routine = $user->routines()->get()->last();
        $this->assertSame($ids, $routine->exercises->pluck('id')->all());

        $this->put("/routines/$routine->id", ['name' => 'Viss', 'exercises' => array_reverse($ids)]);
        $this->assertSame(array_reverse($ids), $routine->fresh()->exercises->pluck('id')->all());
        $this->post('/routines', ['name' => '', 'exercises' => []])->assertSessionHasErrors(['name', 'exercises']);

        $this->post("/routines/$routine->id/start")->assertRedirect('/');
        $this->delete("/routines/$routine->id");
        $this->assertSame('Viss', Workout::sole()->name, 'the day keeps the routine name');
    }

    public function test_language_is_saved_on_the_account(): void
    {
        $this->actingAs($user = $this->member())->put('/locale', ['locale' => 'en']);

        $this->assertSame('en', $user->fresh()->locale);
        $this->post('/days/2026-12-14/exercises', ['exercise_id' => $this->exercise('bench-press')->id]);
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('locale', 'en')->where('workout.items.0.name', 'Bench press'));
        $this->put('/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }
}
