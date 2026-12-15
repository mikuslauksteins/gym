<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One logged set, or one cardio session. Which columns are filled depends on the equipment. */
#[Fillable(['reps', 'weight', 'minutes', 'level', 'distance'])]
class Set extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['weight' => 'float', 'level' => 'float', 'distance' => 'float'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WorkoutExercise::class, 'workout_exercise_id');
    }

    /** @return array<string, int|float> */
    public function forPage(): array
    {
        return array_filter(
            $this->only(['id', 'reps', 'weight', 'minutes', 'level', 'distance']),
            fn ($value) => $value !== null,
        );
    }
}
