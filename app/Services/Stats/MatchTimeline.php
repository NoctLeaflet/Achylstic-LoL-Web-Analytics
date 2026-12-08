<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use Illuminate\Support\Collection;

/**
 * The Timeline tab of a match: the gold lead per minute, every kill and objective (with who did it
 * and where) and where the champions stood each minute. Needs the timeline events stored with the
 * match (riot:backfill-details fills them for older matches); returns null until then.
 */
final class MatchTimeline
{
    private const TEAM_BLUE = 100;

    private const TEAM_RED = 200;

    /** The map picture and the positions only fit Summoner's Rift. */
    private const RIFT_MODE = 'CLASSIC';

    /** Width and height of Summoner's Rift in game units. */
    private const MAP_SIZE = 14870;

    /** Where the epic monsters always stand, in game units, for matches stored without a location. */
    private const PITS = [
        'DRAGON' => [9866, 4414],
        'BARON_NASHOR' => [5007, 10471],
        'RIFTHERALD' => [5007, 10471],
        'HORDE' => [5007, 10471],
    ];

    /** monsterType / buildingType => [filter group, icon file, label]. */
    private const OBJECTIVES = [
        'DRAGON' => ['monster', 'dragon', 'Dragon'],
        'BARON_NASHOR' => ['monster', 'baron', 'Baron Nashor'],
        'RIFTHERALD' => ['monster', 'herald', 'Rift Herald'],
        'HORDE' => ['monster', 'grub', 'Void Grub'],
        'ATAKHAN' => ['monster', 'baron', 'Atakhan'],
        'TOWER_BUILDING' => ['tower', 'turret', 'Turret'],
        'INHIBITOR_BUILDING' => ['tower', 'inhibitor', 'Inhibitor'],
    ];

    /** monsterSubType => [icon file, label]. Drakes without an own picture keep the plain dragon. */
    private const DRAGONS = [
        'FIRE_DRAGON' => ['infernal', 'Infernal Drake'],
        'AIR_DRAGON' => ['cloud', 'Cloud Drake'],
        'EARTH_DRAGON' => ['mountain', 'Mountain Drake'],
        'WATER_DRAGON' => ['ocean', 'Ocean Drake'],
        'HEXTECH_DRAGON' => ['dragon', 'Hextech Drake'],
        'CHEMTECH_DRAGON' => ['dragon', 'Chemtech Drake'],
        'ELDER_DRAGON' => ['elder', 'Elder Dragon'],
    ];

    /**
     * @param  Collection<int, MatchParticipant>  $participants
     * @return array<string, mixed>|null
     */
    public function build(GameMatch $match, Collection $participants): ?array
    {
        $stored = $match->timeline_events;

        if ($match->isRemake() || ! is_array($stored) || empty($stored['players'])) {
            return null;
        }

        $players = $this->players($stored['players'], $participants);

        $events = [
            ...array_map(fn (array $event) => $this->kill($event, $players), $stored['kills'] ?? []),
            ...array_map(fn (array $event) => $this->objective($event, $players), $stored['objectives'] ?? []),
        ];
        usort($events, fn (array $a, array $b) => $a['seconds'] <=> $b['seconds']);

        $events = $this->markFirstBlood($events);
        $winner = (int) ($participants->firstWhere('win', true)?->team_id ?? 0);

        if ($winner !== 0) {
            $events[] = $this->event($match->game_duration, $winner, 'tower', self::icon('nexus', $winner), 'Nexus hancur');
        }

        $positions = array_map(
            fn (array $frame) => array_map(fn (?array $spot) => $spot === null ? null : $this->spot($spot[0], $spot[1]), $frame),
            $stored['positions'] ?? [],
        );

        $goldDiff = $this->goldDiff($participants);

        return [
            'duration' => $match->game_duration,
            // The last minute the slider can reach.
            'last_minute' => max(intdiv($match->game_duration, 60), count($goldDiff) - 1, 1),
            'players' => $players,
            'events' => $events,
            'positions' => $positions,
            'gold_diff' => $goldDiff,
            'has_map' => $match->game_mode === self::RIFT_MODE,
            'totals' => [self::TEAM_BLUE => $this->totals($events, self::TEAM_BLUE), self::TEAM_RED => $this->totals($events, self::TEAM_RED)],
        ];
    }

    /**
     * Kills, deaths, assists and objectives of one participant, for the gold chart of the Performance pop-up.
     *
     * @param  array<string, mixed>|null  $timeline  result of build()
     * @return list<array{minute: int, type: string, text: string}>
     */
    public static function moments(?array $timeline, int $participantId): array
    {
        $players = $timeline['players'] ?? [];
        $me = collect($players)->firstWhere('participant_id', $participantId)['id'] ?? null;

        if ($me === null) {
            return [];
        }

        $moments = [];

        foreach ($timeline['events'] as $event) {
            [$type, $text] = match (true) {
                $event['type'] === 'kill' && $event['actor'] === $me => ['kill', 'Membunuh '.($players[$event['victim']]['name'] ?? 'lawan')],
                $event['type'] === 'kill' && $event['victim'] === $me => ['death', 'Dibunuh '.($players[$event['actor']]['name'] ?? 'turret')],
                $event['type'] === 'kill' && in_array($me, $event['assists'], false) => ['assist', 'Assist kill '.($players[$event['victim']]['name'] ?? 'lawan')],
                $event['type'] !== 'kill' && $event['actor'] === $me => ['objective', $event['label']],
                default => [null, ''],
            };

            if ($type !== null) {
                $moments[] = [
                    // The nearest point of the per-minute gold line.
                    'minute' => (int) round($event['seconds'] / 60),
                    'type' => $type,
                    'text' => sprintf('%d:%02d %s', intdiv($event['seconds'], 60), $event['seconds'] % 60, $text),
                ];
            }
        }

        return $moments;
    }

    /** The logo of an objective in the colour of the team that took it. */
    public static function icon(string $name, int $team): string
    {
        return asset('images/timeline/'.$name.'-'.($team === self::TEAM_BLUE ? 'blue' : 'red').'.png');
    }

    /**
     * @param  list<string>  $puuids  in participant id order
     * @param  Collection<int, MatchParticipant>  $participants
     * @return array<int, array<string, mixed>> keyed by participant id (1-10)
     */
    private function players(array $puuids, Collection $participants): array
    {
        $byPuuid = $participants->keyBy('puuid');
        $players = [];

        foreach ($puuids as $index => $puuid) {
            /** @var MatchParticipant|null $participant */
            $participant = $byPuuid->get($puuid);

            if ($participant !== null) {
                $players[$index + 1] = [
                    'id' => $index + 1,
                    'participant_id' => $participant->id,
                    'name' => $participant->player?->name ?? ($participant->riot_id_name ?: 'Pemain'),
                    'champion_name' => $participant->champion_name,
                    'champion_id' => $participant->champion_id,
                    'team' => $participant->team_id,
                ];
            }
        }

        return $players;
    }

    /**
     * Gold of the blue team minus the red team after every minute.
     *
     * @param  Collection<int, MatchParticipant>  $participants
     * @return list<int>
     */
    private function goldDiff(Collection $participants): array
    {
        $series = $participants->filter(fn (MatchParticipant $p) => ! empty($p->metrics['gold']));

        if ($series->count() < 2) {
            return [];
        }

        $length = $series->map(fn (MatchParticipant $p) => count($p->metrics['gold']))->min();
        $diff = [];

        for ($minute = 0; $minute < $length; $minute++) {
            $diff[] = (int) $series->sum(fn (MatchParticipant $p) => ($p->team_id === self::TEAM_BLUE ? 1 : -1) * $p->metrics['gold'][$minute]);
        }

        return $diff;
    }

    /**
     * @param  array<int, mixed>  $event  [seconds, killer, victim, [assisters], x, y]
     * @param  array<int, array<string, mixed>>  $players
     * @return array<string, mixed>
     */
    private function kill(array $event, array $players): array
    {
        [$seconds, $killer, $victim, $assists, $x, $y] = $event + [0, 0, 0, [], 0, 0];

        // The team of the killer; an execution (no killer) counts for the other team of the victim.
        $team = $players[$killer]['team']
            ?? (($players[$victim]['team'] ?? 0) === self::TEAM_BLUE ? self::TEAM_RED : self::TEAM_BLUE);

        return $this->event((int) $seconds, (int) $team, 'kill', null, 'Kill', [
            'actor' => isset($players[$killer]) ? (int) $killer : 0,
            'victim' => isset($players[$victim]) ? (int) $victim : 0,
            'assists' => array_values(array_filter($assists, fn ($id) => isset($players[$id]))),
            'spot' => $x > 0 || $y > 0 ? $this->spot((int) $x, (int) $y) : null,
        ]);
    }

    /**
     * @param  array<int, mixed>  $event  [seconds, team, kind, detail, killer, x, y, lane]; old matches stop after detail
     * @param  array<int, array<string, mixed>>  $players
     * @return array<string, mixed>
     */
    private function objective(array $event, array $players): array
    {
        // Killer 0 on a building means the minions took it; the short old form has no killer at all.
        $minions = isset($event[4]) && (int) $event[4] === 0 && str_ends_with((string) ($event[2] ?? ''), '_BUILDING');

        [$seconds, $team, $kind, $detail, $killer, $x, $y, $lane] = $event + [0, 0, '', '', 0, 0, 0, ''];
        [$type, $icon, $label] = self::OBJECTIVES[$kind] ?? ['monster', 'grub', ucfirst(strtolower(str_replace('_', ' ', (string) $kind)))];

        if ($kind === 'DRAGON') {
            [$icon, $label] = self::DRAGONS[$detail] ?? [$icon, $label];
        } elseif ($type === 'tower') {
            $label = trim($this->lane($lane ?: $detail).' '.$label);
        }

        if ($x <= 0 && $y <= 0) {
            [$x, $y] = self::PITS[$kind] ?? [0, 0];
        }

        return $this->event((int) $seconds, (int) $team, $type, self::icon($icon, (int) $team), $label, [
            'kind' => (string) $kind,
            'actor' => isset($players[$killer]) ? (int) $killer : 0,
            'minions' => $minions,
            'spot' => $x > 0 || $y > 0 ? $this->spot((int) $x, (int) $y) : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function event(int $seconds, int $team, string $type, ?string $icon, string $label, array $extra = []): array
    {
        return array_merge([
            'seconds' => $seconds,
            'minute' => intdiv($seconds, 60),
            'team' => $team,
            'type' => $type,
            'kind' => '',
            'icon' => $icon,
            'label' => $label,
            'actor' => 0,
            'victim' => 0,
            'assists' => [],
            'spot' => null,
            'first' => false,
            'minions' => false,
        ], $extra);
    }

    /**
     * @param  list<array<string, mixed>>  $events  sorted by time
     * @return list<array<string, mixed>>
     */
    private function markFirstBlood(array $events): array
    {
        foreach ($events as $index => $event) {
            if ($event['type'] === 'kill' && $event['actor'] !== 0) {
                $events[$index]['first'] = true;
                break;
            }
        }

        return $events;
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @return array<string, int>
     */
    private function totals(array $events, int $team): array
    {
        $mine = array_filter($events, fn (array $event) => $event['team'] === $team);
        $count = fn (string $kind) => count(array_filter($mine, fn (array $event) => $event['kind'] === $kind));

        return [
            'turret' => $count('TOWER_BUILDING'),
            'inhibitor' => $count('INHIBITOR_BUILDING'),
            'dragon' => $count('DRAGON'),
            'baron' => $count('BARON_NASHOR'),
            'herald' => $count('RIFTHERALD'),
            'grub' => $count('HORDE'),
        ];
    }

    /**
     * Game units to percentages of the map picture (the picture has its origin top left, the game bottom left).
     *
     * @return array{0: float, 1: float}
     */
    private function spot(int $x, int $y): array
    {
        return [
            round(min(max($x, 0), self::MAP_SIZE) / self::MAP_SIZE * 100, 1),
            round((1 - min(max($y, 0), self::MAP_SIZE) / self::MAP_SIZE) * 100, 1),
        ];
    }

    private function lane(string $detail): string
    {
        return match (true) {
            str_contains($detail, 'TOP') => 'Top',
            str_contains($detail, 'MID') => 'Mid',
            str_contains($detail, 'BOT') => 'Bot',
            default => '',
        };
    }
}
