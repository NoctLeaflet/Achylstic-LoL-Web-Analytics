<?php

namespace App\Services\Bingo;

use App\Models\BingoBoard;
use App\Models\BingoSquare;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Member;
use App\Services\Discord\DiscordMessages;
use App\Services\Discord\DiscordNotifier;
use App\Services\Fun\DailyGuess;
use App\Services\Stats\PlayerPalette;
use App\Services\Wallet\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Bingo Rebutan": one shared 4 x 4 board per week (Monday to Sunday, Indonesian time). The first game that
 * completes the challenge of a square takes it for the member that played it. Only members with a linked
 * account take part. Squares, full lines and the last square pay at once; the ranks are paid when the week is
 * settled, and the winner gets the "Raja Bingo" title.
 */
final class Bingo
{
    /** Announcements older than this are skipped, so a long outage does not flood Discord afterwards. */
    private const FRESH_DAYS = 3;

    public function __construct(
        private readonly Wallet $wallet,
        private readonly BingoChallenges $challenges,
        private readonly DiscordNotifier $notifier,
        private readonly DiscordMessages $messages,
    ) {}

    /**
     * The 10 lines of the board: 4 rows, 4 columns and 2 diagonals, as square positions (0 to 15).
     *
     * @return array<string, list<int>>
     */
    public static function lines(): array
    {
        $lines = [];

        for ($i = 0; $i < 4; $i++) {
            $lines["r{$i}"] = [$i * 4, $i * 4 + 1, $i * 4 + 2, $i * 4 + 3];
            $lines["c{$i}"] = [$i, $i + 4, $i + 8, $i + 12];
        }

        return $lines + ['d0' => [0, 5, 10, 15], 'd1' => [3, 6, 9, 12]];
    }

    /** Monday 00:00 of the week of $now, in Indonesian time. */
    public function weekStart(?CarbonImmutable $now = null): CarbonImmutable
    {
        return ($now ?? CarbonImmutable::now(DailyGuess::TIMEZONE))->setTimezone(DailyGuess::TIMEZONE)->startOfWeek()->startOfDay();
    }

    /** The board of a week (this week by default); it is made, with its 16 challenges, the first time it is asked for. */
    public function board(?CarbonImmutable $week = null): BingoBoard
    {
        $date = ($week ?? $this->weekStart())->toDateString();
        $board = BingoBoard::where('week_start', $date)->first();

        if ($board !== null) {
            return $board;
        }

        try {
            return DB::transaction(function () use ($date) {
                $board = BingoBoard::create(['week_start' => $date]);

                foreach ($this->pick($date) as $position => $challenge) {
                    $board->squares()->create(['position' => $position, 'challenge' => $challenge]);
                }

                return $board;
            });
        } catch (UniqueConstraintViolationException) {
            return BingoBoard::where('week_start', $date)->firstOrFail();
        }
    }

    /**
     * Challenge keys by position, the same for everybody: the mix of levels of config/bingo.php, shuffled by the week.
     *
     * @return list<string>
     */
    public function pick(string $week): array
    {
        $picked = [];

        foreach ((array) config('bingo.mix') as $level => $count) {
            $keys = collect(config('bingo.challenges'))->filter(fn (array $c) => $c['level'] === $level)->keys();
            $picked = array_merge($picked, $keys->sortBy(fn (string $key) => crc32("{$week}|a|{$key}"))->take((int) $count)->all());
        }

        return collect($picked)->sortBy(fn (string $key) => crc32("{$week}|b|{$key}"))->values()->all();
    }

    /** Members that may play: approved and linked to an account. */
    private function players(): Collection
    {
        return Member::where('status', Member::APPROVED)->whereNotNull('player_id')->with('extraPlayers:id,owner_member_id')->get();
    }

    /**
     * Gives the free squares to the first games that complete them. Safe to run again and again: a taken
     * square is never taken again, and every payment has a unique reference.
     *
     * @return list<BingoSquare> the squares taken in this run
     */
    public function claim(BingoBoard $board): array
    {
        $open = $board->squares()->whereNull('claimed_by_member_id')->get()->keyBy('position');

        if ($open->isEmpty()) {
            return [];
        }

        $start = CarbonImmutable::parse($board->week_start, DailyGuess::TIMEZONE)->startOfDay();
        $end = $start->addWeek();
        $owners = [];

        foreach ($this->players() as $member) {
            foreach ($member->accountIds() as $playerId) {
                $owners[$playerId] = $member;
            }
        }

        if ($owners === []) {
            return [];
        }

        $games = MatchParticipant::whereIn('player_id', array_keys($owners))
            ->whereHas('gameMatch', fn ($query) => $query
                ->where('game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
                ->whereIn('queue_id', (array) config('missions.queues'))
                // A game ends after it started; the exact end is checked below.
                // Dates reach the database in its own timezone.
                ->where('game_start_at', '>=', $start->subHours(6)->setTimezone(config('app.timezone')))
                ->where('game_start_at', '<', $end->setTimezone(config('app.timezone'))))
            ->with('gameMatch.participants')
            ->get()
            ->map(fn (MatchParticipant $game) => [
                'game' => $game,
                'member' => $owners[$game->player_id],
                'end' => $game->gameMatch->game_start_at->copy()->addSeconds($game->gameMatch->game_duration),
                'kda' => ($game->kills + $game->assists) / max($game->deaths, 1),
            ])
            ->filter(fn (array $row) => $row['end']->gte($start) && $row['end']->lt($end))
            // The earliest end comes first; at the very same moment the better game, then the lower member id.
            ->sort(fn (array $a, array $b) => [$a['end']->getTimestamp(), -$a['kda'], $a['member']->id] <=> [$b['end']->getTimestamp(), -$b['kda'], $b['member']->id])
            ->values();

        $perDay = [];

        foreach ($board->squares()->whereNotNull('claimed_by_member_id')->get() as $taken) {
            $key = $taken->claimed_by_member_id.'|'.$taken->claimed_at->copy()->setTimezone(DailyGuess::TIMEZONE)->toDateString();
            $perDay[$key] = ($perDay[$key] ?? 0) + 1;
        }

        $claimed = [];

        foreach ($games as $row) {
            if ($open->isEmpty()) {
                break;
            }

            $key = $row['member']->id.'|'.$row['end']->copy()->setTimezone(DailyGuess::TIMEZONE)->toDateString();

            foreach ($open as $position => $square) {
                if (($perDay[$key] ?? 0) >= (int) config('bingo.per_day')) {
                    break;
                }

                if (! $this->challenges->passes($square->challenge, $row['game'], $row['game']->gameMatch)) {
                    continue;
                }

                $open->forget($position);

                if ($this->take($board, $square, $row)) {
                    $perDay[$key] = ($perDay[$key] ?? 0) + 1;
                    $claimed[] = $square->refresh();
                }
            }
        }

        return $claimed;
    }

    /** @param  array{game: MatchParticipant, member: Member, end: Carbon, kda: float}  $row */
    private function take(BingoBoard $board, BingoSquare $square, array $row): bool
    {
        $game = $row['game'];

        // Only a square nobody took in the meantime can be taken (two runs at the same time).
        $taken = BingoSquare::whereKey($square->id)->whereNull('claimed_by_member_id')->update([
            'claimed_by_member_id' => $row['member']->id,
            'match_id' => $game->gameMatch->match_id,
            'champion_name' => $game->champion_name,
            'score' => "{$game->kills}/{$game->deaths}/{$game->assists}",
            'claimed_at' => $row['end'],
            'updated_at' => now(),
        ]);

        if ($taken === 0) {
            return false;
        }

        $this->reward($board, $square->refresh(), $row['member']);

        return true;
    }

    /** Pays the square, every line it completed and the last square; remembers the lines and the last square on it. */
    private function reward(BingoBoard $board, BingoSquare $square, Member $member): void
    {
        $reward = (array) config('bingo.reward');
        $title = $square->challengeInfo()['title'];

        $this->wallet->add($member, (int) $reward['square'], 'bingo', "Bingo: {$title}", "bingo:{$board->id}:sq:{$square->position}");

        $all = $board->squares()->get()->keyBy('position');
        $lines = 0;

        foreach (self::lines() as $name => $positions) {
            if (in_array($square->position, $positions, true) && collect($positions)->every(fn (int $p) => $all[$p]->claimed_by_member_id === $member->id)) {
                $lines++;
                $this->wallet->add($member, (int) $reward['line'], 'bingo', 'Bingo: garis penuh', "bingo:{$board->id}:line:{$name}");
            }
        }

        $final = $all->every(fn (BingoSquare $s) => $s->claimed_by_member_id !== null);

        if ($final) {
            $this->wallet->add($member, (int) $reward['last'], 'bingo', 'Bingo: kotak pamungkas', "bingo:{$board->id}:last");
        }

        $square->forceFill(['lines' => $lines, 'final' => $final])->save();
    }

    /**
     * Members ranked for a board: most squares, then most lines, then who took their last square first.
     *
     * @param  Collection<int, BingoSquare>  $squares
     * @return list<array{member_id: int, squares: int, lines: int, points: int, last_at: int}>
     */
    public function standings(Collection $squares): array
    {
        $reward = (array) config('bingo.reward');
        $byPosition = $squares->keyBy('position');
        $rows = [];

        foreach ($squares->whereNotNull('claimed_by_member_id') as $square) {
            $id = $square->claimed_by_member_id;
            $rows[$id] ??= ['member_id' => $id, 'squares' => 0, 'lines' => 0, 'points' => 0, 'last_at' => 0];
            $rows[$id]['squares']++;
            $rows[$id]['points'] += (int) $reward['square'];
            $rows[$id]['last_at'] = max($rows[$id]['last_at'], $square->claimed_at->getTimestamp());

            if ($square->final) {
                $rows[$id]['points'] += (int) $reward['last'];
            }
        }

        foreach (self::lines() as $positions) {
            $owner = $byPosition[$positions[0]]->claimed_by_member_id ?? null;

            if ($owner !== null && collect($positions)->every(fn (int $p) => ($byPosition[$p]->claimed_by_member_id ?? null) === $owner)) {
                $rows[$owner]['lines']++;
                $rows[$owner]['points'] += (int) $reward['line'];
            }
        }

        return collect($rows)
            ->sort(fn (array $a, array $b) => [-$a['squares'], -$a['lines'], $a['last_at'], $a['member_id']] <=> [-$b['squares'], -$b['lines'], $b['last_at'], $b['member_id']])
            ->values()->all();
    }

    /**
     * Everything the Bingo page shows.
     *
     * @return array<string, mixed>
     */
    public function panel(?Member $viewer): array
    {
        $palette = app(PlayerPalette::class);
        $color = fn (Member $member) => $member->player_id === null ? '#94a3b8' : $palette->colorFor($member->player_id);
        $board = $this->board();
        $squares = $board->squares()->with('claimer.player')->get();
        $standings = $this->standings($squares);
        $people = $squares->pluck('claimer')->filter()->unique('id')->keyBy('id');

        // Squares that belong to a full line glow on the board.
        $glowing = [];

        foreach (self::lines() as $positions) {
            $owner = $squares->firstWhere('position', $positions[0])?->claimed_by_member_id;

            if ($owner !== null && collect($positions)->every(fn (int $p) => $squares->firstWhere('position', $p)?->claimed_by_member_id === $owner)) {
                $glowing = array_merge($glowing, $positions);
            }
        }

        $end = CarbonImmutable::parse($board->week_start, DailyGuess::TIMEZONE)->addWeek();
        $today = DailyGuess::TIMEZONE;
        $king = ($kingId = $this->kingId()) === null ? null : Member::with('player')->find($kingId);

        $last = BingoBoard::whereNotNull('settled_at')->orderByDesc('week_start')->first();
        $lastRows = [];

        if ($last !== null) {
            $lastStandings = array_slice($this->standings($last->squares()->get()), 0, 3);
            $lastMembers = Member::with('player')->whereIn('id', array_column($lastStandings, 'member_id'))->get()->keyBy('id');
            $lastRows = array_map(fn (array $row) => $row + ['name' => self::name($lastMembers[$row['member_id']]), 'color' => $color($lastMembers[$row['member_id']])], $lastStandings);
        }

        return [
            'cells' => $squares->map(function (BingoSquare $square) use ($color, $glowing) {
                $info = $square->challengeInfo();

                return [
                    'position' => $square->position,
                    'icon' => $info['icon'],
                    'title' => $info['title'],
                    'level' => $info['level'],
                    'taken' => $square->claimed_by_member_id !== null,
                    'name' => $square->claimer === null ? null : self::name($square->claimer),
                    'color' => $square->claimer === null ? null : $color($square->claimer),
                    'champion' => $square->champion_name,
                    'score' => $square->score,
                    'glow' => in_array($square->position, $glowing, true),
                ];
            })->all(),
            'standings' => array_map(fn (array $row) => $row + [
                'name' => self::name($people[$row['member_id']]),
                'color' => $color($people[$row['member_id']]),
                'title' => $people[$row['member_id']]->title_key,
                'me' => $viewer?->id === $row['member_id'],
            ], $standings),
            'filled' => $squares->whereNotNull('claimed_by_member_id')->count(),
            'ends' => $end,
            'left' => (int) max(now()->diffInSeconds($end, false), 0),
            'king' => $king === null ? null : ['name' => self::name($king), 'color' => $color($king)],
            'last' => $lastRows === [] ? null : ['week' => CarbonImmutable::parse($last->week_start, DailyGuess::TIMEZONE), 'rows' => $lastRows],
            'viewer' => $viewer === null ? null : [
                'linked' => $viewer->player_id !== null,
                'today' => $squares->where('claimed_by_member_id', $viewer->id)
                    ->filter(fn (BingoSquare $s) => $s->claimed_at->copy()->setTimezone($today)->isSameDay(now($today)))->count(),
            ],
            'perDay' => (int) config('bingo.per_day'),
            'reward' => (array) config('bingo.reward'),
        ];
    }

    /** The member that holds the Raja Bingo title: the winner of the latest settled week. */
    public function kingId(): ?int
    {
        return BingoBoard::whereNotNull('settled_at')->whereNotNull('king_member_id')->orderByDesc('week_start')->value('king_member_id');
    }

    /**
     * Settles every finished week (after the grace hours): a last look at the games, the ranks are paid and
     * the winner is crowned.
     *
     * @return int weeks settled
     */
    public function settleDue(): int
    {
        $due = BingoBoard::whereNull('settled_at')->get()->filter(
            fn (BingoBoard $board) => CarbonImmutable::parse($board->week_start, DailyGuess::TIMEZONE)
                ->addWeek()->addHours((int) config('bingo.grace_hours'))->isPast()
        );

        foreach ($due as $board) {
            $this->claim($board);
            $this->settle($board);
        }

        return $due->count();
    }

    private function settle(BingoBoard $board): void
    {
        $standings = $this->standings($board->squares()->get());

        DB::transaction(function () use ($board, $standings) {
            foreach ((array) config('bingo.reward.ranks') as $rank => $amount) {
                $row = $standings[$rank - 1] ?? null;
                $member = $row === null ? null : Member::find($row['member_id']);

                if ($member !== null) {
                    $this->wallet->add($member, (int) $amount, 'bingo', "Bingo: juara {$rank} minggu ini", "bingo:{$board->id}:rank:{$rank}");
                }
            }

            $king = isset($standings[0]) ? Member::find($standings[0]['member_id']) : null;

            if ($king !== null) {
                // The title moves on: one holder at a time.
                Member::where('title_key', config('bingo.title.key'))->update(['title_key' => null]);
                $king->forceFill(['title_key' => config('bingo.title.key')])->save();
            }

            $board->forceFill(['king_member_id' => $king?->id, 'settled_at' => now()])->save();
        });
    }

    /** The display name of a member in messages and on the board: the linked player, else the member name. */
    public static function name(Member $member): string
    {
        return (string) ($member->player?->name ?: $member->display_name ?: $member->username);
    }

    /**
     * Tells Discord about the squares that were taken, one embed per square. A square is announced once,
     * and only while it is fresh. A message Discord refuses is tried again by the next run.
     *
     * @return int how many squares were announced
     */
    public function announce(): int
    {
        if (! $this->notifier->enabled()) {
            return 0;
        }

        $pending = BingoSquare::whereNotNull('claimed_by_member_id')->whereNull('announced_at')
            ->with(['claimer.player', 'board'])->orderBy('claimed_at')->get();

        if ($pending->isEmpty()) {
            return 0;
        }

        $fresh = $pending->filter(fn (BingoSquare $square) => $square->claimed_at->gt(now()->subDays(self::FRESH_DAYS)))->values();
        $sent = 0;

        foreach ($fresh->chunk(DiscordNotifier::MAX_EMBEDS) as $chunk) {
            $filled = BingoSquare::whereIn('bingo_board_id', $chunk->pluck('bingo_board_id')->unique())->whereNotNull('claimed_by_member_id')
                ->get()->countBy('bingo_board_id');

            $embeds = $chunk->map(fn (BingoSquare $square) => $this->messages->bingoClaim($square, self::name($square->claimer), (int) $filled->get($square->bingo_board_id, 0)))->all();

            if (! $this->notifier->send($embeds)) {
                return $sent;
            }

            BingoSquare::whereIn('id', $chunk->modelKeys())->update(['announced_at' => now()]);
            $sent += $chunk->count();
        }

        // Squares that are too old to be news are only marked.
        BingoSquare::whereIn('id', $pending->diff($fresh)->modelKeys())->update(['announced_at' => now()]);

        return $sent;
    }

    /** The result of settled weeks goes to Discord once. @return int results announced */
    public function announceResults(): int
    {
        if (! $this->notifier->enabled()) {
            return 0;
        }

        $boards = BingoBoard::whereNotNull('settled_at')->whereNull('result_announced_at')->orderBy('week_start')->get();
        $sent = 0;

        foreach ($boards as $board) {
            $standings = $this->standings($board->squares()->get());

            if ($standings !== [] && $board->settled_at->gt(now()->subDays(self::FRESH_DAYS))) {
                $members = Member::with('player')->whereIn('id', array_column($standings, 'member_id'))->get()->keyBy('id');
                $rows = array_map(fn (array $row) => $row + ['name' => self::name($members[$row['member_id']])], $standings);

                if (! $this->notifier->send([$this->messages->bingoResult($board, $rows)])) {
                    return $sent;
                }

                $sent++;
            }

            $board->forceFill(['result_announced_at' => now()])->save();
        }

        return $sent;
    }

    /**
     * One run of the schedule: this week's board exists, free squares are given, news goes to Discord and
     * finished weeks are settled.
     *
     * @return array{claimed: int, announced: int, settled: int}
     */
    public function tick(): array
    {
        $claimed = 0;

        foreach ([$this->board(), ...BingoBoard::whereNull('settled_at')->where('week_start', '<', $this->weekStart()->toDateString())->get()] as $board) {
            $claimed += count($this->claim($board));
        }

        $settled = $this->settleDue();

        return ['claimed' => $claimed, 'announced' => $this->announce() + $this->announceResults(), 'settled' => $settled];
    }
}
