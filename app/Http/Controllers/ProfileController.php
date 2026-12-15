<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('Profile', [
            'email' => $request->user()->email,
            'trainedDays' => $request->user()->workouts()->trained()->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $changesEmail = $request->input('email') !== $user->email;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            // Password resets go to this address, so changing it needs the password.
            'current_password' => [Rule::requiredIf($changesEmail), Rule::excludeIf(! $changesEmail), 'current_password'],
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        return back();
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Signs out every other device too.
        Auth::logoutOtherDevices($data['current_password']);
        $request->user()->update(['password' => $data['password']]);
        $request->session()->put(['password_hash_web' => $request->user()->getAuthPassword()]);

        return back();
    }

    /** Language, for guests too: remembered in a cookie, and on the account when signed in. */
    public function locale(Request $request): RedirectResponse
    {
        $locale = $request->validate(['locale' => ['required', Rule::in(SetLocale::LOCALES)]])['locale'];

        $request->user()?->update(['locale' => $locale]);
        Cookie::queue(Cookie::forever('locale', $locale));

        return back();
    }

    /** Sent by the browser when the user is in another time zone, so "today" is their today. */
    public function timezone(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['timezone' => ['required', 'timezone:all_with_bc']]));

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
