<?php

namespace App\Services\Challenges;

use App\Enums\MatchQueue;
use App\Models\ChallengeWin;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Discord\QuipPicker;
use App\Services\Stats\MatchScore;
use App\Services\Stats\ServerActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Three missions a week, Monday to Sunday in Indonesian time; ARAM and remakes
 * never count. The leader of each mission when the week is over wins a badge,
 * which is stored, so it stays even if the rules change later. On equal values
 * whoever reached it first is ahead.
 */
final class WeeklyChallenges
{
    public const LEADERS = 3;

    /** Weeks looked back for winners that are not stored yet. */
    public const BACKFILL_WEEKS = 4;

    /** A week is closed only this long after it ended, so its last games have been fetched. */
    private const GRACE_HOURS = 8;

    /** A Monday to count the weeks from. */
    private const FIRST_MONDAY = '2026-01-05';

    public function __construct(
        private readonly MatchScore $scores,
        private readonly QuipPicker $picker,
    ) {}

    /** The Monday 00:00 (Indonesian time) of the week of this moment. */
    public function weekOf(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone(ServerActivity::TIMEZONE)->startOfWeek(CarbonInterface::MONDAY);
    }

    /** @return list<string> */
    public function missions(CarbonImmutable $week): array
    {
        $first = CarbonImmutable::parse(self::FIRST_MONDAY, ServerActivity::TIMEZONE);

        return ChallengeCatalog::forWeek(max((int) round($first->diffInDays($week) / 7), 0));
    }

    /**
     * Who leads each mission of this week.
     *
     * @return list<array{key: string, icon: string, name: string, description: string, minimum: int, unit: string, leaders: list<array{player: Player, value: float, shown: string, detail: string|null}>}>
     */
    public function standings(CarbonImmutable $week): array
    {
        $players = Player::active()->get()->keyBy('id');
        $games = $this->games($week, $players->keys()->all());
        $result = [];

        foreach ($this->missions($week) as $key) {
            $leaders = array_slice($this->ranking($key, $games), 0, self::LEADERS);

            $result[] = ['key' => $key] + ChallengeCatalog::MISSIONS[$key] + [
                'leaders' => array_map(fn (array $entry) => [
                    'player' => $players[$entry['player_id']],
                    'value' => $entry['value'],
                    'shown' => ChallengeCatalog::value($key, $entry['value']),
                    'detail' => $entry['detail'],
                ], $leaders),
            ];
        }

        return $result;
    }

    /** Store the winners of the finished weeks that are still missing; returns how many were added. */
    public function closeRecent(int $weeks = self::BACKFILL_WEEKS, ?CarbonInterface $now = null): int
    {
        $now ??= now();
        $current = $this->weekOf($now);
        $added = 0;

        // Oldest first, so the jokes are dealt in the order the weeks happened.
        for ($back = $weeks; $back >= 1; $back--) {
            $week = $current->subWeeks($back);

            if ($week->addWeek()->addHours(self::GRACE_HOURS)->lessThanOrEqualTo($now)) {
                $added += $this->close($week);
            }
        }

        return $added;
    }

    private function close(CarbonImmutable $week): int
    {
        $date = $week->toDateString();
        $stored = ChallengeWin::query()->where('week_start', $date)->pluck('challenge')->all();
        $open = array_diff($this->missions($week), $stored);

        // A week that already has winners of other missions (the pool changed) is left alone.
        if ($open === [] || count($stored) >= ChallengeCatalog::PER_WEEK) {
            return 0;
        }

        $players = Player::active()->get()->keyBy('id');
        $games = $this->games($week, $players->keys()->all());
        $added = 0;

        foreach ($open as $key) {
            $winner = $this->ranking($key, $games)[0] ?? null;

            if ($winner === null) {
                continue;
            }

            ChallengeWin::create([
                'week_start' => $date,
                'challenge' => $key,
                'player_id' => $winner['player_id'],
                'value' => $winner['value'],
                'detail' => $winner['detail'],
                'joke' => $this->picker->pick(["challenge_{$key}"], ['name' => $players[$winner['player_id']]->name]),
            ]);
            $added++;
        }

        return $added;
    }

    /** @return Collection<int, ChallengeWin> the stored winners of that week, in mission order */
    public function winners(CarbonImmutable $week): Collection
    {
        $order = array_flip($this->missions($week));

        return ChallengeWin::query()
            ->with('player')
            ->where('week_start', $week->toDateString())
            ->whereHas('player', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn (ChallengeWin $win) => $order[$win->challenge] ?? 99)
            ->values();
    }

    /**
     * Every badge ever won, most first.
     *
     * @return list<array{player: Player, total: int, badges: array<string, int>}>
     */
    public function board(): array
    {
        return ChallengeWin::query()
            ->with('player')
            ->whereHas('player', fn ($q) => $q->where('is_active', true))
            ->get()
            ->groupBy('player_id')
            ->map(fn (Collection $wins) => [
                'player' => $wins->first()->player,
                'total' => $wins->count(),
                'badges' => $this->count($wins),
            ])
            ->sort(fn (array $a, array $b) => [$b['total'], $a['player']->name] <=> [$a['total'], $b['player']->name])
            ->values()
            ->all();
    }

    /** @return array<string, int> badges of one player: mission key => times won */
    public function badges(Player $player): array
    {
        return $this->count(ChallengeWin::query()->where('player_id', $player->id)->get());
    }

    /**
     * @param  Collection<int, ChallengeWin>  $wins
     * @return array<string, int>
     */
    private function count(Collection $wins): array
    {
        return $wins
            ->filter(fn (ChallengeWin $win) => isset(ChallengeCatalog::MISSIONS[$win->challenge]))
            ->countBy('challenge')
            ->sortDesc()
            ->all();
    }

    /**
     * @param  list<int>  $playerIds
     * @return Collection<int, object> oldest first
     */
    private function games(CarbonImmutable $week, array $playerIds): Collection
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $playerIds)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->whereNotIn('matches.queue_id', [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()])
            ->where('matches.game_start_at', '>=', $week->utc())
            ->where('matches.game_start_at', '<', $week->addWeek()->utc())
            ->orderBy('matches.game_start_at')
            ->orderBy('match_participants.id')
            ->toBase()
            ->get([
                'match_participants.id', 'match_participants.match_id', 'match_participants.player_id', 'match_participants.champion_name',
                'match_participants.win', 'match_participants.deaths', 'match_participants.assists', 'match_participants.vision_score as vision',
                'match_participants.total_damage_dealt_to_champions as damage',
                'match_participants.total_minions_killed as minions', 'match_participants.neutral_minions_killed as monsters',
                'matches.game_duration as seconds',
            ]);
    }

    /**
     * Everyone who qualifies for a mission, leader first.
     *
     * @param  Collection<int, object>  $games  oldest first
     * @return list<array{player_id: int, value: float, detail: string|null, at: int}>
     */
    private function ranking(string $key, Collection $games): array
    {
        $minimum = ChallengeCatalog::MISSIONS[$key]['minimum'];
        $numbered = $games->values()->map(function (object $game, int $order) {
            $game->order = $order;

            return $game;
        });
        $scores = [];

        if ($key === 'steady') {
            foreach ($numbered->pluck('match_id')->unique()->chunk(200) as $matchIds) {
                $scores += $this->scores->forMatches($matchIds->values()->all());
            }
        }

        $entries = [];

        foreach ($numbered->groupBy('player_id') as $playerId => $own) {
            if ($own->count() < $minimum) {
                continue;
            }

            $entry = match ($key) {
                'vision' => $this->bestGame($own, fn ($g) => (float) $g->vision),
                'bomber' => $this->bestGame($own, fn ($g) => $g->damage / ($g->seconds / 60)),
                'farmer' => $this->bestGame($own, fn ($g) => ($g->minions + $g->monsters) / ($g->seconds / 60)),
                'friend' => $this->bestGame($own, fn ($g) => (float) $g->assists),
                'streak' => $this->streak($own),
                'explorer' => $this->explorer($own),
                'steady' => $this->average($own, fn ($g) => (float) ($scores[$g->id]['score'] ?? 0)),
                'survivor' => $this->average($own, fn ($g) => (float) $g->deaths),
            };

            if ($entry !== null) {
                $entries[] = ['player_id' => (int) $playerId] + $entry;
            }
        }

        // Fewer deaths is better; everything else counts upwards.
        $direction = $key === 'survivor' ? -1 : 1;
        usort($entries, fn (array $a, array $b) => [$direction * $b['value'], $a['at']] <=> [$direction * $a['value'], $b['at']]);

        return $entries;
    }

    /** @return array{value: float, detail: string, at: int} */
    private function bestGame(Collection $games, callable $measure): array
    {
        $best = null;

        foreach ($games as $game) {
            $value = round($measure($game), 2);

            if ($best === null || $value > $best['value']) {
                $best = ['value' => $value, 'detail' => $game->champion_name.' · '.($game->win ? 'Menang' : 'Kalah'), 'at' => $game->order];
            }
        }

        return $best;
    }

    /** @return array{value: float, detail: string, at: int}|null a streak starts at two wins */
    private function streak(Collection $games): ?array
    {
        $run = 0;
        $best = null;

        foreach ($games as $game) {
            $run = $game->win ? $run + 1 : 0;

            if ($run >= 2 && ($best === null || $run > $best['value'])) {
                $best = ['value' => (float) $run, 'detail' => "{$games->count()} game", 'at' => $game->order];
            }
        }

        return $best;
    }

    /** @return array{value: float, detail: string, at: int}|null needs two different winning champions */
    private function explorer(Collection $games): ?array
    {
        $won = $games->filter(fn ($g) => (bool) $g->win)->unique('champion_name');

        return $won->count() < 2 ? null : ['value' => (float) $won->count(), 'detail' => "{$games->count()} game", 'at' => $won->last()->order];
    }

    /** @return array{value: float, detail: string, at: int} */
    private function average(Collection $games, callable $measure): array
    {
        return ['value' => round((float) $games->avg($measure), 2), 'detail' => "{$games->count()} game", 'at' => $games->last()->order];
    }
}
