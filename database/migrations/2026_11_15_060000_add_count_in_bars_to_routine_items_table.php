<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routine_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('count_in_bars')->default(0)->after('bars');
        });
    }

    public function down(): void
    {
        Schema::table('routine_items', function (Blueprint $table) {
            $table->dropColumn('count_in_bars');
        });
    }
};
