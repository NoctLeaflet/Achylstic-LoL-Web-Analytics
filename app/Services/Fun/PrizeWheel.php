<?php

namespace App\Services\Fun;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Collection;

/**
 * The daily prize wheel. The server draws the prize by weight and pays it through the wallet with a
 * per-day ref, so a member can win once a day however many requests they send.
 */
final class PrizeWheel
{
    public const TYPE = 'wheel';

    public function __construct(private readonly Wallet $wallet) {}

    /**
     * The slices in wheel order, with each one's chance in percent.
     *
     * @return list<array{index: int, amount: int, weight: int, chance: float, color: string, jackpot: bool}>
     */
    public function prizes(): array
    {
        $rows = config('prize_wheel.prizes');
        $total = max(array_sum(array_column($rows, 1)), 1);

        return array_map(fn (array $row, int $index) => [
            'index' => $index,
            'amount' => (int) $row[0],
            'weight' => (int) $row[1],
            'chance' => round($row[1] / $total * 100, 1),
            'color' => (string) $row[2],
            'jackpot' => $row[0] >= (int) config('prize_wheel.jackpot'),
        ], $rows, array_keys($rows));
    }

    /** What the member did today: the slice they won, or null when they have not spun yet. */
    public function today(Member $member): ?array
    {
        $row = CoinTransaction::where('member_id', $member->id)->where('ref', $this->ref())->first();

        return $row === null ? null : $this->prizeOf((int) $row->amount);
    }

    /**
     * Spins for today. Null when the member already spun today (nothing is paid twice).
     *
     * @return array{index: int, amount: int, weight: int, chance: float, color: string, jackpot: bool}|null
     */
    public function spin(Member $member): ?array
    {
        $prizes = $this->prizes();
        $pick = random_int(1, array_sum(array_column($prizes, 'weight')));
        $prize = $prizes[array_key_last($prizes)];

        foreach ($prizes as $candidate) {
            $pick -= $candidate['weight'];

            if ($pick <= 0) {
                $prize = $candidate;
                break;
            }
        }

        $paid = $this->wallet->add($member, $prize['amount'], self::TYPE, 'Roda hadiah · '.$prize['amount'].' koin', $this->ref());

        return $paid === null ? null : $prize;
    }

    /**
     * The latest wins of everyone.
     *
     * @return Collection<int, CoinTransaction>
     */
    public function recent(int $limit = 5): Collection
    {
        return CoinTransaction::query()->with('member')->where('type', self::TYPE)->latest('created_at')->latest('id')->limit($limit)->get();
    }

    /** Seconds until the next spin (the next midnight in Indonesian time). */
    public function secondsToNext(): int
    {
        return (int) now()->diffInSeconds($this->wallet->today()->copy()->addDay());
    }

    private function ref(): string
    {
        return 'wheel:'.$this->wallet->today()->toDateString();
    }

    private function prizeOf(int $amount): ?array
    {
        foreach ($this->prizes() as $prize) {
            if ($prize['amount'] === $amount) {
                return $prize;
            }
        }

        return null;
    }
}
