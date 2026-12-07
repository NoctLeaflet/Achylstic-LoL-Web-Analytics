<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // The current balance, always equal to the sum of the member's transactions.
            $table->unsignedBigInteger('coins')->default(0)->after('status');
        });

        // The single ledger of Poro Coin: rows are only ever added, never changed.
        Schema::create('coin_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            // start | daily | weekly | points | emergency (later: bet, asset...)
            $table->string('type', 20);
            $table->string('label', 120);
            // Makes a one-time grant idempotent, e.g. "daily:2026-12-09" or "play:42".
            $table->string('ref', 60)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['member_id', 'ref']);
            $table->index(['member_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_transactions');

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('coins');
        });
    }
};
