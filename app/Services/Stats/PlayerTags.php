<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Works out the tags of a player from the latest Summoner's Rift games (config/player-tags.php).
 *
 * "Top or bottom 25%" compares the player's average with single games of the same role in the stored
 * matches, so a support is never measured against a marksman. Tags that need data a game does not
 * have (timeline, pings, objective damage) only count the games that do.
 */
final class PlayerTags
{
    private const RIFT_MODE = 'CLASSIC';

    private const LANE_MINUTE = 14;

    private const COMEBACK_GOLD = 3000;

    private const TIMEZONE = 'Asia/Jakarta';

    private const ROLE_LABELS = ['TOP' => 'Top', 'JUNGLE' => 'Jungle', 'MIDDLE' => 'Mid', 'BOTTOM' => 'Bot', 'UTILITY' => 'Support'];

    /** Fewest games with the needed data before a tag that depends on it can be given. */
    private const MIN_WITH_DATA = 5;

    /**
     * @return list<array{key: string, color: string, name: string, reason: string}>
     */
    public function for(Player $player): array
    {
        $games = $this->games($player);

        if ($games->count() < (int) config('player-tags.min_games')) {
            return [];
        }

        $found = [
            ...$this->againstRole($games),
            ...$this->habits($games),
            ...$this->timeline($games),
        ];

        $pentas = $this->pentas($player);

        if ($pentas > 0) {
            $found['penta'] = [0.35, "Pernah penta kill {$pentas} kali."];
        }

        return $this->arrange($found);
    }

    /**
     * Every tag the player earned: strengths first, then style, then the things to work on,
     * and the most striking first within a colour.
     *
     * @param  array<string, array{0: float, 1: string}>  $found  key => [strength, reason]
     * @return list<array{key: string, color: string, name: string, reason: string}>
     */
    private function arrange(array $found): array
    {
        $order = ['green' => 0, 'amber' => 1, 'red' => 2];

        return collect($found)
            ->filter(fn (array $tag, string $key) => config('player-tags.tags.'.$key) !== null)
            ->map(fn (array $tag, string $key) => [
                'key' => $key,
                'color' => config('player-tags.tags.'.$key)[0],
                'name' => config('player-tags.tags.'.$key)[1],
                'reason' => $tag[1],
                'strength' => $tag[0],
            ])
            ->sortBy([
                fn (array $a, array $b) => $order[$a['color']] <=> $order[$b['color']],
                fn (array $a, array $b) => $b['strength'] <=> $a['strength'],
            ])
            ->map(fn (array $tag) => collect($tag)->except('strength')->all())
            ->values()
            ->all();
    }

    /** @return Collection<int, array{match: GameMatch, me: MatchParticipant, all: Collection<int, MatchParticipant>}> */
    private function games(Player $player): Collection
    {
        $matches = GameMatch::query()
            ->where('game_mode', self::RIFT_MODE)
            ->where('game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->whereHas('participants', fn ($query) => $query->where('player_id', $player->id))
            ->with('participants')
            ->orderByDesc('game_start_at')
            ->limit((int) config('player-tags.games'))
            ->get();

        return $matches->map(fn (GameMatch $match) => [
            'match' => $match,
            'me' => $match->participants->firstWhere('player_id', $player->id),
            'all' => $match->participants,
        ]);
    }

    /**
     * The numbers of one game that are compared with the same role.
     *
     * @param  array{kills: int, damage: int, taken: int}  $team  totals of the participant's team
     * @return array<string, float|null>
     */
    private function numbers(object $p, array $team, int $duration): array
    {
        $minutes = max($duration, 60) / 60;
        $pings = $p->pings === null ? null : (is_array($p->pings) ? $p->pings : json_decode($p->pings, true));

        return [
            'vision' => $p->vision_score / $minutes,
            'wards_killed' => $p->wards_killed === null ? null : $p->wards_killed / $minutes,
            'cs' => $p->team_position === 'UTILITY' ? null : ($p->total_minions_killed + $p->neutral_minions_killed) / $minutes,
            'damage_share' => $team['damage'] > 0 ? $p->total_damage_dealt_to_champions / $team['damage'] * 100 : null,
            'taken_share' => $team['taken'] > 0 ? $p->damage_taken / $team['taken'] * 100 : null,
            'kp' => $team['kills'] > 0 ? ($p->kills + $p->assists) / $team['kills'] * 100 : null,
            'deaths' => (float) $p->deaths,
            'objective' => $p->damage_to_objectives === null ? null : $p->damage_to_objectives / $minutes,
            'pings' => $pings === null ? null : (float) array_sum($pings),
        ];
    }

    /** @param  Collection<int, object>  $team */
    private function totals(Collection $team): array
    {
        return [
            'kills' => (int) $team->sum('kills'),
            'damage' => (int) $team->sum('total_damage_dealt_to_champions'),
            'taken' => (int) $team->sum('damage_taken'),
        ];
    }

    /**
     * The 25% and 75% marks of every number per role, from the latest stored matches.
     *
     * @return array<string, array<string, array{low: float, high: float}>> role => number => marks
     */
    private function baseline(): array
    {
        return Cache::remember('player-tags.baseline', now()->addHours(6), function () {
            $matches = GameMatch::query()
                ->where('game_mode', self::RIFT_MODE)
                ->where('game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
                ->orderByDesc('game_start_at')
                ->limit((int) config('player-tags.baseline_matches'))
                ->pluck('game_duration', 'id');

            $values = [];

            foreach ($matches->keys()->chunk(250) as $ids) {
                $rows = MatchParticipant::query()->toBase()
                    ->whereIn('match_id', $ids)
                    ->get(['match_id', 'team_id', 'team_position', 'kills', 'deaths', 'assists', 'total_minions_killed', 'neutral_minions_killed',
                        'total_damage_dealt_to_champions', 'damage_taken', 'damage_to_objectives', 'vision_score', 'wards_killed', 'pings']);

                foreach ($rows->groupBy(fn (object $p) => $p->match_id.'-'.$p->team_id) as $team) {
                    $totals = $this->totals($team);

                    foreach ($team as $p) {
                        if (! isset(self::ROLE_LABELS[$p->team_position])) {
                            continue;
                        }

                        foreach ($this->numbers($p, $totals, (int) $matches[$p->match_id]) as $number => $value) {
                            if ($value !== null) {
                                $values[$p->team_position][$number][] = $value;
                            }
                        }
                    }
                }
            }

            $marks = [];

            foreach ($values as $role => $numbers) {
                foreach ($numbers as $number => $list) {
                    if (count($list) < (int) config('player-tags.baseline_min_samples')) {
                        continue;
                    }

                    sort($list);
                    $marks[$role][$number] = [
                        'low' => $list[(int) floor((count($list) - 1) * 0.25)],
                        'high' => $list[(int) ceil((count($list) - 1) * 0.75)],
                    ];
                }
            }

            return $marks;
        });
    }

    /**
     * The tags that say "more (or less) than most players of this role".
     *
     * @return array<string, array{0: float, 1: string}>
     */
    private function againstRole(Collection $games): array
    {
        $baseline = $this->baseline();
        $sums = [];

        foreach ($games as $game) {
            $me = $game['me'];
            $totals = $this->totals($game['all']->where('team_id', $me->team_id));

            foreach ($this->numbers($me, $totals, $game['match']->game_duration) as $number => $value) {
                $marks = $baseline[$me->team_position][$number] ?? null;

                if ($value === null || $marks === null) {
                    continue;
                }

                $sums[$number]['n'] = ($sums[$number]['n'] ?? 0) + 1;
                $sums[$number]['value'] = ($sums[$number]['value'] ?? 0) + $value;
                $sums[$number]['low'] = ($sums[$number]['low'] ?? 0) + $marks['low'];
                $sums[$number]['high'] = ($sums[$number]['high'] ?? 0) + $marks['high'];
                $sums[$number]['roles'][$me->team_position] = ($sums[$number]['roles'][$me->team_position] ?? 0) + 1;
            }
        }

        // number => [tag for the top 25%, tag for the bottom 25%, label, decimals, unit]
        $rules = [
            'vision' => ['vision', 'low_vision', 'Vision per menit', 2, ''],
            'wards_killed' => ['ward_hunter', null, 'Ward dihancurkan per menit', 2, ''],
            'cs' => ['farm', 'low_farm', 'CS per menit', 1, ''],
            'damage_share' => ['damage', 'low_damage', 'Porsi damage tim', 0, '%'],
            'taken_share' => ['frontliner', null, 'Porsi damage diterima tim', 0, '%'],
            'kp' => [null, 'loner', 'Partisipasi kill', 0, '%'],
            'deaths' => ['dies', 'survivor', 'Mati per game', 1, ''],
            'objective' => ['objective', 'no_objective', 'Damage ke objektif per menit', 0, ''],
            'pings' => ['pings', null, 'Ping per game', 0, ''],
        ];

        $found = [];

        foreach ($rules as $number => [$top, $bottom, $label, $decimals, $unit]) {
            $sum = $sums[$number] ?? null;

            if ($sum === null || $sum['n'] < self::MIN_WITH_DATA) {
                continue;
            }

            $value = $sum['value'] / $sum['n'];
            arsort($sum['roles']);
            $role = self::ROLE_LABELS[array_key_first($sum['roles'])];
            $format = fn (float $n) => number_format($n, $decimals, ',', '.').$unit;

            foreach ([[$top, $sum['high'] / $sum['n'], '25% teratas', 1], [$bottom, $sum['low'] / $sum['n'], '25% terbawah', -1]] as [$key, $mark, $side, $direction]) {
                if ($key === null || ($value - $mark) * $direction <= 0) {
                    continue;
                }

                $found[$key] = [
                    abs($value - $mark) / max(abs($mark), 0.01),
                    "{$label} {$format($value)}, {$side} {$role} (batas {$format($mark)}).",
                ];
            }
        }

        return $found;
    }

    /**
     * Tags from the games themselves: what is played, when and with whom.
     *
     * @return array<string, array{0: float, 1: string}>
     */
    private function habits(Collection $games): array
    {
        $total = $games->count();
        $mine = $games->pluck('me');
        $found = [];

        $kills = $mine->sum('kills') + $mine->sum('assists');
        $kda = $kills / max($mine->sum('deaths'), 1);

        if ($kda >= 4) {
            $found['kda'] = [($kda - 4) / 4 + 0.15, 'KDA '.number_format($kda, 2, ',', '.')." dalam {$total} game."];
        }

        $kp = $games->map(function (array $game) {
            $team = (int) $game['all']->where('team_id', $game['me']->team_id)->sum('kills');

            return $team > 0 ? ($game['me']->kills + $game['me']->assists) / $team * 100 : null;
        })->filter(fn ($value) => $value !== null);

        if ($kp->isNotEmpty() && $kp->avg() >= 65) {
            $found['team_player'] = [($kp->avg() - 65) / 35 + 0.15, 'Ikut serta di '.round($kp->avg()).'% kill tim.'];
        }

        $champions = $mine->countBy('champion_name')->sortDesc();

        if ($champions->count() >= 12) {
            $found['generalist'] = [($champions->count() - 12) / 8 + 0.2, $champions->count()." champion berbeda dalam {$total} game."];
        }

        if ($champions->first() / $total >= 0.4) {
            $found['one_trick'] = [$champions->first() / $total - 0.15, $champions->keys()->first()." di {$champions->first()} dari {$total} game."];
        }

        $roles = $mine->pluck('team_position')->filter()->countBy()->sortDesc();

        if ($roles->filter(fn (int $n) => $n >= 2)->count() >= 3 && $roles->first() / $total <= 0.5) {
            $found['flex'] = [0.3, $roles->filter(fn (int $n) => $n >= 2)->count().' role berbeda, tidak ada yang lebih dari separuh game.'];
        }

        $night = $games->filter(function (array $game) {
            $hour = $game['match']->game_start_at->copy()->setTimezone(self::TIMEZONE)->hour;

            return $hour >= 22 || $hour < 5;
        })->count();

        if ($night / $total >= 0.5) {
            $found['night_owl'] = [$night / $total - 0.25, "{$night} dari {$total} game dimainkan jam 22.00-05.00 WIB."];
        }

        $together = $games->filter(fn (array $game) => $game['all']->contains(fn (MatchParticipant $p) => $p->id !== $game['me']->id
            && $p->player_id !== null && $p->player_id !== $game['me']->player_id && $p->team_id === $game['me']->team_id))->count();

        if ($together / $total >= 0.6) {
            $found['duo'] = [$together / $total - 0.4, "{$together} dari {$total} game bareng teman grup."];
        }

        [$long, $short] = $games->partition(fn (array $game) => $game['match']->game_duration > 1800);

        if ($long->count() >= 4 && $short->count() >= 4) {
            $rate = fn (Collection $set) => $set->filter(fn (array $game) => $game['me']->win)->count() / $set->count() * 100;
            $gap = $rate($long) - $rate($short);

            if ($gap >= 15) {
                $found['late_game'] = [$gap / 100, 'Winrate '.round($rate($long)).'% di game lewat 30 menit, '.round($rate($short)).'% di game lebih singkat.'];
            }
        }

        return $found;
    }

    /**
     * Tags that need the match timeline: lane gold, first blood and comebacks.
     *
     * @return array<string, array{0: float, 1: string}>
     */
    private function timeline(Collection $games): array
    {
        $lanes = ['games' => 0, 'ahead' => 0, 'behind' => 0];
        $blood = ['games' => 0, 'took' => 0, 'gave' => 0];
        $comebacks = 0;

        foreach ($games as $game) {
            $me = $game['me'];
            $gold = $me->metrics['gold'] ?? [];
            $opponents = $game['all']->where('team_id', '!=', $me->team_id)->where('team_position', $me->team_position);

            if ($me->team_position && $opponents->count() === 1 && isset($gold[self::LANE_MINUTE], $opponents->first()->metrics['gold'][self::LANE_MINUTE])) {
                $diff = $gold[self::LANE_MINUTE] - $opponents->first()->metrics['gold'][self::LANE_MINUTE];
                $lanes['games']++;
                $lanes[$diff > 0 ? 'ahead' : 'behind']++;
            }

            if ($me->win && $this->worstDeficit($game['all'], $me->team_id) >= self::COMEBACK_GOLD) {
                $comebacks++;
            }

            $events = $game['match']->timeline_events;
            $index = array_search($me->puuid, $events['players'] ?? [], true);
            // [seconds, killer, victim, [assisters], ...]; the first kill by a champion is first blood.
            $first = collect($events['kills'] ?? [])->first(fn (array $kill) => ($kill[1] ?? 0) > 0);

            if ($index !== false && $first !== null) {
                $id = $index + 1;
                $blood['games']++;
                $blood['took'] += $first[1] === $id || in_array($id, $first[3] ?? [], true) ? 1 : 0;
                $blood['gave'] += $first[2] === $id ? 1 : 0;
            }
        }

        $found = [];

        if ($lanes['games'] >= self::MIN_WITH_DATA) {
            foreach (['lane_bully' => ['ahead', 'Unggul'], 'lane_loser' => ['behind', 'Tertinggal']] as $key => [$side, $word]) {
                $share = $lanes[$side] / $lanes['games'];

                if ($share >= 0.6) {
                    $found[$key] = [$share - 0.35, "{$word} gold dari lawan lane di menit ".self::LANE_MINUTE." pada {$lanes[$side]} dari {$lanes['games']} game."];
                }
            }
        }

        if ($blood['games'] >= self::MIN_WITH_DATA) {
            foreach (['first_blood' => ['took', 'Terlibat first blood'], 'first_victim' => ['gave', 'Jadi korban first blood']] as $key => [$side, $word]) {
                $share = $blood[$side] / $blood['games'];

                if ($share >= 0.25) {
                    $found[$key] = [$share, "{$word} di {$blood[$side]} dari {$blood['games']} game."];
                }
            }
        }

        if ($comebacks >= 3) {
            $found['comeback'] = [$comebacks / 10, "{$comebacks} kali menang setelah tim tertinggal ".number_format(self::COMEBACK_GOLD, 0, ',', '.').' gold atau lebih.'];
        }

        return $found;
    }

    /** The largest gold gap the team was behind by at any minute. */
    private function worstDeficit(Collection $participants, int $team): int
    {
        $series = $participants->filter(fn (MatchParticipant $p) => ! empty($p->metrics['gold']));

        if ($series->count() < 2) {
            return 0;
        }

        $length = $series->map(fn (MatchParticipant $p) => count($p->metrics['gold']))->min();
        $worst = 0;

        for ($minute = 0; $minute < $length; $minute++) {
            $lead = $series->sum(fn (MatchParticipant $p) => ($p->team_id === $team ? 1 : -1) * $p->metrics['gold'][$minute]);
            $worst = max($worst, -$lead);
        }

        return (int) $worst;
    }

    private function pentas(Player $player): int
    {
        return (int) MatchParticipant::where('player_id', $player->id)->sum('penta_kills');
    }
}
