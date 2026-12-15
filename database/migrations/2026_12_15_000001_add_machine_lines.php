<?php

use App\Support\ExerciseLibrary;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Machines from a maker's range: the line (Technogym Selection 700) and the machine's own name (Leg Press). */
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('line', 40)->nullable()->after('equipment');
            $table->string('machine', 60)->nullable()->after('line');
        });

        ExerciseLibrary::sync();
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['line', 'machine']);
        });
    }
};
