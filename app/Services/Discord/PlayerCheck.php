<?php

namespace App\Services\Discord;

use App\Models\Player;
use App\Services\Stats\PerformanceTrend;
use App\Services\Stats\PlayerMood;
use App\Support\Format;

/**
 * The /cek command: how a player is doing lately (see PlayerMood) with fresh jokes
 * about whatever stands out, drops first.
 */
final class PlayerCheck
{
    /** At most this many jokes under one check. */
    private const JOKES = 2;

    private const GREEN = 0x22C55E;

    private const RED = 0xEF4444;

    private const SKY = 0x38BDF8;

    public function __construct(
        private readonly PlayerMood $moods,
        private readonly QuipPicker $quips,
    ) {}

    /**
     * @return array{title: string, description: string, color: int, fields: list<array<string, mixed>>, footer: array{text: string}}
     */
    public function embed(Player $player): array
    {
        $name = DiscordText::escape($player->name);
        ['trend' => $trend, 'week' => $week, 'streak' => $streak, 'bad' => $bad, 'good' => $good] = $this->moods->of($player);
        $fields = [];

        if ($trend !== null) {
            foreach ($trend['metrics'] as $metric) {
                $fields[] = $this->field($metric['label'], '**'.Format::number($metric['recent'], $metric['decimals']).'**'
                    .($metric['change'] !== null ? ' '.$this->arrow($metric['change'], '%') : '')
                    ."\nsebelumnya ".Format::number($metric['before'], $metric['decimals']));
            }

            $winrate = $trend['winrate'];
            $fields[] = $this->field('Winrate', "**{$winrate['recent']}%** ".$this->arrow($winrate['change'], ' poin')."\nsebelumnya {$winrate['before']}%");
        }

        if ($week !== null) {
            $fields[] = $this->field("LP 7 hari ({$week['queue']})", '**'.($week['gain'] > 0 ? '+' : '')."{$week['gain']} LP**\n{$week['to']}");
        }

        if ($streak !== null) {
            $fields[] = $this->field('Streak', $streak['games'].' '.($streak['won'] ? 'menang' : 'kalah').' beruntun');
        }

        $topics = $bad !== [] ? $bad : $good;

        if ($topics === []) {
            $topics = [[$trend === null ? 'cek_new' : 'cek_stable', []]];
        }

        $used = [];
        $lines = [];

        foreach (array_slice($topics, 0, self::JOKES) as [$category, $values]) {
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
