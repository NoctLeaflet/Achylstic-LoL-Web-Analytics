<?php

namespace App\Services\Stats;

use App\Models\MatchParticipant;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;

/**
 * The extra blocks of a player's panel on the match page: the lane at minute 15 against the opponent in
 * the same role, wards, the per-minute numbers, the casts per ability and the pings.
 * Every block is null (or empty) when the data it needs was not stored for this match.
 */
final class ParticipantDetails
{
    /** Minute of the laning phase comparison. */
    public const LANING_MINUTE = 15;

    /** Pings shown, in order: key => [icon in public/images/pings, label]. */
    private const PINGS = [
        'getBackPings' => ['get-back.webp', 'Mundur'],
        'onMyWayPings' => ['on-my-way.webp', 'Menuju'],
        'assistMePings' => ['assist-me.webp', 'Bantu aku'],
        'enemyMissingPings' => ['enemy-missing.webp', 'Musuh hilang'],
        'needVisionPings' => ['need-vision.webp', 'Butuh vision'],
        'commandPings' => ['caution.png', 'Caution'],
        'pushPings' => ['push.png', 'Push'],
        'enemyVisionPings' => ['enemy-vision.png', 'Enemy vision'],
    ];

    public function __construct(private readonly DataDragonService $ddragon) {}

    /**
     * @param  Collection<int, MatchParticipant>  $participants  everybody of the match
     * @return array{laning: array<string, mixed>|null, wards: array<string, int>|null, global: array<string, float>, spells: list<array<string, mixed>>|null, pings: list<array<string, mixed>>|null}
     */
    public function build(MatchParticipant $p, Collection $participants, int $durationSeconds): array
    {
        $minutes = max($durationSeconds, 1) / 60;
        $cs = $p->total_minions_killed + $p->neutral_minions_killed;

        return [
            'laning' => $this->laning($p, $participants),
            'wards' => $p->wards_killed === null ? null : [
                'placed' => (int) $p->wards_placed,
                'killed' => (int) $p->wards_killed,
                'control' => (int) $p->control_wards_bought,
            ],
            'global' => [
                'cs' => round($cs / $minutes, 1),
                'vision' => round($p->vision_score / $minutes, 1),
                'damage' => round($p->total_damage_dealt_to_champions / $minutes),
                'gold' => round($p->gold_earned / $minutes),
            ],
            'spells' => $this->spells($p),
            'pings' => $this->pings($p),
        ];
    }

    /**
     * CS, gold, xp and level difference against the opponent of the same role at minute 15.
     *
     * @return array{minute: int, opponent: string, cs: int, gold: int, xp: int, level: int}|null
     */
    private function laning(MatchParticipant $p, Collection $participants): ?array
    {
        if (! $p->team_position) {
            return null;
        }

        $opponent = $participants->first(fn (MatchParticipant $other) => $other->team_id !== $p->team_id && $other->team_position === $p->team_position);
        $mine = $p->metrics;
        $theirs = $opponent?->metrics;
        $at = self::LANING_MINUTE;

        if ($opponent === null || ! isset($mine['gold'][$at], $theirs['gold'][$at])) {
            return null;
        }

        $diff = fn (string $key) => (int) ($mine[$key][$at] ?? 0) - (int) ($theirs[$key][$at] ?? 0);

        return [
            'minute' => $at,
            'opponent' => $opponent->champion_name,
            'cs' => $diff('cs'),
            'gold' => $diff('gold'),
            'xp' => $diff('xp'),
            'level' => $diff('level'),
        ];
    }

    /**
     * @return list<array{key: string, icon: string|null, name: string, count: int}>|null
     */
    private function spells(MatchParticipant $p): ?array
    {
        if ($p->spell_casts === null) {
            return null;
        }

        $abilities = $this->ddragon->championAbilities($p->champion_id);
        $summoners = $p->summoner_spells ?? [];
        $rows = [];

        foreach (['q', 'w', 'e', 'r'] as $index => $key) {
            $rows[] = ['key' => strtoupper($key), 'icon' => $abilities[$index]['icon'] ?? null, 'name' => $abilities[$index]['name'] ?? strtoupper($key), 'count' => (int) ($p->spell_casts[$key] ?? 0), 'summoner' => false];
        }

        foreach (['d' => 0, 'f' => 1] as $key => $index) {
            $id = (int) ($summoners[$index] ?? 0);
            $rows[] = ['key' => strtoupper($key), 'icon' => $id ? $this->ddragon->spellIcon($id) : null, 'name' => $this->ddragon->summonerSpells()[$id]['name'] ?? strtoupper($key), 'count' => (int) ($p->spell_casts[$key] ?? 0), 'summoner' => true];
        }

        return $rows;
    }

    /**
     * @return list<array{emoji: string, label: string, count: int}>|null
     */
    private function pings(MatchParticipant $p): ?array
    {
        if ($p->pings === null) {
            return null;
        }

        return array_map(
            fn (string $key, array $meta) => ['icon' => asset('images/pings/'.$meta[0]), 'label' => $meta[1], 'count' => (int) ($p->pings[$key] ?? 0)],
            array_keys(self::PINGS),
            array_values(self::PINGS),
        );
    }
}
