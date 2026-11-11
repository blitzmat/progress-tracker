<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routine_items', function (Blueprint $table) {
            $table->renameColumn('amount', 'bars');
        });

        // minutes-based items have no bar count yet; give them a sensible default
        DB::table('routine_items')->where('mode', 'duration')->update(['bars' => 8]);

        Schema::table('routine_items', function (Blueprint $table) {
            $table->dropColumn('mode');
        });

        Schema::table('routines', function (Blueprint $table) {
            $table->dropColumn('auto_advance');
        });
    }

    public function down(): void
    {
        Schema::table('routines', function (Blueprint $table) {
            $table->boolean('auto_advance')->default(true);
        });

        Schema::table('routine_items', function (Blueprint $table) {
            $table->string('mode')->default('bars');
            $table->renameColumn('bars', 'amount');
        });
    }
};
