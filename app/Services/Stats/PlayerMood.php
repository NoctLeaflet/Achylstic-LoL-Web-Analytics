<?php

namespace App\Services\Stats;

use App\Enums\RankedQueue;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Support\Format;

/**
 * What is worth saying about a player right now: the last games against the ones
 * before, the LP of the week and the current streak, turned into joke topics
 * (categories of config/quips.php with their values). Used by the Discord /cek
 * command and by the jokes on the website.
 *
 * Riot's API has no MMR, so LP and rank are what is measured.
 */
final class PlayerMood
{
    /** A streak of this length is worth a joke. */
    private const STREAK = 3;

    /** LP lost or gained in a week from which it is worth a joke. */
    private const LP = 20;

    private const METRIC_CATEGORIES = [
        'kda' => 'cek_kda_down',
        'cs_per_min' => 'cek_cs_down',
        'damage_per_min' => 'cek_damage_down',
        'vision_per_min' => 'cek_vision_down',
    ];

    /** @var array<string, list<array<string, mixed>>> LP ranking of the week per queue, worked out once. */
    private array $rankings = [];

    public function __construct(
        private readonly PerformanceTrend $trends,
        private readonly ClimberOfTheWeek $climbers,
        private readonly CurrentStreaks $streaks,
    ) {}

    /**
     * Topics are ordered most telling first.
     *
     * @return array{
     *     trend: array<string, mixed>|null,
     *     week: array{queue: string, gain: int, to: string}|null,
     *     streak: array{won: bool, games: int}|null,
     *     bad: list<array{0: string, 1: array<string, int|string>}>,
     *     good: list<array{0: string, 1: array<string, int|string>}>
     * }
     */
    public function of(Player $player): array
    {
        $trend = $this->trends->forPlayer($player->id);
        $week = $this->week($player);
        $streak = $this->streak($player);
        $bad = [];
        $good = [];

        if ($streak !== null && $streak['games'] >= self::STREAK) {
            $topic = [$streak['won'] ? 'cek_win_streak' : 'cek_loss_streak', ['streak' => $streak['games']]];
            $streak['won'] ? $good[] = $topic : $bad[] = $topic;
        }

        if ($week !== null && abs($week['gain']) >= self::LP) {
            $topic = [$week['gain'] > 0 ? 'cek_lp_up' : 'cek_lp_down', ['lp' => abs($week['gain'])]];
            $week['gain'] > 0 ? $good[] = $topic : $bad[] = $topic;
        }

        if ($trend !== null) {
            // Supports are not meant to farm, so their CS never counts against them.
            $support = $this->isSupport($player);
            $metrics = collect($trend['metrics'])->sortBy(fn (array $m) => $m['change'] ?? 0);

            foreach ($metrics as $metric) {
                $counts = ! ($support && $metric['key'] === 'cs_per_min') && $metric['change'] !== null;

                if ($counts && $metric['change'] <= -PerformanceTrend::NOTABLE_PERCENT) {
                    $bad[] = [self::METRIC_CATEGORIES[$metric['key']], [
                        'now' => Format::number($metric['recent'], $metric['decimals']),
                        'before' => Format::number($metric['before'], $metric['decimals']),
                        'percent' => abs($metric['change']),
                    ]];
                }
            }

            foreach ($metrics->reverse() as $metric) {
                if ($metric['change'] !== null && $metric['change'] >= PerformanceTrend::NOTABLE_PERCENT) {
                    $good[] = ['cek_up', ['stat' => $metric['label'], 'percent' => $metric['change']]];
                    break;
                }
            }

            $winrate = $trend['winrate'];

            if ($winrate['change'] <= -PerformanceTrend::NOTABLE_PERCENT) {
                $bad[] = ['cek_winrate_down', ['now' => $winrate['recent'], 'before' => $winrate['before'], 'percent' => abs($winrate['change'])]];
            }
        }

        return ['trend' => $trend, 'week' => $week, 'streak' => $streak, 'bad' => $bad, 'good' => $good];
    }

    /**
     * LP of the last 7 days, Solo/Duo first, otherwise Flex.
     *
     * @return array{queue: string, gain: int, to: string}|null
     */
    private function week(Player $player): ?array
    {
        foreach (RankedQueue::cases() as $queue) {
            $this->rankings[$queue->value] ??= $this->climbers->ranking($queue);

            foreach ($this->rankings[$queue->value] as $row) {
                if ($row['player']->is($player)) {
                    return ['queue' => $queue->label(), 'gain' => $row['gain'], 'to' => $row['to']];
                }
            }
        }

        return null;
    }

    /** @return array{won: bool, games: int}|null a run of at least two equal results */
    private function streak(Player $player): ?array
    {
        $streaks = $this->streaks->build(collect([$player]));

        return match (true) {
            $streaks['wins'] !== [] => ['won' => true, 'games' => $streaks['wins'][0]['games']],
            $streaks['losses'] !== [] => ['won' => false, 'games' => $streaks['losses'][0]['games']],
            default => null,
        };
    }

    private function isSupport(Player $player): bool
    {
        $positions = MatchParticipant::query()
            ->where('player_id', $player->id)
            ->whereNotNull('team_position')
            ->orderByDesc('id')
            ->limit(PerformanceTrend::RECENT)
            ->pluck('team_position');

        return $positions->isNotEmpty() && $positions->filter(fn (string $p) => $p === 'UTILITY')->count() * 2 > $positions->count();
    }
}
