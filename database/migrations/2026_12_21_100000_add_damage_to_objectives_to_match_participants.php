<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_participants', function (Blueprint $table) {
            // Null = stored before it was kept; riot:backfill-details fills it.
            $table->unsignedInteger('damage_to_objectives')->nullable()->after('damage_taken');
        });
    }

    public function down(): void
    {
        Schema::table('match_participants', function (Blueprint $table) {
            $table->dropColumn('damage_to_objectives');
        });
    }
};
