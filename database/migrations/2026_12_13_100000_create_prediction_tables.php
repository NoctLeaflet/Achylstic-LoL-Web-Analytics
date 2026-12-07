<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One guess per member per week.
        Schema::create('weekly_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            // Monday of the week, "Y-m-d" in Indonesian time.
            $table->string('week_start', 10);
            // Filled when the week is settled.
            $table->boolean('correct')->nullable();
            $table->unsignedInteger('reward')->nullable();
            $table->timestamps();

            $table->unique(['member_id', 'week_start']);
            $table->index('week_start');
        });

        // The result of a settled week; once stored it never changes.
        Schema::create('prediction_weeks', function (Blueprint $table) {
            $table->id();
            $table->string('week_start', 10)->unique();
            // RANKED_SOLO_5x5 or RANKED_FLEX_SR
            $table->string('queue_type', 20)->nullable();
            $table->integer('gain')->nullable();
            // Ids of the winning players (several on a tie); empty when nobody gained LP.
            $table->json('winners');
            $table->unsignedInteger('guesses');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prediction_weeks');
        Schema::dropIfExists('weekly_predictions');
    }
};
