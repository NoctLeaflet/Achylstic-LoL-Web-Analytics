<?php

namespace App\Services\Youtube;

use App\Models\Video;

/** Finds the guide videos that explain a term of Belajar > Panduan, by the words in their titles. */
final class RelatedVideos
{
    /** The most videos shown under one term. */
    private const PER_TERM = 2;

    /**
     * @param  list<string>  $terms  names of the terms, like "Freeze" or "Last hit"
     * @return array<string, list<Video>> only the terms that have a video, newest video first
     */
    public function forTerms(array $terms): array
    {
        $videos = Video::shown()->orderByDesc('published_at')->get();

        if ($videos->isEmpty()) {
            return [];
        }

        $related = [];

        foreach ($terms as $term) {
            $words = array_map('mb_strtolower', (array) config("videos.terms.{$term}", [$term]));

            $found = $videos->filter(function (Video $video) use ($words) {
                $title = mb_strtolower($video->title);

                return collect($words)->contains(fn (string $word) => $word !== '' && str_contains($title, $word));
            })->take(self::PER_TERM)->values()->all();

            if ($found !== []) {
                $related[$term] = $found;
            }
        }

        return $related;
    }
}
