<?php

namespace App\Services\Member;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Models\RegionHolding;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Collection;

/**
 * The public ranking of members: by coins, by the coins gained this week, and by badges.
 * Only reads data that already exists.
 */
final class MemberRanking
{
    public const MODES = ['kekayaan', 'mingguan', 'lencana'];

    public function __construct(private readonly Wallet $wallet, private readonly Badges $badges) {}

    /**
     * Every approved member with the numbers of the ranking, best first for the chosen mode.
     *
     * @return Collection<int, array{member: Member, coins: int, week: int, badges: int, regions: int, streak: int}>
     */
    public function rows(string $mode): Collection
    {
        $members = Member::where('status', Member::APPROVED)->get();
        $ids = $members->modelKeys();

        $week = CoinTransaction::whereIn('member_id', $ids)->where('type', '!=', 'start')
            ->where('created_at', '>=', $this->wallet->weekStart()->copy()->utc())
            ->selectRaw('member_id, SUM(amount) as total')->groupBy('member_id')->pluck('total', 'member_id');
        $regions = RegionHolding::whereIn('member_id', $ids)->selectRaw('member_id, COUNT(*) as total')->groupBy('member_id')->pluck('total', 'member_id');
        $badges = $this->badges->counts($ids);

        $key = ['kekayaan' => 'coins', 'mingguan' => 'week', 'lencana' => 'badges'][$mode] ?? 'coins';

        return $members->map(fn (Member $member) => [
            'member' => $member,
            'coins' => (int) $member->coins,
            'week' => (int) ($week[$member->id] ?? 0),
            'badges' => $badges[$member->id] ?? 0,
            'regions' => (int) ($regions[$member->id] ?? 0),
            'streak' => $this->wallet->daily($member)['streak'],
        ])->sort(fn (array $a, array $b) => [$b[$key], $b['coins']] <=> [$a[$key], $a['coins']])->values();
    }
}
