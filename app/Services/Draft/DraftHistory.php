<?php

namespace App\Services\Draft;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Services\Stats\Lanes;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The stored games Tim Building learns from: ARAM and remakes are left out. */
final class DraftHistory
{
    /**
     * Games of the friends.
     *
     * @param  list<int>  $playerIds
     * @return Collection<int, object>
     */
    public function games(array $playerIds): Collection
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $playerIds)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->whereNotIn('matches.queue_id', $this->aramQueues())
            ->toBase()
            ->get([
                'match_participants.id', 'match_participants.match_id', 'match_participants.player_id',
                'match_participants.team_position', 'match_participants.win',
                'match_participants.champion_id', 'match_participants.champion_name',
            ]);
    }

    /**
     * The most played champions of every lane, over all ten players of every stored game.
     *
     * @return array<string, list<array{id: int, name: string}>> lane => champions, most played first
     */
    public function popular(): array
    {
        $rows = $this->matches('p')
            ->whereIn('p.team_position', array_keys(Lanes::LABELS))
            ->groupBy('p.team_position', 'p.champion_id')
            ->selectRaw('p.team_position as lane, p.champion_id, MAX(p.champion_name) as champion_name, COUNT(*) as games')
            ->orderByDesc('games')
            ->orderBy('p.champion_id')
            ->get()
            ->groupBy('lane');

        return array_map(
            fn (string $lane) => $rows->get($lane, collect())->map(fn ($row) => ['id' => (int) $row->champion_id, 'name' => $row->champion_name])->all(),
            array_combine(array_keys(Lanes::LABELS), array_keys(Lanes::LABELS)),
        );
    }

    /**
     * Enemy champions met in games of the given friends: one row per game, team,
     * own champion and enemy champion.
     *
     * @param  list<int>  $playerIds
     * @param  list<int>|null  $ownChampions  only games in which a friend played one of these
     * @return Collection<int, object>
     */
    public function enemies(array $playerIds, ?array $ownChampions = null): Collection
    {
        return $this->matches('a')
            ->join('match_participants as b', fn ($join) => $join->on('a.match_id', '=', 'b.match_id')->on('a.team_id', '<>', 'b.team_id'))
            ->whereIn('a.player_id', $playerIds)
            ->when($ownChampions !== null, fn (Builder $query) => $query->whereIn('a.champion_id', $ownChampions))
            ->get(['a.match_id', 'a.team_id', 'a.win', 'a.champion_id as own_id', 'a.champion_name as own_name', 'b.champion_id', 'b.champion_name']);
    }

    /**
     * Games in which two of the champions were on one team with at least one friend.
     *
     * @param  list<int>  $champions
     * @return Collection<int, object>
     */
    public function together(array $champions): Collection
    {
        return $this->matches('a')
            ->join('match_participants as b', fn ($join) => $join->on('a.match_id', '=', 'b.match_id')->on('a.team_id', '=', 'b.team_id'))
            ->whereIn('a.champion_id', $champions)
            ->whereIn('b.champion_id', $champions)
            ->whereColumn('a.champion_id', '<', 'b.champion_id')
            ->where(fn (Builder $query) => $query->whereNotNull('a.player_id')->orWhereNotNull('b.player_id'))
            ->get(['a.match_id', 'a.team_id', 'a.win', 'a.champion_id as first_id', 'a.champion_name as first_name', 'b.champion_id as second_id', 'b.champion_name as second_name']);
    }

    private function matches(string $alias): Builder
    {
        return DB::table("match_participants as {$alias}")
            ->join('matches as m', 'm.id', '=', "{$alias}.match_id")
            ->where('m.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->whereNotIn('m.queue_id', $this->aramQueues());
    }

    /** @return list<int> */
    private function aramQueues(): array
    {
        return [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()];
    }
}
