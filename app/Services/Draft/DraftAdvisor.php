<?php

namespace App\Services\Draft;

use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;

/**
 * What the picks of a draft lack, how to fill that, what to ban and which of the
 * picked champions have won together. Damage types, tanks and ranged damage come
 * from Data Dragon's champion data; engage and protection from config/draft.php.
 * Bans come only from the stored games of the group.
 */
final class DraftAdvisor
{
    public const BANS = 5;

    /** Bans aimed at the picked champions, before the ones aimed at the group. */
    private const PICK_BANS = 3;

    private const MIN_MET_PICK = 2;

    private const MIN_MET_GROUP = 3;

    /** Below this many games a ban is marked as resting on little. */
    private const FEW_GAMES = 5;

    /** Share of one damage type from which the other one is called thin. */
    private const LOPSIDED = 0.65;

    private const FIX_CHAMPIONS = 3;

    /** One game together proves nothing about a combo. */
    private const MIN_COMBO_GAMES = 2;

    /** Need => the lanes that usually fill it, likeliest first. */
    private const NEED_LANES = [
        'protector' => ['UTILITY'],
        'tank' => ['TOP', 'JUNGLE', 'UTILITY'],
        'engage' => ['JUNGLE', 'UTILITY', 'TOP', 'MIDDLE'],
        'magic' => ['MIDDLE', 'JUNGLE', 'TOP', 'UTILITY'],
        'physical' => ['BOTTOM', 'TOP', 'JUNGLE', 'MIDDLE'],
        'ranged' => ['BOTTOM', 'MIDDLE'],
    ];

    private const NEED_LABELS = [
        'protector' => 'pelindung ADC', 'tank' => 'tank', 'engage' => 'inisiator',
        'magic' => 'damage sihir', 'physical' => 'damage fisik', 'ranged' => 'serangan jarak jauh',
    ];

    public function __construct(
        private readonly DraftHistory $history,
        private readonly DataDragonService $dragon,
    ) {}

    /**
     * @param  array<string, array<string, mixed>>  $slots  of DraftBoard, by lane
     * @return array{damage: array{physical: int, magic: int}|null, gaps: list<array<string, mixed>>, covered: list<string>, suggestions: array<string, array<string, mixed>>, bans: list<array<string, mixed>>, combos: list<array<string, mixed>>}
     */
    public function advise(DraftSelection $selection, array $slots): array
    {
        $traits = $this->dragon->championTraits();
        $picked = [];

        foreach ($slots as $lane => $slot) {
            if ($slot['champion'] !== null && isset($traits[$slot['champion']['id']])) {
                $picked[$lane] = $traits[$slot['champion']['id']];
            }
        }

        $damage = $this->damage($picked);
        [$needs, $covered] = $traits === [] ? [[], []] : $this->needs($picked, $damage);
        $popular = $this->history->popular();
        $taken = array_values(array_filter(array_map(fn (array $slot) => $slot['champion']['id'] ?? null, $slots)));

        return [
            'damage' => $damage,
            'gaps' => array_map(fn (array $need) => $need + ['fix' => $this->fix($need['key'], $slots, $popular, $taken, $traits)], $needs),
            'covered' => $covered,
            'suggestions' => $this->suggestions($needs, $slots, $popular, $taken, $traits),
            'bans' => $this->bans($selection, $taken),
            'combos' => $this->combos($taken),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $picked
     * @return array{physical: int, magic: int}|null in percent
     */
    private function damage(array $picked): ?array
    {
        if ($picked === []) {
            return null;
        }

        $physical = array_sum(array_map(fn (array $c) => $c['attack'] / max($c['attack'] + $c['magic'], 1), $picked)) / count($picked);
        $percent = (int) round($physical * 100);

        return ['physical' => $percent, 'magic' => 100 - $percent];
    }

    /**
     * @param  array<string, array<string, mixed>>  $picked  lane => traits
     * @param  array{physical: int, magic: int}|null  $damage
     * @return array{0: list<array{key: string, severity: string, title: string}>, 1: list<string>}
     */
    private function needs(array $picked, ?array $damage): array
    {
        if ($picked === []) {
            return [[], []];
        }

        $needs = [];
        $covered = [];
        $first = fn (string $need) => collect($picked)->first(fn (array $c) => $this->has($need, $c));
        $carry = $picked['BOTTOM'] ?? null;

        if ($carry !== null && in_array('Marksman', $carry['tags'], true)) {
            $protector = collect($picked)->except('BOTTOM')->first(fn (array $c) => $this->has('protector', $c));

            if ($protector === null) {
                $needs[] = ['key' => 'protector', 'severity' => 'bad', 'title' => "Belum ada pelindung untuk {$carry['name']}"];
            } else {
                $covered[] = "pelindung ADC ({$protector['name']})";
            }
        }

        foreach (['tank' => 'Belum ada tank', 'engage' => 'Belum ada inisiator'] as $need => $title) {
            if ($champion = $first($need)) {
                $covered[] = self::NEED_LABELS[$need]." ({$champion['name']})";
            } else {
                $needs[] = ['key' => $need, 'severity' => 'warn', 'title' => $title];
            }
        }

        if (count($picked) >= 2) {
            if ($damage['physical'] >= self::LOPSIDED * 100) {
                $needs[] = ['key' => 'magic', 'severity' => 'warn', 'title' => 'Damage sihir masih sedikit'];
            } elseif ($damage['magic'] >= self::LOPSIDED * 100) {
                $needs[] = ['key' => 'physical', 'severity' => 'warn', 'title' => 'Damage fisik masih sedikit'];
            } else {
                $covered[] = 'damage seimbang';
            }
        }

        if ($champion = $first('ranged')) {
            $covered[] = "serangan jarak jauh ({$champion['name']})";
        } elseif (count($picked) >= 3) {
            $needs[] = ['key' => 'ranged', 'severity' => 'warn', 'title' => 'Belum ada penyerang jarak jauh'];
        }

        return [$needs, $covered];
    }

    /** @param  array<string, mixed>  $champion  traits */
    private function has(string $need, array $champion): bool
    {
        return match ($need) {
            'protector' => in_array($champion['file'], (array) config('draft.protectors'), true),
            'engage' => in_array($champion['file'], (array) config('draft.engage'), true),
            'tank' => in_array('Tank', $champion['tags'], true),
            'magic' => $champion['magic'] > $champion['attack'],
            'physical' => $champion['attack'] > $champion['magic'],
            'ranged' => $champion['range'] >= 450 && array_intersect(['Marksman', 'Mage'], $champion['tags']) !== [],
        };
    }

    /**
     * How to fill a need: a lane nobody picked for yet, otherwise a friend
     * changing to another champion of theirs.
     *
     * @return array{lane: string, player: Player|null, swap: bool, champions: list<array<string, mixed>>}|null
     */
    private function fix(string $need, array $slots, array $popular, array $taken, array $traits): ?array
    {
        $fits = fn (array $champions) => array_slice(array_values(array_filter(
            $champions,
            fn (array $c) => ! in_array($c['id'], $taken, true) && isset($traits[$c['id']]) && $this->has($need, $traits[$c['id']]),
        )), 0, self::FIX_CHAMPIONS);

        foreach ([false, true] as $swap) {
            foreach (self::NEED_LANES[$need] as $lane) {
                $slot = $slots[$lane];

                if (($slot['champion'] !== null) !== $swap || ($swap && $slot['player'] === null)) {
                    continue;
                }

                $champions = $fits($slot['all'] ?? []);

                // Friends who never played such a champion get what is common in the lane.
                if ($champions === [] && ! $swap) {
                    $champions = $fits(array_map(fn (array $c) => ['name' => $traits[$c['id']]['name'] ?? $c['name']] + $c, $popular[$lane]));
                }

                if ($champions !== []) {
                    return ['lane' => $lane, 'player' => $slot['player'], 'swap' => $swap, 'champions' => $champions];
                }
            }
        }

        return null;
    }

    /**
     * For lanes left to someone outside the group: champions common there that
     * fill the most needs.
     *
     * @param  list<array{key: string}>  $needs
     * @return array<string, array{needs: list<string>, champions: list<array{id: int, name: string}>}> by lane
     */
    private function suggestions(array $needs, array $slots, array $popular, array $taken, array $traits): array
    {
        $suggestions = [];

        foreach ($slots as $lane => $slot) {
            if ($slot['player'] !== null || $slot['champion'] !== null) {
                continue;
            }

            $wanted = array_values(array_filter(array_column($needs, 'key'), fn (string $need) => in_array($lane, self::NEED_LANES[$need], true)));
            $champions = collect($popular[$lane])
                ->map(fn (array $c) => ['name' => $traits[$c['id']]['name'] ?? $c['name']] + $c)
                ->reject(fn (array $c) => in_array($c['id'], $taken, true))
                ->map(fn (array $c) => $c + ['fills' => isset($traits[$c['id']]) ? array_filter($wanted, fn (string $need) => $this->has($need, $traits[$c['id']])) : []])
                ->when($wanted !== [], fn (Collection $all) => $all->filter(fn (array $c) => $c['fills'] !== [])->sortByDesc(fn (array $c) => count($c['fills'])))
                ->take(self::FIX_CHAMPIONS)
                ->values();

            $suggestions[$lane] = [
                'needs' => $champions->pluck('fills')->flatten()->unique()->map(fn (string $need) => self::NEED_LABELS[$need])->values()->all(),
                'champions' => $champions->all(),
            ];
        }

        return $suggestions;
    }

    /**
     * Enemy champions that beat the picked champions, then the ones that beat the
     * chosen friends in general.
     *
     * @param  list<int>  $taken
     * @return list<array{id: int, name: string, reason: string, few: bool}>
     */
    private function bans(DraftSelection $selection, array $taken): array
    {
        $everyone = Player::active()->pluck('id')->all();
        $against = $taken === [] ? [] : $this->beating(
            $this->history->enemies($everyone, $taken)->groupBy(fn ($row) => "{$row->own_id}-{$row->champion_id}"),
            self::MIN_MET_PICK,
            fn (object $row, int $lost, int $met) => 'Mengalahkan '.($this->dragon->championTraits()[(int) $row->own_id]['name'] ?? $row->own_name)." kalian {$lost} dari {$met} game",
        );
        $group = $this->beating(
            $this->history->enemies($selection->players)->groupBy('champion_id'),
            self::MIN_MET_GROUP,
            fn (object $row, int $lost, int $met) => "Menang {$lost} dari {$met} game lawan kalian",
        );

        return collect(array_slice($against, 0, self::PICK_BANS))
            ->merge($group)
            ->merge(array_slice($against, self::PICK_BANS))
            ->reject(fn (array $ban) => in_array($ban['id'], $taken, true))
            ->unique('id')
            ->take(self::BANS)
            ->values()
            ->all();
    }

    /**
     * The enemies that won more often than not, worst first.
     *
     * @param  Collection<int|string, Collection<int, object>>  $met
     * @param  callable(object, int, int): string  $reason
     * @return list<array{id: int, name: string, reason: string, few: bool}>
     */
    private function beating(Collection $met, int $minimum, callable $reason): array
    {
        return $met
            ->map(function (Collection $rows) {
                // Two friends in one game meet the same enemy once.
                $games = $rows->unique(fn ($row) => "{$row->match_id}-{$row->team_id}");

                return ['row' => $games->first(), 'met' => $games->count(), 'lost' => $games->filter(fn ($row) => ! $row->win)->count()];
            })
            ->filter(fn (array $e) => $e['met'] >= $minimum && $e['met'] < $e['lost'] * 2)
            ->sortBy([
                fn (array $a, array $b) => ($b['lost'] + 2) / ($b['met'] + 4) <=> ($a['lost'] + 2) / ($a['met'] + 4),
                fn (array $a, array $b) => [$b['met'], $a['row']->champion_id] <=> [$a['met'], $b['row']->champion_id],
            ])
            ->map(fn (array $e) => [
                'id' => (int) $e['row']->champion_id,
                'name' => $this->dragon->championTraits()[(int) $e['row']->champion_id]['name'] ?? $e['row']->champion_name,
                'reason' => $reason($e['row'], $e['lost'], $e['met']),
                'few' => $e['met'] < self::FEW_GAMES,
            ])
            ->values()
            ->all();
    }

    /**
     * Pairs of picked champions that have won more than they lost together.
     *
     * @param  list<int>  $taken
     * @return list<array{champions: list<array{id: int, name: string}>, wins: int, losses: int}>
     */
    private function combos(array $taken): array
    {
        if (count($taken) < 2) {
            return [];
        }

        $traits = $this->dragon->championTraits();
        $name = fn (int $id, string $fallback) => $traits[$id]['name'] ?? $fallback;

        return $this->history->together($taken)
            ->groupBy(fn ($row) => "{$row->first_id}-{$row->second_id}")
            ->map(function (Collection $rows) use ($name) {
                $games = $rows->unique(fn ($row) => "{$row->match_id}-{$row->team_id}");
                $row = $games->first();
                $wins = $games->filter(fn ($g) => (bool) $g->win)->count();

                return [
                    'champions' => [
                        ['id' => (int) $row->first_id, 'name' => $name((int) $row->first_id, $row->first_name)],
                        ['id' => (int) $row->second_id, 'name' => $name((int) $row->second_id, $row->second_name)],
                    ],
                    'wins' => $wins,
                    'losses' => $games->count() - $wins,
                ];
            })
            ->filter(fn (array $combo) => $combo['wins'] > $combo['losses'] && $combo['wins'] + $combo['losses'] >= self::MIN_COMBO_GAMES)
            ->sortByDesc(fn (array $combo) => [$combo['wins'] - $combo['losses'], $combo['wins']])
            ->take(6)
            ->values()
            ->all();
    }
}
