<?php

namespace App\Services\Bingo;

use App\Models\GameMatch;
use App\Models\MatchParticipant;

/** Tells whether one game completes a bingo challenge of config/bingo.php. */
final class BingoChallenges
{
    public function passes(string $challenge, MatchParticipant $game, GameMatch $match): bool
    {
        $test = config("bingo.challenges.{$challenge}.test");

        if (! is_array($test)) {
            return false;
        }

        $minutes = $match->game_duration / 60;

        if (($test['win'] ?? false) && ! $game->win) {
            return false;
        }

        if (isset($test['min_minutes']) && $minutes < $test['min_minutes']) {
            return false;
        }

        if (isset($test['max_minutes']) && $minutes >= $test['max_minutes']) {
            return false;
        }

        if (isset($test['queue']) && ! in_array($match->queue_id, $test['queue'], true)) {
            return false;
        }

        if (isset($test['stat'])) {
            $value = $this->stat($test['stat'], $game);

            if ($value === null || (isset($test['min']) && $value < $test['min']) || (isset($test['max']) && $value > $test['max'])) {
                return false;
            }
        }

        if (($test['friend'] ?? false) && ! $this->playedWithFriend($game, $match)) {
            return false;
        }

        if (($test['first_blood'] ?? false) && ! $this->tookFirstBlood($game, $match)) {
            return false;
        }

        if (isset($test['kill_share']) && $this->killShare($game, $match) < $test['kill_share']) {
            return false;
        }

        return true;
    }

    /** The number a stat name stands for, or null when the game has no data for it. */
    private function stat(string $name, MatchParticipant $game): ?float
    {
        return match ($name) {
            'kills' => $game->kills,
            'deaths' => $game->deaths,
            'assists' => $game->assists,
            'kda' => ($game->kills + $game->assists) / max($game->deaths, 1),
            'vision' => $game->vision_score,
            'damage' => $game->total_damage_dealt_to_champions,
            'gold' => $game->gold_earned,
            'objectives' => $game->damage_to_objectives,
            'penta' => $game->penta_kills,
            default => null,
        };
    }

    /** Another tracked player in the same team (a friend of the group, not another account of the same member). */
    private function playedWithFriend(MatchParticipant $game, GameMatch $match): bool
    {
        return $match->participants->contains(fn (MatchParticipant $other) => $other->team_id === $game->team_id
            && $other->player_id !== null
            && $other->player_id !== $game->player_id
            && $other->id !== $game->id);
    }

    /** The first kill of the game, by a champion, was made by this player. Needs the stored timeline. */
    private function tookFirstBlood(MatchParticipant $game, GameMatch $match): bool
    {
        $events = $match->timeline_events;
        $index = array_search($game->puuid, $events['players'] ?? [], true);
        $first = collect($events['kills'] ?? [])->first(fn (array $kill) => ($kill[1] ?? 0) > 0);

        return $index !== false && $first !== null && $first[1] === $index + 1;
    }

    /** Kills and assists of the player as a share of the kills of the team. */
    private function killShare(MatchParticipant $game, GameMatch $match): float
    {
        $team = $match->participants->where('team_id', $game->team_id)->sum('kills');

        return $team > 0 ? ($game->kills + $game->assists) / $team : 0.0;
    }
}
