<?php

namespace App\Services\Predictions;

use App\Enums\RankedQueue;
use App\Models\Member;
use App\Models\Player;
use App\Models\PredictionWeek;
use App\Models\WeeklyPrediction;
use App\Services\Fun\DailyGuess;
use App\Services\Member\Badges;
use App\Services\Stats\ClimberOfTheWeek;
use App\Services\Wallet\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Prediksi mingguan": members guess who becomes the climber of the week (biggest LP gain).
 * Free to play; a right guess pays coins. Weeks follow Indonesian time, Monday to Sunday.
 */
final class Predictions
{
    public function __construct(private readonly Wallet $wallet, private readonly ClimberOfTheWeek $climbers) {}

    /** Monday 00:00 of the week of $now, in Indonesian time. */
    public function weekStart(?CarbonImmutable $now = null): CarbonImmutable
    {
        return ($now ?? CarbonImmutable::now(DailyGuess::TIMEZONE))->setTimezone(DailyGuess::TIMEZONE)->startOfWeek();
    }

    public function closesAt(?CarbonImmutable $week = null): CarbonImmutable
    {
        return ($week ?? $this->weekStart())->addDays((int) config('predictions.closes_day'))->subSecond();
    }

    public function isOpen(): bool
    {
        return now()->lte($this->closesAt());
    }

    /**
     * Everything the popup shows.
     *
     * @return array<string, mixed>
     */
    public function panel(?Member $member): array
    {
        $week = $this->weekStart();
        $open = $this->isOpen();
        $mine = $member === null ? null : WeeklyPrediction::where(['member_id' => $member->id, 'week_start' => $week->toDateString()])->first();

        $gains = collect($this->climbers->between(RankedQueue::Solo, $week->utc(), now()))->keyBy(fn (array $row) => $row['player']->id);
        $options = Player::active()->orderBy('display_name')->orderBy('game_name')->get()->map(fn (Player $player) => [
            'player' => $player,
            'gain' => $gains->get($player->id)['gain'] ?? null,
            'rank' => $gains->get($player->id)['to'] ?? null,
        ])->all();

        $counts = WeeklyPrediction::where('week_start', $week->toDateString())->get()->countBy('player_id');
        $players = Player::whereIn('id', $counts->keys())->get()->keyBy('id');
        $spread = $counts->map(fn (int $count, int $id) => ['player' => $players->get($id), 'count' => $count])
            ->filter(fn (array $row) => $row['player'] !== null)->sortByDesc('count')->values()->all();

        return [
            'week' => $week,
            'ends' => $week->addDays(6),
            'closes' => $this->closesAt($week),
            'open' => $open,
            'left' => $open ? max((int) now()->diffInSeconds($this->closesAt($week), false), 0) : 0,
            'options' => $options,
            'mine' => $mine,
            // Nobody may see how the others chose while the week is still open.
            'spread' => $open ? [] : $spread,
            'total' => (int) $counts->sum(),
            'last' => $this->lastResult($member),
            'board' => $this->board(),
            'reward' => (int) config('predictions.reward'),
            'bonus' => (int) config('predictions.bold_bonus'),
            'bold' => (int) round((float) config('predictions.bold_below') * 100),
            'closesDay' => (int) config('predictions.closes_day'),
        ];
    }

    /** @throws ValidationException */
    public function pick(Member $member, int $playerId): WeeklyPrediction
    {
        if (! $this->isOpen()) {
            $this->fail('Tebakan minggu ini sudah ditutup.');
        }

        if (! Player::active()->whereKey($playerId)->exists()) {
            $this->fail('Pemain tidak dikenal.');
        }

        return WeeklyPrediction::updateOrCreate(
            ['member_id' => $member->id, 'week_start' => $this->weekStart()->toDateString()],
            ['player_id' => $playerId],
        );
    }

    /**
     * Settles every finished week that has guesses and no result yet.
     *
     * @return int weeks settled
     */
    public function settleDue(): int
    {
        $current = $this->weekStart()->toDateString();
        $weeks = WeeklyPrediction::where('week_start', '<', $current)->distinct()->pluck('week_start')
            ->reject(fn (string $week) => PredictionWeek::where('week_start', $week)->exists());

        foreach ($weeks as $week) {
            $this->settle($week);
        }

        return $weeks->count();
    }

    private function settle(string $week): void
    {
        $start = CarbonImmutable::parse($week, DailyGuess::TIMEZONE)->startOfDay();
        $until = $start->addWeek()->subSecond();
        $queue = RankedQueue::Solo;
        $top = $this->top($queue, $start, $until);

        if ($top === null) {
            $queue = RankedQueue::Flex;
            $top = $this->top($queue, $start, $until);
        }

        $winners = $top['winners'] ?? [];

        DB::transaction(function () use ($week, $queue, $top, $winners) {
            $guesses = WeeklyPrediction::where('week_start', $week)->lockForUpdate()->get();
            $total = $guesses->count();

            foreach ($guesses as $guess) {
                $correct = in_array($guess->player_id, $winners, true);
                $reward = 0;

                if ($correct) {
                    $share = $guesses->where('player_id', $guess->player_id)->count() / max($total, 1);
                    $reward = (int) config('predictions.reward') + ($share < (float) config('predictions.bold_below') ? (int) config('predictions.bold_bonus') : 0);
                    $this->wallet->add($guess->member, $reward, 'prediction', 'Prediksi mingguan benar', 'predict:'.$guess->id);
                }

                $guess->forceFill(['correct' => $correct, 'reward' => $reward])->save();
            }

            PredictionWeek::create([
                'week_start' => $week, 'queue_type' => $top === null ? null : $queue->value,
                'gain' => $top['gain'] ?? null, 'winners' => $winners, 'guesses' => $total,
            ]);
        });
    }

    /** @return array{gain: int, winners: list<int>}|null */
    private function top(RankedQueue $queue, CarbonImmutable $from, CarbonImmutable $until): ?array
    {
        $rows = $this->climbers->between($queue, $from->utc(), $until->utc());
        $best = $rows[0]['gain'] ?? 0;

        if ($best <= 0) {
            return null;
        }

        return ['gain' => $best, 'winners' => collect($rows)->where('gain', $best)->map(fn (array $row) => $row['player']->id)->values()->all()];
    }

    /**
     * The latest settled week, with the guess of the member.
     *
     * @return array<string, mixed>|null
     */
    private function lastResult(?Member $member): ?array
    {
        $week = PredictionWeek::orderByDesc('week_start')->first();

        if ($week === null) {
            return null;
        }

        $guess = $member === null ? null : WeeklyPrediction::where(['member_id' => $member->id, 'week_start' => $week->week_start])->first();
        $winners = Player::whereIn('id', $week->winners)->get();

        return [
            'week' => $week,
            'start' => CarbonImmutable::parse($week->week_start, DailyGuess::TIMEZONE),
            'winners' => $winners,
            'guess' => $guess,
            'chosen' => $guess === null ? null : Player::find($guess->player_id),
            'share' => $guess === null ? null : WeeklyPrediction::where(['week_start' => $week->week_start, 'player_id' => $guess->player_id])->count(),
        ];
    }

    /**
     * Members by right guesses, with the current run of right guesses.
     *
     * @return list<array{member: Member, right: int, weeks: int, streak: int, badges: int}>
     */
    public function board(int $limit = 10): array
    {
        $rows = WeeklyPrediction::with('member')->whereNotNull('correct')->orderByDesc('week_start')->get()->groupBy('member_id');

        $board = $rows->map(function ($guesses) {
            $streak = 0;

            foreach ($guesses as $guess) {
                if (! $guess->correct) {
                    break;
                }
                $streak++;
            }

            return ['member' => $guesses->first()->member, 'right' => $guesses->where('correct', true)->count(), 'weeks' => $guesses->count(), 'streak' => $streak];
        })->filter(fn (array $row) => $row['member'] !== null)
            ->sortByDesc(fn (array $row) => [$row['right'], $row['streak']])->take($limit)->values();

        $badges = app(Badges::class)->counts($board->map(fn (array $row) => $row['member']->id));

        return $board->map(fn (array $row) => $row + ['badges' => $badges[$row['member']->id] ?? 0])->all();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['prediction' => $message]);
    }
}
