<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            // An extra account (smurf) of a member: the member keeps one login, the main account stays members.player_id.
            $table->foreignId('owner_member_id')->nullable()->after('is_active')->constrained('members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_member_id');
        });
    }
};
