<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An exercise on the list of one day's workout. */
#[Fillable(['exercise_id', 'position', 'finished'])]
class WorkoutExercise extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['finished' => 'boolean'];
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class)->withTrashed();
    }

    public function sets(): HasMany
    {
        return $this->hasMany(Set::class)->orderBy('id');
    }
}
