<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * "Kata Pelatih": what a player should work on, judged against the lane opponent
 * (same position, other team) of their last GAMES games with a lane. ARAM and
 * remakes do not count. Jokes and tips live in config/coach.php.
 *
 * A number is a weakness when it is at least GAP worse than the opponents'.
 * Without a weakness, the number with the least to spare is offered as something
 * to sharpen, so there is always advice. Supports are not judged on CS and
 * damage. Like PerformanceStats, rates are ratios of totals.
 */
final class PlayerCoach
{
    public const GAMES = 20;

    /** Fewer games than this and no number is judged. */
    public const MIN_GAMES = 10;

    public const MAX_WEAKNESSES = 3;

    /** Relative difference with the opponents from which a number is called weak. */
    public const GAP = 0.10;

    /** Relative difference from which a number is worth praising. */
    private const PRAISE_GAP = 0.05;

    private const SHOWN_TIPS = 3;

    private const SUPPORT = 'UTILITY';

    /** Colors of the weakness cards, most urgent first. */
    private const COLORS = ['#fb7185', '#fbbf24', '#f97316'];

    private const SHARPEN_COLOR = '#38bdf8';

    /** Metric key => how it is shown. {value} and {foe} are filled in. */
    private const METRICS = [
        'kill_participation' => [
            'icon' => '🤝', 'title' => 'War bersama', 'decimals' => 0, 'unit' => '%', 'lower' => false,
            'caption' => 'ikut kill · lawan {foe}',
            'praise' => 'Ikut {value} kill tim, di atas lawan lane ({foe})',
        ],
        'deaths' => [
            // "calm" names the card when it is not a weakness.
            'icon' => '💀', 'title' => 'Terlalu sering mati', 'calm' => 'Jumlah mati', 'decimals' => 1, 'unit' => '', 'lower' => true,
            'caption' => 'mati/game · lawan {foe}',
            'praise' => 'Mati {value} kali per game, lebih jarang dari lawan lane ({foe})',
        ],
        'vision' => [
            'icon' => '👁️', 'title' => 'Vision', 'decimals' => 2, 'unit' => '', 'lower' => false,
            'caption' => '/menit · lawan {foe}',
            'praise' => 'Vision {value} per menit, di atas lawan lane ({foe})',
        ],
        'cs' => [
            'icon' => '🌾', 'title' => 'CS', 'decimals' => 1, 'unit' => '', 'lower' => false,
            'caption' => '/menit · lawan {foe}',
            'praise' => 'CS {value} per menit, di atas lawan lane ({foe})',
        ],
        'damage' => [
            'icon' => '💥', 'title' => 'Damage', 'decimals' => 0, 'unit' => '', 'lower' => false,
            'caption' => '/menit · lawan {foe}',
            'praise' => 'Damage {value} per menit, di atas lawan lane ({foe})',
        ],
    ];

    public function __construct(private readonly DataDragonService $ddragon) {}

    /**
     * @return array{
     *     games: int,
     *     enough: bool,
     *     verdict: string|null,
     *     weaknesses: list<array{key: string, icon: string, title: string, priority: string, color: string, value: string, caption: string, bar: float, marker: float, joke: string, tips: list<string>}>,
     *     sharpen: array<string, mixed>|null,
     *     praise: array{title: string, text: string}|null,
     *     role: array{label: string, icon: string, games: int, winrate: int, champions: list<string>, joke: string, tips: array<string, string>}|null
     * }
     */
    public function for(Player $player, ?MatchQueue $queue = null): array
    {
        $games = $this->games($player, $queue);
        $count = $games->count();
        $enough = $count >= self::MIN_GAMES;
        // Changes only with a new match, so the lines stay put on a page reload.
        $seed = $player->id.':'.($games->first()['mine']->id ?? 0);

        $judged = $enough ? $this->judge($games) : collect();

        $weaknesses = $judged->filter(fn (array $m) => $m['gap'] >= self::GAP)
            ->sortByDesc('gap')
            ->take(self::MAX_WEAKNESSES)
            ->values();

        $best = $judged->filter(fn (array $m) => $m['gap'] <= -self::PRAISE_GAP)->sortBy('gap')->first();

        // Only when nothing is weak: the number closest to the opponents', never the praised one.
        $closest = $weaknesses->isEmpty()
            ? $judged->reject(fn (array $m) => $m['key'] === ($best['key'] ?? null))->sortByDesc('gap')->first()
            : null;

        $verdict = null;

        if ($enough) {
            $lines = $weaknesses->isEmpty()
                ? config('coach.all_good')
                : config("coach.metrics.{$weaknesses[0]['key']}.verdict");
            $verdict = $this->line((array) $lines, $seed.':verdict', $player);
        }

        return [
            'games' => $count,
            'enough' => $enough,
            'verdict' => $verdict,
            'weaknesses' => $weaknesses
                ->map(fn (array $m, int $index) => $this->card($m, $index, $seed, $player))
                ->all(),
            'sharpen' => $closest === null ? null : $this->sharpenCard($closest, $seed, $player),
            'praise' => $best === null ? null : [
                'title' => $this->fill(self::METRICS[$best['key']]['praise'], $best),
                'text' => $this->line((array) config("coach.metrics.{$best['key']}.praise"), $seed.':praise', $player),
            ],
            'role' => $this->role($games, $seed, $player),
        ];
    }

    /**
     * The latest games in which the player had a lane and exactly one opponent in it, newest first.
     *
     * @return Collection<int, array{mine: MatchParticipant, foe: MatchParticipant, team_kills: int, foe_team_kills: int, minutes: float}>
     */
    private function games(Player $player, ?MatchQueue $queue): Collection
    {
        $mine = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $player->id)
            ->whereIn('match_participants.team_position', array_keys(Lanes::LABELS))
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->whereNotIn('matches.queue_id', [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()])
            ->when($queue !== null, fn (Builder $query) => $query->where('matches.queue_id', $queue->queueId()))
            ->orderByDesc('matches.game_start_at')
            ->orderByDesc('matches.id')
            ->limit(self::GAMES)
            ->select('match_participants.*')
            ->with('gameMatch')
            ->get();

        $rosters = MatchParticipant::query()
            ->whereIn('match_id', $mine->pluck('match_id'))
            ->get()
            ->groupBy('match_id');

        return $mine->map(function (MatchParticipant $me) use ($rosters) {
            $roster = $rosters[$me->match_id];
            $foes = $roster->where('team_position', $me->team_position)->where('team_id', '!=', $me->team_id);

            if ($foes->count() !== 1) {
                return null;
            }

            $foe = $foes->first();

            return [
                'mine' => $me,
                'foe' => $foe,
                'team_kills' => (int) $roster->where('team_id', $me->team_id)->sum('kills'),
                'foe_team_kills' => (int) $roster->where('team_id', $foe->team_id)->sum('kills'),
                'minutes' => $me->gameMatch->game_duration / 60,
            ];
        })->filter()->values();
    }

    /**
     * Every judged number of the player next to the opponents'. "gap" is positive when the
     * player is worse, as a share of the opponents' number.
     *
     * @param  Collection<int, array<string, mixed>>  $games
     * @return Collection<int, array{key: string, value: float, foe: float, gap: float}>
     */
    private function judge(Collection $games): Collection
    {
        $carrying = $games->filter(fn (array $g) => $g['mine']->team_position !== self::SUPPORT);
        // With mostly support games, a few other games say too little about farm and damage.
        $judgeCarry = $carrying->count() * 2 >= $games->count();

        $values = [
            'kill_participation' => [
                $this->participation($games, 'mine', 'team_kills'),
                $this->participation($games, 'foe', 'foe_team_kills'),
            ],
            'deaths' => [
                $games->avg(fn (array $g) => $g['mine']->deaths),
                $games->avg(fn (array $g) => $g['foe']->deaths),
            ],
            'vision' => [
                $this->perMinute($games, 'mine', fn (MatchParticipant $p) => $p->vision_score),
                $this->perMinute($games, 'foe', fn (MatchParticipant $p) => $p->vision_score),
            ],
        ];

        if ($judgeCarry) {
            $cs = fn (MatchParticipant $p) => $p->total_minions_killed + $p->neutral_minions_killed;
            $damage = fn (MatchParticipant $p) => $p->total_damage_dealt_to_champions;

            $values['cs'] = [$this->perMinute($carrying, 'mine', $cs), $this->perMinute($carrying, 'foe', $cs)];
            $values['damage'] = [$this->perMinute($carrying, 'mine', $damage), $this->perMinute($carrying, 'foe', $damage)];
        }

        return collect($values)
            ->map(function (array $pair, string $key) {
                [$value, $foe] = [(float) $pair[0], (float) $pair[1]];
                $behind = self::METRICS[$key]['lower'] ? $value - $foe : $foe - $value;

                return ['key' => $key, 'value' => $value, 'foe' => $foe, 'gap' => $foe > 0 ? $behind / $foe : 0.0];
            })
            ->values();
    }

    /** @param  Collection<int, array<string, mixed>>  $games */
    private function participation(Collection $games, string $side, string $teamKills): float
    {
        return $games->sum(fn (array $g) => $g[$side]->kills + $g[$side]->assists) / max($games->sum($teamKills), 1) * 100;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $games
     * @param  callable(MatchParticipant): int  $amount
     */
    private function perMinute(Collection $games, string $side, callable $amount): float
    {
        return $games->sum(fn (array $g) => $amount($g[$side])) / max($games->sum('minutes'), 1);
    }

    /**
     * @param  array{key: string, value: float, foe: float, gap: float}  $metric
     * @return array<string, mixed>
     */
    private function card(array $metric, int $index, string $seed, Player $player): array
    {
        $key = $metric['key'];
        $shape = self::METRICS[$key];
        $scale = $shape['unit'] === '%' ? 100 : max($metric['value'], $metric['foe'], 0.01) * 1.3;

        return [
            'key' => $key,
            'icon' => $shape['icon'],
            'title' => $shape['title'],
            'priority' => $index === 0 ? 'Paling urgent' : 'Perlu diperbaiki',
            'color' => self::COLORS[$index],
            'value' => $this->number($metric['value'], $key),
            'caption' => $this->fill($shape['caption'], $metric),
            'bar' => round(min($metric['value'] / $scale * 100, 100), 1),
            'marker' => round(min($metric['foe'] / $scale * 100, 100), 1),
            'joke' => $this->line((array) config("coach.metrics.{$key}.jokes"), $seed.':'.$key, $player),
            'tips' => $this->rotate((array) config("coach.metrics.{$key}.tips"), $seed.':'.$key.':tips', self::SHOWN_TIPS),
        ];
    }

    /**
     * A gentle card for a number that is not weak: slightly behind (or level), or ahead.
     *
     * @param  array{key: string, value: float, foe: float, gap: float}  $metric
     * @return array<string, mixed>
     */
    private function sharpenCard(array $metric, string $seed, Player $player): array
    {
        $key = $metric['key'];
        $tone = $metric['gap'] >= 0 ? 'close' : 'ahead';

        return [
            'title' => self::METRICS[$key]['calm'] ?? self::METRICS[$key]['title'],
            'priority' => 'Bisa diasah',
            'color' => self::SHARPEN_COLOR,
            'joke' => $this->line((array) config("coach.metrics.{$key}.{$tone}"), $seed.':'.$key.':'.$tone, $player),
        ] + $this->card($metric, 0, $seed, $player);
    }

    /**
     * Tips for the lane played most in these games.
     *
     * @param  Collection<int, array<string, mixed>>  $games
     * @return array<string, mixed>|null
     */
    private function role(Collection $games, string $seed, Player $player): ?array
    {
        $byRole = $games->groupBy(fn (array $g) => $g['mine']->team_position)->sortByDesc(fn (Collection $g) => $g->count());

        if ($byRole->isEmpty()) {
            return null;
        }

        $position = (string) $byRole->keys()->first();
        $played = $byRole->first();
        $names = $this->championNames();

        return [
            'label' => Lanes::LABELS[$position],
            'icon' => (string) config("coach.roles.{$position}.icon"),
            'games' => $played->count(),
            'winrate' => (int) round($played->filter(fn (array $g) => $g['mine']->win)->count() / $played->count() * 100),
            'champions' => $played->countBy(fn (array $g) => $names[$g['mine']->champion_id] ?? $g['mine']->champion_name)
                ->sortDesc()->keys()->take(2)->all(),
            'joke' => $this->line((array) config("coach.roles.{$position}.jokes"), $seed.':role', $player),
            'tips' => (array) config("coach.roles.{$position}.tips"),
        ];
    }

    /** @return array<int, string> */
    private function championNames(): array
    {
        try {
            return $this->ddragon->championNames();
        } catch (Throwable) {
            return [];
        }
    }

    private function number(float $value, string $key): string
    {
        return Format::number($value, self::METRICS[$key]['decimals']).self::METRICS[$key]['unit'];
    }

    /** @param  array{key: string, value: float, foe: float}  $metric */
    private function fill(string $text, array $metric): string
    {
        return strtr($text, [
            '{value}' => $this->number($metric['value'], $metric['key']),
            '{foe}' => $this->number($metric['foe'], $metric['key']),
        ]);
    }

    /** @param  list<string>  $lines */
    private function line(array $lines, string $seed, Player $player): string
    {
        return str_replace('{name}', $player->name, $this->rotate($lines, $seed, 1)[0] ?? '');
    }

    /**
     * $take entries of a list, starting at a place decided by the seed.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function rotate(array $lines, string $seed, int $take): array
    {
        if ($lines === []) {
            return [];
        }

        $start = crc32($seed) % count($lines);

        return array_slice([...array_slice($lines, $start), ...array_slice($lines, 0, $start)], 0, $take);
    }
}
