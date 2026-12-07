<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            // The friend the bet is about.
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('game_id');
            // "SG2_123456", the id the finished match will have in `matches`.
            $table->string('match_id', 40);
            $table->unsignedInteger('queue_id')->nullable();
            $table->unsignedInteger('champion_id')->nullable();
            // win | lose: what the member thinks happens to the friend.
            $table->string('side', 4);
            $table->unsignedBigInteger('stake');
            // Filled when betting closes: the part of the stake that found an opponent.
            $table->unsignedBigInteger('matched')->nullable();
            // open -> locked (betting closed, unmatched part refunded) -> settled
            $table->string('status', 10)->default('open')->index();
            // won | lost | refunded, once settled.
            $table->string('outcome', 10)->nullable();
            $table->unsignedBigInteger('payout')->nullable();
            $table->timestamp('game_started_at');
            $table->timestamp('closes_at');
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            // One bet per member per game.
            $table->unique(['member_id', 'match_id']);
            $table->index(['match_id', 'player_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bets');
    }
};
