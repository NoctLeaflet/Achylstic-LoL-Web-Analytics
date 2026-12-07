<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            // The key from config/badges.php.
            $table->string('badge', 30);
            $table->timestamp('awarded_at');

            $table->unique(['member_id', 'badge']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_badges');
    }
};
