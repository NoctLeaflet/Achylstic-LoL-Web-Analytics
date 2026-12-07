<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_participants', function (Blueprint $table) {
            $table->unsignedSmallInteger('wards_killed')->nullable()->after('wards_placed');
            $table->unsignedSmallInteger('control_wards_bought')->nullable()->after('wards_killed');
            // {q, w, e, r, d, f}: how many times each ability and summoner spell was cast.
            $table->json('spell_casts')->nullable()->after('summoner_spells');
            // Ping name => count, only the pings that were used.
            $table->json('pings')->nullable()->after('spell_casts');
        });

        Schema::table('matches', function (Blueprint $table) {
            // Kills and objectives from the match timeline: {players: [puuid per participant id], kills: [...], objectives: [...]}.
            $table->json('timeline_events')->nullable()->after('timeline_fetched_at');
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn('timeline_events');
        });

        Schema::table('match_participants', function (Blueprint $table) {
            $table->dropColumn(['wards_killed', 'control_wards_bought', 'spell_casts', 'pings']);
        });
    }
};
