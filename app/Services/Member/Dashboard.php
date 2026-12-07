<?php

namespace App\Services\Member;

use App\Models\Bet;
use App\Models\CoinTransaction;
use App\Models\GuessPlay;
use App\Models\Member;
use App\Models\RegionDuel;
use App\Models\RegionHolding;
use App\Services\Fun\DailyGuess;
use App\Services\Regions\Regions;
use App\Services\Wallet\Wallet;
use Carbon\CarbonImmutable;

/** Everything the personal dashboard of a member shows, read from the database only. */
final class Dashboard
{
    public function __construct(
        private readonly Wallet $wallet,
        private readonly Regions $regions,
        private readonly DailyGuess $guess,
    ) {}

    /** @return array<string, mixed> */
    public function for(Member $member): array
    {
        $this->wallet->ensureStart($member);

        return [
            'daily' => $this->wallet->daily($member),
            'today' => $this->today($member),
            'weekPoints' => $this->weekPoints($member),
            'bets' => $this->bets($member),
            'regions' => $this->regionsOf($member),
            'transactions' => CoinTransaction::where('member_id', $member->id)->orderByDesc('id')->limit(5)->get(),
        ];
    }

    /**
     * What was played today: each riddle and the quiz, with the points won.
     *
     * @return list<array{label: string, state: string, points: int, route: string, query: array<string, string>}>
     */
    private function today(Member $member): array
    {
        $date = $this->guess->today();
        $plays = $member->player_id === null ? collect() : GuessPlay::where(['player_id' => $member->player_id, 'play_date' => $date])->get()->keyBy('mode');
        $rows = [];

        foreach (DailyGuess::MODES as $key => $info) {
            $play = $plays->get($key);
            $rows[] = [
                'label' => $info['label'] ?? $key,
                'state' => $play === null ? 'new' : ($play->finished ? 'done' : 'busy'),
                'points' => (int) ($play?->points ?? 0),
                'detail' => $play === null ? 'Belum dimainkan' : ($play->finished ? ($play->solved ? 'Benar' : 'Belum berhasil') : 'Sedang berjalan'),
                'route' => 'fun.guess',
                'query' => ['mode' => $key],
            ];
        }

        $quiz = $plays->get('quiz');
        $rows[] = [
            'label' => 'Kuis grup',
            'state' => $quiz === null ? 'new' : ($quiz->finished ? 'done' : 'busy'),
            'points' => (int) ($quiz?->points ?? 0),
            'detail' => $quiz === null ? 'Belum dijawab' : ($quiz->finished ? 'Selesai' : 'Sedang berjalan'),
            'route' => 'fun.quiz',
            'query' => [],
        ];

        return $rows;
    }

    /** Tebak and Kuis points of the linked player since Monday. */
    private function weekPoints(Member $member): int
    {
        if ($member->player_id === null) {
            return 0;
        }

        $monday = CarbonImmutable::parse($this->guess->today(), DailyGuess::TIMEZONE)->startOfWeek()->toDateString();

        return (int) GuessPlay::where('player_id', $member->player_id)->where('finished', true)->where('play_date', '>=', $monday)->sum('points');
    }

    /**
     * @return array{active: list<Bet>, recent: list<Bet>, week_net: int, week_won: int, week_lost: int}
     */
    private function bets(Member $member): array
    {
        $monday = $this->wallet->weekStart()->copy()->utc();
        $open = Bet::with('player')->where('member_id', $member->id)->whereIn('status', [Bet::OPEN, Bet::LOCKED])->orderByDesc('id')->get();
        $recent = Bet::with('player')->where('member_id', $member->id)->where('status', Bet::SETTLED)->orderByDesc('settled_at')->limit(3)->get();
        $week = Bet::where('member_id', $member->id)->where('status', Bet::SETTLED)->whereIn('outcome', ['won', 'lost'])->where('settled_at', '>=', $monday)->get();

        return [
            'active' => $open->all(),
            'recent' => $recent->all(),
            'week_net' => (int) $week->sum(fn (Bet $b) => $b->payout - $b->matched),
            'week_won' => $week->where('outcome', 'won')->count(),
            'week_lost' => $week->where('outcome', 'lost')->count(),
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, weekly: int, accrued: int}
     */
    private function regionsOf(Member $member): array
    {
        $holdings = RegionHolding::where('member_id', $member->id)->get();
        $duels = RegionDuel::where('status', RegionDuel::ACTIVE)->whereIn('region', $holdings->pluck('region'))->get()->keyBy('region');
        $items = $holdings->map(fn (RegionHolding $h) => [
            'name' => $this->regions->name($h->region),
            'icon' => (string) config("regions.regions.{$h->region}.icon", '🗺️'),
            'color' => (string) config("regions.regions.{$h->region}.color", '#38bdf8'),
            'image' => $this->regions->image($h->region, (string) config("regions.regions.{$h->region}.art", '')),
            'level' => $h->level,
            'fortress' => $h->fortress,
            'income' => $this->regions->weeklyIncome($h->region, $h->level),
            'accrued' => $this->regions->accrued($h),
            'duel' => $duels->get($h->region),
            'key' => $h->region,
        ]);

        return ['items' => $items->all(), 'weekly' => (int) $items->sum('income'), 'accrued' => (int) $items->sum('accrued')];
    }
}
