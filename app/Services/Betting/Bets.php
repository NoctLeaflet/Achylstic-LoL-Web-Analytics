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
 * The stake is taken from the wallet when the bet is placed. When betting closes
 * (BET_WINDOW minutes into the game) bets of the two sides are matched against each
 * other, the system playing the opponent for up to `system_cover` coins; the part
 * of a stake without an opponent goes straight back. Once the finished match is
 * stored, a won bet pays twice its matched part. A remake, or a game that never
 * shows up, refunds the matched part.
 */
final class Bets
{
    public function __construct(private readonly Wallet $wallet) {}

    /**
     * How a game's bets pair up. Pure arithmetic, also used for the preview in the popup.
     *
     * @return array{matched: int, system: int, win_ratio: float, lose_ratio: float}
     */
    public static function match(int $win, int $lose, int $cover): array
    {
        $big = max($win, $lose);
        $small = min($win, $lose);
        $system = $big > $small ? min($cover, $big - $small) : 0;
        $matched = $small + $system;

        return [
            'matched' => $matched,
            'system' => $system,
            'win_ratio' => $win > 0 ? min(1.0, $matched / $win) : 0.0,
            'lose_ratio' => $lose > 0 ? min(1.0, $matched / $lose) : 0.0,
        ];
    }

    public function matchId(Player $player, int $gameId): string
    {
        return strtoupper($player->platform).'_'.$gameId;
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

        if (Bet::where('member_id', $member->id)->where('match_id', $matchId)->exists()) {
            $this->fail('Kamu sudah bertaruh di game ini.');
        }

        if ($this->againstOwnTeam($member, $live, $side)) {
            $this->fail('Kamu tidak boleh menebak kekalahan timmu sendiri.');
        }

        try {
            return DB::transaction(function () use ($member, $live, $side, $stake, $matchId) {
                $bet = Bet::create([
                    'member_id' => $member->id, 'player_id' => $live->player_id, 'game_id' => $live->game_id,
                    'match_id' => $matchId, 'queue_id' => $live->queue_id, 'champion_id' => $live->champion_id,
                    'side' => $side, 'stake' => $stake, 'status' => Bet::OPEN,
                    'game_started_at' => $live->started_at, 'closes_at' => $this->closesAt($live),
                ]);

                $this->wallet->add($member, -$stake, 'bet', 'Taruhan: '.$live->player->name.($side === 'win' ? ' menang' : ' kalah'), 'bet:'.$bet->id);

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
     * Closes the betting of games that passed their closing time: pairs the bets and refunds
     * the part without an opponent.
     *
     * @return int bets locked
     */
    public function lockDue(): int
    {
        $locked = 0;

        Bet::where('status', Bet::OPEN)->where('closes_at', '<=', now())
            ->get()->groupBy(fn (Bet $bet) => $bet->match_id.'|'.$bet->player_id)
            ->each(function (Collection $group) use (&$locked) {
                DB::transaction(function () use ($group, &$locked) {
                    $win = (int) $group->where('side', 'win')->sum('stake');
                    $lose = (int) $group->where('side', 'lose')->sum('stake');
                    $pairing = self::match($win, $lose, (int) config('betting.system_cover'));

                    foreach ($group as $bet) {
                        $ratio = $bet->side === 'win' ? $pairing['win_ratio'] : $pairing['lose_ratio'];
                        $matched = $ratio >= 1.0 ? $bet->stake : (int) floor($bet->stake * $ratio);
                        $back = $bet->stake - $matched;

                        $bet->forceFill(['matched' => $matched, 'status' => Bet::LOCKED, 'locked_at' => now()])->save();

                        if ($back > 0) {
                            $this->wallet->add($bet->member, $back, 'bet_refund', 'Taruhan tanpa lawan dikembalikan', 'bet-unmatched:'.$bet->id);
                        }

                        $locked++;
                    }
                });
            });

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
                $this->finish($bet, 'won', $bet->matched * 2, 'Taruhan menang: '.$bet->player->name);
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
     * @return array{games: list<array<string, mixed>>, mine: Collection<int, Bet>, ranking: list<array{name: string, net: int, me: bool}>, cover: int, min: int}
     */
    public function panel(?Member $member): array
    {
        $this->lockDue();
        $cover = (int) config('betting.system_cover');
        $lives = LiveGame::current()->with('player')->orderBy('started_at')->get();

        $bets = Bet::with('member')->whereIn('match_id', $lives->map(fn (LiveGame $l) => $this->matchId($l->player, $l->game_id)))->get();

        $games = $lives->map(function (LiveGame $live) use ($bets, $member, $cover) {
            $matchId = $this->matchId($live->player, $live->game_id);
            $forFriend = $bets->where('match_id', $matchId)->where('player_id', $live->player_id);
            $win = (int) $forFriend->where('side', 'win')->sum('stake');
            $lose = (int) $forFriend->where('side', 'lose')->sum('stake');
            $closes = $this->closesAt($live);
            $mine = $member === null ? null : $bets->where('match_id', $matchId)->firstWhere('member_id', $member->id);

            return [
                'live' => $live,
                'friend' => $live->player,
                'queue' => MatchQueue::fromQueueId($live->queue_id)?->label() ?? 'Game',
                'elapsed' => max((int) $live->started_at->diffInSeconds(now(), true), 0),
                'closes_in' => max((int) now()->diffInSeconds($closes, false), 0),
                'open' => now()->lt($closes),
                'win' => $win,
                'lose' => $lose,
                'win_count' => $forFriend->where('side', 'win')->count(),
                'lose_count' => $forFriend->where('side', 'lose')->count(),
                'pairing' => self::match($win, $lose, $cover),
                'bettors' => $forFriend->sortBy('id')->map(fn (Bet $b) => ['name' => $b->member->display_name, 'title' => $b->member->title_key, 'side' => $b->side, 'stake' => $b->stake])->values()->all(),
                'mine' => $mine,
                'no_win' => $member !== null && $this->againstOwnTeam($member, $live, 'win'),
                'no_lose' => $member !== null && $this->againstOwnTeam($member, $live, 'lose'),
            ];
        })->values()->all();

        return [
            'games' => $games,
            'mine' => $member === null ? collect() : Bet::with('player')->where('member_id', $member->id)->orderByDesc('id')->limit(15)->get(),
            'ranking' => $this->ranking($member),
            'cover' => $cover,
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
                'net' => (int) $bets->sum(fn (Bet $b) => $b->outcome === 'won' ? $b->matched : -$b->matched),
                'me' => $member !== null && $bets->first()->member_id === $member->id,
            ])
            ->sortByDesc('net')->values()->take(10)->all();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['stake' => $message]);
    }
}
