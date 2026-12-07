<?php

namespace App\Services\Fun;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use Illuminate\Support\Collection;

/**
 * Suggestions for the punishment wheel: who has it coming, judged from the stored games.
 * They are only suggestions; every friend can still be picked.
 */
final class VictimPicker
{
    /** A losing streak shorter than this is not worth teasing about. */
    public const MIN_STREAK = 3;

    /** Games in the last week a friend needs before the weekly numbers count. */
    public const MIN_WEEK_GAMES = 3;

    private const WEEK_DAYS = 7;

    /**
     * @return list<array{player: Player, reason: string, detail: string}> at most three, one per friend
     */
    public function suggestions(): array
    {
        $players = Player::query()->active()->get()->keyBy('id');

        if ($players->isEmpty()) {
            return [];
        }

        $games = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $players->keys())
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->where('matches.game_start_at', '>=', now()->subDays(30))
            ->orderByDesc('matches.game_start_at')
            ->toBase()
            ->get(['match_participants.player_id', 'match_participants.win', 'match_participants.deaths', 'match_participants.vision_score', 'matches.game_start_at'])
            ->groupBy('player_id');

        $weekStart = now()->subDays(self::WEEK_DAYS);
        $suggestions = collect();

        // 1. The longest losing streak that is still going.
        $streaks = $games->map(function (Collection $rows) {
            $streak = 0;

            foreach ($rows as $row) {
                if ($row->win) {
                    break;
                }
                $streak++;
            }

            return $streak;
        })->filter(fn (int $streak) => $streak >= self::MIN_STREAK)->sortDesc();

        if ($streaks->isNotEmpty()) {
            $suggestions->push(['player' => $players[$streaks->keys()->first()], 'reason' => 'paling sering kalah beruntun', 'detail' => 'Kalah '.$streaks->first().' game berturut-turut (sekarang)']);
        }

        // The numbers of the last 7 days.
        $week = $games->map(fn (Collection $rows) => $rows->filter(fn ($row) => $row->game_start_at >= $weekStart->toDateTimeString()))
            ->filter(fn (Collection $rows) => $rows->count() >= self::MIN_WEEK_GAMES);

        // 2. The most deaths.
        $deaths = $week->map(fn (Collection $rows) => $rows->sum('deaths'))->sortDesc();

        if ($deaths->isNotEmpty()) {
            $id = $deaths->keys()->first();
            $suggestions->push(['player' => $players[$id], 'reason' => 'paling sering mati', 'detail' => $deaths->first().' death dalam 7 hari terakhir, rata-rata '.number_format($deaths->first() / $week[$id]->count(), 1, '.', '').' per game']);
        }

        // 3. The least vision.
        $vision = $week->map(fn (Collection $rows) => $rows->avg('vision_score'))->sort();

        if ($vision->isNotEmpty()) {
            $id = $vision->keys()->first();
            $suggestions->push(['player' => $players[$id], 'reason' => 'paling sedikit ward', 'detail' => 'Vision score rata-rata '.number_format($vision->first(), 0, '.', '').' dalam 7 hari terakhir']);
        }

        return $suggestions->unique(fn (array $row) => $row['player']->id)->values()->all();
    }
}
