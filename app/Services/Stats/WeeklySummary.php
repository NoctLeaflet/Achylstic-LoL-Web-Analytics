<?php

namespace App\Services\Stats;

use App\Enums\RankedQueue;
use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Services\Discord\QuipPicker;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The shareable card of the last 7 days: the highlights of the group, each with a
 * joke. Like the jokes per player, these stay the same until there is new data.
 */
final class WeeklySummary
{
    private const DAYS = 7;

    private const DUO_MIN_GAMES = 3;

    public function __construct(
        private readonly ClimberOfTheWeek $climbers,
        private readonly GameRows $rows,
        private readonly QuipPicker $picker,
    ) {}

    /**
     * @return array{from: CarbonInterface, to: CarbonInterface, games: int, wins: int, losses: int, highlights: list<array{key: string, label: string, players: list<Player>, name: string, number: string, joke: string|null}>}
     */
    public function build(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $since = $now->copy()->subDays(self::DAYS);

        $participations = MatchParticipant::query()
            ->whereHas('player', fn ($q) => $q->where('is_active', true))
            ->whereHas('gameMatch', fn ($q) => $q->withoutRemakes()->where('game_start_at', '>=', $since))
            ->with(['gameMatch', 'player'])
            ->get();

        $games = $this->rows->build($participations);
        $highlights = array_values(array_filter([
            $this->climber($now),
            $this->best($games),
            $this->donor($now),
            $this->deaths($games),
            $this->duo($participations),
        ]));

        return [
            'from' => $since,
            'to' => $now,
            'games' => $participations->pluck('match_id')->unique()->count(),
            'wins' => $participations->where('win', true)->count(),
            'losses' => $participations->where('win', false)->count(),
            'highlights' => $this->withJokes($highlights),
        ];
    }

    /** @return array<string, mixed>|null */
    private function climber(CarbonInterface $now): ?array
    {
        foreach (RankedQueue::cases() as $queue) {
            $climber = $this->climbers->climber($queue, $now);

            if ($climber !== null) {
                return $this->highlight('climber', 'Climber', [$climber['player']], "+{$climber['gain']} LP", 'cek_lp_up', ['lp' => $climber['gain']]);
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $games
     * @return array<string, mixed>|null
     */
    private function best(Collection $games): ?array
    {
        $game = $games->sortByDesc(fn (array $g) => [$g['score'], $g['kda']])->first();

        return $game === null ? null : $this->highlight('best', 'Paling jago', [$game['player']], (string) $game['score'], 'stomp_win', [
            'champ' => $game['champion_name'], 'kills' => $game['kills'], 'deaths' => $game['deaths'],
            'assists' => $game['assists'], 'kda' => number_format($game['kda'], 2, '.', ''),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function donor(CarbonInterface $now): ?array
    {
        $worst = collect($this->climbers->ranking(RankedQueue::Solo, $now))
            ->concat($this->climbers->ranking(RankedQueue::Flex, $now))
            ->sortBy('gain')
            ->first();

        return $worst === null || $worst['gain'] >= 0 ? null
            : $this->highlight('donor', 'Donatur LP', [$worst['player']], "{$worst['gain']} LP", 'leaderboard_drop', ['lp' => abs($worst['gain'])]);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $games
     * @return array<string, mixed>|null
     */
    private function deaths(Collection $games): ?array
    {
        $game = $games->sortByDesc(fn (array $g) => [$g['deaths'], -$g['score']])->first();

        return $game === null || $game['deaths'] === 0 ? null : $this->highlight('deaths', 'Si raja mati', [$game['player']], "{$game['deaths']} kali", 'feeding', [
            'champ' => $game['champion_name'], 'deaths' => $game['deaths'],
        ]);
    }

    /**
     * The pair with the best winrate on the same team this week.
     *
     * @param  Collection<int, MatchParticipant>  $participations
     * @return array<string, mixed>|null
     */
    private function duo(Collection $participations): ?array
    {
        $pairs = [];

        foreach ($participations->groupBy(fn (MatchParticipant $p) => "{$p->match_id}:{$p->team_id}") as $team) {
            $members = $team->sortBy('player_id')->values();

            foreach ($members as $i => $first) {
                foreach ($members->slice($i + 1) as $second) {
                    $key = "{$first->player_id}-{$second->player_id}";
                    $pairs[$key] ??= ['players' => [$first->player, $second->player], 'games' => 0, 'wins' => 0];
                    $pairs[$key]['games']++;
                    $pairs[$key]['wins'] += (int) $first->win;
                }
            }
        }

        $best = collect($pairs)
            ->filter(fn (array $pair) => $pair['games'] >= self::DUO_MIN_GAMES)
            ->sortByDesc(fn (array $pair) => [$pair['wins'] / $pair['games'], $pair['games']])
            ->first();

        return $best === null ? null : $this->highlight('duo', 'Duo terbaik', $best['players'], round($best['wins'] / $best['games'] * 100).'%', 'summary_duo', [
            'wins' => $best['wins'], 'games' => $best['games'],
        ]);
    }

    /**
     * @param  list<Player>  $players
     * @param  array<string, int|string>  $values
     * @return array<string, mixed>
     */
    private function highlight(string $key, string $label, array $players, string $number, string $category, array $values): array
    {
        $name = implode(' & ', array_map(fn (Player $p) => $p->name, $players));

        return ['key' => $key, 'label' => $label, 'players' => $players, 'name' => $name, 'number' => $number, 'category' => $category, 'values' => ['name' => $name] + $values];
    }

    /**
     * @param  list<array<string, mixed>>  $highlights
     * @return list<array<string, mixed>>
     */
    private function withJokes(array $highlights): array
    {
        $signature = GameMatch::query()->max('id').':'.RankSnapshot::query()->max('id');
        $stored = Cache::get('summary.quips');

        if (! is_array($stored) || ($stored['signature'] ?? null) !== $signature) {
            $stored = ['signature' => $signature, 'jokes' => []];
        }

        $used = [];

        foreach ($highlights as &$highlight) {
            // A joke belongs to who it is about: another winner gets another line.
            $key = "{$highlight['key']}:{$highlight['name']}:{$highlight['number']}";
            $stored['jokes'][$key] ??= $this->picker->pick([$highlight['category']], $highlight['values'], $used);
            $highlight['joke'] = $stored['jokes'][$key];
            unset($highlight['category'], $highlight['values']);
        }

        unset($highlight);
        Cache::forever('summary.quips', $stored);

        return $highlights;
    }
}
