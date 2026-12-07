<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;

/**
 * "Champion vs own level": for every champion a player plays, the winrate on that champion against
 * the winrate on all the player's other champions (same game modes). A champion above its
 * player's usual level is a real strength; below it is a weak spot.
 */
final class ChampionForm
{
    /** The smallest number of games a champion needs to be drawn at all. */
    public const MIN_GAMES = 3;

    /** Minimum games the pop-up lets the viewer choose from. */
    public const MINIMUMS = [3, 5, 10];

    /** A gap smaller than this many points counts as "the same level" (the colour on the chart). */
    public const EVEN_GAP = 3;

    public function __construct(private readonly DataDragonService $ddragon) {}

    /**
     * Only the modes the player has games in appear.
     *
     * @return array{modes: array<string, array{label: string, games: int, winrate: float, champions: list<array<string, mixed>>}>, minimums: list<int>}
     */
    public function forPlayer(Player $player): array
    {
        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $player->id)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->groupBy('match_participants.champion_id', 'match_participants.champion_name', 'matches.queue_id')
            ->selectRaw('match_participants.champion_id as champion_id, match_participants.champion_name as champion_name, matches.queue_id as queue_id, COUNT(*) as games, SUM(match_participants.win) as wins')
            ->toBase()
            ->get();

        $modes = [];

        foreach ($this->groups() as $key => [$label, $queueIds]) {
            $picked = $queueIds === null ? $rows : $rows->filter(fn ($row) => in_array((int) $row->queue_id, $queueIds, true));

            if ($picked->isEmpty()) {
                continue;
            }

            $games = (int) $picked->sum('games');

            $modes[$key] = [
                'label' => $label,
                'games' => $games,
                // The player's level in this mode: the winrate over all its games.
                'winrate' => round((int) $picked->sum('wins') / $games * 100, 1),
                'champions' => $this->champions($picked),
            ];
        }

        return ['modes' => $modes, 'minimums' => self::MINIMUMS];
    }

    /**
     * Mode groups of the pop-up: key => [label, queue ids (null = every mode)].
     *
     * @return array<string, array{0: string, 1: list<int>|null}>
     */
    private function groups(): array
    {
        return [
            'all' => ['Semua game', null],
            'normal' => ['Ranked + Normal', [MatchQueue::Solo->queueId(), MatchQueue::Flex->queueId(), MatchQueue::Normal->queueId(), MatchQueue::Swiftplay->queueId()]],
            'aram' => ['ARAM', [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()]],
        ];
    }

    /**
     * @param  Collection<int, object>  $rows  champion x queue rows of one mode group
     * @return list<array<string, mixed>>
     */
    private function champions($rows): array
    {
        $totalGames = (int) $rows->sum('games');
        $totalWins = (int) $rows->sum('wins');
        $result = [];

        foreach ($rows->groupBy('champion_id') as $championId => $group) {
            $games = (int) $group->sum('games');
            $wins = (int) $group->sum('wins');
            $otherGames = $totalGames - $games;

            // Without other games there is nothing to compare with.
            if ($games < self::MIN_GAMES || $otherGames < 1) {
                continue;
            }

            $winrate = round($wins / $games * 100, 1);
            $other = round(($totalWins - $wins) / $otherGames * 100, 1);
            $name = (string) $group->first()->champion_name;

            $result[] = [
                'id' => (int) $championId,
                'name' => $name,
                'icon' => $this->ddragon->championIcon($name, (int) $championId),
                'games' => $games,
                'wins' => $wins,
                'winrate' => $winrate,
                'other' => $other,
                'delta' => round($winrate - $other, 1),
            ];
        }

        usort($result, fn (array $a, array $b) => [$b['games'], $a['name']] <=> [$a['games'], $b['name']]);

        return $result;
    }
}
