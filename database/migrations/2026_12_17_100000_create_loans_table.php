<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A balance can go below zero when a loan is collected and the member cannot cover it.
        Schema::table('members', function (Blueprint $table) {
            $table->bigInteger('coins')->default(0)->change();
        });

        Schema::table('coin_transactions', function (Blueprint $table) {
            $table->bigInteger('balance_after')->change();
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            // Flat interest, fixed when the request is made.
            $table->unsignedInteger('interest');
            $table->unsignedInteger('total');
            $table->unsignedTinyInteger('term_days');
            // pending | active | repaid | rejected | cancelled
            $table->string('status', 12)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            // What the balance was short by when the loan was collected, and how many regions were seized for it.
            $table->unsignedInteger('shortfall')->default(0);
            $table->unsignedTinyInteger('seized')->default(0);
            $table->timestamps();

            $table->index(['member_id', 'status']);
            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
