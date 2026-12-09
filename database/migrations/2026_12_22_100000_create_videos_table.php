<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('video_id', 20)->unique();
            $table->string('title');
            $table->timestamp('published_at');
            // One of the keys of config/videos.php; null until the admin picks one.
            $table->string('topic', 30)->nullable();
            $table->boolean('hidden')->default(false);
            $table->timestamps();

            $table->index(['hidden', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
