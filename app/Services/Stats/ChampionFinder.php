<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\ChampionMastery;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;

/**
 * "Cari Champion": champions that fit how a player really plays.
 *
 * Everything comes from the games stored in the database and the champion tags of Data Dragon:
 *  - the playstyle (damage, farming, vision, assist share) is read from the player's own averages,
 *  - a champion fits a lane by its tags (a Marksman fits Bot, a Mage fits Mid, ...),
 *  - a champion scores higher when it suits that playstyle and looks like the champions the player
 *    already wins with,
 *  - champions the player already knows well (many games) are left out: this is for finding new ones.
 *
 * No win, pick or ban rate is used or shown: those need data from other players that this site does not have.
 */
final class ChampionFinder
{
    /** Games needed before a recommendation is worth showing. */
    public const MIN_GAMES = 5;

    /** Champions with this many games or more are "known" and not recommended. */
    private const KNOWN_GAMES = 8;

    /** Cards per lane. */
    private const LANE_LIMIT = 9;

    /** A lane the player plays at least this share of the time counts as one of their lanes. */
    private const OWN_LANE_SHARE = 10;

    /** A champion must fit a lane at least this much to be offered there. */
    private const MIN_LANE_FIT = 0.55;

    /** Tag => lane => how well that kind of champion plays the lane (0 to 1). */
    private const LANE_FIT = [
        'Fighter' => ['TOP' => 0.9, 'JUNGLE' => 0.65, 'MIDDLE' => 0.3, 'BOTTOM' => 0.1, 'UTILITY' => 0.1],
        'Tank' => ['TOP' => 0.8, 'JUNGLE' => 0.5, 'MIDDLE' => 0.1, 'BOTTOM' => 0.1, 'UTILITY' => 0.65],
        'Mage' => ['TOP' => 0.25, 'JUNGLE' => 0.15, 'MIDDLE' => 0.95, 'BOTTOM' => 0.3, 'UTILITY' => 0.6],
        'Assassin' => ['TOP' => 0.3, 'JUNGLE' => 0.8, 'MIDDLE' => 0.8, 'BOTTOM' => 0.1, 'UTILITY' => 0.1],
        'Marksman' => ['TOP' => 0.1, 'JUNGLE' => 0.1, 'MIDDLE' => 0.3, 'BOTTOM' => 1.0, 'UTILITY' => 0.1],
        'Support' => ['TOP' => 0.1, 'JUNGLE' => 0.1, 'MIDDLE' => 0.15, 'BOTTOM' => 0.15, 'UTILITY' => 1.0],
    ];

    public function __construct(
        private readonly PerformanceStats $stats,
        private readonly DataDragonService $ddragon,
    ) {}

    /**
     * @param  Collection<int, ChampionMastery>  $masteries
     * @return array{ready: bool, message: string|null, games: int, style: list<string>, main: array{position: string, label: string}|null, sections: list<array{position: string, label: string, is_main: bool, cards: list<array<string, mixed>>}>}
     */
    public function for(Player $player, ?MatchQueue $queue, Collection $masteries): array
    {
        $empty = ['ready' => false, 'message' => null, 'games' => 0, 'style' => [], 'main' => null, 'sections' => []];

        $stats = $this->stats->forPlayer($player->id, $queue);
        $roles = $this->stats->roles($player->id, $queue);
        $laneGames = array_sum(array_column($roles, 'games'));

        if ($stats['games'] < self::MIN_GAMES || $laneGames < self::MIN_GAMES) {
            return ['message' => 'Butuh minimal '.self::MIN_GAMES.' game dengan lane (Ranked atau Normal) untuk membaca gaya mainmu.'] + $empty + ['games' => (int) $stats['games']];
        }

        $traits = $this->ddragon->championTraits();

        if ($traits === []) {
            return ['message' => 'Data champion belum terjangkau. Coba lagi nanti.'] + $empty;
        }

        $profile = $this->profile($stats);
        $played = collect($this->stats->topChampions($player->id, $queue, 400))->keyBy('champion_id');
        $favourites = $this->favourites($played, $traits);
        $lanes = $this->laneWeights($roles);
        $mainPosition = array_key_first($lanes);
        $masteryById = $masteries->keyBy('champion_id');

        $candidates = collect($traits)
            ->reject(fn (array $trait, int $id) => ($played[$id]['games'] ?? 0) >= self::KNOWN_GAMES)
            ->map(fn (array $trait, int $id) => $this->describe($id, $trait, $profile, $favourites, $played->get($id), $masteryById->get($id)));

        // The main lane first, then every other lane (a lane the player does not play counts a bit less).
        $order = [$mainPosition, ...array_diff(array_keys(RoleCoverage::ROLES), [$mainPosition])];
        $sections = [];

        foreach ($order as $position) {
            $cards = $this->best($candidates, [$position => $lanes[$position] ?? 0.55], self::LANE_LIMIT);

            if ($cards !== []) {
                $sections[] = ['position' => $position, 'label' => RoleCoverage::ROLES[$position], 'is_main' => $position === $mainPosition, 'cards' => $cards];
            }
        }

        return [
            'ready' => true,
            'message' => null,
            'games' => (int) $stats['games'],
            'style' => $this->styleChips($profile, $stats),
            'main' => ['position' => $mainPosition, 'label' => RoleCoverage::ROLES[$mainPosition]],
            'sections' => $sections,
        ];
    }

    /**
     * The playstyle as numbers from 0 to 1.
     *
     * @param  array<string, int|float>  $stats
     * @return array{damage: float, farm: float, vision: float, assist: float}
     */
    private function profile(array $stats): array
    {
        $involved = max((float) $stats['avg_kills'] + (float) $stats['avg_assists'], 0.1);

        return [
            'damage' => $this->clamp((float) $stats['damage_per_min'] / 800),
            'farm' => $this->clamp((float) $stats['cs_per_min'] / 8),
            'vision' => $this->clamp((float) $stats['vision_per_min'] / 1.5),
            'assist' => $this->clamp((float) $stats['avg_assists'] / $involved),
        ];
    }

    /**
     * Short labels for the playstyle, shown above the cards.
     *
     * @param  array{damage: float, farm: float, vision: float, assist: float}  $profile
     * @param  array<string, int|float>  $stats
     * @return list<string>
     */
    private function styleChips(array $profile, array $stats): array
    {
        $chips = [];

        $chips[] = $profile['damage'] >= 0.7 ? 'Damage tinggi' : ($profile['damage'] <= 0.4 ? 'Damage rendah' : 'Damage sedang');

        if ($profile['assist'] >= 0.65) {
            $chips[] = 'Banyak assist';
        } elseif ($profile['assist'] <= 0.4) {
            $chips[] = 'Pencari kill';
        }

        if ($profile['farm'] >= 0.8) {
            $chips[] = 'Farming rajin';
        }

        if ($profile['vision'] >= 0.6) {
            $chips[] = 'Vision bagus';
        }

        if ((float) $stats['avg_deaths'] >= 7) {
            $chips[] = 'Berani, sering mati';
        } elseif ((float) $stats['avg_deaths'] <= 4) {
            $chips[] = 'Main aman';
        }

        return $chips;
    }

    /**
     * Lane => weight, the most played lane first (weight 1). Lanes played less than 10% are left out.
     *
     * @param  list<array{position: string, share: int}>  $roles
     * @return array<string, float>
     */
    private function laneWeights(array $roles): array
    {
        $weights = [];
        $top = max((int) $roles[0]['share'], 1);

        foreach ($roles as $role) {
            if ($weights === [] || $role['share'] >= self::OWN_LANE_SHARE) {
                $weights[$role['position']] = round(0.6 + 0.4 * $role['share'] / $top, 2);
            }
        }

        $first = array_key_first($weights);
        $weights[$first] = 1.0;

        return $weights;
    }

    /**
     * The champions the player wins with, to look for similar ones.
     *
     * @param  Collection<int, array<string, mixed>>  $played
     * @param  array<int, array<string, mixed>>  $traits
     * @return list<array{name: string, trait: array<string, mixed>}>
     */
    private function favourites(Collection $played, array $traits): array
    {
        $pool = $played->filter(fn (array $row) => $row['games'] >= 3 && $row['winrate'] >= 50 && isset($traits[$row['champion_id']]));

        if ($pool->isEmpty()) {
            $pool = $played->filter(fn (array $row) => isset($traits[$row['champion_id']]))->take(3);
        }

        return $pool->sortByDesc('games')->take(5)
            ->map(fn (array $row) => ['name' => $traits[$row['champion_id']]['name'], 'trait' => $traits[$row['champion_id']]])
            ->values()
            ->all();
    }

    /**
     * Everything known about one champion for this player.
     *
     * @param  array<string, mixed>  $trait
     * @param  array{damage: float, farm: float, vision: float, assist: float}  $profile
     * @param  list<array{name: string, trait: array<string, mixed>}>  $favourites
     * @param  array<string, mixed>|null  $played
     * @return array<string, mixed>
     */
    private function describe(int $id, array $trait, array $profile, array $favourites, ?array $played, mixed $mastery): array
    {
        $similar = null;
        $similarity = 0.0;

        foreach ($favourites as $favourite) {
            $score = $this->similarity($trait, $favourite['trait']);

            if ($score > $similarity) {
                $similarity = $score;
                $similar = $favourite['name'];
            }
        }

        return [
            'id' => $id,
            'file' => $trait['file'],
            'name' => $trait['name'],
            'tags' => $trait['tags'],
            'range' => (int) ($trait['range'] ?? 0),
            'fit' => $this->laneFit($trait['tags'], $trait['file']),
            'style' => $this->styleFit($trait['tags'], $profile),
            'similarity' => $similarity,
            'similar_to' => $similarity >= 0.5 ? $similar : null,
            'games' => (int) ($played['games'] ?? 0),
            'mastery_level' => $mastery?->level,
        ];
    }

    /**
     * The best champions for the given lanes (lane => weight). Each champion shows up once, in its best lane.
     *
     * @param  Collection<int, array<string, mixed>>  $candidates
     * @param  array<string, float>  $lanes
     * @return list<array<string, mixed>>
     */
    private function best(Collection $candidates, array $lanes, int $limit): array
    {
        return $candidates
            ->map(function (array $champion) use ($lanes) {
                $bestLane = null;
                $bestScore = 0.0;

                foreach ($lanes as $position => $weight) {
                    $fit = $champion['fit'][$position] ?? 0.0;

                    if ($fit < self::MIN_LANE_FIT) {
                        continue;
                    }

                    $score = 0.40 * $fit * $weight + 0.30 * $champion['style'] + 0.30 * $champion['similarity']
                        + ($champion['games'] === 0 ? 0.04 : 0.0) + ($champion['mastery_level'] !== null && $champion['mastery_level'] >= 4 ? 0.04 : 0.0);

                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestLane = $position;
                    }
                }

                return $bestLane === null ? null : $champion + ['lane' => $bestLane, 'score' => $bestScore];
            })
            ->filter()
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->map(fn (array $champion, int $index) => $this->card($champion, $index + 1))
            ->all();
    }

    /**
     * The card shown for a champion: icon, name, lanes, tags and the label chips.
     * The "Top pick" number is the place in this site's own ranking, not a rate from other players.
     *
     * @param  array<string, mixed>  $champion
     * @return array<string, mixed>
     */
    private function card(array $champion, int $place): array
    {
        $chips = [['text' => '🔥 Top pick #'.$place, 'tone' => 'hot']];

        foreach ($this->labels($champion) as $label) {
            $chips[] = ['text' => $label, 'tone' => 'trait'];
        }

        $lane = RoleCoverage::ROLES[$champion['lane']];
        $fitLanes = collect($champion['fit'])
            ->filter(fn (float $fit, string $position) => $fit >= self::MIN_LANE_FIT)
            ->sortDesc()
            ->keys()
            ->sortBy(fn (string $position) => $position === $champion['lane'] ? 0 : 1)
            ->take(2)
            ->map(fn (string $position) => RoleCoverage::ROLES[$position])
            ->values()
            ->all();

        return [
            'id' => $champion['id'],
            'name' => $champion['name'],
            'tags' => array_values(array_diff($champion['tags'], $fitLanes)),
            'lanes' => $fitLanes,
            'lane' => $lane,
            'chips' => $chips,
        ];
    }

    /**
     * Up to three play-style labels: written by hand for known champions (config/champion-traits.php),
     * otherwise general ones from the class and the range.
     *
     * @param  array<string, mixed>  $champion
     * @return list<string>
     */
    private function labels(array $champion): array
    {
        $own = (array) config('champion-traits.labels.'.$champion['file'], []);

        if ($own !== []) {
            return array_slice($own, 0, 3);
        }

        $labels = match ($champion['tags'][0] ?? '') {
            'Assassin' => ['Burst Damage', 'Pick Off'],
            'Fighter' => ['Duel Kuat', 'Brawler'],
            'Tank' => ['Inisiator', 'Frontline'],
            'Mage' => ['Damage Sihir', 'Poke'],
            'Marksman' => ['Late Game Carry', 'Damage Konsisten'],
            'Support' => ['Bantu Tim', 'Peel to ADC'],
            default => [],
        };

        $labels[] = ($champion['range'] ?? 0) >= 450 ? 'Range Jauh' : 'Melee';

        return array_slice($labels, 0, 3);
    }

    /**
     * Lane => fit from 0 to 1. A champion with known lanes (config/champion-traits.php) fits exactly those;
     * otherwise the main tag counts fully and the second tag a bit less.
     *
     * @param  list<string>  $tags
     * @return array<string, float>
     */
    private function laneFit(array $tags, string $file): array
    {
        $fit = array_fill_keys(array_keys(RoleCoverage::ROLES), 0.0);
        $known = (array) config('champion-traits.lanes.'.$file, []);

        if ($known !== []) {
            foreach (array_values($known) as $index => $position) {
                $fit[$position] = $index === 0 ? 1.0 : 0.8;
            }

            return $fit;
        }

        foreach (array_slice($tags, 0, 2) as $index => $tag) {
            foreach (self::LANE_FIT[$tag] ?? [] as $position => $value) {
                $fit[$position] = max($fit[$position], $value * ($index === 0 ? 1.0 : 0.85));
            }
        }

        return $fit;
    }

    /**
     * How well the kind of champion suits the playstyle, from 0 to 1.
     *
     * @param  list<string>  $tags
     * @param  array{damage: float, farm: float, vision: float, assist: float}  $profile
     */
    private function styleFit(array $tags, array $profile): float
    {
        $sum = 0.0;
        $weights = 0.0;

        foreach (array_slice($tags, 0, 2) as $index => $tag) {
            $weight = $index === 0 ? 1.0 : 0.6;
            $value = match ($tag) {
                'Assassin' => 0.5 * $profile['damage'] + 0.5 * (1 - $profile['assist']),
                'Marksman' => 0.5 * $profile['damage'] + 0.5 * $profile['farm'],
                'Mage' => 0.5 * $profile['damage'] + 0.5 * $profile['farm'],
                'Fighter' => 0.4 * $profile['damage'] + 0.3 * (1 - $profile['assist']) + 0.3 * $profile['farm'],
                'Tank' => 0.6 * $profile['assist'] + 0.4 * $profile['vision'],
                'Support' => 0.5 * $profile['assist'] + 0.5 * $profile['vision'],
                default => 0.5,
            };

            $sum += $value * $weight;
            $weights += $weight;
        }

        return $weights > 0 ? $this->clamp($sum / $weights) : 0.5;
    }

    /**
     * How alike two champions are, from 0 to 1: shared tags, melee or ranged, physical or magic damage.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function similarity(array $a, array $b): float
    {
        $shared = count(array_intersect($a['tags'], $b['tags']));
        $all = max(count(array_unique(array_merge($a['tags'], $b['tags']))), 1);

        $sameRange = (($a['range'] ?? 0) >= 450) === (($b['range'] ?? 0) >= 450) ? 1.0 : 0.0;
        $sameDamage = (($a['attack'] ?? 0) >= ($a['magic'] ?? 0)) === (($b['attack'] ?? 0) >= ($b['magic'] ?? 0)) ? 1.0 : 0.0;

        return 0.5 * ($shared / $all) + 0.25 * $sameRange + 0.25 * $sameDamage;
    }

    private function clamp(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
