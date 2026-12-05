<?php

namespace App\Services\Stats;

use App\Models\MatchParticipant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** MatchScore of friends' games, kept for good: stored matches never change, and scoring is the slow part. */
final class ParticipantScores
{
    /** Cache of participant row id => score. */
    private const KEY = 'formation.scores.v1';

    public function __construct(private readonly MatchScore $scores) {}

    /**
     * Scores of the given participant rows; only matches not seen before are scored.
     *
     * @param  Collection<int, object>  $rows  with "id" and "match_id"
     * @return array<int, int> participant row id => score
     */
    public function for(Collection $rows): array
    {
        $known = Cache::get(self::KEY, []);
        $missing = $rows->reject(fn ($row) => isset($known[$row->id]))->pluck('match_id')->unique();

        if ($missing->isEmpty()) {
            return $known;
        }

        $wanted = MatchParticipant::query()->whereNotNull('player_id')->whereIn('match_id', $missing)->pluck('id')->flip();

        foreach ($missing->chunk(200) as $matchIds) {
            foreach ($this->scores->forMatches($matchIds->values()->all()) as $participantId => $result) {
                if ($wanted->has($participantId)) {
                    $known[$participantId] = $result['score'];
                }
            }
        }

        Cache::forever(self::KEY, $known);

        return $known;
    }
}
