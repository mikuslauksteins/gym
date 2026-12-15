<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * One day of training. The day counts as trained once it has at least one set.
 *
 * @property string $date Y-m-d. Not cast, so it compares the same in every database.
 */
#[Fillable(['date', 'routine_id', 'name'])]
class Workout extends Model
{
    public function items(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class)->orderBy('position')->orderBy('id');
    }

    public function sets(): HasManyThrough
    {
        return $this->hasManyThrough(Set::class, WorkoutExercise::class);
    }

    public function scopeTrained(Builder $query): void
    {
        $query->whereHas('sets');
    }
}
