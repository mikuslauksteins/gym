<?php

namespace Tests;

use App\Models\Exercise;
use App\Models\User;
use App\Support\ExerciseLibrary;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // With cached config the tests would use the real database instead of the test one.
        if (file_exists(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            $this->fail('Config is cached. Run `php artisan optimize:clear` before the tests.');
        }

        parent::setUp();
        $this->withoutVite();
    }

    protected function member(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        ExerciseLibrary::giveStarterRoutines($user);

        return $user;
    }

    protected function exercise(string $slug): Exercise
    {
        return Exercise::where('slug', $slug)->firstOrFail();
    }

    protected function logSet(User $user, string $date, string $slug, array $values)
    {
        return $this->actingAs($user)->post("/days/$date/exercises/{$this->exercise($slug)->id}/sets", $values);
    }
}
