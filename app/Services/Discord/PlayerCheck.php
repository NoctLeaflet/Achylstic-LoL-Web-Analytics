<?php

namespace App\Services\Discord;

use App\Enums\RankedQueue;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Stats\ClimberOfTheWeek;
use App\Services\Stats\CurrentStreaks;
use App\Services\Stats\PerformanceTrend;
use App\Support\Format;

/**
 * The /cek command: how a player is doing lately (the last games against the ones
 * before, the LP of the week and the current streak) with jokes about whatever
 * stands out, drops first.
 *
 * Riot's API has no MMR, so LP and rank are what is measured.
 */
final class PlayerCheck
{
    /** At most this many jokes under one check. */
    private const JOKES = 2;

    /** A streak of this length is worth a joke. */
    private const STREAK = 3;

    /** LP lost or gained in a week from which it is worth a joke. */
    private const LP = 20;

    private const GREEN = 0x22C55E;

    private const RED = 0xEF4444;

    private const SKY = 0x38BDF8;

    private const METRIC_CATEGORIES = [
        'kda' => 'cek_kda_down',
        'cs_per_min' => 'cek_cs_down',
        'damage_per_min' => 'cek_damage_down',
        'vision_per_min' => 'cek_vision_down',
    ];

    public function __construct(
        private readonly PerformanceTrend $trends,
        private readonly ClimberOfTheWeek $climbers,
        private readonly CurrentStreaks $streaks,
        private readonly QuipPicker $quips,
    ) {}

    /**
     * @return array{title: string, description: string, color: int, fields: list<array<string, mixed>>, footer: array{text: string}}
     */
    public function embed(Player $player): array
    {
        $name = DiscordText::escape($player->name);
        $trend = $this->trends->forPlayer($player->id);
        $week = $this->week($player);
        $streak = $this->streak($player);

        $bad = [];   // [category, values], most telling first
        $good = [];

        if ($streak !== null && $streak['games'] >= self::STREAK) {
            $joke = [$streak['won'] ? 'cek_win_streak' : 'cek_loss_streak', ['streak' => $streak['games']]];
            $streak['won'] ? $good[] = $joke : $bad[] = $joke;
        }

        if ($week !== null && abs($week['gain']) >= self::LP) {
            $joke = [$week['gain'] > 0 ? 'cek_lp_up' : 'cek_lp_down', ['lp' => abs($week['gain'])]];
            $week['gain'] > 0 ? $good[] = $joke : $bad[] = $joke;
        }

        $fields = [];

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

            foreach ($trend['metrics'] as $metric) {
                $fields[] = $this->field($metric['label'], '**'.Format::number($metric['recent'], $metric['decimals']).'**'
                    .($metric['change'] !== null ? ' '.$this->arrow($metric['change'], '%') : '')
                    ."\nsebelumnya ".Format::number($metric['before'], $metric['decimals']));
            }

            $fields[] = $this->field('Winrate', "**{$winrate['recent']}%** ".$this->arrow($winrate['change'], ' poin')."\nsebelumnya {$winrate['before']}%");
        }

        if ($week !== null) {
            $fields[] = $this->field("LP 7 hari ({$week['queue']})", '**'.($week['gain'] > 0 ? '+' : '')."{$week['gain']} LP**\n{$week['to']}");
        }

        if ($streak !== null) {
            $fields[] = $this->field('Streak', $streak['games'].' '.($streak['won'] ? 'menang' : 'kalah').' beruntun');
        }

        $jokes = $bad !== [] ? $bad : $good;

        if ($jokes === []) {
            $jokes = [[$trend === null ? 'cek_new' : 'cek_stable', []]];
        }

        $used = [];
        $lines = [];

        foreach (array_slice($jokes, 0, self::JOKES) as [$category, $values]) {
            $line = $this->quips->pick([$category], ['name' => $name] + $values, $used);

            if ($line !== null) {
                $lines[] = "💬 *{$line}*";
            }
        }

        return [
            'title' => "🔎 Cek {$name}",
            'description' => $lines === [] ? 'Belum ada yang bisa dikomentari.' : implode("\n", $lines),
            'color' => $bad !== [] ? self::RED : ($good !== [] ? self::GREEN : self::SKY),
            'fields' => $fields,
            'footer' => ['text' => $trend !== null
                ? "{$trend['recent_games']} game terakhir dibanding {$trend['before_games']} sebelumnya, semua mode"
                : 'Butuh minimal '.(PerformanceTrend::RECENT + PerformanceTrend::MIN_GAMES).' game untuk melihat naik turunnya'],
        ];
    }

    /**
     * LP of the last 7 days, Solo/Duo first, otherwise Flex.
     *
     * @return array{queue: string, gain: int, to: string}|null
     */
    private function week(Player $player): ?array
    {
        foreach (RankedQueue::cases() as $queue) {
            foreach ($this->climbers->ranking($queue) as $row) {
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

    private function arrow(int $change, string $unit): string
    {
        return match (true) {
            $change > 0 => "▲ {$change}{$unit}",
            $change < 0 => '▼ '.abs($change).$unit,
            default => '=',
        };
    }

    /** @return array{name: string, value: string, inline: bool} */
    private function field(string $name, string $value): array
    {
        return ['name' => $name, 'value' => $value, 'inline' => true];
    }
}
