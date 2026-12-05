<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Discord\QuipPicker;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * "Duel 1 lawan 1": two friends, round by round, with a verdict.
 *
 * Rounds: average score (MatchScore), KDA, damage/min, CS/min, vision/min,
 * winrate and their record against each other. A gap under DRAW_GAP is a draw,
 * and the head-to-head round is left out while they never met on opposite teams.
 * Remakes never count; without a chosen mode ARAM is left out, since it has no
 * lanes to farm or ward.
 */
final class Duel
{
    public const MIN_GAMES = 5;

    public const RECENT_DAYS = 30;

    /** A gap smaller than this share of the larger value is a draw. */
    private const DRAW_GAP = 0.02;

    /** This many rounds ahead is a clear win. */
    private const CLEAR_MARGIN = 3;

    private const SUPPORT = 'UTILITY';

    public function __construct(
        private readonly MatchScore $scores,
        private readonly QuipPicker $picker,
    ) {}

    /**
     * @param  int|null  $days  null = all time
     * @return array{
     *     games: array{a: int, b: int},
     *     ready: bool,
     *     rounds: list<array{key: string, label: string, note: string|null, a: string, b: string, share: float, winner: 'a'|'b'|null}>,
     *     points: array{a: int, b: int, draws: int},
     *     winner: 'a'|'b'|null,
     *     verdict: 'telak'|'tipis'|'seri'|null,
     *     joke: string|null
     * }
     */
    public function between(Player $a, Player $b, ?int $days = self::RECENT_DAYS, ?MatchQueue $queue = null): array
    {
        $first = $this->games($a, $days, $queue);
        $second = $this->games($b, $days, $queue);
        $result = [
            'games' => ['a' => $first->count(), 'b' => $second->count()],
            'ready' => min($first->count(), $second->count()) >= self::MIN_GAMES,
            'rounds' => [], 'points' => ['a' => 0, 'b' => 0, 'draws' => 0], 'winner' => null, 'verdict' => null, 'joke' => null,
        ];

        if (! $result['ready']) {
            return $result;
        }

        $mine = $this->numbers($first);
        $theirs = $this->numbers($second);
        $differentRoles = $this->isSupport($first) !== $this->isSupport($second);

        $rounds = [
            $this->round('score', 'Skor rata-rata', $mine['score'], $theirs['score'], 1),
            $this->round('kda', 'KDA', $mine['kda'], $theirs['kda'], 2),
            $this->round('damage', 'Damage / menit', $mine['damage'], $theirs['damage'], 0),
            $this->round('cs', 'CS / menit', $mine['cs'], $theirs['cs'], 1, $differentRoles ? 'beda role' : null),
            $this->round('vision', 'Vision / menit', $mine['vision'], $theirs['vision'], 2, $differentRoles ? 'beda role' : null),
            $this->round('winrate', 'Winrate', $mine['winrate'], $theirs['winrate'], 0, null, '%'),
        ];

        $versus = $this->headToHead($first, $second);

        if ($versus !== null) {
            $rounds[] = $this->round('versus', 'Saling melawan', $versus['a'], $versus['b'], 0, "{$versus['games']} pertemuan", ' menang');
        }

        foreach ($rounds as $round) {
            $result['points'][$round['winner'] ?? 'draws']++;
        }

        $margin = $result['points']['a'] - $result['points']['b'];
        $result['rounds'] = $rounds;
        $result['winner'] = $margin === 0 ? null : ($margin > 0 ? 'a' : 'b');
        $result['verdict'] = match (true) {
            $margin === 0 => 'seri',
            abs($margin) >= self::CLEAR_MARGIN => 'telak',
            default => 'tipis',
        };
        $result['joke'] = $this->joke($a, $b, $result, $days, $queue);

        return $result;
    }

    /** @return Collection<int, object> */
    private function games(Player $player, ?int $days, ?MatchQueue $queue): Collection
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $player->id)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->when($days !== null, fn ($q) => $q->where('matches.game_start_at', '>=', now()->subDays($days)))
            ->when(
                $queue !== null,
                fn ($q) => $q->where('matches.queue_id', $queue->queueId()),
                fn ($q) => $q->whereNotIn('matches.queue_id', [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()]),
            )
            ->toBase()
            ->get([
                'match_participants.id', 'match_participants.match_id', 'match_participants.team_id', 'match_participants.team_position',
                'match_participants.win', 'match_participants.kills', 'match_participants.deaths', 'match_participants.assists',
                'match_participants.total_damage_dealt_to_champions as damage', 'match_participants.vision_score as vision',
                'match_participants.total_minions_killed as minions', 'match_participants.neutral_minions_killed as monsters',
                'matches.game_duration as seconds',
            ]);
    }

    /**
     * @param  Collection<int, object>  $games
     * @return array{score: float, kda: float, damage: float, cs: float, vision: float, winrate: float}
     */
    private function numbers(Collection $games): array
    {
        $minutes = max($games->sum('seconds') / 60, 1);
        $ids = $games->pluck('id')->flip();
        $scores = [];

        foreach ($games->pluck('match_id')->chunk(200) as $matchIds) {
            foreach ($this->scores->forMatches($matchIds->values()->all()) as $participantId => $result) {
                if ($ids->has($participantId)) {
                    $scores[] = $result['score'];
                }
            }
        }

        return [
            'score' => $scores === [] ? 0.0 : array_sum($scores) / count($scores),
            'kda' => ($games->sum('kills') + $games->sum('assists')) / max((int) $games->sum('deaths'), 1),
            'damage' => $games->sum('damage') / $minutes,
            'cs' => ($games->sum('minions') + $games->sum('monsters')) / $minutes,
            'vision' => $games->sum('vision') / $minutes,
            'winrate' => $games->filter(fn ($g) => (bool) $g->win)->count() / $games->count() * 100,
        ];
    }

    /**
     * Matches both played on opposite teams, with the wins of each.
     *
     * @param  Collection<int, object>  $first
     * @param  Collection<int, object>  $second
     * @return array{games: int, a: int, b: int}|null
     */
    private function headToHead(Collection $first, Collection $second): ?array
    {
        $others = $second->keyBy('match_id');
        $met = $first->filter(fn ($g) => $others->has($g->match_id) && $others[$g->match_id]->team_id !== $g->team_id);

        if ($met->isEmpty()) {
            return null;
        }

        $won = $met->filter(fn ($g) => (bool) $g->win)->count();

        return ['games' => $met->count(), 'a' => $won, 'b' => $met->count() - $won];
    }

    /** @param  Collection<int, object>  $games */
    private function isSupport(Collection $games): bool
    {
        return $games->pluck('team_position')->filter()->countBy()->sortDesc()->keys()->first() === self::SUPPORT;
    }

    /** @return array{key: string, label: string, note: string|null, a: string, b: string, share: float, winner: string|null} */
    private function round(string $key, string $label, float $a, float $b, int $decimals, ?string $note = null, string $unit = ''): array
    {
        $larger = max($a, $b);
        $draw = $larger <= 0 || abs($a - $b) / $larger < self::DRAW_GAP;

        return [
            'key' => $key,
            'label' => $label,
            'note' => $draw ? 'seri' : $note,
            'a' => number_format($a, $decimals, '.', '').$unit,
            'b' => number_format($b, $decimals, '.', '').$unit,
            // The part of the bar that belongs to the first player.
            'share' => $a + $b > 0 ? round($a / ($a + $b) * 100, 1) : 50.0,
            'winner' => $draw ? null : ($a > $b ? 'a' : 'b'),
        ];
    }

    /**
     * The verdict line. It stays until the outcome of this duel changes, and is
     * the same whichever of the two is chosen first.
     *
     * @param  array<string, mixed>  $result
     */
    private function joke(Player $a, Player $b, array $result, ?int $days, ?MatchQueue $queue): ?string
    {
        [$winner, $loser] = $result['winner'] === 'b' ? [$b, $a] : [$a, $b];

        if ($result['winner'] === null && $a->id > $b->id) {
            [$winner, $loser] = [$b, $a];
        }

        $points = [$result['points']['a'], $result['points']['b']];
        rsort($points);
        $key = 'duel.quip.'.min($a->id, $b->id).'.'.max($a->id, $b->id).'.'.($days ?? 'all').'.'.($queue?->slug() ?? 'all');
        $signature = "{$result['verdict']}:{$winner->id}:{$points[0]}:{$points[1]}";
        $stored = Cache::get($key);

        if (! is_array($stored) || ($stored['signature'] ?? null) !== $signature) {
            $stored = ['signature' => $signature, 'line' => $this->picker->pick(["duel_{$result['verdict']}"], ['name' => $winner->name, 'enemy' => $loser->name])];
            Cache::forever($key, $stored);
        }

        return $stored['line'];
    }
}
