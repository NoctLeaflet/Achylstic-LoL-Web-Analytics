<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One shared board per week (Monday, Indonesian time).
        Schema::create('bingo_boards', function (Blueprint $table) {
            $table->id();
            $table->date('week_start')->unique();
            $table->timestamp('settled_at')->nullable();
            $table->timestamp('result_announced_at')->nullable();
            $table->foreignId('king_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->timestamps();
        });

        // The 16 squares of a board. A square is taken once, by the first game that completes its challenge.
        Schema::create('bingo_squares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bingo_board_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('challenge', 32);
            $table->foreignId('claimed_by_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('match_id', 32)->nullable();
            $table->string('champion_name', 32)->nullable();
            $table->string('score', 16)->nullable();
            // When the game ended: this decides who was first, not when the sync found the game.
            $table->timestamp('claimed_at')->nullable();
            // Lines this claim completed, and whether it took the last free square.
            $table->unsignedTinyInteger('lines')->default(0);
            $table->boolean('final')->default(false);
            $table->timestamp('announced_at')->nullable();
            $table->timestamps();

            $table->unique(['bingo_board_id', 'position']);
            $table->index('claimed_by_member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bingo_squares');
        Schema::dropIfExists('bingo_boards');
    }
};
