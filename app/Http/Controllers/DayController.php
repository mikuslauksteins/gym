<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Changes to the list of exercises of one day. */
class DayController extends Controller
{
    public function routine(Request $request, string $date): RedirectResponse
    {
        $id = $request->validate(['routine_id' => ['nullable', 'integer']])['routine_id'] ?? null;

        $this->day($request, $date)->choose($id ? $request->user()->routines()->findOrFail($id) : null);

        return back();
    }

    public function add(Request $request, string $date): RedirectResponse
    {
        $id = $request->validate(['exercise_id' => ['required', 'integer']])['exercise_id'];

        $this->day($request, $date)->item($this->visibleExercise($request, $id));

        return back();
    }

    public function finish(Request $request, string $date, int $exercise): RedirectResponse
    {
        $finished = $request->validate(['finished' => ['required', 'boolean']])['finished'];

        $this->day($request, $date)->item($this->visibleExercise($request, $exercise))->update(['finished' => $finished]);

        return back();
    }

    /**
     * Takes an exercise off the day's list. One with sets stays, unless with_sets
     * asks to delete it from the history together with its sets.
     */
    public function remove(Request $request, string $date, int $exercise): RedirectResponse
    {
        $withSets = $request->validate(['with_sets' => ['sometimes', 'boolean']])['with_sets'] ?? false;
        $item = $this->day($request, $date)->item($this->visibleExercise($request, $exercise));

        if ($withSets || $item->sets()->doesntExist()) {
            DB::transaction(function () use ($item) {
                $item->sets()->delete();
                $item->delete();
            });
        }

        return back();
    }
}
