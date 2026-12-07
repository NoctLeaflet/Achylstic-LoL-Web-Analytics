<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a member bought. Free defaults and weekly titles are not stored here.
        Schema::create('member_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            // title | frame
            $table->string('kind', 8);
            $table->string('item', 40);
            $table->unsignedBigInteger('price');
            $table->timestamps();

            $table->unique(['member_id', 'kind', 'item']);
        });

        Schema::table('members', function (Blueprint $table) {
            // The equipped title and frame; null means the free default.
            $table->string('title_key', 40)->nullable();
            $table->string('frame_key', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['title_key', 'frame_key']);
        });

        Schema::dropIfExists('member_items');
    }
};
