<?php

namespace App\Services\Member;

use App\Models\Bet;
use App\Models\CoinTransaction;
use App\Models\GuessPlay;
use App\Models\MatchParticipant;
use App\Models\Member;
use App\Models\MemberBadge;
use App\Models\MissionClaim;
use App\Models\RegionHolding;
use App\Models\WeeklyPrediction;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Permanent achievement badges (config/badges.php). Progress is counted from data the site already
 * stores. Badges are checked whenever the dashboard is opened; a badge that is reached gets saved
 * and stays, even if the number goes down later.
 */
final class Badges
{
    /**
     * Awards what has been reached and returns every badge with its progress.
     *
     * @return array{items: list<array<string, mixed>>, earned: int, total: int, fresh: list<array<string, mixed>>}
     */
    public function sync(Member $member): array
    {
        $owned = MemberBadge::where('member_id', $member->id)->pluck('awarded_at', 'badge');
        $items = [];
        $fresh = [];

        foreach (config('badges') as $key => $badge) {
            $progress = $owned->has($key) ? $badge['target'] : min($this->progress($member, $badge['metric']), $badge['target']);
            $awardedAt = $owned->get($key);
            $isNew = false;

            if (! $owned->has($key) && $progress >= $badge['target']) {
                try {
                    $awardedAt = now();
                    MemberBadge::create(['member_id' => $member->id, 'badge' => $key, 'awarded_at' => $awardedAt]);
                    $isNew = true;
                } catch (UniqueConstraintViolationException) {
                    // A parallel request awarded it first.
                }
            }

            $item = $badge + ['key' => $key, 'progress' => $progress, 'got' => $awardedAt !== null, 'awarded_at' => $awardedAt, 'new' => $isNew];
            $items[] = $item;

            if ($isNew) {
                $fresh[] = $item;
            }
        }

        return ['items' => $items, 'earned' => count(array_filter($items, fn ($i) => $i['got'])), 'total' => count($items), 'fresh' => $fresh];
    }

    /**
     * Every badge with whether it was earned, without awarding anything: for looking at somebody
     * else, who should still get the "new badge" notice on their own dashboard.
     *
     * @return array{items: list<array<string, mixed>>, earned: int, total: int}
     */
    public function overview(Member $member): array
    {
        $owned = MemberBadge::where('member_id', $member->id)->pluck('badge')->all();
        $items = collect(config('badges'))->map(fn (array $badge, string $key) => $badge + ['key' => $key, 'got' => in_array($key, $owned, true)])->values();

        return ['items' => $items->all(), 'earned' => $items->where('got', true)->count(), 'total' => $items->count()];
    }

    /**
     * How many badges each of these members has.
     *
     * @param  iterable<int>  $memberIds
     * @return array<int, int>
     */
    public function counts(iterable $memberIds): array
    {
        return MemberBadge::whereIn('member_id', collect($memberIds)->all())->select('member_id', DB::raw('COUNT(*) as total'))->groupBy('member_id')->pluck('total', 'member_id')->map(fn ($n) => (int) $n)->all();
    }

    private function progress(Member $member, string $metric): int
    {
        $playerId = $member->player_id;

        return match ($metric) {
            'bet_wins' => Bet::where('member_id', $member->id)->where('outcome', 'won')->count(),
            'daily_streak' => $this->longestDailyRun($member),
            'games' => $playerId === null ? 0 : MatchParticipant::where('player_id', $playerId)->count(),
            'regions' => RegionHolding::where('member_id', $member->id)->count(),
            'missions' => MissionClaim::where('member_id', $member->id)->where('mission', '!=', 'chest')->count(),
            'predict_right' => WeeklyPrediction::where('member_id', $member->id)->where('correct', true)->count(),
            'sent' => (int) abs(CoinTransaction::where('member_id', $member->id)->where('type', 'transfer_out')->sum('amount')),
            'plays' => $playerId === null ? 0 : GuessPlay::where('player_id', $playerId)->where('finished', true)->count(),
            default => 0,
        };
    }

    /** The longest run of days in a row with a daily bonus. */
    private function longestDailyRun(Member $member): int
    {
        $days = CoinTransaction::where('member_id', $member->id)->where('type', 'daily')->pluck('ref')
            ->map(fn (string $ref) => substr($ref, 6))->sort()->values();

        $best = 0;
        $run = 0;
        $previous = null;

        foreach ($days as $day) {
            $run = $previous !== null && CarbonImmutable::parse($previous)->addDay()->toDateString() === $day ? $run + 1 : 1;
            $best = max($best, $run);
            $previous = $day;
        }

        return $best;
    }
}
