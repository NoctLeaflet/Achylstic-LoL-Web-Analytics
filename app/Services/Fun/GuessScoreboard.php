<?php

namespace App\Services\Fun;

use App\Models\GuessPlay;
use App\Models\Player;
use Carbon\CarbonImmutable;

/** Points, correct answers and streaks of "Tebak champion". */
final class GuessScoreboard
{
    public const PERIODS = ['minggu' => 'Minggu ini', 'semua' => 'Sepanjang masa', 'streak' => 'Streak'];

    /**
     * Every friend who has played, best first.
     *
     * @return list<array{player: Player, points: int, solved: int, played: int, streak: int}>
     */
    public function ranking(string $period, string $today): array
    {
        $query = GuessPlay::query()->where('finished', true);

        if ($period === 'minggu') {
            $query->where('play_date', '>=', CarbonImmutable::parse($today, DailyGuess::TIMEZONE)->startOfWeek()->toDateString());
        }

        $plays = $query->get()->groupBy('player_id');
        $streaks = $this->streaks($today);
        $players = Player::query()->whereIn('id', $plays->keys()->all())->get()->keyBy('id');

        $rows = $plays
            ->filter(fn ($rows, $id) => $players->has($id))
            ->map(fn ($rows, $id) => [
                'player' => $players[$id],
                'points' => (int) $rows->sum('points'),
                'solved' => $rows->where('solved', true)->count(),
                'played' => $rows->count(),
                'streak' => $streaks[$id] ?? 0,
            ])
            ->values();

        return ($period === 'streak'
            ? $rows->sortByDesc(fn (array $row) => [$row['streak'], $row['points']])
            : $rows->sortByDesc(fn (array $row) => [$row['points'], $row['solved']]))
            ->values()
            ->all();
    }

    /**
     * Who played today and how each finished riddle went. Nothing here shows an answer.
     *
     * @return list<array{player: Player, modes: array<string, array{solved: bool, points: int}>, points: int}>
     */
    public function today(string $date): array
    {
        $plays = GuessPlay::query()->where(['play_date' => $date, 'finished' => true])->get()->groupBy('player_id');
        $players = Player::query()->whereIn('id', $plays->keys()->all())->get()->keyBy('id');

        return $plays
            ->filter(fn ($rows, $id) => $players->has($id))
            ->map(fn ($rows, $id) => [
                'player' => $players[$id],
                'modes' => $rows->mapWithKeys(fn (GuessPlay $play) => [$play->mode => ['solved' => $play->solved, 'points' => $play->points]])->all(),
                'points' => (int) $rows->sum('points'),
            ])
            ->sortByDesc('points')
            ->values()
            ->all();
    }

    /**
     * Days in a row with at least one correct answer, by player. A streak is still alive
     * when the last correct day is yesterday.
     *
     * @return array<int, int>
     */
    public function streaks(string $today): array
    {
        $day = CarbonImmutable::parse($today, DailyGuess::TIMEZONE);
        $solved = GuessPlay::query()->where('solved', true)->get(['player_id', 'play_date'])->groupBy('player_id');
        $streaks = [];

        foreach ($solved as $playerId => $rows) {
            $dates = $rows->pluck('play_date')->map(fn ($date) => substr((string) $date, 0, 10))->flip();
            $cursor = $dates->has($day->toDateString()) ? $day : $day->subDay();
            $count = 0;

            while ($dates->has($cursor->toDateString())) {
                $count++;
                $cursor = $cursor->subDay();
            }

            $streaks[(int) $playerId] = $count;
        }

        return $streaks;
    }
}
