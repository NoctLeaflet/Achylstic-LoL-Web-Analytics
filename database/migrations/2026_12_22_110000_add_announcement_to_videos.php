<?php

use App\Models\Video;
use App\Services\Youtube\VideoTopics;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            // Set when the video was announced on Discord, so it is announced once.
            $table->timestamp('announced_at')->nullable()->after('hidden');
            // A topic guessed from the title that the admin has not confirmed yet.
            $table->boolean('topic_guessed')->default(false)->after('topic');
        });

        // Videos that were already stored are old news, and the ones without a topic get a guess.
        Video::query()->update(['announced_at' => now()]);

        Video::whereNull('topic')->get()->each(function (Video $video) {
            $topic = VideoTopics::guess($video->title);

            if ($topic !== null) {
                $video->forceFill(['topic' => $topic, 'topic_guessed' => true])->save();
            }
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['announced_at', 'topic_guessed']);
        });
    }
};
