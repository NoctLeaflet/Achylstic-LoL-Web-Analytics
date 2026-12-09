<?php

namespace App\Services\Youtube;

use App\Models\Video;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Copies the newest videos of the channel from its public feed (no API key). Only the title and the
 * date are refreshed for a video that is already stored, so the topic and the hidden flag an admin
 * set stay. A video that is still scheduled is not in the feed yet; it arrives once it is published.
 */
final class YoutubeFeed
{
    private const URL = 'https://www.youtube.com/feeds/videos.xml';

    /**
     * @return int how many videos are new
     *
     * @throws YoutubeFeedException
     */
    public function sync(): int
    {
        $channel = (string) config('videos.channel_id');

        if ($channel === '') {
            throw new YoutubeFeedException('YOUTUBE_CHANNEL_ID belum diisi.');
        }

        try {
            $response = Http::timeout(15)->retry(2, 500, throw: false)->get(self::URL, ['channel_id' => $channel]);
        } catch (Throwable $e) {
            throw new YoutubeFeedException('YouTube tidak bisa dihubungi: '.$e->getMessage());
        }

        if (! $response->successful()) {
            throw new YoutubeFeedException('YouTube menjawab dengan status '.$response->status().'.');
        }

        // Keep a broken feed from raising a PHP warning; it is reported below instead.
        $previous = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($response->body(), options: LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($feed === false) {
            throw new YoutubeFeedException('Isi feed YouTube tidak bisa dibaca.');
        }

        $new = 0;

        foreach ($feed->entry as $entry) {
            $id = (string) $entry->children('yt', true)->videoId;
            $published = (string) $entry->published;

            if ($id === '' || $published === '') {
                continue;
            }

            $video = Video::updateOrCreate(
                ['video_id' => $id],
                ['title' => self::cleanTitle((string) $entry->title), 'published_at' => Carbon::parse($published)],
            );
            $new += $video->wasRecentlyCreated ? 1 : 0;
        }

        return $new;
    }

    /** "Kapan Sih Kita Harus Recall? #leagueoflegends #claude" => "Kapan Sih Kita Harus Recall?" */
    public static function cleanTitle(string $title): string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/#[\p{L}\p{N}_]+/u', '', $title)));

        return $clean === '' ? trim($title) : $clean;
    }
}
