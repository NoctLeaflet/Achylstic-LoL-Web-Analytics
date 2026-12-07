<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The jokes under the "common mistakes" of the guide page: for every mistake, the
 * friend who made it most often in the last 30 days, named in a short quip.
 *
 * Players need a few games before they can be named, so one bad game of a new
 * player is not enough to be teased. A mistake without a winner (not enough data,
 * or no metric at all) gets a plain line instead. Which line is shown only changes
 * once a day, so the page does not flicker between visits.
 */
final class GuideCallouts
{
    public const DAYS = 30;

    /** Games a player needs in the window before being named. */
    public const MIN_GAMES = 5;

    /** Losses in a row, and champions tried, below which nobody is teased. */
    public const MIN_LOSS_STREAK = 3;

    public const MIN_CHAMPIONS = 4;

    /** Deaths in one game below which "overextend" would be unfair. */
    public const MIN_DEATHS_RECORD = 8;

    /**
     * Adds a "callout" (string) and "callout_player" (display name or null) to every mistake.
     *
     * @param  list<array<string, mixed>>  $mistakes  config('belajar.mistakes')
     * @return list<array<string, mixed>>
     */
    public function attach(array $mistakes): array
    {
        $winners = $this->winners();
        $day = Carbon::now()->format('Y-m-d');

        return array_map(function (array $mistake) use ($winners, $day) {
            $winner = $mistake['metric'] ? ($winners[$mistake['metric']] ?? null) : null;
            $quips = (array) ($mistake['quips'] ?? []);

            if ($winner !== null && $quips !== []) {
                $line = $quips[crc32($mistake['title'].$day) % count($quips)];

                return $mistake + [
                    'callout_player' => $winner['name'],
                    'callout' => strtr($line, ['{name}' => $winner['name'], '{value}' => $winner['value']]),
                ];
            }

            $plain = (array) ($mistake['plain'] ?? []);

            return $mistake + [
                'callout_player' => null,
                'callout' => $plain === [] ? null : $plain[crc32($mistake['title'].$day) % count($plain)],
            ];
        }, $mistakes);
    }

    /** Games a player needs in one role before being named for it. */
    public const MIN_ROLE_GAMES = 5;

    /**
     * Adds "group" to every role of config('belajar.roles'): the best winrate, the most games
     * and the most deaths in that role (each null when nobody has enough games), with a quip.
     *
     * @param  list<array<string, mixed>>  $roles
     * @return list<array<string, mixed>>
     */
    public function attachToRoles(array $roles): array
    {
        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->join('players', 'players.id', '=', 'match_participants.player_id')
            ->whereNotNull('match_participants.player_id')
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->where('matches.game_start_at', '>=', Carbon::now()->subDays(self::DAYS))
            ->groupBy('match_participants.team_position', 'match_participants.player_id', 'players.display_name', 'players.game_name')
            ->selectRaw('match_participants.team_position as position, players.display_name as display_name, players.game_name as game_name, COUNT(*) as games, SUM(match_participants.win) as wins, AVG(match_participants.deaths) as deaths')
            ->toBase()
            ->get()
            ->filter(fn ($row) => (int) $row->games >= self::MIN_ROLE_GAMES)
            ->groupBy('position');

        $day = Carbon::now()->format('Y-m-d');

        return array_map(function (array $role) use ($rows, $day) {
            $players = $rows->get($role['position'] ?? '', collect());
            $name = fn ($row) => $row->display_name ?: $row->game_name;

            $king = $players->sortByDesc(fn ($row) => $row->wins / $row->games)->first();
            $most = $players->sortByDesc('games')->first();
            $deaths = $players->sortByDesc('deaths')->first();

            $line = function (string $kind, $row, string $value) use ($role, $day, $name) {
                if ($row === null) {
                    return null;
                }

                $quips = (array) config("belajar.role_quips.{$kind}", []);

                return [
                    'name' => $name($row),
                    'value' => $value,
                    'text' => $quips === [] ? null : strtr($quips[crc32($role['name'].$kind.$day) % count($quips)], [
                        '{name}' => $name($row), '{role}' => $role['name'], '{value}' => $value,
                    ]),
                ];
            };

            return $role + ['group' => [
                'king' => $line('king', $king, $king ? (string) round($king->wins / $king->games * 100) : ''),
                'most' => $line('most', $most, $most ? (string) $most->games : ''),
                'deaths' => $line('deaths', $deaths, $deaths ? Format::number((float) $deaths->deaths) : ''),
            ]];
        }, $roles);
    }

    /**
     * The winner of every metric: name and the number to print.
     *
     * @return array<string, array{name: string, value: string}>
     */
    public function winners(): array
    {
        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->join('players', 'players.id', '=', 'match_participants.player_id')
            ->whereNotNull('match_participants.player_id')
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->where('matches.game_start_at', '>=', Carbon::now()->subDays(self::DAYS))
            ->orderBy('matches.game_start_at')
            ->orderBy('matches.id')
            ->select([
                'match_participants.match_id', 'match_participants.team_id', 'match_participants.player_id',
                'match_participants.kills', 'match_participants.assists', 'match_participants.deaths',
                'match_participants.vision_score', 'match_participants.win', 'match_participants.champion_id',
                'matches.queue_id', 'matches.game_duration',
                'players.display_name', 'players.game_name',
            ])
            ->toBase()
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $teamKills = MatchParticipant::query()
            ->whereIn('match_id', $rows->pluck('match_id')->unique())
            ->selectRaw('match_id, team_id, SUM(kills) as kills')
            ->groupBy('match_id', 'team_id')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row) => ["{$row->match_id}:{$row->team_id}" => (int) $row->kills]);

        $stats = $rows->groupBy('player_id')->map(function (Collection $games) use ($teamKills) {
            $first = $games->first();
            $count = $games->count();
            $minutes = max($games->sum('game_duration') / 60, 1);
            $participation = $games->sum(fn ($g) => ($g->kills + $g->assists) / max($teamKills["{$g->match_id}:{$g->team_id}"] ?? 1, 1));
            $ranked = $games->filter(fn ($g) => in_array((int) $g->queue_id, [420, 440], true));

            return [
                'name' => $first->display_name ?: $first->game_name,
                'games' => $count,
                'avg_deaths' => $games->avg('deaths'),
                'vision' => $games->sum('vision_score') / $minutes,
                'max_deaths' => (int) $games->max('deaths'),
                'kp' => $participation / $count * 100,
                'loss_streak' => $this->currentLossStreak($games),
                'champions' => $ranked->pluck('champion_id')->unique()->count(),
            ];
        })->filter(fn (array $player) => $player['games'] >= self::MIN_GAMES);

        $out = [];
        $pick = function (string $metric, string $field, bool $highest, callable $format, ?float $threshold = null) use ($stats, &$out) {
            $best = $highest ? $stats->sortByDesc($field)->first() : $stats->sortBy($field)->first();

            if ($best !== null && ($threshold === null || $best[$field] >= $threshold)) {
                $out[$metric] = ['name' => $best['name'], 'value' => $format($best[$field])];
            }
        };

        $pick('avg_deaths', 'avg_deaths', true, fn ($v) => Format::number($v));
        $pick('low_vision', 'vision', false, fn ($v) => Format::number($v));
        $pick('max_deaths', 'max_deaths', true, fn ($v) => (string) $v, self::MIN_DEATHS_RECORD);
        $pick('low_kp', 'kp', false, fn ($v) => (string) round($v));
        $pick('loss_streak', 'loss_streak', true, fn ($v) => (string) $v, self::MIN_LOSS_STREAK);
        $pick('many_champions', 'champions', true, fn ($v) => (string) $v, self::MIN_CHAMPIONS);

        return $out;
    }

    /** Losses in a row at the end of the games (oldest first). */
    private function currentLossStreak(Collection $games): int
    {
        $streak = 0;

        foreach ($games->reverse() as $game) {
            if ((bool) $game->win) {
                break;
            }

            $streak++;
        }

        return $streak;
    }
}
