<?php

namespace App\Console\Commands;

use App\Services\Youtube\YoutubeFeed;
use App\Services\Youtube\YoutubeFeedException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('videos:sync')]
#[Description('Copy the newest guide videos of the YouTube channel into the database')]
class SyncVideosCommand extends Command
{
    public function handle(YoutubeFeed $feed): int
    {
        try {
            $new = $feed->sync();
        } catch (YoutubeFeedException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Video baru: {$new}.");

        return self::SUCCESS;
    }
}
