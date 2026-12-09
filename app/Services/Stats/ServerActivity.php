<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * When the group plays, in Indonesian time (WIB): games per weekday and hour,
 * and per hour of the day, each with its wins. Every participating friend counts
 * once per match (five friends in one game are five "main").
 */
final class ServerActivity
{
    public const TIMEZONE = 'Asia/Jakarta';

    /** Monday first, matching the heatmap rows. */
    public const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    public const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /** How long the leaderboard keeps the calculated result; it reads every stored game. */
    private const CACHE_MINUTES = 10;

    /**
     * build() kept for a few minutes, for the leaderboard page. A group's habits do not change by the minute.
     *
     * @return array<string, mixed>
     */
    public function cached(): array
    {
        return Cache::remember('server-activity', now()->addMinutes(self::CACHE_MINUTES), fn () => $this->build());
    }

    /**
     * @return array{
     *     cells: array<int, array<int, array{games: int, wins: int}>>,
     *     hours: array<int, array{games: int, wins: int}>,
     *     total: int,
     *     busiest: array{day: string, hour: int, games: int}|null,
     *     max_cell: int,
     *     months: list<array{key: string, label: string, offset: int, days: array<int, array{games: int, wins: int}>, games: int, wins: int, busiest: array{day: int, games: int}|null}>
     * }
     */
    public function build(): array
    {
        $empty = ['games' => 0, 'wins' => 0];
        $cells = array_fill(0, 7, array_fill(0, 24, $empty));
        $hours = array_fill(0, 24, $empty);
        $total = 0;
        $busiest = null;
        $maxCell = 0;
        // Games per date: 'Y-m' => day of month => {games, wins}.
        $perDate = [];

        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->join('players', 'players.id', '=', 'match_participants.player_id')
            ->where('players.is_active', true)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->toBase()
            ->get(['matches.game_start_at as started_at', 'match_participants.win as win']);

        foreach ($rows as $row) {
            $local = Carbon::parse($row->started_at, 'UTC')->setTimezone(self::TIMEZONE);
            $day = $local->dayOfWeekIso - 1;
            $hour = $local->hour;
            $win = (int) $row->win;

            $cells[$day][$hour]['games']++;
            $cells[$day][$hour]['wins'] += $win;
            $hours[$hour]['games']++;
            $hours[$hour]['wins'] += $win;
            $total++;

            $perDate[$local->format('Y-m')][$local->day] ??= $empty;
            $perDate[$local->format('Y-m')][$local->day]['games']++;
            $perDate[$local->format('Y-m')][$local->day]['wins'] += $win;
        }

        foreach ($cells as $day => $perHour) {
            foreach ($perHour as $hour => $cell) {
                $maxCell = max($maxCell, $cell['games']);

                if ($cell['games'] > ($busiest['games'] ?? 0)) {
                    $busiest = ['day' => self::DAYS[$day], 'hour' => $hour, 'games' => $cell['games']];
                }
            }
        }

        return ['cells' => $cells, 'hours' => $hours, 'total' => $total, 'busiest' => $busiest, 'max_cell' => $maxCell, 'months' => $this->months($perDate)];
    }

    /**
     * Every month from the first game up to this month (empty ones too, so the calendar has no gaps),
     * newest first, with the games of each date.
     *
     * @param  array<string, array<int, array{games: int, wins: int}>>  $perDate
     * @return list<array{key: string, label: string, offset: int, days: array<int, array{games: int, wins: int}>, games: int, wins: int, busiest: array{day: int, games: int}|null}>
     */
    private function months(array $perDate): array
    {
        if ($perDate === []) {
            return [];
        }

        ksort($perDate);
        $cursor = CarbonImmutable::createFromFormat('!Y-m', array_key_first($perDate), self::TIMEZONE);
        $last = CarbonImmutable::now(self::TIMEZONE)->startOfMonth();
        $months = [];

        for (; $cursor <= $last; $cursor = $cursor->addMonth()) {
            $days = [];
            $busiest = null;

            foreach (range(1, $cursor->daysInMonth) as $day) {
                $days[$day] = $perDate[$cursor->format('Y-m')][$day] ?? ['games' => 0, 'wins' => 0];

                if ($days[$day]['games'] > ($busiest['games'] ?? 0)) {
                    $busiest = ['day' => $day, 'games' => $days[$day]['games']];
                }
            }

            $months[] = [
                'key' => $cursor->format('Y-m'),
                'label' => self::MONTHS[$cursor->month - 1].' '.$cursor->year,
                // Empty squares before the 1st, with Monday as the first column.
                'offset' => $cursor->dayOfWeekIso - 1,
                'days' => $days,
                'games' => array_sum(array_column($days, 'games')),
                'wins' => array_sum(array_column($days, 'wins')),
                'busiest' => $busiest,
            ];
        }

        return array_reverse($months);
    }
}
