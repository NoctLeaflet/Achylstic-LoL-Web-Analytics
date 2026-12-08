<?php

namespace App\Services\Betting;

use App\Models\GameMatch;
use App\Models\MatchParticipant;

/**
 * The system's odds for a running game, from the recent winrate of the friends in it. The member
 * always plays against the system, so other bets never change what a bet pays.
 */
final class Odds
{
    /**
     * Chance that the allies' team wins.
     *
     * @param  list<int>  $allies  player ids of the friends on one team
     * @param  list<int>  $rivals  player ids of the friends on the other team
     */
    public function chance(array $allies, array $rivals = []): float
    {
        $ally = $this->average($allies);

        if ($rivals === []) {
            return $ally;
        }

        // Friends against friends: compare the two sides with each other.
        return $ally / ($ally + $this->average($rivals));
    }

    /** What one coin pays back for an outcome with this chance, house margin included. */
    public static function price(float $chance): float
    {
        $config = config('betting.odds');
        $price = (1 - $config['margin']) / max($chance, 0.01);

        return round(min($config['max'], max($config['min'], $price)), 2);
    }

    /** @param  list<int>  $playerIds */
    private function average(array $playerIds): float
    {
        return $playerIds === [] ? 0.5 : array_sum(array_map(fn (int $id) => $this->winRate($id), $playerIds)) / count($playerIds);
    }

    /** Recent winrate, pulled towards 50% so that a handful of games does not give extreme odds. */
    private function winRate(int $playerId): float
    {
        $results = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $playerId)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->orderByDesc('matches.game_start_at')
            ->limit((int) config('betting.odds.recent_games'))
            ->pluck('match_participants.win');

        return ($results->filter()->count() + 5) / ($results->count() + 10);
    }
}
