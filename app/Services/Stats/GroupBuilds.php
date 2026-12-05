<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The runes, items and skill order our own players use on a champion, with how
 * often they won with them. Only games of active tracked players count (never the
 * strangers in the same matches), remakes are ignored.
 *
 * The sample is small (the games of one friend group), so every number comes with
 * its game count and the page warns when it is thin.
 */
final class GroupBuilds
{
    /** Below this many games on a champion the numbers are just a first impression. */
    public const THIN_SAMPLE = 5;

    public const RUNE_PAGES_SHOWN = 3;

    public const SPELL_PAIRS_SHOWN = 3;

    /** The start page calls a champion's build a winning recipe from this many games. */
    public const RECIPE_MIN_GAMES = 8;

    public const RECIPES_SHOWN = 3;

    public const FAVOURITES_SHOWN = 5;

    /** A member needs this many games on a champion to be called its best player. */
    private const EXPERT_MIN_GAMES = 3;

    /** What the start page reads; the per-minute timeline numbers are too heavy to load for every game. */
    private const OVERVIEW_COLUMNS = [
        'match_participants.id', 'match_participants.match_id', 'match_participants.player_id', 'match_participants.champion_id',
        'match_participants.champion_name', 'match_participants.team_position', 'match_participants.win', 'match_participants.items',
        'match_participants.item_purchases', 'match_participants.perks', 'match_participants.summoner_spells',
        'matches.queue_id', 'matches.game_start_at',
    ];

    /** A member only counts as a top player of a champion with more games than this. */
    public const TOP_PLAYER_MIN_GAMES = 5;

    public function __construct(
        private readonly DataDragonService $ddragon,
        private readonly ParticipantBuild $builds,
        private readonly BuildInsights $insights,
    ) {}

    /**
     * Champions the members played, most played first.
     *
     * @return list<array{champion_id: int, name: string, games: int, wins: int, winrate: int}>
     */
    public function champions(?MatchQueue $queue = null, ?Player $player = null): array
    {
        return $this->games(null, $queue, $player)
            ->groupBy('champion_id')
            ->map(fn (Collection $rows) => [
                'champion_id' => (int) $rows->first()->champion_id,
                'name' => (string) $rows->first()->champion_name,
                'games' => $rows->count(),
                'wins' => $rows->where('win', true)->count(),
                'winrate' => (int) round($rows->where('win', true)->count() / $rows->count() * 100),
            ])
            ->sort(fn (array $a, array $b) => [$b['games'], $a['name']] <=> [$a['games'], $b['name']])
            ->values()
            ->all();
    }

    /**
     * The start page: every champion with its usual keystone, item path and
     * spells, the best winning recipes, and the group's favourite items and keystones.
     *
     * @return array{champions: list<array<string, mixed>>, recipes: list<array<string, mixed>>, items: list<array<string, mixed>>, keystones: list<array<string, mixed>>}
     */
    public function overview(?MatchQueue $queue = null, ?Player $player = null): array
    {
        $games = $this->games(null, $queue, $player, self::OVERVIEW_COLUMNS);
        $runes = $this->runeIndex();

        $champions = $games->groupBy('champion_id')
            ->map(function (Collection $rows) use ($queue, $runes) {
                $wins = $rows->where('win', true)->count();
                $keystone = $rows->map(fn (MatchParticipant $p) => $this->keystone($p))->filter()->countBy()->sortDesc()->keys()->first();

                return [
                    'champion_id' => (int) $rows->first()->champion_id,
                    'name' => (string) $rows->first()->champion_name,
                    'lane' => $this->mainLane($rows),
                    'games' => $rows->count(),
                    'wins' => $wins,
                    'winrate' => (int) round($wins / $rows->count() * 100),
                    'last_played' => (string) $rows->max('game_start_at'),
                    'keystone' => $runes[$keystone] ?? null,
                    'rows' => $rows,
                    'queue' => $queue,
                ];
            })
            ->sort(fn (array $a, array $b) => [$b['games'], $a['name']] <=> [$a['games'], $b['name']])
            ->values();

        $champions = $champions->map(function (array $champion) {
            $rows = $champion['rows'];
            $item = [
                'steps' => $this->insights->itemPath($rows, $champion['queue'])['steps'],
                'spells' => $this->spells($rows)[0]['spells'] ?? [],
                'expert' => $this->expert($rows),
            ];
            unset($champion['rows'], $champion['queue']);

            return $champion + $item;
        });

        $keystones = $games
            ->groupBy(fn (MatchParticipant $p) => $this->keystone($p) ?? 0)
            ->filter(fn (Collection $rows, int $id) => isset($runes[$id]))
            ->map(fn (Collection $rows, int $id) => $runes[$id] + [
                'games' => $rows->count(),
                'winrate' => (int) round($rows->where('win', true)->count() / $rows->count() * 100),
            ])
            ->sort(fn (array $a, array $b) => [$b['games'], $a['name']] <=> [$a['games'], $b['name']])
            ->take(self::FAVOURITES_SHOWN)
            ->values()
            ->all();

        return [
            'champions' => $champions->all(),
            'recipes' => $champions
                ->filter(fn (array $c) => $c['games'] >= self::RECIPE_MIN_GAMES && $c['winrate'] > 50)
                ->sort(fn (array $a, array $b) => [$b['winrate'], $b['games'], $a['name']] <=> [$a['winrate'], $a['games'], $b['name']])
                ->take(self::RECIPES_SHOWN)
                ->values()
                ->all(),
            'items' => $this->insights->favouriteItems($games, $queue, self::FAVOURITES_SHOWN),
            'keystones' => $keystones,
        ];
    }

    /**
     * Who does best with the champion: the best winrate among those with a few games, otherwise whoever played it most.
     *
     * @param  Collection<int, MatchParticipant>  $games
     */
    private function expert(Collection $games): Player
    {
        return $games->groupBy('player_id')
            ->map(fn (Collection $rows) => [
                'player' => $rows->first()->player,
                'enough' => $rows->count() >= self::EXPERT_MIN_GAMES,
                'winrate' => $rows->where('win', true)->count() / $rows->count(),
                'games' => $rows->count(),
            ])
            ->sort(fn (array $a, array $b) => [$b['enough'], $b['enough'] ? $b['winrate'] : $b['games'], $b['games']] <=> [$a['enough'], $a['enough'] ? $a['winrate'] : $a['games'], $a['games']])
            ->first()['player'];
    }

    /** @param  Collection<int, MatchParticipant>  $games */
    private function mainLane(Collection $games): ?string
    {
        return $games->filter(fn (MatchParticipant $p) => isset(Lanes::LABELS[$p->team_position]))->countBy('team_position')->sortDesc()->keys()->first();
    }

    private function keystone(MatchParticipant $participant): ?int
    {
        return isset($participant->perks['styles'][0]['selections'][0]['perk'])
            ? (int) $participant->perks['styles'][0]['selections'][0]['perk']
            : null;
    }

    /** @return array<int, array{name: string, icon: string}> every rune by id */
    private function runeIndex(): array
    {
        $runes = [];

        foreach ($this->ddragon->runeTrees() as $tree) {
            foreach ($tree['slots'] as $slot) {
                foreach ($slot as $rune) {
                    $runes[$rune['id']] = ['name' => $rune['name'], 'icon' => $this->ddragon->perkImage($rune['icon'])];
                }
            }
        }

        return $runes;
    }

    /**
     * "members" compares everyone who played it in this mode, whichever member is chosen.
     *
     * @return array<string, mixed>|null
     */
    public function forChampion(int $championId, ?MatchQueue $queue = null, ?Player $player = null): ?array
    {
        $games = $this->games($championId, $queue, $player);

        if ($games->isEmpty()) {
            return null;
        }

        $wins = $games->where('win', true)->count();
        $everyone = $player === null ? $games : $this->games($championId, $queue, null);
        $minutes = max($games->sum('game_duration') / 60, 1);

        return [
            'champion_id' => $championId,
            'name' => (string) $games->first()->champion_name,
            'games' => $games->count(),
            'wins' => $wins,
            'winrate' => (int) round($wins / $games->count() * 100),
            'kda' => round(($games->sum('kills') + $games->sum('assists')) / max((int) $games->sum('deaths'), 1), 2),
            'cs_per_minute' => round(($games->sum('total_minions_killed') + $games->sum('neutral_minions_killed')) / $minutes, 1),
            'damage_per_minute' => (int) round($games->sum('total_damage_dealt_to_champions') / $minutes),
            'lane' => $this->mainLane($games),
            'thin' => $games->count() < self::THIN_SAMPLE,
            'rune_pages' => $this->runePages($games),
            'path' => $this->insights->itemPath($games, $queue),
            'matchups' => $this->insights->matchups($games),
            'members' => $this->insights->members($everyone, $queue),
            'skills' => $this->skillPriority($games),
            'skill_table' => $this->skillTable($games, $championId),
            'spells' => $this->spells($games),
            // Top players: only members with more than TOP_PLAYER_MIN_GAMES games, best winrate first, then the most games.
            'players' => $games->groupBy('player_id')
                ->filter(fn (Collection $rows) => $rows->count() > self::TOP_PLAYER_MIN_GAMES)
                ->map(fn (Collection $rows) => [
                    'player' => $rows->first()->player,
                    'games' => $rows->count(),
                    'winrate' => (int) round($rows->where('win', true)->count() / $rows->count() * 100),
                ])
                ->sort(fn (array $a, array $b) => [$b['winrate'], $b['games'], $a['player']->name] <=> [$a['winrate'], $a['games'], $b['player']->name])
                ->values()
                ->all(),
        ];
    }

    /**
     * The summoner spell pairs used most on the champion (Flash + Ignite), with the winrate of each pair.
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return list<array{spells: list<array{name: string, icon: string|null}>, games: int, winrate: int}>
     */
    private function spells(Collection $games): array
    {
        return $games
            ->filter(fn (MatchParticipant $p) => count($p->summoner_spells ?? []) === 2)
            ->groupBy(function (MatchParticipant $p) {
                $pair = array_map('intval', $p->summoner_spells);
                sort($pair);

                return implode('-', $pair);
            })
            ->map(fn (Collection $rows, string $key) => [
                'spells' => array_map(fn (string $id) => [
                    'name' => $this->ddragon->summonerSpells()[(int) $id]['name'] ?? "Spell {$id}",
                    'icon' => $this->ddragon->spellIcon((int) $id),
                ], explode('-', $key)),
                'games' => $rows->count(),
                'winrate' => (int) round($rows->where('win', true)->count() / $rows->count() * 100),
            ])
            ->sort(fn (array $a, array $b) => [$b['games'], $b['winrate']] <=> [$a['games'], $a['winrate']])
            ->take(self::SPELL_PAIRS_SHOWN)
            ->values()
            ->all();
    }

    /**
     * The skill order as a level-by-level table. Per level the skill most players took is looked up,
     * and the game that follows that pattern most closely is shown (a real order, not a mix of several).
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return array{grid: array<string, list<int>>, priority: list<string>, levels: int, games: int, abilities: list<array{name: string, icon: string|null}>}|null
     */
    private function skillTable(Collection $games, int $championId): ?array
    {
        $withOrder = $games->filter(fn (MatchParticipant $p) => ! empty($p->skill_order))->values();

        if ($withOrder->isEmpty()) {
            return null;
        }

        $modal = [];
        foreach (range(0, 17) as $level) {
            $modal[$level] = $withOrder->map(fn (MatchParticipant $p) => $p->skill_order[$level] ?? null)->filter()->countBy()->sortDesc()->keys()->first();
        }

        $representative = $withOrder
            ->sortByDesc(fn (MatchParticipant $p) => count(array_filter(range(0, 17), fn (int $level) => ($p->skill_order[$level] ?? null) === $modal[$level])))
            ->first();
        $skills = $this->builds->build($representative)['skills'];

        return $skills + ['games' => $withOrder->count(), 'abilities' => $this->ddragon->championAbilities($championId)];
    }

    /**
     * @param  list<string>  $columns
     * @return Collection<int, MatchParticipant>
     */
    private function games(?int $championId, ?MatchQueue $queue, ?Player $player, array $columns = ['match_participants.*', 'matches.queue_id', 'matches.game_duration']): Collection
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->join('players', 'players.id', '=', 'match_participants.player_id')
            ->where('players.is_active', true)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->when($championId !== null, fn (Builder $q) => $q->where('match_participants.champion_id', $championId))
            ->when($queue !== null, fn (Builder $q) => $q->where('matches.queue_id', $queue->queueId()))
            ->when($player !== null, fn (Builder $q) => $q->where('match_participants.player_id', $player->id))
            ->select($columns)
            ->with('player')
            ->get();
    }

    /**
     * The most used complete rune pages (keystone and all picks, both trees, shards).
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return list<array<string, mixed>>
     */
    private function runePages(Collection $games): array
    {
        $trees = $this->ddragon->runeTrees();
        $runes = $this->runeIndex();

        return $games
            ->filter(fn (MatchParticipant $p) => ! empty($p->perks['styles']))
            ->groupBy(fn (MatchParticipant $p) => json_encode($this->pageKey($p->perks)))
            ->map(function (Collection $rows) use ($trees, $runes) {
                $key = $this->pageKey($rows->first()->perks);
                $icon = fn (int $id) => $runes[$id] ?? ['name' => "Rune {$id}", 'icon' => null];
                $tree = fn (int $id) => isset($trees[$id])
                    ? ['name' => $trees[$id]['name'], 'icon' => $this->ddragon->perkImage($trees[$id]['icon'])]
                    : ['name' => "Tree {$id}", 'icon' => null];

                return [
                    'games' => $rows->count(),
                    'winrate' => (int) round($rows->where('win', true)->count() / $rows->count() * 100),
                    'primary' => $tree($key['primary_style']) + ['runes' => array_map($icon, $key['primary'])],
                    'secondary' => $tree($key['secondary_style']) + ['runes' => array_map($icon, $key['secondary'])],
                    'shards' => array_map(fn (int $id) => ['name' => $this->shardName($id)], $key['shards']),
                ];
            })
            ->sort(fn (array $a, array $b) => [$b['games'], $b['winrate']] <=> [$a['games'], $a['winrate']])
            ->take(self::RUNE_PAGES_SHOWN)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $perks
     * @return array{primary_style: int, primary: list<int>, secondary_style: int, secondary: list<int>, shards: list<int>}
     */
    private function pageKey(array $perks): array
    {
        $ids = fn (array $style) => array_map(fn (array $s) => (int) $s['perk'], $style['selections'] ?? []);

        return [
            'primary_style' => (int) ($perks['styles'][0]['style'] ?? 0),
            'primary' => $ids($perks['styles'][0] ?? []),
            'secondary_style' => (int) ($perks['styles'][1]['style'] ?? 0),
            'secondary' => $ids($perks['styles'][1] ?? []),
            'shards' => array_values(array_map('intval', [$perks['statPerks']['offense'] ?? 0, $perks['statPerks']['flex'] ?? 0, $perks['statPerks']['defense'] ?? 0])),
        ];
    }

    private function shardName(int $id): string
    {
        return [
            5001 => 'Health Scaling', 5002 => 'Armor', 5003 => 'Magic Resist', 5005 => 'Attack Speed', 5007 => 'Ability Haste',
            5008 => 'Adaptive Force', 5010 => 'Move Speed', 5011 => 'Health', 5013 => 'Tenacity and Slow Resist',
        ][$id] ?? "Shard {$id}";
    }

    /**
     * The skill order most players used ("Q > E > W"), from games with a fetched timeline.
     *
     * @param  Collection<int, MatchParticipant>  $games
     * @return array{priority: string, games: int}|null
     */
    private function skillPriority(Collection $games): ?array
    {
        $counts = $games
            ->filter(fn (MatchParticipant $p) => ! empty($p->skill_order))
            ->map(fn (MatchParticipant $p) => implode(' > ', $this->builds->build($p)['skills']['priority'] ?? []))
            ->filter()
            ->countBy()
            ->sortDesc();

        return $counts->isEmpty() ? null : ['priority' => (string) $counts->keys()->first(), 'games' => (int) $counts->first()];
    }
}
