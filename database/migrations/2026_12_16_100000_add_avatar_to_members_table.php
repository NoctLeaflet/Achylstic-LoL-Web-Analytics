<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // "icon" (a Data Dragon profile icon id) or "champion" (a "File:skinNumber" tile); null = the letter avatar.
            $table->string('avatar_type', 10)->nullable();
            $table->string('avatar_ref', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['avatar_type', 'avatar_ref']);
        });
    }
};
