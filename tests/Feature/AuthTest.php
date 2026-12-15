<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_USER = ['name' => 'Anna', 'email' => 'anna@example.com', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'timezone' => 'Europe/London'];

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/', '/exercises', '/routines', '/profile'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_registering_signs_in_and_gives_three_routines(): void
    {
        $this->post('/register', self::NEW_USER)->assertRedirect('/');

        $user = User::firstWhere('email', 'anna@example.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Europe/London', $user->timezone);
        $this->assertSame(['Grūšanas diena', 'Vilkšanas diena', 'Kāju diena'], $user->routines->pluck('name')->all());
        $this->assertCount(6, $user->routines[0]->exercises);
    }

    public function test_registering_in_english_gives_english_routines(): void
    {
        $this->withCookie('locale', 'en')->post('/register', self::NEW_USER);

        $this->assertSame('Push day', User::sole()->routines[0]->name);
    }

    public function test_registration_rejects_a_taken_email_and_mismatched_passwords(): void
    {
        User::factory()->create(['email' => 'anna@example.com']);

        $this->post('/register', self::NEW_USER)->assertSessionHasErrors(['email' => 'Ar šo e-pastu jau ir izveidots konts.']);
        $this->post('/register', ['email' => 'b@example.com', 'password_confirmation' => 'other'] + self::NEW_USER)->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'anna@example.com', 'password' => 'long-enough-1']);

        $this->post('/login', ['email' => 'anna@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'Anna@Example.com', 'password' => 'long-enough-1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_wrong_passwords(): void
    {
        User::factory()->create(['email' => 'anna@example.com', 'password' => 'long-enough-1']);

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'anna@example.com', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'anna@example.com', 'password' => 'long-enough-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_can_be_reset_by_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('sent', true);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($mail) use ($user, &$token) {
            $token = $mail->token;
            $this->assertStringContainsString($token, $mail->toMail($user)->actionUrl);

            return true;
        });
        $this->get("/reset-password/$token?email=$user->email")->assertOk();
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('brand-new-1', $user->fresh()->password));
    }

    public function test_many_logins_do_not_block_a_password_reset(): void
    {
        Notification::fake();
        for ($i = 0; $i < 8; $i++) {
            $this->post('/login', ['email' => "someone$i@example.com", 'password' => 'wrong-password']);
        }

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('sent', true);
    }

    public function test_forgot_password_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('sent', true)->assertSessionHasNoErrors();
        Notification::assertNothingSent();
    }

    public function test_changing_the_email_needs_the_password(): void
    {
        $user = User::factory()->create(['password' => 'long-enough-1']);
        $this->actingAs($user);

        $this->put('/profile', ['name' => 'New', 'email' => $user->email])->assertSessionHasNoErrors();
        $this->assertSame('New', $user->fresh()->name);
        $this->put('/profile', ['name' => 'New', 'email' => 'new@example.com'])->assertSessionHasErrors('current_password');
        $this->put('/profile', ['name' => 'New', 'email' => 'new@example.com', 'current_password' => 'long-enough-1'])->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_password_change_keeps_this_session_signed_in(): void
    {
        $user = User::factory()->create(['password' => 'long-enough-1']);
        $this->post('/login', ['email' => $user->email, 'password' => 'long-enough-1']);
        $this->get('/profile')->assertOk();

        $this->put('/profile/password', ['current_password' => 'long-enough-1', 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'])->assertSessionHasNoErrors();

        $this->get('/profile')->assertOk();
        $this->assertTrue(Hash::check('brand-new-1', $user->fresh()->password));
    }

    public function test_deleting_the_account_removes_its_training(): void
    {
        $user = $this->member(['password' => 'long-enough-1']);
        $this->logSet($user, $user->today()->toDateString(), 'bench-press', ['reps' => 8, 'weight' => 60]);

        $this->delete('/profile', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->delete('/profile', ['password' => 'long-enough-1'])->assertRedirect('/login');

        $this->assertGuest();
        foreach (['users', 'workouts', 'workout_exercises', 'sets', 'routines'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
