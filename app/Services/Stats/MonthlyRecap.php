<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Enums\RankedQueue;
use App\Models\ChallengeWin;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Challenges\ChallengeCatalog;
use App\Services\Discord\QuipPicker;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * "Rekap bulanan": one month of the group (Indonesian time) as a row of cards.
 *
 * Counting games and hours includes every mode; judging players, champions and
 * duos leaves ARAM out. Remakes never count. A card without enough data is left
 * out.
 */
final class MonthlyRecap
{
    public const MIN_PLAYER_GAMES = 10;

    public const MIN_PAIR_GAMES = 5;

    public const MIN_CHAMPION_GAMES = 5;

    private const MIN_LOSS_STREAK = 3;

    private const MIN_NIGHT_GAMES = 3;

    /** Games starting before this hour count as playing past midnight. */
    private const NIGHT_UNTIL_HOUR = 5;

    /** Games at 50% added to a record before winrates are compared. */
    private const PRIOR_GAMES = 10;

    public function __construct(
        private readonly MatchScore $scores,
        private readonly ClimberOfTheWeek $climbers,
        private readonly QuipPicker $picker,
    ) {}

    /** @return list<string> months with games as "Y-m", newest first */
    public function months(): array
    {
        return $this->query()
            ->toBase()
            ->distinct()
            ->pluck('matches.game_start_at')
            ->map(fn (string $at) => CarbonImmutable::parse($at, 'UTC')->setTimezone(ServerActivity::TIMEZONE)->format('Y-m'))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /** The newest finished month with games, otherwise the newest month at all. */
    public function defaultMonth(array $months): string
    {
        $current = now()->setTimezone(ServerActivity::TIMEZONE)->format('Y-m');

        return collect($months)->first(fn (string $month) => $month < $current) ?? $months[0] ?? $current;
    }

    /**
     * @param  string  $month  "Y-m"
     * @return array{month: CarbonImmutable, running: bool, cards: list<array<string, mixed>>}
     */
    public function build(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month, ServerActivity::TIMEZONE);
        $end = $start->addMonth();
        $players = Player::active()->get()->keyBy('id');
        $games = $this->games($start, $end);
        $rated = $games->reject(fn ($g) => in_array((int) $g->queue_id, [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()], true))->values();
        $cards = [];

        if ($games->isNotEmpty()) {
            $scores = $this->scoresFor($rated);

            $cards = array_values(array_filter([
                $this->cover($games),
                $this->mvp($rated, $scores, $players),
                $this->climber($start, $end),
                $this->champions($rated),
                $this->duo($rated, $players),
                $this->bestGame($rated, $scores, $players),
                $this->unlucky($rated, $players),
                $this->habits($games, $players),
                $this->collector($start, $end, $players),
            ]));

            foreach ($cards as &$card) {
                $card['joke'] = $this->joke($month, $card);
            }
            unset($card);
        }

        return ['month' => $start, 'running' => $end->greaterThan(now()), 'cards' => $cards];
    }

    private function query(): Builder
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', Player::active()->select('id'))
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS);
    }

    /** @return Collection<int, object> oldest first */
    private function games(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return $this->query()
            ->where('matches.game_start_at', '>=', $start->utc())
            ->where('matches.game_start_at', '<', $end->utc())
            ->orderBy('matches.game_start_at')
            ->orderBy('match_participants.id')
            ->toBase()
            ->get([
                'match_participants.id', 'match_participants.match_id', 'match_participants.team_id', 'match_participants.player_id',
                'match_participants.champion_id', 'match_participants.champion_name', 'match_participants.win',
                'match_participants.kills', 'match_participants.deaths', 'match_participants.assists',
                'matches.queue_id', 'matches.game_duration as seconds', 'matches.game_start_at as started',
            ]);
    }

    /**
     * @param  Collection<int, object>  $rated
     * @return array<int, int> participant id => score
     */
    private function scoresFor(Collection $rated): array
    {
        $wanted = $rated->pluck('id')->flip();
        $scores = [];

        foreach ($rated->pluck('match_id')->unique()->chunk(200) as $matchIds) {
            foreach ($this->scores->forMatches($matchIds->values()->all()) as $id => $result) {
                if ($wanted->has($id)) {
                    $scores[$id] = $result['score'];
                }
            }
        }

        return $scores;
    }

    /** @param  Collection<int, object>  $games */
    private function cover(Collection $games): array
    {
        $matches = $games->unique('match_id');
        // One result per team of friends, so a five-stack does not count five times.
        $teams = $games->unique(fn ($g) => "{$g->match_id}-{$g->team_id}");

        return [
            'key' => 'cover',
            'title' => 'Achylstic',
            'matches' => $matches->count(),
            'hours' => (int) round($matches->sum('seconds') / 3600),
            'winrate' => (int) round($teams->filter(fn ($g) => (bool) $g->win)->count() / $teams->count() * 100),
            'players' => $games->unique('player_id')->count(),
        ];
    }

    private function mvp(Collection $rated, array $scores, Collection $players): ?array
    {
        $best = $rated->groupBy('player_id')
            ->filter(fn (Collection $own) => $own->count() >= self::MIN_PLAYER_GAMES)
            ->map(fn (Collection $own, int $id) => [
                'player' => $players[$id],
                'score' => (float) $own->avg(fn ($g) => $scores[$g->id] ?? 0),
                'kda' => ($own->sum('kills') + $own->sum('assists')) / max((int) $own->sum('deaths'), 1),
                'games' => $own->count(),
            ])
            ->sort(fn (array $a, array $b) => [$b['score'], $b['games']] <=> [$a['score'], $a['games']])
            ->first();

        return $best === null ? null : ['key' => 'mvp', 'title' => 'MVP bulan ini'] + $best;
    }

    /** Solo/Duo first, Flex when nobody gained there. */
    private function climber(CarbonImmutable $start, CarbonImmutable $end): ?array
    {
        $until = $end->subSecond()->min(CarbonImmutable::now());

        foreach ([RankedQueue::Solo, RankedQueue::Flex] as $queue) {
            $best = $this->climbers->between($queue, $start->utc(), $until->utc())[0] ?? null;

            if ($best !== null && $best['gain'] > 0) {
                $since = CarbonImmutable::instance($best['since'])->setTimezone(ServerActivity::TIMEZONE);

                return [
                    'key' => 'climber', 'title' => 'Si Pendaki', 'player' => $best['player'], 'gain' => $best['gain'],
                    'from' => $best['from'], 'to' => $best['to'], 'queue' => $queue->label(),
                    // Said when the LP history starts later than the month does.
                    'since' => $since->greaterThan($start->addDay()) ? $since : null,
                ];
            }
        }

        return null;
    }

    private function champions(Collection $rated): ?array
    {
        if ($rated->isEmpty()) {
            return null;
        }

        $champions = $rated->groupBy('champion_id')->map(fn (Collection $own) => [
            'id' => (int) $own->first()->champion_id,
            'name' => $own->first()->champion_name,
            'games' => $own->count(),
            'wins' => $own->filter(fn ($g) => (bool) $g->win)->count(),
        ]);
        $popular = $champions->sort(fn (array $a, array $b) => [$b['games'], $b['wins']] <=> [$a['games'], $a['wins']])->first();
        $strong = $champions->filter(fn (array $c) => $c['games'] >= self::MIN_CHAMPION_GAMES)
            ->sort(fn (array $a, array $b) => [$this->pulled($b['wins'], $b['games']), $b['games']] <=> [$this->pulled($a['wins'], $a['games']), $a['games']])
            ->first();

        return [
            'key' => 'champions', 'title' => 'Champion bulan ini', 'popular' => $popular,
            'strong' => $strong === null ? null : $strong + ['winrate' => (int) round($strong['wins'] / $strong['games'] * 100)],
        ];
    }

    private function duo(Collection $rated, Collection $players): ?array
    {
        $pairs = [];

        foreach ($rated->groupBy(fn ($g) => "{$g->match_id}-{$g->team_id}") as $team) {
            $ids = $team->pluck('player_id')->unique()->sort()->values()->all();

            for ($i = 0; $i < count($ids); $i++) {
                for ($j = $i + 1; $j < count($ids); $j++) {
                    $key = "{$ids[$i]}-{$ids[$j]}";
                    $pairs[$key] ??= ['ids' => [$ids[$i], $ids[$j]], 'games' => 0, 'wins' => 0];
                    $pairs[$key]['games']++;
                    $pairs[$key]['wins'] += $team->first()->win ? 1 : 0;
                }
            }
        }

        $best = collect($pairs)
            ->filter(fn (array $p) => $p['games'] >= self::MIN_PAIR_GAMES)
            ->sort(fn (array $a, array $b) => [$this->pulled($b['wins'], $b['games']), $b['games']] <=> [$this->pulled($a['wins'], $a['games']), $a['games']])
            ->first();

        return $best === null ? null : [
            'key' => 'duo', 'title' => 'Duo bulan ini',
            'pair' => [$players[$best['ids'][0]], $players[$best['ids'][1]]],
            'games' => $best['games'], 'wins' => $best['wins'], 'winrate' => (int) round($best['wins'] / $best['games'] * 100),
        ];
    }

    private function bestGame(Collection $rated, array $scores, Collection $players): ?array
    {
        $game = $rated->sort(fn ($a, $b) => [$scores[$b->id] ?? 0, $b->kills + $b->assists, $a->id] <=> [$scores[$a->id] ?? 0, $a->kills + $a->assists, $b->id])->first();

        return $game === null ? null : [
            'key' => 'game', 'title' => 'Game paling gila', 'player' => $players[$game->player_id],
            'champion_id' => (int) $game->champion_id, 'champion' => $game->champion_name,
            'kda' => "{$game->kills}/{$game->deaths}/{$game->assists}", 'score' => $scores[$game->id] ?? 0, 'win' => (bool) $game->win,
            'at' => $this->local($game->started),
        ];
    }

    private function unlucky(Collection $rated, Collection $players): ?array
    {
        $deaths = $rated->sort(fn ($a, $b) => [$b->deaths, $a->id] <=> [$a->deaths, $b->id])->first();

        if ($deaths === null) {
            return null;
        }

        $streak = null;

        foreach ($rated->groupBy('player_id') as $id => $own) {
            $run = 0;

            foreach ($own as $game) {
                $run = $game->win ? 0 : $run + 1;

                if ($run >= self::MIN_LOSS_STREAK && $run > ($streak['length'] ?? 0)) {
                    $streak = ['player' => $players[$id], 'length' => $run];
                }
            }
        }

        return [
            'key' => 'unlucky', 'title' => 'Momen sial',
            'deaths' => ['player' => $players[$deaths->player_id], 'count' => (int) $deaths->deaths, 'champion' => $deaths->champion_name],
            'streak' => $streak,
        ];
    }

    private function habits(Collection $games, Collection $players): array
    {
        $most = fn (Collection $counts) => $counts->countBy('player_id')->sortDesc();
        $busy = $most($games);
        $night = $most($games->filter(fn ($g) => $this->local($g->started)->hour < self::NIGHT_UNTIL_HOUR))
            ->filter(fn (int $count) => $count >= self::MIN_NIGHT_GAMES);

        return [
            'key' => 'habits', 'title' => 'Rajin dan begadang',
            'busy' => ['player' => $players[$busy->keys()->first()], 'count' => $busy->first()],
            'night' => $night->isEmpty() ? null : ['player' => $players[$night->keys()->first()], 'count' => $night->first()],
        ];
    }

    /** Most challenge badges of the weeks that started in this month. */
    private function collector(CarbonImmutable $start, CarbonImmutable $end, Collection $players): ?array
    {
        $best = ChallengeWin::query()
            ->where('week_start', '>=', $start->toDateString())
            ->where('week_start', '<', $end->toDateString())
            ->whereIn('player_id', $players->keys())
            ->get()
            ->groupBy('player_id')
            ->sortByDesc(fn (Collection $wins) => $wins->count())
            ->first();

        return $best === null ? null : [
            'key' => 'collector', 'title' => 'Kolektor lencana', 'player' => $players[$best->first()->player_id], 'count' => $best->count(),
            'badges' => $best->filter(fn (ChallengeWin $w) => isset(ChallengeCatalog::MISSIONS[$w->challenge]))->countBy('challenge')->sortDesc()->all(),
        ];
    }

    private function local(string $utc): CarbonImmutable
    {
        return CarbonImmutable::parse($utc, 'UTC')->setTimezone(ServerActivity::TIMEZONE);
    }

    private function pulled(int $wins, int $games): float
    {
        return ($wins + self::PRIOR_GAMES / 2) / ($games + self::PRIOR_GAMES);
    }

    /**
     * One line per card; it stays while the card is about the same people.
     *
     * @param  array<string, mixed>  $card
     */
    private function joke(string $month, array $card): ?string
    {
        $name = match (true) {
            isset($card['pair']) => "{$card['pair'][0]->name} & {$card['pair'][1]->name}",
            isset($card['player']) => $card['player']->name,
            default => null,
        };

        return Cache::remember(
            'month.quip.'.$month.'.'.$card['key'].'.'.md5((string) $name),
            now()->addDays(400),
            fn () => $this->picker->pick(["month_{$card['key']}"], ['name' => $name]),
        );
    }
}
