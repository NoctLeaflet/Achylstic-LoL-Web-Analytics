<?php

namespace App\Services\Learn;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;

/**
 * "Di grup kita": which of the friends play a champion, with their record on it.
 * Remakes do not count; every game mode does.
 */
final class ChampionGroup
{
    /**
     * @return list<array{player: Player, games: int, winrate: int, kda: float}> most games first
     */
    public function players(int $championId): array
    {
        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.champion_id', $championId)
            ->whereNotNull('match_participants.player_id')
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->groupBy('match_participants.player_id')
            ->selectRaw('
                match_participants.player_id as player_id,
                COUNT(*) as games,
                SUM(match_participants.win) as wins,
                SUM(match_participants.kills) as kills,
                SUM(match_participants.deaths) as deaths,
                SUM(match_participants.assists) as assists
            ')
            ->orderByDesc('games')
            ->toBase()
            ->get();

        $players = Player::query()->whereIn('id', $rows->pluck('player_id'))->get()->keyBy('id');

        return $rows
            ->filter(fn ($row) => $players->has((int) $row->player_id))
            ->map(fn ($row) => [
                'player' => $players[(int) $row->player_id],
                'games' => (int) $row->games,
                'winrate' => (int) round((int) $row->wins / (int) $row->games * 100),
                'kda' => round(((int) $row->kills + (int) $row->assists) / max((int) $row->deaths, 1), 1),
            ])
            ->values()
            ->all();
    }
}
