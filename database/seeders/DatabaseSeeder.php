<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\User;
use App\Support\ExerciseLibrary;
use Illuminate\Database\Seeder;

/**
 * A made-up person with two months of training, for trying the app out:
 * demo@example.com / demo-training. Only for your own computer.
 */
class DatabaseSeeder extends Seeder
{
    /** days ago => [routine, [slug => sets]] */
    private function days(): array
    {
        $push = fn (float $bench, int $pair, float $press, int $rope, int $level, float $km) => ['Grūšanas diena', [
            'bench-press' => [[8, $bench], [8, $bench], [7, $bench]],
            'incline-dumbbell-press' => [[10, $pair], [10, $pair], [9, $pair]],
            'overhead-press' => [[8, $press], [8, $press], [6, $press]],
            'triceps-pushdown' => [[12, $rope], [12, $rope], [10, $rope]],
            'push-up' => [[15, 0], [12, 0], [12, 0]],
            'stationary-bike' => [[20, $level, $km]],
        ]];
        $pull = fn (int $reps, float $row, int $lat, int $minutes, float $km) => ['Vilkšanas diena', [
            'pull-up' => [[$reps, 0], [$reps - 1, 0], [$reps - 2, 0]],
            'bent-over-row' => [[8, $row], [8, $row], [8, $row]],
            'lat-pulldown' => [[10, $lat], [10, $lat], [9, $lat]],
            'rowing-machine' => [[$minutes, 5, $km]],
        ]];
        $legs = fn (float $squat, int $press, int $minutes, float $km) => ['Kāju diena', [
            'squat' => [[8, $squat], [8, $squat], [7, $squat]],
            'leg-press' => [[10, $press], [10, $press], [10, $press]],
            'running' => [[$minutes, 1, $km]],
        ]];

        $november = $push(60, 20, 35, 25, 6, 8.1);
        $november[1]['bench-press'] = [[8, 60], [7, 60], [6, 62.5]];

        return [
            55 => $push(50, 16, 30, 20, 4, 6.9), 52 => $pull(5, 40, 35, 8, 1.6), 50 => $legs(60, 90, 12, 1.8),
            45 => $push(52.5, 16, 30, 20, 5, 7.2), 41 => $pull(6, 45, 40, 8, 1.6), 38 => $legs(65, 100, 12, 1.9),
            34 => $push(55, 18, 32.5, 20, 5, 7.5), 31 => $pull(6, 45, 40, 10, 2), 27 => $legs(70, 110, 15, 2.2),
            20 => $november, 18 => $pull(7, 47.5, 45, 10, 2), 16 => $legs(72.5, 110, 15, 2.3),
            13 => $push(57.5, 18, 32.5, 20, 6, 8), 11 => $pull(7, 50, 45, 10, 2), 9 => $legs(72.5, 120, 15, 2.3),
            6 => $push(60, 20, 35, 25, 6, 8.4), 4 => $pull(8, 50, 45, 10, 2.1), 2 => $legs(75, 120, 15, 2.4),
            0 => ['Grūšanas diena', [
                'bench-press' => [[8, 60], [8, 62.5]],
                'incline-dumbbell-press' => [], 'overhead-press' => [], 'triceps-pushdown' => [], 'push-up' => [], 'stationary-bike' => [],
            ]],
        ];
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $user = User::create([
            'name' => 'Demo', 'email' => 'demo@example.com', 'password' => 'demo-training',
            'locale' => 'lv', 'timezone' => 'Europe/Riga',
        ]);
        ExerciseLibrary::giveStarterRoutines($user);

        $routines = $user->routines()->pluck('id', 'name');
        $exercises = Exercise::whereNotNull('slug')->get()->keyBy('slug');
        $today = now($user->timezone);

        foreach ($this->days() as $ago => [$name, $list]) {
            $workout = $user->workouts()->create([
                'date' => $today->copy()->subDays($ago)->format('Y-m-d'), 'routine_id' => $routines[$name], 'name' => $name,
            ]);

            foreach (array_keys($list) as $position => $slug) {
                $exercise = $exercises[$slug];
                $item = $workout->items()->create(['exercise_id' => $exercise->id, 'position' => $position, 'finished' => $ago > 0]);
                $fields = $exercise->equipment->isCardio() ? ['minutes', 'level', 'distance'] : ['reps', 'weight'];

                foreach ($list[$slug] as $set) {
                    $item->sets()->create(array_combine($fields, $set));
                }
            }
        }
    }
}
