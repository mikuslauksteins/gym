<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        'cable-fly' => ['Trošu krustošana', 'Cable crossover fly', 'rope'],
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
        'air-bike' => ['Gaisa velotrenažieris', 'Air bike', 'bike'],
        'running' => ['Skriešana', 'Running', 'run'],
        'curved-treadmill' => ['Skriešana uz liektā skrejceļa', 'Curved treadmill run', 'run'],
        'walking' => ['Iešana slīpumā', 'Incline walk', 'run'],
        'rowing-machine' => ['Airēšanas trenažieris', 'Rowing machine', 'erg'],
        'ski-erg' => ['Slēpošanas trenažieris', 'Ski erg', 'erg'],
        'elliptical' => ['Eliptiskais trenažieris', 'Elliptical', 'ell'],
    ];

    /**
     * Technogym machines, from technogym.com (December 2026), line => [machine name, Latvian, English, equipment].
     * A dual machine is listed once per movement. Each becomes an exercise with the line and the
     * machine name shown under it, so the list can be grouped and searched by them.
     */
    private const MACHINES = [
        'Technogym Selection 700' => [
            ['Chest Press', 'Krūšu spiešana', 'Chest press', 'machine'],
            ['Shoulder Press', 'Plecu spiešana', 'Shoulder press', 'machine'],
            ['Lat Machine', 'Vilkšana no augšas', 'Lat pulldown', 'lat'],
            ['Vertical Traction', 'Vertikālā vilkšana', 'Vertical traction', 'lat'],
            ['Low Row', 'Vilkšana sēdus', 'Seated row', 'machine'],
            ['Dual Pectoral / Reverse Fly', 'Krūšu savilkšana (tauriņš)', 'Pec fly', 'machine'],
            ['Dual Pectoral / Reverse Fly', 'Atvēzieni atpakaļ', 'Reverse fly', 'machine'],
            ['Abdominal Crunch', 'Vēdera prese trenažierī', 'Abdominal crunch', 'machine'],
            ['Leg Press', 'Kāju prese', 'Leg press', 'press'],
            ['Leg Extension', 'Kāju iztaisnošana', 'Leg extension', 'machine'],
            ['Leg Curl', 'Kāju saliekšana', 'Leg curl', 'machine'],
            ['Dual Leg Curl / Extension', 'Kāju saliekšana', 'Leg curl', 'machine'],
            ['Dual Leg Curl / Extension', 'Kāju iztaisnošana', 'Leg extension', 'machine'],
            ['Dual Abductor / Adductor', 'Kāju atvēršana', 'Hip abduction', 'machine'],
            ['Dual Abductor / Adductor', 'Kāju savilkšana', 'Hip adduction', 'machine'],
            ['Multi Hip', 'Kājas vēzieni (multi hip)', 'Multi hip', 'machine'],
        ],
        'Technogym Selection 900' => [
            ['Shoulder Press', 'Plecu spiešana', 'Shoulder press', 'machine'],
            ['Multi Flight', 'Atvēzieni (multi flight)', 'Multi flight', 'machine'],
            ['Reverse Fly', 'Atvēzieni atpakaļ', 'Reverse fly', 'machine'],
            ['Upper Back', 'Augšmugura', 'Upper back', 'machine'],
            ['Arm Extension', 'Tricepss trenažierī', 'Arm extension', 'machine'],
            ['Abdominal Crunch', 'Vēdera prese trenažierī', 'Abdominal crunch', 'machine'],
            ['Lower Back', 'Muguras iztaisnošana', 'Lower back', 'machine'],
            ['Hip Thrust', 'Gurnu celšana', 'Hip thrust', 'machine'],
            ['Glute Press', 'Sēžas spiešana', 'Glute press', 'machine'],
            ['Leg Curl', 'Kāju saliekšana', 'Leg curl', 'machine'],
            ['Standing Calf', 'Ikru celšana stāvus', 'Standing calf raise', 'machine'],
        ],
        'Technogym Artis' => [
            ['Chest Press', 'Krūšu spiešana', 'Chest press', 'machine'],
            ['Pectoral', 'Krūšu savilkšana (tauriņš)', 'Pec fly', 'machine'],
            ['Shoulder Press', 'Plecu spiešana', 'Shoulder press', 'machine'],
            ['Lat Machine', 'Vilkšana no augšas', 'Lat pulldown', 'lat'],
            ['Vertical Traction', 'Vertikālā vilkšana', 'Vertical traction', 'lat'],
            ['Low Row', 'Vilkšana sēdus', 'Seated row', 'machine'],
            ['Rear Delt Row', 'Vilkšana pakaļējiem deltiem', 'Rear delt row', 'machine'],
            ['Arm Curl', 'Bicepss trenažierī', 'Arm curl', 'machine'],
            ['Total Abdominal', 'Vēdera trenažieris', 'Total abdominal', 'machine'],
            ['Rotary Torso', 'Ķermeņa pagriezieni', 'Rotary torso', 'machine'],
            ['Lower Back', 'Muguras iztaisnošana', 'Lower back', 'machine'],
            ['Leg Press', 'Kāju prese', 'Leg press', 'press'],
            ['Squat', 'Pietupieni trenažierī', 'Machine squat', 'machine'],
            ['Leg Extension', 'Kāju iztaisnošana', 'Leg extension', 'machine'],
            ['Leg Curl', 'Kāju saliekšana', 'Leg curl', 'machine'],
            ['Abductor', 'Kāju atvēršana', 'Hip abduction', 'machine'],
            ['Adductor', 'Kāju savilkšana', 'Hip adduction', 'machine'],
            ['Multi Hip', 'Kājas vēzieni (multi hip)', 'Multi hip', 'machine'],
        ],
        'Technogym Biostrength' => [
            ['Chest Press', 'Krūšu spiešana', 'Chest press', 'machine'],
            ['Pectoral', 'Krūšu savilkšana (tauriņš)', 'Pec fly', 'machine'],
            ['Shoulder Press', 'Plecu spiešana', 'Shoulder press', 'machine'],
            ['Reverse Fly', 'Atvēzieni atpakaļ', 'Reverse fly', 'machine'],
            ['Vertical Traction', 'Vertikālā vilkšana', 'Vertical traction', 'lat'],
            ['Low Row', 'Vilkšana sēdus', 'Seated row', 'machine'],
            ['Arm Curl', 'Bicepss trenažierī', 'Arm curl', 'machine'],
            ['Arm Extension', 'Tricepss trenažierī', 'Arm extension', 'machine'],
            ['Total Abdominal', 'Vēdera trenažieris', 'Total abdominal', 'machine'],
            ['Lower Back', 'Muguras iztaisnošana', 'Lower back', 'machine'],
            ['Leg Press', 'Kāju prese', 'Leg press', 'press'],
            ['Leg Extension', 'Kāju iztaisnošana', 'Leg extension', 'machine'],
            ['Leg Curl', 'Kāju saliekšana', 'Leg curl', 'machine'],
            ['Abductor', 'Kāju atvēršana', 'Hip abduction', 'machine'],
            ['Adductor', 'Kāju savilkšana', 'Hip adduction', 'machine'],
        ],
        'Technogym Pure Strength' => [
            ['Chest Press', 'Krūšu spiešana', 'Chest press', 'machine'],
            ['Incline Chest Press', 'Krūšu spiešana slīpi', 'Incline chest press', 'machine'],
            ['Wide Chest Press', 'Plata krūšu spiešana', 'Wide chest press', 'machine'],
            ['Shoulder Press', 'Plecu spiešana', 'Shoulder press', 'machine'],
            ['Pulldown', 'Vilkšana no augšas', 'Pulldown', 'lat'],
            ['Row', 'Vilkšana slīpumā', 'Row', 'machine'],
            ['Low Row', 'Vilkšana sēdus', 'Seated row', 'machine'],
            ['Pullover', 'Pulovers', 'Pullover', 'machine'],
            ['Biceps', 'Bicepss trenažierī', 'Biceps curl', 'machine'],
            ['Seated Dip', 'Tricepsa spiešana sēdus', 'Seated dip', 'machine'],
            ['Deadlift', 'Vilkme trenažierī', 'Machine deadlift', 'machine'],
            ['Hip Thrust', 'Gurnu celšana', 'Hip thrust', 'machine'],
            ['Rear Kick', 'Kājas atvēziens atpakaļ', 'Rear kick', 'machine'],
            ['Leg Press', 'Kāju prese', 'Leg press', 'press'],
            ['Linear Leg Press', 'Kāju prese (lineārā)', 'Linear leg press', 'press'],
            ['Hack Squat', 'Haka pietupieni', 'Hack squat', 'press'],
            ['Belt Squat', 'Pietupieni ar jostu', 'Belt squat', 'press'],
            ['Leg Extension', 'Kāju iztaisnošana', 'Leg extension', 'machine'],
            ['Standing Leg Curl', 'Kāju saliekšana stāvus', 'Standing leg curl', 'machine'],
            ['Standing Abductor', 'Kājas atvēršana stāvus', 'Standing abduction', 'machine'],
            ['Calf', 'Ikru celšana', 'Calf raise', 'machine'],
            ['Seated Calf', 'Ikru celšana sēdus', 'Seated calf raise', 'machine'],
        ],
        'Technogym Cardio' => [
            ['Run / Skillrun', 'Skrejceļš', 'Treadmill', 'run'],
            ['Skillmill', 'Skrejceļš bez motora', 'Non-motorised treadmill', 'run'],
            ['Bike / Skillbike', 'Velotrenažieris', 'Exercise bike', 'bike'],
            ['Recline', 'Velotrenažieris ar atzveltni', 'Recumbent bike', 'bike'],
            ['Synchro', 'Eliptiskais trenažieris', 'Elliptical', 'ell'],
            ['Vario', 'Vario trenažieris', 'Vario', 'ell'],
            ['Climb', 'Kāpņu trenažieris', 'Stair climber', 'ell'],
            ['Top', 'Roku velotrenažieris', 'Upper body bike', 'bike'],
            ['Skillrow', 'Airēšanas trenažieris', 'Rower', 'erg'],
        ],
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

        $rows = collect(self::EXERCISES)->map(fn ($e, $slug) => [$slug, $e[0], $e[1], $e[2], null, null]);

        foreach (self::MACHINES as $line => $machines) {
            foreach ($machines as [$machine, $lv, $en, $equipment]) {
                $rows[] = [Str::slug("$line $machine $en"), $lv, $en, $equipment, $line, $machine];
            }
        }

        DB::table('exercises')->upsert(
            $rows->map(fn ($r) => [
                'slug' => $r[0], 'name_lv' => $r[1], 'name_en' => $r[2], 'equipment' => $r[3], 'line' => $r[4], 'machine' => $r[5],
                'created_at' => $now, 'updated_at' => $now,
            ])->values()->all(),
            ['slug'],
            ['name_lv', 'name_en', 'equipment', 'line', 'machine', 'updated_at'],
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
