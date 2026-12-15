<?php

namespace App\Enums;

/**
 * The equipment an exercise is done on. It decides which drawing is shown and
 * which numbers are logged. The fields and their limits live in
 * resources/equipment.json, which the Vue side reads too.
 */
enum Equipment: string
{
    case Barbell = 'bar';
    case Dumbbells = 'pair';
    case Cable = 'rope';
    case Pulldown = 'lat';
    case Machine = 'machine';
    case LegPress = 'press';
    case Handles = 'floor';
    case PullUpBar = 'rig';
    case Mat = 'mat';
    case Bike = 'bike';
    case Elliptical = 'ell';
    case Treadmill = 'run';
    case Rower = 'erg';

    public function isCardio(): bool
    {
        return $this->definition()['type'] === 'cardio';
    }

    /** @return array<string, array<int, string>> validation rules for one logged set */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->definition()['fields'] as [$field, , $min, $max]) {
            $rules[$field] = [
                $field === 'distance' ? 'nullable' : 'required',
                in_array($field, ['reps', 'minutes'], true) ? 'integer' : 'numeric',
                "min:$min",
                "max:$max",
            ];
        }

        return $rules;
    }

    /** @return array{type: string, fields: array<int, array{0: string, 1: float, 2: float, 3: float}>} */
    private function definition(): array
    {
        static $all;
        $all ??= json_decode(file_get_contents(resource_path('equipment.json')), true, flags: JSON_THROW_ON_ERROR);

        return $all[$this->value];
    }
}
