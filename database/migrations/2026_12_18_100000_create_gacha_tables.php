<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a member owns: profile icons (Data Dragon id) and banners ("File:skinNumber").
        Schema::create('member_collectibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('ref', 40);
            $table->string('name', 80)->nullable();
            $table->timestamp('obtained_at')->nullable();

            $table->unique(['member_id', 'kind', 'ref']);
        });

        // Every pull, one row per result, so the history and the ledger can be explained.
        Schema::create('gacha_pulls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('batch', 40);
            $table->string('kind', 10);
            $table->string('ref', 40);
            $table->string('name', 80)->nullable();
            $table->string('rarity', 12);
            $table->boolean('is_new')->default(false);
            $table->unsignedInteger('refund')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index(['member_id', 'id']);
        });

        Schema::table('members', function (Blueprint $table) {
            // "File:skinNumber" of the banner shown on the profile; null = the default gradient.
            $table->string('banner_ref', 40)->nullable();
            // Pulls since the last legendary result, and all pulls ever (for the pity rule and the stats).
            $table->unsignedInteger('gacha_pity')->default(0);
            $table->unsignedInteger('gacha_total')->default(0);
        });

        // Members who already chose a profile icon keep it; champion tiles are no longer an icon.
        DB::table('members')->where('avatar_type', 'icon')->whereNotNull('avatar_ref')->get(['id', 'avatar_ref'])->each(function ($member) {
            DB::table('member_collectibles')->insertOrIgnore([
                'member_id' => $member->id, 'kind' => 'icon', 'ref' => $member->avatar_ref, 'name' => null, 'obtained_at' => now(),
            ]);
        });

        DB::table('members')->where('avatar_type', 'champion')->update(['avatar_type' => null, 'avatar_ref' => null]);
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['banner_ref', 'gacha_pity', 'gacha_total']);
        });

        Schema::dropIfExists('gacha_pulls');
        Schema::dropIfExists('member_collectibles');
    }
};
