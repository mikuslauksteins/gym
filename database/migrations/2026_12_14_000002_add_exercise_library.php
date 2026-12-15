<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The library is filled by the later machine-lines migration, once its columns exist. */
    public function up(): void {}

    public function down(): void
    {
        DB::table('exercises')->whereNull('user_id')->delete();
    }
};
