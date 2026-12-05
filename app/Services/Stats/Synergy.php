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
 * How well every two friends do on the same team, for the Synergy page. Remakes
 * are left out. Pairs are ranked by a winrate pulled towards 50% while there are
 * few games, so three wins out of three do not top the list on their own.
 */
final class Synergy
{
    /** A pair needs this many games together to be ranked. */
    public const MIN_GAMES = 3;

    /** Wins in a row that make a pair "hot". */
    public const HOT_STREAK = 3;

    /** Games at 50% added to every record before it is ranked. */
    private const PRIOR_GAMES = 20;

    /** Winrate from which each label applies, best first. */
    private const LEVELS = [
        65 => ['great', 'Sehati'],
        55 => ['good', 'Klop'],
        48 => ['ok', 'Lumayan'],
        40 => ['weak', 'Kurang klop'],
        0 => ['bad', 'Perlu terapi'],
    ];

    public function __construct(private readonly QuipPicker $picker) {}

    /**
     * @return array{
     *     ranked: list<array<string, mixed>>,
     *     unranked: int,
     *     mostPlayed: array<string, mixed>|null,
     *     hot: array<string, mixed>|null,
     *     therapy: array<string, mixed>|null,
     *     players: list<Player>,
     *     map: array<int, array<int, array<string, mixed>>>
     * } "ranked" is best first; "map" holds the ranked pair of two player ids, in both directions
     */
    public function build(?MatchQueue $queue = null): array
    {
        $players = Player::active()->orderBy('id')->get()->keyBy('id');
        $pairs = collect($this->pairs($this->rows($players->keys()->all(), $queue), $players));

        $ranked = $pairs
            ->filter(fn (array $pair) => $pair['games'] >= self::MIN_GAMES)
            ->sort(fn (array $x, array $y) => [$y['rating'], $y['games'], $x['first']->id, $x['second']->id] <=> [$x['rating'], $x['games'], $y['first']->id, $y['second']->id])
            ->values();

        $map = [];

        foreach ($ranked as $pair) {
            $map[$pair['first']->id][$pair['second']->id] = $pair;
            $map[$pair['second']->id][$pair['first']->id] = $pair;
        }

        $therapy = $ranked->last();

        return [
            'ranked' => $ranked->map(fn (array $pair, int $index) => $index < 3 ? $pair + ['joke' => $this->joke($pair)] : $pair)->all(),
            'unranked' => $pairs->count() - $ranked->count(),
            'mostPlayed' => $pairs->sortByDesc('games')->first(),
            'hot' => $ranked->filter(fn (array $pair) => $pair['streak'] >= self::HOT_STREAK)->sortByDesc('streak')->first(),
            'therapy' => $therapy !== null && $therapy['winrate'] < 50 ? $therapy : null,
            'players' => $players->filter(fn (Player $player) => isset($map[$player->id]))->values()->all(),
            'map' => $map,
        ];
    }

    /**
     * Games of the friends, newest first.
     *
     * @param  list<int>  $playerIds
     * @return Collection<int, object>
     */
    private function rows(array $playerIds, ?MatchQueue $queue): Collection
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $playerIds)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->when($queue, fn ($query) => $query->where('matches.queue_id', $queue->queueId()))
            ->orderByDesc('matches.game_start_at')
            ->orderByDesc('matches.id')
            ->toBase()
            ->get([
                'match_participants.match_id', 'match_participants.team_id', 'match_participants.player_id',
                'match_participants.team_position', 'match_participants.win',
                'match_participants.champion_id', 'match_participants.champion_name',
            ]);
    }

    /**
     * @param  Collection<int, object>  $rows  newest first
     * @param  Collection<int, Player>  $players
     * @return list<array<string, mixed>>
     */
    private function pairs(Collection $rows, Collection $players): array
    {
        $shared = [];

        foreach ($rows->groupBy(fn ($row) => "{$row->match_id}-{$row->team_id}") as $team) {
            $members = $team->unique('player_id')->sortBy('player_id')->values();

            for ($i = 0; $i < $members->count(); $i++) {
                for ($j = $i + 1; $j < $members->count(); $j++) {
                    $shared["{$members[$i]->player_id}-{$members[$j]->player_id}"][] = [$members[$i], $members[$j]];
                }
            }
        }

        return array_values(array_map(function (array $games) use ($players) {
            $games = collect($games);
            $count = $games->count();
            $wins = $games->filter(fn (array $game) => (bool) $game[0]->win)->count();
            $winrate = round($wins / $count * 100, 1);
            [$level, $label] = $this->level($winrate);
            $first = $games->map(fn (array $game) => $game[0]);
            $second = $games->map(fn (array $game) => $game[1]);

            return [
                'first' => $players[$first[0]->player_id],
                'second' => $players[$second[0]->player_id],
                'games' => $count,
                'wins' => $wins,
                'losses' => $count - $wins,
                'winrate' => $winrate,
                'rating' => ($wins + self::PRIOR_GAMES / 2) / ($count + self::PRIOR_GAMES),
                'streak' => $games->takeUntil(fn (array $game) => ! $game[0]->win)->count(),
                'level' => $level,
                'label' => $label,
                'lanes' => $this->lanes($first, $second),
                'champions' => array_values(array_filter([$this->favourite($first), $this->favourite($second)])),
            ];
        }, $shared));
    }

    /** @return array{0: string, 1: string} */
    private function level(float $winrate): array
    {
        foreach (self::LEVELS as $from => $level) {
            if ($winrate >= $from) {
                return $level;
            }
        }

        return self::LEVELS[0];
    }

    /**
     * The lanes the two take most often when they play together, e.g. "ADC + Support".
     *
     * @param  Collection<int, object>  $first
     * @param  Collection<int, object>  $second
     */
    private function lanes(Collection $first, Collection $second): ?string
    {
        $lanes = $first
            ->map(fn ($row, int $index) => isset(Lanes::LABELS[$row->team_position], Lanes::LABELS[$second[$index]->team_position])
                ? Lanes::LABELS[$row->team_position].' + '.Lanes::LABELS[$second[$index]->team_position]
                : null)
            ->filter()
            ->countBy()
            ->sortDesc();

        return $lanes->keys()->first();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array{id: int, name: string}|null
     */
    private function favourite(Collection $rows): ?array
    {
        $picks = $rows->groupBy('champion_id')->sortByDesc(fn (Collection $games) => $games->count())->first();

        return $picks ? ['id' => (int) $picks->first()->champion_id, 'name' => $picks->first()->champion_name] : null;
    }

    /** A line about a pair on the podium; it stays while the pair keeps its label. */
    private function joke(array $pair): ?string
    {
        return Cache::remember(
            "synergy.quip.{$pair['first']->id}-{$pair['second']->id}.{$pair['level']}",
            now()->addDays(30),
            fn () => $this->picker->pick(["synergy_{$pair['level']}"], []),
        );
    }
}
