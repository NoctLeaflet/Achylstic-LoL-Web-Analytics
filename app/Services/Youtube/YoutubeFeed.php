<?php

namespace App\Services\Youtube;

use App\Models\Video;
use Carbon\Carbon;
use Illuminate\Support\Collection;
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
     * @return Collection<int, Video> the videos that are new
     *
     * @throws YoutubeFeedException
     */
    public function sync(): Collection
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

        $new = collect();

        foreach ($feed->entry as $entry) {
            $id = (string) $entry->children('yt', true)->videoId;
            $published = (string) $entry->published;

            if ($id === '' || $published === '') {
                continue;
            }

            $video = Video::firstOrNew(['video_id' => $id]);
            $isNew = ! $video->exists;
            $video->title = self::cleanTitle((string) $entry->title);
            $video->published_at = Carbon::parse($published);

            if ($isNew) {
                // A new video gets a guess from its title; the admin confirms or changes it.
                $video->topic = VideoTopics::guess($video->title);
                $video->topic_guessed = $video->topic !== null;
            }

            $video->save();

            if ($isNew) {
                $new->push($video);
            }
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
