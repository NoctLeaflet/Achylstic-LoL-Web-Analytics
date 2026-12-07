<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guess_plays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            // The day of the riddle (Indonesian time), as a plain date.
            $table->date('play_date');
            // Key of the mode in App\Services\Fun\DailyGuess: skill, splash or hints.
            $table->string('mode', 16);
            // Champion ids guessed so far, in order.
            $table->json('guesses');
            $table->boolean('solved')->default(false);
            $table->boolean('finished')->default(false);
            $table->unsignedSmallInteger('points')->default(0);
            $table->timestamps();

            $table->unique(['player_id', 'play_date', 'mode']);
            $table->index('play_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guess_plays');
    }
};
