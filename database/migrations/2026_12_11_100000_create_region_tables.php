<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who owns which region (the regions themselves live in config/regions.php). One owner per region.
        Schema::create('region_holdings', function (Blueprint $table) {
            $table->id();
            $table->string('region', 30)->unique();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level')->default(1);
            $table->unsignedTinyInteger('fortress')->default(0);
            // Income is paid for the time since this moment (capped), then it moves to "now".
            $table->timestamp('claimed_at');
            $table->timestamp('shield_until')->nullable();
            $table->timestamps();

            $table->index('member_id');
        });

        // A challenge: the challenger's average match score against the owner's, over a week.
        Schema::create('region_duels', function (Blueprint $table) {
            $table->id();
            $table->string('region', 30);
            $table->foreignId('challenger_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('challenger_player_id')->constrained('players')->cascadeOnDelete();
            $table->foreignId('owner_player_id')->constrained('players')->cascadeOnDelete();
            $table->unsignedBigInteger('fee');
            $table->unsignedBigInteger('deposit');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            // active -> finished
            $table->string('status', 10)->default('active');
            // challenger | owner, once finished
            $table->string('winner', 10)->nullable();
            $table->decimal('challenger_score', 5, 1)->nullable();
            $table->decimal('owner_score', 5, 1)->nullable();
            $table->unsignedSmallInteger('challenger_games')->nullable();
            $table->unsignedSmallInteger('owner_games')->nullable();
            $table->unsignedTinyInteger('owner_fortress')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['region', 'status']);
            $table->index(['challenger_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('region_duels');
        Schema::dropIfExists('region_holdings');
    }
};
