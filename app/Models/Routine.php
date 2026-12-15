<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
class Routine extends Model
{
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class)->withPivot('position')->orderByPivot('position');
    }

    /** @param array<int, int> $ids in the order they should be done */
    public function setExercises(array $ids): void
    {
        $this->exercises()->sync(
            collect($ids)->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all()
        );
    }
}
