<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\Routine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoutineController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Routines', [
            'today' => $user->today()->toDateString(),
            'routines' => $user->routines()->with('exercises')->get()->map(fn (Routine $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'exercises' => $r->exercises->map->forPage()->all(),
            ]),
            'library' => Exercise::visibleTo($user)->get()->map->forPage()
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$name, $ids] = $this->validated($request);

        DB::transaction(fn () => $request->user()->routines()->create(['name' => $name])->setExercises($ids));

        return back();
    }

    public function update(Request $request, int $routine): RedirectResponse
    {
        $routine = $request->user()->routines()->findOrFail($routine);
        [$name, $ids] = $this->validated($request);

        DB::transaction(function () use ($routine, $name, $ids) {
            $routine->update(['name' => $name]);
            $routine->setExercises($ids);
        });

        return back();
    }

    public function destroy(Request $request, int $routine): RedirectResponse
    {
        $request->user()->routines()->findOrFail($routine)->delete();

        return back();
    }

    /** Starts today's workout from this routine. */
    public function start(Request $request, int $routine): RedirectResponse
    {
        $routine = $request->user()->routines()->findOrFail($routine);
        $this->day($request, $request->user()->today()->toDateString())->choose($routine);

        return to_route('home');
    }

    /** @return array{0: string, 1: array<int, int>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'exercises' => ['required', 'array', 'min:1', 'max:30'],
            'exercises.*' => ['integer', 'distinct'],
        ]);

        if (Exercise::visibleTo($request->user())->whereKey($data['exercises'])->count() !== count($data['exercises'])) {
            throw ValidationException::withMessages(['exercises' => __('validation.exists', ['attribute' => __('validation.attributes.exercises')])]);
        }

        return [$data['name'], $data['exercises']];
    }
}
