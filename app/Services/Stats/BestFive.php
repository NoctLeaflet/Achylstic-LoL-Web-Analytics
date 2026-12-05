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
 * "Formasi 5 terbaik": groups of five friends who really played on one team,
 * over every stored game, ARAM and remakes left out. The group with the best
 * record is shown in full, with what each of them did in those games.
 *
 * Winrates from few games are pulled towards 50% before the groups are ranked.
 */
final class BestFive
{
    public const MIN_GROUP_GAMES = 5;

    public const GROUPS_SHOWN = 5;

    /** Games at 50% added to every record before it is ranked. */
    private const PRIOR_GAMES = 10;

    private const TEAM = 5;

    public function __construct(
        private readonly ParticipantScores $scores,
        private readonly QuipPicker $picker,
    ) {}

    /**
     * @return array{
     *     best: array<string, mixed>|null,
     *     groups: list<array{members: list<array{player: Player, position: string|null}>, games: int, wins: int, losses: int, winrate: int}>,
     *     joke: string|null
     * } "best" is the first group, its members extended with their numbers in those games; "groups" are the ones after it
     */
    public function build(): array
    {
        $players = Player::active()->get()->keyBy('id');
        $teams = $this->rows($players->keys()->all())->groupBy(fn ($row) => "{$row->match_id}-{$row->team_id}");
        $groups = $this->groups($teams, $players);
        $best = array_shift($groups);

        if ($best !== null) {
            $best['members'] = $this->detailed($best['members'], $best['rows']);
            unset($best['rows']);
        }

        return [
            'best' => $best,
            'groups' => array_map(fn (array $group) => array_diff_key($group, ['rows' => null]), $groups),
            'joke' => $best === null ? null : $this->joke($best['members']),
        ];
    }

    /**
     * @param  list<int>  $playerIds
     * @return Collection<int, object>
     */
    private function rows(array $playerIds): Collection
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $playerIds)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->whereNotIn('matches.queue_id', [MatchQueue::Aram->queueId(), MatchQueue::AramMayhem->queueId()])
            ->toBase()
            ->get([
                'match_participants.id', 'match_participants.match_id', 'match_participants.team_id',
                'match_participants.player_id', 'match_participants.team_position', 'match_participants.win',
                'match_participants.champion_id', 'match_participants.champion_name',
                'match_participants.kills', 'match_participants.deaths', 'match_participants.assists',
            ]);
    }

    /**
     * The best groups of five, best first.
     *
     * @param  Collection<string, Collection<int, object>>  $teams
     * @param  Collection<int, Player>  $players
     * @return list<array{members: list<array{player: Player, position: string|null}>, rows: Collection<int, object>, games: int, wins: int, losses: int, winrate: int}>
     */
    private function groups(Collection $teams, Collection $players): array
    {
        return $teams
            ->filter(fn (Collection $team) => $team->pluck('player_id')->unique()->count() === self::TEAM)
            ->groupBy(fn (Collection $team) => $team->pluck('player_id')->sort()->implode(','))
            ->filter(fn (Collection $games) => $games->count() >= self::MIN_GROUP_GAMES)
            ->map(function (Collection $games) {
                $wins = $games->filter(fn (Collection $team) => (bool) $team->first()->win)->count();

                return ['rows' => $games->flatten(1), 'games' => $games->count(), 'wins' => $wins];
            })
            ->sort(fn (array $a, array $b) => [$this->pulled($b['wins'], $b['games']), $b['games']] <=> [$this->pulled($a['wins'], $a['games']), $a['games']])
            ->take(self::GROUPS_SHOWN)
            ->map(fn (array $group) => [
                'members' => $this->lanes($group['rows'], $players),
                'rows' => $group['rows'],
                'games' => $group['games'],
                'wins' => $group['wins'],
                'losses' => $group['games'] - $group['wins'],
                'winrate' => (int) round($group['wins'] / $group['games'] * 100),
            ])
            ->values()
            ->all();
    }

    /**
     * One lane for each of the five: the way of dealing the lanes that matches
     * what they played most often in these games. Friends swap lanes, so taking
     * everyone's favourite on its own could name a lane twice.
     *
     * @param  Collection<int, object>  $rows
     * @param  Collection<int, Player>  $players
     * @return list<array{player: Player, position: string|null}> in lane order
     */
    private function lanes(Collection $rows, Collection $players): array
    {
        $lanes = array_keys(Lanes::LABELS);
        $played = $rows->groupBy('player_id')->map(fn (Collection $games) => $games->countBy('team_position'));
        $ids = $played->keys()->all();
        $best = ['games' => -1, 'ids' => $ids];

        $deal = function (array $order, array $left, int $games) use (&$deal, &$best, $lanes, $played) {
            if ($left === []) {
                if ($games > $best['games']) {
                    $best = ['games' => $games, 'ids' => $order];
                }

                return;
            }

            foreach ($left as $index => $id) {
                $rest = $left;
                unset($rest[$index]);
                $deal([...$order, $id], $rest, $games + $played[$id]->get($lanes[count($order)], 0));
            }
        };
        $deal([], $ids, 0);

        // Games without lanes (rotating modes) leave nothing to name.
        return array_map(fn (int $id, int $index) => [
            'player' => $players[$id],
            'position' => $best['games'] > 0 ? $lanes[$index] : null,
        ], $best['ids'], array_keys($best['ids']));
    }

    /**
     * What each member did in the games of the group.
     *
     * @param  list<array{player: Player, position: string|null}>  $members
     * @param  Collection<int, object>  $rows
     * @return list<array<string, mixed>> member with 'score', 'kda', 'lane_games' and 'champions'
     */
    private function detailed(array $members, Collection $rows): array
    {
        $scores = $this->scores->for($rows);

        return array_map(function (array $member) use ($rows, $scores) {
            $games = $rows->where('player_id', $member['player']->id);

            return $member + [
                'score' => (int) round((float) $games->avg(fn ($g) => $scores[$g->id] ?? 0)),
                'kda' => round(($games->sum('kills') + $games->sum('assists')) / max($games->sum('deaths'), 1), 2),
                'lane_games' => $games->where('team_position', $member['position'])->count(),
                'champions' => $games
                    ->groupBy('champion_id')
                    ->map(fn (Collection $picks) => ['id' => (int) $picks->first()->champion_id, 'name' => $picks->first()->champion_name, 'games' => $picks->count()])
                    ->sortByDesc('games')
                    ->take(3)
                    ->values()
                    ->all(),
            ];
        }, $members);
    }

    /** Winrate in percent, pulled towards 50 while there are few games. */
    private function pulled(int $wins, int $games): float
    {
        return ($wins + self::PRIOR_GAMES / 2) / ($games + self::PRIOR_GAMES) * 100;
    }

    /**
     * A line about the best five; it stays until the five or their lanes change.
     *
     * @param  list<array<string, mixed>>  $members
     */
    private function joke(array $members): ?string
    {
        $signature = implode('-', array_map(fn (array $m) => $m['player']->id, $members));

        return Cache::remember("formation.quip.v2.{$signature}", now()->addDays(30), fn () => $this->picker->pick(['formation'], []));
    }
}
