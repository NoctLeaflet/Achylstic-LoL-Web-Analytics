<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenge_wins', function (Blueprint $table) {
            $table->id();
            // Monday of the week (Indonesian time), as a plain date.
            $table->date('week_start');
            // Key of the mission in App\Services\Challenges\ChallengeCatalog.
            $table->string('challenge', 32);
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->decimal('value', 10, 2);
            // What the value was reached with, e.g. "Thresh · Menang".
            $table->string('detail')->nullable();
            $table->text('joke')->nullable();
            $table->timestamps();

            $table->unique(['week_start', 'challenge']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_wins');
    }
};
