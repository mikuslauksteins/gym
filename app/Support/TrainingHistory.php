<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\Set;
use App\Models\User;
use App\Models\WorkoutExercise;
use Illuminate\Database\Eloquent\Builder;

/** What a user has done on one exercise so far. */
class TrainingHistory
{
    public function __construct(private User $user, private Exercise $exercise) {}

    /**
     * The sets from the last day this exercise was logged, before the given date.
     *
     * @return array{date: string, sets: array<int, array<string, int|float>>}|null
     */
    public function lastBefore(string $date): ?array
    {
        $item = $this->items()->where('workouts.date', '<', $date)->with('sets')->first();

        return $item ? ['date' => $item->date, 'sets' => $item->sets->map->forPage()->all()] : null;
    }

    /**
     * The best set, heaviest first and then most reps; for cardio the longest distance, then time.
     *
     * @return array{date: string, set: array<string, int|float>}|null
     */
    public function best(?string $before = null): ?array
    {
        [$first, $second] = $this->exercise->equipment->isCardio() ? ['distance', 'minutes'] : ['weight', 'reps'];

        $set = Set::query()
            ->join('workout_exercises', 'workout_exercises.id', '=', 'sets.workout_exercise_id')
            ->join('workouts', 'workouts.id', '=', 'workout_exercises.workout_id')
            ->where('workouts.user_id', $this->user->id)
            ->where('workout_exercises.exercise_id', $this->exercise->id)
            ->when($before, fn ($q) => $q->where('workouts.date', '<', $before))
            ->orderByRaw("coalesce(sets.$first, 0) desc")
            ->orderByDesc("sets.$second")
            ->orderBy('workouts.date')
            ->select('sets.*', 'workouts.date')
            ->first();

        return $set ? ['date' => $set->date, 'set' => $set->forPage()] : null;
    }

    /**
     * Every day with this exercise, newest first.
     *
     * @return array<int, array{date: string, sets: array<int, array<string, int|float>>}>
     */
    public function days(): array
    {
        return $this->items()->with('sets')->get()
            ->map(fn ($item) => ['date' => $item->date, 'sets' => $item->sets->map->forPage()->all()])
            ->all();
    }

    /** @return Builder<WorkoutExercise> */
    private function items(): Builder
    {
        return WorkoutExercise::query()
            ->join('workouts', 'workouts.id', '=', 'workout_exercises.workout_id')
            ->where('workouts.user_id', $this->user->id)
            ->where('workout_exercises.exercise_id', $this->exercise->id)
            ->whereHas('sets')
            ->orderByDesc('workouts.date')
            ->select('workout_exercises.*', 'workouts.date');
    }
}
