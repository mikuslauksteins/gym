<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A user's workout on one date. Opening a day saves nothing: until the first
 * change, today only shows the routine that is next in line.
 */
class TrainingDay
{
    private ?Workout $workout;

    public function __construct(private User $user, public readonly string $date)
    {
        $this->workout = $user->workouts()->where('date', $date)->first();
    }

    /** The exercise on this day's list, added to it when it isn't there yet. */
    public function item(Exercise $exercise): WorkoutExercise
    {
        $workout = $this->start();

        return $workout->items()->firstOrCreate(
            ['exercise_id' => $exercise->id],
            ['position' => (int) $workout->items()->reorder()->max('position') + 1],
        );
    }

    /** Switches the routine, keeping every exercise that already has sets. Null means an empty workout. */
    public function choose(?Routine $routine): void
    {
        DB::transaction(function () use ($routine) {
            $this->workout ??= $this->user->workouts()->create(['date' => $this->date]);
            $this->workout->update(['routine_id' => $routine?->id, 'name' => $routine?->name]);
            $this->workout->items()->whereDoesntHave('sets')->delete();

            $planned = $routine?->exercises()->pluck('exercises.id') ?? collect();
            $kept = $this->workout->items()->pluck('exercise_id');

            $this->arrange($kept->diff($planned)->concat($planned));
        });
    }

    /** @return array<string, mixed> */
    public function forPage(): array
    {
        [$name, $routineId, $rows] = $this->workout
            ? [$this->workout->name, $this->workout->routine_id, $this->workout->items()->with(['exercise', 'sets'])->get()
                ->map(fn (WorkoutExercise $item) => [$item->exercise, $item->sets->map->forPage()->all(), $item->finished])]
            : $this->suggestion();

        return [
            'date' => $this->date,
            'name' => $name,
            'routineId' => $routineId,
            'items' => collect($rows)->map(function (array $row) {
                [$exercise, $sets, $finished] = $row;
                $history = new TrainingHistory($this->user, $exercise);

                return [
                    ...$exercise->forPage(),
                    'sets' => $sets,
                    'finished' => $finished,
                    'last' => $history->lastBefore($this->date),
                    'best' => $history->best($this->date),
                ];
            })->values()->all(),
        ];
    }

    /** Only what was logged, for the opened locker. @return array<string, mixed> */
    public function logged(): array
    {
        return [
            'date' => $this->date,
            'name' => $this->workout?->name,
            'items' => $this->workout
                ? $this->workout->items()->whereHas('sets')->with(['exercise', 'sets'])->get()
                    ->map(fn (WorkoutExercise $item) => [...$item->exercise->forPage(), 'sets' => $item->sets->map->forPage()->all()])
                    ->all()
                : [],
        ];
    }

    private function start(): Workout
    {
        return $this->workout ??= DB::transaction(function () {
            $routine = $this->nextRoutine();
            $this->workout = $this->user->workouts()->firstOrCreate(
                ['date' => $this->date],
                ['routine_id' => $routine?->id, 'name' => $routine?->name],
            );

            if ($this->workout->wasRecentlyCreated && $routine) {
                $this->arrange($routine->exercises()->pluck('exercises.id'));
            }

            return $this->workout;
        });
    }

    /** @param Collection<int, int> $exerciseIds */
    private function arrange(Collection $exerciseIds): void
    {
        foreach ($exerciseIds->values() as $position => $id) {
            $this->workout->items()->updateOrCreate(['exercise_id' => $id], ['position' => $position]);
        }
    }

    /** @return array{0: ?string, 1: ?int, 2: Collection} */
    private function suggestion(): array
    {
        $routine = $this->nextRoutine();

        return [$routine?->name, $routine?->id, $routine?->exercises->map(fn ($e) => [$e, [], false]) ?? collect()];
    }

    /** The routine after the one done last. Past days start empty: we don't guess what was done. */
    private function nextRoutine(): ?Routine
    {
        if ($this->date !== $this->user->today()->toDateString()) {
            return null;
        }

        $routines = $this->user->routines()->get();
        $last = $this->user->workouts()->trained()->whereNotNull('routine_id')
            ->where('date', '<', $this->date)->orderByDesc('date')->value('routine_id');
        $index = $routines->search(fn ($r) => $r->id === $last);

        return $index === false ? $routines->first() : $routines[($index + 1) % $routines->count()];
    }
}
