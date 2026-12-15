<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ExerciseLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'timezone' => ['nullable', 'timezone:all_with_bc'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                ...array_filter($data),
                'locale' => app()->getLocale(),
            ]);
            ExerciseLibrary::giveStarterRoutines($user);

            return $user;
        });

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return to_route('home');
    }
}
