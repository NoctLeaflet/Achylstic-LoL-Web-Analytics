<?php

namespace App\Services\Missions;

use App\Models\Bet;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\GuessPlay;
use App\Models\MatchParticipant;
use App\Models\Member;
use App\Models\MissionClaim;
use App\Models\WeeklyPrediction;
use App\Services\Fun\DailyGuess;
use App\Services\Fun\GroupQuiz;
use App\Services\Wallet\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Daily and weekly missions that pay Poro Coin. Progress is counted from data the site already
 * stores; the reward is claimed with a button before the day or week ends. Periods follow Indonesian time.
 */
final class Missions
{
    public function __construct(private readonly Wallet $wallet) {}

    /**
     * Both lists with progress and claim state, plus how many rewards wait to be claimed.
     *
     * @return array{daily: array<string, mixed>, weekly: array<string, mixed>, ready: int}
     */
    public function panel(Member $member): array
    {
        $daily = $this->scope($member, 'daily');
        $weekly = $this->scope($member, 'weekly');
        $event = $this->event($member);

        return ['daily' => $daily, 'weekly' => $weekly, 'event' => $event, 'ready' => $daily['ready'] + $weekly['ready'] + ($event['ready'] ?? 0)];
    }

    /**
     * The event of this week with its own missions, or null when no event is set up.
     *
     * @return array{key: string, icon: string, title: string, text: string, multiplier: int, period: string, missions: list<array<string, mixed>>, ready: int, ends: CarbonImmutable, next: string|null}|null
     */
    public function event(Member $member): ?array
    {
        $from = CarbonImmutable::now(DailyGuess::TIMEZONE)->startOfDay()->startOfWeek();
        $current = $this->currentEvent($from);

        if ($current === null) {
            return null;
        }

        $to = $from->addDays(6)->endOfDay();
        $period = 'w:'.$from->toDateString();
        $claimed = MissionClaim::where(['member_id' => $member->id, 'period' => $period])->pluck('mission')->all();
        $linked = $member->player_id !== null;

        $missions = $current['needs_player'] && ! $linked ? [] : collect($current['missions'])->map(function (array $mission, string $key) use ($member, $from, $to, $claimed) {
            $progress = min($this->progress($member, $mission['metric'], $from, $to, $mission['queues'] ?? null), $mission['target']);
            $id = 'ev:'.$key;

            return $mission + ['key' => $id, 'progress' => $progress, 'done' => $progress >= $mission['target'], 'claimed' => in_array($id, $claimed, true)];
        })->values()->all();

        return [
            'key' => $current['key'], 'icon' => $current['icon'], 'title' => $current['title'], 'text' => $current['text'],
            'multiplier' => $current['multiplier'], 'period' => $period, 'missions' => $missions, 'needs_link' => $current['needs_player'] && ! $linked,
            'ready' => collect($missions)->where('done', true)->where('claimed', false)->count(),
            'ends' => $to, 'next' => $current['next'],
        ];
    }

    /** @throws ValidationException */
    public function claim(Member $member, string $scope, string $mission): int
    {
        $data = $scope === 'event' ? ($this->event($member) ?? ['period' => '', 'missions' => []]) : $this->scope($member, $scope);
        $row = $mission === 'chest' && $scope !== 'event' ? $data['chest'] : collect($data['missions'])->firstWhere('key', $mission);

        if ($row === null) {
            $this->fail('Misi ini tidak ada hari ini.');
        }

        if ($row['claimed']) {
            $this->fail('Hadiah ini sudah diklaim.');
        }

        if (! $row['done']) {
            $this->fail('Misi ini belum selesai.');
        }

        $this->wallet->ensureStart($member);

        try {
            DB::transaction(function () use ($member, $data, $mission, $row) {
                MissionClaim::create(['member_id' => $member->id, 'mission' => $mission, 'period' => $data['period'], 'reward' => $row['reward']]);
                $this->wallet->add($member, $row['reward'], 'mission', 'Misi: '.$row['title'], 'mission:'.$mission.':'.$data['period']);
            });
        } catch (UniqueConstraintViolationException) {
            $this->fail('Hadiah ini sudah diklaim.');
        }

        return $row['reward'];
    }

    /**
     * @return array{period: string, missions: list<array<string, mixed>>, chest: array<string, mixed>, ready: int, ends: CarbonImmutable}
     */
    private function scope(Member $member, string $scope): array
    {
        $today = CarbonImmutable::now(DailyGuess::TIMEZONE)->startOfDay();
        $from = $scope === 'daily' ? $today : $today->startOfWeek();
        $to = $scope === 'daily' ? $today->endOfDay() : $from->addDays(6)->endOfDay();
        $period = ($scope === 'daily' ? 'd:' : 'w:').$from->toDateString();

        $claimed = MissionClaim::where(['member_id' => $member->id, 'period' => $period])->pluck('mission')->all();
        $multiplier = $this->currentEvent($from->startOfWeek())['multiplier'] ?? 1;
        $missions = collect($this->pick($member, $scope, $from))->map(function (array $mission, string $key) use ($member, $from, $to, $claimed, $multiplier) {
            $progress = min($this->progress($member, $mission['metric'], $from, $to), $mission['target']);
            $mission['boosted'] = $multiplier > 1;
            $mission['reward'] *= $multiplier;

            return $mission + [
                'key' => $key,
                'progress' => $progress,
                'done' => $progress >= $mission['target'],
                'claimed' => in_array($key, $claimed, true),
            ];
        })->values()->all();

        $finished = collect($missions)->where('done', true)->count();
        $chest = [
            'title' => $scope === 'daily' ? 'Peti bonus' : 'Peti mingguan',
            'reward' => (int) config("missions.chest.$scope"),
            'done' => $missions !== [] && $finished === count($missions),
            'claimed' => in_array('chest', $claimed, true),
            'finished' => $finished,
            'total' => count($missions),
        ];

        $ready = collect($missions)->where('done', true)->where('claimed', false)->count() + ($chest['done'] && ! $chest['claimed'] ? 1 : 0);

        return ['period' => $period, 'missions' => $missions, 'chest' => $chest, 'ready' => $ready, 'ends' => $to];
    }

    /**
     * The missions of the period: the next few of the list, moving on by that many each period.
     *
     * @return array<string, array<string, mixed>>
     */
    private function pick(Member $member, string $scope, CarbonImmutable $from): array
    {
        $pool = collect(config("missions.$scope"))->filter(fn (array $m) => ! ($m['needs_player'] ?? false) || $member->player_id !== null);
        $count = (int) config($scope === 'daily' ? 'missions.per_day' : 'missions.per_week');
        $keys = $pool->keys()->all();

        if ($keys === []) {
            return [];
        }

        $number = $scope === 'daily' ? intdiv($from->getTimestamp() + 7 * 3600, 86400) : intdiv($from->getTimestamp() + 7 * 3600, 7 * 86400);
        $picked = [];

        for ($i = 0; $i < min($count, count($keys)); $i++) {
            $key = $keys[($number * $count + $i) % count($keys)];
            $picked[$key] = $pool[$key];
        }

        return $picked;
    }

    /**
     * The event of the week that starts on $weekStart: one per week, the list repeating in order.
     *
     * @return array<string, mixed>|null
     */
    private function currentEvent(CarbonImmutable $weekStart): ?array
    {
        $events = (array) config('events.events');
        $keys = array_keys($events);

        if ($keys === []) {
            return null;
        }

        $number = intdiv($weekStart->getTimestamp() + 7 * 3600, 7 * 86400);
        $key = $keys[$number % count($keys)];
        $nextKey = $keys[($number + 1) % count($keys)];

        return $events[$key] + ['key' => $key, 'next' => $nextKey === $key ? null : $events[$nextKey]['icon'].' '.$events[$nextKey]['title'], 'multiplier' => 1, 'needs_player' => false];
    }

    /** @param  list<int>|null  $queues */
    private function progress(Member $member, string $metric, CarbonImmutable $from, CarbonImmutable $to, ?array $queues = null): int
    {
        $start = $from->utc();
        $end = $to->utc();
        $playerId = $member->player_id;

        return match ($metric) {
            'daily_bonus' => CoinTransaction::where('member_id', $member->id)->where('type', 'daily')->whereBetween('created_at', [$start, $end])->count(),
            'games' => $this->games($playerId, $start, $end, false, $queues),
            'wins' => $this->games($playerId, $start, $end, true, $queues),
            'guess' => $playerId === null ? 0 : GuessPlay::where('player_id', $playerId)->where('mode', '!=', GroupQuiz::MODE)->where('finished', true)->whereBetween('play_date', [$from->toDateString(), $to->toDateString()])->count(),
            'guess_days' => $playerId === null ? 0 : GuessPlay::where('player_id', $playerId)->where('mode', '!=', GroupQuiz::MODE)->where('finished', true)->whereBetween('play_date', [$from->toDateString(), $to->toDateString()])->distinct()->count('play_date'),
            'quiz' => $playerId === null ? 0 : GuessPlay::where(['player_id' => $playerId, 'mode' => GroupQuiz::MODE, 'finished' => true])->whereBetween('play_date', [$from->toDateString(), $to->toDateString()])->count(),
            'bets' => Bet::where('member_id', $member->id)->whereBetween('created_at', [$start, $end])->count(),
            'bet_wins' => Bet::where('member_id', $member->id)->where('outcome', 'won')->whereBetween('settled_at', [$start, $end])->count(),
            'region_claim' => CoinTransaction::where('member_id', $member->id)->where('type', 'region_income')->whereBetween('created_at', [$start, $end])->count(),
            'region_invest' => CoinTransaction::where('member_id', $member->id)->whereIn('type', ['region_buy', 'region_upgrade', 'region_fortress'])->whereBetween('created_at', [$start, $end])->count(),
            'predict' => WeeklyPrediction::where('member_id', $member->id)->where('week_start', $from->startOfWeek()->toDateString())->count(),
            default => 0,
        };
    }

    /** @param  list<int>|null  $queues */
    private function games(?int $playerId, CarbonImmutable $start, CarbonImmutable $end, bool $onlyWins, ?array $queues = null): int
    {
        if ($playerId === null) {
            return 0;
        }

        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $playerId)
            ->whereBetween('matches.game_start_at', [$start, $end])
            ->whereIn('matches.queue_id', $queues ?? config('missions.queues'))
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->when($onlyWins, fn ($query) => $query->where('match_participants.win', true))
            ->count();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['mission' => $message]);
    }
}
