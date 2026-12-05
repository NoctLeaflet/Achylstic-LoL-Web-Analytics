<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Enums\RankedQueue;
use App\Models\GameMatch;
use App\Models\LiveGame;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Discord\QuipPicker;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Everything the landing page shows about the group: the headline numbers, who is
 * in a game, the three highlights of the week, the top of the leaderboard and the
 * latest matches. Reads only the database.
 */
final class HomeOverview
{
    public const WEEK_DAYS = 7;

    /** Pairs need this many games together in the week to be called the best duo. */
    public const DUO_MIN_GAMES = 3;

    public const PODIUM_SIZE = 3;

    public const RECENT_MATCHES = 4;

    public function __construct(
        private readonly ClimberOfTheWeek $climbers,
        private readonly WeeklyHighlights $weekly,
        private readonly PairStats $pairs,
        private readonly LeaderboardBuilder $leaderboard,
        private readonly GameRows $rows,
        private readonly DataDragonService $ddragon,
        private readonly QuipPicker $quips,
    ) {}

    /**
     * @return array{players: int, matches: int, hours: int, kills: int}
     */
    public function totals(): array
    {
        return [
            'players' => Player::active()->count(),
            'matches' => GameMatch::count(),
            'hours' => (int) round(GameMatch::query()->withoutRemakes()->sum('game_duration') / 3600),
            'kills' => (int) MatchParticipant::query()
                ->whereHas('player', fn ($q) => $q->where('is_active', true))
                ->whereHas('gameMatch', fn ($q) => $q->withoutRemakes())
                ->sum('kills'),
        ];
    }

    /**
     * The friends who are in a game right now, or null when nobody is.
     *
     * @return array{players: list<Player>, title: string, detail: string}|null
     */
    public function live(): ?array
    {
        $live = LiveGame::current()
            ->whereHas('player', fn ($q) => $q->where('is_active', true))
            ->with('player')
            ->orderBy('started_at')
            ->orderBy('id')
            ->get();

        if ($live->isEmpty()) {
            return null;
        }

        $players = $live->pluck('player')->all();
        $games = $live->unique('game_id');
        $first = $games->first();
        $minutes = (int) max($first->started_at?->diffInMinutes(now(), true) ?? 0, 0);

        return [
            'players' => $players,
            'title' => count($players) === 1 ? "{$players[0]->name} sedang main" : count($players).' teman sedang main',
            'detail' => $games->count() === 1
                ? (MatchQueue::fromQueueId($first->queue_id)?->label() ?? 'Game')." · sudah {$minutes} menit"
                : $games->count().' game sedang berlangsung',
        ];
    }

    /**
     * The cards of "this week": the biggest climber, the best single game and the
     * best pair. A card is left out when the week has nothing to show for it.
     *
     * @return list<array{kind: string, label: string, players: list<Player>, title: string, detail: string, url: string, splash: string|null, joke: string|null}>
     */
    public function highlights(?Carbon $now = null): array
    {
        $now ??= now();

        return array_values(array_filter([
            $this->climberCard($now),
            $this->wildGameCard($now),
            $this->duoCard($now),
        ]));
    }

    /**
     * The top of the Solo/Duo leaderboard, or of Flex while nobody has a Solo/Duo rank.
     *
     * @return array{queue: RankedQueue, rows: list<array<string, mixed>>}|null
     */
    public function podium(): ?array
    {
        foreach ([RankedQueue::Solo, RankedQueue::Flex] as $queue) {
            $ranked = array_values(array_filter($this->leaderboard->rows($queue), fn (array $row) => $row['position'] !== null));

            if ($ranked !== []) {
                return ['queue' => $queue, 'rows' => array_slice($ranked, 0, self::PODIUM_SIZE)];
            }
        }

        return null;
    }

    /**
     * The latest matches of the group, one line each: the friend with the best score
     * stands for the match, "others" counts the other friends who were in it.
     *
     * @return list<array{game: array<string, mixed>, others: int}>
     */
    public function recent(): array
    {
        $tracked = fn ($q) => $q->where('is_active', true);

        $matchIds = GameMatch::query()
            ->withoutRemakes()
            ->whereHas('participants.player', $tracked)
            ->orderByDesc('game_start_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_MATCHES)
            ->pluck('id');

        $participants = MatchParticipant::query()
            ->whereIn('match_id', $matchIds)
            ->whereHas('player', $tracked)
            ->with(['gameMatch', 'player'])
            ->get();

        return $this->rows->build($participants)
            ->groupBy('match_id')
            ->map(fn (Collection $games) => [
                'game' => $games->sortBy([['score', 'desc'], ['id', 'asc']])->first(),
                'others' => $games->count() - 1,
            ])
            ->sortByDesc(fn (array $row) => $row['game']['started_at'])
            ->values()
            ->all();
    }

    /** When the newest stored match ended, or null without any match. */
    public function lastGameEndedAt(): ?Carbon
    {
        $match = GameMatch::query()->orderByDesc('game_start_at')->first();

        return $match?->game_start_at->copy()->addSeconds($match->game_duration);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function climberCard(Carbon $now): ?array
    {
        $best = null;

        foreach ([RankedQueue::Solo, RankedQueue::Flex] as $queue) {
            $climber = $this->climbers->climber($queue, $now, self::WEEK_DAYS);

            if ($climber !== null && ($best === null || $climber['gain'] > $best['gain'])) {
                $best = $climber + ['queue' => $queue];
            }
        }

        if ($best === null) {
            return null;
        }

        $player = $best['player'];

        return [
            'kind' => 'climber',
            'label' => '📈 Climber of the week',
            'players' => [$player],
            'title' => $player->name,
            'detail' => "+{$best['gain']} LP dalam ".self::WEEK_DAYS.' hari · '.MatchQueue::from($best['queue']->slug())->label(),
            'url' => route('players.show', $player),
            'splash' => $this->favouriteSplash($player, $now),
            'joke' => $this->joke('climber', (string) $player->id, ['name' => $player->name]),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function wildGameCard(Carbon $now): ?array
    {
        $pick = collect($this->weekly->build($now)['best'])->firstWhere('key', 'carry');

        if ($pick === null) {
            return null;
        }

        $game = $pick['game'];

        return [
            'kind' => 'game',
            'label' => '🔥 Game paling gila',
            'players' => [$game['player']],
            'title' => $game['player']->name,
            'detail' => "{$game['kills']} / {$game['deaths']} / {$game['assists']} {$game['champion_name']} · skor {$game['score']}",
            'url' => route('matches.show', $game['match_id']),
            'splash' => $this->ddragon->championSplash($game['champion_name'], $game['champion_id']),
            'joke' => $this->joke('game', (string) $game['id'], ['name' => $game['player']->name, 'champ' => $game['champion_name']]),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function duoCard(Carbon $now): ?array
    {
        $players = Player::active()->get()->keyBy('id');

        $pair = collect($this->pairs->among($players->keys()->all(), null, $now->copy()->subDays(self::WEEK_DAYS)))
            ->filter(fn (array $pair) => $pair['together']['games'] >= self::DUO_MIN_GAMES && $pair['together']['winrate'] >= 50)
            ->sort(fn (array $x, array $y) => [$y['together']['winrate'], $y['together']['games']] <=> [$x['together']['winrate'], $x['together']['games']])
            ->first();

        if ($pair === null) {
            return null;
        }

        [$a, $b] = [$players[$pair['a']], $players[$pair['b']]];

        return [
            'kind' => 'duo',
            'label' => '💞 Duo paling klop',
            'players' => [$a, $b],
            'title' => "{$a->name} & {$b->name}",
            'detail' => round($pair['together']['winrate'])."% menang dari {$pair['together']['games']} game",
            'url' => route('duos'),
            'splash' => $this->favouriteSplash($a, $now),
            'joke' => $this->joke('duo', "{$a->id}-{$b->id}", []),
        ];
    }

    /** Splash art of the champion the player used most this week, or ever when the week is empty. */
    private function favouriteSplash(Player $player, Carbon $now): ?string
    {
        $champion = fn (?Carbon $since) => MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $player->id)
            ->when($since, fn ($q) => $q->where('matches.game_start_at', '>=', $since))
            ->groupBy('match_participants.champion_id', 'match_participants.champion_name')
            ->selectRaw('match_participants.champion_id, match_participants.champion_name, COUNT(*) as games')
            ->orderByDesc('games')
            ->orderBy('match_participants.champion_name')
            ->first();

        $row = $champion($now->copy()->subDays(self::WEEK_DAYS)) ?? $champion(null);

        return $row ? $this->ddragon->championSplash($row->champion_name, (int) $row->champion_id) : null;
    }

    /**
     * A line under a highlight; it stays as long as the same player (or game) holds the card.
     *
     * @param  array<string, string>  $values
     */
    private function joke(string $kind, string $subject, array $values): ?string
    {
        return Cache::remember(
            "home.quip.{$kind}.{$subject}",
            now()->addDays(self::WEEK_DAYS),
            fn () => $this->quips->pick(["home_{$kind}"], $values),
        );
    }
}
