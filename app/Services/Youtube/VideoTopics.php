<?php

namespace App\Services\Youtube;

/** Guesses the topic of a video from its title, with the keywords of config/videos.php. */
final class VideoTopics
{
    /** The first topic (in the order of the config) with a keyword in the title, or null when none fits. */
    public static function guess(string $title): ?string
    {
        $title = mb_strtolower($title);

        foreach ((array) config('videos.keywords') as $topic => $words) {
            foreach ((array) $words as $word) {
                if (str_contains($title, mb_strtolower((string) $word))) {
                    return (string) $topic;
                }
            }
        }

        return null;
    }
}
