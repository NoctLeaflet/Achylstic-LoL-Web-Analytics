<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\MatchParticipant;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;

/**
 * What the games of one champion say beyond runes and spells: the order the
 * items are bought in (from the match timeline), how the lane opponents went,
 * and how the members compare.
 *
 * Every $games collection holds our members' participant rows of the champion,
 * with the queue_id and game_duration of their match. ARAM starts with more gold
 * and no lanes, so it only counts for item order when the visitor asks for ARAM.
 */
final class BuildInsights
{
    /** Purchases up to this second are the starting purchase. */
    private const START_SECONDS = 100;

    /**
     * The support quest starts as World Atlas, which the timeline does not report
     * as a purchase; any of its later forms in the final inventory gives it away.
     */
    private const WORLD_ATLAS = 3865;

    private const SUPPORT_QUEST_ITEMS = [3865, 3866, 3867, 3869, 3870, 3871, 3876, 3877];

    public const OPTIONS_SHOWN = 3;

    public const LATE_ITEMS_SHOWN = 6;

    /** A lane opponent needs this many meetings to be listed. */
    public const MIN_MET = 3;

    /** A member needs this many games before a number of theirs can be the best. */
    public const MIN_GAMES_FOR_BEST = 3;

    /** @var array<int, array{name: string, skip: bool}>|null */
    private ?array $catalogue = null;

    /** @var array<int, array{gold: int, boots: bool, finished: bool}>|null */
    private ?array $tiers = null;

    /** @var array<int, array{start: array<string, mixed>|null, boots: array<string, mixed>|null, core: list<array<string, mixed>>}> by participant id */
    private array $parsed = [];

    public function __construct(private readonly DataDragonService $ddragon) {}

    /**
     * The finished items bought most over any set of games, with their winrate.
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return list<array<string, mixed>>
     */
    public function favouriteItems(Collection $games, ?MatchQueue $queue, int $shown): array
    {
        return $this->options($this->orders($games, $queue)->map(fn (array $o) => $o['core']), $shown);
    }

    /**
     * @param  Collection<int, MatchParticipant>  $games
     * @return array{games: int, steps: list<array<string, mixed>>, start: list<array<string, mixed>>, boots: list<array<string, mixed>>, first: list<array<string, mixed>>, later: list<array<string, mixed>>}
     */
    public function itemPath(Collection $games, ?MatchQueue $queue): array
    {
        $orders = $this->orders($games, $queue);
        $start = $this->options($orders->map(fn (array $o) => $o['start'] === null ? [] : [$o['start']]));
        $boots = $this->options($orders->map(fn (array $o) => $o['boots'] === null ? [] : [$o['boots']]));
        $first = $this->options($orders->map(fn (array $o) => array_slice($o['core'], 0, 1)));
        $later = $this->options($orders->map(fn (array $o) => array_slice($o['core'], 1)), self::LATE_ITEMS_SHOWN);

        // The usual path: the favourite at every step, in the order they are usually reached.
        $steps = array_values(array_filter([$boots[0] ?? null, $first[0] ?? null]));
        $taken = array_column($steps, 'id');

        foreach ([1, 2] as $position) {
            $next = $this->options($orders->map(fn (array $o) => array_values(array_filter(
                array_slice($o['core'], $position, 1),
                fn (array $item) => ! in_array($item['id'], $taken, true),
            ))), 1)[0] ?? null;

            if ($next !== null) {
                $steps[] = $next;
                $taken[] = $next['id'];
            }
        }

        usort($steps, fn (array $a, array $b) => $a['minute'] <=> $b['minute']);

        return [
            'games' => $orders->count(),
            'steps' => array_merge(array_slice($start, 0, 1), $steps),
            'start' => $start,
            'boots' => $boots,
            'first' => $first,
            'later' => $later,
        ];
    }

    /**
     * The champions met in the same lane: those mostly beaten and those mostly lost to.
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return array{prey: list<array<string, mixed>>, nemesis: list<array<string, mixed>>}
     */
    public function matchups(Collection $games): array
    {
        $lanes = $games->filter(fn (MatchParticipant $p) => isset(Lanes::LABELS[$p->team_position]));
        $others = MatchParticipant::query()
            ->whereIn('match_id', $lanes->pluck('match_id')->unique())
            ->get(['match_id', 'team_id', 'team_position', 'champion_id', 'champion_name'])
            ->groupBy('match_id');

        $met = $lanes
            ->map(function (MatchParticipant $own) use ($others) {
                $opponent = $others->get($own->match_id)?->first(fn (MatchParticipant $p) => $p->team_id !== $own->team_id && $p->team_position === $own->team_position);

                return $opponent === null ? null : ['id' => (int) $opponent->champion_id, 'name' => (string) $opponent->champion_name, 'win' => (bool) $own->win];
            })
            ->filter()
            ->groupBy('id')
            ->filter(fn (Collection $rows) => $rows->count() >= self::MIN_MET)
            ->map(fn (Collection $rows) => [
                'id' => $rows->first()['id'],
                'name' => $rows->first()['name'],
                'games' => $rows->count(),
                'wins' => $rows->where('win', true)->count(),
                'winrate' => (int) round($rows->where('win', true)->count() / $rows->count() * 100),
            ]);

        // Ordered by how many more games went one way than the other.
        $side = fn (int $sign) => $met
            ->filter(fn (array $m) => $sign * (2 * $m['wins'] - $m['games']) > 0)
            ->sort(fn (array $a, array $b) => [$sign * (2 * $b['wins'] - $b['games']), $b['games'], $a['name']] <=> [$sign * (2 * $a['wins'] - $a['games']), $a['games'], $b['name']])
            ->take(self::OPTIONS_SHOWN)
            ->values()
            ->all();

        return ['prey' => $side(1), 'nemesis' => $side(-1)];
    }

    /**
     * Every member who played the champion, most games first, with who is best at what.
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return list<array<string, mixed>>
     */
    public function members(Collection $games, ?MatchQueue $queue): array
    {
        $rows = $games->groupBy('player_id')
            ->map(function (Collection $own) use ($queue) {
                $minutes = max($own->sum('game_duration') / 60, 1);

                return [
                    'player' => $own->first()->player,
                    'games' => $own->count(),
                    'winrate' => (int) round($own->where('win', true)->count() / $own->count() * 100),
                    'kda' => round(($own->sum('kills') + $own->sum('assists')) / max((int) $own->sum('deaths'), 1), 2),
                    'cs' => round(($own->sum('total_minions_killed') + $own->sum('neutral_minions_killed')) / $minutes, 1),
                    'damage' => (int) round($own->sum('total_damage_dealt_to_champions') / $minutes),
                    'item' => $this->options($this->orders($own, $queue)->map(fn (array $o) => array_slice($o['core'], 0, 1)), 1)[0] ?? null,
                ];
            })
            ->sort(fn (array $a, array $b) => [$b['games'], $a['player']->name] <=> [$a['games'], $b['player']->name])
            ->values();

        $ranked = $rows->filter(fn (array $row) => $row['games'] >= self::MIN_GAMES_FOR_BEST);
        $best = [];

        // Being "the best" needs someone to be compared with.
        if ($ranked->count() > 1) {
            foreach (['games', 'winrate', 'kda', 'cs', 'damage'] as $key) {
                $best[$key] = $ranked->max($key);
            }
        }

        return $rows
            ->map(fn (array $row) => $row + ['best' => $row['games'] >= self::MIN_GAMES_FOR_BEST ? array_keys(array_filter($best, fn ($value, string $key) => $row[$key] == $value, ARRAY_FILTER_USE_BOTH)) : []])
            ->all();
    }

    /**
     * Per game with a timeline: the starting item, the boots and the finished items in buying order.
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return Collection<int, array{start: array<string, mixed>|null, boots: array<string, mixed>|null, core: list<array{id: int, seconds: int, win: bool}>}>
     */
    private function orders(Collection $games, ?MatchQueue $queue): Collection
    {
        $tiers = $this->tiers ??= $this->ddragon->itemTiers();
        $aram = [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()];
        $asked = $queue !== null && in_array($queue->queueId(), $aram, true);

        if ($tiers === []) {
            return collect();
        }

        return $games
            ->filter(fn (MatchParticipant $p) => ! empty($p->item_purchases) && ($asked || ! in_array((int) $p->queue_id, $aram, true)))
            ->map(fn (MatchParticipant $p) => $this->parsed[$p->id] ??= $this->order($p, $tiers))
            ->values();
    }

    /**
     * @param  array<int, array{gold: int, boots: bool, finished: bool}>  $tiers
     * @return array{start: array<string, mixed>|null, boots: array<string, mixed>|null, core: list<array<string, mixed>>}
     */
    private function order(MatchParticipant $p, array $tiers): array
    {
        $catalogue = $this->catalogue();
        $start = $boots = null;
        $core = [];

        foreach ($p->item_purchases as [$seconds, $id]) {
            $tier = $tiers[$id] ?? null;

            if ($tier === null || ($catalogue[$id]['skip'] ?? false)) {
                continue;
            }

            $item = ['id' => (int) $id, 'seconds' => (int) $seconds, 'win' => (bool) $p->win];

            // The dearest thing of the first purchase, e.g. Doran's Blade rather than a component beside it.
            if ($seconds <= self::START_SECONDS && ($start === null || $tier['gold'] > $tiers[$start['id']]['gold'])) {
                $start = $item;
            } elseif ($tier['boots']) {
                $boots ??= $item;
            } elseif ($tier['finished']) {
                $core[$id] ??= $item;
            }
        }

        if (array_intersect(self::SUPPORT_QUEST_ITEMS, array_map('intval', $p->items ?? [])) !== []) {
            $start = ['id' => self::WORLD_ATLAS, 'seconds' => 0, 'win' => (bool) $p->win];
        }

        return ['start' => $start, 'boots' => $boots, 'core' => array_values($core)];
    }

    /**
     * The items chosen most at one step, with the winrate of those games and the usual minute.
     *
     * @param  Collection<int, list<array{id: int, seconds: int, win: bool}>>  $perGame
     * @return list<array{id: int, name: string, icon: string|null, games: int, winrate: int, minute: int}>
     */
    private function options(Collection $perGame, int $shown = self::OPTIONS_SHOWN): array
    {
        $catalogue = $this->catalogue();
        $stats = [];

        foreach ($perGame as $items) {
            foreach ($items as $item) {
                $stats[$item['id']]['games'] = ($stats[$item['id']]['games'] ?? 0) + 1;
                $stats[$item['id']]['wins'] = ($stats[$item['id']]['wins'] ?? 0) + ($item['win'] ? 1 : 0);
                $stats[$item['id']]['seconds'] = ($stats[$item['id']]['seconds'] ?? 0) + $item['seconds'];
            }
        }

        return collect($stats)
            ->map(fn (array $s, int $id) => [
                'id' => $id,
                'name' => $catalogue[$id]['name'] ?? "Item {$id}",
                'games' => $s['games'],
                'winrate' => (int) round($s['wins'] / $s['games'] * 100),
                'minute' => max(1, (int) round($s['seconds'] / $s['games'] / 60)),
            ])
            ->sort(fn (array $a, array $b) => [$b['games'], $b['winrate'], $a['name']] <=> [$a['games'], $a['winrate'], $b['name']])
            ->take($shown)
            ->map(fn (array $item) => $item + ['icon' => $this->ddragon->itemIcon($item['id'])])
            ->values()
            ->all();
    }

    /** @return array<int, array{name: string, skip: bool}> */
    private function catalogue(): array
    {
        return $this->catalogue ??= $this->ddragon->items();
    }
}
