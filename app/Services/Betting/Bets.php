<?php

namespace App\Services\Betting;

use App\Enums\MatchQueue;
use App\Models\Bet;
use App\Models\GameMatch;
use App\Models\LiveGame;
use App\Models\Member;
use App\Models\Player;
use App\Services\Wallet\InsufficientCoins;
use App\Services\Wallet\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bets on the running game of a friend ("will they win or lose?").
 *
 * There is one market per match, not per friend: when several friends play the same game, every bet
 * is stored against one "anchor" friend, and its side means "the anchor's team wins or loses".
 *
 * The stake is taken from the wallet when the bet is placed. Every bet is against the system at
 * the odds shown (see Odds), locked at that moment. Betting closes BET_WINDOW minutes into the game.
 * Once the finished match is stored, a won bet pays stake x odds. A remake, or a game that never
 * shows up, refunds the stake. (The `matched` column holds the stake that is in play.)
 */
final class Bets
{
    public function __construct(private readonly Wallet $wallet, private readonly Odds $odds) {}

    public function matchId(Player $player, int $gameId): string
    {
        return strtoupper($player->platform).'_'.$gameId;
    }

    /** Only a mode whose finished match gets stored can be paid out. */
    public static function allowsQueue(?int $queueId): bool
    {
        $mode = MatchQueue::fromQueueId($queueId);

        return $mode !== null
            && in_array($mode, MatchQueue::tracked(), true)
            && ! in_array($queueId, (array) config('betting.closed_queues'), true);
    }

    public function closesAt(LiveGame $live): Carbon
    {
        return $live->started_at->copy()->addMinutes((int) config('betting.window_minutes'));
    }

    /**
     * Places a bet on the running game of a friend.
     *
     * @throws ValidationException
     */
    public function place(Member $member, int $liveGameId, string $side, int $stake): Bet
    {
        $this->wallet->ensureStart($member);
        $live = LiveGame::current()->with('player')->find($liveGameId);

        if ($live === null) {
            $this->fail('Game ini sudah tidak berjalan.');
        }

        if (! self::allowsQueue($live->queue_id)) {
            $this->fail('Mode game ini tidak bisa dipasangi taruhan.');
        }

        if (now()->gte($this->closesAt($live))) {
            $this->fail('Taruhan untuk game ini sudah ditutup.');
        }

        $min = (int) config('betting.min_stake');

        if ($stake < $min) {
            $this->fail('Taruhan minimal '.$min.' Poro Coin.');
        }

        $member->refresh();

        if ($stake > $member->coins) {
            $this->fail('Saldo tidak cukup untuk taruhan sebesar itu.');
        }

        $matchId = $this->matchId($live->player, $live->game_id);

        // Several friends in one game share the market: store the bet from the anchor's point of view.
        $group = LiveGame::current()->with('player')->where('game_id', $live->game_id)->get();
        $anchor = $this->anchor($matchId, $group);

        if ($anchor !== null && $anchor->id !== $live->id) {
            if ($this->opposes($anchor, $live->player)) {
                $side = $side === 'win' ? 'lose' : 'win';
            }

            $live = $anchor;
        }

        if (Bet::where('member_id', $member->id)->where('match_id', $matchId)->exists()) {
            $this->fail('Kamu sudah bertaruh di game ini.');
        }

        if ($this->againstOwnTeam($member, $live, $side)) {
            $this->fail('Kamu tidak boleh menebak kekalahan timmu sendiri.');
        }

        $odds = $this->prices($live, $group)[$side];

        try {
            return DB::transaction(function () use ($member, $live, $side, $stake, $matchId, $odds) {
                $bet = Bet::create([
                    'member_id' => $member->id, 'player_id' => $live->player_id, 'game_id' => $live->game_id,
                    'match_id' => $matchId, 'queue_id' => $live->queue_id, 'champion_id' => $live->champion_id,
                    'side' => $side, 'odds' => $odds, 'stake' => $stake, 'status' => Bet::OPEN,
                    'game_started_at' => $live->started_at, 'closes_at' => $this->closesAt($live),
                ]);

                $this->wallet->add($member, -$stake, 'bet', 'Taruhan: '.$live->player->name.($side === 'win' ? ' menang' : ' kalah').' · '.number_format($odds, 2, ',', '.').'x', 'bet:'.$bet->id);

                return $bet;
            });
        } catch (InsufficientCoins) {
            $this->fail('Saldo tidak cukup untuk taruhan sebesar itu.');
        } catch (UniqueConstraintViolationException) {
            $this->fail('Kamu sudah bertaruh di game ini.');
        }
    }

    /**
     * True when the bet would need the member's own (linked) player to lose: betting "lose" on the
     * own team, or "win" on the other team. Stops anyone from throwing a game for coins.
     */
    public function againstOwnTeam(Member $member, LiveGame $live, string $side): bool
    {
        if ($member->player_id === null) {
            return false;
        }

        $participants = collect($live->participants ?? []);
        $mine = $participants->firstWhere('puuid', $member->player?->puuid)['team_id'] ?? null;
        $theirs = $participants->firstWhere('puuid', $live->player->puuid)['team_id'] ?? null;

        if ($mine === null || $theirs === null) {
            // The linked player is the friend of this very game, or is not in it.
            return $member->player_id === $live->player_id && $side === 'lose';
        }

        return $mine === $theirs ? $side === 'lose' : $side === 'win';
    }

    /**
     * Closes the betting of games that passed their closing time.
     *
     * @return int bets locked
     */
    public function lockDue(): int
    {
        $locked = 0;

        foreach (Bet::where('status', Bet::OPEN)->where('closes_at', '<=', now())->get() as $bet) {
            $bet->forceFill(['matched' => $bet->stake, 'status' => Bet::LOCKED, 'locked_at' => now()])->save();
            $locked++;
        }

        return $locked;
    }

    /**
     * Pays the bets of games that finished (the match is stored), and refunds the ones of
     * remakes and of games that never showed up.
     *
     * @return int bets settled
     */
    public function settle(): int
    {
        $this->lockDue();
        $settled = 0;

        foreach (Bet::where('status', Bet::LOCKED)->with('member')->get() as $bet) {
            $match = GameMatch::where('match_id', $bet->match_id)->first();

            if ($match === null) {
                if ($bet->game_started_at->lt(now()->subHours((int) config('betting.refund_after_hours')))) {
                    $this->finish($bet, 'refunded', $bet->matched, 'Taruhan dikembalikan (game tidak tercatat)');
                    $settled++;
                }

                continue;
            }

            $participant = $match->participants()->where('player_id', $bet->player_id)->first();

            if ($participant === null || $match->isRemake()) {
                $this->finish($bet, 'refunded', $bet->matched, 'Taruhan dikembalikan (game remake)');
            } elseif (($bet->side === 'win') === (bool) $participant->win) {
                $this->finish($bet, 'won', self::payout($bet->matched, $bet->odds), 'Taruhan menang: '.$bet->player->name);
            } else {
                $this->finish($bet, 'lost', 0, '');
            }

            $settled++;
        }

        return $settled;
    }

    private function finish(Bet $bet, string $outcome, int $payout, string $label): void
    {
        DB::transaction(function () use ($bet, $outcome, $payout, $label) {
            if ($payout > 0) {
                $this->wallet->add($bet->member, $payout, $outcome === 'won' ? 'bet_win' : 'bet_refund', $label, 'bet-result:'.$bet->id);
            }

            $bet->forceFill(['status' => Bet::SETTLED, 'outcome' => $outcome, 'payout' => $payout, 'settled_at' => now()])->save();
        });
    }

    /**
     * Everything the betting popup on the Live page shows.
     *
     * @return array{games: list<array<string, mixed>>, mine: Collection<int, Bet>, ranking: list<array{name: string, net: int, me: bool}>, min: int}
     */
    public function panel(?Member $member): array
    {
        $this->lockDue();
        $lives = LiveGame::current()->with('player')->orderBy('started_at')->get()
            ->filter(fn (LiveGame $live) => self::allowsQueue($live->queue_id))->values();

        $bets = Bet::with('member')->whereIn('match_id', $lives->map(fn (LiveGame $l) => $this->matchId($l->player, $l->game_id)))->get();

        $games = $lives->groupBy(fn (LiveGame $l) => $this->matchId($l->player, $l->game_id))
            ->map(function (Collection $group, string $matchId) use ($bets, $member) {
                $live = $this->anchor($matchId, $group);
                [$rivals, $allies] = $group->sortBy(fn (LiveGame $l) => $l->id === $live->id ? 0 : 1)
                    ->partition(fn (LiveGame $l) => $this->opposes($live, $l->player));

                $forMatch = $bets->where('match_id', $matchId);
                // A bet stored against a friend of the other team counts for the opposite side here.
                $sideOf = fn (Bet $bet) => $rivals->contains('player_id', $bet->player_id)
                    ? ($bet->side === 'win' ? 'lose' : 'win')
                    : $bet->side;

                $win = (int) $forMatch->filter(fn (Bet $b) => $sideOf($b) === 'win')->sum('stake');
                $lose = (int) $forMatch->filter(fn (Bet $b) => $sideOf($b) === 'lose')->sum('stake');
                $closes = $this->closesAt($live);
                $prices = $this->prices($live, $group);
                $mine = $member === null ? null : $forMatch->firstWhere('member_id', $member->id);

                return [
                    'live' => $live,
                    'friend' => $live->player,
                    'allies' => $allies->values()->all(),
                    'rivals' => $rivals->values()->all(),
                    'queue' => MatchQueue::fromQueueId($live->queue_id)?->label() ?? 'Game',
                    'elapsed' => max((int) $live->started_at->diffInSeconds(now(), true), 0),
                    'closes_in' => max((int) now()->diffInSeconds($closes, false), 0),
                    'open' => now()->lt($closes),
                    'win' => $win,
                    'lose' => $lose,
                    'win_count' => $forMatch->filter(fn (Bet $b) => $sideOf($b) === 'win')->count(),
                    'lose_count' => $forMatch->filter(fn (Bet $b) => $sideOf($b) === 'lose')->count(),
                    'odds_win' => $prices['win'],
                    'odds_lose' => $prices['lose'],
                    'bettors' => $forMatch->sortBy('id')->map(fn (Bet $b) => ['name' => $b->member->display_name, 'title' => $b->member->title_key, 'side' => $sideOf($b), 'stake' => $b->stake])->values()->all(),
                    'mine' => $mine,
                    'mine_side' => $mine === null ? null : $sideOf($mine),
                    'no_win' => $member !== null && $this->againstOwnTeam($member, $live, 'win'),
                    'no_lose' => $member !== null && $this->againstOwnTeam($member, $live, 'lose'),
                ];
            })->values()->all();

        return [
            'games' => $games,
            'mine' => $member === null ? collect() : Bet::with('player')->where('member_id', $member->id)->orderByDesc('id')->limit(15)->get(),
            'ranking' => $this->ranking($member),
            'min' => (int) config('betting.min_stake'),
        ];
    }

    /**
     * Net coins won this week (Monday on, Indonesian time) from settled bets.
     *
     * @return list<array{name: string, net: int, me: bool}>
     */
    public function ranking(?Member $member): array
    {
        $since = $this->wallet->weekStart()->copy()->utc();

        return Bet::with('member')->where('status', Bet::SETTLED)->whereIn('outcome', ['won', 'lost'])
            ->where('settled_at', '>=', $since)->get()
            ->groupBy('member_id')
            ->map(fn (Collection $bets) => [
                'name' => $bets->first()->member->display_name,
                'net' => (int) $bets->sum(fn (Bet $b) => $b->outcome === 'won' ? $b->payout - $b->matched : -$b->matched),
                'me' => $member !== null && $bets->first()->member_id === $member->id,
            ])
            ->sortByDesc('net')->values()->take(10)->all();
    }

    /** Coins paid for a won bet, counted in cents of the odds so float rounding never costs a coin. */
    public static function payout(int $stake, float $odds): int
    {
        return intdiv($stake * (int) round($odds * 100), 100);
    }

    /**
     * The odds of both sides, seen from the anchor's team.
     *
     * @param  Collection<int, LiveGame>  $lives  the running games (one per friend) of this match
     * @return array{win: float, lose: float}
     */
    private function prices(LiveGame $anchor, Collection $lives): array
    {
        [$rivals, $allies] = $lives->partition(fn (LiveGame $l) => $this->opposes($anchor, $l->player));
        $chance = $this->odds->chance($allies->pluck('player_id')->all(), $rivals->pluck('player_id')->all());

        return ['win' => Odds::price($chance), 'lose' => Odds::price(1 - $chance)];
    }

    /**
     * The friend all bets of a match are stored against: the one already bet on, else the lowest id.
     *
     * @param  Collection<int, LiveGame>  $lives  the running games (one per friend) of this match
     */
    private function anchor(string $matchId, Collection $lives): ?LiveGame
    {
        $betOn = Bet::where('match_id', $matchId)->orderBy('id')->value('player_id');

        return $lives->firstWhere('player_id', $betOn) ?? $lives->sortBy('player_id')->first();
    }

    /** True when $player is on the other team than the friend of $anchor. */
    private function opposes(LiveGame $anchor, Player $player): bool
    {
        $participants = collect($anchor->participants ?? []);
        $mine = $participants->firstWhere('puuid', $anchor->player->puuid)['team_id'] ?? null;
        $theirs = $participants->firstWhere('puuid', $player->puuid)['team_id'] ?? null;

        return $mine !== null && $theirs !== null && $mine !== $theirs;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['stake' => $message]);
    }
}
