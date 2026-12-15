<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 2)->default('lv');
            $table->string('timezone', 64)->default('Europe/Riga');
        });

        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            // Null for the shared library, otherwise the user who added it.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('slug')->nullable()->unique();
            $table->string('name_lv', 80);
            $table->string('name_en', 80);
            $table->string('equipment', 16);
            $table->timestamps();
            // Kept after deletion so old workouts can still show the name.
            $table->softDeletes();
        });

        Schema::create('routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->timestamps();
        });

        Schema::create('exercise_routine', function (Blueprint $table) {
            $table->foreignId('routine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['routine_id', 'exercise_id']);
        });

        Schema::create('workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('routine_id')->nullable()->constrained()->nullOnDelete();
            // The routine's name on that day, so renaming it doesn't rewrite history.
            $table->string('name', 60)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('workout_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->boolean('finished')->default(false);
            $table->timestamps();
            $table->unique(['workout_id', 'exercise_id']);
            $table->index('exercise_id');
        });

        Schema::create('sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('reps')->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->decimal('level', 4, 1)->nullable();
            $table->decimal('distance', 6, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sets', 'workout_exercises', 'workouts', 'exercise_routine', 'routines', 'exercises'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['locale', 'timezone']));
    }
};
