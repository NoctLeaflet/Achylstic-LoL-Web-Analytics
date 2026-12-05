<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which champions the group plays: games, winrate, KDA and usual lane per
 * champion over every active tracked player, who plays each champion most, and
 * the champion each player leans on. Remakes are ignored.
 *
 * KDA is (kills + assists) / max(deaths, 1) over the summed games of the champion.
 */
final class ChampionStats
{
    /** Winrate and KDA highlights need at least this many games, or one lucky game would win. */
    public const MIN_GAMES_FOR_HIGHLIGHT = 5;

    public const PLAYERS_SHOWN = 3;

    /** @var array<string, Collection<int, object>> */
    private array $rows = [];

    /**
     * @return list<array{champion_id: int, champion_name: string, lane: string|null, games: int, wins: int, winrate: int, kda: float, players: list<array{player: Player, games: int, winrate: int}>}>
     */
    public function forGroup(?MatchQueue $queue = null): array
    {
        $rows = $this->rows($queue);
        $players = $this->players($rows);

        return $rows->groupBy('champion_id')
            ->map(function (Collection $champion) use ($players) {
                $games = (int) $champion->sum('games');
                $wins = (int) $champion->sum('wins');
                $deaths = max((int) $champion->sum('deaths'), 1);

                return [
                    'champion_id' => (int) $champion->first()->champion_id,
                    'champion_name' => (string) $champion->first()->champion_name,
                    'lane' => $this->mainLane($champion),
                    'games' => $games,
                    'wins' => $wins,
                    'winrate' => (int) round($wins / $games * 100),
                    'kda' => round(((int) $champion->sum('kills') + (int) $champion->sum('assists')) / $deaths, 2),
                    'players' => $champion->groupBy('player_id')
                        ->map(fn (Collection $own, int $id) => $this->record($own) + ['player' => $players[$id]])
                        ->sort(fn (array $a, array $b) => [$b['games'], $a['player']->name] <=> [$a['games'], $b['player']->name])
                        ->take(self::PLAYERS_SHOWN)
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The champion every player picked most, the biggest number of games first.
     *
     * @return list<array{player: Player, champion_id: int, champion_name: string, games: int, winrate: int}>
     */
    public function favourites(?MatchQueue $queue = null): array
    {
        $rows = $this->rows($queue);
        $players = $this->players($rows);

        return $rows->groupBy('player_id')
            ->map(function (Collection $own, int $id) use ($players) {
                $favourite = $own->groupBy('champion_id')
                    ->map(fn (Collection $champion) => $this->record($champion) + [
                        'champion_id' => (int) $champion->first()->champion_id,
                        'champion_name' => (string) $champion->first()->champion_name,
                    ])
                    ->sort(fn (array $a, array $b) => [$b['games'], $b['winrate'], $a['champion_name']] <=> [$a['games'], $a['winrate'], $b['champion_name']])
                    ->first();

                return $favourite + ['player' => $players[$id]];
            })
            ->sort(fn (array $a, array $b) => [$b['games'], $a['player']->name] <=> [$a['games'], $b['player']->name])
            ->values()
            ->all();
    }

    /**
     * Totals per champion, player and lane.
     *
     * @return Collection<int, object>
     */
    private function rows(?MatchQueue $queue): Collection
    {
        return $this->rows[$queue?->value ?? 'all'] ??= MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->join('players', 'players.id', '=', 'match_participants.player_id')
            ->where('players.is_active', true)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->when($queue !== null, fn (Builder $query) => $query->where('matches.queue_id', $queue->queueId()))
            ->groupBy('match_participants.champion_id', 'match_participants.champion_name', 'match_participants.player_id', 'match_participants.team_position')
            ->selectRaw('
                match_participants.champion_id as champion_id,
                match_participants.champion_name as champion_name,
                match_participants.player_id as player_id,
                match_participants.team_position as team_position,
                COUNT(*) as games,
                SUM(match_participants.win) as wins,
                SUM(match_participants.kills) as kills,
                SUM(match_participants.deaths) as deaths,
                SUM(match_participants.assists) as assists
            ')
            ->toBase()
            ->get();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, Player>
     */
    private function players(Collection $rows): Collection
    {
        return Player::query()->whereIn('id', $rows->pluck('player_id')->unique())->get()->keyBy('id');
    }

    /**
     * The lane the champion is taken to most often; null when only seen in modes without lanes.
     *
     * @param  Collection<int, object>  $rows
     */
    private function mainLane(Collection $rows): ?string
    {
        return $rows
            ->filter(fn (object $row) => isset(Lanes::LABELS[$row->team_position]))
            ->groupBy('team_position')
            ->map(fn (Collection $lane) => (int) $lane->sum('games'))
            ->sortDesc()
            ->keys()
            ->first();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array{games: int, winrate: int}
     */
    private function record(Collection $rows): array
    {
        $games = (int) $rows->sum('games');

        return ['games' => $games, 'winrate' => (int) round((int) $rows->sum('wins') / $games * 100)];
    }
}
