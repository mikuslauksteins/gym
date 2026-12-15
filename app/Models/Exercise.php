<?php

namespace App\Models;

use App\Enums\Equipment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property Equipment $equipment
 */
#[Fillable(['slug', 'name_lv', 'name_en', 'equipment', 'line', 'machine'])]
class Exercise extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['equipment' => Equipment::class];
    }

    public function routines(): BelongsToMany
    {
        return $this->belongsToMany(Routine::class);
    }

    /** The shared library plus the user's own exercises. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    public function name(): string
    {
        return $this->{app()->getLocale() === 'en' ? 'name_en' : 'name_lv'};
    }

    /** @return array{id: int, name: string, kind: string, own: bool, line: ?string, machine: ?string} */
    public function forPage(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name(),
            'kind' => $this->equipment->value,
            'own' => $this->user_id !== null,
            // Set for a maker's machine: Technogym Selection 700, Leg Press.
            'line' => $this->line,
            'machine' => $this->machine,
        ];
    }
}
