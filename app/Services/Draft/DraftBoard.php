<?php

namespace App\Services\Draft;

use App\Models\Player;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\Lanes;
use App\Services\Stats\ParticipantScores;
use Illuminate\Support\Collection;

/**
 * "Tim Building": for three to five friends about to play, a lane for each, the
 * champions they play there, and (through DraftAdvisor) what the picks lack and
 * what to ban.
 *
 * A lane is worth to a player mostly how often they take it (60 points) and,
 * once they have ten games there, how well they do in it (40 points: half
 * winrate, half average score).
 */
final class DraftBoard
{
    public const POOL_SIZE = 5;

    private const SHARE_POINTS = 60;

    private const QUALITY_POINTS = 40;

    private const FULL_QUALITY_GAMES = 10;

    /** Games at 50% added to a winrate before it counts. */
    private const PRIOR_GAMES = 10;

    public function __construct(
        private readonly DraftHistory $history,
        private readonly DraftAdvisor $advisor,
        private readonly ParticipantScores $scores,
        private readonly DataDragonService $dragon,
    ) {}

    /**
     * @param  Collection<int, Player>  $players  the active players, keyed by id
     * @return array<string, mixed>|null null with fewer than three players
     */
    public function build(DraftSelection $selection, Collection $players): ?array
    {
        if (count($selection->players) < DraftSelection::MIN_PLAYERS) {
            return null;
        }

        $games = $this->history->games($selection->players);
        $byPlayer = $games->groupBy('player_id');
        $scores = $this->scores->for($games);
        $values = [];

        foreach ($selection->players as $id) {
            $values[$id] = $this->laneValues($byPlayer->get($id, collect()), $scores);
        }

        $lanes = $this->assign($selection, $values);
        $slots = [];

        foreach (array_keys(Lanes::LABELS) as $lane) {
            $id = array_search($lane, $lanes, true);
            $owner = $id === false ? $lane : $id;
            $champion = $selection->picks[$owner] ?? null;
            $slot = ['lane' => $lane, 'owner' => $owner, 'player' => null, 'champion' => $champion === null ? null : $this->champion($champion)];

            if ($id !== false) {
                $own = $byPlayer->get($id, collect());
                $inLane = $own->where('team_position', $lane);
                $slot['player'] = $players[$id];
                $slot['locked'] = isset($selection->roles[$id]);
                $slot['record'] = $this->record($inLane) + [
                    'score' => $inLane->isEmpty() ? null : (int) round((float) $inLane->avg(fn ($g) => $scores[$g->id] ?? 0)),
                ];
                $slot['otherLanes'] = $inLane->isEmpty() && $own->isNotEmpty();
                $slot['all'] = $this->champions($inLane->isEmpty() ? $own : $inLane);
                $slot['pool'] = $this->pool($slot['all'], $own, $champion);
            }

            $slots[$lane] = $slot;
        }

        return ['slots' => $slots] + $this->advisor->advise($selection, $slots);
    }

    /**
     * @param  Collection<int, object>  $games  of one player
     * @param  array<int, int>  $scores
     * @return array<string, float> lane => value
     */
    private function laneValues(Collection $games, array $scores): array
    {
        $inLanes = $games->filter(fn ($g) => isset(Lanes::LABELS[$g->team_position]));
        $total = max($inLanes->count(), 1);

        return $inLanes->groupBy('team_position')->map(function (Collection $lane) use ($total, $scores) {
            $count = $lane->count();
            $winrate = ($lane->where('win', true)->count() + self::PRIOR_GAMES / 2) / ($count + self::PRIOR_GAMES) * 100;
            $quality = ($winrate + (float) $lane->avg(fn ($g) => $scores[$g->id] ?? 0)) / 2;

            return self::SHARE_POINTS * $count / $total + self::QUALITY_POINTS * min($count / self::FULL_QUALITY_GAMES, 1) * $quality / 100;
        })->all();
    }

    /**
     * The lanes the visitor set, and for the others the dealing worth the most.
     *
     * @param  array<int, array<string, float>>  $values
     * @return array<int, string> player id => lane
     */
    private function assign(DraftSelection $selection, array $values): array
    {
        $open = array_values(array_diff($selection->players, array_keys($selection->roles)));
        $best = ['value' => -1.0, 'lanes' => []];

        $deal = function (int $index, array $lanes, float $value) use (&$deal, &$best, $open, $values) {
            if ($index === count($open)) {
                if ($value > $best['value']) {
                    $best = ['value' => $value, 'lanes' => $lanes];
                }

                return;
            }

            foreach (array_keys(Lanes::LABELS) as $lane) {
                if (! in_array($lane, $lanes, true)) {
                    $deal($index + 1, $lanes + [$open[$index] => $lane], $value + ($values[$open[$index]][$lane] ?? 0));
                }
            }
        };
        $deal(0, $selection->roles, 0.0);

        return $best['lanes'];
    }

    /**
     * Champions of some games, most played first.
     *
     * @param  Collection<int, object>  $games
     * @return list<array{id: int, name: string, games: int, wins: int, winrate: int|null}>
     */
    private function champions(Collection $games): array
    {
        return $games
            ->groupBy('champion_id')
            ->map(fn (Collection $picks) => [
                'id' => (int) $picks->first()->champion_id,
                'name' => $this->champion((int) $picks->first()->champion_id, $picks->first()->champion_name)['name'],
            ] + $this->record($picks))
            ->sortBy([['games', 'desc'], ['wins', 'desc'], ['id', 'asc']])
            ->values()
            ->all();
    }

    /**
     * The champions offered for a friend; a pick from outside the list is added in front.
     *
     * @param  list<array<string, mixed>>  $champions
     * @param  Collection<int, object>  $own
     * @return list<array<string, mixed>>
     */
    private function pool(array $champions, Collection $own, ?int $picked): array
    {
        $pool = array_slice($champions, 0, self::POOL_SIZE);

        if ($picked === null || in_array($picked, array_column($pool, 'id'), true)) {
            return $pool;
        }

        $games = $own->where('champion_id', $picked);
        array_unshift($pool, $this->champion($picked) + $this->record($games));

        return array_slice($pool, 0, self::POOL_SIZE);
    }

    /**
     * @param  Collection<int, object>  $games
     * @return array{games: int, wins: int, winrate: int|null}
     */
    private function record(Collection $games): array
    {
        $count = $games->count();
        $wins = $games->filter(fn ($g) => (bool) $g->win)->count();

        return ['games' => $count, 'wins' => $wins, 'winrate' => $count === 0 ? null : (int) round($wins / $count * 100)];
    }

    /** @return array{id: int, name: string} */
    private function champion(int $id, ?string $fallback = null): array
    {
        return ['id' => $id, 'name' => $this->dragon->championTraits()[$id]['name'] ?? $fallback ?? "#{$id}"];
    }
}
