<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A guide video (Short) of the channel, copied from its feed. The topic and the hidden flag are set by the admin. */
#[Fillable(['video_id', 'title', 'published_at', 'topic', 'topic_guessed', 'hidden', 'announced_at'])]
class Video extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'hidden' => 'boolean', 'topic_guessed' => 'boolean', 'announced_at' => 'datetime'];
    }

    /** @param  Builder<Video>  $query */
    public function scopeShown(Builder $query): void
    {
        $query->where('hidden', false);
    }

    /** A Short is tall, so the 4:3 picture is cropped to its middle by the page. */
    public function thumbnail(): string
    {
        return "https://i.ytimg.com/vi/{$this->video_id}/hqdefault.jpg";
    }

    public function watchUrl(): string
    {
        return "https://www.youtube.com/shorts/{$this->video_id}";
    }

    public function topicLabel(): ?string
    {
        return $this->topic === null ? null : (config("videos.topics.{$this->topic}.icon", '').' '.config("videos.topics.{$this->topic}.label", $this->topic));
    }
}
