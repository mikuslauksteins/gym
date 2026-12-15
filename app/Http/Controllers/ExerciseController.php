<?php

namespace App\Http\Controllers;

use App\Enums\Equipment;
use App\Models\Exercise;
use App\Models\WorkoutExercise;
use App\Support\TrainingHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $lastDone = $user->workouts()->trained()
            ->join('workout_exercises', 'workout_exercises.workout_id', '=', 'workouts.id')
            ->whereExists(fn ($q) => $q->from('sets')->whereColumn('sets.workout_exercise_id', 'workout_exercises.id'))
            ->groupBy('workout_exercises.exercise_id')
            ->selectRaw('workout_exercises.exercise_id, max(workouts.date) as last_date')
            ->pluck('last_date', 'exercise_id');

        return Inertia::render('Exercises/Index', [
            'exercises' => Exercise::visibleTo($user)->get()
                ->map(fn (Exercise $e) => [...$e->forPage(), 'lastDate' => $lastDone[$e->id] ?? null])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]);
    }

    public function show(Request $request, int $exercise): Response
    {
        // Deleted exercises stay readable for their owner: the history still points to them.
        $exercise = Exercise::withTrashed()->visibleTo($request->user())->findOrFail($exercise);
        $history = new TrainingHistory($request->user(), $exercise);

        return Inertia::render('Exercises/Show', [
            'exercise' => [...$exercise->forPage(), 'deleted' => $exercise->trashed()],
            'best' => $history->best(),
            'days' => $history->days(),
        ]);
    }

    /** Adds the user's own exercise, and puts it straight on a day's list when a date is given. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request) + $request->validate(['date' => ['nullable', 'string']]);
        $day = isset($data['date']) ? $this->day($request, $data['date']) : null;

        $exercise = new Exercise(['name_lv' => $data['name'], 'name_en' => $data['name'], 'equipment' => $data['equipment']]);
        $request->user()->exercises()->save($exercise);

        if ($day) {
            $day->item($exercise);

            return back();
        }

        return to_route('exercises.show', $exercise);
    }

    public function update(Request $request, int $exercise): RedirectResponse
    {
        $exercise = $request->user()->exercises()->findOrFail($exercise);
        $data = $this->validated($request);

        // The equipment decides which numbers a set has, so it is fixed once sets exist.
        $hasSets = (new TrainingHistory($request->user(), $exercise))->best() !== null;
        $exercise->update(['name_lv' => $data['name'], 'name_en' => $data['name']]
            + ($hasSets ? [] : ['equipment' => $data['equipment']]));

        return back();
    }

    public function destroy(Request $request, int $exercise): RedirectResponse
    {
        $exercise = $request->user()->exercises()->findOrFail($exercise);
        $exercise->routines()->detach();
        WorkoutExercise::where('exercise_id', $exercise->id)->whereDoesntHave('sets')->delete();
        $exercise->delete();

        return to_route('exercises.index');
    }

    /** @return array{name: string, equipment: string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'equipment' => ['required', Rule::enum(Equipment::class)],
        ]);
    }
}
