<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mission_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            // The mission key, or "chest".
            $table->string('mission', 30);
            // "d:2026-12-07" for a day, "w:2026-12-07" for the week starting that Monday.
            $table->string('period', 14);
            $table->unsignedInteger('reward');
            $table->timestamps();

            $table->unique(['member_id', 'mission', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_claims');
    }
};
