<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The main screen: the workout being logged and the month of lockers. */
class CalendarController extends Controller
{
    /**
     * ?day=Y-m-d opens that day's locker, ?day=...&edit=1 logs on that day
     * instead of today, ?month=Y-m shows another month.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = $user->today()->toDateString();

        $day = $request->string('day')->toString();
        $day = $day !== $today && $this->isPastOrToday($request, $day) ? $day : null;
        $edit = $day !== null && $request->boolean('edit');

        return Inertia::render('Workout', [
            'today' => $today,
            'month' => $this->month($user, $request->string('month')->toString(), $day ?? $today, $today),
            'workout' => $this->day($request, $edit ? $day : $today)->forPage(),
            'opened' => $day && ! $edit ? $this->day($request, $day)->logged() : null,
            'routines' => $user->routines()->get(['id', 'name']),
            'library' => fn () => Exercise::visibleTo($user)->get()->map->forPage()
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]);
    }

    /** @return array{key: string, trained: array<string, ?string>} */
    private function month(User $user, string $key, string $day, string $today): array
    {
        $valid = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $key) && $key <= substr($today, 0, 7);
        $first = CarbonImmutable::parse(($valid ? $key : substr($day, 0, 7)).'-01');

        return [
            'key' => $first->format('Y-m'),
            'trained' => (object) $user->workouts()->trained()
                ->whereBetween('date', [$first->toDateString(), $first->endOfMonth()->toDateString()])
                ->orderBy('date')->pluck('name', 'date')->all(),
        ];
    }
}
