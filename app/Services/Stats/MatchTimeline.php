<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use Illuminate\Support\Collection;

/**
 * The "Timeline" pop-up of a match: the gold lead of the blue team per minute, the objectives that were
 * taken and the kills (with where they happened). Needs the timeline events stored with the match
 * (riot:backfill-details fills them for older matches); returns null until then.
 */
final class MatchTimeline
{
    private const TEAM_BLUE = 100;

    /** The map picture and the kill positions only fit Summoner's Rift. */
    private const RIFT_MODE = 'CLASSIC';

    /** monsterType / buildingType => [emoji, label]. */
    private const OBJECTIVES = [
        'DRAGON' => ['🐉', 'Dragon'],
        'BARON_NASHOR' => ['👹', 'Baron'],
        'RIFTHERALD' => ['👁️', 'Herald'],
        'HORDE' => ['🪲', 'Void Grub'],
        'ATAKHAN' => ['🩸', 'Atakhan'],
        'TOWER_BUILDING' => ['🗼', 'Turret'],
        'INHIBITOR_BUILDING' => ['💎', 'Inhibitor'],
    ];

    /**
     * @param  Collection<int, MatchParticipant>  $participants
     * @return array<string, mixed>|null
     */
    public function build(GameMatch $match, Collection $participants): ?array
    {
        $events = $match->timeline_events;

        if ($match->isRemake() || ! is_array($events) || empty($events['players'])) {
            return null;
        }

        $byPuuid = $participants->keyBy('puuid');
        $players = [];

        foreach ($events['players'] as $index => $puuid) {
            /** @var MatchParticipant|null $participant */
            $participant = $byPuuid->get($puuid);

            $players[$index + 1] = $participant === null ? null : [
                'name' => $participant->player?->name ?? ($participant->riot_id_name ?: 'Pemain'),
                'champion_name' => $participant->champion_name,
                'champion_id' => $participant->champion_id,
                'team' => $participant->team_id,
            ];
        }

        $objectives = array_map(fn (array $event) => $this->objective($event), $events['objectives'] ?? []);
        $kills = array_map(fn (array $event) => $this->kill($event, $players), $events['kills'] ?? []);

        return [
            'duration' => $match->game_duration,
            'gold_diff' => $this->goldDiff($participants),
            'objectives' => $objectives,
            'kills' => $kills,
            'has_map' => $match->game_mode === self::RIFT_MODE,
            'blue_kills' => count(array_filter($kills, fn (array $kill) => $kill['team'] === self::TEAM_BLUE)),
            'red_kills' => count(array_filter($kills, fn (array $kill) => $kill['team'] !== self::TEAM_BLUE)),
        ];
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
     * @param  array<int, mixed>  $event  [seconds, team, kind, detail]
     * @return array{seconds: int, team: int, emoji: string, label: string, detail: string}
     */
    private function objective(array $event): array
    {
        [$seconds, $team, $kind, $detail] = $event + [0, 0, '', ''];
        [$emoji, $label] = self::OBJECTIVES[$kind] ?? ['⭐', ucfirst(strtolower(str_replace('_', ' ', (string) $kind)))];

        if ($kind === 'DRAGON' && $detail !== '') {
            $label = ucfirst(strtolower(str_replace(['_DRAGON', '_'], ['', ' '], (string) $detail))).' Dragon';
        } elseif ($kind === 'TOWER_BUILDING') {
            $label = $this->lane($detail).' Turret';
        } elseif ($kind === 'INHIBITOR_BUILDING') {
            $label = $this->lane($detail).' Inhibitor';
        }

        return ['seconds' => (int) $seconds, 'team' => (int) $team, 'emoji' => $emoji, 'label' => trim($label), 'detail' => (string) $detail];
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

    /**
     * @param  array<int, mixed>  $event  [seconds, killer, victim, [assisters], x, y]
     * @param  array<int, array<string, mixed>|null>  $players  by participant id
     * @return array<string, mixed>
     */
    private function kill(array $event, array $players): array
    {
        [$seconds, $killer, $victim, $assists, $x, $y] = $event + [0, 0, 0, [], 0, 0];
        $victimInfo = $players[$victim] ?? null;
        $killerInfo = $players[$killer] ?? null;

        return [
            'seconds' => (int) $seconds,
            // The team of the killer; an execution (no killer) counts for the other team of the victim.
            'team' => $killerInfo['team'] ?? (($victimInfo['team'] ?? 0) === self::TEAM_BLUE ? 200 : 100),
            'killer' => $killerInfo,
            'victim' => $victimInfo,
            'assists' => count($assists),
            'x' => (int) $x,
            'y' => (int) $y,
        ];
    }
}
