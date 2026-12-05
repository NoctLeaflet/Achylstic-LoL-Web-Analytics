<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Discord\QuipPicker;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * "Nemesis dan mangsa": the champions a player met in lane (same position, other
 * team) at least MIN_GAMES times, split into those they mostly lose to and those
 * they mostly beat. Games without a lane (ARAM) and remakes do not count.
 *
 * Winrate and KDA are the player's own in those games.
 */
final class LaneRivals
{
    public const MIN_GAMES = 3;

    public const SHOWN = 3;

    public function __construct(
        private readonly QuipPicker $picker,
        private readonly DataDragonService $ddragon,
    ) {}

    /**
     * @return array{
     *     nemesis: list<array{champion_id: int, champion_name: string, position: string, games: int, wins: int, losses: int, winrate: int, kda: float}>,
     *     prey: list<array{champion_id: int, champion_name: string, position: string, games: int, wins: int, losses: int, winrate: int, kda: float}>,
     *     jokes: array{nemesis: string|null, prey: string|null}
     * }
     */
    public function of(Player $player, ?MatchQueue $queue = null): array
    {
        $rivals = $this->rivals($player, $queue);

        // An even record belongs to neither side.
        $nemesis = $rivals->filter(fn (array $r) => $r['games'] > $r['wins'] * 2)
            ->sort(fn (array $a, array $b) => [$a['winrate'], $b['games'], $a['champion_name']] <=> [$b['winrate'], $a['games'], $b['champion_name']])
            ->take(self::SHOWN)->values()->all();
        $prey = $rivals->filter(fn (array $r) => $r['games'] < $r['wins'] * 2)
            ->sort(fn (array $a, array $b) => [$b['winrate'], $b['games'], $a['champion_name']] <=> [$a['winrate'], $a['games'], $b['champion_name']])
            ->take(self::SHOWN)->values()->all();

        return [
            'nemesis' => $nemesis,
            'prey' => $prey,
            'jokes' => [
                'nemesis' => $this->joke('rival_nemesis', $player, $queue, $nemesis[0] ?? null),
                'prey' => $this->joke('rival_prey', $player, $queue, $prey[0] ?? null),
            ],
        ];
    }

    /** @return Collection<int, array<string, mixed>> every lane opponent met often enough */
    private function rivals(Player $player, ?MatchQueue $queue): Collection
    {
        $games = MatchParticipant::query()
            ->from('match_participants as mine')
            ->join('matches', 'matches.id', '=', 'mine.match_id')
            ->join('match_participants as foe', function ($join) {
                $join->on('foe.match_id', '=', 'mine.match_id')
                    ->on('foe.team_position', '=', 'mine.team_position')
                    ->on('foe.team_id', '<>', 'mine.team_id');
            })
            ->where('mine.player_id', $player->id)
            ->whereIn('mine.team_position', array_keys(RoleCoverage::ROLES))
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->when($queue !== null, fn ($q) => $q->where('matches.queue_id', $queue->queueId()))
            ->toBase()
            ->get([
                'foe.champion_id', 'foe.champion_name', 'mine.team_position as position',
                'mine.win', 'mine.kills', 'mine.deaths', 'mine.assists',
            ]);

        return $games->groupBy('champion_id')
            ->filter(fn (Collection $met) => $met->count() >= self::MIN_GAMES)
            ->map(function (Collection $met) {
                $wins = $met->filter(fn ($g) => (bool) $g->win)->count();

                return [
                    'champion_id' => (int) $met->first()->champion_id,
                    'champion_name' => (string) $met->first()->champion_name,
                    'position' => (string) $met->countBy('position')->sortDesc()->keys()->first(),
                    'games' => $met->count(),
                    'wins' => $wins,
                    'losses' => $met->count() - $wins,
                    'winrate' => (int) round($wins / $met->count() * 100),
                    'kda' => round(($met->sum('kills') + $met->sum('assists')) / max((int) $met->sum('deaths'), 1), 2),
                ];
            })
            ->values();
    }

    /**
     * The joke about the first rival of a list. It stays until their record
     * changes, which only a new match can do.
     *
     * @param  array<string, mixed>|null  $rival
     */
    private function joke(string $category, Player $player, ?MatchQueue $queue, ?array $rival): ?string
    {
        if ($rival === null) {
            return null;
        }

        $key = "rival.quips.{$player->id}.".($queue?->slug() ?? 'all').".{$category}";
        $signature = "{$rival['champion_id']}:{$rival['games']}:{$rival['wins']}";
        $stored = Cache::get($key);

        if (! is_array($stored) || ($stored['signature'] ?? null) !== $signature) {
            $stored = ['signature' => $signature, 'line' => $this->picker->pick([$category], [
                'name' => $player->name,
                'enemy' => $this->displayName($rival),
                'games' => $rival['games'],
                'wins' => $rival['wins'],
                'losses' => $rival['losses'],
            ])];
            Cache::forever($key, $stored);
        }

        return $stored['line'];
    }

    /** @param  array<string, mixed>  $rival */
    private function displayName(array $rival): string
    {
        try {
            return $this->ddragon->championNames()[$rival['champion_id']] ?? $rival['champion_name'];
        } catch (Throwable) {
            return $rival['champion_name'];
        }
    }
}
