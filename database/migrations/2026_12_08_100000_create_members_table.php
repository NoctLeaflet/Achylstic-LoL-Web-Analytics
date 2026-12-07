<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('username', 30)->unique();
            $table->string('display_name', 30);
            // Always a bcrypt hash (the model casts it); never the password itself.
            $table->string('password');
            // waiting -> approved (can log in) | rejected | inactive
            $table->string('status', 12)->default('waiting')->index();
            // One player belongs to at most one member account. Only an admin sets this.
            $table->foreignId('player_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
