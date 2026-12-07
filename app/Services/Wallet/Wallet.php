<?php

namespace App\Services\Wallet;

use App\Models\CoinTransaction;
use App\Models\GuessPlay;
use App\Models\Member;
use App\Services\Fun\DailyGuess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Poro Coin. Every change of a balance goes through add(), which writes one ledger row
 * and the new balance in one database transaction. A grant with a `ref` can only happen
 * once per member, so double clicks and parallel requests cannot pay twice.
 */
final class Wallet
{
    private const MODE_LABELS = [
        'skill' => 'Tebak skill', 'splash' => 'Tebak splash', 'hints' => 'Tebak petunjuk', 'quiz' => 'Kuis grup',
    ];

    public function today(): Carbon
    {
        return now(DailyGuess::TIMEZONE)->startOfDay();
    }

    /** Gives the starting coins once (also to members approved before the wallet existed). */
    public function ensureStart(Member $member): void
    {
        $this->add($member, (int) config('wallet.start'), 'start', 'Koin awal', 'start');
    }

    /**
     * @return array{amount: int, day: int, streak: int, claimed: bool, days: list<array{day: int, amount: int}>}
     */
    public function daily(Member $member): array
    {
        $today = $this->today();
        $claimed = $this->has($member, 'daily:'.$today->toDateString());
        $yesterday = $this->streakOf($member, $today->copy()->subDay());
        $streak = $claimed ? $this->streakOf($member, $today) : $yesterday;
        $day = $claimed ? $streak : $yesterday + 1;

        return [
            'amount' => $this->dailyAmount($day),
            'day' => min($day, (int) config('wallet.daily.max_day')),
            'streak' => $streak,
            'claimed' => $claimed,
            'days' => array_map(fn (int $d) => ['day' => $d, 'amount' => $this->dailyAmount($d)], range(1, (int) config('wallet.daily.max_day'))),
        ];
    }

    public function claimDaily(Member $member): ?CoinTransaction
    {
        $today = $this->today();
        $day = $this->streakOf($member, $today->copy()->subDay()) + 1;

        return $this->add($member, $this->dailyAmount($day), 'daily', 'Bonus harian · hari ke-'.$day, 'daily:'.$today->toDateString());
    }

    public function weekStart(): Carbon
    {
        return $this->today()->startOfWeek();
    }

    public function weeklyClaimed(Member $member): bool
    {
        return $this->has($member, 'weekly:'.$this->weekStart()->toDateString());
    }

    public function claimWeekly(Member $member): ?CoinTransaction
    {
        return $this->add($member, (int) config('wallet.weekly'), 'weekly', 'Bonus mingguan', 'weekly:'.$this->weekStart()->toDateString());
    }

    public function canClaimEmergency(Member $member): bool
    {
        return $member->coins < (int) config('wallet.emergency.below')
            && ! $this->has($member, 'emergency:'.$this->weekStart()->toDateString());
    }

    public function claimEmergency(Member $member): ?CoinTransaction
    {
        // Checked again under the lock inside add(), so the balance cannot be gamed by racing requests.
        return $this->add(
            $member, (int) config('wallet.emergency.amount'), 'emergency', 'Dana darurat',
            'emergency:'.$this->weekStart()->toDateString(), onlyBelow: (int) config('wallet.emergency.below'),
        );
    }

    /**
     * Finished Tebak and Kuis plays of the linked player whose points were not turned into coins yet.
     *
     * @return list<GuessPlay>
     */
    public function exchangeable(Member $member): array
    {
        if ($member->player_id === null) {
            return [];
        }

        $done = CoinTransaction::where('member_id', $member->id)->where('type', 'points')->pluck('ref')->all();

        return GuessPlay::where('player_id', $member->player_id)
            ->where('finished', true)->where('points', '>', 0)
            ->orderBy('id')->get()
            ->reject(fn (GuessPlay $play) => in_array('play:'.$play->id, $done, true))
            ->values()->all();
    }

    /** Turns every waiting point into coins. Returns the coins gained. */
    public function exchangePoints(Member $member): int
    {
        $gained = 0;

        foreach ($this->exchangeable($member) as $play) {
            $coins = $play->points * (int) config('wallet.points_rate');
            $label = 'Tukar poin '.(self::MODE_LABELS[$play->mode] ?? $play->mode).' · '.$play->play_date;

            if ($this->add($member, $coins, 'points', $label, 'play:'.$play->id)) {
                $gained += $coins;
            }
        }

        return $gained;
    }

    /**
     * Adds coins and one ledger row. Returns null when this `ref` was already paid (or the guard failed).
     * A spend that would leave the balance below zero throws InsufficientCoins, unless $allowNegative is set.
     */
    public function add(Member $member, int $amount, string $type, string $label, ?string $ref, ?int $onlyBelow = null, bool $allowNegative = false): ?CoinTransaction
    {
        try {
            return DB::transaction(function () use ($member, $amount, $type, $label, $ref, $onlyBelow, $allowNegative) {
                $locked = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

                if ($ref !== null && CoinTransaction::where('member_id', $locked->id)->where('ref', $ref)->exists()) {
                    return null;
                }

                if ($onlyBelow !== null && $locked->coins >= $onlyBelow) {
                    return null;
                }

                // Only the bank collecting a loan may push a balance below zero; every other spend is refused.
                // Earning while the balance is negative is fine: it only brings the balance closer to zero.
                if ($amount < 0 && ! $allowNegative && $locked->coins + $amount < 0) {
                    throw new InsufficientCoins('Saldo tidak cukup.');
                }

                $balance = $locked->coins + $amount;
                $locked->forceFill(['coins' => $balance])->save();

                $row = CoinTransaction::create([
                    'member_id' => $locked->id, 'amount' => $amount, 'balance_after' => $balance,
                    'type' => $type, 'label' => $label, 'ref' => $ref, 'created_at' => now(),
                ]);

                $member->coins = $balance;

                return $row;
            });
        } catch (UniqueConstraintViolationException) {
            // A parallel request paid the same ref first.
            $member->refresh();

            return null;
        }
    }

    private function has(Member $member, string $ref): bool
    {
        return CoinTransaction::where('member_id', $member->id)->where('ref', $ref)->exists();
    }

    /** The length of the daily streak that ends on $day (0 when that day was not claimed). */
    private function streakOf(Member $member, Carbon $day): int
    {
        $refs = CoinTransaction::where('member_id', $member->id)->where('type', 'daily')->pluck('ref')->flip();
        $streak = 0;
        $cursor = $day->copy();

        while ($refs->has('daily:'.$cursor->toDateString())) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }

    private function dailyAmount(int $day): int
    {
        $config = config('wallet.daily');

        return $config['base'] + $config['step'] * (min($day, $config['max_day']) - 1);
    }
}
