<?php

namespace App\Services\Stats;

use App\Enums\MatchQueue;
use App\Models\MatchParticipant;
use App\Models\Player;
use Illuminate\Support\Collection;

/**
 * Where a player usually is on Summoner's Rift: the points of every stored game laid on one map.
 * Everything comes from the timeline events kept with each match (riot:backfill-details fills older
 * ones): the position of the champion at minutes 1-5 ("early"), and the place of every kill the player
 * made or died in. A game without a stored timeline is skipped.
 */
final class PlayerHeatmap
{
    public const MODES = ['early' => 'Awal game', 'deaths' => 'Kematian', 'kills' => 'Kill'];

    /** The newest games that are looked at. */
    private const MAX_GAMES = 100;

    /** Fewer points than this say nothing reliable about the habits of a player. */
    private const MIN_POINTS = 8;

    /** A short hint per mode and zone, used when that zone holds at least 30% of the points. */
    private const TIPS = [
        'deaths' => [
            'jungle_enemy' => 'Kamu sering mati di jungle lawan. Invade atau gank di sana butuh vision dan jalan keluar yang jelas.',
            'river' => 'Sungai jadi tempat mati favoritmu. Pasang ward sebelum lewat dan jangan menyeberang sendirian.',
            'jungle_own' => 'Kamu sering mati di jungle sendiri, biasanya kena gank. Pasang ward di pintu masuk jungle dan mundur lebih awal saat jungler lawan hilang.',
            'base_enemy' => 'Banyak mati di base lawan. Cek lagi kapan harus berhenti dive atau mengejar.',
            'base_own' => 'Banyak mati di base sendiri, tandanya tim sering ditekan. Fokus bertahan di wave dan jangan ambil trade yang tidak perlu.',
            'top' => 'Kebanyakan matimu di Top lane. Perhatikan posisi wave dan kapan jungler lawan bisa muncul.',
            'mid' => 'Kebanyakan matimu di Mid lane. Perhatikan jalur gank dari dua sisi dan pasang ward di sungai.',
            'bot' => 'Kebanyakan matimu di Bot lane. Cek ward di semak sungai dan tetap dekat dengan partner.',
        ],
        'kills' => [
            'jungle_enemy' => 'Kamu sering mengejar kill sampai ke jungle lawan. Bagus untuk tekanan, asal tetap punya jalan keluar.',
        ],
        'early' => [
            'jungle_enemy' => 'Kamu sering sudah masuk ke jungle lawan di menit-menit awal. Itu pola invade yang agresif.',
            'base_own' => 'Lebih dari sepertiga awal game dihabiskan di base. Coba recall lebih efisien dan cepat kembali ke lane.',
        ],
    ];

    /** Early game = the minute frames 1 to 5 (frame 0 is the fountain). */
    private const EARLY_MINUTES = 5;

    /** Width and height of Summoner's Rift in game units. */
    private const MAP_SIZE = 14870;

    /**
     * @return array{mode: string, games: int, points: list<array{0: float, 1: float}>, roles: array<string, int>, champions: array<int, array{name: string, games: int}>, zones: list<array{zone: string, label: string, percent: int}>, insights: list<string>}
     */
    public function for(Player $player, string $mode = 'early', ?MatchQueue $queue = null, ?string $role = null, ?int $championId = null): array
    {
        $mode = isset(self::MODES[$mode]) ? $mode : 'early';
        $games = $this->games($player, $queue);

        // The role and champion choices list what exists before they are applied.
        $roles = $games->pluck('participant.team_position')->filter()->countBy()->sortDesc()->all();
        $champions = $games->groupBy('participant.champion_id')
            ->map(fn (Collection $rows) => ['name' => (string) $rows->first()['participant']->champion_name, 'games' => $rows->count()])
            ->sortByDesc('games')->all();

        $used = $games
            ->when($role !== null && $role !== '', fn (Collection $rows) => $rows->filter(fn (array $game) => $game['participant']->team_position === $role))
            ->when($championId !== null, fn (Collection $rows) => $rows->filter(fn (array $game) => (int) $game['participant']->champion_id === $championId));

        $points = [];
        // How many points fall in each part of the map, seen from the side the player was on.
        $zoneCounts = [];

        foreach ($used as $game) {
            foreach ($this->pointsOf($game['events'], $game['id'], $mode) as $point) {
                $points[] = $point;
                $zone = MapZones::of($point[0], $point[1], (int) $game['participant']->team_id);
                $zoneCounts[$zone] = ($zoneCounts[$zone] ?? 0) + 1;
            }
        }

        $zones = $this->zones($zoneCounts, count($points));

        return [
            'mode' => $mode, 'games' => $used->count(), 'points' => $points, 'roles' => $roles, 'champions' => $champions,
            'zones' => $zones, 'insights' => $this->insights($mode, $zones, count($points)),
        ];
    }

    /**
     * The newest Summoner's Rift games of the player that have a timeline.
     *
     * @return Collection<int, array{participant: MatchParticipant, events: array<string, mixed>, id: int}>
     */
    private function games(Player $player, ?MatchQueue $queue): Collection
    {
        return MatchParticipant::query()
            ->where('player_id', $player->id)
            ->whereHas('gameMatch', function ($query) use ($queue) {
                $query->where('game_mode', 'CLASSIC')->withoutRemakes()->whereNotNull('timeline_events');

                if ($queue !== null) {
                    $query->where('queue_id', $queue->queueId());
                }
            })
            ->with('gameMatch:id,game_start_at,timeline_events')
            ->get()
            ->sortByDesc(fn (MatchParticipant $p) => $p->gameMatch->game_start_at)
            ->take(self::MAX_GAMES)
            ->map(function (MatchParticipant $p) {
                $events = $p->gameMatch->timeline_events;
                $index = array_search($p->puuid, $events['players'] ?? [], true);

                // The participant id is the place in "players" plus one.
                return is_array($events) && $index !== false ? ['participant' => $p, 'events' => $events, 'id' => $index + 1] : null;
            })
            ->filter()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $events
     * @return list<array{0: float, 1: float}>
     */
    private function pointsOf(array $events, int $id, string $mode): array
    {
        $points = [];

        if ($mode === 'early') {
            foreach (range(1, self::EARLY_MINUTES) as $minute) {
                $spot = $events['positions'][$minute][$id - 1] ?? null;

                if (is_array($spot)) {
                    $points[] = $this->spot((int) $spot[0], (int) $spot[1]);
                }
            }

            return $points;
        }

        // [seconds, killer (0 = executed), victim, [assisters], x, y]
        foreach ($events['kills'] ?? [] as $kill) {
            $mine = $mode === 'deaths' ? (int) ($kill[2] ?? 0) === $id : (int) ($kill[1] ?? 0) === $id;
            $x = (int) ($kill[4] ?? 0);
            $y = (int) ($kill[5] ?? 0);

            if ($mine && ($x > 0 || $y > 0)) {
                $points[] = $this->spot($x, $y);
            }
        }

        return $points;
    }

    /**
     * Game units to percentages of the map picture (its origin is top left, the game's bottom left).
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

    /**
     * The zones from the busiest down, as whole percentages.
     *
     * @param  array<string, int>  $counts
     * @return list<array{zone: string, label: string, percent: int}>
     */
    private function zones(array $counts, int $total): array
    {
        if ($total === 0) {
            return [];
        }

        arsort($counts);

        return collect($counts)
            ->map(fn (int $count, string $zone) => ['zone' => $zone, 'label' => ucfirst(MapZones::LABELS[$zone]), 'percent' => (int) round($count / $total * 100)])
            ->values()
            ->all();
    }

    /**
     * One to three sentences about what the map says. Too few points say nothing reliable, so none are given.
     *
     * @param  list<array{zone: string, label: string, percent: int}>  $zones
     * @return list<string>
     */
    private function insights(string $mode, array $zones, int $total): array
    {
        if ($total < self::MIN_POINTS || $zones === []) {
            return [];
        }

        $top = $zones[0];
        $name = MapZones::LABELS[$top['zone']];
        $second = $zones[1] ?? null;
        $also = $second !== null && $second['percent'] >= 15 ? ", lalu {$second['percent']}% di ".MapZones::LABELS[$second['zone']] : '';

        $lines = [match ($mode) {
            'deaths' => "{$top['percent']}% kematianmu terjadi di {$name}{$also}.",
            'kills' => "{$top['percent']}% kill-mu datang dari {$name}{$also}.",
            default => "Di menit 1-5 kamu paling sering ada di {$name} ({$top['percent']}%){$also}.",
        }];

        // A hint only where it helps and the share is big enough to mean something.
        if ($top['percent'] >= 30 && isset(self::TIPS[$mode][$top['zone']])) {
            $lines[] = self::TIPS[$mode][$top['zone']];
        }

        return $lines;
    }
}
