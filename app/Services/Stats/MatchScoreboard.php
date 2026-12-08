<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use Illuminate\Support\Collection;

/**
 * Everything the match detail page shows: the two teams, each participant with
 * the usual derived numbers, and team totals.
 *
 * Participants are listed in lane order (top, jungle, mid, bottom, support).
 * "damage_share" is the share of the team's total damage to champions, which
 * the page draws as a small bar. Every participant also carries the performance
 * score with its MVP/ACE badge (MatchScore) and the data of the build panel
 * that opens when the player is clicked (ParticipantBuild).
 */
final class MatchScoreboard
{
    private const TEAM_NAMES = [100 => 'Tim Biru', 200 => 'Tim Merah'];

    private const POSITION_ORDER = ['TOP' => 0, 'JUNGLE' => 1, 'MIDDLE' => 2, 'BOTTOM' => 3, 'UTILITY' => 4];

    public function __construct(
        private readonly MatchScore $scores,
        private readonly ParticipantBuild $builds,
        private readonly LaneMatchups $lanes,
        private readonly MatchMetrics $metrics,
        private readonly LaneOverview $laneOverview,
        private readonly MatchPerformance $performance,
        private readonly ParticipantDetails $details,
        private readonly MatchTimeline $timeline,
    ) {}

    /**
     * @return array{
     *     match: array<string, mixed>,
     *     mvp: array<string, mixed>|null,
     *     teams: list<array{team_id: int, name: string, win: bool, kills: int, deaths: int, assists: int, gold: int, damage: int, participants: list<array<string, mixed>>}>
     * }
     */
    public function build(GameMatch $match): array
    {
        $participants = $match->participants()->with('player')->get();
        $minutes = max($match->game_duration, 1) / 60;
        $scores = $this->scores->forMatch($participants, $match->game_duration);

        $teams = $participants
            ->groupBy('team_id')
            ->sortKeys()
            ->map(function ($members, $teamId) use ($minutes, $scores, $participants, $match) {
                $members = $members->sortBy(fn (MatchParticipant $p) => [self::POSITION_ORDER[$p->team_position] ?? 9, $p->id])->values();
                $teamDamage = max((int) $members->sum('total_damage_dealt_to_champions'), 1);

                return [
                    'team_id' => (int) $teamId,
                    'name' => self::TEAM_NAMES[$teamId] ?? "Tim {$teamId}",
                    'win' => (bool) $members->first()->win,
                    'kills' => (int) $members->sum('kills'),
                    'deaths' => (int) $members->sum('deaths'),
                    'assists' => (int) $members->sum('assists'),
                    'gold' => (int) $members->sum('gold_earned'),
                    'damage' => (int) $members->sum('total_damage_dealt_to_champions'),
                    'participants' => $members->map(fn (MatchParticipant $p) => $this->participant($p, $minutes, $teamDamage, $scores[$p->id], $participants, $match->game_duration))->all(),
                ];
            })
            ->values()
            ->all();

        $mvp = collect($teams)->pluck('participants')->flatten(1)->firstWhere('badge', MatchScore::MVP);

        // Gold lead, objectives and kills for the Timeline tab (null until the events are stored).
        $timeline = $this->timeline->build($match, $participants);
        $performance = array_map(
            fn (array $entry) => $entry + ['moments' => MatchTimeline::moments($timeline, $entry['id'])],
            $this->performance->build($teams, $participants, $match),
        );

        return [
            'mvp' => $mvp,
            // Lane against lane for the radar pop-up (empty for ARAM and remakes).
            'matchups' => $this->lanes->build($teams, $match->game_duration),
            // Gold/damage/xp/cs per minute for the Metrics pop-up (null without a fetched timeline).
            'metrics' => $match->isRemake() ? null : $this->metrics->build($teams, $participants),
            // The "Lanes" and "Performance" pop-ups.
            'lanes' => $this->laneOverview->build($this->lanes->build($teams, $match->game_duration)),
            'performance' => $performance,
            'timeline' => $timeline,
            'match' => [
                'match_id' => $match->match_id,
                'queue' => MatchQueue::fromQueueId($match->queue_id)?->label() ?? "Queue {$match->queue_id}",
                'mode' => $match->game_mode,
                'version' => $match->game_version,
                'duration' => $match->game_duration,
                'started_at' => $match->game_start_at,
                'is_remake' => $match->isRemake(),
            ],
            'teams' => $teams,
        ];
    }

    /**
     * @param  array{score: int, badge: string|null}  $score
     * @return array<string, mixed>
     */
    private function participant(MatchParticipant $p, float $minutes, int $teamDamage, array $score, Collection $everyone, int $duration): array
    {
        $cs = $p->total_minions_killed + $p->neutral_minions_killed;

        return [
            'id' => $p->id,
            'score' => $score['score'],
            'badge' => $score['badge'],
            'rank' => $score['rank'] ?? null,
            'build' => $this->builds->build($p) + ['details' => $this->details->build($p, $everyone, $duration)],
            'player' => $p->player,
            'name' => $p->player?->name ?? $this->riotName($p),
            'riot_id' => $this->riotName($p),
            'champion_id' => $p->champion_id,
            'champion_name' => $p->champion_name,
            'position' => $p->team_position,
            'win' => $p->win,
            'kills' => $p->kills,
            'deaths' => $p->deaths,
            'assists' => $p->assists,
            'kda' => round(($p->kills + $p->assists) / max($p->deaths, 1), 2),
            'cs' => $cs,
            'cs_per_min' => round($cs / $minutes, 1),
            'gold' => $p->gold_earned,
            'damage' => $p->total_damage_dealt_to_champions,
            'damage_share' => round($p->total_damage_dealt_to_champions / $teamDamage * 100, 1),
            'damage_taken' => $p->damage_taken,
            'vision' => $p->vision_score,
            'items' => $p->items ?? [],
        ];
    }

    private function riotName(MatchParticipant $p): string
    {
        if ($p->riot_id_name === null || $p->riot_id_name === '') {
            return 'Unknown';
        }

        return $p->riot_id_tag ? "{$p->riot_id_name}#{$p->riot_id_tag}" : $p->riot_id_name;
    }
}
