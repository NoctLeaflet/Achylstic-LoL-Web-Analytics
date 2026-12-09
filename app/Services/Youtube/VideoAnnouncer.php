<?php

namespace App\Services\Youtube;

use App\Models\Video;
use App\Services\Discord\DiscordMessages;
use App\Services\Discord\DiscordNotifier;

/**
 * Tells Discord about a guide video that has just come out. A video is announced once (announced_at)
 * and only while it is still fresh, so the first sync after the table is created does not post the
 * whole back catalogue. When Discord does not accept the message the videos stay pending and the next
 * sync tries again.
 */
final class VideoAnnouncer
{
    /** A video older than this is never announced. */
    private const FRESH_DAYS = 3;

    public function __construct(private readonly DiscordNotifier $notifier, private readonly DiscordMessages $messages) {}

    /** @return int how many videos were announced */
    public function announce(): int
    {
        if (! $this->notifier->enabled()) {
            return 0;
        }

        $pending = Video::shown()->whereNull('announced_at')->get();

        if ($pending->isEmpty()) {
            return 0;
        }

        $fresh = $pending
            ->filter(fn (Video $video) => $video->published_at->gt(now()->subDays(self::FRESH_DAYS)))
            ->sortBy('published_at')
            ->take(DiscordNotifier::MAX_EMBEDS)
            ->values();

        if ($fresh->isNotEmpty() && ! $this->notifier->send($fresh->map(fn (Video $video) => $this->messages->video($video))->all())) {
            return 0;
        }

        Video::whereIn('id', $pending->modelKeys())->update(['announced_at' => now()]);

        return $fresh->count();
    }
}
