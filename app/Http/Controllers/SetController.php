<?php

namespace App\Http\Controllers;

use App\Models\Set;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SetController extends Controller
{
    public function store(Request $request, string $date, int $exercise): RedirectResponse
    {
        $day = $this->day($request, $date);
        $exercise = $this->visibleExercise($request, $exercise);
        $values = $request->validate($exercise->equipment->rules());

        $item = $day->item($exercise);
        $item->sets()->create($values);
        $item->update(['finished' => false]);

        return back();
    }

    public function update(Request $request, int $set): RedirectResponse
    {
        $set = $this->ownSet($request, $set);
        $set->update($request->validate($set->item->exercise->equipment->rules()));

        return back();
    }

    public function destroy(Request $request, int $set): RedirectResponse
    {
        $this->ownSet($request, $set)->delete();

        return back();
    }

    private function ownSet(Request $request, int $id): Set
    {
        return Set::whereHas('item.workout', fn ($q) => $q->where('user_id', $request->user()->id))->findOrFail($id);
    }
}
