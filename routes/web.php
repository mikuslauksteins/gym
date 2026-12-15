<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DayController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\MachinePhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoutineController;
use App\Http\Controllers\SetController;
use Illuminate\Support\Facades\Route;

Route::pattern('exercise', '[0-9]+');
Route::pattern('routine', '[0-9]+');
Route::pattern('set', '[0-9]+');
Route::pattern('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');

Route::put('/locale', [ProfileController::class, 'locale'])->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,60,register');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1,login');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,10,forgot');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,10,reset')->name('password.update');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', CalendarController::class)->name('home');
    Route::put('/days/{date}/routine', [DayController::class, 'routine']);
    Route::post('/days/{date}/exercises', [DayController::class, 'add']);
    Route::put('/days/{date}/exercises/{exercise}', [DayController::class, 'finish']);
    Route::delete('/days/{date}/exercises/{exercise}', [DayController::class, 'remove']);
    Route::post('/days/{date}/exercises/{exercise}/sets', [SetController::class, 'store']);
    Route::put('/sets/{set}', [SetController::class, 'update']);
    Route::delete('/sets/{set}', [SetController::class, 'destroy']);

    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
    Route::post('/exercises', [ExerciseController::class, 'store']);
    Route::post('/exercises/identify', MachinePhotoController::class)->middleware('throttle:40,60,snap');
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show'])->name('exercises.show');
    Route::put('/exercises/{exercise}', [ExerciseController::class, 'update']);
    Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy']);

    Route::get('/routines', [RoutineController::class, 'index'])->name('routines.index');
    Route::post('/routines', [RoutineController::class, 'store']);
    Route::put('/routines/{routine}', [RoutineController::class, 'update']);
    Route::delete('/routines/{routine}', [RoutineController::class, 'destroy']);
    Route::post('/routines/{routine}/start', [RoutineController::class, 'start']);

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'password']);
    Route::put('/profile/timezone', [ProfileController::class, 'timezone']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);
});
