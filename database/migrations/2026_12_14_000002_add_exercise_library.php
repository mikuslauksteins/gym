<?php

use App\Support\ExerciseLibrary;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        ExerciseLibrary::sync();
    }

    public function down(): void
    {
        DB::table('exercises')->whereNull('user_id')->delete();
    }
};
