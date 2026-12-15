<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Support\TrainingDay;
use Illuminate\Http\Request;

abstract class Controller
{
    /** The user's day for a Y-m-d date from the URL. Days that don't exist or haven't come yet are 404. */
    protected function day(Request $request, string $date): TrainingDay
    {
        abort_unless($this->isPastOrToday($request, $date), 404);

        return new TrainingDay($request->user(), $date);
    }

    protected function isPastOrToday(Request $request, string $date): bool
    {
        return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $date, $d) && checkdate((int) $d[2], (int) $d[3], (int) $d[1])
            && $date >= '2000-01-01'
            && $date <= $request->user()->today()->toDateString();
    }

    /** Deleted ones too, so a set can still be added to an exercise that is already on the list. */
    protected function visibleExercise(Request $request, int $id): Exercise
    {
        return Exercise::withTrashed()->visibleTo($request->user())->findOrFail($id);
    }
}
