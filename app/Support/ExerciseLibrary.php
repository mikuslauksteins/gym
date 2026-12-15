<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The exercises everyone starts with, and the three routines a new user gets. */
class ExerciseLibrary
{
    /** slug => [Latvian, English, equipment] */
    private const EXERCISES = [
        'bench-press' => ['Spiešana guļus', 'Bench press', 'bar'],
        'incline-bench-press' => ['Spiešana slīpi ar stieni', 'Incline bench press', 'bar'],
        'overhead-press' => ['Spiešana virs galvas', 'Overhead press', 'bar'],
        'squat' => ['Pietupieni ar stieni', 'Squat', 'bar'],
        'front-squat' => ['Priekšējie pietupieni', 'Front squat', 'bar'],
        'deadlift' => ['Vilkme', 'Deadlift', 'bar'],
        'romanian-deadlift' => ['Rumāņu vilkme', 'Romanian deadlift', 'bar'],
        'bent-over-row' => ['Stieņa vilkšana slīpumā', 'Bent-over row', 'bar'],
        'hip-thrust' => ['Gurnu celšana ar stieni', 'Hip thrust', 'bar'],
        'barbell-curl' => ['Bicepss ar stieni', 'Barbell curl', 'bar'],

        'incline-dumbbell-press' => ['Hanteļu spiešana slīpi', 'Incline dumbbell press', 'pair'],
        'dumbbell-press' => ['Hanteļu spiešana guļus', 'Dumbbell bench press', 'pair'],
        'dumbbell-shoulder-press' => ['Hanteļu spiešana sēdus', 'Seated dumbbell press', 'pair'],
        'lateral-raise' => ['Hanteļu celšana sānis', 'Lateral raise', 'pair'],
        'dumbbell-curl' => ['Bicepss ar hantelēm', 'Dumbbell curl', 'pair'],
        'dumbbell-lunge' => ['Izklupieni ar hantelēm', 'Dumbbell lunge', 'pair'],

        'triceps-pushdown' => ['Tricepsa spiešana ar trosi', 'Triceps cable pushdown', 'rope'],
        'face-pull' => ['Virves vilkšana pie sejas', 'Face pull', 'rope'],
        'cable-crunch' => ['Vēdera prese ar trosi', 'Cable crunch', 'rope'],
        'lat-pulldown' => ['Vilkšana no augšas', 'Lat pulldown', 'lat'],

        'chest-press-machine' => ['Krūšu spiešana trenažierī', 'Chest press machine', 'machine'],
        'shoulder-press-machine' => ['Plecu spiešana trenažierī', 'Shoulder press machine', 'machine'],
        'seated-row-machine' => ['Vilkšana sēdus trenažierī', 'Seated row machine', 'machine'],
        'leg-extension' => ['Kāju iztaisnošana', 'Leg extension', 'machine'],
        'leg-curl' => ['Kāju saliekšana', 'Leg curl', 'machine'],
        'leg-press' => ['Kāju prese', 'Leg press', 'press'],

        'push-up' => ['Atspiešanās', 'Push-ups', 'floor'],
        'pull-up' => ['Pievilkšanās', 'Pull-ups', 'rig'],
        'hanging-leg-raise' => ['Kāju celšana karājoties', 'Hanging leg raise', 'rig'],
        'crunch' => ['Vēdera prese', 'Crunches', 'mat'],
        'glute-bridge' => ['Gurnu celšana guļus', 'Glute bridge', 'mat'],
        'back-extension' => ['Muguras atliekšana guļus', 'Back extension', 'mat'],

        'stationary-bike' => ['Velotrenažieris', 'Stationary bike', 'bike'],
        'running' => ['Skriešana', 'Running', 'run'],
        'walking' => ['Iešana slīpumā', 'Incline walk', 'run'],
        'rowing-machine' => ['Airēšanas trenažieris', 'Rowing machine', 'erg'],
        'elliptical' => ['Eliptiskais trenažieris', 'Elliptical', 'ell'],
    ];

    private const ROUTINES = [
        ['lv' => 'Grūšanas diena', 'en' => 'Push day', 'exercises' => ['bench-press', 'incline-dumbbell-press', 'overhead-press', 'triceps-pushdown', 'push-up', 'stationary-bike']],
        ['lv' => 'Vilkšanas diena', 'en' => 'Pull day', 'exercises' => ['pull-up', 'bent-over-row', 'lat-pulldown', 'rowing-machine']],
        ['lv' => 'Kāju diena', 'en' => 'Leg day', 'exercises' => ['squat', 'leg-press', 'running']],
    ];

    /** Adds missing library exercises and updates changed names. Safe to run again. */
    public static function sync(): void
    {
        $now = now();

        DB::table('exercises')->upsert(
            collect(self::EXERCISES)->map(fn ($e, $slug) => [
                'slug' => $slug, 'name_lv' => $e[0], 'name_en' => $e[1], 'equipment' => $e[2],
                'created_at' => $now, 'updated_at' => $now,
            ])->values()->all(),
            ['slug'],
            ['name_lv', 'name_en', 'equipment', 'updated_at'],
        );
    }

    public static function giveStarterRoutines(User $user): void
    {
        $ids = Exercise::whereNotNull('slug')->pluck('id', 'slug');

        foreach (self::ROUTINES as $routine) {
            $user->routines()->create(['name' => $routine[$user->locale]])
                ->setExercises(array_map(fn ($slug) => $ids[$slug], $routine['exercises']));
        }
    }
}
